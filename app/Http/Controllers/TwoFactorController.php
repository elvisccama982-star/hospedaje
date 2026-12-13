<?php

namespace App\Http\Controllers;

use App\Services\ActivityLogger;
use App\Services\TotpService;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;

class TwoFactorController extends Controller
{
    public function show(Request $request, TotpService $totp)
    {
        $user = $request->user();
        $secret = null;
        $uri = null;
        $qrSvg = null;

        if (! $user->hasTwoFactorEnabled()) {
            $secret = $request->session()->get('two_factor_setup_secret') ?: $totp->generateSecret();
            $request->session()->put('two_factor_setup_secret', $secret);
            $uri = $totp->provisioningUri($secret, $user->email, config('app.name'));
            $qrSvg = $totp->qrSvg($uri);
        }

        return view('cuenta.two-factor', compact('user', 'secret', 'uri', 'qrSvg'));
    }

    public function enable(Request $request, TotpService $totp)
    {
        $data = $request->validate(['code' => ['required', 'digits:6']]);
        $secret = $request->session()->get('two_factor_setup_secret');

        if (! $secret || ! $totp->verify($secret, $data['code'])) {
            throw ValidationException::withMessages(['code' => 'El código no coincide. Revisa la hora del teléfono e inténtalo nuevamente.']);
        }

        $codes = $totp->generateRecoveryCodes();
        $user = $request->user();
        $user->forceFill([
            'two_factor_secret' => $secret,
            'two_factor_recovery_codes' => $totp->hashRecoveryCodes($codes),
            'two_factor_confirmed_at' => now(),
        ])->save();
        $request->session()->forget('two_factor_setup_secret');
        ActivityLogger::record('security.2fa_enabled', 'Activó la autenticación de dos pasos.', $user);

        return redirect()->route('cuenta.2fa')->with('ok', 'Autenticación de dos pasos activada.')->with('recovery_codes', $codes);
    }

    public function disable(Request $request, TotpService $totp)
    {
        $data = $request->validate([
            'current_password' => ['required', 'current_password'],
            'code' => ['required', 'string', 'max:30'],
        ], ['current_password.current_password' => 'La contraseña actual no es correcta.']);

        $user = $request->user();
        if (! $this->verifyCode($user, $data['code'], $totp)) {
            throw ValidationException::withMessages(['code' => 'El código de verificación no es válido.']);
        }

        $user->forceFill([
            'two_factor_secret' => null,
            'two_factor_recovery_codes' => null,
            'two_factor_confirmed_at' => null,
        ])->save();
        ActivityLogger::record('security.2fa_disabled', 'Desactivó la autenticación de dos pasos.', $user);

        return redirect()->route('cuenta')->with('ok', 'Autenticación de dos pasos desactivada.');
    }

    public function regenerate(Request $request, TotpService $totp)
    {
        $data = $request->validate([
            'current_password' => ['required', 'current_password'],
            'code' => ['required', 'string', 'max:30'],
        ]);
        $user = $request->user();

        if (! $this->verifyCode($user, $data['code'], $totp)) {
            throw ValidationException::withMessages(['code' => 'El código de verificación no es válido.']);
        }

        $codes = $totp->generateRecoveryCodes();
        $user->two_factor_recovery_codes = $totp->hashRecoveryCodes($codes);
        $user->save();
        ActivityLogger::record('security.recovery_regenerated', 'Regeneró sus códigos de recuperación.', $user);

        return back()->with('ok', 'Códigos de recuperación renovados.')->with('recovery_codes', $codes);
    }

    private function verifyCode($user, string $code, TotpService $totp): bool
    {
        if ($totp->verify($user->two_factor_secret, $code)) {
            return true;
        }

        $remaining = $totp->consumeRecoveryCode($user->two_factor_recovery_codes ?? [], $code);
        if ($remaining === false) {
            return false;
        }

        $user->two_factor_recovery_codes = $remaining;
        $user->saveQuietly();

        return true;
    }
}
