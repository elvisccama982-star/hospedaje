<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'Plataforma') | {{ config('app.name', 'Hospedaje Pro') }}</title>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
    <link href="{{ asset('css/app.css') }}" rel="stylesheet">
    <link href="{{ asset('css/platform.css') }}" rel="stylesheet">
    <link href="{{ asset('css/assistant.css') }}" rel="stylesheet">
    <link href="{{ asset('css/ia.css') }}" rel="stylesheet">
    <script type="module" src="https://cdn.jsdelivr.net/npm/@hotwired/turbo@8.0.13/dist/turbo.es2017-esm.min.js"></script>
    <script>
        (() => { try { const t = localStorage.getItem('hp-theme'); const a = localStorage.getItem('hp-accent'); if (t) document.documentElement.dataset.hpTheme = t; if (a) document.documentElement.dataset.hpAccent = a; } catch (_) {} })();
    </script>
    @stack('styles')
</head>
<body>
<div class="hp-wrapper">
    <aside class="hp-sidebar">
        <div class="hp-brand"><i class="bi bi-globe2"></i> <span>Plataforma</span></div>
        <ul class="hp-menu">
            <li class="hp-heading">Super Admin</li>
            <li><a class="{{ request()->routeIs('plataforma.dashboard') ? 'active' : '' }}" href="{{ route('plataforma.dashboard') }}"><i class="bi bi-speedometer2"></i> Dashboard</a></li>
            <li><a class="{{ request()->routeIs('plataforma.empresas.*') ? 'active' : '' }}" href="{{ route('plataforma.empresas.index') }}"><i class="bi bi-building"></i> Empresas</a></li>
            <li><a class="{{ request()->routeIs('plataforma.auditoria') ? 'active' : '' }}" href="{{ route('plataforma.auditoria') }}"><i class="bi bi-shield-check"></i> Auditoría</a></li>
        </ul>
    </aside>
    <div class="hp-backdrop" onclick="document.body.classList.remove('hp-open')"></div>

    <div class="hp-main">
        <header class="hp-topbar">
            <div class="left">
                <button class="toggle" onclick="document.body.classList.toggle('hp-open')"><i class="bi bi-list"></i></button>
                <span class="d-none d-md-inline"><i class="bi bi-globe2 me-1"></i>Panel de plataforma</span>
            </div>
            <div class="right">
                <span class="badge bg-dark">SUPER ADMIN</span>
                <span class="d-none d-sm-inline"><i class="bi bi-clock me-1"></i>{{ now()->format('d/m/Y H:i') }}</span>
                <div class="dropdown hp-theme-dropdown">
                    <button class="hp-theme-trigger" type="button" data-bs-toggle="dropdown" aria-expanded="false" aria-label="Cambiar apariencia">
                        <span class="hp-theme-trigger-icon"><i class="bi bi-palette-fill"></i></span><span class="hp-theme-trigger-copy d-none d-xl-flex"><strong>Apariencia</strong><small>Claro · Morado</small></span><i class="bi bi-chevron-down hp-theme-chevron"></i>
                    </button>
                    <div class="dropdown-menu dropdown-menu-end hp-theme-menu p-2">
                        <div class="hp-theme-menu-head"><span><i class="bi bi-stars"></i></span><div><strong>Personaliza tu panel</strong><small>La preferencia se guarda automáticamente</small></div></div>
                        <div class="hp-theme-modes" role="group" aria-label="Modo de apariencia"><button type="button" data-hp-theme-value="light"><i class="bi bi-sun-fill"></i><span>Claro</span><i class="bi bi-check2 hp-theme-check"></i></button><button type="button" data-hp-theme-value="dark"><i class="bi bi-moon-stars-fill"></i><span>Oscuro</span><i class="bi bi-check2 hp-theme-check"></i></button></div>
                    </div>
                </div>
                <div class="dropdown">
                    <a href="#" class="d-flex align-items-center text-decoration-none text-secondary dropdown-toggle" data-bs-toggle="dropdown">
                        <i class="bi bi-person-circle me-2 fs-5"></i><span class="d-none d-sm-inline">{{ auth()->user()->name }}</span>
                    </a>
                    <ul class="dropdown-menu dropdown-menu-end shadow-sm">
                        <li>
                            <form method="POST" action="{{ route('logout') }}">@csrf
                                <button class="dropdown-item text-danger"><i class="bi bi-box-arrow-right me-2"></i>Cerrar sesión</button>
                            </form>
                        </li>
                    </ul>
                </div>
            </div>
        </header>

        <main class="hp-content">
            @if (session('ok'))
                <div class="hp-toast hp-toast-success" role="status"><i class="bi bi-check-circle-fill"></i><span>{{ session('ok') }}</span><button type="button" class="btn-close" data-bs-dismiss="toast" aria-label="Cerrar"></button></div>
            @endif
            @if (session('error'))
                <div class="hp-toast hp-toast-danger" role="alert"><i class="bi bi-exclamation-triangle-fill"></i><span>{{ session('error') }}</span><button type="button" class="btn-close" data-bs-dismiss="toast" aria-label="Cerrar"></button></div>
            @endif
            @yield('content')
        </main>
    </div>
</div>
@include('partials.assistant-widget')
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.1/dist/chart.umd.min.js"></script>
<script src="{{ asset('js/theme.js') }}"></script>
<script>
document.addEventListener('DOMContentLoaded', () => {
    document.querySelectorAll('.hp-toast').forEach(el => bootstrap.Toast.getOrCreateInstance(el, {delay: 5000}).show());
    const bar = document.createElement('div'); bar.className = 'hp-loading-bar'; document.body.appendChild(bar);
    document.addEventListener('submit', event => {
        const form = event.target;
        if (!(form instanceof HTMLFormElement) || form.dataset.noLoading === 'true') return;
        const button = form.querySelector('button[type="submit"], button:not([type])');
        if (button && !button.disabled) { button.dataset.originalHtml = button.innerHTML; button.disabled = true; button.innerHTML = '<span class="spinner-border spinner-border-sm me-1"></span> Procesando…'; }
        bar.classList.add('is-visible');
    }, true);
    document.querySelectorAll('a[href]:not([href="#"]):not([data-bs-toggle])').forEach(link => link.addEventListener('click', event => {
        if (event.defaultPrevented || link.target === '_blank' || link.closest('form')) return;
        bar.classList.add('is-visible');
    }));
});
</script>
<script>
    (() => {
        const bar = () => document.querySelector('.hp-loading-bar')?.classList.add('is-visible');
        const stop = () => document.querySelector('.hp-loading-bar')?.classList.remove('is-visible');
        document.addEventListener('turbo:before-visit', bar);
        document.addEventListener('turbo:load', stop);
        document.addEventListener('turbo:submit-start', bar);
        document.addEventListener('turbo:submit-end', stop);
    })();
</script>
@stack('scripts')
</body>
</html>
