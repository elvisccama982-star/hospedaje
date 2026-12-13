@extends('layouts.app')
@section('title', 'Tarifas de Temporada')
@section('breadcrumb', 'Inicio / Tarifas Temporada')

@php
    $tipoActual = request('tipo', '');
    $estadoActual = request('estado', '');
    $typeMeta = [
        'alta' => ['Temporada alta', 'graph-up-arrow', 'high'],
        'baja' => ['Temporada baja', 'graph-down-arrow', 'low'],
        'especial' => ['Especial', 'stars', 'special'],
    ];
    $statusMeta = [
        'vigente' => ['Vigente', 'broadcast', 'current'],
        'programada' => ['Programada', 'calendar-plus', 'scheduled'],
        'vencida' => ['Vencida', 'calendar-x', 'expired'],
        'inactiva' => ['Inactiva', 'pause-circle', 'inactive'],
    ];
    $formatAdjust = function ($t) {
        $sign = (float) $t->ajuste_valor > 0 ? '+' : '';
        if ($t->ajuste_tipo === 'porcentaje') {
            return $sign.rtrim(rtrim(number_format((float) $t->ajuste_valor, 2), '0'), '.').'%';
        }
        return $sign.'S/ '.number_format((float) $t->ajuste_valor, 2);
    };
    $resolveStatus = function ($t) use ($hoy) {
        if (! $t->activo) return ['Inactiva', 'pause-circle', 'inactive'];
        if ($t->fecha_inicio->gt($hoy)) return ['Programada', 'calendar-plus', 'scheduled'];
        if ($t->fecha_fin->lt($hoy)) return ['Vencida', 'calendar-x', 'expired'];
        return ['Vigente', 'broadcast', 'current'];
    };
@endphp

