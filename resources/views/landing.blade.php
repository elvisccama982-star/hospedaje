<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Hospedaje Pro — Gestiona tu hotel de forma inteligente</title>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
    <link href="{{ asset('css/landing.css') }}" rel="stylesheet">
</head>
<body class="m-body">

<!-- Navbar -->
<nav class="m-nav" id="nav">
    <a href="{{ route('landing') }}" class="m-brand"><span class="m-logo"><i class="bi bi-buildings-fill"></i></span> <span>Hospedaje Pro<small>Gestión hotelera</small></span></a>
    <div class="m-navlinks">
        <a href="{{ route('marketing.demo') }}">Demo</a>
        <a href="{{ route('download') }}">App móvil</a>
        <a href="{{ route('marketing.funciones') }}">Funciones</a>
        <a href="{{ route('marketing.precios') }}">Precios</a>
        <a href="{{ route('login') }}">Iniciar sesión</a>
        <a href="{{ route('registro') }}" class="m-btn m-btn-brand"><i class="bi bi-rocket-takeoff"></i> Prueba gratis</a>
    </div>
    <button class="m-menu-toggle" type="button" aria-label="Abrir menú"><i class="bi bi-list"></i></button>
</nav>

<!-- Hero -->
<header class="m-hero">
    <div class="m-hero-inner">
        <div class="m-hero-copy">
            <span class="m-badge"><i class="bi bi-stars"></i> Gestión hotelera simple y poderosa</span>
            <h1>Más reservas.<br><span class="m-gradient-text">Menos complicaciones.</span></h1>
            <p class="lead">Centraliza reservas, habitaciones, huéspedes, facturación y limpieza en una plataforma creada para que tu equipo trabaje mejor.</p>
            <div class="m-hero-cta">
                <a href="{{ route('registro') }}" class="m-btn m-btn-gold"><i class="bi bi-rocket-takeoff"></i> Probar gratis 30 días</a>
                <a href="#funciones" class="m-btn m-btn-ghost"><i class="bi bi-play-circle"></i> Conoce la plataforma</a>
            </div>
            <div class="m-proof"><span><i class="bi bi-check-circle-fill"></i> Sin tarjeta de crédito</span><span><i class="bi bi-check-circle-fill"></i> Configuración en minutos</span></div>
        </div>
        <div class="m-hero-visual" aria-label="Vista previa del panel de Hospedaje Pro">
            <div class="m-dashboard-window">
                <div class="m-window-top"><span class="m-window-dots"><i></i><i></i><i></i></span><span>Panel de hospedaje</span><i class="bi bi-three-dots"></i></div>
                <div class="m-dashboard-body">
                    <div class="m-dashboard-sidebar"><strong><i class="bi bi-buildings-fill"></i> HP</strong><span class="active"><i class="bi bi-grid"></i></span><span><i class="bi bi-calendar3"></i></span><span><i class="bi bi-door-open"></i></span><span><i class="bi bi-receipt"></i></span></div>
                    <div class="m-dashboard-content"><div class="m-dashboard-heading"><div><small>Resumen operativo</small><strong>Buenos días, administrador</strong></div><span><i class="bi bi-bell"></i></span></div><div class="m-mini-metrics"><div><i class="bi bi-calendar-check"></i><small>Reservas hoy</small><strong>24</strong><em>+12%</em></div><div><i class="bi bi-door-open"></i><small>Ocupación</small><strong>78%</strong><em>+8%</em></div><div><i class="bi bi-cash-stack"></i><small>Ingresos</small><strong>S/ 8.4k</strong><em>+16%</em></div></div><div class="m-chart"><div><strong>Ocupación semanal</strong><small>Últimos 7 días</small></div><div class="m-chart-bars"><i style="height:38%"></i><i style="height:55%"></i><i style="height:47%"></i><i style="height:72%"></i><i style="height:63%"></i><i style="height:88%"></i><i style="height:76%"></i></div></div></div>
                </div>
            </div>
            <div class="m-float-card"><span><i class="bi bi-check-circle-fill"></i></span><div><strong>Reserva confirmada</strong><small>Habitación 204 · Ahora</small></div></div>
        </div>
    </div>
    <div class="m-stats"><div class="m-stat"><div class="n"><span>500+</span></div><div class="l">Hoteles activos</div></div><div class="m-stat"><div class="n"><span>120k+</span></div><div class="l">Reservas gestionadas</div></div><div class="m-stat"><div class="n"><span>99.9%</span></div><div class="l">Disponibilidad</div></div><div class="m-stat"><div class="n"><span>30 días</span></div><div class="l">Prueba gratuita</div></div></div>
