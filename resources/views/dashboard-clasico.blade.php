@extends('layouts.app')
@section('title', 'Dashboard')
@section('breadcrumb', 'Inicio / Dashboard')
@section('body-class', 'hp-dashboard-page')

@section('content')
<div class="hotel-dashboard">
<header class="hotel-dashboard-header">
    <div class="hotel-dashboard-heading">
        <span class="hotel-dashboard-eyebrow"><i class="bi bi-stars"></i> Centro de operaciones</span>
        <h1 class="hp-pagetitle">Panel operativo del hotel</h1>
        <p>
            <strong>{{ auth()->user()->empresa?->nombre ?? 'Hospedaje Pro' }}</strong>
            <span>Supervisa habitaciones, llegadas, salidas e ingresos desde un solo lugar.</span>
        </p>
    </div>
    <div class="hotel-dashboard-header-actions">
        <span class="hotel-dashboard-date">
            <i class="bi bi-calendar3"></i>
            <span><small>Operación de hoy</small><strong>{{ now()->locale('es')->isoFormat('dddd, D [de] MMMM') }}</strong></span>
        </span>
        <a href="{{ route('calendario') }}" class="btn btn-outline-primary"><i class="bi bi-calendar-week me-1"></i> Calendario</a>
        <a href="{{ route('reservas.create') }}" class="btn btn-primary"><i class="bi bi-plus-lg me-1"></i> Nueva reserva</a>
    </div>
</header>

@if ($onbHechos < $onbTotal)
{{-- Onboarding: primeros pasos --}}
<section class="hotel-onboarding-card">
    <header>
        <span><i class="bi bi-rocket-takeoff"></i></span>
        <div>
            <h2>Primeros pasos</h2>
            <p>Completa lo básico para que el hotel opere sin fricción.</p>
        </div>
        <strong>{{ $onbHechos }}/{{ $onbTotal }}</strong>
    </header>
    <div class="hotel-onboarding-progress">
        <div style="width:{{ round($onbHechos / $onbTotal * 100) }}%"></div>
    </div>
    <div class="hotel-onboarding-list">
            @foreach ($onboarding as $paso)
                <article class="{{ $paso['done'] ? 'is-done' : '' }}">
                        <i class="bi bi-{{ $paso['done'] ? 'check-circle-fill' : ($paso['icon'] ?? 'circle') }}"></i>
                        <span>{{ $paso['t'] }}</span>
                        @if (! $paso['done'] && $paso['url'])
                            <a href="{{ $paso['url'] }}"><i class="bi bi-arrow-right"></i></a>
                        @endif
                </article>
            @endforeach
    </div>
</section>
@endif

