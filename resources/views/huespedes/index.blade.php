@extends('layouts.app')
@section('title', 'Huéspedes')
@section('breadcrumb', 'Inicio / Huéspedes')

@php
    $segmento = request('segmento');
    $documentoTipo = request('documento_tipo');
    $orden = request('orden', 'recientes');
    $hayFiltros = request()->filled('q') || request()->filled('segmento') || request()->filled('documento_tipo') || request()->filled('orden');
    $quickFilters = [
        null => ['label' => 'Todos', 'icon' => 'people', 'count' => $totalHuespedes],
        'vip' => ['label' => 'VIP', 'icon' => 'gem', 'count' => $vipHuespedes],
        'reserva_activa' => ['label' => 'Con reserva', 'icon' => 'calendar-check', 'count' => $conReservaActiva],
        'nuevos' => ['label' => 'Nuevos del mes', 'icon' => 'sparkles', 'count' => $nuevosMes],
        'incompletos' => ['label' => 'Datos incompletos', 'icon' => 'exclamation-circle', 'count' => $sinContacto],
        'extranjeros' => ['label' => 'Extranjeros', 'icon' => 'globe-americas', 'count' => null],
    ];
    $initials = fn ($h) => mb_strtoupper(mb_substr($h->nombres, 0, 1).mb_substr($h->apellidos, 0, 1));
    $waPhone = fn ($phone) => preg_replace('/\D/', '', (string) $phone);
@endphp

@section('content')
<div class="hp-page-header guests-page-header">
    <div>
        <span class="guests-eyebrow"><i class="bi bi-person-hearts"></i> CRM hotelero</span>
        <h1 class="hp-pagetitle">Huéspedes</h1>
        <p>Administra perfiles, documentos, preferencias y reservas desde una sola vista.</p>
    </div>
    <div class="guests-header-actions">
        <a href="{{ route('reservas.create') }}" class="btn btn-light"><i class="bi bi-calendar-plus me-1"></i> Nueva reserva</a>
        <a href="{{ route('huespedes.create') }}" class="btn btn-primary"><i class="bi bi-person-plus me-1"></i> Nuevo huésped</a>
    </div>
</div>

<section class="guests-summary">
    <article class="guests-summary-card is-total"><span><i class="bi bi-people-fill"></i></span><div><small>Total registrados</small><strong>{{ $totalHuespedes }}</strong></div></article>
    <article class="guests-summary-card is-vip"><span><i class="bi bi-gem"></i></span><div><small>Huéspedes VIP</small><strong>{{ $vipHuespedes }}</strong></div></article>
    <article class="guests-summary-card is-active"><span><i class="bi bi-calendar-check"></i></span><div><small>Con reserva activa</small><strong>{{ $conReservaActiva }}</strong></div></article>
    <article class="guests-summary-card is-new"><span><i class="bi bi-stars"></i></span><div><small>Nuevos este mes</small><strong>{{ $nuevosMes }}</strong></div></article>
    <article class="guests-summary-card is-warning"><span><i class="bi bi-person-exclamation"></i></span><div><small>Datos por completar</small><strong>{{ $sinContacto }}</strong></div></article>
</section>

<section class="guests-filters-card">
    <form method="GET" class="guests-filter-form" id="guestsFilterForm">
        <label class="guests-filter-search">
            <i class="bi bi-search"></i>
            <input type="search" name="q" value="{{ request('q') }}" class="form-control" placeholder="Buscar por nombre, DNI, teléfono, email o nacionalidad...">
        </label>
        <select name="documento_tipo" class="form-select guests-filter-select" aria-label="Tipo de documento">
            <option value="">Todo documento</option>
            @foreach (['DNI','CE','Pasaporte','RUC'] as $tipo)
                <option value="{{ $tipo }}" @selected($documentoTipo === $tipo)>{{ $tipo }}</option>
            @endforeach
        </select>
        <select name="orden" class="form-select guests-filter-select" aria-label="Ordenar huéspedes">
            <option value="recientes" @selected($orden === 'recientes')>Más recientes</option>
            <option value="nombre" @selected($orden === 'nombre')>Nombre A-Z</option>
            <option value="vip" @selected($orden === 'vip')>VIP primero</option>
            <option value="reservas" @selected($orden === 'reservas')>Más reservas</option>
            <option value="gasto" @selected($orden === 'gasto')>Mayor consumo</option>
        </select>
        @if($segmento)<input type="hidden" name="segmento" value="{{ $segmento }}">@endif
        <button class="btn btn-primary"><i class="bi bi-funnel"></i> Filtrar</button>
        @if($hayFiltros)<a href="{{ route('huespedes.index') }}" class="btn btn-light"><i class="bi bi-x-circle"></i> Limpiar</a>@endif
    </form>

    <nav class="guests-quick-filters" aria-label="Filtros rápidos de huéspedes">
        @foreach($quickFilters as $key => $filter)
            <a class="{{ (string) $segmento === (string) $key ? 'is-active' : '' }}" href="{{ route('huespedes.index', array_filter(['q' => request('q'), 'segmento' => $key, 'documento_tipo' => $documentoTipo, 'orden' => $orden])) }}">
                <i class="bi bi-{{ $filter['icon'] }}"></i>
                <span>{{ $filter['label'] }}</span>
                @if(! is_null($filter['count']))<b>{{ $filter['count'] }}</b>@endif
            </a>
        @endforeach
    </nav>
