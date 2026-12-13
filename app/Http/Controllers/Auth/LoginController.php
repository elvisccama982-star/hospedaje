<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Services\ActivityLogger;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\ValidationException;

class LoginController extends Controller
{
    public function show()
    {
        return view('auth.login');
    }

    public function login(Request $request)
    {
        $credentials = $request->validate([
            'email' => ['required', 'email'],
            'password' => ['required'],
        ], [], [
            'email' => 'correo',
            'password' => 'contraseña',
        ]);

        $remember = $request->boolean('remember');

        if (! Auth::attempt($credentials, $remember)) {
            throw ValidationException::withMessages([
                'email' => 'Las credenciales no coinciden con nuestros registros.',
            ]);
        }

        if (! Auth::user()->activo) {
            Auth::logout();
            throw ValidationException::withMessages([
                'email' => 'Tu cuenta está desactivada. Contacta al administrador.',
            ]);
        }

        $user = Auth::user();
        if ($user->hasTwoFactorEnabled()) {
            $intended = $request->session()->get('url.intended', route('dashboard'));
            Auth::logout();
            $request->session()->regenerate();
            $request->session()->put([
                'two_factor.user_id' => $user->id,
                'two_factor.remember' => $remember,
                'two_factor.intended' => $intended,
            ]);

            return redirect()->route('two-factor.challenge');
        }

        $request->session()->regenerate();

        $user->forceFill(['last_login_at' => now(), 'last_seen_at' => now()])->saveQuietly();
        ActivityLogger::record('auth.login', 'Inició sesión en el sistema.', $user, actor: $user);

        if ($user->rol === 'superadmin') {
            return redirect()->route('plataforma.dashboard');
        }

        return redirect()->intended(route('dashboard'));
    }

    public function logout(Request $request)
    {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('login');
    }
}
