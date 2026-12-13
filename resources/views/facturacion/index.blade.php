@extends('layouts.app')
@section('title', 'Facturación')
@section('breadcrumb', 'Inicio / Facturación')

@php
    $money = fn ($value) => 'S/ '.number_format((float) $value, 2);
    $estadoActual = request('estado', '');
    $mesActual = request('mes', '');
    $statusMeta = [
        'pendiente' => ['Pendiente', 'hourglass-split', 'pending'],
        'pagada' => ['Pagada', 'check2-circle', 'paid'],
        'anulada' => ['Anulada', 'x-circle', 'void'],
    ];
    $methodMeta = [
        'efectivo' => ['Efectivo', 'cash-coin', 'cash'],
        'tarjeta' => ['Tarjeta', 'credit-card', 'card'],
        'yape' => ['Yape', 'phone', 'yape'],
        'transferencia' => ['Transferencia', 'bank', 'transfer'],
    ];
@endphp

@section('content')
<div class="billing-page">
    <div class="billing-header">
        <div>
            <span class="billing-eyebrow"><i class="bi bi-receipt"></i> Control de comprobantes</span>
            <h1 class="hp-pagetitle mb-1">Facturación</h1>
            <p>Revisa facturas, pagos pendientes, comprobantes anulados y el resumen diario de boletas.</p>
        </div>
        <a href="{{ route('facturacion.resumen') }}" class="btn btn-primary">
            <i class="bi bi-collection"></i> Resumen diario
        </a>
    </div>

    <section class="billing-hero-grid">
        <article class="billing-hero-card">
            <span><i class="bi bi-cash-stack"></i> Recaudación</span>
            <strong>{{ $money($resumen['total_pagado']) }}</strong>
            <small>Total cobrado en facturas pagadas.</small>
            <div>
                <em><i class="bi bi-calendar-check"></i> Hoy: {{ $money($resumen['cobrado_hoy'] ?? 0) }}</em>
                <em><i class="bi bi-check2-circle"></i> {{ $resumen['n_pagadas'] ?? 0 }} pagadas</em>
            </div>
        </article>
        <article class="billing-risk-card">
            <span><i class="bi bi-exclamation-triangle"></i></span>
            <div>
                <small>Por cobrar</small>
                <strong>{{ $money($resumen['total_pendiente']) }}</strong>
                <p>{{ $resumen['n_pendientes'] }} factura{{ $resumen['n_pendientes'] === 1 ? '' : 's' }} pendiente{{ $resumen['n_pendientes'] === 1 ? '' : 's' }} de pago.</p>
            </div>
        </article>
    </section>

    <section class="billing-summary-grid">
        <article class="billing-summary-card is-paid"><span><i class="bi bi-check2-circle"></i></span><div><small>Pagadas</small><strong>{{ $resumen['n_pagadas'] ?? 0 }}</strong><em>{{ $money($resumen['total_pagado']) }}</em></div></article>
        <article class="billing-summary-card is-pending"><span><i class="bi bi-hourglass-split"></i></span><div><small>Pendientes</small><strong>{{ $resumen['n_pendientes'] }}</strong><em>{{ $money($resumen['total_pendiente']) }}</em></div></article>
        <article class="billing-summary-card is-void"><span><i class="bi bi-x-circle"></i></span><div><small>Anuladas</small><strong>{{ $resumen['n_anuladas'] ?? 0 }}</strong><em>No generan cobro</em></div></article>
        <article class="billing-summary-card is-total"><span><i class="bi bi-files"></i></span><div><small>Total registros</small><strong>{{ $resumen['total_facturas'] ?? 0 }}</strong><em>Facturas creadas</em></div></article>
    </section>

    <section class="billing-toolbar">
        <form method="GET" class="billing-filter-form">
            <label class="billing-search">
                <i class="bi bi-search"></i>
                <input type="text" name="q" value="{{ request('q') }}" class="form-control" placeholder="Buscar por número, huésped o documento...">
            </label>
            <select name="estado" class="form-select">
                <option value="">Todos los estados</option>
                @foreach ($statusMeta as $key => [$label])
                    <option value="{{ $key }}" @selected($estadoActual===$key)>{{ $label }}</option>
                @endforeach
            </select>
            <select name="mes" class="form-select">
                <option value="">Todo el año</option>
                @for ($m = 1; $m <= 12; $m++)
                    <option value="{{ $m }}" @selected($mesActual==$m)>{{ ucfirst(\Illuminate\Support\Carbon::create()->month($m)->locale('es')->isoFormat('MMMM')) }}</option>
                @endfor
            </select>
            <button class="btn btn-outline-primary"><i class="bi bi-funnel"></i> Filtrar</button>
            @if(request()->hasAny(['q','estado','mes']))
                <a href="{{ route('facturacion') }}" class="btn btn-light"><i class="bi bi-x-circle"></i> Limpiar</a>
            @endif
        </form>
        <div class="billing-quick-filters">
            <a href="{{ route('facturacion') }}" class="{{ $estadoActual === '' ? 'is-active' : '' }}"><i class="bi bi-grid"></i> Todas</a>
            @foreach ($statusMeta as $key => [$label, $icon, $class])
                <a href="{{ route('facturacion', array_filter(['estado' => $key, 'mes' => $mesActual ?: null, 'q' => request('q')])) }}" class="{{ $estadoActual === $key ? 'is-active' : '' }}">
                    <i class="bi bi-{{ $icon }}"></i> {{ $label }}
                </a>
            @endforeach
        </div>
    </section>

    <section class="billing-table-card">
        <header>
            <div>
                <h2><i class="bi bi-list-check"></i> Comprobantes encontrados</h2>
                <p>{{ $facturas->total() }} resultado{{ $facturas->total() === 1 ? '' : 's' }} según los filtros actuales.</p>
            </div>
            <span>Página {{ $facturas->currentPage() }} de {{ $facturas->lastPage() }}</span>
        </header>

        @if($facturas->isNotEmpty())
            <div class="table-responsive billing-desktop-table">
                <table class="billing-table">
                    <thead>
                        <tr>
                            <th>Comprobante</th>
                            <th>Huésped</th>
                            <th>Fecha</th>
                            <th>Importes</th>
                            <th>Método</th>
                            <th>Estado</th>
                            <th class="text-end">Acciones</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($facturas as $f)
                            @php
                                $status = $statusMeta[$f->estado] ?? [ucfirst($f->estado), 'circle', 'pending'];
                                $method = $f->metodo_pago ? ($methodMeta[$f->metodo_pago] ?? [ucfirst($f->metodo_pago), 'credit-card', 'card']) : null;
                            @endphp
                            <tr>
                                <td>
                                    <div class="billing-doc">
                                        <span><i class="bi bi-receipt"></i></span>
                                        <div>
                                            <strong>{{ $f->numero }}</strong>
                                            <small>{{ $f->comprobanteNumero() ?? 'Comprobante interno' }}</small>
                                        </div>
                                    </div>
                                </td>
                                <td>
                                    <strong class="billing-guest">{{ $f->reserva->huesped->nombre_completo ?? '—' }}</strong>
                                    <small class="billing-muted">Reserva {{ $f->reserva->codigo ?? '—' }}</small>
                                </td>
                                <td>
                                    <strong>{{ $f->fecha->format('d/m/Y') }}</strong>
                                    <small class="billing-muted">{{ ucfirst($f->fecha->locale('es')->isoFormat('dddd')) }}</small>
                                </td>
                                <td>
                                    <div class="billing-amounts">
                                        <span>Subtotal <b>{{ $money($f->subtotal) }}</b></span>
                                        <span>IGV <b>{{ $money($f->igv) }}</b></span>
                                        <strong>{{ $money($f->total) }}</strong>
                                    </div>
                                </td>
                                <td>
                                    @if($method)
                                        <span class="billing-method is-{{ $method[2] }}"><i class="bi bi-{{ $method[1] }}"></i> {{ $method[0] }}</span>
                                    @else
                                        <span class="billing-method is-empty"><i class="bi bi-dash-circle"></i> Sin pago</span>
                                    @endif
                                </td>
                                <td>
                                    <span class="billing-status is-{{ $status[2] }}"><i class="bi bi-{{ $status[1] }}"></i> {{ $status[0] }}</span>
                                    @if($f->sunat_estado)
                                        <small class="billing-sunat">{{ $f->sunatEstadoLabel() }}</small>
                                    @endif
                                </td>
                                <td class="text-end text-nowrap">
                                    <a href="{{ route('facturacion.show', $f) }}" class="btn btn-sm btn-outline-primary"><i class="bi bi-eye"></i> Ver</a>
                                    <a href="{{ route('facturacion.imprimir', $f) }}" target="_blank" class="btn btn-sm btn-light"><i class="bi bi-printer"></i></a>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>

            <div class="billing-mobile-list">
                @foreach ($facturas as $f)
                    @php
                        $status = $statusMeta[$f->estado] ?? [ucfirst($f->estado), 'circle', 'pending'];
                        $method = $f->metodo_pago ? ($methodMeta[$f->metodo_pago] ?? [ucfirst($f->metodo_pago), 'credit-card', 'card']) : null;
                    @endphp
                    <article class="billing-mobile-card">
                        <header>
                            <div class="billing-doc">
                                <span><i class="bi bi-receipt"></i></span>
                                <div><strong>{{ $f->numero }}</strong><small>{{ $f->fecha->format('d/m/Y') }}</small></div>
                            </div>
                            <span class="billing-status is-{{ $status[2] }}"><i class="bi bi-{{ $status[1] }}"></i> {{ $status[0] }}</span>
                        </header>
                        <p>{{ $f->reserva->huesped->nombre_completo ?? '—' }}</p>
                        <div class="billing-mobile-meta">
                            <span><i class="bi bi-cash-stack"></i><strong>{{ $money($f->total) }}</strong><small>Total</small></span>
                            <span><i class="bi bi-credit-card"></i><strong>{{ $method[0] ?? 'Sin pago' }}</strong><small>Método</small></span>
                        </div>
                        <footer>
                            <a href="{{ route('facturacion.show', $f) }}" class="btn btn-sm btn-outline-primary"><i class="bi bi-eye"></i> Ver detalle</a>
                            <a href="{{ route('facturacion.imprimir', $f) }}" target="_blank" class="btn btn-sm btn-light"><i class="bi bi-printer"></i> Imprimir</a>
                        </footer>
                    </article>
                @endforeach
            </div>
        @else
            <div class="billing-empty-state">
                <i class="bi bi-receipt-cutoff"></i>
                <strong>No hay facturas con esos filtros</strong>
                <small>Prueba limpiando la búsqueda o cambiando el estado/mes seleccionado.</small>
                <a href="{{ route('facturacion') }}" class="btn btn-outline-primary btn-sm"><i class="bi bi-arrow-counterclockwise"></i> Ver todo</a>
            </div>
        @endif
    </section>

    <div class="billing-pagination">{{ $facturas->links() }}</div>
</div>
@endsection
