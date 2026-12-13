@extends('layouts.app')
@section('title', 'Factura ' . $factura->numero)
@section('breadcrumb', 'Inicio / Facturación / ' . $factura->numero)

@php
    $money = fn ($value) => 'S/ '.number_format((float) $value, 2);
    $saldo = $factura->saldo();
    $pagado = $factura->montoPagado();
    $pct = $factura->total > 0 ? min(100, round($pagado / (float) $factura->total * 100)) : 100;
    $estadoMeta = [
        'pendiente' => ['Pendiente', 'hourglass-split', 'pending'],
        'pagada' => ['Pagada', 'check2-circle', 'paid'],
        'anulada' => ['Anulada', 'x-circle', 'void'],
    ][$factura->estado] ?? [ucfirst($factura->estado), 'circle', 'pending'];
    $metodos = [
        'efectivo' => ['Efectivo', 'cash-coin', 'cash'],
        'tarjeta' => ['Tarjeta', 'credit-card', 'card'],
        'yape' => ['Yape', 'phone', 'yape'],
        'transferencia' => ['Transferencia', 'bank', 'transfer'],
    ];
    $sc = $factura->sunat_estado ?? 'no_emitido';
    $sunatClass = match ($sc) {
        'aceptado' => 'accepted',
        'observado' => 'observed',
        'enviado' => 'sent',
        'pendiente' => 'pending',
        'rechazado' => 'rejected',
        'anulado' => 'void',
        default => 'idle',
    };
    $puedeEmitir = $feConfig->habilitado && $feConfig->driver !== 'ninguno'
        && ! $factura->aceptadaPorSunat() && $factura->estado !== 'anulada';
    $huesped = $factura->reserva->huesped ?? null;
    $reserva = $factura->reserva ?? null;
@endphp

