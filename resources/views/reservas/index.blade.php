@extends('layouts.app')
@section('title', 'Reservas')
@section('breadcrumb', 'Inicio / Reservas')

@php
    $segmento = request('segmento');
    $estadoActual = request('estado');
    $orden = request('orden', 'recientes');
    $hayFiltros = request()->filled('q') || request()->filled('estado') || request()->filled('segmento') || request()->filled('orden');
    $estadoLabels = [
        'pendiente' => ['label' => 'Pendiente', 'help' => 'Falta confirmar', 'icon' => 'hourglass-split'],
        'confirmada' => ['label' => 'Confirmada', 'help' => 'Por llegar', 'icon' => 'calendar-check'],
        'checkin' => ['label' => 'En estadía', 'help' => 'Alojado', 'icon' => 'door-open'],
        'checkout' => ['label' => 'Finalizada', 'help' => 'Check-out realizado', 'icon' => 'check2-circle'],
        'cancelada' => ['label' => 'Cancelada', 'help' => 'No activa', 'icon' => 'x-circle'],
    ];
    $quickFilters = [
        null => ['label' => 'Todas', 'icon' => 'collection', 'count' => $reservas->total()],
        'hoy' => ['label' => 'Hoy', 'icon' => 'calendar-day', 'count' => $reservasHoy],
        'llegadas' => ['label' => 'Llegadas', 'icon' => 'box-arrow-in-right', 'count' => $llegadasHoy],
        'salidas' => ['label' => 'Salidas', 'icon' => 'box-arrow-right', 'count' => $salidasHoy],
        'alojados' => ['label' => 'En estadía', 'icon' => 'person-check', 'count' => $enEstadia],
        'pendientes_pago' => ['label' => 'Pago pendiente', 'icon' => 'cash-coin', 'count' => $pendientesPago],
        'proximas' => ['label' => 'Próximas', 'icon' => 'calendar-plus', 'count' => null],
    ];
    $stateClass = fn ($estado) => 'is-'.str_replace('_', '-', $estado);
    $money = fn ($value) => 'S/ '.number_format((float) $value, 2);
@endphp

@section('content')
<div class="hp-page-header bookings-page-header">
    <div>
        <span class="bookings-eyebrow"><i class="bi bi-calendar2-week"></i> Operación de reservas</span>
        <h1 class="hp-pagetitle">Reservas</h1>
        <p>Controla llegadas, huéspedes alojados, salidas y pagos pendientes sin perderte en la tabla.</p>
    </div>
    <div class="bookings-header-actions">
        <a href="{{ route('calendario') }}" class="btn btn-light"><i class="bi bi-calendar3 me-1"></i> Ver calendario</a>
        <a href="{{ route('reservas.create') }}" class="btn btn-primary"><i class="bi bi-plus-circle me-1"></i> Nueva reserva</a>
    </div>
</div>

<section class="bookings-summary">
    <article class="bookings-summary-card is-today"><span><i class="bi bi-calendar-day"></i></span><div><small>Reservas de hoy</small><strong>{{ $reservasHoy }}</strong></div></article>
    <article class="bookings-summary-card is-arrival"><span><i class="bi bi-box-arrow-in-right"></i></span><div><small>Llegadas pendientes</small><strong>{{ $llegadasHoy }}</strong></div></article>
    <article class="bookings-summary-card is-stay"><span><i class="bi bi-person-check"></i></span><div><small>En estadía</small><strong>{{ $enEstadia }}</strong></div></article>
    <article class="bookings-summary-card is-departure"><span><i class="bi bi-box-arrow-right"></i></span><div><small>Salidas de hoy</small><strong>{{ $salidasHoy }}</strong></div></article>
    <article class="bookings-summary-card is-payment"><span><i class="bi bi-cash-coin"></i></span><div><small>Pago pendiente</small><strong>{{ $pendientesPago }}</strong></div></article>
    <article class="bookings-summary-card is-pending"><span><i class="bi bi-hourglass-split"></i></span><div><small>Sin confirmar</small><strong>{{ $pendientes }}</strong></div></article>
</section>