</section>

<section class="guests-table-card">
    <header>
        <div>
            <h2>Directorio de huéspedes</h2>
            <p>{{ $huespedes->total() }} resultado{{ $huespedes->total() === 1 ? '' : 's' }} encontrados</p>
        </div>
        <span><i class="bi bi-shield-check"></i> Datos internos del hotel</span>
    </header>

    <div class="table-responsive">
        <table class="guests-table">
            <thead>
                <tr>
                    <th>Huésped</th>
                    <th>Documento</th>
                    <th>Contacto</th>
                    <th>Estadías</th>
                    <th>Última reserva</th>
                    <th>Consumo</th>
                    <th class="text-end">Acciones</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($huespedes as $h)
                    @php
                        $phoneDigits = $waPhone($h->telefono);
                        $ultimaReserva = $h->ultima_reserva_fecha ? \Carbon\Carbon::parse($h->ultima_reserva_fecha)->format('d/m/Y') : 'Sin reservas';
                    @endphp
                    <tr>
                        <td>
                            <a href="{{ route('huespedes.show',$h) }}" class="guest-identity">
                                <span class="guest-avatar">{{ $initials($h) }}</span>
                                <span><strong>{{ $h->nombre_completo }} @if($h->vip)<em><i class="bi bi-gem"></i> VIP</em>@endif</strong><small>Registrado {{ $h->created_at->format('d/m/Y') }} · {{ $h->nacionalidad }}</small></span>
                            </a>
                        </td>
                        <td><span class="guest-document"><b>{{ $h->documento_tipo }}</b>{{ $h->documento_numero }}</span></td>
                        <td>
                            <div class="guest-contact">
                                <span><i class="bi bi-telephone"></i>{{ $h->telefono ?: 'Sin teléfono' }}</span>
                                <span><i class="bi bi-envelope"></i>{{ $h->email ?: 'Sin email' }}</span>
                            </div>
                        </td>
                        <td><span class="guest-stays"><strong>{{ $h->reservas_count }}</strong><small>{{ $h->reservas_activas_count > 0 ? 'Reserva activa' : 'Sin reserva activa' }}</small></span></td>
                        <td><span class="guest-last-stay"><i class="bi bi-clock-history"></i>{{ $ultimaReserva }}</span></td>
                        <td><span class="guest-money">S/ {{ number_format((float) $h->reservas_total_sum, 2) }}</span></td>
                        <td>
                            <div class="guest-actions">
                                <a href="{{ route('reservas.create',['huesped_id'=>$h->id]) }}" class="btn btn-sm btn-primary" title="Nueva reserva"><i class="bi bi-calendar-plus"></i></a>
                                <a href="{{ route('huespedes.show', $h) }}" class="btn btn-sm btn-light" title="Ver perfil"><i class="bi bi-eye"></i></a>
                                <div class="dropdown">
                                    <button class="btn btn-sm btn-light" type="button" data-bs-toggle="dropdown" aria-label="Más acciones"><i class="bi bi-three-dots-vertical"></i></button>
                                    <ul class="dropdown-menu dropdown-menu-end">
                                        <li><a class="dropdown-item" href="{{ route('huespedes.edit', $h) }}"><i class="bi bi-pencil"></i> Editar perfil</a></li>
                                        @if($phoneDigits)<li><a class="dropdown-item" target="_blank" rel="noopener" href="https://wa.me/{{ $phoneDigits }}"><i class="bi bi-whatsapp"></i> Abrir WhatsApp</a></li>@endif
                                        <li><button type="button" class="dropdown-item guest-copy-document" data-document="{{ $h->documento_numero }}"><i class="bi bi-copy"></i> Copiar documento</button></li>
                                        <li><hr class="dropdown-divider"></li>
                                        <li>
                                            <form action="{{ route('huespedes.destroy', $h) }}" method="POST" data-confirm="¿Eliminar a {{ $h->nombre_completo }}? Solo se podrá eliminar si no tiene reservas.">
                                                @csrf @method('DELETE')
                                                <button class="dropdown-item text-danger"><i class="bi bi-trash"></i> Eliminar</button>
                                            </form>
                                        </li>
                                    </ul>
                                </div>
                            </div>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="7">
                            <div class="guests-empty-state">
                                <span><i class="bi bi-person-search"></i></span>
                                <h2>{{ $hayFiltros ? 'No encontramos huéspedes con esos filtros' : 'Todavía no hay huéspedes registrados' }}</h2>
                                <p>{{ $hayFiltros ? 'Prueba limpiando filtros o busca por otro documento.' : 'Registra el primer huésped para comenzar a crear reservas más rápido.' }}</p>
                                <div>
                                    @if($hayFiltros)<a href="{{ route('huespedes.index') }}" class="btn btn-light">Limpiar filtros</a>@endif
                                    <a href="{{ route('huespedes.create') }}" class="btn btn-primary"><i class="bi bi-person-plus"></i> Nuevo huésped</a>
                                </div>
                            </div>
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>
</section>

