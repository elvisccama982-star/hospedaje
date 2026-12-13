@extends('layouts.plataforma')
@section('title', 'Dashboard de plataforma')

@section('content')
<section class="platform-dashboard-page">
    <div class="platform-dashboard-hero">
        <div><span class="platform-eyebrow"><i class="bi bi-grid-1x2-fill"></i> Centro de control</span><h1 class="hp-pagetitle">Panel de plataforma</h1><p>Supervisa el crecimiento, las suscripciones y la actividad de todos tus clientes desde un solo lugar.</p></div>
        <div class="platform-dashboard-actions"><span class="platform-live"><i class="bi bi-circle-fill"></i> Sistema operativo</span><a href="{{ route('plataforma.empresas.create') }}" class="btn btn-primary"><i class="bi bi-plus-lg me-1"></i>Nueva empresa</a></div>
    </div>

    <div class="platform-dashboard-kpis">
        <article><span class="is-purple"><i class="bi bi-buildings"></i></span><div><small>Empresas registradas</small><strong>{{ $totalEmpresas }}</strong><em><i class="bi bi-arrow-up-right"></i> Directorio completo</em></div></article>
        <article><span class="is-green"><i class="bi bi-check2-circle"></i></span><div><small>Empresas activas</small><strong>{{ $activas }}</strong><em><i class="bi bi-shield-check"></i> Acceso habilitado</em></div></article>
        <article><span class="is-red"><i class="bi bi-pause-circle"></i></span><div><small>Empresas suspendidas</small><strong>{{ $suspendidas }}</strong><em><i class="bi bi-info-circle"></i> Requieren atención</em></div></article>
        <article><span class="is-gold"><i class="bi bi-graph-up-arrow"></i></span><div><small>MRR estimado</small><strong>S/ {{ number_format($mrr, 2) }}</strong><em><i class="bi bi-calendar3"></i> Ingreso mensual</em></div></article>
    </div>

    <div class="platform-dashboard-secondary">
        <article><i class="bi bi-people-fill"></i><div><strong>{{ $totalUsuarios }}</strong><small>Usuarios totales</small></div></article><article><i class="bi bi-door-open-fill"></i><div><strong>{{ $totalHabitaciones }}</strong><small>Habitaciones</small></div></article><article><i class="bi bi-journal-check"></i><div><strong>{{ $totalReservas }}</strong><small>Reservas registradas</small></div></article><article><i class="bi bi-cash-stack"></i><div><strong>S/ {{ number_format($ingresoSuscripciones, 2) }}</strong><small>Ingresos acumulados</small></div></article>
    </div>

    <div class="platform-command-strip"><span><i class="platform-activity-dot"></i><strong>Salud de la cartera</strong> · {{ $enPrueba }} empresas en prueba y {{ $porVencer }} vencen en los próximos 7 días.</span><a href="{{ route('plataforma.empresas.index', ['vigencia' => 'vencida']) }}" class="platform-card-link">Revisar vencidas <i class="bi bi-arrow-right"></i></a></div>

    <div class="row g-3">
        <div class="col-xl-4"><div class="card platform-dashboard-card h-100"><div class="card-header"><div><i class="bi bi-pie-chart me-2"></i>Distribución por plan</div><a href="{{ route('plataforma.empresas.index') }}">Ver empresas</a></div><div class="card-body platform-plan-list">
            @forelse ($planes as $plan)
                @php $cantidad = $porPlan[$plan->id] ?? 0; $porcentaje = $totalEmpresas ? round(($cantidad / $totalEmpresas) * 100) : 0; @endphp
                <div class="platform-plan-row"><div class="platform-plan-title"><span>{{ $plan->nombre }}</span><strong>{{ $cantidad }}</strong></div><div class="platform-progress"><span style="width:{{ $porcentaje }}%"></span></div><small>S/ {{ number_format($plan->precio_mensual, 0) }}/mes <b>{{ $porcentaje }}%</b></small></div>
            @empty
                <div class="platform-empty-state"><i class="bi bi-box"></i><strong>No hay planes registrados</strong></div>
            @endforelse
        </div></div></div>
        <div class="col-xl-8"><div class="card platform-dashboard-card h-100"><div class="card-header"><div><i class="bi bi-clock-history me-2"></i>Empresas recientes</div><a href="{{ route('plataforma.empresas.index') }}">Ver todas <i class="bi bi-arrow-right"></i></a></div><div class="table-responsive"><table class="table align-middle mb-0 platform-dashboard-table"><thead><tr><th>Empresa</th><th>Plan</th><th>Suscripción</th><th>Registro</th><th></th></tr></thead><tbody>
            @forelse ($recientes as $e)
                @php $iniciales = collect(explode(' ', trim($e->nombre)))->filter()->take(2)->map(fn ($p) => mb_strtoupper(mb_substr($p, 0, 1)))->join(''); @endphp
                <tr><td><div class="platform-dashboard-company"><span>{{ $iniciales ?: 'EM' }}</span><div><a href="{{ route('plataforma.empresas.show', $e) }}">{{ $e->nombre }}</a><small>{{ $e->email ?: 'Sin correo' }}</small></div></div></td><td><span class="platform-plan-badge">{{ $e->plan->nombre ?? 'Sin plan' }}</span></td><td><span class="platform-subscription is-{{ $e->estadoSuscripcion() }}">{{ ucfirst($e->estadoSuscripcion()) }}</span></td><td class="text-muted">{{ $e->created_at->format('d/m/Y') }}</td><td class="text-end"><a href="{{ route('plataforma.empresas.show', $e) }}" class="btn btn-sm btn-light" title="Ver detalle"><i class="bi bi-chevron-right"></i></a></td></tr>
            @empty
                <tr><td colspan="5" class="text-center text-muted py-4">Sin empresas registradas.</td></tr>
            @endforelse
        </tbody></table></div></div></div>
    </div>

    <div class="card platform-dashboard-card"><div class="card-header"><div><i class="bi bi-shield-check me-2"></i>Actividad reciente de plataforma</div><a href="{{ route('plataforma.auditoria') }}">Abrir auditoría <i class="bi bi-arrow-right"></i></a></div><div class="table-responsive"><table class="table align-middle mb-0 platform-dashboard-table"><thead><tr><th>Acción</th><th>Descripción</th><th>Responsable</th><th>Fecha</th></tr></thead><tbody>
        @forelse ($ultimosEventos as $evento)
            <tr><td><span class="platform-audit-action">{{ $evento->action }}</span></td><td>{{ $evento->description }}</td><td>{{ $evento->actor?->name ?: 'Sistema' }}</td><td class="text-muted">{{ optional($evento->created_at)->format('d/m/Y H:i') }}</td></tr>
        @empty
            <tr><td colspan="4" class="text-center text-muted py-4">Las acciones del superadmin aparecerán aquí.</td></tr>
        @endforelse
    </tbody></table></div></div>
</section>
@endsection