<section class="bookings-filters-card">
    <form method="GET" class="bookings-filter-form">
        <label class="bookings-filter-search">
            <i class="bi bi-search"></i>
            <input type="search" name="q" value="{{ request('q') }}" class="form-control" placeholder="Buscar por código, huésped, DNI o habitación...">
        </label>
        <select name="estado" class="form-select bookings-filter-select" aria-label="Estado de reserva">
            <option value="">Todos los estados</option>
            @foreach ($estados as $e)
                <option value="{{ $e }}" @selected($estadoActual === $e)>{{ $estadoLabels[$e]['label'] ?? ucfirst($e) }}</option>
            @endforeach
        </select>
        <select name="orden" class="form-select bookings-filter-select" aria-label="Ordenar reservas">
            <option value="recientes" @selected($orden === 'recientes')>Más recientes</option>
            <option value="checkin" @selected($orden === 'checkin')>Check-in cercano</option>
            <option value="checkout" @selected($orden === 'checkout')>Check-out cercano</option>
            <option value="total" @selected($orden === 'total')>Mayor total</option>
        </select>
        @if($segmento)<input type="hidden" name="segmento" value="{{ $segmento }}">@endif
        <button class="btn btn-primary"><i class="bi bi-funnel"></i> Filtrar</button>
        @if($hayFiltros)<a href="{{ route('reservas.index') }}" class="btn btn-light"><i class="bi bi-x-circle"></i> Limpiar</a>@endif
    </form>

    <nav class="bookings-quick-filters" aria-label="Filtros rápidos de reservas">
        @foreach($quickFilters as $key => $filter)
            <a class="{{ (string) $segmento === (string) $key ? 'is-active' : '' }}" href="{{ route('reservas.index', array_filter(['q' => request('q'), 'segmento' => $key, 'estado' => $estadoActual, 'orden' => $orden])) }}">
                <i class="bi bi-{{ $filter['icon'] }}"></i>
                <span>{{ $filter['label'] }}</span>
                @if(! is_null($filter['count']))<b>{{ $filter['count'] }}</b>@endif
            </a>
        @endforeach
    </nav>
</section>