@section('content')
<div class="invoice-page">
    <div class="invoice-header">
        <div>
            <span class="invoice-eyebrow"><i class="bi bi-receipt"></i> Detalle de comprobante</span>
            <h1 class="hp-pagetitle mb-1">Factura {{ $factura->numero }}</h1>
            <p>{{ $huesped->nombre_completo ?? 'Sin huésped' }} · {{ $factura->fecha->format('d/m/Y') }}</p>
        </div>
        <div class="invoice-header-actions">
            <a href="{{ route('facturacion.imprimir', $factura) }}" target="_blank" class="btn btn-outline-primary"><i class="bi bi-printer"></i> Imprimir</a>
            <a href="{{ route('facturacion') }}" class="btn btn-light"><i class="bi bi-arrow-left"></i> Volver</a>
        </div>
    </div>

    <section class="invoice-hero">
        <article class="invoice-hero-card">
            <span class="invoice-status is-{{ $estadoMeta[2] }}"><i class="bi bi-{{ $estadoMeta[1] }}"></i> {{ $estadoMeta[0] }}</span>
            <h2>{{ $money($factura->total) }}</h2>
            <p>Total del comprobante generado para la reserva {{ $reserva->codigo ?? '—' }}.</p>
            <div class="invoice-hero-meta">
                <span><i class="bi bi-door-open"></i><strong>Hab. {{ $reserva->habitacion->numero ?? '—' }}</strong><small>Habitación</small></span>
                <span><i class="bi bi-calendar2-check"></i><strong>{{ $factura->fecha->format('d/m/Y') }}</strong><small>Fecha emisión</small></span>
                <span><i class="bi bi-cloud-check"></i><strong>{{ $factura->sunatEstadoLabel() }}</strong><small>SUNAT</small></span>
            </div>
        </article>

        <article class="invoice-account-card">
            <header>
                <span><i class="bi bi-wallet2"></i></span>
                <div>
                    <h2>Estado de cuenta</h2>
                    <p>Avance de pago de esta factura.</p>
                </div>
            </header>
            <div class="invoice-account-body">
                <div><span>Total factura</span><strong>{{ $money($factura->total) }}</strong></div>
                <div><span>Pagado</span><strong class="is-paid">{{ $money($pagado) }}</strong></div>
                <div class="is-balance"><span>Saldo</span><strong class="{{ $saldo > 0 ? 'is-pending' : 'is-paid' }}">{{ $money($saldo) }}</strong></div>
                <div class="progress"><div class="progress-bar" style="width: {{ $pct }}%"></div></div>
                <small>{{ $pct }}% cancelado</small>
            </div>
            @if ($factura->estado !== 'anulada' && $saldo > 0)
                <button type="button" class="btn btn-success w-100" data-bs-toggle="modal" data-bs-target="#invoicePaymentModal">
                    <i class="bi bi-cash-coin"></i> Registrar pago
                </button>
            @elseif ($factura->estado === 'pagada')
                <div class="invoice-safe-note is-success"><i class="bi bi-check-circle"></i> Factura cancelada en su totalidad.</div>
            @else
                <div class="invoice-safe-note"><i class="bi bi-slash-circle"></i> Factura anulada sin cobro disponible.</div>
            @endif
        </article>
    </section>

    <section class="invoice-layout">
        <main class="invoice-main">
            <article class="invoice-detail-card">
                <header>
                    <div>
                        <h2><i class="bi bi-file-earmark-text"></i> Información del comprobante</h2>
                        <p>Datos de huésped, reserva e importes.</p>
                    </div>
                    <span>{{ $factura->comprobanteNumero() ?? 'Interno' }}</span>
                </header>
                <div class="invoice-info-grid">
                    <span><i class="bi bi-person"></i><small>Huésped</small><strong>{{ $huesped->nombre_completo ?? '—' }}</strong></span>
                    <span><i class="bi bi-person-vcard"></i><small>Documento</small><strong>{{ trim(($huesped->documento_tipo ?? '').' '.($huesped->documento_numero ?? '')) ?: '—' }}</strong></span>
                    <span><i class="bi bi-bookmark-check"></i><small>Reserva</small><strong>{{ $reserva->codigo ?? '—' }}</strong></span>
                    <span><i class="bi bi-door-open"></i><small>Habitación</small><strong>{{ $reserva->habitacion->numero ?? '—' }} · {{ $reserva->habitacion->tipo->nombre ?? '—' }}</strong></span>
                </div>
                <div class="invoice-totals">
                    <div><span>Subtotal</span><strong>{{ $money($factura->subtotal) }}</strong></div>
                    <div><span>IGV 18%</span><strong>{{ $money($factura->igv) }}</strong></div>
                    <div class="is-total"><span>Total</span><strong>{{ $money($factura->total) }}</strong></div>
                </div>
            </article>

            <article class="invoice-payments-card">
                <header>
                    <div>
                        <h2><i class="bi bi-cash-coin"></i> Pagos registrados</h2>
                        <p>Abonos aplicados a esta factura.</p>
                    </div>
                    <span>{{ $factura->pagos->count() }} pago{{ $factura->pagos->count() === 1 ? '' : 's' }}</span>
                </header>

                @if($factura->pagos->isNotEmpty())
                    <div class="invoice-payment-list">
                        @foreach ($factura->pagos as $p)
                            @php $method = $metodos[$p->metodo_pago] ?? [ucfirst($p->metodo_pago), 'credit-card', 'card']; @endphp
                            <div class="invoice-payment-item">
                                <span class="is-{{ $method[2] }}"><i class="bi bi-{{ $method[1] }}"></i></span>
                                <div>
                                    <strong>{{ $method[0] }}</strong>
                                    <small>{{ $p->fecha->format('d/m/Y') }} · {{ $p->usuario->name ?? '—' }}{{ $p->nota ? ' · '.$p->nota : '' }}</small>
                                </div>
                                <b>{{ $money($p->monto) }}</b>
                                @if (auth()->user()->esAdmin() && $factura->estado !== 'anulada')
                                    <button type="button" class="btn btn-sm btn-light invoice-delete-payment"
                                        data-bs-toggle="modal"
                                        data-bs-target="#invoiceDeletePaymentModal"
                                        data-action="{{ route('facturacion.pago.destroy', [$factura, $p]) }}"
                                        data-method="{{ $method[0] }}"
                                        data-amount="{{ $money($p->monto) }}">
                                        <i class="bi bi-trash"></i>
                                    </button>
                                @endif
                            </div>
                        @endforeach
                    </div>
                @else
                    <div class="invoice-empty-state">
                        <i class="bi bi-receipt-cutoff"></i>
                        <strong>Aún no hay pagos</strong>
                        <small>Registra un pago para reducir el saldo pendiente.</small>
                    </div>
                @endif
            </article>
        </main>

        <aside class="invoice-side">
            <article class="invoice-sunat-card">
                <header>
                    <span><i class="bi bi-cloud-check"></i></span>
                    <div>
                        <h2>Comprobante SUNAT</h2>
                        <p>Estado electrónico del documento.</p>
                    </div>
                </header>
                <div class="invoice-sunat-body">
                    <span class="invoice-sunat-status is-{{ $sunatClass }}">{{ $factura->sunatEstadoLabel() }}</span>

                    @if ($factura->comprobanteNumero())
                        <div><small>Comprobante</small><strong>{{ ucfirst($factura->tipo_comprobante ?? '') }} {{ $factura->comprobanteNumero() }}</strong></div>
                    @endif
                    @if ($factura->sunat_hash)
                        <div><small>Hash</small><code>{{ \Illuminate\Support\Str::limit($factura->sunat_hash, 32) }}</code></div>
                    @endif
                    @if ($factura->sunat_mensaje)
                        <div class="invoice-sunat-message is-{{ $sc === 'rechazado' ? 'rejected' : 'info' }}">{{ $factura->sunat_mensaje }}</div>
                    @endif

                    @if (! $feConfig->habilitado)
                        <div class="invoice-safe-note">
                            <i class="bi bi-info-circle"></i>
                            <span>Facturación electrónica desactivada.
                                @if (auth()->user()->esAdmin()) <a href="{{ route('facturacion.config') }}">Configurar</a> @endif
                            </span>
                        </div>
                    @endif

                    @if ($puedeEmitir)
                        <button type="button" class="btn btn-primary w-100" data-bs-toggle="modal" data-bs-target="#invoiceSunatModal">
                            <i class="bi bi-cloud-arrow-up"></i> {{ $sc === 'rechazado' ? 'Reintentar envío' : 'Emitir a SUNAT' }}
                        </button>
                    @endif

                    @if ($factura->esBoleta() && $sc === 'pendiente')
                        <a href="{{ route('facturacion.resumen', ['fecha' => $factura->fecha->toDateString()]) }}" class="btn btn-outline-primary w-100">
                            <i class="bi bi-collection"></i> Declarar en resumen diario
                        </a>
                    @endif

                    @if ($factura->sunat_xml_path || $factura->sunat_cdr_path)
                        <div class="invoice-sunat-files">
                            @if ($factura->sunat_xml_path)
                                <a href="{{ route('facturacion.xml', $factura) }}" class="btn btn-sm btn-light"><i class="bi bi-filetype-xml"></i> XML</a>
                            @endif
                            @if ($factura->sunat_cdr_path)
                                <a href="{{ route('facturacion.cdr', $factura) }}" class="btn btn-sm btn-light"><i class="bi bi-file-earmark-zip"></i> CDR</a>
                            @endif
                        </div>
                    @endif
                </div>
            </article>

            @if ($factura->aceptadaPorSunat() && auth()->user()->puede('facturacion.anular'))
                <article class="invoice-danger-card">
                    <h2><i class="bi bi-file-earmark-minus"></i> Nota de crédito</h2>
                    <p>Para anular un comprobante aceptado se emite nota de crédito.</p>
                    <button type="button" class="btn btn-outline-danger w-100" data-bs-toggle="modal" data-bs-target="#invoiceCreditNoteModal">
                        Emitir nota de crédito
                    </button>
                </article>
            @endif

            @if ($factura->estado === 'pendiente' && auth()->user()->puede('facturacion.anular'))
                <article class="invoice-danger-card">
                    <h2><i class="bi bi-x-circle"></i> Anular factura</h2>
                    <p>Usa esta acción solo si el comprobante fue generado por error.</p>
                    <button type="button" class="btn btn-outline-danger w-100" data-bs-toggle="modal" data-bs-target="#invoiceVoidModal">
                        Anular factura
                    </button>
                </article>
            @endif
        </aside>
    </section>