{{-- Centro operativo adaptado al rol del usuario --}}
<section class="hotel-ops-center" aria-labelledby="opsCenterTitle">
    <header class="hotel-ops-head">
        <div>
            <span class="hotel-role-chip is-{{ $roleMode }}"><i class="bi bi-person-workspace"></i> Vista de {{ $roleMode === 'gerencia' ? 'gerencia' : $roleMode }}</span>
            <h2 id="opsCenterTitle">Prioridades de hoy</h2>
            <p>{{ $roleMode === 'housekeeping' ? 'Habitaciones e incidencias que necesitan atención del equipo.' : 'Llegadas, salidas, habitaciones y cobros que requieren seguimiento.' }}</p>
        </div>
        <span class="hotel-ops-total"><strong>{{ $alertasOperacion }}</strong><small>acciones detectadas</small></span>
    </header>

    @if($roleMode === 'housekeeping')
        <div class="hotel-ops-columns is-housekeeping">
            <article class="hotel-ops-panel">
                <header><span><i class="bi bi-stars"></i> Habitaciones por preparar</span><a href="{{ route('housekeeping') }}">Abrir tablero <i class="bi bi-arrow-right"></i></a></header>
                <div class="hotel-ops-list">
                    @forelse($habitacionesOperacion as $habitacion)
                        <a href="{{ route('housekeeping') }}" class="hotel-ops-row"><span class="hotel-room-badge">{{ $habitacion->numero }}</span><span><strong>{{ $habitacion->tipo->nombre ?? 'Habitación' }}</strong><small>Piso {{ $habitacion->piso }} · {{ $habitacion->estado === 'mantenimiento' ? 'Mantenimiento' : 'Limpieza pendiente' }}</small></span><i class="bi bi-chevron-right"></i></a>
                    @empty<div class="hotel-ops-empty"><i class="bi bi-check2-circle"></i><span>No hay habitaciones pendientes.</span></div>@endforelse
                </div>
            </article>
            <article class="hotel-ops-panel">
                <header><span><i class="bi bi-exclamation-diamond"></i> Prioridad alta</span><a href="{{ route('housekeeping') }}">Gestionar</a></header>
                <div class="hotel-ops-list">
                    @forelse($tareasUrgentes as $tarea)
                        <a href="{{ route('housekeeping') }}" class="hotel-ops-row"><span class="hotel-room-badge is-danger">{{ $tarea->habitacion->numero }}</span><span><strong>{{ ucfirst($tarea->prioridad) }} · {{ str_replace('_',' ',$tarea->estado) }}</strong><small>{{ $tarea->responsable?->name ?? 'Sin responsable' }}{{ $tarea->notas ? ' · '.str($tarea->notas)->limit(42) : '' }}</small></span><i class="bi bi-chevron-right"></i></a>
                    @empty<div class="hotel-ops-empty"><i class="bi bi-shield-check"></i><span>No hay incidencias urgentes.</span></div>@endforelse
                </div>
            </article>
        </div>
    @else
        <div class="hotel-ops-columns">
            <article class="hotel-ops-panel">
                <header><span><i class="bi bi-box-arrow-in-right"></i> Llegadas</span><a href="{{ route('calendario') }}">Calendario <i class="bi bi-arrow-right"></i></a></header>
                <div class="hotel-ops-list">
                    @forelse($llegadasOperativas as $reserva)
                        <div class="hotel-ops-row"><span class="hotel-room-badge">{{ $reserva->habitacion->numero }}</span><a href="{{ route('reservas.show',$reserva) }}"><strong>{{ $reserva->huesped->nombre_completo }}</strong><small>{{ $reserva->codigo }} · {{ ucfirst($reserva->estado) }}</small></a>@if(auth()->user()->puede('reservas.gestionar'))<form method="POST" action="{{ route('reservas.estado',$reserva) }}">@csrf @method('PATCH')<input type="hidden" name="estado" value="checkin"><button class="btn btn-success btn-sm">Check-in</button></form>@endif</div>
                    @empty<div class="hotel-ops-empty"><i class="bi bi-check2-circle"></i><span>No hay llegadas pendientes hoy.</span></div>@endforelse
                </div>
            </article>
            <article class="hotel-ops-panel">
                <header><span><i class="bi bi-box-arrow-right"></i> Salidas</span><a href="{{ route('calendario') }}">Ver agenda</a></header>
                <div class="hotel-ops-list">
                    @forelse($salidasOperativas as $reserva)
                        <div class="hotel-ops-row"><span class="hotel-room-badge is-info">{{ $reserva->habitacion->numero }}</span><a href="{{ route('reservas.show',$reserva) }}"><strong>{{ $reserva->huesped->nombre_completo }}</strong><small>{{ $reserva->codigo }} · Saldo S/ {{ number_format($reserva->factura?->saldo() ?? 0,2) }}</small></a>@if(auth()->user()->puede('reservas.gestionar'))<form method="POST" action="{{ route('reservas.estado',$reserva) }}" onsubmit="return confirm('¿Confirmar check-out de {{ $reserva->codigo }}?')">@csrf @method('PATCH')<input type="hidden" name="estado" value="checkout"><button class="btn btn-info text-white btn-sm">Check-out</button></form>@endif</div>
                    @empty<div class="hotel-ops-empty"><i class="bi bi-check2-circle"></i><span>No hay salidas pendientes hoy.</span></div>@endforelse
                </div>
            </article>
            <article class="hotel-ops-panel">
                <header><span><i class="bi bi-credit-card"></i> Cobros pendientes</span><a href="{{ route('facturacion') }}">Facturación</a></header>
                @if($pagosOperativos->isNotEmpty())
                    <div class="hotel-ops-summary"><span>Por cobrar (mostrando {{ min(5, $pagosOperativos->count()) }})</span><strong>S/ {{ number_format($pagosOperativos->take(5)->sum(fn ($f) => $f->saldo()), 2) }}</strong></div>
                @endif
                <div class="hotel-ops-list">
                    @forelse($pagosOperativos->take(5) as $factura)
                        <a href="{{ route('facturacion.show',$factura) }}" class="hotel-ops-row"><span class="hotel-room-badge is-warning"><i class="bi bi-currency-dollar"></i></span><span><strong>S/ {{ number_format($factura->saldo(),2) }}</strong><small>{{ $factura->reserva?->huesped?->nombre_completo ?? 'Sin huésped' }} · {{ $factura->numero }}</small></span><i class="bi bi-chevron-right"></i></a>
                    @empty<div class="hotel-ops-empty"><i class="bi bi-check2-circle"></i><span>No hay cobros pendientes.</span></div>@endforelse
                </div>
                @if($facturasPendientes > 5)
                    <a href="{{ route('facturacion') }}" class="hotel-ops-more">Ver las {{ $facturasPendientes }} facturas pendientes <i class="bi bi-arrow-right"></i></a>
                @endif
            </article>
        </div>
    @endif