<section class="bookings-table-card">
    <header>
        <div>
            <h2>Lista operativa</h2>
            <p>{{ $reservas->total() }} reserva{{ $reservas->total() === 1 ? '' : 's' }} encontradas</p>
        </div>
        <span><i class="bi bi-lightning-charge"></i> Acciones según estado</span>
    </header>

    <div class="table-responsive">
        <table class="bookings-table">
            <thead>
                <tr>
                    <th>Reserva</th>
                    <th>Huésped</th>
                    <th>Habitación</th>
                    <th>Estadía</th>
                    <th>Estado</th>
                    <th>Pago</th>
                    <th class="text-end">Acciones</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($reservas as $r)
                    @php
                        $estado = $estadoLabels[$r->estado] ?? ['label' => ucfirst($r->estado), 'help' => '', 'icon' => 'circle'];
                        $pagado = $r->factura?->pagos?->sum('monto') ?? 0;
                        $saldo = $r->factura ? max(0, (float) $r->factura->total - (float) $pagado) : 0;
                        $personas = (int) $r->adultos + (int) $r->ninos;
                        $isArrivalToday = $r->fecha_checkin->isToday() && in_array($r->estado, ['pendiente', 'confirmada'], true);
                        $isDepartureToday = $r->fecha_checkout->isToday() && $r->estado === 'checkin';
                        $isExpired = $r->fecha_checkin->isPast() && $r->estado === 'pendiente';
                    @endphp
                    <tr>
                        <td>
                            <a href="{{ route('reservas.show', $r) }}" class="booking-code">
                                <span><i class="bi bi-receipt"></i></span>
                                <span><strong>{{ $r->codigo }}</strong><small>Creada {{ $r->created_at->format('d/m/Y') }}</small></span>
                            </a>
                        </td>
                        <td>
                            <div class="booking-guest">
                                <strong>{{ $r->huesped->nombre_completo ?? 'Sin huésped' }}</strong>
                                <small>{{ $r->huesped?->documento_tipo }} {{ $r->huesped?->documento_numero }}</small>
                            </div>
                        </td>
                        <td>
                            <div class="booking-room">
                                <span>{{ $r->habitacion->numero ?? '—' }}</span>
                                <small>{{ $r->habitacion->tipo->nombre ?? 'Sin tipo' }}</small>
                            </div>
                        </td>
                        <td>
                            <div class="booking-dates">
                                <strong>{{ $r->fecha_checkin->format('d/m') }} <i class="bi bi-arrow-right"></i> {{ $r->fecha_checkout->format('d/m') }}</strong>
                                <small>{{ $r->noches }} noche{{ $r->noches == 1 ? '' : 's' }} · {{ $personas }} persona{{ $personas == 1 ? '' : 's' }}</small>
                                <div>
                                    @if($isArrivalToday)<em class="is-arrival">Llega hoy</em>@endif
                                    @if($isDepartureToday)<em class="is-departure">Sale hoy</em>@endif
                                    @if($isExpired)<em class="is-risk">Vencida</em>@endif
                                </div>
                            </div>
                        </td>
                        <td><span class="booking-state {{ $stateClass($r->estado) }}"><i class="bi bi-{{ $estado['icon'] }}"></i><span>{{ $estado['label'] }}<small>{{ $estado['help'] }}</small></span></span></td>
                        <td>
                            <div class="booking-payment">
                                <strong>{{ $money($r->total) }}</strong>
                                @if($r->factura)
                                    <small class="{{ $saldo > 0 ? 'is-due' : 'is-paid' }}">{{ $saldo > 0 ? 'Saldo '.$money($saldo) : 'Pagado' }}</small>
                                @else
                                    <small>Sin factura</small>
                                @endif
                            </div>
                        </td>
                        <td>
                            <div class="booking-actions">
                                @if($r->estado === 'pendiente')
                                    <form method="POST" action="{{ route('reservas.estado', $r) }}">@csrf @method('PATCH')<input type="hidden" name="estado" value="confirmada"><button class="btn btn-sm btn-primary" title="Confirmar reserva"><i class="bi bi-check2"></i><span>Confirmar</span></button></form>
                                @elseif($r->estado === 'confirmada')
                                    <form method="POST" action="{{ route('reservas.estado', $r) }}">@csrf @method('PATCH')<input type="hidden" name="estado" value="checkin"><button class="btn btn-sm btn-success" title="Hacer check-in"><i class="bi bi-door-open"></i><span>Check-in</span></button></form>
                                @elseif($r->estado === 'checkin' && $saldo > 0)
                                    <button type="button" class="btn btn-sm btn-warning booking-payment-checkout" title="Cobrar saldo y hacer check-out" data-bs-toggle="modal" data-bs-target="#bookingCheckoutPaymentModal" data-action="{{ route('reservas.cobrar-checkout', $r) }}" data-code="{{ $r->codigo }}" data-guest="{{ $r->huesped->nombre_completo ?? 'Sin huésped' }}" data-room="{{ $r->habitacion->numero ?? '—' }}" data-total="{{ number_format((float) $r->factura?->total, 2, '.', '') }}" data-saldo="{{ number_format($saldo, 2, '.', '') }}"><i class="bi bi-cash-coin"></i><span>Cobrar y salir</span></button>
                                @elseif($r->estado === 'checkin')
                                    <form method="POST" action="{{ route('reservas.estado', $r) }}" data-confirm="¿Confirmar check-out de {{ $r->codigo }}? La habitación pasará a limpieza.">@csrf @method('PATCH')<input type="hidden" name="estado" value="checkout"><button class="btn btn-sm btn-info text-white" title="Hacer check-out"><i class="bi bi-box-arrow-right"></i><span>Check-out</span></button></form>
                                @endif
                                <a href="{{ route('reservas.show', $r) }}" class="btn btn-sm btn-light" title="Ver detalle"><i class="bi bi-eye"></i></a>
                                <div class="dropdown">
                                    <button class="btn btn-sm btn-light" type="button" data-bs-toggle="dropdown" aria-label="Más acciones"><i class="bi bi-three-dots-vertical"></i></button>
                                    <ul class="dropdown-menu dropdown-menu-end">
                                        <li><button type="button" class="dropdown-item js-ticket" data-url="{{ route('reservas.ticket', $r) }}" data-code="{{ $r->codigo }}"><i class="bi bi-receipt"></i> Ticket térmico</button></li>
                                        <li><a class="dropdown-item" href="{{ route('reservas.edit', $r) }}"><i class="bi bi-pencil"></i> Editar reserva</a></li>
                                        @if(! in_array($r->estado, ['cancelada', 'checkout'], true))
                                            <li><form method="POST" action="{{ route('reservas.estado', $r) }}" data-confirm="¿Cancelar la reserva {{ $r->codigo }}?">@csrf @method('PATCH')<input type="hidden" name="estado" value="cancelada"><button class="dropdown-item text-warning"><i class="bi bi-x-circle"></i> Cancelar</button></form></li>
                                        @endif
                                        <li><hr class="dropdown-divider"></li>
                                        <li><form action="{{ route('reservas.destroy', $r) }}" method="POST" data-confirm="¿Eliminar definitivamente la reserva {{ $r->codigo }}?">@csrf @method('DELETE')<button class="dropdown-item text-danger"><i class="bi bi-trash"></i> Eliminar</button></form></li>
                                    </ul>
                                </div>
                            </div>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="7">
                            <div class="bookings-empty-state">
                                <span><i class="bi bi-calendar2-x"></i></span>
                                <h2>{{ $hayFiltros ? 'No encontramos reservas con esos filtros' : 'Todavía no hay reservas registradas' }}</h2>
                                <p>{{ $hayFiltros ? 'Prueba limpiando filtros o buscando otro código, huésped o habitación.' : 'Crea la primera reserva para comenzar a controlar llegadas, salidas y pagos.' }}</p>
                                <div>
                                    @if($hayFiltros)<a href="{{ route('reservas.index') }}" class="btn btn-light">Limpiar filtros</a>@endif
                                    <a href="{{ route('reservas.create') }}" class="btn btn-primary"><i class="bi bi-plus-circle"></i> Nueva reserva</a>
                                </div>
                            </div>
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>
</section>

