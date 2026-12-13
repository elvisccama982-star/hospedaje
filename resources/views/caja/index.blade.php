@extends('layouts.app')
@section('title', 'Caja')
@section('breadcrumb', 'Inicio / Caja')

@php
    $money = fn ($value) => 'S/ '.number_format((float) $value, 2);
    $digitalTotal = ($resumen['tarjeta'] ?? 0) + ($resumen['yape'] ?? 0) + ($resumen['transferencia'] ?? 0);
    $esperado = $sesion ? $sesion->efectivoEsperado() : 0;
    $metodos = [
        'efectivo' => ['Efectivo', 'cash-coin', 'cash'],
        'tarjeta' => ['Tarjeta', 'credit-card', 'card'],
        'yape' => ['Yape', 'phone', 'yape'],
        'transferencia' => ['Transferencia', 'bank', 'transfer'],
    ];
@endphp

@section('content')
<div class="cash-page">
    <div class="cash-header">
        <div>
            <span class="cash-eyebrow"><i class="bi bi-cash-stack"></i> Control financiero</span>
            <h1 class="hp-pagetitle mb-1">Caja</h1>
            <p>Controla ingresos del turno, métodos de pago, arqueo y cierres anteriores.</p>
        </div>
        <span class="cash-status {{ $sesion ? 'is-open' : 'is-closed' }}">
            <i class="bi {{ $sesion ? 'bi-unlock' : 'bi-lock' }}"></i>
            {{ $sesion ? 'Caja abierta' : 'Caja cerrada' }}
        </span>
    </div>

    @if (! $sesion)
        <section class="cash-open-layout">
            <article class="cash-closed-hero">
                <span><i class="bi bi-shield-lock"></i></span>
                <h2>Inicia un nuevo turno de caja</h2>
                <p>Antes de cobrar facturas, registra el efectivo inicial. Así el cierre calcula automáticamente el efectivo esperado y la diferencia.</p>
                <div>
                    <small><i class="bi bi-check2-circle"></i> Un solo turno abierto a la vez</small>
                    <small><i class="bi bi-check2-circle"></i> Arqueo con historial</small>
                    <small><i class="bi bi-check2-circle"></i> Pagos conectados a facturación</small>
                </div>
            </article>

            <article class="cash-open-card">
                <header>
                    <span><i class="bi bi-unlock"></i></span>
                    <div>
                        <h2>Aperturar caja</h2>
                        <p>Monto inicial en efectivo para empezar el turno.</p>
                    </div>
                </header>
                <form method="POST" action="{{ route('caja.abrir') }}">
                    @csrf
                    <label class="form-label">Monto inicial</label>
                    <div class="input-group cash-money-input">
                        <span class="input-group-text">S/</span>
                        <input type="number" step="0.01" name="monto_inicial" value="0.00" class="form-control" required>
                    </div>
                    <button class="btn btn-primary w-100"><i class="bi bi-unlock"></i> Abrir caja</button>
                </form>
            </article>
        </section>
    @else
        <section class="cash-hero-grid">
            <article class="cash-turn-card">
                <span class="cash-status is-open"><i class="bi bi-unlock"></i> Turno activo</span>
                <h2>{{ $money($resumen['total']) }}</h2>
                <p>Total cobrado durante el turno actual.</p>
                <div class="cash-turn-meta">
                    <span><i class="bi bi-person"></i><strong>{{ $sesion->usuario->name ?? '—' }}</strong><small>Responsable</small></span>
                    <span><i class="bi bi-clock"></i><strong>{{ $sesion->abierta_at?->format('H:i') }}</strong><small>Apertura</small></span>
                    <span><i class="bi bi-calendar2"></i><strong>{{ $sesion->abierta_at?->format('d/m/Y') }}</strong><small>Fecha</small></span>
                </div>
            </article>

            <article class="cash-close-preview">
                <header>
                    <span><i class="bi bi-wallet2"></i></span>
                    <div>
                        <h2>Arqueo rápido</h2>
                        <p>Efectivo físico que debería existir en caja.</p>
                    </div>
                </header>
                <div class="cash-preview-total">
                    <span>Efectivo esperado</span>
                    <strong>{{ $money($esperado) }}</strong>
                </div>
                <button type="button" class="btn btn-danger w-100" data-bs-toggle="modal" data-bs-target="#cashCloseModal">
                    <i class="bi bi-lock"></i> Cerrar caja
                </button>
            </article>
        </section>

        <section class="cash-summary-grid">
            <article class="cash-summary-card is-cash"><span><i class="bi bi-cash-coin"></i></span><div><small>Efectivo</small><strong>{{ $money($resumen['efectivo']) }}</strong><em>Cuenta para arqueo</em></div></article>
            <article class="cash-summary-card is-digital"><span><i class="bi bi-credit-card"></i></span><div><small>Pagos digitales</small><strong>{{ $money($digitalTotal) }}</strong><em>Tarjeta, Yape y transferencia</em></div></article>
            <article class="cash-summary-card is-total"><span><i class="bi bi-collection"></i></span><div><small>Total turno</small><strong>{{ $money($resumen['total']) }}</strong><em>{{ $movimientos->count() }} movimiento{{ $movimientos->count() === 1 ? '' : 's' }}</em></div></article>
            <article class="cash-summary-card is-expected"><span><i class="bi bi-wallet2"></i></span><div><small>Efectivo esperado</small><strong>{{ $money($esperado) }}</strong><em>Inicial + efectivo cobrado</em></div></article>
        </section>

        <section class="cash-method-grid">
            @foreach($metodos as $key => [$label, $icon, $variant])
                <article class="cash-method-card is-{{ $variant }}">
                    <i class="bi bi-{{ $icon }}"></i>
                    <span>{{ $label }}</span>
                    <strong>{{ $money($resumen[$key] ?? 0) }}</strong>
                </article>
            @endforeach
        </section>

        <section class="cash-workspace">
            <article class="cash-table-card">
                <header>
                    <div>
                        <h2><i class="bi bi-list-ul"></i> Movimientos del turno</h2>
                        <p>Pagos registrados desde la apertura de caja.</p>
                    </div>
                    <div class="cash-search">
                        <i class="bi bi-search"></i>
                        <input type="search" class="form-control" placeholder="Buscar factura, método o usuario..." data-cash-search>
                    </div>
                </header>

                @if($movimientos->isNotEmpty())
                    <div class="table-responsive">
                        <table class="cash-table" data-cash-table>
                            <thead>
                                <tr>
                                    <th>Hora</th>
                                    <th>Factura</th>
                                    <th>Método</th>
                                    <th>Usuario</th>
                                    <th class="text-end">Monto</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach ($movimientos as $p)
                                    @php
                                        $method = strtolower($p->metodo_pago ?? 'efectivo');
                                        $methodMeta = $metodos[$method] ?? [ucfirst($method), 'credit-card', 'digital'];
                                    @endphp
                                    <tr>
                                        <td><strong>{{ $p->created_at->format('H:i') }}</strong><small>{{ $p->created_at->format('d/m') }}</small></td>
                                        <td><a href="{{ route('facturacion.show', $p->factura_id) }}">{{ $p->factura->numero ?? '—' }}</a></td>
                                        <td><span class="cash-method-pill is-{{ $methodMeta[2] }}"><i class="bi bi-{{ $methodMeta[1] }}"></i> {{ $methodMeta[0] }}</span></td>
                                        <td>{{ $p->usuario->name ?? '—' }}</td>
                                        <td class="text-end is-money">{{ $money($p->monto) }}</td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                    <div class="cash-empty-search" data-cash-empty hidden>
                        <i class="bi bi-search"></i>
                        <strong>Sin resultados</strong>
                        <small>No hay movimientos que coincidan con tu búsqueda.</small>
                    </div>
                @else
                    <div class="cash-empty-state">
                        <i class="bi bi-receipt"></i>
                        <strong>Sin movimientos en este turno</strong>
                        <small>Cuando registres pagos desde facturación, aparecerán aquí automáticamente.</small>
                    </div>
                @endif
            </article>
        </section>
    @endif

    <article class="cash-history-card">
        <header>
            <div>
                <h2><i class="bi bi-clock-history"></i> Últimos cierres</h2>
                <p>Historial de arqueos y diferencias registradas.</p>
            </div>
            <span>{{ $historial->count() }} cierre{{ $historial->count() === 1 ? '' : 's' }}</span>
        </header>

        @if($historial->isNotEmpty())
            <div class="cash-history-list">
                @foreach ($historial as $h)
                    @php
                        $diff = (float) $h->diferencia;
                        $diffClass = $diff < 0 ? 'is-negative' : ($diff > 0 ? 'is-positive' : 'is-ok');
                    @endphp
                    <div class="cash-history-item {{ $diffClass }}">
                        <span><i class="bi bi-safe"></i></span>
                        <div>
                            <strong>{{ $h->usuario->name ?? '—' }}</strong>
                            <small>{{ $h->abierta_at?->format('d/m/Y H:i') }} → {{ $h->cerrada_at?->format('d/m/Y H:i') }}</small>
                        </div>
                        <div><small>Inicial</small><b>{{ $money($h->monto_inicial) }}</b></div>
                        <div><small>Esperado</small><b>{{ $money($h->monto_esperado) }}</b></div>
                        <div><small>Contado</small><b>{{ $money($h->monto_final) }}</b></div>
                        <div class="cash-difference"><small>Diferencia</small><b>{{ $money($h->diferencia) }}</b></div>
                    </div>
                @endforeach
            </div>
        @else
            <div class="cash-empty-state">
                <i class="bi bi-safe2"></i>
                <strong>Aún no hay cierres registrados</strong>
                <small>Cuando cierres una caja, el arqueo se guardará aquí.</small>
            </div>
        @endif
    </article>
