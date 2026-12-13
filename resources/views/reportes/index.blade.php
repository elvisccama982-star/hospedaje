@extends('layouts.app')
@section('title', 'Reportes')
@section('breadcrumb', 'Inicio / Reportes')

@php
    $money = fn ($value) => 'S/ '.number_format((float) $value, 2);
    $periodoTexto = $desde->format('d/m/Y').' al '.$hasta->format('d/m/Y');
    $estadoLabels = [
        'pendiente' => ['label' => 'Pendientes', 'icon' => 'hourglass-split', 'class' => 'is-pending'],
        'confirmada' => ['label' => 'Confirmadas', 'icon' => 'calendar-check', 'class' => 'is-confirmed'],
        'checkin' => ['label' => 'En estadía', 'icon' => 'door-open', 'class' => 'is-stay'],
        'checkout' => ['label' => 'Finalizadas', 'icon' => 'check2-circle', 'class' => 'is-done'],
        'cancelada' => ['label' => 'Canceladas', 'icon' => 'x-circle', 'class' => 'is-cancelled'],
    ];
    $presetLink = fn ($label, $icon, $from, $to) => [
        'label' => $label,
        'icon' => $icon,
        'url' => route('reportes', ['desde' => $from->format('Y-m-d'), 'hasta' => $to->format('Y-m-d')]),
        'active' => $desde->isSameDay($from) && $hasta->isSameDay($to),
    ];
    $presets = [
        $presetLink('Hoy', 'calendar-day', now()->startOfDay(), now()->endOfDay()),
        $presetLink('7 días', 'calendar-week', now()->subDays(6)->startOfDay(), now()->endOfDay()),
        $presetLink('30 días', 'calendar-range', now()->subDays(29)->startOfDay(), now()->endOfDay()),
        $presetLink('Mes actual', 'calendar3', now()->startOfMonth(), now()->endOfMonth()),
    ];
@endphp

@section('content')
<div class="hp-page-header reports-page-header">
    <div>
        <span class="reports-eyebrow"><i class="bi bi-clipboard2-data"></i> Inteligencia hotelera</span>
        <h1 class="hp-pagetitle">Reportes</h1>
        <p>Resumen financiero, ocupación y rendimiento del hotel para el periodo {{ $periodoTexto }}.</p>
    </div>
    <div class="reports-header-actions">
        <a href="{{ route('reportes.pdf', request()->only('desde','hasta')) }}" target="_blank" class="btn btn-danger"><i class="bi bi-file-earmark-pdf me-1"></i> PDF</a>
        <a href="{{ route('reportes.export', request()->only('desde','hasta')) }}" class="btn btn-success"><i class="bi bi-filetype-csv me-1"></i> CSV</a>
    </div>
</div>

<section class="reports-toolbar">
    <form method="GET" class="reports-date-form">
        <label><span>Desde</span><input type="date" name="desde" value="{{ $desde->format('Y-m-d') }}" class="form-control"></label>
        <label><span>Hasta</span><input type="date" name="hasta" value="{{ $hasta->format('Y-m-d') }}" class="form-control"></label>
        <button class="btn btn-primary"><i class="bi bi-funnel"></i> Aplicar periodo</button>
    </form>
    <nav class="reports-presets" aria-label="Periodos rápidos">
        @foreach($presets as $preset)
            <a href="{{ $preset['url'] }}" class="{{ $preset['active'] ? 'is-active' : '' }}"><i class="bi bi-{{ $preset['icon'] }}"></i> {{ $preset['label'] }}</a>
        @endforeach
    </nav>
</section>

