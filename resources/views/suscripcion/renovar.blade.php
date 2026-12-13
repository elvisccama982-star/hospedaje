@extends('layouts.app')
@section('title', 'Renovar suscripción')
@section('breadcrumb', 'Inicio / Renovar')

@section('content')
<div class="subscription-page">
    <div class="subscription-header">
        <div>
            <span class="subscription-eyebrow"><i class="bi bi-shield-check"></i> Renovación segura</span>
            <h1 class="hp-pagetitle mb-1">Renovar suscripción</h1>
                <p>Gestiona la renovación mensual de tu hotel y revisa tu vigencia.</p>
        </div>
        @if (auth()->user()->esAdmin())
            <a href="{{ route('plan') }}" class="btn btn-light subscription-change-plan">
                <i class="bi bi-gem"></i> Ver o cambiar plan
            </a>
        @endif
    </div>

    @if ($estado === 'vencida' || $estado === 'suspendida')
        <div class="subscription-alert is-warning">
            <i class="bi bi-exclamation-triangle"></i>
            <div>
                <strong>{{ $estado === 'suspendida' ? 'Tu cuenta está suspendida' : 'Tu suscripción venció' }}</strong>
                <span>
                    @if ($estado === 'suspendida')
                        Renueva tu suscripción o contacta a soporte para reactivar el acceso.
                    @else
                        Renueva para seguir usando reservas, habitaciones, housekeeping y reportes.
                    @endif
                </span>
            </div>
        </div>
    @endif

    @if($pagadoHoy)
        <div class="subscription-alert is-safe">
            <i class="bi bi-lock"></i>
            <div>
                <strong>Pago protegido contra doble cobro</strong>
                <span>Ya se registró una renovación pagada hoy para este plan. Por seguridad, el botón de pago queda bloqueado hasta mañana.</span>
            </div>
        </div>
    @endif

    <div class="subscription-layout">
        <section class="subscription-main">
            <article class="subscription-hero-card">
                <div class="subscription-hero-copy">
                    <span class="subscription-status is-{{ $estado }}">
                        <i class="bi bi-circle-fill"></i> {{ ucfirst($estado) }}
                    </span>
                    <h2>{{ $plan->nombre ?? 'Plan no asignado' }}</h2>
                    <p>{{ $plan->descripcion ?? 'Plan activo para operar el hospedaje con los módulos principales.' }}</p>
                    <div class="subscription-hero-meta">
                        <span>
                            <i class="bi bi-calendar-check"></i>
                            <strong>{{ optional($fechaVigencia)->format('d/m/Y') ?? 'Sin fecha' }}</strong>
                            <small>Vigente hasta</small>
                        </span>
                        <span>
                            <i class="bi bi-hourglass-split"></i>
                            <strong>{{ $diasRestantes }} días</strong>
                            <small>Restantes</small>
                        </span>
                        <span>
                            <i class="bi bi-building"></i>
                            <strong>{{ $empresa->nombre }}</strong>
                            <small>Empresa</small>
                        </span>
                    </div>
                </div>
                <div class="subscription-price-box">
                    <small>Monto mensual</small>
                    @if($precio > 0)
                        <strong>S/ {{ number_format($precio, 2) }}</strong>
                        <span>Renovación por 1 mes</span>
                    @else
                        <strong>Gratis</strong>
                        <span>Este plan no requiere cobro</span>
                    @endif
                </div>
            </article>

            <div class="subscription-usage-grid">
                <article>
                    <div>
                        <span><i class="bi bi-door-open"></i></span>
                        <div>
                            <strong>Habitaciones</strong>
                            <small>{{ $habitacionesActuales }} de {{ $habitacionesMaximas > 0 ? $habitacionesMaximas : 'ilimitadas' }}</small>
                        </div>
                        <b>{{ $habitacionesMaximas > 0 ? $porcentajeHabitaciones.'%' : '∞' }}</b>
                    </div>
                    <div class="progress"><div class="progress-bar" style="width: {{ $porcentajeHabitaciones }}%"></div></div>
                </article>
                <article>
                    <div>
                        <span><i class="bi bi-people"></i></span>
                        <div>
                            <strong>Usuarios</strong>
                            <small>{{ $usuariosActuales }} de {{ $usuariosMaximos > 0 ? $usuariosMaximos : 'ilimitados' }}</small>
                        </div>
                        <b>{{ $usuariosMaximos > 0 ? $porcentajeUsuarios.'%' : '∞' }}</b>
                    </div>
                    <div class="progress"><div class="progress-bar" style="width: {{ $porcentajeUsuarios }}%"></div></div>
                </article>
            </div>

            <article class="subscription-benefits-card">
                <header>
                    <span><i class="bi bi-stars"></i></span>
                    <div>
                        <h2>Qué mantiene activa tu renovación</h2>
                        <p>Todo lo necesario para operar el hotel sin interrupciones.</p>
                    </div>
                </header>
                <div class="subscription-benefits-list">
                    <span><i class="bi bi-calendar2-check"></i><strong>Reservas y calendario</strong><small>Control de llegadas, salidas y disponibilidad.</small></span>
                    <span><i class="bi bi-brush"></i><strong>Housekeeping</strong><small>Estados de limpieza, incidencias y mantenimiento.</small></span>
                    <span><i class="bi bi-receipt"></i><strong>Facturación y caja</strong><small>Pagos, saldos pendientes y comprobantes.</small></span>
                    <span><i class="bi bi-bar-chart"></i><strong>Reportes</strong><small>Indicadores para tomar mejores decisiones.</small></span>
                </div>
            </article>

            <article class="subscription-history-card">
                <header>
                    <span><i class="bi bi-clock-history"></i></span>
                    <div>
                        <h2>Historial de renovaciones</h2>
                        <p>Pagos registrados para esta empresa.</p>
                    </div>
                </header>

                @if($ultimosPagos->isNotEmpty())
                    <div class="subscription-history-list">
                        @php $paymentKeys = []; @endphp
                        @foreach ($ultimosPagos as $p)
                            @php
                                $paymentKey = optional($p->fecha_pago)->format('Y-m-d').'|'.$p->plan_id.'|'.number_format((float) $p->monto, 2, '.', '');
                                $isDuplicate = in_array($paymentKey, $paymentKeys, true);
                                $paymentKeys[] = $paymentKey;
                            @endphp
                            <div class="subscription-history-item {{ $isDuplicate ? 'is-duplicate' : '' }}">
                                <span><i class="bi bi-credit-card"></i></span>
                                <div>
                                    <strong>{{ $p->plan_nombre }}</strong>
                                    <small>{{ $p->periodo_inicio->format('d/m/Y') }} → {{ $p->periodo_fin->format('d/m/Y') }} · {{ ucfirst($p->metodo) }} · {{ $p->fecha_pago->format('d/m/Y') }}</small>
                                    @if($isDuplicate)
                                        <em><i class="bi bi-exclamation-circle"></i> Posible pago repetido</em>
                                    @endif
                                </div>
                                <b>S/ {{ number_format($p->monto, 2) }}</b>
                            </div>
                        @endforeach
                    </div>
                @else
                    <div class="subscription-empty-history">
                        <i class="bi bi-receipt"></i>
                        <strong>Aún no hay renovaciones</strong>
                        <small>Cuando registres un pago, aparecerá aquí como comprobante.</small>
                    </div>
                @endif
            </article>
        </section>

        <aside class="subscription-payment-card">
            <div class="subscription-payment-head">
                <span><i class="bi bi-shield-lock"></i></span>
                <div>
                    <h2>Registrar renovación</h2>
                <p>Registro simulado para extender el servicio por 1 mes.</p>
                </div>
            </div>

            <div class="subscription-invoice">
                <div>
                    <span>Plan actual</span>
                    <strong>{{ $plan->nombre ?? '—' }}</strong>
                </div>
                <div>
                    <span>Nuevo período</span>
                    <strong>{{ $inicioRenovacion->format('d/m/Y') }} → {{ $finRenovacion->format('d/m/Y') }}</strong>
                </div>
                <div>
                    <span>Subtotal</span>
                    <strong>S/ {{ number_format($precio, 2) }}</strong>
                </div>
                <div class="is-total">
                    <span>Total a pagar</span>
                    <strong>S/ {{ number_format($precio, 2) }}</strong>
                </div>
            </div>

            @if($precio <= 0)
                <div class="subscription-alert is-safe is-compact">
                    <i class="bi bi-check2-circle"></i>
                    <div><strong>Plan gratuito</strong><span>No hay monto pendiente para renovar.</span></div>
                </div>
            @endif

            @if($precio > 0 && ! $pagadoHoy)
                <form method="POST" action="{{ route('suscripcion.pagar') }}" class="subscription-payment-form">
                    @csrf
                    <div class="subscription-method-label">Método de registro</div>
                    <select name="metodo" class="form-select mb-3" required>
                        <option value="tarjeta">Tarjeta</option>
                        <option value="yape">Yape</option>
                        <option value="transferencia">Transferencia</option>
                    </select>
                    <button type="submit" class="btn btn-primary w-100 subscription-pay-button" data-payment-submit>
                        <i class="bi bi-check2-circle"></i> Registrar renovación simulada
                    </button>
                </form>
            @elseif($pagadoHoy)
                <div class="subscription-alert is-safe is-compact"><i class="bi bi-check2-circle"></i><div><strong>Renovación registrada</strong><span>Ya se registró una renovación para este plan durante el día de hoy.</span></div></div>
            @else
                <div class="subscription-alert is-safe is-compact"><i class="bi bi-check2-circle"></i><div><strong>Plan gratuito</strong><span>No hay monto pendiente para pagar.</span></div></div>
            @endif

            <div class="subscription-security-note">
                <i class="bi bi-info-circle"></i>
                <span>La renovación se registra de forma simulada y el sistema evita duplicar registros durante el mismo día.</span>
            </div>
        </aside>
    </div>
</div>
@endsection

@push('scripts')
<script>
    document.querySelectorAll('.subscription-payment-form').forEach(form => {
        form.addEventListener('submit', () => {
            const button = form.querySelector('[data-payment-submit]');
            if (!button) return;
            button.disabled = true;
            button.innerHTML = '<span class="spinner-border spinner-border-sm me-1"></span> Registrando pago...';
        });
    });
</script>
@endpush
