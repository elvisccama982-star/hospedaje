@extends('layouts.app')
@section('title', $huesped->nombre_completo)
@section('breadcrumb', 'Inicio / Huéspedes / Perfil')

@section('content')
<div class="hp-page-header guest-profile-header">
    <div><a href="{{ route('huespedes.index') }}" class="hp-back-link"><i class="bi bi-arrow-left"></i> Volver a huéspedes</a><div class="d-flex align-items-center gap-2"><h1 class="hp-pagetitle mb-0">{{ $huesped->nombre_completo }}</h1>@if($huesped->vip)<span class="badge bg-warning-subtle text-warning-emphasis"><i class="bi bi-gem"></i> VIP</span>@endif</div><p>{{ $huesped->documento_tipo }} {{ $huesped->documento_numero }} · {{ $huesped->nacionalidad }}</p></div>
    <div class="d-flex gap-2"><a href="{{ route('reservas.create',['huesped_id'=>$huesped->id]) }}" class="btn btn-primary"><i class="bi bi-calendar-plus me-1"></i> Nueva reserva</a><a href="{{ route('huespedes.edit',$huesped) }}" class="btn btn-outline-primary"><i class="bi bi-pencil me-1"></i> Editar perfil</a></div>
</div>

<section class="guest-profile-summary">
    <article class="guest-identity-card"><span class="guest-avatar">{{ mb_strtoupper(mb_substr($huesped->nombres,0,1).mb_substr($huesped->apellidos,0,1)) }}</span><div><strong>{{ $huesped->nombre_completo }}</strong><small>Huésped desde {{ $huesped->created_at->locale('es')->isoFormat('MMMM [de] YYYY') }}</small><span><i class="bi bi-telephone"></i> {{ $huesped->telefono ?: 'Sin teléfono' }} · <i class="bi bi-envelope"></i> {{ $huesped->email ?: 'Sin email' }}</span></div></article>
    <article><span><i class="bi bi-suitcase2"></i></span><div><strong>{{ $totalEstadias }}</strong><small>Estadías completadas</small></div></article>
    <article><span><i class="bi bi-moon-stars"></i></span><div><strong>{{ $totalNoches }}</strong><small>Noches reservadas</small></div></article>
    <article><span><i class="bi bi-people"></i></span><div><strong>{{ $acompanantes }}</strong><small>Acompañantes alojados</small></div></article>
    <article><span><i class="bi bi-cash-stack"></i></span><div><strong>S/ {{ number_format($gastoTotal,2) }}</strong><small>Valor histórico</small></div></article>
    <article class="{{ $saldoPendiente > 0 ? 'has-debt' : '' }}"><span><i class="bi bi-credit-card"></i></span><div><strong>S/ {{ number_format($saldoPendiente,2) }}</strong><small>Saldo pendiente</small></div></article>
</section>

<div class="row g-3">
    <div class="col-xl-8"><div class="card guest-history-card"><div class="card-header guest-history-header"><div><span class="guest-section-icon"><i class="bi bi-clock-history"></i></span><span><strong>Historial de estadías</strong><small>Reservas y consumos registrados</small></span></div><span class="guest-history-count">{{ $huesped->reservas->count() }} {{ $huesped->reservas->count() === 1 ? 'estadía' : 'estadías' }}</span></div><div class="table-responsive"><table class="table align-middle mb-0 guest-history-table"><thead><tr><th>Reserva</th><th>Habitación</th><th>Fechas</th><th>Estado</th><th>Pago</th><th class="text-end">Total</th></tr></thead><tbody>
        @forelse($huesped->reservas as $reserva)<tr><td data-label="Reserva"><a href="{{ route('reservas.show',$reserva) }}" class="guest-history-code">{{ $reserva->codigo }}</a></td><td data-label="Habitación"><a href="{{ route('habitaciones.show',$reserva->habitacion) }}" class="guest-history-room"><span><i class="bi bi-door-open"></i></span><b>Hab. {{ $reserva->habitacion->numero }}</b></a><small class="guest-history-muted">{{ $reserva->habitacion->tipo->nombre ?? '' }}</small></td><td data-label="Fechas"><span class="guest-history-dates"><i class="bi bi-calendar3"></i>{{ $reserva->fecha_checkin->format('d/m/Y') }}<small>{{ $reserva->noches }} noches · {{ $reserva->adultos + $reserva->ninos }} huéspedes</small></span></td><td data-label="Estado"><span class="guest-history-status is-{{ $reserva->estado }}"><i class="bi bi-circle-fill"></i>{{ ucfirst($reserva->estado) }}</span></td><td data-label="Pago">@if($reserva->factura)<a href="{{ route('facturacion.show',$reserva->factura) }}" class="guest-payment-status {{ $reserva->factura->saldo() > 0 ? 'is-pending' : 'is-paid' }}"><i class="bi bi-{{ $reserva->factura->saldo() > 0 ? 'clock' : 'check-circle' }}"></i>{{ $reserva->factura->saldo() > 0 ? 'Pendiente' : 'Pagado' }}</a>@else<span class="guest-payment-empty">Sin factura</span>@endif</td><td data-label="Total" class="text-end guest-history-total">S/ {{ number_format($reserva->totalCuenta(),2) }}</td></tr>@empty<tr><td colspan="6" class="text-center text-muted py-5">Este huésped todavía no tiene reservas.</td></tr>@endforelse
    </tbody></table></div></div></div>
    <div class="col-xl-4">
        <div class="card mb-3"><div class="card-header"><i class="bi bi-heart me-1"></i> Preferencias</div><div class="card-body"><p class="mb-0 small">{{ $huesped->preferencias ?: 'No se registraron preferencias de estadía.' }}</p></div></div>
        <div class="card mb-3"><div class="card-header"><i class="bi bi-person-vcard me-1"></i> Datos de contacto</div><div class="card-body guest-contact-list"><span><i class="bi bi-envelope"></i><strong>Email</strong><small>{{ $huesped->email ?: 'No registrado' }}</small></span><span><i class="bi bi-telephone"></i><strong>Teléfono</strong><small>{{ $huesped->telefono ?: 'No registrado' }}</small></span><span><i class="bi bi-geo-alt"></i><strong>Dirección</strong><small>{{ $huesped->direccion ?: 'No registrada' }}</small></span></div></div>
        <div class="card"><div class="card-header"><i class="bi bi-journal-text me-1"></i> Observaciones internas</div><div class="card-body"><p class="mb-0 small">{{ $huesped->notas ?: 'Sin observaciones.' }}</p></div></div>
    </div>
</div>
@endsection