<section class="guests-mobile-list">
    @foreach ($huespedes as $h)
        @php
            $phoneDigits = $waPhone($h->telefono);
            $ultimaReserva = $h->ultima_reserva_fecha ? \Carbon\Carbon::parse($h->ultima_reserva_fecha)->format('d/m/Y') : 'Sin reservas';
        @endphp
        <article class="guest-mobile-card">
            <header>
                <span class="guest-avatar">{{ $initials($h) }}</span>
                <div><strong>{{ $h->nombre_completo }}</strong><small>{{ $h->documento_tipo }} {{ $h->documento_numero }} · {{ $h->nacionalidad }}</small></div>
                @if($h->vip)<b><i class="bi bi-gem"></i> VIP</b>@endif
            </header>
            <div class="guest-mobile-meta">
                <span><i class="bi bi-calendar-check"></i><strong>{{ $h->reservas_count }}</strong><small>reservas</small></span>
                <span><i class="bi bi-clock-history"></i><strong>{{ $ultimaReserva }}</strong><small>última visita</small></span>
                <span><i class="bi bi-cash-stack"></i><strong>S/ {{ number_format((float) $h->reservas_total_sum, 2) }}</strong><small>consumo</small></span>
            </div>
            <div class="guest-mobile-contact">
                <span><i class="bi bi-telephone"></i>{{ $h->telefono ?: 'Sin teléfono' }}</span>
                <span><i class="bi bi-envelope"></i>{{ $h->email ?: 'Sin email' }}</span>
            </div>
            <footer>
                <a href="{{ route('reservas.create',['huesped_id'=>$h->id]) }}" class="btn btn-primary btn-sm"><i class="bi bi-calendar-plus"></i> Reserva</a>
                <a href="{{ route('huespedes.show', $h) }}" class="btn btn-light btn-sm"><i class="bi bi-eye"></i> Perfil</a>
                <a href="{{ route('huespedes.edit', $h) }}" class="btn btn-light btn-sm"><i class="bi bi-pencil"></i> Editar</a>
                @if($phoneDigits)<a target="_blank" rel="noopener" href="https://wa.me/{{ $phoneDigits }}" class="btn btn-success btn-sm"><i class="bi bi-whatsapp"></i></a>@endif
            </footer>
        </article>
    @endforeach
</section>

<div class="mt-3">{{ $huespedes->links() }}</div>
@endsection

@push('scripts')
<script>
    document.querySelectorAll('.guest-copy-document').forEach(button => {
        button.addEventListener('click', async () => {
            try {
                await navigator.clipboard.writeText(button.dataset.document || '');
                button.innerHTML = '<i class="bi bi-check2"></i> Documento copiado';
            } catch (_) {
                button.innerHTML = '<i class="bi bi-exclamation-circle"></i> No se pudo copiar';
            }
        });
    });
</script>
@endpush
