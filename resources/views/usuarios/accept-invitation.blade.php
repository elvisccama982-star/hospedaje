<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Aceptar invitación | Hospedaje Pro</title>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
    <link href="{{ asset('css/landing.css') }}" rel="stylesheet">
</head>
<body class="m-body login-page">
<main class="login-shell">
    <section class="login-showcase" aria-label="Invitación al hotel">
        <div class="login-showcase-glow login-showcase-glow-one"></div>
        <div class="login-showcase-content">
            <a href="{{ route('landing') }}" class="login-brand"><span class="login-brand-mark"><i class="bi bi-buildings-fill"></i></span><span><strong>Hospedaje Pro</strong><small>Gestión hotelera</small></span></a>
            <div class="login-showcase-copy"><span class="login-kicker"><i class="bi bi-person-check"></i> INVITACIÓN DE EQUIPO</span><h2>{{ $invitation->empresa?->nombre ?? 'Tu hotel' }} te espera.</h2><p>Completa tu perfil para empezar a trabajar como {{ ucfirst($invitation->rol) }}.</p></div>
        </div>
    </section>
    <section class="login-access">
        <div class="login-access-inner">
            <div class="login-form-heading"><span class="login-access-kicker">CREAR ACCESO</span><h1>Activa tu cuenta</h1><p>La invitación corresponde a <strong>{{ $invitation->email }}</strong>.</p></div>
            @if ($errors->any())<div class="login-alert" role="alert"><span><i class="bi bi-exclamation-circle-fill"></i></span><div><strong>Revisa los datos</strong><p>{{ $errors->first() }}</p></div></div>@endif
            <form method="POST" action="{{ route('invitaciones.register', $token) }}" class="login-form">
                @csrf
                <div class="login-field"><label for="name">Nombre completo</label><div class="login-input"><i class="bi bi-person"></i><input id="name" name="name" value="{{ old('name', $invitation->name) }}" required autofocus></div></div>
                <div class="login-field"><label for="telefono">Teléfono</label><div class="login-input"><i class="bi bi-phone"></i><input id="telefono" name="telefono" value="{{ old('telefono', $invitation->telefono) }}"></div></div>
                <div class="login-field"><label for="password">Contraseña</label><div class="login-input"><i class="bi bi-lock"></i><input id="password" type="password" name="password" minlength="8" required></div></div>
                <div class="login-field"><label for="password_confirmation">Confirmar contraseña</label><div class="login-input"><i class="bi bi-shield-check"></i><input id="password_confirmation" type="password" name="password_confirmation" minlength="8" required></div></div>
                <button class="login-submit"><span>Crear cuenta e ingresar</span><i class="bi bi-arrow-right"></i></button>
            </form>
            <footer class="login-footer">La invitación vence {{ $invitation->expires_at->diffForHumans() }}.</footer>
        </div>
    </section>
</main>
</body>
</html>