</header>

<section class="m-how" id="como-funciona">
    <div class="m-section m-section-tight">
        <span class="m-eyebrow"><i class="bi bi-magic"></i> Empieza en minutos</span>
        <h2>Del desorden a una operación clara</h2>
        <p class="sub">Hospedaje Pro acompaña a tu equipo desde la primera configuración hasta la gestión diaria.</p>
        <div class="m-step-grid">
            <article class="m-step"><span class="m-step-number">01</span><div class="m-step-icon"><i class="bi bi-building-add"></i></div><h3>Registra tu hospedaje</h3><p>Crea tu cuenta, agrega los datos de tu negocio y elige el plan que necesitas.</p></article>
            <article class="m-step"><span class="m-step-number">02</span><div class="m-step-icon"><i class="bi bi-sliders2"></i></div><h3>Configura tu operación</h3><p>Define habitaciones, usuarios, tarifas, horarios y permisos en un solo lugar.</p></article>
            <article class="m-step"><span class="m-step-number">03</span><div class="m-step-icon"><i class="bi bi-graph-up-arrow"></i></div><h3>Crece con información</h3><p>Controla reservas, ingresos y tareas diarias desde cualquier dispositivo.</p></article>
        </div>
    </div>
</section>

<section class="m-social-proof">
    <div class="m-social-inner">
        <div><span class="m-eyebrow"><i class="bi bi-heart-fill"></i> Diseñado para equipos reales</span><h2>Todo lo que tu equipo necesita para trabajar mejor</h2></div>
        <div class="m-proof-list"><span><i class="bi bi-check2"></i> Recepción más rápida</span><span><i class="bi bi-check2"></i> Menos errores de disponibilidad</span><span><i class="bi bi-check2"></i> Decisiones con datos</span></div>
    </div>
</section>