</section>

{{-- KPIs --}}
<section class="hotel-kpi-suite">
    <a href="{{ route('habitaciones.index') }}" class="hotel-kpi-card is-available">
        <span><i class="bi bi-door-open"></i></span>
        <div><small>Disponibles</small><strong>{{ $disponibles }}</strong><em>habitaciones listas</em></div>
        <i class="bi bi-arrow-up-right"></i>
    </a>
    <a href="{{ route('habitaciones.index') }}" class="hotel-kpi-card is-occupied">
        <span><i class="bi bi-door-closed"></i></span>
        <div><small>Ocupadas</small><strong>{{ $ocupadas }}</strong><em>con huésped</em></div>
        <i class="bi bi-arrow-up-right"></i>
    </a>
    <a href="{{ route('reportes') }}" class="hotel-kpi-card is-occupancy">
        <span><i class="bi bi-pie-chart"></i></span>
        <div><small>Ocupación</small><strong>{{ $ocupacionPct }}%</strong><em>{{ $ocupadas }}/{{ $totalHab }} habitaciones</em></div>
        <i class="bi bi-arrow-up-right"></i>
    </a>
    <a href="{{ route('habitaciones.index') }}" class="hotel-kpi-card is-maintenance">
        <span><i class="bi bi-tools"></i></span>
        <div><small>Mantenimiento</small><strong>{{ $mantenimiento }}</strong><em>requieren revisión</em></div>
        <i class="bi bi-arrow-up-right"></i>
    </a>
</section>

{{-- Stats mini --}}
<div class="hotel-section-heading">
    <span><i class="bi bi-bell-fill"></i> Movimiento de hoy</span>
    <small>Información clave para recepción y operaciones</small>
</div>
<section class="hotel-today-suite">
    <article class="is-in"><span><i class="bi bi-box-arrow-in-right"></i></span><div><strong>{{ $checkinsHoy }}</strong><small>Check-ins hoy</small><em>Llegadas del día</em></div></article>
    <article class="is-out"><span><i class="bi bi-box-arrow-right"></i></span><div><strong>{{ $checkoutsHoy }}</strong><small>Check-outs hoy</small><em>Salidas del día</em></div></article>
    <article class="is-guests"><span><i class="bi bi-people"></i></span><div><strong>{{ $totalHuespedes }}</strong><small>Huéspedes</small><em>Registrados</em></div></article>
    <article class="is-bookings"><span><i class="bi bi-calendar-check"></i></span><div><strong>{{ $reservasMes }}</strong><small>Reservas del mes</small><em>{{ now()->locale('es')->isoFormat('MMMM') }}</em></div></article>
</section>

{{-- Indicadores hoteleros del mes --}}
@if($roleMode !== 'housekeeping')
<div class="card mb-3 hotel-indicators-card">
    <div class="hotel-card-head">
        <div><h2><i class="bi bi-speedometer2"></i> Indicadores del mes</h2><p>{{ now()->locale('es')->isoFormat('MMMM') }} · rendimiento hotelero</p></div>
        <a href="{{ route('reportes') }}" class="btn btn-outline-primary btn-sm"><i class="bi bi-bar-chart"></i> Reportes completos</a>
    </div>
    <div class="hotel-indicators-grid">
        <article><span>ADR</span><strong>S/ {{ number_format($adrMes, 2) }}</strong><small>Tarifa media diaria</small></article>
        <article><span>RevPAR</span><strong>S/ {{ number_format($revparMes, 2) }}</strong><small>Ingreso por hab. disponible</small></article>
        <article><span>Ocupación</span><strong>{{ $ocupMes }}%</strong><small>Ocupación mensual estimada</small></article>
    </div>
    @if($reservasMes == 0)
        <p class="hotel-indicators-note"><i class="bi bi-info-circle"></i> Aún no hay reservas con llegada en {{ now()->locale('es')->isoFormat('MMMM') }}, por eso los indicadores están en cero.</p>
    @endif
