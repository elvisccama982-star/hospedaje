@extends('layouts.app')
@section('title', 'Habitaciones')
@section('breadcrumb', 'Inicio / Habitaciones')

@php
    $estadoMeta = [
        'disponible'    => ['Disponible', 'check-circle-fill', 'success', 'Lista para reservar'],
        'ocupada'       => ['Ocupada', 'person-fill-lock', 'danger', 'Con huésped'],
        'mantenimiento' => ['Mantenimiento', 'tools', 'warning', 'Fuera de servicio'],
        'limpieza'      => ['En limpieza', 'brush-fill', 'info', 'Preparándose'],
    ];
    $amenidadesMeta = [
        'wifi' => ['Wi-Fi', 'wifi'],
        'aire_acondicionado' => ['Aire acondicionado', 'snow'],
        'tv' => ['Smart TV', 'tv'],
        'minibar' => ['Minibar', 'cup-straw'],
        'caja_fuerte' => ['Caja fuerte', 'safe'],
        'balcon' => ['Balcón', 'sunrise'],
        'escritorio' => ['Escritorio', 'laptop'],
        'banera' => ['Bañera', 'water'],
    ];
@endphp

@section('content')
<div class="hp-page-header rooms-page-header">
    <div>
        <span class="rooms-eyebrow"><i class="bi bi-grid-fill"></i> Inventario de alojamiento</span>
        <h1 class="hp-pagetitle">Habitaciones</h1>
        <p>Consulta disponibilidad, tarifas y características de todo el inventario.</p>
    </div>
    <a href="{{ route('habitaciones.create') }}" class="btn btn-primary rooms-create-btn">
        <i class="bi bi-plus-lg"></i> Nueva habitación
    </a>
</div>

<div class="rooms-legend" aria-label="Leyenda de estados">
    <span class="rooms-legend-title"><i class="bi bi-palette2"></i> Lectura rápida</span>
    @foreach ($estadoMeta as $estado => [$label, $icono])
        <a href="{{ route('habitaciones.index', ['estado' => $estado]) }}" class="rooms-legend-item is-{{ $estado }}">
            <i class="bi bi-{{ $icono }}"></i><span>{{ $label }}</span>
        </a>
    @endforeach
</div>

<section class="rooms-summary" aria-label="Resumen por estado">
    <a href="{{ route('habitaciones.index', array_filter(['q' => request('q'), 'piso' => request('piso'), 'tipo' => request('tipo')])) }}"
       class="rooms-summary-card rooms-summary-all {{ request('estado') ? '' : 'is-active' }}">
        <span class="rooms-summary-icon"><i class="bi bi-building"></i></span>
        <span><strong>{{ $totalHabitaciones }}</strong><small>Total</small></span>
    </a>
    @foreach ($estadoMeta as $estado => [$label, $icono, $color, $detalle])
        <a href="{{ route('habitaciones.index', array_filter(['estado' => request('estado') === $estado ? null : $estado, 'q' => request('q'), 'piso' => request('piso'), 'tipo' => request('tipo')])) }}"
           class="rooms-summary-card rooms-summary-{{ $estado }} {{ request('estado') === $estado ? 'is-active' : '' }}">
            <span class="rooms-summary-icon"><i class="bi bi-{{ $icono }}"></i></span>
            <span><strong>{{ $resumenEstados[$estado] ?? 0 }}</strong><small>{{ $label }}</small></span>
        </a>
    @endforeach
</section>

<section class="rooms-quick-filters" aria-label="Accesos rápidos por tipo y piso">
    <div class="rooms-quick-row">
        <span class="rooms-quick-label"><i class="bi bi-stars"></i><span>Por tipo<small>Elige una categoría</small></span></span>
        <div class="rooms-chip-list">
            @foreach ($tiposHabitacion as $tipo)
                @php
                    $tipoNombreFiltro = mb_strtolower($tipo->nombre);
                    [$tipoClaveFiltro, $tipoIconoFiltro] = match (true) {
                        str_contains($tipoNombreFiltro, 'suite') => ['suite', 'stars'],
                        str_contains($tipoNombreFiltro, 'matrimonial') => ['matrimonial', 'heart-fill'],
                        str_contains($tipoNombreFiltro, 'individual') => ['individual', 'person-fill'],
                        str_contains($tipoNombreFiltro, 'triple') => ['triple', 'people-fill'],
                        str_contains($tipoNombreFiltro, 'doble') => ['doble', 'people'],
                        default => ['otro', 'door-open'],
                    };
                @endphp
                <a href="{{ route('habitaciones.index', array_filter([
                        'tipo' => (string) request('tipo') === (string) $tipo->id ? null : $tipo->id,
                        'estado' => request('estado'),
                        'piso' => request('piso'),
                        'q' => request('q'),
                    ])) }}"
                   class="rooms-type-chip rooms-type-{{ $tipoClaveFiltro }} {{ (string) request('tipo') === (string) $tipo->id ? 'is-active' : '' }}">
                    <i class="bi bi-{{ $tipoIconoFiltro }}"></i>
                    <span>{{ $tipo->nombre }}<small>{{ $tipo->habitaciones_count }}</small></span>
                </a>
            @endforeach
        </div>
    </div>
    <div class="rooms-quick-row rooms-floor-row">
        <span class="rooms-quick-label"><i class="bi bi-layers-fill"></i><span>Por piso<small>Filtra con un clic</small></span></span>
        <div class="rooms-chip-list">
            @foreach ($pisos as $piso)
                <a href="{{ route('habitaciones.index', array_filter([
                        'piso' => (string) request('piso') === (string) $piso ? null : $piso,
                        'estado' => request('estado'),
                        'tipo' => request('tipo'),
                        'q' => request('q'),
                    ])) }}"
                   class="rooms-floor-chip {{ (string) request('piso') === (string) $piso ? 'is-active' : '' }}">
                    <span class="rooms-floor-number">{{ $piso }}</span>
                    <span>Piso {{ $piso }}<small>{{ $resumenPisos[$piso] ?? 0 }} habitaciones</small></span>
                    @if ((string) request('piso') === (string) $piso)<i class="bi bi-check-circle-fill"></i>@endif
                </a>
            @endforeach
        </div>
    </div>