<section class="m-demo" id="demo">
    <div class="m-section m-section-tight">
        <span class="m-eyebrow"><i class="bi bi-window-stack"></i> Conoce la plataforma</span>
        <h2>Una vista clara de cada parte de tu operación</h2>
        <p class="sub">Explora una demostración rápida y descubre cómo trabaja tu equipo dentro de Hospedaje Pro.</p>
        <div class="m-demo-shell">
            <div class="m-demo-tabs" role="tablist" aria-label="Módulos de demostración">
                <button class="is-active" type="button" data-demo-tab="dashboard"><i class="bi bi-grid-1x2-fill"></i> Dashboard</button>
                <button type="button" data-demo-tab="reservas"><i class="bi bi-calendar3"></i> Reservas</button>
                <button type="button" data-demo-tab="housekeeping"><i class="bi bi-stars"></i> Housekeeping</button>
            </div>
            <div class="m-demo-panel is-active" data-demo-panel="dashboard">
                <div class="m-demo-panel-head"><div><small>Resumen operativo</small><strong>Todo bajo control</strong></div><span class="m-demo-date"><i class="bi bi-calendar3"></i> Hoy, 18 de septiembre</span></div>
                <div class="m-demo-kpis"><div><span class="is-purple"><i class="bi bi-calendar-check"></i></span><small>Reservas hoy</small><strong>24</strong><em>+12% vs. ayer</em></div><div><span class="is-green"><i class="bi bi-door-open"></i></span><small>Habitaciones ocupadas</small><strong>78%</strong><em>25 de 32</em></div><div><span class="is-blue"><i class="bi bi-cash-stack"></i></span><small>Ingresos del mes</small><strong>S/ 42,580</strong><em>+16% este mes</em></div></div>
                <div class="m-demo-lower"><div class="m-demo-chart"><div><strong>Ocupación semanal</strong><span>Últimos 7 días</span></div><div class="m-demo-bars"><i style="height:42%"></i><i style="height:57%"></i><i style="height:51%"></i><i style="height:76%"></i><i style="height:65%"></i><i style="height:92%"></i><i style="height:80%"></i></div><div class="m-demo-days"><span>Lun</span><span>Mar</span><span>Mié</span><span>Jue</span><span>Vie</span><span>Sáb</span><span>Dom</span></div></div><div class="m-demo-tasks"><strong>Actividad reciente</strong><span><i class="bi bi-check-circle-fill"></i> Reserva confirmada <small>Hace 5 min</small></span><span><i class="bi bi-arrow-repeat"></i> Habitación 204 lista <small>Hace 12 min</small></span><span><i class="bi bi-person-check-fill"></i> Check-in completado <small>Hace 24 min</small></span></div></div>
            </div>
            <div class="m-demo-panel" data-demo-panel="reservas">
                <div class="m-demo-panel-head"><div><small>Agenda de reservas</small><strong>Septiembre 2026</strong></div><span class="m-demo-date"><i class="bi bi-funnel"></i> Todas las habitaciones</span></div>
                <div class="m-booking-list"><div class="m-booking-row m-booking-head"><span>Huésped</span><span>Habitación</span><span>Entrada</span><span>Estado</span></div><div class="m-booking-row"><span><b class="m-avatar">MR</b><strong>María Rodríguez<small>maria@email.com</small></strong></span><span>204 · Suite</span><span>18 sep. <small>14:00</small></span><em class="m-status confirmed">Confirmada</em></div><div class="m-booking-row"><span><b class="m-avatar blue">JC</b><strong>Juan Castillo<small>juan@email.com</small></strong></span><span>102 · Doble</span><span>18 sep. <small>15:30</small></span><em class="m-status pending">Pendiente</em></div><div class="m-booking-row"><span><b class="m-avatar gold">AL</b><strong>Ana López<small>ana@email.com</small></strong></span><span>305 · Familiar</span><span>19 sep. <small>12:00</small></span><em class="m-status confirmed">Confirmada</em></div></div>
            </div>
            <div class="m-demo-panel" data-demo-panel="housekeeping">
                <div class="m-demo-panel-head"><div><small>Operación del equipo</small><strong>Estado de habitaciones</strong></div><span class="m-demo-date"><i class="bi bi-clock"></i> Actualizado ahora</span></div>
                <div class="m-room-grid"><div class="m-room-item ready"><span>101</span><strong>Lista</strong><small>Inspeccionada</small><i class="bi bi-check-circle-fill"></i></div><div class="m-room-item cleaning"><span>102</span><strong>En limpieza</strong><small>Hace 8 min</small><i class="bi bi-arrow-repeat"></i></div><div class="m-room-item dirty"><span>204</span><strong>Pendiente</strong><small>Check-out 12:00</small><i class="bi bi-exclamation-circle-fill"></i></div><div class="m-room-item ready"><span>305</span><strong>Lista</strong><small>Inspeccionada</small><i class="bi bi-check-circle-fill"></i></div></div>
            </div>
        </div>
    </div>
</section>

<!-- Funciones -->
<section class="m-section" id="funciones">
    <h2>Todo tu hospedaje en un solo lugar</h2>
    <p class="sub">Una plataforma completa pensada para la operación diaria de hoteles, hostales y casas de hospedaje.</p>
    <div class="m-feature-grid">
        <div class="m-feature"><div class="ic"><i class="bi bi-journal-check"></i></div><h3>Reservas y Check-in</h3><p>Crea reservas en segundos, controla check-in/check-out y el estado de cada habitación en tiempo real.</p></div>
        <div class="m-feature"><div class="ic"><i class="bi bi-calendar3"></i></div><h3>Calendario y Disponibilidad</h3><p>Visualiza la ocupación por día y habitación con un calendario claro e interactivo.</p></div>
        <div class="m-feature gold"><div class="ic"><i class="bi bi-receipt"></i></div><h3>Facturación e IGV</h3><p>Emite comprobantes, registra pagos (efectivo, tarjeta, Yape) y controla las cuentas por cobrar.</p></div>
        <div class="m-feature"><div class="ic"><i class="bi bi-brush"></i></div><h3>Housekeeping</h3><p>Tablero de limpieza y mantenimiento para coordinar al equipo y dejar las habitaciones listas.</p></div>
        <div class="m-feature"><div class="ic"><i class="bi bi-bar-chart-line"></i></div><h3>Reportes y Tarifas</h3><p>Ingresos, ocupación, habitaciones más rentables y tarifas por temporada alta o baja.</p></div>
        <div class="m-feature gold"><div class="ic"><i class="bi bi-phone"></i></div><h3>Multiplataforma</h3><p>Diseño responsivo: administra tu hotel desde la computadora, la tablet o el celular.</p></div>
    </div>