@section('content')
<div class="rates-page">
    <div class="rates-header">
        <div>
            <span class="rates-eyebrow"><i class="bi bi-tags"></i> Estrategia de precios</span>
            <h1 class="hp-pagetitle mb-1">Tarifas de temporada</h1>
            <p>Configura ajustes automáticos para fechas de alta demanda, baja ocupación o eventos especiales.</p>
        </div>
        <a href="{{ route('tarifas.create') }}" class="btn btn-primary">
            <i class="bi bi-plus-circle"></i> Nueva temporada
        </a>
    </div>

    <section class="rates-hero-grid">
        <article class="rates-hero-card">
            <span><i class="bi bi-calendar2-week"></i> Temporadas configuradas</span>
            <strong>{{ $resumen['total'] }}</strong>
            <small>Reglas de precio creadas para el hotel.</small>
            <div>
                <em><i class="bi bi-broadcast"></i> {{ $resumen['vigentes'] }} vigente{{ $resumen['vigentes'] === 1 ? '' : 's' }}</em>
                <em><i class="bi bi-calendar-plus"></i> {{ $resumen['programadas'] }} programada{{ $resumen['programadas'] === 1 ? '' : 's' }}</em>
            </div>
        </article>
        <article class="rates-tip-card">
            <span><i class="bi bi-lightning-charge"></i></span>
            <div>
                <small>Aplicación automática</small>
                <strong>La tarifa cambia al crear reservas</strong>
                <p>El sistema toma la fecha de check-in y aplica la temporada activa más reciente para sugerir el precio.</p>
            </div>
        </article>
    </section>

    <section class="rates-summary-grid">
        <article class="rates-summary-card is-current"><span><i class="bi bi-broadcast"></i></span><div><small>Vigentes</small><strong>{{ $resumen['vigentes'] }}</strong><em>Aplican hoy</em></div></article>
        <article class="rates-summary-card is-scheduled"><span><i class="bi bi-calendar-plus"></i></span><div><small>Programadas</small><strong>{{ $resumen['programadas'] }}</strong><em>Empiezan después</em></div></article>
        <article class="rates-summary-card is-expired"><span><i class="bi bi-calendar-x"></i></span><div><small>Vencidas</small><strong>{{ $resumen['vencidas'] }}</strong><em>Ya no aplican</em></div></article>
        <article class="rates-summary-card is-inactive"><span><i class="bi bi-pause-circle"></i></span><div><small>Inactivas</small><strong>{{ $resumen['inactivas'] }}</strong><em>Reglas pausadas</em></div></article>
    </section>

    <section class="rates-type-grid">
        @foreach($typeMeta as $key => [$label, $icon, $class])
            <a href="{{ route('tarifas.index', array_filter(['tipo' => $key, 'estado' => $estadoActual ?: null, 'q' => request('q')])) }}"
               class="rates-type-card is-{{ $class }} {{ $tipoActual === $key ? 'is-active' : '' }}">
                <i class="bi bi-{{ $icon }}"></i>
                <span>{{ $label }}</span>
                <strong>{{ $porTipo[$key] ?? 0 }}</strong>
            </a>
        @endforeach
    </section>

    <section class="rates-toolbar">
        <form method="GET" class="rates-filter-form">
            <label class="rates-search">
                <i class="bi bi-search"></i>
                <input type="text" name="q" value="{{ request('q') }}" class="form-control" placeholder="Buscar temporada...">
            </label>
            <select name="tipo" class="form-select">
                <option value="">Todos los tipos</option>
                @foreach($typeMeta as $key => [$label])
                    <option value="{{ $key }}" @selected($tipoActual === $key)>{{ $label }}</option>
                @endforeach
            </select>
            <select name="estado" class="form-select">
                <option value="">Todos los estados</option>
                @foreach($statusMeta as $key => [$label])
                    <option value="{{ $key }}" @selected($estadoActual === $key)>{{ $label }}</option>
                @endforeach
            </select>
            <button class="btn btn-outline-primary"><i class="bi bi-funnel"></i> Filtrar</button>
            @if(request()->hasAny(['q','tipo','estado']))
                <a href="{{ route('tarifas.index') }}" class="btn btn-light"><i class="bi bi-x-circle"></i> Limpiar</a>
            @endif
        </form>
    </section>

    <section class="rates-table-card">
        <header>
            <div>
                <h2><i class="bi bi-list-check"></i> Temporadas encontradas</h2>
                <p>{{ $tarifas->total() }} regla{{ $tarifas->total() === 1 ? '' : 's' }} según los filtros actuales.</p>
            </div>
            <span>Página {{ $tarifas->currentPage() }} de {{ $tarifas->lastPage() }}</span>
        </header>

        @if($tarifas->isNotEmpty())
            <div class="rates-desktop-table table-responsive">
                <table class="rates-table">
                    <thead>
                        <tr>
                            <th>Temporada</th>
                            <th>Tipo</th>
                            <th>Vigencia</th>
                            <th>Ajuste</th>
                            <th>Estado</th>
                            <th class="text-end">Acciones</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($tarifas as $t)
                            @php
                                $type = $typeMeta[$t->tipo] ?? [ucfirst($t->tipo), 'tag', 'special'];
                                $status = $resolveStatus($t);
                                $daysText = $status[2] === 'current'
                                    ? 'Termina en '.$hoy->diffInDays($t->fecha_fin).' día'.($hoy->diffInDays($t->fecha_fin) === 1 ? '' : 's')
                                    : ($status[2] === 'scheduled' ? 'Empieza en '.$hoy->diffInDays($t->fecha_inicio).' día'.($hoy->diffInDays($t->fecha_inicio) === 1 ? '' : 's') : 'Sin vigencia actual');
                            @endphp
                            <tr>
                                <td>
                                    <div class="rate-identity">
                                        <span class="is-{{ $type[2] }}"><i class="bi bi-{{ $type[1] }}"></i></span>
                                        <div>
                                            <strong>{{ $t->nombre }}</strong>
                                            <small>{{ $daysText }}</small>
                                        </div>
                                    </div>
                                </td>
                                <td><span class="rate-type-pill is-{{ $type[2] }}"><i class="bi bi-{{ $type[1] }}"></i> {{ $type[0] }}</span></td>
                                <td><span class="rate-date-range">{{ $t->fecha_inicio->format('d/m/Y') }} <i class="bi bi-arrow-right"></i> {{ $t->fecha_fin->format('d/m/Y') }}</span></td>
                                <td><span class="rate-adjust {{ (float) $t->ajuste_valor >= 0 ? 'is-up' : 'is-down' }}">{{ $formatAdjust($t) }}</span></td>
                                <td><span class="rate-status is-{{ $status[2] }}"><i class="bi bi-{{ $status[1] }}"></i> {{ $status[0] }}</span></td>
                                <td class="text-end text-nowrap">
                                    <a href="{{ route('tarifas.edit', $t) }}" class="btn btn-sm btn-outline-primary"><i class="bi bi-pencil"></i> Editar</a>
                                    <button type="button" class="btn btn-sm btn-light rate-delete-button"
                                        data-bs-toggle="modal"
                                        data-bs-target="#rateDeleteModal"
                                        data-action="{{ route('tarifas.destroy', $t) }}"
                                        data-name="{{ $t->nombre }}"
                                        data-range="{{ $t->fecha_inicio->format('d/m/Y') }} → {{ $t->fecha_fin->format('d/m/Y') }}">
                                        <i class="bi bi-trash"></i>
                                    </button>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>

            <div class="rates-mobile-list">
                @foreach ($tarifas as $t)
                    @php
                        $type = $typeMeta[$t->tipo] ?? [ucfirst($t->tipo), 'tag', 'special'];
                        $status = $resolveStatus($t);
                    @endphp
                    <article class="rate-mobile-card">
                        <header>
                            <div class="rate-identity">
                                <span class="is-{{ $type[2] }}"><i class="bi bi-{{ $type[1] }}"></i></span>
                                <div><strong>{{ $t->nombre }}</strong><small>{{ $type[0] }}</small></div>
                            </div>
                            <span class="rate-status is-{{ $status[2] }}">{{ $status[0] }}</span>
                        </header>
                        <div class="rate-mobile-meta">
                            <span><i class="bi bi-calendar-range"></i><strong>{{ $t->fecha_inicio->format('d/m') }} → {{ $t->fecha_fin->format('d/m') }}</strong><small>Vigencia</small></span>
                            <span><i class="bi bi-tags"></i><strong>{{ $formatAdjust($t) }}</strong><small>Ajuste</small></span>
                        </div>
                        <footer>
                            <a href="{{ route('tarifas.edit', $t) }}" class="btn btn-sm btn-outline-primary"><i class="bi bi-pencil"></i> Editar</a>
                            <button type="button" class="btn btn-sm btn-light rate-delete-button"
                                data-bs-toggle="modal"
                                data-bs-target="#rateDeleteModal"
                                data-action="{{ route('tarifas.destroy', $t) }}"
                                data-name="{{ $t->nombre }}"
                                data-range="{{ $t->fecha_inicio->format('d/m/Y') }} → {{ $t->fecha_fin->format('d/m/Y') }}">
                                <i class="bi bi-trash"></i> Eliminar
                            </button>
                        </footer>
                    </article>
                @endforeach
            </div>
        @else
            <div class="rates-empty-state">
                <i class="bi bi-tags"></i>
                <strong>No hay temporadas con esos filtros</strong>
                <small>Crea reglas para subir o bajar precios según fechas importantes del hotel.</small>
                <a href="{{ route('tarifas.create') }}" class="btn btn-primary btn-sm"><i class="bi bi-plus-circle"></i> Crear temporada</a>
            </div>
        @endif
    </section>

    <div class="rates-pagination">{{ $tarifas->links() }}</div>