<section class="bookings-mobile-list">
    @foreach ($reservas as $r)
        @php
            $estado = $estadoLabels[$r->estado] ?? ['label' => ucfirst($r->estado), 'help' => '', 'icon' => 'circle'];
            $pagado = $r->factura?->pagos?->sum('monto') ?? 0;
            $saldo = $r->factura ? max(0, (float) $r->factura->total - (float) $pagado) : 0;
            $personas = (int) $r->adultos + (int) $r->ninos;
        @endphp
        <article class="booking-mobile-card">
            <header>
                <span class="booking-state {{ $stateClass($r->estado) }}"><i class="bi bi-{{ $estado['icon'] }}"></i></span>
                <div><strong>{{ $r->codigo }}</strong><small>{{ $r->huesped->nombre_completo ?? 'Sin huésped' }}</small></div>
                <b>Hab. {{ $r->habitacion->numero ?? '—' }}</b>
            </header>
            <div class="booking-mobile-grid">
                <span><i class="bi bi-calendar-range"></i><strong>{{ $r->fecha_checkin->format('d/m') }} → {{ $r->fecha_checkout->format('d/m') }}</strong><small>{{ $r->noches }} noche{{ $r->noches == 1 ? '' : 's' }}</small></span>
                <span><i class="bi bi-people"></i><strong>{{ $personas }}</strong><small>personas</small></span>
                <span><i class="bi bi-cash-stack"></i><strong>{{ $money($r->total) }}</strong><small>{{ $saldo > 0 ? 'Saldo '.$money($saldo) : 'Pagado' }}</small></span>
            </div>
            <footer>
                @if($r->estado === 'pendiente')
                    <form method="POST" action="{{ route('reservas.estado', $r) }}">@csrf @method('PATCH')<input type="hidden" name="estado" value="confirmada"><button class="btn btn-primary btn-sm"><i class="bi bi-check2"></i> Confirmar</button></form>
                @elseif($r->estado === 'confirmada')
                    <form method="POST" action="{{ route('reservas.estado', $r) }}">@csrf @method('PATCH')<input type="hidden" name="estado" value="checkin"><button class="btn btn-success btn-sm"><i class="bi bi-door-open"></i> Check-in</button></form>
                @elseif($r->estado === 'checkin' && $saldo > 0)
                    <button type="button" class="btn btn-warning btn-sm booking-payment-checkout" data-bs-toggle="modal" data-bs-target="#bookingCheckoutPaymentModal" data-action="{{ route('reservas.cobrar-checkout', $r) }}" data-code="{{ $r->codigo }}" data-guest="{{ $r->huesped->nombre_completo ?? 'Sin huésped' }}" data-room="{{ $r->habitacion->numero ?? '—' }}" data-total="{{ number_format((float) $r->factura?->total, 2, '.', '') }}" data-saldo="{{ number_format($saldo, 2, '.', '') }}"><i class="bi bi-cash-coin"></i> Cobrar</button>
                @elseif($r->estado === 'checkin')
                    <form method="POST" action="{{ route('reservas.estado', $r) }}" data-confirm="¿Confirmar check-out de {{ $r->codigo }}? La habitación pasará a limpieza.">@csrf @method('PATCH')<input type="hidden" name="estado" value="checkout"><button class="btn btn-info text-white btn-sm"><i class="bi bi-box-arrow-right"></i> Check-out</button></form>
                @endif
                <a href="{{ route('reservas.show', $r) }}" class="btn btn-light btn-sm"><i class="bi bi-eye"></i> Ver</a>
                <a href="{{ route('reservas.edit', $r) }}" class="btn btn-light btn-sm"><i class="bi bi-pencil"></i> Editar</a>
                <button type="button" class="btn btn-light btn-sm js-ticket" data-url="{{ route('reservas.ticket', $r) }}" data-code="{{ $r->codigo }}"><i class="bi bi-receipt"></i> Ticket</button>
            </footer>
        </article>
    @endforeach
