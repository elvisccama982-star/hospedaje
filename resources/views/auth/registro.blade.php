<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="theme-color" content="#5b21b6">
    <title>Crear cuenta | Hospedaje Pro</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=DM+Sans:wght@400;500;600;700&family=Playfair+Display:wght@600;700&display=swap" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
    <style>
        :root { --ink:#182033; --muted:#697386; --purple:#6d35d9; --purple-dark:#42127d; --line:#e3e7ef; --soft:#f7f8fc; }
        * { box-sizing:border-box; }
        body { min-height:100vh; margin:0; color:var(--ink); background:var(--soft); font-family:'DM Sans',sans-serif; }
        .register-page { display:grid; grid-template-columns:minmax(390px,.9fr) minmax(560px,1.1fr); min-height:100vh; }
        .register-showcase { position:relative; display:flex; overflow:hidden; padding:clamp(34px,6vw,84px); color:#fff; background:linear-gradient(145deg,#211038 0%,#35125e 47%,#6d35d9 100%); }
        .register-showcase::before,.register-showcase::after { position:absolute; border:1px solid rgba(255,255,255,.12); border-radius:50%; content:''; }
        .register-showcase::before { right:-145px; bottom:-105px; width:440px; height:440px; }
        .register-showcase::after { right:45px; top:18%; width:180px; height:180px; background:rgba(255,255,255,.05); }
        .showcase-inner { position:relative; z-index:1; display:flex; flex-direction:column; width:100%; max-width:560px; margin:auto; }
        .brand { display:inline-flex; align-items:center; gap:12px; color:#fff; text-decoration:none; }
        .brand-mark { display:grid; place-items:center; width:44px; height:44px; border:1px solid rgba(255,255,255,.3); border-radius:14px; background:rgba(255,255,255,.15); font-size:20px; }
        .brand strong { display:block; font-size:1.05rem; letter-spacing:-.02em; }
        .brand small { display:block; margin-top:2px; color:rgba(255,255,255,.64); font-size:.73rem; }
        .showcase-copy { margin:auto 0; padding:74px 0 52px; }
        .kicker { display:inline-flex; align-items:center; gap:7px; padding:8px 12px; border:1px solid rgba(255,255,255,.2); border-radius:999px; color:#f1eaff; background:rgba(255,255,255,.08); font-size:.78rem; font-weight:600; }
        .showcase-copy h1 { max-width:520px; margin:22px 0 16px; font-family:'Playfair Display',serif; font-size:clamp(2.4rem,4vw,4.2rem); line-height:1.03; letter-spacing:-.03em; }
        .showcase-copy h1 span { color:#d9c5ff; }
        .showcase-copy p { max-width:470px; margin:0; color:rgba(255,255,255,.72); font-size:1.05rem; line-height:1.65; }
        .showcase-points { display:grid; grid-template-columns:1fr 1fr; gap:14px; }
        .showcase-point { display:flex; align-items:flex-start; gap:10px; padding:14px; border:1px solid rgba(255,255,255,.14); border-radius:15px; background:rgba(255,255,255,.07); }
        .showcase-point i { color:#d9c5ff; font-size:1.15rem; }
        .showcase-point strong { display:block; font-size:.85rem; }
        .showcase-point small { display:block; margin-top:3px; color:rgba(255,255,255,.58); font-size:.75rem; }
        .register-content { display:flex; align-items:center; justify-content:center; padding:clamp(24px,5vw,70px); }
        .register-card { width:min(100%,680px); }
        .form-top { display:flex; align-items:flex-start; justify-content:space-between; gap:18px; margin-bottom:28px; }
        .form-top h2 { margin:0; font-size:clamp(1.65rem,3vw,2.2rem); letter-spacing:-.04em; }
        .form-top p { margin:7px 0 0; color:var(--muted); font-size:.94rem; }
        .login-link { padding-top:6px; color:var(--purple); font-size:.83rem; font-weight:700; text-decoration:none; white-space:nowrap; }
        .login-link:hover { text-decoration:underline; }
        .alert-error { display:flex; gap:10px; margin-bottom:22px; padding:13px 15px; border:1px solid #f5c7c4; border-radius:13px; color:#9e2d27; background:#fff1f0; font-size:.88rem; }
        .section-label { display:flex; align-items:center; gap:10px; margin:25px 0 13px; color:#313b4e; font-size:.76rem; font-weight:800; letter-spacing:.11em; text-transform:uppercase; }
        .section-label::after { height:1px; flex:1; background:var(--line); content:''; }
        .section-label span { display:grid; place-items:center; width:25px; height:25px; border-radius:8px; color:var(--purple); background:#f0eaff; font-size:.8rem; }
        .fields { display:grid; grid-template-columns:1fr 1fr; gap:15px; }
        .field.full { grid-column:1/-1; }
        .field label { display:flex; justify-content:space-between; margin-bottom:7px; color:#354055; font-size:.8rem; font-weight:700; }
        .field label em { color:#b42318; font-style:normal; }
        .input-wrap { position:relative; }
        .input-wrap > i { position:absolute; top:50%; left:14px; color:#8c96a8; transform:translateY(-50%); pointer-events:none; }
        .input-wrap input { width:100%; min-height:46px; padding:0 14px 0 40px; border:1px solid var(--line); border-radius:12px; outline:0; color:var(--ink); background:#fff; font:inherit; font-size:.9rem; transition:.2s; }
        .input-wrap input:focus { border-color:#8b5cf6; box-shadow:0 0 0 4px rgba(139,92,246,.11); }
        .input-wrap input.is-invalid { border-color:#e0524d; }
        .field-error { display:block; margin-top:5px; color:#b42318; font-size:.73rem; }
        .password-toggle { position:absolute; top:50%; right:13px; padding:0; border:0; color:#8c96a8; background:none; transform:translateY(-50%); }
        .has-toggle input { padding-right:42px; }
        .plans { display:grid; grid-template-columns:repeat(3,1fr); gap:12px; }
        .plan { position:relative; display:block; min-height:122px; padding:15px; border:1.5px solid var(--line); border-radius:15px; cursor:pointer; transition:.2s; }
        .plan:hover,.plan.selected { border-color:#8b5cf6; box-shadow:0 0 0 3px rgba(139,92,246,.1); }
        .plan input { position:absolute; top:15px; right:15px; accent-color:var(--purple); }
        .plan-name { padding-right:20px; font-size:.88rem; font-weight:800; }
        .plan-price { margin:11px 0 5px; color:var(--purple); font-size:1.05rem; font-weight:800; }
        .plan-price small { color:var(--muted); font-size:.7rem; font-weight:500; }
        .plan-meta { color:var(--muted); font-size:.7rem; }
        .submit { display:flex; align-items:center; justify-content:center; gap:8px; width:100%; min-height:50px; margin-top:28px; border:0; border-radius:13px; color:#fff; background:linear-gradient(135deg,#6d35d9,#8b5cf6); box-shadow:0 10px 22px rgba(109,53,217,.22); font:inherit; font-weight:800; cursor:pointer; transition:.2s; }
        .submit:hover { transform:translateY(-1px); background:linear-gradient(135deg,#5b21b6,#7c3aed); }
        .submit:disabled { cursor:wait; opacity:.72; transform:none; }
        .privacy { margin:13px 0 0; color:var(--muted); font-size:.75rem; line-height:1.5; text-align:center; }
        .privacy i { color:#16805b; }
        @media (max-width:1000px) { .register-page { grid-template-columns:1fr; } .register-showcase { min-height:390px; padding:34px 28px; } .showcase-inner { max-width:700px; } .showcase-copy { padding:54px 0 34px; } .register-content { padding:38px 24px 55px; } }
        @media (max-width:590px) { .register-showcase { min-height:unset; } .showcase-copy { padding:50px 0 30px; } .showcase-copy h1 { font-size:2.45rem; } .showcase-points,.fields,.plans { grid-template-columns:1fr; } .field.full { grid-column:auto; } .form-top { display:block; } .login-link { display:inline-block; margin-top:13px; } .register-content { padding:30px 17px 45px; } }
    </style>
</head>
<body>
    <main class="register-page">
        <section class="register-showcase">
            <div class="showcase-inner">
                <a href="{{ route('landing') }}" class="brand" aria-label="Ir al inicio">
                    <span class="brand-mark"><i class="bi bi-buildings-fill"></i></span>
                    <span><strong>Hospedaje Pro</strong><small>Gestión hotelera inteligente</small></span>
                </a>

                <div class="showcase-copy">
                    <span class="kicker"><i class="bi bi-stars"></i> Comienza sin compromiso</span>
                    <h1>Haz que tu hospedaje <span>funcione mejor.</span></h1>
                    <p>Organiza reservas, habitaciones, huéspedes y caja desde un solo lugar. Configura tu cuenta en minutos y empieza a trabajar con más claridad.</p>
                </div>

                <div class="showcase-points">
                    <div class="showcase-point"><i class="bi bi-lightning-charge-fill"></i><div><strong>Configuración rápida</strong><small>Tu operación lista en minutos.</small></div></div>
                    <div class="showcase-point"><i class="bi bi-shield-check"></i><div><strong>Información protegida</strong><small>Datos separados y seguros.</small></div></div>
                    <div class="showcase-point"><i class="bi bi-calendar2-check"></i><div><strong>30 días gratis</strong><small>Prueba todas las funciones.</small></div></div>
                    <div class="showcase-point"><i class="bi bi-arrow-up-right-circle"></i><div><strong>Crece a tu ritmo</strong><small>Cambia de plan cuando quieras.</small></div></div>
                </div>
            </div>
        </section>

        <section class="register-content">
            <div class="register-card">
                <div class="form-top">
                    <div><h2>Crea tu cuenta</h2><p>Registra tu hospedaje y comienza tu prueba gratuita.</p></div>
                    <a href="{{ route('login') }}" class="login-link">Ya tengo cuenta <i class="bi bi-arrow-up-right"></i></a>
                </div>

                @if ($errors->any())
                    <div class="alert-error"><i class="bi bi-exclamation-circle-fill"></i><span>{{ $errors->first() }}</span></div>
                @endif

                <form method="POST" action="{{ route('registro') }}" id="register-form">
                    @csrf
                    <div class="section-label"><span>1</span> Datos del hospedaje</div>
                    <div class="fields">
                        <div class="field full"><label for="empresa_nombre">Nombre del hotel <em>*</em></label><div class="input-wrap"><i class="bi bi-building"></i><input id="empresa_nombre" name="empresa_nombre" value="{{ old('empresa_nombre') }}" placeholder="Ej. Hotel Las Palmas" autocomplete="organization" class="{{ $errors->has('empresa_nombre') ? 'is-invalid' : '' }}" required></div>@error('empresa_nombre')<small class="field-error">{{ $message }}</small>@enderror</div>
                        <div class="field"><label for="ruc">RUC <span>Opcional</span></label><div class="input-wrap"><i class="bi bi-card-text"></i><input id="ruc" name="ruc" value="{{ old('ruc') }}" placeholder="20123456789" inputmode="numeric"></div></div>
                        <div class="field"><label for="empresa_telefono">Teléfono <span>Opcional</span></label><div class="input-wrap"><i class="bi bi-telephone"></i><input id="empresa_telefono" name="empresa_telefono" value="{{ old('empresa_telefono') }}" placeholder="999 999 999" autocomplete="tel"></div></div>
                    </div>

                    <div class="section-label"><span>2</span> Cuenta administradora</div>
                    <div class="fields">
                        <div class="field full"><label for="name">Tu nombre <em>*</em></label><div class="input-wrap"><i class="bi bi-person"></i><input id="name" name="name" value="{{ old('name') }}" placeholder="Nombre y apellido" autocomplete="name" required></div></div>
                        <div class="field full"><label for="email">Correo electrónico <em>*</em></label><div class="input-wrap"><i class="bi bi-envelope"></i><input id="email" type="email" name="email" value="{{ old('email') }}" placeholder="tucorreo@hotel.com" autocomplete="email" required></div></div>
                        <div class="field"><label for="password">Contraseña <em>*</em></label><div class="input-wrap has-toggle"><i class="bi bi-lock"></i><input id="password" type="password" name="password" minlength="6" placeholder="Mínimo 6 caracteres" autocomplete="new-password" required><button type="button" class="password-toggle" data-target="password" aria-label="Mostrar contraseña"><i class="bi bi-eye"></i></button></div></div>
                        <div class="field"><label for="password_confirmation">Confirmar contraseña <em>*</em></label><div class="input-wrap has-toggle"><i class="bi bi-lock-fill"></i><input id="password_confirmation" type="password" name="password_confirmation" minlength="6" placeholder="Repite tu contraseña" autocomplete="new-password" required><button type="button" class="password-toggle" data-target="password_confirmation" aria-label="Mostrar contraseña"><i class="bi bi-eye"></i></button></div></div>
                    </div>

                    @if ($planes->count())
                        <div class="section-label"><span>3</span> Elige tu plan</div>
                        <div class="plans">
                            @foreach ($planes as $i => $plan)
                                <label class="plan {{ old('plan_id', $selectedPlan?->id ?? ($i === 0 ? $plan->id : null)) == $plan->id ? 'selected' : '' }}">
                                    <input type="radio" name="plan_id" value="{{ $plan->id }}" {{ old('plan_id', $selectedPlan?->id ?? ($i === 0 ? $plan->id : null)) == $plan->id ? 'checked' : '' }}>
                                    <div class="plan-name">{{ $plan->nombre }}</div>
                                    <div class="plan-price">@if ($plan->precio_mensual > 0) S/ {{ number_format($plan->precio_mensual, 0) }}<small>/mes</small> @else Gratis @endif</div>
                                    <div class="plan-meta"><i class="bi bi-door-open"></i> {{ $plan->limiteHabitaciones() }} hab · <i class="bi bi-people"></i> {{ $plan->limiteUsuarios() }} usuarios</div>
                                </label>
                            @endforeach
                        </div>
                    @endif

                    <button type="submit" class="submit" id="register-submit"><i class="bi bi-rocket-takeoff"></i><span>Crear mi cuenta gratis</span></button>
                    <p class="privacy"><i class="bi bi-shield-lock-fill me-1"></i> Al registrarte aceptas el tratamiento de tus datos para gestionar tu cuenta.</p>
                </form>
            </div>
        </section>
    </main>

    <script>
        document.querySelectorAll('.plan input').forEach(function (input) {
            input.addEventListener('change', function () {
                document.querySelectorAll('.plan').forEach(function (plan) { plan.classList.remove('selected'); });
                input.closest('.plan').classList.add('selected');
            });
        });
        document.querySelectorAll('.password-toggle').forEach(function (button) {
            button.addEventListener('click', function () {
                const input = document.getElementById(button.dataset.target);
                const icon = button.querySelector('i');
                input.type = input.type === 'password' ? 'text' : 'password';
                icon.classList.toggle('bi-eye');
                icon.classList.toggle('bi-eye-slash');
            });
        });
        document.getElementById('register-form').addEventListener('submit', function () {
            const button = document.getElementById('register-submit');
            button.disabled = true;
            button.innerHTML = '<span class="spinner-border spinner-border-sm"></span><span>Creando cuenta...</span>';
        });
    </script>
</body>
</html>
