<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="theme-color" content="#7c3aed" id="login-theme-color">
    <title>Iniciar sesión | Hospedaje Pro</title>
    <script>
        (() => {
            try {
                const root = document.documentElement;
                const theme = localStorage.getItem('hp-theme') || 'light';
                const accent = localStorage.getItem('hp-accent') || 'violet';

                root.dataset.hpTheme = theme;
                root.dataset.hpAccent = accent;
                root.style.colorScheme = theme === 'dark' ? 'dark' : 'light';
            } catch (_) {
                document.documentElement.dataset.hpTheme = 'light';
                document.documentElement.dataset.hpAccent = 'violet';
                document.documentElement.style.colorScheme = 'light';
            }
        })();
    </script>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
    <link href="{{ asset('css/landing.css') }}" rel="stylesheet">
</head>
<body class="m-body login-page">
<main class="login-shell">
    <section class="login-showcase" aria-label="Hospedaje Pro">
        <div class="login-showcase-glow login-showcase-glow-one"></div>
        <div class="login-showcase-glow login-showcase-glow-two"></div>

        <div class="login-showcase-content">
            <a href="{{ route('landing') }}" class="login-brand" aria-label="Ir al inicio de Hospedaje Pro">
                <span class="login-brand-mark"><i class="bi bi-buildings-fill"></i></span>
                <span>
                    <strong>Hospedaje Pro</strong>
                    <small>Gestión hotelera</small>
                </span>
            </a>

            <div class="login-showcase-copy">
                <span class="login-kicker"><i class="bi bi-stars"></i> Todo tu hotel en un solo lugar</span>
                <h2>Una operación más clara.<br><span>Una atención memorable.</span></h2>
                <p>Reservas, habitaciones, limpieza y caja conectadas para que tu equipo trabaje con confianza.</p>
            </div>

            <div class="login-dashboard-preview" aria-label="Vista previa del resumen operativo">
                <div class="login-preview-head">
                    <div>
                        <span>Resumen operativo</span>
                        <strong>Vista general de hoy</strong>
                    </div>
                    <span class="login-live"><i></i> En vivo</span>
                </div>

                <div class="login-preview-body">
                    <div class="login-occupancy">
                        <div class="login-occupancy-ring">
                            <span><strong>78%</strong><small>Ocupación</small></span>
                        </div>
                        <div class="login-occupancy-copy">
                            <strong>25 de 32</strong>
                            <span>habitaciones ocupadas</span>
                            <em><i class="bi bi-arrow-up-right"></i> 8% esta semana</em>
                        </div>
                    </div>

                    <div class="login-preview-metrics">
                        <div><span class="is-green"><i class="bi bi-door-open"></i></span><strong>7</strong><small>Disponibles</small></div>
                        <div><span class="is-blue"><i class="bi bi-calendar-check"></i></span><strong>6</strong><small>Llegadas</small></div>
                        <div><span class="is-amber"><i class="bi bi-suitcase-lg"></i></span><strong>4</strong><small>Salidas</small></div>
                    </div>
                </div>
            </div>

            <div class="login-trust-row">
                <span><i class="bi bi-shield-check"></i> Datos protegidos</span>
                <span><i class="bi bi-cloud-check"></i> Acceso desde cualquier lugar</span>
            </div>
        </div>
    </section>

    <section class="login-access">
        <div class="login-access-inner">
            <div class="login-mobile-brand">
                <a href="{{ route('landing') }}" class="login-brand">
                    <span class="login-brand-mark"><i class="bi bi-buildings-fill"></i></span>
                    <span><strong>Hospedaje Pro</strong><small>Gestión hotelera</small></span>
                </a>
            </div>

            <a href="{{ route('landing') }}" class="login-back"><i class="bi bi-arrow-left"></i> Volver al sitio</a>

            <div class="login-form-heading">
                <span class="login-access-kicker">ACCESO SEGURO</span>
                <h1>Bienvenido de nuevo</h1>
                <p>Ingresa tus datos para continuar a tu panel.</p>
            </div>

            @if ($errors->any())
                <div class="login-alert" role="alert">
                    <span><i class="bi bi-exclamation-circle-fill"></i></span>
                    <div><strong>No pudimos iniciar sesión</strong><p>{{ $errors->first() }}</p></div>
                </div>
            @endif

            <form method="POST" action="{{ route('login') }}" class="login-form">
                @csrf
                <div class="login-field">
                    <label for="email">Correo electrónico</label>
                    <div class="login-input {{ $errors->has('email') ? 'has-error' : '' }}">
                        <i class="bi bi-envelope"></i>
                        <input type="email" name="email" id="email" value="{{ old('email') }}" placeholder="nombre@hotel.com" autocomplete="email" required autofocus>
                    </div>
                </div>

                <div class="login-field">
                    <div class="login-label-row">
                        <label for="password">Contraseña</label>
                        <span><i class="bi bi-shield-lock"></i> Conexión protegida</span>
                    </div>
                    <div class="login-input">
                        <i class="bi bi-lock"></i>
                        <input type="password" name="password" id="password" placeholder="Ingresa tu contraseña" autocomplete="current-password" required>
                        <button type="button" class="login-password-toggle" aria-label="Mostrar contraseña" aria-pressed="false">
                            <i class="bi bi-eye"></i>
                        </button>
                    </div>
                </div>

                <label class="login-remember">
                    <input type="checkbox" name="remember" value="1">
                    <span class="login-check"><i class="bi bi-check"></i></span>
                    <span>Mantener mi sesión iniciada</span>
                </label>

                <button type="submit" class="login-submit">
                    <span>Ingresar al sistema</span>
                    <i class="bi bi-arrow-right"></i>
                </button>
            </form>

            <div class="login-security-strip" aria-label="Beneficios de seguridad">
                <span><i class="bi bi-shield-check"></i> Sesión segura</span>
                <span><i class="bi bi-moon-stars"></i> Tema sincronizado</span>
                <span><i class="bi bi-phone"></i> Responsive</span>
            </div>

            <div class="login-divider"><span>o prueba una cuenta demo</span></div>

            <div class="login-demo-grid" aria-label="Cuentas de demostración">
                <button type="button" class="login-demo-option" data-email="admin@hospedaje.com">
                    <span class="login-demo-icon is-admin"><i class="bi bi-command"></i></span>
                    <span class="login-demo-copy"><strong>Administrador</strong><small>Control completo del hotel</small></span>
                    <i class="bi bi-chevron-right"></i>
                </button>
                <button type="button" class="login-demo-option" data-email="recepcion@hospedaje.com">
                    <span class="login-demo-icon is-reception"><i class="bi bi-bell"></i></span>
                    <span class="login-demo-copy"><strong>Recepción</strong><small>Reservas y atención diaria</small></span>
                    <i class="bi bi-chevron-right"></i>
                </button>
            </div>
            <p class="login-demo-status" aria-live="polite"></p>

            <div class="login-register-callout">
                <span class="login-register-icon"><i class="bi bi-building-add"></i></span>
                <div><strong>¿Aún no tienes una cuenta?</strong><p>Configura tu hotel y empieza a gestionar hoy.</p></div>
                <a href="{{ route('registro') }}">Crear cuenta <i class="bi bi-arrow-up-right"></i></a>
            </div>

            <footer class="login-footer">© {{ date('Y') }} Hospedaje Pro <span></span> Gestión simple, operación eficiente.</footer>
        </div>
    </section>
