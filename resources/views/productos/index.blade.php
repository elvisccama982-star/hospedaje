@extends('layouts.app')
@section('title', 'Productos')
@section('breadcrumb', 'Inicio / Productos')

@php
    $money = fn ($value) => 'S/ '.number_format((float) $value, 2);
    $categoriaActual = request('categoria', '');
    $categoryMeta = [
        'minibar' => ['Minibar', 'cup-straw', 'minibar'],
        'restaurante' => ['Restaurante', 'egg-fried', 'restaurant'],
        'lavanderia' => ['Lavandería', 'basket', 'laundry'],
        'servicios' => ['Servicios', 'stars', 'services'],
        'otros' => ['Otros', 'box-seam', 'other'],
    ];
@endphp

@section('content')
<div class="products-page">
    <div class="products-header">
        <div>
            <span class="products-eyebrow"><i class="bi bi-box-seam"></i> Catálogo hotelero</span>
            <h1 class="hp-pagetitle mb-1">Productos y servicios</h1>
            <p>Organiza minibar, restaurante, lavandería y servicios que luego se cargan a cada reserva.</p>
        </div>
        <a href="{{ route('productos.create') }}" class="btn btn-primary">
            <i class="bi bi-plus-circle"></i> Nuevo producto
        </a>
    </div>

    <section class="products-hero-grid">
        <article class="products-hero-card">
            <span><i class="bi bi-bag-check"></i> Catálogo activo</span>
            <strong>{{ $resumen['activos'] }}</strong>
            <small>Productos disponibles para agregar como consumos.</small>
            <div>
                <em><i class="bi bi-box-seam"></i> {{ $resumen['total'] }} productos</em>
                <em><i class="bi bi-receipt"></i> {{ $resumen['consumos'] }} consumos registrados</em>
            </div>
        </article>
        <article class="products-tip-card">
            <span><i class="bi bi-lightbulb"></i></span>
            <div>
                <small>Uso recomendado</small>
                <strong>Cobra extras sin perder control</strong>
                <p>Activa solo lo vendible y separa por categoría para que recepción encuentre rápido cada consumo.</p>
            </div>
        </article>
    </section>

    <section class="products-summary-grid">
        <article class="products-summary-card is-active"><span><i class="bi bi-check2-circle"></i></span><div><small>Activos</small><strong>{{ $resumen['activos'] }}</strong><em>Visibles en reservas</em></div></article>
        <article class="products-summary-card is-inactive"><span><i class="bi bi-pause-circle"></i></span><div><small>Inactivos</small><strong>{{ $resumen['inactivos'] }}</strong><em>Ocultos para venta</em></div></article>
        <article class="products-summary-card is-price"><span><i class="bi bi-tag"></i></span><div><small>Precio promedio</small><strong>{{ $money($resumen['precio_promedio']) }}</strong><em>Productos activos</em></div></article>
        <article class="products-summary-card is-usage"><span><i class="bi bi-receipt-cutoff"></i></span><div><small>Consumos</small><strong>{{ $resumen['consumos'] }}</strong><em>Histórico registrado</em></div></article>
    </section>

    @if(($resumen['stock_bajo'] ?? 0) > 0)
        <a href="{{ route('productos.index', ['stock' => 'bajo']) }}" class="products-stock-alert">
            <i class="bi bi-exclamation-triangle-fill"></i>
            <span><strong>{{ $resumen['stock_bajo'] }} producto{{ $resumen['stock_bajo'] === 1 ? '' : 's' }} con stock bajo o agotado</strong><small>Repón inventario para no perder ventas. Clic para verlos.</small></span>
            <i class="bi bi-arrow-right"></i>
        </a>
    @endif

    <section class="products-category-grid">
        @foreach($categorias as $categoria)
            @php $meta = $categoryMeta[$categoria] ?? [ucfirst($categoria), 'box', 'other']; @endphp
            <a href="{{ route('productos.index', array_filter(['categoria' => $categoria, 'q' => request('q')])) }}"
               class="products-category-card is-{{ $meta[2] }} {{ $categoriaActual === $categoria ? 'is-active' : '' }}">
                <i class="bi bi-{{ $meta[1] }}"></i>
                <span>{{ $meta[0] }}</span>
                <strong>{{ $porCategoria[$categoria] ?? 0 }}</strong>
            </a>
        @endforeach
    </section>

    <section class="products-toolbar">
        <form method="GET" class="products-filter-form">
            <label class="products-search">
                <i class="bi bi-search"></i>
                <input type="text" name="q" value="{{ request('q') }}" class="form-control" placeholder="Buscar producto o descripción...">
            </label>
            <select name="categoria" class="form-select">
                <option value="">Todas las categorías</option>
                @foreach ($categorias as $c)
                    <option value="{{ $c }}" @selected($categoriaActual===$c)>{{ $categoryMeta[$c][0] ?? ucfirst($c) }}</option>
                @endforeach
            </select>
            <button class="btn btn-outline-primary"><i class="bi bi-funnel"></i> Filtrar</button>
            @if(request('stock') === 'bajo')<input type="hidden" name="stock" value="bajo">@endif
            @if(request()->hasAny(['q','categoria','stock']))
                <a href="{{ route('productos.index') }}" class="btn btn-light"><i class="bi bi-x-circle"></i> Limpiar</a>
            @endif
        </form>
    </section>

    <section class="products-table-card">
        <header>
            <div>
                <h2><i class="bi bi-list-check"></i> Catálogo encontrado</h2>
                <p>{{ $productos->total() }} producto{{ $productos->total() === 1 ? '' : 's' }} según los filtros actuales.</p>
            </div>
            <span>Página {{ $productos->currentPage() }} de {{ $productos->lastPage() }}</span>
        </header>

        @if($productos->isNotEmpty())
            <div class="table-responsive products-desktop-table">
                <table class="products-table">
                    <thead>
                        <tr>
                            <th>Producto</th>
                            <th>Categoría</th>
                            <th>Uso</th>
                            <th>Stock</th>
                            <th class="text-end">Precio</th>
                            <th>Estado</th>
                            <th class="text-end">Acciones</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($productos as $p)
                            @php $meta = $categoryMeta[$p->categoria] ?? [ucfirst($p->categoria), 'box', 'other']; @endphp
                            <tr>
                                <td>
                                    <div class="product-identity">
                                        <span class="is-{{ $meta[2] }}"><i class="bi bi-{{ $meta[1] }}"></i></span>
                                        <div>
                                            <strong>{{ $p->nombre }}</strong>
                                            <small>{{ $p->descripcion ?: 'Sin descripción adicional' }}</small>
                                        </div>
                                    </div>
                                </td>
                                <td><span class="product-category-pill is-{{ $meta[2] }}"><i class="bi bi-{{ $meta[1] }}"></i> {{ $meta[0] }}</span></td>
                                <td><span class="product-usage-pill"><i class="bi bi-receipt"></i> {{ $p->consumos_count }} consumo{{ $p->consumos_count === 1 ? '' : 's' }}</span></td>
                                <td>
                                    @if(! $p->controla_stock)
                                        <span class="product-stock is-none">Sin control</span>
                                    @elseif($p->agotado())
                                        <span class="product-stock is-out"><i class="bi bi-x-circle"></i> Agotado</span>
                                    @elseif($p->stockBajo())
                                        <span class="product-stock is-low"><i class="bi bi-exclamation-triangle"></i> {{ $p->stock }} (mín. {{ $p->stock_minimo }})</span>
                                    @else
                                        <span class="product-stock is-ok"><i class="bi bi-box-seam"></i> {{ $p->stock }}</span>
                                    @endif
                                </td>
                                <td class="text-end product-price">{{ $money($p->precio) }}</td>
                                <td><span class="product-status {{ $p->activo ? 'is-active' : 'is-inactive' }}"><i class="bi {{ $p->activo ? 'bi-check2-circle' : 'bi-pause-circle' }}"></i> {{ $p->activo ? 'Activo' : 'Inactivo' }}</span></td>
                                <td class="text-end text-nowrap">
                                    <a href="{{ route('productos.edit', $p) }}" class="btn btn-sm btn-outline-primary"><i class="bi bi-pencil"></i> Editar</a>
                                    <button type="button" class="btn btn-sm btn-light product-delete-button"
                                        data-bs-toggle="modal"
                                        data-bs-target="#productDeleteModal"
                                        data-action="{{ route('productos.destroy', $p) }}"
                                        data-name="{{ $p->nombre }}"
                                        data-usage="{{ $p->consumos_count }}">
                                        <i class="bi bi-trash"></i>
                                    </button>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>

            <div class="products-mobile-list">
                @foreach ($productos as $p)
                    @php $meta = $categoryMeta[$p->categoria] ?? [ucfirst($p->categoria), 'box', 'other']; @endphp
                    <article class="product-mobile-card">
                        <header>
                            <div class="product-identity">
                                <span class="is-{{ $meta[2] }}"><i class="bi bi-{{ $meta[1] }}"></i></span>
                                <div><strong>{{ $p->nombre }}</strong><small>{{ $meta[0] }}</small></div>
                            </div>
                            <span class="product-status {{ $p->activo ? 'is-active' : 'is-inactive' }}">{{ $p->activo ? 'Activo' : 'Inactivo' }}</span>
                        </header>
                        <p>{{ $p->descripcion ?: 'Producto listo para cargarse como consumo adicional.' }}</p>
                        <div class="product-mobile-meta">
                            <span><i class="bi bi-tag"></i><strong>{{ $money($p->precio) }}</strong><small>Precio</small></span>
                            <span><i class="bi bi-receipt"></i><strong>{{ $p->consumos_count }}</strong><small>Consumos</small></span>
                            <span><i class="bi bi-box-seam"></i><strong>{{ $p->controla_stock ? ($p->agotado() ? 'Agotado' : $p->stock) : '—' }}</strong><small>Stock</small></span>
                        </div>
                        <footer>
                            <a href="{{ route('productos.edit', $p) }}" class="btn btn-sm btn-outline-primary"><i class="bi bi-pencil"></i> Editar</a>
                            <button type="button" class="btn btn-sm btn-light product-delete-button"
                                data-bs-toggle="modal"
                                data-bs-target="#productDeleteModal"
                                data-action="{{ route('productos.destroy', $p) }}"
                                data-name="{{ $p->nombre }}"
                                data-usage="{{ $p->consumos_count }}">
                                <i class="bi bi-trash"></i> Eliminar
                            </button>
                        </footer>
                    </article>
                @endforeach
            </div>
        @else
            <div class="products-empty-state">
                <i class="bi bi-box-seam"></i>
                <strong>No hay productos con esos filtros</strong>
                <small>Crea servicios de minibar, restaurante, lavandería u otros extras para cargarlos a las reservas.</small>
                <a href="{{ route('productos.create') }}" class="btn btn-primary btn-sm"><i class="bi bi-plus-circle"></i> Crear producto</a>
            </div>
        @endif
    </section>

    <div class="products-pagination">{{ $productos->links() }}</div>