</div>

@if ($factura->estado !== 'anulada' && $saldo > 0)
<div class="modal fade" id="invoicePaymentModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <form method="POST" action="{{ route('facturacion.pago', $factura) }}" class="modal-content invoice-modal">
            @csrf
            <div class="modal-header">
                <div class="invoice-modal-title"><span><i class="bi bi-cash-coin"></i></span><div><h5 class="modal-title">Registrar pago</h5><small>Saldo pendiente: {{ $money($saldo) }}</small></div></div>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Cerrar"></button>
            </div>
            <div class="modal-body">
                <label class="form-label">Monto a pagar</label>
                <div class="input-group invoice-money-input mb-3">
                    <span class="input-group-text">S/</span>
                    <input type="number" step="0.01" min="0.01" max="{{ $saldo }}" name="monto" value="{{ number_format($saldo, 2, '.', '') }}" class="form-control" required>
                </div>
                <label class="form-label">Método de pago</label>
                <div class="invoice-method-grid">
                    @foreach($metodos as $key => [$label, $icon, $class])
                        <label>
                            <input type="radio" name="metodo_pago" value="{{ $key }}" @checked($loop->first) required>
                            <span><i class="bi bi-{{ $icon }}"></i><strong>{{ $label }}</strong></span>
                        </label>
                    @endforeach
                </div>
                <label class="form-label mt-3">Nota</label>
                <input name="nota" class="form-control" placeholder="Nota opcional del pago">
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-light" data-bs-dismiss="modal">Cancelar</button>
                <button class="btn btn-success"><i class="bi bi-check2-circle"></i> Registrar pago</button>
            </div>
        </form>
    </div>