</div>

@if($sesion)
<div class="modal fade" id="cashCloseModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <form method="POST" action="{{ route('caja.cerrar', $sesion) }}" class="modal-content cash-close-modal">
            @csrf
            <div class="modal-header">
                <div class="cash-modal-title">
                    <span><i class="bi bi-lock"></i></span>
                    <div>
                        <h5 class="modal-title">Cerrar caja</h5>
                        <small>Confirma el efectivo contado para finalizar el turno.</small>
                    </div>
                </div>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Cerrar"></button>
            </div>
            <div class="modal-body">
                <div class="cash-closure-summary">
                    <span><small>Monto inicial</small><strong>{{ $money($sesion->monto_inicial) }}</strong></span>
                    <span><small>Efectivo cobrado</small><strong>{{ $money($resumen['efectivo']) }}</strong></span>
                    <span class="is-total"><small>Esperado</small><strong data-cash-expected="{{ number_format($esperado, 2, '.', '') }}">{{ $money($esperado) }}</strong></span>
                </div>

                <label class="form-label">Efectivo contado</label>
                <div class="input-group cash-money-input mb-2">
                    <span class="input-group-text">S/</span>
                    <input type="number" step="0.01" name="monto_final" class="form-control" required data-cash-counted>
                </div>

                <div class="cash-live-difference" data-cash-difference>
                    <i class="bi bi-calculator"></i>
                    <span>Ingresa el efectivo contado para calcular la diferencia.</span>
                </div>

                <label class="form-label mt-3">Observaciones</label>
                <textarea name="notas" rows="3" class="form-control" placeholder="Ejemplo: faltante por vuelto, sobrante, billete pendiente, etc."></textarea>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-light" data-bs-dismiss="modal">Cancelar</button>
                <button class="btn btn-danger"><i class="bi bi-lock"></i> Confirmar cierre</button>
            </div>
        </form>
    </div>
