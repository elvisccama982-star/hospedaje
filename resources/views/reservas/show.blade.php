@extends('layouts.app')
@section('title', 'Reserva ' . $reserva->codigo)
@section('breadcrumb', 'Inicio / Reservas / ' . $reserva->codigo)

@section('content')
@php
    $productosBuscador = $productos->map(function ($product) {
        return [
            'id' => $product->id,
            'nombre' => $product->nombre,
            'precio' => (float) $product->precio,
            'categoria' => ucfirst($product->categoria),
            // null = el producto no lleva inventario
            'stock' => $product->controla_stock ? (int) $product->stock : null,
        ];
    })->values();
@endphp
<div class="reservation-page-head">
    <div><span class="reservation-eyebrow"><i class="bi bi-calendar-check"></i> Gestión de reserva</span><h1 class="hp-pagetitle mb-1">{{ $reserva->codigo }}</h1><p>Consulta los detalles de la estadía y mantén la operación bajo control.</p></div>
    <div>
        <button type="button" class="btn btn-outline-primary js-ticket" data-url="{{ route('reservas.ticket', $reserva) }}" data-code="{{ $reserva->codigo }}"><i class="bi bi-receipt me-1"></i> Ticket</button>
        <a href="{{ route('reservas.edit', $reserva) }}" class="btn btn-outline-secondary"><i class="bi bi-pencil me-1"></i> Editar</a>
        <a href="{{ route('reservas.index') }}" class="btn btn-light"><i class="bi bi-arrow-left me-1"></i> Volver</a>
    </div>
</div>

<section class="reservation-profile-hero">
    <div class="reservation-hero-main"><span class="reservation-hero-icon"><i class="bi bi-journal-check"></i></span><div><small>RESERVA ACTIVA</small><strong>{{ $reserva->huesped->nombre_completo }}</strong><span><i class="bi bi-door-open"></i> Habitación {{ $reserva->habitacion->numero }} · {{ $reserva->habitacion->tipo->nombre ?? 'Habitación' }}</span></div></div>
    <div class="reservation-hero-total"><small>Total de la cuenta</small><strong>S/ {{ number_format($reserva->totalCuenta(), 2) }}</strong><span>{{ $reserva->noches }} {{ $reserva->noches == 1 ? 'noche' : 'noches' }}</span></div>
    <div class="reservation-hero-meta"><span><i class="bi bi-calendar-event"></i><small>Check-in</small><strong>{{ $reserva->fecha_checkin->format('d/m/Y') }}</strong></span><span><i class="bi bi-calendar2-check"></i><small>Check-out</small><strong>{{ $reserva->fecha_checkout->format('d/m/Y') }}</strong></span><span><i class="bi bi-people"></i><small>Huéspedes</small><strong>{{ $reserva->adultos + $reserva->ninos }}</strong></span><span><i class="bi bi-circle-fill"></i><small>Estado</small><strong>{{ ucfirst($reserva->estado) }}</strong></span></div>
</section>