</div>
@endif

@if($puedeEmitir)
<div class="modal fade" id="invoiceSunatModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <form method="POST" action="{{ route('facturacion.emitir', $factura) }}" class="modal-content invoice-modal">
            @csrf
            <div class="modal-header">
                <div class="invoice-modal-title"><span><i class="bi bi-cloud-arrow-up"></i></span><div><h5 class="modal-title">Emitir a SUNAT</h5><small>Se enviará el comprobante electrónico.</small></div></div>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Cerrar"></button>
            </div>
            <div class="modal-body">
                <div class="invoice-confirm-box"><i class="bi bi-info-circle"></i><span>Verifica que el huésped, documento e importes estén correctos antes de emitir.</span></div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-light" data-bs-dismiss="modal">Cancelar</button>
                <button class="btn btn-primary"><i class="bi bi-cloud-check"></i> Confirmar emisión</button>
            </div>
        </form>
    </div>
</div>
@endif

@if ($factura->estado === 'pendiente' && auth()->user()->puede('facturacion.anular'))
<div class="modal fade" id="invoiceVoidModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <form method="POST" action="{{ route('facturacion.anular', $factura) }}" class="modal-content invoice-modal">
            @csrf @method('PATCH')
            <div class="modal-header">
                <div class="invoice-modal-title is-danger"><span><i class="bi bi-x-circle"></i></span><div><h5 class="modal-title">Anular factura</h5><small>Esta factura dejará de estar disponible para cobro.</small></div></div>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Cerrar"></button>
            </div>
            <div class="modal-body">
                <div class="invoice-confirm-box is-danger"><i class="bi bi-exclamation-triangle"></i><span>¿Seguro que deseas anular la factura {{ $factura->numero }}?</span></div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-light" data-bs-dismiss="modal">Cancelar</button>
                <button class="btn btn-danger"><i class="bi bi-x-circle"></i> Sí, anular</button>
            </div>
        </form>
    </div>
</div>
@endif

@if ($factura->aceptadaPorSunat() && auth()->user()->puede('facturacion.anular'))
<div class="modal fade" id="invoiceCreditNoteModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <form method="POST" action="{{ route('facturacion.nota-credito', $factura) }}" class="modal-content invoice-modal">
            @csrf
            <div class="modal-header">
                <div class="invoice-modal-title is-danger"><span><i class="bi bi-file-earmark-minus"></i></span><div><h5 class="modal-title">Emitir nota de crédito</h5><small>Anula un comprobante aceptado por SUNAT.</small></div></div>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Cerrar"></button>
            </div>
            <div class="modal-body">
                <label class="form-label">Motivo de anulación</label>
                <input name="motivo" class="form-control" placeholder="Ejemplo: error en datos del cliente" required>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-light" data-bs-dismiss="modal">Cancelar</button>
                <button class="btn btn-danger"><i class="bi bi-file-earmark-minus"></i> Emitir nota</button>
            </div>
        </form>
    </div>
</div>
@endif

@if (auth()->user()->esAdmin() && $factura->estado !== 'anulada')
<div class="modal fade" id="invoiceDeletePaymentModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <form method="POST" class="modal-content invoice-modal" data-delete-payment-form>
            @csrf @method('DELETE')
            <div class="modal-header">
                <div class="invoice-modal-title is-danger"><span><i class="bi bi-trash"></i></span><div><h5 class="modal-title">Eliminar pago</h5><small data-delete-payment-summary>Confirma la eliminación del pago.</small></div></div>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Cerrar"></button>
            </div>
            <div class="modal-body">
                <div class="invoice-confirm-box is-danger"><i class="bi bi-exclamation-triangle"></i><span>Esta acción recalculará el saldo de la factura.</span></div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-light" data-bs-dismiss="modal">Cancelar</button>
                <button class="btn btn-danger"><i class="bi bi-trash"></i> Eliminar pago</button>
            </div>
        </form>
    </div>
</div>
@endif
@endsection

@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', () => {
    const deleteModal = document.getElementById('invoiceDeletePaymentModal');
    if (!deleteModal) return;

    deleteModal.addEventListener('show.bs.modal', event => {
        const button = event.relatedTarget;
        const form = deleteModal.querySelector('[data-delete-payment-form]');
        const summary = deleteModal.querySelector('[data-delete-payment-summary]');
        if (!button || !form) return;
        form.action = button.dataset.action || '';
        if (summary) summary.textContent = `${button.dataset.method || 'Pago'} · ${button.dataset.amount || ''}`;
    });
});
</script>
@endpush