</div>
@else
<div class="card hotel-housekeeping-cta">
    <div class="card-body d-flex flex-wrap align-items-center justify-content-between gap-3">
        <div><span class="hotel-role-chip is-housekeeping"><i class="bi bi-stars"></i> Espacio de housekeeping</span><h3 class="mt-2 mb-1">Continúa en el tablero operativo</h3><p class="text-muted small mb-0">Asigna responsables, adjunta evidencias y mueve cada habitación por el flujo de preparación.</p></div>
        <a href="{{ route('housekeeping') }}" class="btn btn-primary"><i class="bi bi-kanban me-1"></i> Abrir tablero</a>
    </div>
</div>
@endif

{{-- Ocupación 7 días + panel derecho --}}
@if($roleMode !== 'housekeeping')
<div class="row g-3 mb-3 hotel-dashboard-main">
    <div class="col-lg-8">
        <div class="card mb-3 hotel-chart-card">
            <div class="hotel-card-head">
                <div><h2><i class="bi bi-bar-chart-line"></i> Ocupación últimos 7 días</h2><p>Habitaciones ocupadas por día.</p></div>
                <span>{{ array_sum($data7) }} noches ocupadas</span>
            </div>
            <div class="card-body">
                @if(array_sum($data7) > 0)
                    <div class="chart-box" style="height:200px"><canvas id="chartOcupacion"></canvas></div>
                @else
                    <div class="hotel-ops-empty hotel-chart-empty"><i class="bi bi-moon-stars"></i><strong>Sin ocupación registrada</strong><span>No hubo noches ocupadas en los últimos 7 días.</span></div>
                @endif
            </div>
        </div>
        <div class="row g-3">
            <div class="col-md-6">
                <div class="card h-100 hotel-chart-card">
                    <div class="hotel-card-head"><div><h2><i class="bi bi-pie-chart-fill"></i> Estado de habitaciones</h2><p>Distribución actual.</p></div></div>
                    <div class="card-body d-flex align-items-center justify-content-center">
                        <div class="chart-box" style="height:230px;width:100%"><canvas id="chartHabEstado"></canvas></div>
                    </div>
                </div>
            </div>
            <div class="col-md-6">
                <div class="card h-100 hotel-chart-card">
                    <div class="hotel-card-head"><div><h2><i class="bi bi-clipboard-data"></i> Reservas por estado</h2><p>{{ now()->locale('es')->isoFormat('MMMM') }}</p></div></div>
                    <div class="card-body d-flex align-items-center justify-content-center">
                        <div class="chart-box" style="height:230px;width:100%"><canvas id="chartResEstado"></canvas></div>
                    </div>
                </div>
            </div>
        </div>
    </div>
    <div class="col-lg-4">
        <div class="hotel-side-stack">
            <a href="{{ route('reportes') }}" class="hotel-money-card is-income">
                <span>Ingresos del mes</span><strong>S/ {{ number_format($ingresosMes, 2) }}</strong><small>Ver reporte completo <i class="bi bi-arrow-right"></i></small>
            </a>
            <a href="{{ route('facturacion') }}" class="hotel-money-card is-pending">
                <span>Facturas pendientes</span><strong>{{ $facturasPendientes }}</strong><small>Ir a facturación <i class="bi bi-arrow-right"></i></small>
            </a>
            <div class="hotel-quick-card">
                <header><h2><i class="bi bi-lightning-charge-fill"></i> Acciones rápidas</h2><p>Accesos usados en recepción.</p></header>
                <div>
                    <a href="{{ route('reservas.create') }}"><i class="bi bi-plus-circle"></i><span>Nueva reserva</span></a>
                    <a href="{{ route('huespedes.create') }}"><i class="bi bi-person-plus"></i><span>Nuevo huésped</span></a>
                    <a href="{{ route('habitaciones.index') }}"><i class="bi bi-grid"></i><span>Disponibilidad</span></a>
                    <a href="{{ route('reportes') }}"><i class="bi bi-bar-chart"></i><span>Reportes</span></a>
                </div>
            </div>
        </div>
    </div>