<div class="row g-3">
    <div class="col-lg-8">
        <div class="card mb-3">
            <div class="card-header">Detalle de la reserva</div>
            <div class="card-body">
                <div class="row">
                    <div class="col-md-6 mb-2"><small class="text-muted d-block">Huésped</small><strong>{{ $reserva->huesped->nombre_completo }}</strong></div>
                    <div class="col-md-6 mb-2"><small class="text-muted d-block">Documento</small>{{ $reserva->huesped->documento_tipo }} {{ $reserva->huesped->documento_numero }}</div>
                    <div class="col-md-6 mb-2"><small class="text-muted d-block">Habitación</small>N° {{ $reserva->habitacion->numero }} · {{ $reserva->habitacion->tipo->nombre ?? '' }}</div>
                    <div class="col-md-6 mb-2"><small class="text-muted d-block">Estado</small><span class="badge bg-{{ $reserva->badgeColor() }}">{{ ucfirst($reserva->estado) }}</span></div>
                    <div class="col-md-3 mb-2"><small class="text-muted d-block">Check-in</small>{{ $reserva->fecha_checkin->format('d/m/Y') }}</div>
                    <div class="col-md-3 mb-2"><small class="text-muted d-block">Check-out</small>{{ $reserva->fecha_checkout->format('d/m/Y') }}</div>
                    <div class="col-md-3 mb-2"><small class="text-muted d-block">Noches</small>{{ $reserva->noches }}</div>
                    <div class="col-md-3 mb-2"><small class="text-muted d-block">Huéspedes</small>{{ $reserva->adultos }} adultos, {{ $reserva->ninos }} niños</div>
                    @if ($reserva->notas)
                        <div class="col-12 mt-2"><small class="text-muted d-block">Notas</small>{{ $reserva->notas }}</div>
                    @endif
                </div>
            </div>
        </div>

        {{-- Consumos / cargos extra --}}
        <div class="card mb-3">
            <div class="card-header d-flex justify-content-between align-items-center">
                <span><i class="bi bi-cart-plus me-1"></i> Consumos y cargos</span>
                <span class="fw-semibold">Total: S/ {{ number_format($reserva->totalConsumos(), 2) }}</span>
            </div>
            <div class="card-body">
                @if ($reserva->estado !== 'cancelada')
                    <form method="POST" action="{{ route('reservas.consumos.store', $reserva) }}" class="row g-2 align-items-end mb-3">
                        @csrf
                        <div class="col-md-7">
                            <label class="form-label">Producto / servicio</label>
                            <div class="reservation-product-search" data-product-search>
                                <input type="hidden" name="producto_id" data-product-id required>
                                <div class="reservation-product-input-wrap">
                                    <i class="bi bi-search"></i>
                                    <input type="search" class="form-control" placeholder="Buscar producto o servicio..." autocomplete="off" data-product-input aria-label="Buscar producto o servicio">
                                    <button type="button" class="reservation-product-clear" data-product-clear aria-label="Limpiar producto" hidden><i class="bi bi-x-lg"></i></button>
                                </div>
                                <div class="reservation-product-suggestions" data-product-suggestions hidden></div>
                            </div>
                        </div>
                        <div class="col-md-3">
                            <label class="form-label">Cantidad</label>
                            <input type="number" name="cantidad" value="1" min="1" max="99" class="form-control" required>
                        </div>
                        <div class="col-md-2 d-grid">
                            <button class="btn btn-primary"><i class="bi bi-plus-lg"></i> Agregar</button>
                        </div>
                    </form>
                    @if (! $productos->count())
                        <div class="alert alert-warning small mb-3"><i class="bi bi-exclamation-triangle me-1"></i> No hay productos activos. <a href="{{ route('productos.create') }}">Crea el catálogo</a> primero.</div>
                    @endif
                @endif

                <div class="table-responsive">
                    <table class="table table-sm align-middle mb-0">
                        <thead class="table-light"><tr><th>Producto</th><th>Categoría</th><th class="text-center">Cant.</th><th class="text-end">P. unit</th><th class="text-end">Subtotal</th><th></th></tr></thead>
                        <tbody>
                            @forelse ($reserva->consumos as $c)
                                <tr>
                                    <td>{{ $c->descripcion }}</td>
                                    <td><span class="badge bg-light text-dark">{{ ucfirst($c->producto->categoria ?? '—') }}</span></td>
                                    <td class="text-center">{{ $c->cantidad }}</td>
                                    <td class="text-end">S/ {{ number_format($c->precio_unit, 2) }}</td>
                                    <td class="text-end fw-semibold">S/ {{ number_format($c->subtotal, 2) }}</td>
                                    <td class="text-end">
                                        @if ($reserva->estado !== 'cancelada')
                                        <form action="{{ route('reservas.consumos.destroy', [$reserva, $c]) }}" method="POST" onsubmit="return confirm('¿Quitar este consumo?')">
                                            @csrf @method('DELETE')
                                            <button class="btn btn-sm btn-outline-danger"><i class="bi bi-trash"></i></button>
                                        </form>
                                        @endif
                                    </td>
                                </tr>
                            @empty
                                <tr><td colspan="6" class="text-center text-muted py-3">Sin consumos registrados.</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>

        <div class="card">
            <div class="card-header">Cambiar estado</div>
            <div class="card-body d-flex flex-wrap gap-2">
                @php($saldoCheckout = $reserva->factura ? $reserva->factura->saldo() : 0)
                @foreach (['confirmada'=>'primary','checkin'=>'success','checkout'=>'info','cancelada'=>'danger'] as $estado => $color)
                    @if($estado === 'checkout' && $saldoCheckout > 0.001)
                        <a href="{{ route('facturacion.show', $reserva->factura) }}" class="btn btn-outline-warning btn-sm"><i class="bi bi-cash-coin me-1"></i> Cobrar S/ {{ number_format($saldoCheckout, 2) }}</a>
                        @continue
                    @endif
                    <form method="POST" action="{{ route('reservas.estado', $reserva) }}">
                        @csrf @method('PATCH')
                        <input type="hidden" name="estado" value="{{ $estado }}">
                        <button class="btn btn-outline-{{ $color }} btn-sm">{{ ucfirst($estado) }}</button>
                    </form>
                @endforeach
            </div>
        </div>
    </div>

    <div class="col-lg-4">
        <div class="card">
            <div class="card-header"><i class="bi bi-receipt me-1"></i> Resumen de cuenta</div>
            <div class="card-body">
                <div class="d-flex justify-content-between mb-2"><span class="text-muted">Hospedaje ({{ $reserva->noches }} noches)</span><span>S/ {{ number_format($reserva->total, 2) }}</span></div>
                <div class="d-flex justify-content-between mb-2"><span class="text-muted">Consumos extra</span><span>S/ {{ number_format($reserva->totalConsumos(), 2) }}</span></div>
                <hr>
                <div class="d-flex justify-content-between fs-5 fw-bold"><span>Total cuenta</span><span class="text-success">S/ {{ number_format($reserva->totalCuenta(), 2) }}</span></div>
                @if ($reserva->factura)
                    <hr>
                    <div class="d-flex justify-content-between small mb-1"><span class="text-muted">Factura {{ $reserva->factura->numero }}</span>
                        <span class="badge bg-{{ $reserva->factura->estado === 'pagada' ? 'success' : ($reserva->factura->estado==='anulada' ? 'secondary':'warning') }}">{{ ucfirst($reserva->factura->estado) }}</span></div>
                    <div class="d-flex justify-content-between small"><span class="text-muted">Saldo</span><span class="fw-semibold">S/ {{ number_format($reserva->factura->saldo(), 2) }}</span></div>
                    <a href="{{ route('facturacion.show', $reserva->factura) }}" class="btn btn-outline-primary btn-sm w-100 mt-3"><i class="bi bi-cash-coin me-1"></i> Ver factura / cobrar</a>
                @endif
            </div>
        </div>
    </div>
