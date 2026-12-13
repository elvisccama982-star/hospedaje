<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'Dashboard') | {{ config('app.name') }}</title>

    <script>
        (() => {
            try {
                const root = document.documentElement;
                root.dataset.hpTheme = localStorage.getItem('hp-theme') || 'light';
                root.dataset.hpAccent = localStorage.getItem('hp-accent') || 'violet';
            } catch (_) {
                document.documentElement.dataset.hpTheme = 'light';
                document.documentElement.dataset.hpAccent = 'violet';
            }
        })();
    </script>

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
    <link href="{{ asset('css/app.css') }}" rel="stylesheet">
    <link href="{{ asset('css/assistant.css') }}" rel="stylesheet">
    <link href="{{ asset('css/ia.css') }}" rel="stylesheet">
    <link href="{{ asset('css/panel-v2.css') }}?v=4" rel="stylesheet">
    <script type="module" src="https://cdn.jsdelivr.net/npm/@hotwired/turbo@8.0.13/dist/turbo.es2017-esm.min.js"></script>
    @stack('styles')
</head>
<body class="@yield('body-class')">
<a class="hp-skip-link" href="#contenido-principal">Saltar al contenido</a>
@if (session('platform.impersonator_id'))
    <div class="alert alert-warning rounded-0 mb-0 d-flex align-items-center justify-content-center gap-2 py-2 small" role="status">
        <i class="bi bi-person-badge"></i><span>Modo soporte: estás viendo el panel de otra empresa.</span>
        <form method="POST" action="{{ route('plataforma.impersonation.stop') }}" class="d-inline">@csrf<button class="btn btn-sm btn-dark py-1 px-2">Volver a plataforma</button></form>
    </div>
@endif
<div class="hp-wrapper">
    @include('partials.sidebar')
    <div class="hp-backdrop" onclick="document.body.classList.remove('hp-open')"></div>

    <div class="hp-main">
        @include('partials.topbar')

        <main class="hp-content" id="contenido-principal" tabindex="-1">
            <div class="hp-content-shell">
                @if (session('ok'))
                    <div class="alert alert-success alert-dismissible fade show" role="alert">
                        <i class="bi bi-check-circle-fill me-2"></i> {{ session('ok') }}
                        <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Cerrar"></button>
                    </div>
                @endif
                @if (session('error'))
                    <div class="alert alert-danger alert-dismissible fade show" role="alert">
                        <i class="bi bi-exclamation-triangle-fill me-2"></i> {{ session('error') }}
                        <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Cerrar"></button>
                    </div>
                @endif

                @yield('content')
            </div>
        </main>
    </div>
</div>

@include('partials.assistant-widget')

<div class="modal fade" id="hpConfirmModal" tabindex="-1" aria-labelledby="hpConfirmTitle" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-sm"><div class="modal-content hp-confirm-dialog">
        <div class="modal-body text-center"><span class="hp-confirm-icon"><i class="bi bi-exclamation-triangle-fill"></i></span><h2 id="hpConfirmTitle">Confirmar acción</h2><p id="hpConfirmMessage">¿Deseas continuar?</p></div>
        <div class="modal-footer"><button type="button" class="btn btn-light" data-bs-dismiss="modal">Cancelar</button><button type="button" class="btn btn-danger" id="hpConfirmAccept">Sí, continuar</button></div>
    </div></div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.1/dist/chart.umd.min.js"></script>
<script src="{{ asset('js/theme.js') }}"></script>
<script>
    function hpToggleSidebar(){ document.body.classList.toggle('hp-open'); }
    // Ctrl/Cmd + K enfoca el buscador de la barra superior.
    document.addEventListener('keydown', e => {
        if ((e.ctrlKey || e.metaKey) && e.key.toLowerCase() === 'k') {
            const search = document.getElementById('hpGlobalSearch');
            if (search) { e.preventDefault(); search.focus(); }
        }
    });
</script>
<script>
    (() => {
        const showLoading = () => document.querySelector('.hp-loading-bar')?.classList.add('is-visible');
        const hideLoading = () => document.querySelector('.hp-loading-bar')?.classList.remove('is-visible');
        document.addEventListener('turbo:before-visit', showLoading);
        document.addEventListener('turbo:load', () => {
            hideLoading();
            document.querySelectorAll('.hp-toast').forEach(el => {
                if (window.bootstrap) bootstrap.Toast.getOrCreateInstance(el, {delay: 5000}).show();
            });
        });
        document.addEventListener('turbo:submit-start', showLoading);
        document.addEventListener('turbo:submit-end', hideLoading);
    })();
</script>
@stack('scripts')
</body>
</html>