</div>

<div class="modal fade" id="rateDeleteModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <form method="POST" class="modal-content rates-modal" data-rate-delete-form>
            @csrf @method('DELETE')
            <div class="modal-header">
                <div class="rates-modal-title is-danger">
                    <span><i class="bi bi-trash"></i></span>
                    <div>
                        <h5 class="modal-title">Eliminar temporada</h5>
                        <small data-rate-delete-summary>Confirma la eliminación.</small>
                    </div>
                </div>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Cerrar"></button>
            </div>
            <div class="modal-body">
                <div class="rates-confirm-box is-danger">
                    <i class="bi bi-exclamation-triangle"></i>
                    <span>Al eliminarla, ya no se usará para calcular tarifas sugeridas en nuevas reservas.</span>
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

@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', () => {
    const modal = document.getElementById('rateDeleteModal');
    if (!modal) return;
    modal.addEventListener('show.bs.modal', event => {
        const button = event.relatedTarget;
        const form = modal.querySelector('[data-rate-delete-form]');
        const summary = modal.querySelector('[data-rate-delete-summary]');
        if (!button || !form) return;
        form.action = button.dataset.action || '';
        if (summary) summary.textContent = `${button.dataset.name || 'Temporada'} · ${button.dataset.range || ''}`;
    });
});
</script>
@endpush
