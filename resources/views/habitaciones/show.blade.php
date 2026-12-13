@extends('layouts.app')
@section('title', 'Habitación '.$habitacione->numero)
@section('breadcrumb', 'Inicio / Habitaciones / '.$habitacione->numero)

@php
    $amenidades = ['wifi'=>['Wi-Fi','wifi'],'aire_acondicionado'=>['Aire acondicionado','snow'],'tv'=>['Smart TV','tv'],'minibar'=>['Minibar','cup-straw'],'caja_fuerte'=>['Caja fuerte','safe'],'balcon'=>['Balcón','sunrise'],'escritorio'=>['Escritorio','laptop'],'banera'=>['Bañera','water']];
@endphp

@section('content')
<div class="hp-page-header room-profile-header">
    <div><a href="{{ route('habitaciones.index') }}" class="hp-back-link"><i class="bi bi-arrow-left"></i> Volver a habitaciones</a><h1 class="hp-pagetitle">Habitación {{ $habitacione->numero }}</h1><p>{{ $habitacione->tipo->nombre ?? 'Sin tipo' }} · Piso {{ $habitacione->piso }} · {{ $habitacione->capacidad }} personas</p></div>
    <div class="d-flex gap-2"><a href="{{ route('reservas.create',['habitacion_id'=>$habitacione->id]) }}" class="btn btn-primary"><i class="bi bi-calendar-plus me-1"></i> Reservar</a><a href="{{ route('habitaciones.edit',$habitacione) }}" class="btn btn-outline-primary"><i class="bi bi-pencil me-1"></i> Editar</a></div>
</div>

<section class="room-profile-hero">
    <div class="room-profile-photo">
        @if($habitacione->foto_path)<img src="{{ Storage::url($habitacione->foto_path) }}" alt="Habitación {{ $habitacione->numero }}">@else<div><i class="bi bi-building"></i><span>Agrega una fotografía desde Editar</span></div>@endif
        <span class="room-profile-status is-{{ $habitacione->estado }}">{{ ucfirst($habitacione->estado) }}</span>
    </div>
    <div class="room-profile-overview">
        <span class="rooms-eyebrow"><i class="bi bi-door-open"></i> Ficha operativa</span>
        <h2>{{ $habitacione->tipo->nombre ?? 'Habitación' }} {{ $habitacione->numero }}</h2>
        <p>{{ $habitacione->descripcion ?: 'Habitación preparada para ofrecer una estadía cómoda.' }}</p>
        <div class="room-profile-stats"><span><small>Tarifa por noche</small><strong>S/ {{ number_format($habitacione->precio_noche,2) }}</strong></span><span><small>Capacidad</small><strong>{{ $habitacione->capacidad }} personas</strong></span><span><small>Ubicación</small><strong>Piso {{ $habitacione->piso }}</strong></span></div>
        <div class="room-amenities">
            @forelse($habitacione->amenidades ?? [] as $amenidad)@if(isset($amenidades[$amenidad]))<span><i class="bi bi-{{ $amenidades[$amenidad][1] }}"></i> {{ $amenidades[$amenidad][0] }}</span>@endif @empty<span class="text-muted"><i class="bi bi-info-circle"></i> Sin amenidades registradas.</span>@endforelse
        </div>
    </div>
</section>

<section class="room-admin-gallery card mt-3" aria-labelledby="room-gallery-title">
    <div class="card-header room-admin-gallery-header"><div><span class="room-section-icon"><i class="bi bi-images"></i></span><span><strong id="room-gallery-title">Galería de la habitación</strong><small>Estas imágenes se mostrarán en el portal de reservas.</small></span></div><a href="{{ route('habitaciones.edit', $habitacione) }}" class="btn btn-outline-primary btn-sm"><i class="bi bi-images me-1"></i> Administrar fotos</a></div>
    <div class="card-body">
        @if($habitacione->imagenes->isNotEmpty())
            <div class="room-admin-gallery-grid">
                @foreach($habitacione->imagenes as $imagen)
                    <figure class="room-admin-gallery-item"><img src="{{ Storage::url($imagen->ruta) }}" alt="{{ $imagen->alt_text ?: 'Foto de habitación '.$habitacione->numero }}" loading="lazy">@if($imagen->es_principal)<figcaption><i class="bi bi-star-fill"></i> Portada</figcaption>@endif</figure>
                @endforeach
            </div>
        @else
            <div class="room-admin-gallery-empty"><i class="bi bi-images"></i><div><strong>Aún no hay fotos adicionales</strong><span>Agrega una galería para mostrar el baño, la zona de trabajo y los detalles del alojamiento.</span></div><a href="{{ route('habitaciones.edit', $habitacione) }}" class="btn btn-primary btn-sm">Agregar fotos</a></div>
        @endif
    </div>