</div>
@include('reservas.partials.ticket-modal')
@endsection

@push('scripts')
<script>
document.querySelectorAll('[data-product-search]').forEach((search) => {
    const products = @json($productosBuscador);
    const input = search.querySelector('[data-product-input]');
    const hidden = search.querySelector('[data-product-id]');
    const suggestions = search.querySelector('[data-product-suggestions]');
    const clear = search.querySelector('[data-product-clear]');

    const money = value => `S/ ${Number(value).toFixed(2)}`;
    const render = () => {
        const query = input.value.trim().toLowerCase();
        const matches = products.filter(product => `${product.nombre} ${product.categoria}`.toLowerCase().includes(query)).slice(0, 8);
        suggestions.innerHTML = matches.length
            ? matches.map(product => `<button type="button" class="reservation-product-option" data-product-option="${product.id}"><span class="reservation-product-option-icon"><i class="bi bi-box-seam"></i></span><span><strong>${product.nombre}</strong><small>${product.categoria}${product.stock === null ? '' : (product.stock > 0 ? ' · Quedan ' + product.stock : ' · Agotado')}</small></span><b>${money(product.precio)}</b></button>`).join('')
            : '<div class="reservation-product-empty"><i class="bi bi-search"></i><span>No encontramos productos similares</span></div>';
        suggestions.hidden = false;
    };

    input.addEventListener('focus', render);
    input.addEventListener('input', () => { hidden.value = ''; clear.hidden = !input.value; render(); });
    suggestions.addEventListener('click', event => {
        const option = event.target.closest('[data-product-option]');
        if (!option) return;
        const product = products.find(item => String(item.id) === option.dataset.productOption);
        if (!product) return;
        input.value = `${product.nombre} — ${money(product.precio)}`;
        hidden.value = product.id;
        clear.hidden = false;
        suggestions.hidden = true;
    });
    clear.addEventListener('click', () => { input.value = ''; hidden.value = ''; clear.hidden = true; input.focus(); render(); });
    document.addEventListener('click', event => { if (!search.contains(event.target)) suggestions.hidden = true; });
    search.closest('form')?.addEventListener('submit', event => {
        if (!hidden.value) { event.preventDefault(); input.focus(); render(); }
    });
});
</script>
@endpush