</section>

<section class="rooms-filter-panel" aria-label="Filtros de habitaciones">
    <form method="GET" class="rooms-filter-form">
        <div class="rooms-filter-search">
            <i class="bi bi-search"></i>
            <input type="search" name="q" value="{{ request('q') }}" class="form-control"
                   placeholder="Buscar número, tipo o descripción…" aria-label="Buscar habitaciones">
        </div>
        <div class="rooms-filter-select">
            <i class="bi bi-activity"></i>
            <select name="estado" class="form-select" aria-label="Filtrar por estado">
                <option value="">Todos los estados</option>
                @foreach ($estados as $estado)
                    <option value="{{ $estado }}" @selected(request('estado') === $estado)>
                        {{ $estadoMeta[$estado][0] ?? ucfirst($estado) }}
                    </option>
                @endforeach
            </select>
        </div>
        <div class="rooms-filter-select rooms-floor-select">
            <i class="bi bi-layers"></i>
            <select name="piso" class="form-select" aria-label="Filtrar por piso">
                <option value="">Todos los pisos</option>
                @foreach ($pisos as $piso)
                    <option value="{{ $piso }}" @selected((string) request('piso') === (string) $piso)>Piso {{ $piso }}</option>
                @endforeach
            </select>
        </div>
        <div class="rooms-filter-select rooms-type-select">
            <i class="bi bi-stars"></i>
            <select name="tipo" class="form-select" aria-label="Filtrar por tipo de habitación">
                <option value="">Todos los tipos</option>
                @foreach ($tiposHabitacion as $tipo)
                    <option value="{{ $tipo->id }}" @selected((string) request('tipo') === (string) $tipo->id)>{{ $tipo->nombre }}</option>
                @endforeach
            </select>
        </div>
        <button class="btn btn-primary rooms-filter-btn"><i class="bi bi-sliders2"></i> Aplicar</button>
        @if (request()->filled('q') || request()->filled('estado') || request()->filled('piso') || request()->filled('tipo'))
            <a href="{{ route('habitaciones.index') }}" class="btn btn-light rooms-clear-btn" title="Limpiar filtros">
                <i class="bi bi-x-lg"></i>
            </a>
        @endif
    </form>
</section>

<div class="rooms-results-bar">
    <span>
        <strong>{{ $habitaciones->total() }}</strong>
        {{ $habitaciones->total() === 1 ? 'habitación encontrada' : 'habitaciones encontradas' }}
    </span>
    @if (request()->filled('estado'))
        <span class="rooms-active-chip"><i class="bi bi-funnel-fill"></i> {{ $estadoMeta[request('estado')][0] ?? ucfirst(request('estado')) }}</span>
    @endif
    @if (request()->filled('piso'))
        <span class="rooms-active-chip"><i class="bi bi-layers-fill"></i> Piso {{ request('piso') }}</span>
    @endif
    @if (request()->filled('tipo'))
        <span class="rooms-active-chip"><i class="bi bi-stars"></i> {{ optional($tiposHabitacion->firstWhere('id', (int) request('tipo')))->nombre ?? 'Tipo' }}</span>
    @endif
</div>

