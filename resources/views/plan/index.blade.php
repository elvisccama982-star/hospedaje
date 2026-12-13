@extends('layouts.app')
@section('title', 'Mi Plan')
@section('breadcrumb', 'Inicio / Mi Plan')

@php
    $money = fn ($value) => (float) $value > 0 ? 'S/ '.number_format((float) $value, 2) : 'Gratis';
    $estadoMeta = [
        'activa' => ['label' => 'Suscripción activa', 'icon' => 'check-circle-fill', 'class' => 'is-active'],
        'prueba' => ['label' => 'Periodo de prueba', 'icon' => 'stopwatch-fill', 'class' => 'is-trial'],
        'vencida' => ['label' => 'Suscripción vencida', 'icon' => 'exclamation-triangle-fill', 'class' => 'is-expired'],
        'suspendida' => ['label' => 'Cuenta suspendida', 'icon' => 'x-octagon-fill', 'class' => 'is-suspended'],
        'sin empresa' => ['label' => 'Sin empresa', 'icon' => 'building-x', 'class' => 'is-expired'],
    ][$estado] ?? ['label' => ucfirst($estado), 'icon' => 'info-circle', 'class' => ''];
    $limitText = fn ($used, $max, $label) => $used.' de '.($max ?: '∞').' '.$label;
@endphp

@section('content')
<div class="hp-page-header plan-page-header">
    <div>
        <span class="plan-eyebrow"><i class="bi bi-gem"></i> Suscripción y límites</span>
        <h1 class="hp-pagetitle">Mi Plan</h1>
        <p>Revisa tu plan actual, el uso de recursos y cambia de paquete cuando tu hotel crezca.</p>
    </div>
    <div class="plan-header-actions">
        <a href="{{ route('suscripcion.renovar') }}" class="btn btn-primary"><i class="bi bi-credit-card me-1"></i> Renovar suscripción</a>
    </div>
</div>

@if ($empresa)
<section class="plan-hero">
    <article class="plan-current-card">
        <div class="plan-current-main">
            <span class="plan-status {{ $estadoMeta['class'] }}"><i class="bi bi-{{ $estadoMeta['icon'] }}"></i> {{ $estadoMeta['label'] }}</span>
            <h2>{{ $planActual?->nombre ?? 'Sin plan asignado' }}</h2>
            <p>{{ $planActual?->descripcion ?: 'Gestiona habitaciones, usuarios y módulos de operación para tu hospedaje.' }}</p>
            <div class="plan-current-meta">
                <span><i class="bi bi-building"></i><strong>{{ $empresa->nombre }}</strong><small>Empresa</small></span>
                <span><i class="bi bi-calendar-check"></i><strong>{{ $fechaVencimiento ? $fechaVencimiento->format('d/m/Y') : 'Sin fecha' }}</strong><small>Vigente hasta</small></span>
                <span><i class="bi bi-clock-history"></i><strong>{{ $diasRestantes }}</strong><small>Días restantes</small></span>
            </div>
        </div>
        <div class="plan-price-box">
            <small>Precio mensual</small>
            <strong>{{ $money($planActual?->precio_mensual ?? 0) }}</strong>
            @if(($planActual?->precio_mensual ?? 0) > 0)<span>/ mes</span>@endif
            @if($pagadoHoy)
                <button class="btn btn-light" disabled><i class="bi bi-shield-check me-1"></i> Renovación registrada hoy</button>
            @else
                <a href="{{ route('suscripcion.renovar') }}" class="btn btn-light">Pagar ahora</a>
            @endif
        </div>
    </article>

    <aside class="plan-usage-card">
        <header><span><i class="bi bi-speedometer2"></i></span><div><h2>Uso actual</h2><p>Controla si estás cerca del límite.</p></div></header>
        <div class="plan-usage-row">
            <div><strong>Habitaciones</strong><small>{{ $limitText($uso['habitaciones'], $maxHabitaciones, 'habitaciones') }}</small></div>
            <b>{{ $maxHabitaciones ? $usoHabitacionesPct.'%' : '∞' }}</b>
            <div class="progress"><div class="progress-bar" style="width:{{ $maxHabitaciones ? $usoHabitacionesPct : 16 }}%"></div></div>
        </div>
        <div class="plan-usage-row">
            <div><strong>Usuarios</strong><small>{{ $limitText($uso['usuarios'], $maxUsuarios, 'usuarios') }}</small></div>
            <b>{{ $maxUsuarios ? $usoUsuariosPct.'%' : '∞' }}</b>
            <div class="progress"><div class="progress-bar" style="width:{{ $maxUsuarios ? $usoUsuariosPct : 16 }}%"></div></div>
        </div>
        <div class="plan-usage-tip"><i class="bi bi-lightbulb"></i> Si llegas al límite, cambia a un plan superior antes de crear más habitaciones o usuarios.</div>
    </aside>
</section>
@endif

<section class="plan-section-heading">
    <div><h2>Planes disponibles</h2><p>Elige el paquete que mejor encaja con la operación de tu hotel.</p></div>
    <span>{{ $planes->count() }} opciones</span>