<section class="reports-hero-grid">
    <article class="reports-hero-card">
        <div>
            <span><i class="bi bi-cash-stack"></i> Ingresos cobrados</span>
            <strong>{{ $money($ingresoTotal) }}</strong>
            <small>{{ $nFacturas }} factura{{ $nFacturas === 1 ? '' : 's' }} cobradas · Ticket promedio {{ $money($ticketProm) }}</small>
        </div>
        <a href="{{ route('facturacion') }}"><i class="bi bi-arrow-right"></i></a>
    </article>
    <article class="reports-hero-card is-warning">
        <div>
            <span><i class="bi bi-wallet2"></i> Cuentas por cobrar</span>
            <strong>{{ $money($cuentasPorCobrar) }}</strong>
            <small>Saldo pendiente de facturas del periodo.</small>
        </div>
        <a href="{{ route('facturacion', ['estado' => 'pendiente']) }}"><i class="bi bi-arrow-right"></i></a>
    </article>
</section>

<section class="reports-kpi-grid">
    <article class="reports-kpi-card is-occupancy"><span><i class="bi bi-pie-chart-fill"></i></span><div><small>Ocupación</small><strong>{{ $ocupacionPct }}%</strong><em>{{ $nochesVendidas }} noches vendidas</em></div></article>
    <article class="reports-kpi-card is-adr"><span><i class="bi bi-speedometer2"></i></span><div><small>ADR</small><strong>{{ $money($adr) }}</strong><em>Tarifa media diaria</em></div></article>
    <article class="reports-kpi-card is-revpar"><span><i class="bi bi-building-check"></i></span><div><small>RevPAR</small><strong>{{ $money($revpar) }}</strong><em>Ingreso por habitación disponible</em></div></article>
    <article class="reports-kpi-card is-bookings"><span><i class="bi bi-calendar2-check"></i></span><div><small>Reservas</small><strong>{{ $totalReservas }}</strong><em>{{ $reservasActivas }} activas · {{ $reservasCanceladas }} canceladas</em></div></article>
    <article class="reports-kpi-card is-nights"><span><i class="bi bi-moon-stars"></i></span><div><small>Estadía promedio</small><strong>{{ $promedioNoches }}</strong><em>noches por reserva</em></div></article>
</section>

<section class="reports-insights-grid">
    <article class="reports-chart-card">
        <header><div><h2>Ingresos por día</h2><p>Pagos cobrados en el periodo seleccionado.</p></div><span>{{ $money($ingresoTotal) }}</span></header>
        <div class="reports-chart-body">
            @if (count($labelsDia))
                <canvas id="chartDia" height="105"></canvas>
            @else
                <div class="reports-empty-mini"><i class="bi bi-bar-chart"></i><strong>Sin ingresos cobrados</strong><small>Cambia el periodo o registra pagos para ver la tendencia.</small></div>
            @endif
        </div>
    </article>

    <article class="reports-status-card">
        <header><h2>Reservas por estado</h2><p>Lectura rápida de operación.</p></header>
        <div class="reports-status-list">
            @forelse ($reservasPorEstado as $estado => $total)
                @php($meta = $estadoLabels[$estado] ?? ['label' => ucfirst($estado), 'icon' => 'circle', 'class' => ''])
                <span class="{{ $meta['class'] }}"><i class="bi bi-{{ $meta['icon'] }}"></i><strong>{{ $meta['label'] }}</strong><b>{{ $total }}</b></span>
            @empty
                <div class="reports-empty-mini"><i class="bi bi-calendar-x"></i><strong>Sin reservas</strong><small>No hay movimientos en este periodo.</small></div>
            @endforelse
        </div>
    </article>
</section>