</div>
@endif
@endsection

@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', () => {
    const search = document.querySelector('[data-cash-search]');
    const table = document.querySelector('[data-cash-table]');
    const empty = document.querySelector('[data-cash-empty]');
    if (search && table) {
        search.addEventListener('input', () => {
            const term = search.value.trim().toLowerCase();
            let visible = 0;
            table.querySelectorAll('tbody tr').forEach(row => {
                const match = row.textContent.toLowerCase().includes(term);
                row.hidden = !match;
                if (match) visible++;
            });
            if (empty) empty.hidden = visible !== 0;
        });
    }

    const counted = document.querySelector('[data-cash-counted]');
    const expectedNode = document.querySelector('[data-cash-expected]');
    const differenceNode = document.querySelector('[data-cash-difference]');
    if (counted && expectedNode && differenceNode) {
        const expected = Number(expectedNode.dataset.cashExpected || 0);
        counted.addEventListener('input', () => {
            const value = Number(counted.value || 0);
            const diff = value - expected;
            const label = diff === 0 ? 'Cuadra exacto' : (diff > 0 ? 'Sobrante' : 'Faltante');
            differenceNode.classList.toggle('is-ok', diff === 0);
            differenceNode.classList.toggle('is-positive', diff > 0);
            differenceNode.classList.toggle('is-negative', diff < 0);
            differenceNode.innerHTML = `<i class="bi bi-calculator"></i><span>${label}: S/ ${diff.toFixed(2)}</span>`;
        });
    }
});
</script>
@endpush
