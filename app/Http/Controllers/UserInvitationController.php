<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Models\UserInvitation;
use App\Services\ActivityLogger;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class UserInvitationController extends Controller
{
    public function store(Request $request)
    {
        $data = $request->validate([
            'name' => ['nullable', 'string', 'max:120'],
            'email' => ['required', 'email', 'max:180', Rule::unique('users', 'email')],
            'telefono' => ['nullable', 'string', 'max:20'],
            'rol' => ['required', 'in:admin,recepcionista,housekeeping'],
        ], [
            'email.required' => 'Ingresa el correo de la persona que deseas invitar.',
            'email.email' => 'Ingresa un correo electrónico válido.',
            'email.unique' => 'Ya existe un usuario registrado con este correo.',
            'rol.required' => 'Selecciona el rol que tendrá el nuevo usuario.',
        ]);

        $empresa = $request->user()->empresa;
        $pending = UserInvitation::whereNull('accepted_at')->where('expires_at', '>', now())->count();
        $max = $empresa?->plan?->max_usuarios;
        if ($max && ($empresa->numUsuarios() + $pending) >= $max) {
            return back()->withInput()->with('error', "Tu plan permite hasta {$max} usuarios, incluyendo invitaciones pendientes.");
        }

        UserInvitation::where('email', $data['email'])->whereNull('accepted_at')->delete();
        [$invitation, $plainToken] = $this->createInvitation($request, $data);
        $this->sendInvitation($invitation, $plainToken);
        ActivityLogger::record('users.invited', "Invitó a {$invitation->email} como {$invitation->rol}.", $invitation);

        $response = back()->with('ok', 'Invitación enviada correctamente.');
        if (app()->isLocal()) {
            $response->with('invitation_url', route('invitaciones.accept', $plainToken));
        }

        return $response;
    }

    public function resend(Request $request, UserInvitation $invitation)
    {
        abort_if($invitation->accepted_at, 422, 'La invitación ya fue aceptada.');
        $plainToken = Str::random(64);
        $invitation->update([
            'token_hash' => hash('sha256', $plainToken),
            'expires_at' => now()->addDays(3),
            'invited_by' => $request->user()->id,
        ]);
        $this->sendInvitation($invitation, $plainToken);
        ActivityLogger::record('users.invitation_resent', "Reenvió la invitación a {$invitation->email}.", $invitation);

        $response = back()->with('ok', 'Invitación reenviada.');
        if (app()->isLocal()) {
            $response->with('invitation_url', route('invitaciones.accept', $plainToken));
        }

        return $response;
    }

    public function destroy(UserInvitation $invitation)
    {
        ActivityLogger::record('users.invitation_cancelled', "Canceló la invitación de {$invitation->email}.", $invitation);
        $invitation->delete();

        return back()->with('ok', 'Invitación cancelada.');
    }

    public function show(string $token)
    {
        $invitation = $this->findValidInvitation($token);

        return view('usuarios.accept-invitation', compact('invitation', 'token'));
    }

    public function accept(Request $request, string $token)
    {
        $invitation = $this->findValidInvitation($token);
        $data = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'telefono' => ['nullable', 'string', 'max:20'],
            'password' => ['required', 'string', 'min:8', 'confirmed'],
        ]);

        if (User::where('email', $invitation->email)->exists()) {
            return redirect()->route('login')->with('error', 'Ya existe una cuenta con ese correo.');
        }

        $empresa = $invitation->empresa;
        if ($empresa && ! $empresa->puedeAgregarUsuario()) {
            return back()->with('error', 'El hotel alcanzó el límite de usuarios de su plan.');
        }

        $user = User::create([
            'empresa_id' => $invitation->empresa_id,
            'name' => $data['name'],
            'email' => $invitation->email,
            'telefono' => $data['telefono'] ?? $invitation->telefono,
            'rol' => $invitation->rol,
            'activo' => true,
            'password' => $data['password'],
            'email_verified_at' => now(),
            'last_login_at' => now(),
            'last_seen_at' => now(),
        ]);
        $invitation->update(['accepted_at' => now()]);
        Auth::login($user);
        $request->session()->regenerate();
        ActivityLogger::record('users.invitation_accepted', 'Aceptó la invitación y creó su cuenta.', $user, actor: $user, empresaId: $user->empresa_id);

        return redirect()->route('dashboard')->with('ok', 'Bienvenido. Tu cuenta fue creada correctamente.');
    }

    private function createInvitation(Request $request, array $data): array
    {
        $plainToken = Str::random(64);
        $invitation = UserInvitation::create([
            ...$data,
            'empresa_id' => $request->user()->empresa_id,
            'invited_by' => $request->user()->id,
            'token_hash' => hash('sha256', $plainToken),
            'expires_at' => now()->addDays(3),
        ]);

        return [$invitation, $plainToken];
    }

    private function sendInvitation(UserInvitation $invitation, string $plainToken): void
    {
        $url = route('invitaciones.accept', $plainToken);
        $hotel = $invitation->empresa?->nombre ?? config('app.name');
        Mail::raw(
            "Has sido invitado a {$hotel} como ".ucfirst($invitation->rol).".\n\nCrea tu contraseña desde este enlace (válido por 3 días):\n{$url}",
            fn ($message) => $message->to($invitation->email)->subject("Invitación a {$hotel}")
        );
    }

    private function findValidInvitation(string $token): UserInvitation
    {
        $invitation = UserInvitation::withoutGlobalScopes()
            ->where('token_hash', hash('sha256', $token))
            ->whereNull('accepted_at')
            ->where('expires_at', '>', now())
            ->firstOrFail();
        $invitation->load('empresa');

        return $invitation;
    }
}