</div>

{{-- Ingresos 6 meses --}}
<div class="row g-3 hotel-dashboard-bottom">
    <div class="col-lg-8">
        <div class="card h-100 hotel-chart-card">
            <div class="hotel-card-head">
                <div><h2><i class="bi bi-graph-up-arrow"></i> Ingresos últimos 6 meses</h2><p>Tendencia de cobros pagados.</p></div>
                <span>Total: S/ {{ number_format(array_sum($data6), 2) }}</span>
            </div>
            <div class="card-body"><div class="chart-box" style="height:230px"><canvas id="chartIngresos"></canvas></div></div>
        </div>
    </div>
    <div class="col-lg-4">
        <div class="card h-100 hotel-next-card">
            <div class="hotel-card-head"><div><h2><i class="bi bi-calendar-event"></i> Próximas reservas</h2><p>Reservas pendientes o confirmadas.</p></div></div>
            <div class="hotel-next-list">
                @forelse ($proximas as $r)
                    <a href="{{ route('reservas.show', $r) }}">
                        <span class="hotel-room-badge">{{ $r->habitacion->numero }}</span>
                        <span><strong>{{ $r->huesped->nombre_completo }}</strong><small>{{ $r->fecha_checkin->format('d/m') }} → {{ $r->fecha_checkout->format('d/m') }} · {{ ucfirst($r->estado) }}</small></span>
                        <i class="bi bi-chevron-right"></i>
                    </a>
                @empty
                    <div class="hotel-ops-empty"><i class="bi bi-calendar-check"></i><span>Sin reservas próximas</span></div>
                @endforelse
            </div>
        </div>
    </div>
</div>
@endif
</div>
@endsection

@push('styles')
<style>
    .chart-box { position: relative; width: 100%; }

    /* Cabecera: no parte el nombre del hotel y se apila antes en anchos medios */
    .hotel-dashboard-heading p { flex-wrap: wrap; row-gap: .15rem; }
    .hotel-dashboard-heading p strong { white-space: nowrap; }
    @media (max-width: 1199px) {
        .hotel-dashboard-header { flex-direction: column; align-items: stretch; gap: 1rem; }
        .hotel-dashboard-header-actions { width: 100%; justify-content: flex-start; flex-wrap: wrap; }
        .hotel-dashboard-date { order: 0; width: auto; margin-right: auto; }
    }

    /* Prioridades: textos legibles, resumen de cobros y enlace "ver más" */
    .hotel-ops-empty { font-size: .82rem; }
    .hotel-ops-empty i { font-size: 1.6rem; }
    .hotel-ops-summary { display: flex; align-items: center; justify-content: space-between; gap: .5rem; padding: .55rem .85rem; background: var(--hp-surface-2); border-bottom: 1px solid var(--hp-border); font-size: .74rem; color: var(--hp-muted); }
    .hotel-ops-summary strong { color: var(--hp-ink); font-size: .95rem; font-variant-numeric: tabular-nums; }
    .hotel-ops-more { display: flex; align-items: center; justify-content: center; gap: .4rem; padding: .7rem; border-top: 1px solid var(--hp-border); font-size: .78rem; font-weight: 700; color: var(--hp-primary); text-decoration: none; }
    .hotel-ops-more:hover { background: var(--hp-accent-soft); }
    .hotel-ops-panel .hotel-ops-list { max-height: none; overflow: visible; }

    /* Estados vacíos de gráficos y notas */
    .hotel-chart-empty { min-height: 200px; gap: .25rem; }
    .hotel-chart-empty strong { color: var(--hp-ink); font-size: .95rem; }
    .hotel-indicators-note { display: flex; align-items: center; gap: .5rem; margin: 0; padding: 0 1rem 1rem; color: var(--hp-muted); font-size: .78rem; }
</style>
@endpush

