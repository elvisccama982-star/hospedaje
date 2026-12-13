<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Acceso de la app móvil: igual que el panel web (usuario activo, con empresa
 * y suscripción vigente) pero respondiendo JSON en lugar de redirigir.
 */
class EnsureAppAccess
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if (! $user || ! $user->activo) {
            return response()->json(['ok' => false, 'mensaje' => 'Tu cuenta está desactivada.'], 403);
        }
        if ($user->rol === 'superadmin' || ! $user->empresa_id) {
            return response()->json(['ok' => false, 'mensaje' => 'Esta cuenta no pertenece a un hotel.'], 403);
        }
        if ($user->empresa && ! $user->empresa->vigente()) {
            return response()->json(['ok' => false, 'mensaje' => 'La suscripción del hotel venció. Renuévala desde el panel web.'], 402);
        }

        $user->forceFill(['last_seen_at' => now()])->saveQuietly();

        return $next($request);
    }
}
