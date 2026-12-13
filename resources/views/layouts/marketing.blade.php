<!doctype html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="theme-color" content="#6d35d9">
    <title>@yield('title', 'Hospedaje Pro')</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=DM+Sans:wght@400;500;600;700;800&family=Playfair+Display:wght@600;700&display=swap" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.css" rel="stylesheet">
    <link href="{{ asset('css/landing.css') }}" rel="stylesheet">
    <script type="module" src="https://cdn.jsdelivr.net/npm/@hotwired/turbo@8.0.13/dist/turbo.es2017-esm.min.js"></script>
</head>
<body class="m-body marketing-page">
    <nav class="m-nav marketing-nav" id="marketing-nav">
        <a href="{{ route('landing') }}" class="m-brand"><span class="m-logo"><i class="bi bi-buildings-fill"></i></span><span>Hospedaje Pro<small>Gestión hotelera</small></span></a>
        <div class="m-navlinks">
            <a href="{{ route('marketing.demo') }}" class="{{ request()->routeIs('marketing.demo') ? 'is-current' : '' }}">Demo</a>
            <a href="{{ route('download') }}">App móvil</a>
            <a href="{{ route('marketing.funciones') }}" class="{{ request()->routeIs('marketing.funciones') ? 'is-current' : '' }}">Funciones</a>
            <a href="{{ route('marketing.precios') }}" class="{{ request()->routeIs('marketing.precios') ? 'is-current' : '' }}">Precios</a>
            <a href="{{ route('login') }}">Iniciar sesión</a>
            <a href="{{ route('registro') }}" class="m-btn m-btn-brand"><i class="bi bi-rocket-takeoff"></i> Prueba gratis</a>
        </div>
        <button class="m-menu-toggle" type="button" aria-label="Abrir menú"><i class="bi bi-list"></i></button>
    </nav>

    @yield('content')

    <footer class="m-foot marketing-footer">
        <div class="m-footer-inner">
            <div><a href="{{ route('landing') }}" class="m-footer-brand"><span class="m-logo"><i class="bi bi-buildings-fill"></i></span><span>Hospedaje Pro<small>Gestión hotelera inteligente</small></span></a><p>La operación de tu hospedaje, más clara y bajo control.</p></div>
            <div class="m-footer-links"><strong>Explora</strong><a href="{{ route('marketing.demo') }}">Demo</a><a href="{{ route('marketing.funciones') }}">Funciones</a><a href="{{ route('marketing.precios') }}">Precios</a></div>
            <div class="m-footer-links"><strong>Cuenta</strong><a href="{{ route('login') }}">Iniciar sesión</a><a href="{{ route('registro') }}">Crear cuenta</a><a href="{{ route('download') }}">App móvil</a></div>
            <div class="m-footer-links"><strong>Ayuda</strong><a href="{{ route('landing') }}#preguntas">Preguntas frecuentes</a><a href="{{ config('app.whatsapp_number') ? 'https://wa.me/'.config('app.whatsapp_number') : 'https://wa.me/?text='.urlencode('Hola, quiero conocer Hospedaje Pro') }}">Contactar por WhatsApp</a></div>
        </div>
        <div class="m-footer-bottom"><span>© {{ date('Y') }} Hospedaje Pro</span><span>Hecho para hoteles y hospedajes</span><a href="{{ route('login') }}">Acceso al sistema <i class="bi bi-arrow-up-right"></i></a></div>
    </footer>
    <a href="{{ config('app.whatsapp_number') ? 'https://wa.me/'.config('app.whatsapp_number').'?text='.urlencode('Hola, quiero conocer Hospedaje Pro') : 'https://wa.me/?text='.urlencode('Hola, quiero conocer Hospedaje Pro') }}" class="m-whatsapp-float" target="_blank" rel="noopener" aria-label="Contactar por WhatsApp"><i class="bi bi-whatsapp"></i><span>¿Necesitas ayuda?</span></a>
    <script>
        const marketingNav = document.getElementById('marketing-nav');
        const marketingToggle = document.querySelector('.marketing-nav .m-menu-toggle');
        const marketingLinks = document.querySelector('.marketing-nav .m-navlinks');
        window.addEventListener('scroll', () => marketingNav.classList.toggle('scrolled', window.scrollY > 30));
        marketingToggle?.addEventListener('click', () => marketingLinks.classList.toggle('is-open'));
    </script>
</body>
</html>