@push('scripts')
<script>
@if($roleMode !== 'housekeeping')
    // Plugin: muestra "Sin datos" en el centro cuando la dona está vacía
    const emptyDoughnut = {
        id: 'emptyDoughnut',
        afterDraw(chart) {
            const ds = chart.data.datasets[0]?.data || [];
            const total = ds.reduce((a, b) => a + (Number(b) || 0), 0);
            if (total > 0) return;
            const { ctx, chartArea } = chart;
            if (!chartArea) return;
            const cx = (chartArea.left + chartArea.right) / 2;
            const cy = (chartArea.top + chartArea.bottom) / 2;
            const r = Math.min(chartArea.right - chartArea.left, chartArea.bottom - chartArea.top) / 2 - 4;
            ctx.save();
            // anillo gris
            ctx.beginPath();
            ctx.arc(cx, cy, r, 0, Math.PI * 2);
            ctx.arc(cx, cy, r * 0.62, 0, Math.PI * 2, true);
            ctx.fillStyle = window.hpThemeColor('--hp-surface-3') || '#eef1f5';
            ctx.fill('evenodd');
            // texto
            ctx.fillStyle = window.hpThemeColor('--hp-muted') || '#9aa4b2';
            ctx.font = '600 13px system-ui, sans-serif';
            ctx.textAlign = 'center';
            ctx.textBaseline = 'middle';
            ctx.fillText('Sin datos', cx, cy);
            ctx.restore();
        }
    };

    const ctxO = document.getElementById('chartOcupacion');
    if (ctxO) new Chart(ctxO, {
        type: 'bar',
        data: {
            labels: @json($labels7),
            datasets: [{
                label: 'Habitaciones ocupadas',
                data: @json($data7),
                backgroundColor: '#22a565',
                borderRadius: 6,
                maxBarThickness: 46
            }]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            plugins: {
                legend: { display: false },
                tooltip: { callbacks: { label: c => ` ${c.parsed.y} hab. ocupadas` } }
            },
            scales: { y: { beginAtZero: true, ticks: { precision: 0, stepSize: 1 } } }
        }
    });

    // Estado de habitaciones (dona)
    new Chart(document.getElementById('chartHabEstado'), {
        type: 'doughnut',
        data: {
            labels: @json($habEstadoLabels),
            datasets: [{
                data: @json($habEstadoData),
                backgroundColor: @json($habEstadoColors),
                borderWidth: 2,
                borderColor: window.hpThemeColor('--hp-surface') || '#fff',
                hoverOffset: 8
            }]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            cutout: '62%',
            plugins: {
                legend: { position: 'bottom', labels: { boxWidth: 12, padding: 12, font: { size: 11 } } },
                tooltip: { callbacks: { label: c => ` ${c.label}: ${c.parsed} hab.` } }
            }
        },
        plugins: [emptyDoughnut]
    });

    // Reservas por estado del mes (dona)
    new Chart(document.getElementById('chartResEstado'), {
        type: 'doughnut',
        data: {
            labels: @json($resEstadoLabels),
            datasets: [{
                data: @json($resEstadoData),
                backgroundColor: @json($resEstadoColors),
                borderWidth: 2,
                borderColor: window.hpThemeColor('--hp-surface') || '#fff',
                hoverOffset: 8
            }]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            cutout: '62%',
            plugins: {
                legend: { position: 'bottom', labels: { boxWidth: 12, padding: 12, font: { size: 11 } } },
                tooltip: { callbacks: { label: c => ` ${c.label}: ${c.parsed}` } }
            }
        },
        plugins: [emptyDoughnut]
    });

    const ctxI = document.getElementById('chartIngresos');
    new Chart(ctxI, {
        type: 'line',
        data: {
            labels: @json($labels6),
            datasets: [{
                label: 'Ingresos (S/)',
                data: @json($data6),
                hpAccent: true,
                borderColor: window.hpThemeColor('--hp-primary') || '#7c3aed',
                backgroundColor: `rgba(${window.hpThemeColor('--hp-primary-rgb') || '124,58,237'},.14)`,
                fill: true,
                tension: .4,
                pointRadius: 4,
                pointBackgroundColor: window.hpThemeColor('--hp-primary') || '#7c3aed'
            }]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            plugins: { legend: { display: false } },
            scales: { y: { beginAtZero: true, ticks: { callback: v => 'S/ ' + v } } }
        }
    });
@endif
</script>
@endpush