</section>

<section class="plan-card-grid">
    @foreach ($planes as $plan)
        @php
            $actual = $empresa && $empresa->plan_id === $plan->id;
            $popular = in_array($plan->slug, ['pro', 'empresarial'], true);
            $upgrade = $planActual && (float) $plan->precio_mensual > (float) $planActual->precio_mensual;
            $limitedByRooms = $plan->max_habitaciones && $uso['habitaciones'] > $plan->max_habitaciones;
            $limitedByUsers = $plan->max_usuarios && $uso['usuarios'] > $plan->max_usuarios;
            $cannotUse = $limitedByRooms || $limitedByUsers;
        @endphp
        <article class="plan-option-card {{ $actual ? 'is-current' : '' }} {{ $popular ? 'is-popular' : '' }}">
            @if($actual)<span class="plan-ribbon is-current"><i class="bi bi-check2-circle"></i> Plan actual</span>@elseif($popular)<span class="plan-ribbon">Recomendado</span>@endif
            <header>
                <h3>{{ $plan->nombre }}</h3>
                <p>{{ $plan->descripcion ?: 'Plan para administrar tu hospedaje con herramientas profesionales.' }}</p>
            </header>
            <div class="plan-option-price">
                <strong>{{ $money($plan->precio_mensual) }}</strong>
                @if($plan->precio_mensual > 0)<span>/ mes</span>@endif
            </div>
            <ul class="plan-feature-list">
                <li><i class="bi bi-door-open-fill"></i><span>{{ $plan->limiteHabitaciones() }} habitaciones</span></li>
                <li><i class="bi bi-people-fill"></i><span>{{ $plan->limiteUsuarios() }} usuarios</span></li>
                <li class="{{ $plan->permite_reportes ? '' : 'is-muted' }}"><i class="bi bi-{{ $plan->permite_reportes ? 'check-circle-fill' : 'dash-circle' }}"></i><span>Reportes y exportación</span></li>
                <li class="{{ $plan->permite_temporadas ? '' : 'is-muted' }}"><i class="bi bi-{{ $plan->permite_temporadas ? 'check-circle-fill' : 'dash-circle' }}"></i><span>Tarifas por temporada</span></li>
            </ul>
            @if($cannotUse)
                <div class="plan-limit-warning"><i class="bi bi-exclamation-triangle"></i> Tu uso actual supera los límites de este plan.</div>
            @endif
            <footer>
                @if ($actual)
                    <button class="btn btn-outline-primary w-100" disabled><i class="bi bi-check2"></i> Estás usando este plan</button>
                @else
                    <form method="POST" action="{{ route('plan.cambiar') }}" data-confirm="¿Cambiar al plan {{ $plan->nombre }}?">
                        @csrf
                        <input type="hidden" name="plan_id" value="{{ $plan->id }}">
                        <button class="btn {{ $upgrade ? 'btn-primary' : 'btn-light' }} w-100" @disabled($cannotUse)><i class="bi bi-arrow-repeat"></i> {{ $upgrade ? 'Subir a este plan' : 'Cambiar a este plan' }}</button>
                    </form>
                @endif
            </footer>
        </article>
    @endforeach
</section>

<section class="plan-bottom-grid">
    <article class="plan-benefits-card">
        <header><span><i class="bi bi-shield-check"></i></span><div><h2>Qué incluye tu panel</h2><p>Módulos principales para operar el hospedaje.</p></div></header>
        <div class="plan-benefits-list">
            <span><i class="bi bi-calendar2-week"></i><strong>Reservas y calendario</strong><small>Control de llegadas, salidas y disponibilidad.</small></span>
            <span><i class="bi bi-brush"></i><strong>Housekeeping</strong><small>Flujo de limpieza y mantenimiento por habitación.</small></span>
            <span><i class="bi bi-receipt"></i><strong>Facturación</strong><small>Pagos, saldos y comprobantes.</small></span>
            <span><i class="bi bi-bar-chart"></i><strong>Reportes</strong><small>Indicadores hoteleros para tomar decisiones.</small></span>
        </div>
    </article>

    <article class="plan-history-card">
        <header><span><i class="bi bi-clock-history"></i></span><div><h2>Historial de renovaciones</h2><p>Últimos pagos registrados.</p></div></header>
        <div class="plan-history-list">
            @forelse($pagos->take(5) as $pago)
                <span><i class="bi bi-credit-card"></i><strong>{{ $pago->plan_nombre }}<small>{{ $pago->fecha_pago->format('d/m/Y') }} · {{ ucfirst($pago->metodo) }}</small></strong><b>S/ {{ number_format($pago->monto, 2) }}</b></span>
            @empty
                <div class="plan-empty-history"><i class="bi bi-receipt"></i><strong>Sin renovaciones registradas</strong><small>Cuando renueves tu suscripción, aparecerá aquí.</small></div>
            @endforelse
        </div>
        <a href="{{ route('suscripcion.renovar') }}" class="plan-history-footer">Ir a suscripción <i class="bi bi-arrow-right"></i></a>
    </article>
</section>
@endsection