<section class="reports-bottom-grid">
    <article class="reports-table-card">
        <header><div><h2>Ocupación e ingresos por tipo</h2><p>Qué tipo de habitación rinde mejor.</p></div></header>
        <div class="table-responsive">
            <table class="reports-table">
                <thead><tr><th>Tipo</th><th>Reservas</th><th>Noches</th><th>Ingreso</th><th>ADR</th></tr></thead>
                <tbody>
                    @forelse ($porTipo as $t)
                        <tr>
                            <td><strong>{{ $t->nombre }}</strong></td>
                            <td>{{ $t->reservas }}</td>
                            <td>{{ $t->noches }}</td>
                            <td class="is-money">{{ $money($t->ingreso) }}</td>
                            <td>{{ $money($t->noches > 0 ? $t->ingreso / $t->noches : 0) }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="5"><div class="reports-empty-row">Sin datos en el periodo.</div></td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </article>

    <div class="reports-side-stack">
        <article class="reports-table-card">
            <header><div><h2>Habitaciones más rentables</h2><p>Top por ingreso cobrado.</p></div></header>
            <div class="reports-ranking">
                @forelse ($topHabitaciones as $i => $h)
                    <span><b>{{ $i + 1 }}</b><strong>Hab. {{ $h->numero }}<small>{{ $h->reservas }} reserva{{ $h->reservas == 1 ? '' : 's' }}</small></strong><em>{{ $money($h->ingreso) }}</em></span>
                @empty
                    <div class="reports-empty-mini"><i class="bi bi-trophy"></i><strong>Sin ranking</strong><small>Aún no hay habitaciones con ingresos.</small></div>
                @endforelse
            </div>
        </article>

        <article class="reports-table-card">
            <header><div><h2>Métodos de pago</h2><p>Cómo se está cobrando.</p></div></header>
            <div class="reports-payment-methods">
                @forelse($porMetodoPago as $metodo => $total)
                    <span><i class="bi bi-credit-card-2-front"></i><strong>{{ ucfirst($metodo) }}</strong><b>{{ $money($total) }}</b></span>
                @empty
                    <div class="reports-empty-mini"><i class="bi bi-wallet2"></i><strong>Sin pagos</strong><small>No hay facturas pagadas en el periodo.</small></div>
                @endforelse
            </div>
        </article>
    </div>
</section>

<section class="reports-feedback-card">
    <header>
        <div><span class="reports-feedback-eyebrow"><i class="bi bi-heart-fill"></i> Voz del huésped</span><h2>Opiniones y comentarios</h2><p>Comentarios recibidos desde el portal web en el periodo seleccionado.</p></div>
        <div class="reports-feedback-summary"><strong>{{ $promedioCalificacion ?: '—' }}</strong><span>★ promedio<br>{{ $totalOpiniones }} opinión{{ $totalOpiniones === 1 ? '' : 'es' }}</span></div>
    </header>
    <div class="reports-feedback-list">
        @forelse($opiniones as $opinion)
            <article class="reports-feedback-item">
                <div class="reports-feedback-item-head"><div><strong>{{ $opinion->reserva->huesped->nombre_completo ?? 'Huésped' }}</strong><small>Habitación {{ $opinion->reserva->habitacion->numero ?? '—' }} · {{ $opinion->created_at?->format('d/m/Y') }}</small></div><span class="reports-feedback-rating">@for($star = 1; $star <= 5; $star++)<i class="bi bi-star-fill {{ $star <= $opinion->calificacion ? 'is-on' : '' }}"></i>@endfor <b>{{ $opinion->calificacion }}/5</b></span></div>
                <p>{{ $opinion->comentario ?: 'El huésped no dejó un comentario escrito.' }}</p>
            </article>
        @empty
            <div class="reports-feedback-empty"><i class="bi bi-chat-heart"></i><strong>Aún no hay opiniones en este periodo</strong><small>Cuando un huésped califique su estadía desde el portal, aparecerá aquí.</small></div>
        @endforelse
    </div>
</section>
@endsection

@push('scripts')
@if (count($labelsDia))
<script>
    new Chart(document.getElementById('chartDia'), {
        type: 'bar',
        data: {
            labels: @json($labelsDia),
            datasets: [{
                label: 'Ingresos (S/)',
                data: @json($dataDia),
                backgroundColor: window.hpThemeColor('--hp-primary') || '#7c3aed',
                borderRadius: 8,
                maxBarThickness: 42
            }]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            plugins: { legend: { display: false }, tooltip: { callbacks: { label: ctx => 'S/ ' + Number(ctx.raw || 0).toFixed(2) } } },
            scales: {
                y: { beginAtZero: true, ticks: { callback: v => 'S/ ' + v } },
                x: { grid: { display: false } }
            }
        }
    });
</script>
@endif
@endpush