</section>

<div class="row g-3 mt-0">
    <div class="col-xl-8">
        <div class="card h-100 room-history-card"><div class="card-header room-history-header"><div><span class="room-section-icon"><i class="bi bi-clock-history"></i></span><span><strong>Historial de reservas</strong><small>Actividad registrada en esta habitación</small></span></div><span class="room-history-count">{{ $reservas->total() }} {{ $reservas->total() === 1 ? 'reserva' : 'reservas' }}</span></div><div class="table-responsive"><table class="table align-middle mb-0 room-history-table"><thead><tr><th>Reserva</th><th>Huésped</th><th>Estadía</th><th>Estado</th><th class="text-end">Total</th></tr></thead><tbody>
            @forelse($reservas as $reserva)<tr><td data-label="Reserva"><a href="{{ route('reservas.show',$reserva) }}" class="room-history-code">{{ $reserva->codigo }}</a></td><td data-label="Huésped"><a href="{{ route('huespedes.show',$reserva->huesped) }}" class="room-history-guest"><span>{{ str($reserva->huesped->nombre_completo)->substr(0,1)->upper() }}</span>{{ $reserva->huesped->nombre_completo }}</a></td><td data-label="Estadía"><span class="room-history-stay"><i class="bi bi-calendar3"></i>{{ $reserva->fecha_checkin->format('d/m/Y') }} <b>→</b> {{ $reserva->fecha_checkout->format('d/m/Y') }}</span></td><td data-label="Estado"><span class="room-history-status is-{{ $reserva->estado }}"><i class="bi bi-circle-fill"></i>{{ ucfirst($reserva->estado) }}</span></td><td data-label="Total" class="text-end room-history-total">S/ {{ number_format($reserva->totalCuenta(),2) }}</td></tr>@empty<tr><td colspan="5" class="text-center text-muted py-5">Aún no hay reservas para esta habitación.</td></tr>@endforelse
        </tbody></table></div>@if($reservas->hasPages())<div class="card-body">{{ $reservas->links() }}</div>@endif</div>
    </div>
    <div class="col-xl-4">
        <div class="card room-profile-side-card room-profile-occupancy mb-3"><div class="card-header"><i class="bi bi-person-check me-1"></i> Ocupación actual</div><div class="card-body">
            @if($reservaActual)<h5>{{ $reservaActual->huesped->nombre_completo }}</h5><p class="text-muted small">{{ $reservaActual->fecha_checkin->format('d/m') }} → {{ $reservaActual->fecha_checkout->format('d/m/Y') }}</p><a href="{{ route('reservas.show',$reservaActual) }}" class="btn btn-outline-primary btn-sm w-100">Abrir reserva</a>@else<div class="text-center text-muted py-3"><i class="bi bi-door-open fs-3 d-block mb-2"></i>Sin huésped alojado</div>@endif
        </div></div>
        <div class="card room-profile-side-card room-profile-next mb-3"><div class="card-header"><i class="bi bi-calendar-event me-1"></i> Próxima reserva</div><div class="card-body">@if($proximaReserva)<strong>{{ $proximaReserva->huesped->nombre_completo }}</strong><p class="text-muted small mb-2">Llega el {{ $proximaReserva->fecha_checkin->locale('es')->isoFormat('D [de] MMMM') }}</p><a href="{{ route('reservas.show',$proximaReserva) }}" class="btn btn-outline-primary btn-sm w-100">Ver detalle</a>@else<div class="text-center text-muted py-3">Sin próximas reservas</div>@endif</div></div>
        <div class="card room-profile-side-card room-profile-housekeeping"><div class="card-header"><i class="bi bi-stars me-1"></i> Housekeeping</div><div class="card-body">@if($habitacione->ultimaTareaHousekeeping)<div class="d-flex justify-content-between"><span>{{ ucfirst(str_replace('_',' ',$habitacione->ultimaTareaHousekeeping->estado)) }}</span><span class="badge bg-light text-dark">{{ ucfirst($habitacione->ultimaTareaHousekeeping->prioridad) }}</span></div><div class="small text-muted mt-2">{{ $habitacione->ultimaTareaHousekeeping->responsable?->name ?? 'Sin responsable' }}</div>@else<div class="text-muted small">Sin tarea registrada.</div>@endif<a href="{{ route('housekeeping') }}" class="btn btn-outline-primary btn-sm w-100 mt-3">Abrir tablero</a></div></div>
    </div>
</div>
@endsection