</div>

<div class="modal fade" id="productDeleteModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <form method="POST" class="modal-content products-modal" data-product-delete-form>
            @csrf @method('DELETE')
            <div class="modal-header">
                <div class="products-modal-title is-danger">
                    <span><i class="bi bi-trash"></i></span>
                    <div>
                        <h5 class="modal-title">Eliminar producto</h5>
                        <small data-product-delete-summary>Confirma la eliminación.</small>
                    </div>
                </div>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Cerrar"></button>
            </div>
            <div class="modal-body">
                <div class="products-confirm-box is-danger">
                    <i class="bi bi-exclamation-triangle"></i>
                    <span>Si el producto tiene consumos registrados, el sistema no permitirá eliminarlo para proteger el historial.</span>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-light" data-bs-dismiss="modal">Cancelar</button>
                <button class="btn btn-danger"><i class="bi bi-trash"></i> Eliminar</button>
            </div>
        </form>
    </div>
</div>
@endsection

@push('styles')
<style>
    .products-stock-alert{display:flex;align-items:center;gap:.8rem;margin-bottom:1rem;padding:.8rem 1rem;border:1px solid #f3d9a4;border-radius:.9rem;background:#fff8e8;color:#8a5a00;text-decoration:none}
    .products-stock-alert:hover{border-color:#e0b24f;color:#8a5a00}
    .products-stock-alert>i:first-child{font-size:1.25rem;color:#d98a00}
    .products-stock-alert span{flex:1;min-width:0}
    .products-stock-alert strong,.products-stock-alert small{display:block}
    .products-stock-alert strong{font-size:.9rem}.products-stock-alert small{font-size:.76rem;opacity:.85}
    .product-stock{display:inline-flex;align-items:center;gap:.35rem;padding:.28rem .6rem;border-radius:999px;font-size:.74rem;font-weight:700;white-space:nowrap}
    .product-stock.is-ok{background:#e8f8ee;color:#12784a}
    .product-stock.is-low{background:#fff3df;color:#b26b00}
    .product-stock.is-out{background:#fde8e8;color:#b42318}
    .product-stock.is-none{background:var(--hp-surface-2,#f4f6f9);color:var(--hp-muted,#718096);font-weight:600}
</style>
@endpush

@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', () => {
    const modal = document.getElementById('productDeleteModal');
    if (!modal) return;

    modal.addEventListener('show.bs.modal', event => {
        const button = event.relatedTarget;
        const form = modal.querySelector('[data-product-delete-form]');
        const summary = modal.querySelector('[data-product-delete-summary]');
        if (!button || !form) return;
        form.action = button.dataset.action || '';
        if (summary) {
            const usage = Number(button.dataset.usage || 0);
            summary.textContent = usage > 0
                ? `${button.dataset.name} · tiene ${usage} consumo${usage === 1 ? '' : 's'}`
                : button.dataset.name || 'Producto seleccionado';
        }
    });
});
</script>
@endpush