</section>

<!-- Precios -->
<section class="m-pricing">
    <div class="m-section" id="precios">
        <h2>Planes para cada hospedaje</h2>
        <p class="sub">Empieza gratis y escala cuando lo necesites. Sin permanencia.</p>
        <div class="m-price-grid">
            @foreach ($planes as $plan)
                <div class="m-price {{ $plan->slug === 'pro' ? 'feat' : '' }}">
                    @if ($plan->slug === 'pro')<span class="tag">MÁS POPULAR</span>@endif
                    <h3>{{ $plan->nombre }}</h3>
                    <div class="amt">
                        @if ($plan->precio_mensual > 0) S/ {{ number_format($plan->precio_mensual, 0) }}<small>/mes</small>
                        @else Gratis @endif
                    </div>
                    <ul>
                        <li><i class="bi bi-check-circle-fill"></i> {{ $plan->limiteHabitaciones() }} habitaciones</li>
                        <li><i class="bi bi-check-circle-fill"></i> {{ $plan->limiteUsuarios() }} usuarios</li>
                        <li><i class="bi bi-{{ $plan->permite_reportes ? 'check-circle-fill' : 'dash-circle text-muted' }}"></i> Reportes y exportación</li>
                        <li><i class="bi bi-{{ $plan->permite_temporadas ? 'check-circle-fill' : 'dash-circle text-muted' }}"></i> Tarifas de temporada</li>
                    </ul>
                    <a href="{{ route('registro', ['plan' => $plan->slug]) }}" class="m-btn {{ $plan->slug === 'pro' ? 'm-btn-gold' : 'm-btn-brand' }}" style="width:100%">Elegir {{ $plan->nombre }}</a>
                </div>
            @endforeach
        </div>
    </div>
</section>

<section class="m-faq" id="preguntas">
    <div class="m-section m-section-tight">
        <span class="m-eyebrow"><i class="bi bi-chat-square-text"></i> Preguntas frecuentes</span>
        <h2>Lo esencial antes de empezar</h2>
        <div class="m-faq-list">
            <details open><summary>¿Puedo probar el sistema antes de pagar?<i class="bi bi-plus"></i></summary><p>Sí. Puedes comenzar con 30 días de prueba y explorar las funciones principales sin compromiso.</p></details>
            <details><summary>¿Puedo cambiar de plan después?<i class="bi bi-plus"></i></summary><p>Claro. Puedes cambiar de plan según crezca tu hospedaje y ajustar la cantidad de usuarios o habitaciones.</p></details>
            <details><summary>¿Funciona desde celular?<i class="bi bi-plus"></i></summary><p>Sí. El sistema es responsive y puedes gestionar reservas, habitaciones y tareas desde computadora, tablet o celular.</p></details>
            <details><summary>¿Mis datos están protegidos?<i class="bi bi-plus"></i></summary><p>Cada empresa trabaja con sus propios datos y usuarios. Además, puedes administrar roles, permisos y copias de seguridad.</p></details>
        </div>
    </div>
</section>

<!-- CTA final -->
<section class="m-cta-band">
    <h2>Lleva tu hotel al siguiente nivel</h2>
    <p>Únete a cientos de hospedajes que ya gestionan su operación con Hospedaje Pro.</p>
    <a href="{{ route('registro') }}" class="m-btn m-btn-gold"><i class="bi bi-rocket-takeoff"></i> Crear mi cuenta gratis</a>
