<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Verificación en dos pasos | Hospedaje Pro</title>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
    <link href="{{ asset('css/landing.css') }}" rel="stylesheet">
</head>
<body class="m-body login-page">
<main class="login-shell">
    <section class="login-showcase" aria-label="Seguridad de Hospedaje Pro">
        <div class="login-showcase-glow login-showcase-glow-one"></div>
        <div class="login-showcase-content">
            <a href="{{ route('landing') }}" class="login-brand"><span class="login-brand-mark"><i class="bi bi-buildings-fill"></i></span><span><strong>Hospedaje Pro</strong><small>Gestión hotelera</small></span></a>
            <div class="login-showcase-copy"><span class="login-kicker"><i class="bi bi-shield-check"></i> CUENTA PROTEGIDA</span><h2>Una verificación adicional mantiene seguro tu hotel.</h2><p>Confirma el código de tu aplicación autenticadora para completar el acceso.</p></div>
        </div>
    </section>
    <section class="login-access">
        <div class="login-access-inner">
            <div class="login-form-heading"><span class="login-access-kicker">VERIFICACIÓN 2FA</span><h1>Confirma que eres tú</h1><p>Ingresa el código de seis dígitos o uno de tus códigos de recuperación.</p></div>
            @if ($errors->any())<div class="login-alert" role="alert"><span><i class="bi bi-exclamation-circle-fill"></i></span><div><strong>Código no válido</strong><p>{{ $errors->first() }}</p></div></div>@endif
            <form method="POST" action="{{ route('two-factor.verify') }}" class="login-form">
                @csrf
                <div class="login-field"><label for="code">Código de seguridad</label><div class="login-input"><i class="bi bi-shield-lock"></i><input id="code" name="code" inputmode="numeric" autocomplete="one-time-code" placeholder="000000" maxlength="30" required autofocus></div></div>
                <button class="login-submit"><span>Verificar y continuar</span><i class="bi bi-arrow-right"></i></button>
            </form>
            <form method="POST" action="{{ route('two-factor.cancel') }}" class="mt-3">@csrf @method('DELETE')<button class="login-back" style="border:0;background:transparent"><i class="bi bi-arrow-left"></i> Cancelar e iniciar nuevamente</button></form>
            <footer class="login-footer">© {{ date('Y') }} Hospedaje Pro <span></span> Acceso protegido.</footer>
        </div>
    </section>
</main>
</body>
</html>
