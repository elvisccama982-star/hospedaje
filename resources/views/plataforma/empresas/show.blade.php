@extends('layouts.plataforma')
@section('title', $empresa->nombre)

@section('content')
@php
    $iniciales = collect(explode(' ', trim($empresa->nombre)))->filter()->take(2)->map(fn ($p) => mb_strtoupper(mb_substr($p, 0, 1)))->join('');
    $fechaVencimiento = $empresa->suscripcion_hasta ?? $empresa->trial_ends_at;
@endphp

<section class="platform-detail-page">
    <div class="platform-detail-hero">
        <div class="platform-detail-identity">
            <span class="platform-detail-avatar">{{ $iniciales ?: 'EM' }}</span>
            <div><span class="platform-eyebrow"><i class="bi bi-buildings"></i> Ficha de empresa</span><h1 class="hp-pagetitle">{{ $empresa->nombre }}</h1><p><i class="bi bi-envelope me-1"></i>{{ $empresa->email ?: 'Sin correo registrado' }} <span class="mx-2">·</span> ID #{{ $empresa->id }}</p></div>
        </div>
        <div class="platform-detail-actions"><span class="platform-status {{ $empresa->activo ? 'is-active' : 'is-paused' }}"><i class="bi bi-{{ $empresa->activo ? 'check-circle' : 'pause-circle' }}"></i> {{ $empresa->activo ? 'Activa' : 'Suspendida' }}</span><a href="{{ route('portal.index', $empresa->slug) }}" target="_blank" class="btn btn-primary"><i class="bi bi-box-arrow-up-right me-1"></i> Portal público</a><a href="#empresa-info" class="btn btn-light"><i class="bi bi-pencil me-1"></i> Editar</a><a href="{{ route('plataforma.empresas.index') }}" class="btn btn-light"><i class="bi bi-arrow-left me-1"></i> Empresas</a></div>
    </div>

    @if (session('temporary_password'))
        <div class="alert platform-temporary-alert"><i class="bi bi-key-fill me-2"></i><strong>Contraseña temporal:</strong><code>{{ session('temporary_password') }}</code><span>Entrégala al administrador y solicita que la cambie.</span></div>
    @endif

    <div class="platform-detail-kpis">
        <article><span class="is-purple"><i class="bi bi-gem"></i></span><div><small>Plan contratado</small><strong>{{ $empresa->plan->nombre ?? 'Sin plan' }}</strong></div></article>
        <article><span class="is-blue"><i class="bi bi-people"></i></span><div><small>Usuarios</small><strong>{{ $stats['usuarios'] }}</strong></div></article>
        <article><span class="is-teal"><i class="bi bi-door-open"></i></span><div><small>Habitaciones</small><strong>{{ $stats['habitaciones'] }}</strong></div></article>
        <article><span class="is-gold"><i class="bi bi-calendar-check"></i></span><div><small>Reservas activas</small><strong>{{ $stats['reservas_activas'] }}</strong><em>{{ $stats['reservas'] }} históricas</em></div></article>
    </div>

    <div class="row g-3">
        <div class="col-xl-8">
            <div class="card platform-detail-card mb-3" id="empresa-info"><div class="card-header"><div><i class="bi bi-building me-2"></i>Información de la empresa</div><span class="platform-subscription is-{{ $empresa->estadoSuscripcion() }}">{{ ucfirst($empresa->estadoSuscripcion()) }}</span></div><div class="card-body"><div class="platform-info-grid">
                <div><small>RUC</small><strong>{{ $empresa->ruc ?: 'No registrado' }}</strong></div><div><small>Teléfono</small><strong>{{ $empresa->telefono ?: 'No registrado' }}</strong></div><div><small>Dirección</small><strong>{{ $empresa->direccion ?: 'No registrada' }}</strong></div><div><small>Registrada el</small><strong>{{ optional($empresa->created_at)->format('d/m/Y') ?: '—' }}</strong></div><div><small>Vencimiento</small><strong>{{ optional($fechaVencimiento)->format('d/m/Y') ?: 'Sin fecha' }}</strong></div><div><small>Días restantes</small><strong>{{ $empresa->diasRestantes() > 0 ? $empresa->diasRestantes().' días' : '—' }}</strong></div>
            </div><hr class="platform-detail-divider"><form method="POST" action="{{ route('plataforma.empresas.update', $empresa) }}" class="row g-3">@csrf @method('PUT')<div class="col-md-6"><label class="platform-form-label">Nombre</label><input name="nombre" value="{{ old('nombre', $empresa->nombre) }}" class="form-control" required></div><div class="col-md-6"><label class="platform-form-label">Correo</label><input type="email" name="email" value="{{ old('email', $empresa->email) }}" class="form-control"></div><div class="col-md-4"><label class="platform-form-label">RUC</label><input name="ruc" value="{{ old('ruc', $empresa->ruc) }}" class="form-control"></div><div class="col-md-4"><label class="platform-form-label">Teléfono</label><input name="telefono" value="{{ old('telefono', $empresa->telefono) }}" class="form-control"></div><div class="col-md-4"><label class="platform-form-label">Dirección</label><input name="direccion" value="{{ old('direccion', $empresa->direccion) }}" class="form-control"></div><div class="col-12 text-end"><button class="btn btn-primary"><i class="bi bi-check2 me-1"></i> Guardar cambios</button></div></form></div></div>

            <div class="card platform-detail-card mb-3"><div class="card-header"><div><i class="bi bi-people me-2"></i>Usuarios de la empresa</div><span class="platform-counter">{{ $stats['usuarios'] }} registrados</span></div><div class="table-responsive"><table class="table align-middle mb-0 platform-detail-table"><thead><tr><th>Usuario</th><th>Rol</th><th>Estado</th><th>Último acceso</th></tr></thead><tbody>
                @forelse ($empresa->usuarios->sortBy('name') as $usuario)<tr><td><strong>{{ $usuario->name }}</strong><small>{{ $usuario->email }}</small></td><td><span class="platform-plan-badge">{{ ucfirst($usuario->rol) }}</span></td><td><span class="platform-status {{ $usuario->activo ? 'is-active' : 'is-paused' }}">{{ $usuario->activo ? 'Activo' : 'Inactivo' }}</span></td><td class="text-muted">{{ optional($usuario->last_login_at)->format('d/m/Y H:i') ?: 'Nunca' }}</td></tr>@empty<tr><td colspan="4" class="text-center text-muted py-4">No hay usuarios registrados.</td></tr>@endforelse
            </tbody></table></div></div>

            <div class="card platform-detail-card"><div class="card-header"><div><i class="bi bi-receipt me-2"></i>Historial de pagos</div></div><div class="table-responsive"><table class="table align-middle mb-0 platform-detail-table"><thead><tr><th>Fecha</th><th>Plan</th><th>Período</th><th class="text-end">Monto</th></tr></thead><tbody>
                @forelse ($empresa->suscripcionPagos->sortByDesc('id') as $p)<tr><td>{{ $p->fecha_pago->format('d/m/Y') }}</td><td>{{ $p->plan_nombre }}</td><td>{{ $p->periodo_inicio->format('d/m/Y') }} → {{ $p->periodo_fin->format('d/m/Y') }}</td><td class="text-end fw-semibold">S/ {{ number_format($p->monto, 2) }}</td></tr>@empty<tr><td colspan="4" class="text-center text-muted py-4">Sin pagos registrados.</td></tr>@endforelse
            </tbody></table></div></div>
        </div>

        <div class="col-xl-4">
            <div class="card platform-detail-card mb-3"><div class="card-header"><div><i class="bi bi-sliders me-2"></i>Administrar suscripción</div></div><div class="card-body"><label class="platform-form-label">Plan actual</label><form method="POST" action="{{ route('plataforma.empresas.plan', $empresa) }}">@csrf<select name="plan_id" class="form-select mb-3">@foreach ($planes as $plan)<option value="{{ $plan->id }}" @selected($empresa->plan_id === $plan->id)>{{ $plan->nombre }} — S/ {{ number_format($plan->precio_mensual, 0) }}/mes</option>@endforeach</select><button class="btn btn-primary w-100"><i class="bi bi-arrow-repeat me-1"></i>Actualizar plan</button></form></div></div>
            <div class="card platform-detail-card mb-3"><div class="card-header"><div><i class="bi bi-calendar-plus me-2"></i>Renovación manual</div></div><div class="card-body"><p class="text-muted small">Extiende el acceso sin Mercado Pago. El registro queda guardado como pago manual.</p><form method="POST" action="{{ route('plataforma.empresas.extender', $empresa) }}" class="row g-2">@csrf<div class="col-7"><label class="platform-form-label">Días</label><input type="number" min="1" max="3650" name="dias" value="30" class="form-control" required></div><div class="col-5 d-flex align-items-end"><button class="btn btn-success w-100"><i class="bi bi-check2 me-1"></i> Extender</button></div></form></div></div>
            <div class="card platform-detail-card mb-3"><div class="card-header"><div><i class="bi bi-key me-2"></i>Acceso del administrador</div></div><div class="card-body"><p class="text-muted small">Genera una contraseña temporal para el administrador activo.</p><form method="POST" action="{{ route('plataforma.empresas.password.reset', $empresa) }}" onsubmit="return confirm('¿Generar una nueva contraseña temporal?')">@csrf<button class="btn btn-outline-primary w-100"><i class="bi bi-arrow-repeat me-1"></i> Generar contraseña</button></form></div></div>
            <div class="card platform-detail-card"><div class="card-body"><div class="platform-warning-box"><i class="bi bi-shield-check"></i><div><strong>Estado de acceso</strong><small>{{ $empresa->activo ? 'La empresa puede ingresar al sistema.' : 'La empresa no puede ingresar al sistema.' }}</small></div></div><form method="POST" action="{{ route('plataforma.empresas.toggle', $empresa) }}" onsubmit="return confirm('¿Confirmar cambio de estado de {{ $empresa->nombre }}?')">@csrf<button class="btn btn-{{ $empresa->activo ? 'outline-danger' : 'success' }} w-100 mt-3"><i class="bi bi-{{ $empresa->activo ? 'pause' : 'play' }}-fill me-1"></i>{{ $empresa->activo ? 'Suspender empresa' : 'Activar empresa' }}</button></form></div></div>
            <div class="card platform-detail-card mt-3"><div class="card-body"><div class="platform-warning-box"><i class="bi bi-person-badge"></i><div><strong>Soporte en contexto</strong><small>Entra temporalmente como administrador para revisar su experiencia.</small></div></div><form method="POST" action="{{ route('plataforma.empresas.impersonate', $empresa) }}" onsubmit="return confirm('Entrarás temporalmente como administrador de {{ $empresa->nombre }}. ¿Continuar?')">@csrf<button class="btn btn-outline-primary w-100 mt-3" {{ ! $empresa->activo ? 'disabled' : '' }}><i class="bi bi-box-arrow-in-right me-1"></i> Entrar al panel</button></form></div></div>
        </div>
    </div>

    <div class="card platform-detail-card">
        <div class="card-header"><div><i class="bi bi-clock-history me-2"></i>Actividad de la empresa</div><a href="{{ route('plataforma.auditoria') }}" class="platform-card-link">Ver auditoría</a></div>
        <div class="table-responsive"><table class="table align-middle mb-0 platform-detail-table"><thead><tr><th>Acción</th><th>Descripción</th><th>Responsable</th><th>Fecha</th></tr></thead><tbody>
            @forelse ($actividad as $log)<tr><td><span class="platform-audit-action">{{ $log->action }}</span></td><td>{{ $log->description }}<small>IP {{ $log->ip_address ?: 'no disponible' }}</small></td><td>{{ $log->actor?->name ?: 'Sistema' }}</td><td class="text-muted">{{ optional($log->created_at)->format('d/m/Y H:i') }}</td></tr>@empty<tr><td colspan="4" class="text-center text-muted py-4">Sin actividad registrada todavía.</td></tr>@endforelse
        </tbody></table></div>
    </div>
</section>
@endsection