@if ($habitaciones->count())
    <section class="rooms-grid" aria-label="Listado de habitaciones">
        @foreach ($habitaciones as $h)
            @php
                [$estadoLabel, $estadoIcono, $estadoColor, $estadoDetalle] = $estadoMeta[$h->estado] ?? [ucfirst($h->estado), 'circle-fill', 'secondary', ''];
                $tipoNombre = $h->tipo->nombre ?? 'Sin tipo';
                $tipoNormalizado = mb_strtolower($tipoNombre);
                [$tipoClave, $tipoIcono] = match (true) {
                    str_contains($tipoNormalizado, 'suite') => ['suite', 'stars'],
                    str_contains($tipoNormalizado, 'matrimonial') => ['matrimonial', 'heart-fill'],
                    str_contains($tipoNormalizado, 'individual') => ['individual', 'person-fill'],
                    str_contains($tipoNormalizado, 'triple') => ['triple', 'people-fill'],
                    str_contains($tipoNormalizado, 'doble') => ['doble', 'people'],
                    default => ['otro', 'door-open'],
                };
                $amenidadesHabitacion = collect($h->amenidades ?? [])->filter(fn ($amenidad) => isset($amenidadesMeta[$amenidad]))->values();
                $amenidadesVisibles = $amenidadesHabitacion->take(3);
                $amenidadesRestantes = $amenidadesHabitacion->slice(3);
            @endphp
            <article class="room-card room-card-{{ $h->estado }} room-type-card-{{ $tipoClave }}">
                <div class="room-card-visual">
                    <span class="room-card-status"><i class="bi bi-{{ $estadoIcono }}"></i> {{ $estadoLabel }}</span>
                    <span class="room-card-floor">Piso {{ $h->piso }}</span>
                    <div class="room-card-number">
                        <small>Habitación</small>
                        <strong>{{ $h->numero }}</strong>
                    </div>
                    <span class="room-card-type-icon"><i class="bi bi-{{ $tipoIcono }}"></i></span>
                    <span class="room-card-orb room-card-orb-one"></span>
                    <span class="room-card-orb room-card-orb-two"></span>
                </div>

                <div class="room-card-body">
                    <div class="room-card-type">
                        <span>
                            <small>Tipo de habitación</small>
                            <strong>{{ $tipoNombre }}</strong>
                        </span>
                        <span class="room-card-capacity"><i class="bi bi-people"></i> {{ $h->capacidad }}</span>
                    </div>

                    <p class="room-card-description">
                        {{ str($h->descripcion ?: 'Habitación equipada para una estadía cómoda y agradable.')->limit(85) }}
                    </p>

                    <div class="room-card-amenities">
                        <span class="room-card-amenities-label"><i class="bi bi-stars"></i> Comodidades</span>
                        <div class="room-card-amenity-list">
                            @forelse ($amenidadesVisibles as $amenidad)
                                <span class="room-card-amenity"><i class="bi bi-{{ $amenidadesMeta[$amenidad][1] }}"></i> {{ $amenidadesMeta[$amenidad][0] }}</span>
                            @empty
                                <span class="room-card-amenity room-card-amenity-empty"><i class="bi bi-info-circle"></i> Sin registrar</span>
                            @endforelse
                            @if ($amenidadesRestantes->isNotEmpty())
                                <span class="room-card-amenity-more"
                                      title="{{ $amenidadesRestantes->map(fn ($amenidad) => $amenidadesMeta[$amenidad][0])->join(', ') }}"
                                      aria-label="{{ $amenidadesRestantes->count() }} comodidades adicionales: {{ $amenidadesRestantes->map(fn ($amenidad) => $amenidadesMeta[$amenidad][0])->join(', ') }}">
                                    +{{ $amenidadesRestantes->count() }} más
                                </span>
                            @endif
                        </div>
                    </div>

                    <div class="room-card-features">
                        <span><i class="bi bi-layers"></i><small>Ubicación</small><strong>Piso {{ $h->piso }}</strong></span>
                        <span><i class="bi bi-person-check"></i><small>Capacidad</small><strong>{{ $h->capacidad }} {{ $h->capacidad == 1 ? 'persona' : 'personas' }}</strong></span>
                    </div>
                </div>

                <footer class="room-card-footer">
                    <div class="room-card-price">
                        <small>Por noche</small>
                        <strong><span>S/</span> {{ number_format($h->precio_noche, 2) }}</strong>
                    </div>
                    <div class="room-card-actions">
                        <a href="{{ route('habitaciones.show', $h) }}" class="room-card-edit" aria-label="Ver ficha de habitación {{ $h->numero }}">
                            <i class="bi bi-eye"></i><span>Ver ficha</span>
                        </a>
                        <a href="{{ route('habitaciones.edit', $h) }}" class="room-card-edit" aria-label="Editar habitación {{ $h->numero }}">
                            <i class="bi bi-pencil-square"></i><span>Editar</span>
                        </a>
                        <form action="{{ route('habitaciones.destroy', $h) }}" method="POST"
                              onsubmit="return confirm('¿Eliminar la habitación {{ $h->numero }}?')">
                            @csrf @method('DELETE')
                            <button class="room-card-delete" aria-label="Eliminar habitación {{ $h->numero }}" title="Eliminar habitación">
                                <i class="bi bi-trash3"></i>
                            </button>
                        </form>
                    </div>
                </footer>
            </article>
        @endforeach
    </section>

    <div class="rooms-pagination">{{ $habitaciones->links() }}</div>
@else
    <section class="rooms-empty">
        <span><i class="bi bi-door-closed"></i></span>
        <h2>No encontramos habitaciones</h2>
        <p>Prueba cambiando los filtros o registra una nueva habitación.</p>
        <div>
            <a href="{{ route('habitaciones.index') }}" class="btn btn-light">Limpiar filtros</a>
            <a href="{{ route('habitaciones.create') }}" class="btn btn-primary"><i class="bi bi-plus-lg"></i> Nueva habitación</a>
        </div>
    </section>
@endif
@endsection
