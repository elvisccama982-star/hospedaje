<header class="hp-topbar">
    <div class="left">
        <button class="toggle" onclick="hpToggleSidebar()" aria-label="Abrir menú principal"><i class="bi bi-list"></i></button>
        <span class="hp-breadcrumb d-none d-md-inline"><i class="bi bi-house-door-fill"></i>@yield('breadcrumb', 'Inicio')</span>
        @php $hpBuscarEn = auth()->user()->puede('reservas.gestionar') ? 'reservas.index' : (auth()->user()->puede('huespedes.gestionar') ? 'huespedes.index' : null); @endphp
        @if ($hpBuscarEn)
            <form class="hp-search" method="GET" action="{{ route($hpBuscarEn) }}" role="search">
                <i class="bi bi-search"></i>
                <input type="search" name="q" id="hpGlobalSearch" placeholder="Buscar {{ $hpBuscarEn === 'reservas.index' ? 'reserva, código o huésped' : 'huésped' }}…" aria-label="Buscar" autocomplete="off">
                <kbd>Ctrl K</kbd>
            </form>
        @endif
    </div>
    <div class="right">
        <div class="dropdown hp-theme-dropdown">
            <button class="hp-theme-trigger" type="button" data-bs-toggle="dropdown" data-bs-auto-close="outside"
                    aria-expanded="false" aria-label="Personalizar apariencia">
                <span class="hp-theme-trigger-icon"><i class="bi bi-palette-fill"></i></span>
                <span class="hp-theme-trigger-copy d-none d-xl-flex"><strong>Apariencia</strong><small>Claro · Morado</small></span>
                <i class="bi bi-chevron-down hp-theme-chevron"></i>
            </button>
            <div class="dropdown-menu dropdown-menu-end hp-theme-menu">
                <div class="hp-theme-menu-head">
                    <span><i class="bi bi-stars"></i></span>
                    <div><strong>Personaliza tu panel</strong><small>Elige apariencia y color</small></div>
                </div>

                <div class="hp-theme-section">
                    <span class="hp-theme-label">Apariencia</span>
                    <div class="hp-theme-modes" role="group" aria-label="Modo de apariencia">
                        <button type="button" data-hp-theme-value="light"><i class="bi bi-sun-fill"></i><span>Claro</span><i class="bi bi-check2 hp-theme-check"></i></button>
                        <button type="button" data-hp-theme-value="dark"><i class="bi bi-moon-stars-fill"></i><span>Oscuro</span><i class="bi bi-check2 hp-theme-check"></i></button>
                    </div>
                </div>

                <div class="hp-theme-section">
                    <span class="hp-theme-label">Color principal</span>
                    <div class="hp-theme-colors" role="group" aria-label="Color principal del panel">
                        <button type="button" data-hp-accent-value="violet" aria-label="Morado"><span class="hp-color-dot is-violet"></span><span>Morado</span><i class="bi bi-check2"></i></button>
                        <button type="button" data-hp-accent-value="fuchsia" aria-label="Fucsia"><span class="hp-color-dot is-fuchsia"></span><span>Fucsia</span><i class="bi bi-check2"></i></button>
                        <button type="button" data-hp-accent-value="ocean" aria-label="Océano"><span class="hp-color-dot is-ocean"></span><span>Océano</span><i class="bi bi-check2"></i></button>
                        <button type="button" data-hp-accent-value="emerald" aria-label="Esmeralda"><span class="hp-color-dot is-emerald"></span><span>Esmeralda</span><i class="bi bi-check2"></i></button>
                        <button type="button" data-hp-accent-value="blue" aria-label="Azul"><span class="hp-color-dot is-blue"></span><span>Azul</span><i class="bi bi-check2"></i></button>
                        <button type="button" data-hp-accent-value="sky" aria-label="Cielo"><span class="hp-color-dot is-sky"></span><span>Cielo</span><i class="bi bi-check2"></i></button>
                        <button type="button" data-hp-accent-value="lime" aria-label="Lima"><span class="hp-color-dot is-lime"></span><span>Lima</span><i class="bi bi-check2"></i></button>
                        <button type="button" data-hp-accent-value="amber" aria-label="Ámbar"><span class="hp-color-dot is-amber"></span><span>Ámbar</span><i class="bi bi-check2"></i></button>
                        <button type="button" data-hp-accent-value="orange" aria-label="Naranja"><span class="hp-color-dot is-orange"></span><span>Naranja</span><i class="bi bi-check2"></i></button>
                        <button type="button" data-hp-accent-value="rose" aria-label="Rosa"><span class="hp-color-dot is-rose"></span><span>Rosa</span><i class="bi bi-check2"></i></button>
                        <button type="button" data-hp-accent-value="slate" aria-label="Elegante"><span class="hp-color-dot is-slate"></span><span>Elegante</span><i class="bi bi-check2"></i></button>
                    </div>
                </div>

                <div class="hp-theme-preview">
                    <span><i class="bi bi-check-circle-fill"></i></span>
                    <div><strong>Preferencia guardada</strong><small>Se mantendrá en tu próximo ingreso.</small></div>
                </div>
            </div>
        </div>

        @php $hpAlertCount = ($hpNotificaciones ?? collect())->sum('cantidad'); @endphp
        <div class="dropdown hp-notification-dropdown">
            <button class="hp-notification-trigger" type="button" data-bs-toggle="dropdown" aria-expanded="false" aria-label="Abrir centro de notificaciones">
                <i class="bi bi-bell"></i>
                @if($hpAlertCount)<span>{{ $hpAlertCount > 99 ? '99+' : $hpAlertCount }}</span>@endif
            </button>
            <div class="dropdown-menu dropdown-menu-end hp-notification-menu">
                <header><span><i class="bi bi-bell-fill"></i></span><div><strong>Centro de alertas</strong><small>Operación que requiere atención</small></div></header>
                <div class="hp-notification-list">
                    @forelse(($hpNotificaciones ?? collect()) as $alerta)
                        <a href="{{ $alerta['url'] }}" class="hp-notification-item">
                            <span class="is-{{ $alerta['tono'] }}"><i class="bi bi-{{ $alerta['icono'] }}"></i></span>
                            <div><strong>{{ $alerta['titulo'] }}</strong><small>{{ $alerta['detalle'] }}</small></div>
                            <b>{{ $alerta['cantidad'] }}</b>
                        </a>
                    @empty
                        <div class="hp-notification-empty"><i class="bi bi-check2-circle"></i><strong>Todo está al día</strong><small>No hay alertas operativas pendientes.</small></div>
                    @endforelse
                </div>
                <a href="{{ route('dashboard') }}" class="hp-notification-footer">Abrir centro operativo <i class="bi bi-arrow-right"></i></a>
            </div>
        </div>

        @php $empresa = auth()->user()->empresa; @endphp
        @if ($empresa)
            <span class="hp-property d-none d-lg-inline-flex align-items-center gap-2">
                <span class="hp-property-icon"><i class="bi bi-building"></i></span>
                <span class="fw-semibold text-dark">{{ $empresa->nombre }}</span>
                @if ($empresa->plan)
                    <span class="badge bg-primary-subtle text-primary border border-primary-subtle">{{ $empresa->plan->nombre }}</span>
                @endif
            </span>
            @if ($empresa->enTrial() && ! $empresa->suscripcionVigente())
                <a href="{{ route('suscripcion.renovar') }}" class="badge bg-info text-decoration-none"><i class="bi bi-stopwatch me-1"></i>Prueba: {{ $empresa->diasRestantes() }} días</a>
            @elseif ($empresa->estadoSuscripcion() === 'vencida')
                <a href="{{ route('suscripcion.renovar') }}" class="badge bg-warning text-dark text-decoration-none"><i class="bi bi-exclamation-triangle me-1"></i>Renovar</a>
            @endif
        @endif
        <span class="hp-date d-none d-xl-inline"><i class="bi bi-calendar3 me-1"></i>{{ now()->format('d/m/Y') }}</span>
        <div class="dropdown">
            <a href="#" class="hp-user-menu d-flex align-items-center text-decoration-none text-secondary dropdown-toggle"
               data-bs-toggle="dropdown">
                <span class="hp-avatar">{{ mb_strtoupper(mb_substr(auth()->user()->name, 0, 1)) }}</span>
                <span class="d-none d-sm-flex flex-column lh-sm">
                    <strong>{{ auth()->user()->name }}</strong>
                    <small>{{ ucfirst(auth()->user()->rol) }}</small>
                </span>
            </a>
            <ul class="dropdown-menu dropdown-menu-end shadow-sm">
                <li><span class="dropdown-item-text small text-muted">{{ ucfirst(auth()->user()->rol) }}</span></li>
                <li><hr class="dropdown-divider"></li>
                <li><a class="dropdown-item" href="{{ route('cuenta') }}"><i class="bi bi-person me-2"></i>Mi cuenta</a></li>
                @if (auth()->user()->esAdmin())
                <li><a class="dropdown-item" href="{{ route('plan') }}"><i class="bi bi-gem me-2"></i>Mi Plan</a></li>
                <li><a class="dropdown-item" href="{{ route('suscripcion.renovar') }}"><i class="bi bi-credit-card me-2"></i>Suscripción</a></li>
                <li><a class="dropdown-item" href="{{ route('configuracion') }}"><i class="bi bi-gear me-2"></i>Configuración</a></li>
                @endif
                <li>
                    <form method="POST" action="{{ route('logout') }}">
                        @csrf
                        <button class="dropdown-item text-danger"><i class="bi bi-box-arrow-right me-2"></i>Cerrar sesión</button>
                    </form>
                </li>
            </ul>
        </div>
    </div>
</header>
