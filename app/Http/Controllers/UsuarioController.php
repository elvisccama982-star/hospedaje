<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Models\UserInvitation;
use App\Models\UserPermissionOverride;
use App\Models\PermisoRol;
use App\Services\ActivityLogger;
use App\Support\Permisos;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class UsuarioController extends Controller
{
    public function index(Request $request)
    {
        $empresaId = $request->user()->empresa_id;
        $base = User::where('empresa_id', $empresaId);
        $query = clone $base;

        $query->with(['permissionOverrides', 'activityLogs' => fn ($q) => $q->latest()->limit(3)]);

        if ($request->filled('q')) {
            $q = $request->q;
            $query->where(function ($w) use ($q) {
                $w->where('name', 'like', "%$q%")
                    ->orWhere('email', 'like', "%$q%")
                    ->orWhere('telefono', 'like', "%$q%");
            });
        }
        if ($request->filled('rol')) {
            $query->where('rol', $request->rol);
        }
        if ($request->filled('estado')) {
            $query->where('activo', $request->estado === 'activo');
        }
        if ($request->filled('seguridad')) {
            match ($request->seguridad) {
                'online' => $query->where('last_seen_at', '>=', now()->subMinutes(5)),
                'sin_2fa' => $query->where(function ($w) {
                    $w->whereNull('two_factor_confirmed_at')->orWhereNull('two_factor_secret');
                }),
                'con_2fa' => $query->whereNotNull('two_factor_confirmed_at')->whereNotNull('two_factor_secret'),
                'sin_actividad' => $query->whereNull('last_seen_at'),
                default => null,
            };
        }
        $usuarios = $query->orderBy('name')->paginate(15)->withQueryString();
        $stats = [
            'total' => (clone $base)->count(),
            'activos' => (clone $base)->where('activo', true)->count(),
            'inactivos' => (clone $base)->where('activo', false)->count(),
            'admins' => (clone $base)->where('rol', 'admin')->where('activo', true)->count(),
            'online' => (clone $base)->where('last_seen_at', '>=', now()->subMinutes(5))->count(),
            'sin_2fa' => (clone $base)->where(function ($w) {
                $w->whereNull('two_factor_confirmed_at')->orWhereNull('two_factor_secret');
            })->count(),
        ];
        $invitations = UserInvitation::with('inviter')
            ->whereNull('accepted_at')->where('expires_at', '>', now())
            ->latest()->get();
        $plan = $request->user()->empresa?->plan;
        $permissionsCatalog = Permisos::CATALOGO;
        $allPermissions = Permisos::todos();

        return view('usuarios.index', compact('usuarios', 'stats', 'invitations', 'plan', 'permissionsCatalog', 'allPermissions'));
    }

    public function create(Request $request)
    {
        return view('usuarios.form', [
            'usuario' => new User(),
            'permissionsCatalog' => Permisos::CATALOGO,
            'allPermissions' => Permisos::todos(),
            'roleDefaults' => Permisos::DEFAULTS,
            'rolePermissionsByRole' => $this->editableRolePermissions($request),
        ]);
    }

    public function store(Request $request)
    {
        $empresa = $request->user()->empresa;
        if ($empresa && ! $empresa->puedeAgregarUsuario()) {
            return back()->withInput()->with('error',
                "Tu plan ({$empresa->plan?->nombre}) permite hasta {$empresa->plan?->max_usuarios} usuarios. Mejora tu plan para agregar más.");
        }

        $data = $request->validate([
            'name' => 'required|string|max:120',
            'email' => 'required|email|unique:users,email',
            'telefono' => 'nullable|string|max:20',
            'rol' => 'required|in:admin,recepcionista,housekeeping',
            'activo' => 'required|boolean',
            'password' => 'required|string|min:8|confirmed',
            'permission_overrides' => ['nullable', 'array'],
            'permission_overrides.*' => ['nullable', Rule::in(Permisos::todos())],
        ]);
        $permissionOverrides = $data['permission_overrides'] ?? [];
        unset($data['permission_overrides']);
        $data['empresa_id'] = $request->user()->empresa_id;

        $usuario = DB::transaction(function () use ($data, $permissionOverrides, $request) {
            $usuario = User::create($data);
            $this->syncPermissionOverrides($usuario, $permissionOverrides, $request->user()->empresa_id);

            return $usuario;
        });
        ActivityLogger::record('users.created', "Creó al usuario {$usuario->name}.", $usuario, ['rol' => $usuario->rol, 'overrides' => array_values($permissionOverrides)]);

        return redirect()->route('usuarios.index')->with('ok', 'Usuario creado.');
    }

    public function edit(Request $request, User $usuario)
    {
        $this->autorizar($request, $usuario);
        $usuario->load('permissionOverrides');

        return view('usuarios.form', [
            'usuario' => $usuario,
            'permissionsCatalog' => Permisos::CATALOGO,
            'allPermissions' => Permisos::todos(),
            'roleDefaults' => Permisos::DEFAULTS,
            'rolePermissionsByRole' => $this->editableRolePermissions($request),
        ]);
    }

    public function update(Request $request, User $usuario)
    {
        $this->autorizar($request, $usuario);

        $data = $request->validate([
            'name' => 'required|string|max:120',
            'email' => ['required', 'email', Rule::unique('users')->ignore($usuario->id)],
            'telefono' => 'nullable|string|max:20',
            'rol' => 'required|in:admin,recepcionista,housekeeping',
            'activo' => 'required|boolean',
            'password' => 'nullable|string|min:8|confirmed',
            'permission_overrides' => ['nullable', 'array'],
            'permission_overrides.*' => ['nullable', Rule::in(Permisos::todos())],
        ]);
        $permissionOverrides = $data['permission_overrides'] ?? [];
        unset($data['permission_overrides']);

        if (empty($data['password'])) {
            unset($data['password']);
        }

        $willRemainActiveAdmin = $data['rol'] === 'admin' && (bool) $data['activo'];
        if ($usuario->rol === 'admin' && $usuario->activo && ! $willRemainActiveAdmin && $this->isLastActiveAdmin($usuario)) {
            return back()->withInput()->with('error', 'No puedes quitar el rol ni desactivar al último administrador activo.');
        }

        $before = $usuario->only(['name', 'email', 'telefono', 'rol', 'activo']);
        DB::transaction(function () use ($usuario, $data, $permissionOverrides, $request) {
            $usuario->update($data);
            $this->syncPermissionOverrides($usuario, $permissionOverrides, $request->user()->empresa_id);
        });
        ActivityLogger::record('users.updated', "Actualizó al usuario {$usuario->name}.", $usuario, ['before' => $before, 'after' => $usuario->only(array_keys($before)), 'overrides' => array_values($permissionOverrides)]);

        return redirect()->route('usuarios.index')->with('ok', 'Usuario actualizado.');
    }

    public function destroy(Request $request, User $usuario)
    {
        $this->autorizar($request, $usuario);

        if ($usuario->id === auth()->id()) {
            return back()->with('error', 'No puedes eliminar tu propio usuario.');
        }
        if ($this->isLastActiveAdmin($usuario)) {
            return back()->with('error', 'No puedes eliminar al último administrador activo.');
        }
        ActivityLogger::record('users.deleted', "Eliminó al usuario {$usuario->name}.", $usuario, ['email' => $usuario->email, 'rol' => $usuario->rol]);
        $usuario->delete();

        return back()->with('ok', 'Usuario eliminado.');
    }

    public function toggle(Request $request, User $usuario)
    {
        $this->autorizar($request, $usuario);
        if ($usuario->id === $request->user()->id && $usuario->activo) {
            return back()->with('error', 'No puedes desactivar tu propia cuenta.');
        }
        if ($usuario->activo && $this->isLastActiveAdmin($usuario)) {
            return back()->with('error', 'No puedes desactivar al último administrador activo.');
        }

        $usuario->update(['activo' => ! $usuario->activo]);
        ActivityLogger::record('users.status_changed', ($usuario->activo ? 'Activó' : 'Desactivó')." al usuario {$usuario->name}.", $usuario, ['activo' => $usuario->activo]);

        $estado = $usuario->activo ? 'activado' : 'desactivado';

        return back()->with('ok', "Usuario {$estado}.");
    }

    public function resetPassword(Request $request, User $usuario)
    {
        $this->autorizar($request, $usuario);
        $temporaryPassword = Str::password(14, true, true, false, false);
        $usuario->update(['password' => $temporaryPassword]);

        Mail::raw(
            "Tu contraseña de acceso a ".config('app.name')." fue restablecida.\n\nContraseña temporal: {$temporaryPassword}\n\nCámbiala desde Mi cuenta después de ingresar.",
            fn ($message) => $message->to($usuario->email)->subject('Contraseña temporal de acceso')
        );
        ActivityLogger::record('users.password_reset', "Restableció la contraseña de {$usuario->name}.", $usuario);

        $response = back()->with('ok', 'Contraseña restablecida y enviada al correo del usuario.');
        if (app()->isLocal()) {
            $response->with('temporary_password', $temporaryPassword)->with('temporary_password_user', $usuario->name);
        }

        return $response;
    }

    public function resetTwoFactor(Request $request, User $usuario)
    {
        $this->autorizar($request, $usuario);
        if (! $usuario->hasTwoFactorEnabled()) {
            return back()->with('error', 'Este usuario no tiene autenticación de dos pasos activa.');
        }

        $usuario->forceFill([
            'two_factor_secret' => null,
            'two_factor_recovery_codes' => null,
            'two_factor_confirmed_at' => null,
        ])->save();
        ActivityLogger::record('users.2fa_reset', "Restableció el segundo factor de {$usuario->name}.", $usuario);

        return back()->with('ok', 'Autenticación de dos pasos restablecida.');
    }

    /** Garantiza que el usuario gestionado pertenece a la misma empresa. */
    private function autorizar(Request $request, User $usuario): void
    {
        abort_unless($usuario->empresa_id === $request->user()->empresa_id, 404);
    }

    private function isLastActiveAdmin(User $usuario): bool
    {
        return $usuario->rol === 'admin' && $usuario->activo
            && User::where('empresa_id', $usuario->empresa_id)->where('rol', 'admin')->where('activo', true)->count() <= 1;
    }

    private function syncPermissionOverrides(User $usuario, array $permissions, int $empresaId): void
    {
        UserPermissionOverride::where('user_id', $usuario->id)->delete();

        if ($usuario->rol === 'admin') {
            return;
        }

        $rolePermissions = $this->rolePermissionsFor($usuario->rol, $empresaId);
        $extraPermissions = array_values(array_diff(array_unique($permissions), $rolePermissions));

        foreach ($extraPermissions as $permiso) {
            UserPermissionOverride::create([
                'empresa_id' => $empresaId,
                'user_id' => $usuario->id,
                'permiso' => $permiso,
                'allowed' => true,
            ]);
        }
    }

    private function rolePermissionsFor(string $rol, int $empresaId): array
    {
        if ($rol === 'admin') {
            return Permisos::todos();
        }

        return PermisoRol::where('empresa_id', $empresaId)
            ->where('rol', $rol)
            ->pluck('permiso')
            ->all();
    }

    private function editableRolePermissions(Request $request): array
    {
        $roles = ['recepcionista', 'housekeeping'];
        $permissions = [];

        foreach ($roles as $rol) {
            $permissions[$rol] = $this->rolePermissionsFor($rol, $request->user()->empresa_id);
        }

        $permissions['admin'] = Permisos::todos();

        return $permissions;
    }
}