</section>

<div class="mt-3">{{ $reservas->links() }}</div>

<div class="modal fade" id="bookingCheckoutPaymentModal" tabindex="-1" aria-labelledby="bookingCheckoutPaymentTitle" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <form method="POST" class="modal-content booking-payment-modal" id="bookingCheckoutPaymentForm">
            @csrf
            <div class="modal-header">
                <div class="booking-payment-modal-title">
                    <span><i class="bi bi-cash-coin"></i></span>
                    <div>
                        <small>Salida con saldo pendiente</small>
                        <h2 id="bookingCheckoutPaymentTitle">Cobrar antes del check-out</h2>
                    </div>
                </div>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Cerrar"></button>
            </div>
            <div class="modal-body">
                <div class="booking-payment-alert"><i class="bi bi-exclamation-triangle"></i><span>Para evitar cuentas olvidadas, el check-out solo se completará cuando el saldo quede en cero.</span></div>
                <section class="booking-payment-details">
                    <article><small>Reserva</small><strong id="checkoutPaymentCode">—</strong></article>
                    <article><small>Huésped</small><strong id="checkoutPaymentGuest">—</strong></article>
                    <article><small>Habitación</small><strong id="checkoutPaymentRoom">—</strong></article>
                    <article class="is-due"><small>Saldo pendiente</small><strong>S/ <span id="checkoutPaymentDue">0.00</span></strong></article>
                </section>
                <div class="row g-3">
                    <div class="col-md-6">
                        <label class="form-label" for="checkoutPaymentAmount">Monto a cobrar</label>
                        <div class="input-group"><span class="input-group-text">S/</span><input type="number" step="0.01" min="0.01" name="monto" id="checkoutPaymentAmount" class="form-control" required></div>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label" for="checkoutPaymentMethod">Método de pago</label>
                        <select name="metodo_pago" id="checkoutPaymentMethod" class="form-select" required>
                            <option value="efectivo">Efectivo</option>
                            <option value="tarjeta">Tarjeta</option>
                            <option value="yape">Yape</option>
                            <option value="transferencia">Transferencia</option>
                        </select>
                    </div>
                    <div class="col-12">
                        <label class="form-label" for="checkoutPaymentNote">Nota opcional</label>
                        <input name="nota" id="checkoutPaymentNote" class="form-control" placeholder="Ej.: Pago cobrado en recepción antes de la salida">
                    </div>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-light" data-bs-dismiss="modal">Cancelar</button>
                <button class="btn btn-primary"><i class="bi bi-check2-circle"></i> Registrar pago y finalizar</button>
            </div>
        </form>
    </div>
</div>

@include('reservas.partials.ticket-modal')
@endsection

@push('scripts')
<script>
    document.querySelectorAll('.booking-payment-checkout').forEach(button => {
        button.addEventListener('click', () => {
            const form = document.getElementById('bookingCheckoutPaymentForm');
            const amount = document.getElementById('checkoutPaymentAmount');
            const due = Number(button.dataset.saldo || 0).toFixed(2);

            form.action = button.dataset.action;
            document.getElementById('checkoutPaymentCode').textContent = button.dataset.code || '—';
            document.getElementById('checkoutPaymentGuest').textContent = button.dataset.guest || '—';
            document.getElementById('checkoutPaymentRoom').textContent = button.dataset.room || '—';
            document.getElementById('checkoutPaymentDue').textContent = due;
            amount.value = due;
            amount.max = due;
            setTimeout(() => amount.focus(), 350);
        });
    });
</script>
@endpush
