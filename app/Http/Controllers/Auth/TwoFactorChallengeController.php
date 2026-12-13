<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Services\ActivityLogger;
use App\Services\TotpService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\ValidationException;

class TwoFactorChallengeController extends Controller
{
    public function show(Request $request)
    {
        abort_unless($request->session()->has('two_factor.user_id'), 404);

        return view('auth.two-factor-challenge');
    }

    public function store(Request $request, TotpService $totp)
    {
        $data = $request->validate(['code' => ['required', 'string', 'max:30']]);
        $user = User::find($request->session()->get('two_factor.user_id'));

        if (! $user || ! $user->activo || ! $user->hasTwoFactorEnabled()) {
            $request->session()->forget('two_factor');
            throw ValidationException::withMessages(['code' => 'La sesión de verificación ya no es válida.']);
        }

        $valid = $totp->verify($user->two_factor_secret, $data['code']);
        if (! $valid) {
            $remaining = $totp->consumeRecoveryCode($user->two_factor_recovery_codes ?? [], $data['code']);
            if ($remaining !== false) {
                $user->two_factor_recovery_codes = $remaining;
                $user->saveQuietly();
                $valid = true;
            }
        }

        if (! $valid) {
            throw ValidationException::withMessages(['code' => 'El código de verificación no es válido.']);
        }

        $remember = (bool) $request->session()->pull('two_factor.remember', false);
        $intended = $request->session()->pull('two_factor.intended', route('dashboard'));
        $request->session()->forget('two_factor.user_id');
        Auth::login($user, $remember);
        $request->session()->regenerate();
        $user->forceFill(['last_login_at' => now(), 'last_seen_at' => now()])->saveQuietly();
        ActivityLogger::record('auth.login_2fa', 'Inició sesión con autenticación de dos pasos.', $user, actor: $user);

        return redirect()->to($user->rol === 'superadmin' ? route('plataforma.dashboard') : $intended);
    }

    public function cancel(Request $request)
    {
        $request->session()->forget('two_factor');

        return redirect()->route('login');
    }
}