</main>

<script>
    const emailInput = document.getElementById('email');
    const passwordInput = document.getElementById('password');
    const passwordToggle = document.querySelector('.login-password-toggle');
    const demoStatus = document.querySelector('.login-demo-status');
    const themeMeta = document.getElementById('login-theme-color');

    const refreshThemeColor = () => {
        const root = document.documentElement;
        if (themeMeta) {
            const color = getComputedStyle(root).getPropertyValue('--hp-primary').trim();
            if (color) {
                themeMeta.setAttribute('content', color);
            }
        }
    };

    refreshThemeColor();

    passwordToggle?.addEventListener('click', () => {
        const showPassword = passwordInput.type === 'password';
        passwordInput.type = showPassword ? 'text' : 'password';
        passwordToggle.setAttribute('aria-pressed', String(showPassword));
        passwordToggle.setAttribute('aria-label', showPassword ? 'Ocultar contraseña' : 'Mostrar contraseña');
        passwordToggle.querySelector('i').className = showPassword ? 'bi bi-eye-slash' : 'bi bi-eye';
        passwordInput.focus();
    });

    document.querySelectorAll('.login-demo-option').forEach(option => {
        option.addEventListener('click', () => {
            document.querySelectorAll('.login-demo-option').forEach(item => item.classList.remove('is-selected'));
            option.classList.add('is-selected');
            emailInput.value = option.dataset.email;
            passwordInput.value = 'password';
            demoStatus.textContent = `Datos de ${option.querySelector('strong').textContent} cargados. Ya puedes ingresar.`;
            passwordInput.focus();
        });
    });
</script>
</body>
</html>