</section>

<footer class="m-foot">
    <div class="m-footer-inner">
        <div><a href="{{ route('landing') }}" class="m-footer-brand"><span class="m-logo"><i class="bi bi-buildings-fill"></i></span><span>Hospedaje Pro<small>Gestión hotelera inteligente</small></span></a><p>La operación de tu hospedaje, más clara y bajo control.</p></div>
        <div class="m-footer-links"><strong>Explora</strong><a href="#demo">Demo</a><a href="#funciones">Funciones</a><a href="#precios">Precios</a></div>
        <div class="m-footer-links"><strong>Cuenta</strong><a href="{{ route('login') }}">Iniciar sesión</a><a href="{{ route('registro') }}">Crear cuenta</a><a href="{{ route('download') }}">App móvil</a></div>
        <div class="m-footer-links"><strong>Ayuda</strong><a href="#preguntas">Preguntas frecuentes</a><a href="{{ config('app.whatsapp_number') ? 'https://wa.me/'.config('app.whatsapp_number') : '#whatsapp-config' }}">Contactar por WhatsApp</a></div>
    </div>
    <div class="m-footer-bottom"><span>© {{ date('Y') }} Hospedaje Pro</span><span>Hecho para hoteles y hospedajes</span><a href="{{ route('login') }}">Acceso al sistema <i class="bi bi-arrow-up-right"></i></a></div>
</footer>

<a href="{{ config('app.whatsapp_number') ? 'https://wa.me/'.config('app.whatsapp_number').'?text='.urlencode('Hola, quiero conocer Hospedaje Pro') : 'https://wa.me/?text='.urlencode('Hola, quiero conocer Hospedaje Pro') }}" class="m-whatsapp-float" target="_blank" rel="noopener" aria-label="Contactar por WhatsApp"><i class="bi bi-whatsapp"></i><span>¿Necesitas ayuda?</span></a>
<a href="{{ route('registro') }}" class="m-mobile-cta"><i class="bi bi-rocket-takeoff"></i> Comenzar gratis</a>

<script>
    const nav = document.getElementById('nav');
    const menuToggle = document.querySelector('.m-menu-toggle');
    const navLinks = document.querySelector('.m-navlinks');
    const onScroll = () => nav.classList.toggle('scrolled', window.scrollY > 30);
    document.addEventListener('scroll', onScroll); onScroll();
    menuToggle?.addEventListener('click', () => navLinks.classList.toggle('is-open'));
    const revealItems = document.querySelectorAll('#funciones .m-feature, #precios .m-price, .m-cta-band, .m-stats');
    revealItems.forEach(item => item.classList.add('m-reveal'));
    if ('IntersectionObserver' in window) {
        const revealObserver = new IntersectionObserver((entries, observer) => {
            entries.forEach(entry => {
                if (entry.isIntersecting) {
                    entry.target.classList.add('is-visible');
                    observer.unobserve(entry.target);
                }
            });
        }, { threshold: .14, rootMargin: '0px 0px -35px' });
        revealItems.forEach(item => revealObserver.observe(item));
    } else {
        revealItems.forEach(item => item.classList.add('is-visible'));
    }
    document.querySelectorAll('[data-demo-tab]').forEach(tab => {
        tab.addEventListener('click', () => {
            const target = tab.dataset.demoTab;
            document.querySelectorAll('[data-demo-tab]').forEach(item => item.classList.toggle('is-active', item === tab));
            document.querySelectorAll('[data-demo-panel]').forEach(panel => panel.classList.toggle('is-active', panel.dataset.demoPanel === target));
        });
    });
    document.querySelectorAll('a[href^="#"]').forEach(a => {
        a.addEventListener('click', e => {
            const t = document.querySelector(a.getAttribute('href'));
            if (t){ e.preventDefault(); t.scrollIntoView({behavior:'smooth'}); navLinks?.classList.remove('is-open'); }
        });
    });
</script>
</body>
</html>
