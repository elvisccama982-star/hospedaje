@extends('layouts.app')
@section('title', 'Resumen diario de boletas')
@section('breadcrumb', 'Inicio / Facturación / Resumen diario')

@section('content')
@php
    $totalPendientes = $boletas->count();
    $montoPendiente = (float) $boletas->sum('total');
    $enProceso = $resumenes->whereIn('estado', ['enviado', 'procesando'])->count();
    $aceptados = $resumenes->where('estado', 'aceptado')->count();
@endphp

<section class="sunat-summary-page">
    <div class="sunat-summary-hero">
        <div><span class="sunat-eyebrow"><i class="bi bi-cloud-check-fill"></i> Facturación electrónica</span><h1 class="hp-pagetitle">Resumen diario de boletas</h1><p>Envía las boletas pendientes a SUNAT en un solo resumen y controla su respuesta desde aquí.</p></div>
        <div class="sunat-hero-actions"><span class="sunat-connection {{ $config->habilitado && $config->driver === 'sunat' ? 'is-connected' : 'is-off' }}"><i class="bi bi-{{ $config->habilitado && $config->driver === 'sunat' ? 'check-circle-fill' : 'exclamation-circle-fill' }}"></i>{{ $config->habilitado && $config->driver === 'sunat' ? 'SUNAT habilitado' : 'SUNAT no configurado' }}</span><a href="{{ route('facturacion') }}" class="btn btn-light"><i class="bi bi-arrow-left me-1"></i> Facturación</a></div>
    </div>

    <div class="sunat-summary-kpis"><article><span class="is-gold"><i class="bi bi-receipt"></i></span><div><small>Pendientes de declarar</small><strong>{{ $totalPendientes }}</strong><em>Para {{ $fecha->format('d/m/Y') }}</em></div></article><article><span class="is-blue"><i class="bi bi-cash-stack"></i></span><div><small>Monto pendiente</small><strong>S/ {{ number_format($montoPendiente, 2) }}</strong><em>Boletas seleccionadas</em></div></article><article><span class="is-purple"><i class="bi bi-hourglass-split"></i></span><div><small>En proceso</small><strong>{{ $enProceso }}</strong><em>Esperando respuesta</em></div></article><article><span class="is-green"><i class="bi bi-patch-check-fill"></i></span><div><small>Aceptados</small><strong>{{ $aceptados }}</strong><em>Resúmenes confirmados</em></div></article></div>

    @if (! $config->habilitado || $config->driver !== 'sunat')
        <div class="sunat-config-alert"><span><i class="bi bi-exclamation-triangle-fill"></i></span><div><strong>La conexión con SUNAT no está activa</strong><small>Configura el entorno, credenciales y certificado antes de enviar resúmenes.</small></div>@if (auth()->user()->esAdmin())<a href="{{ route('facturacion.config') }}" class="btn btn-sm btn-outline-primary">Ir a configuración</a>@endif</div>
    @endif

    <div class="row g-3">
        <div class="col-xl-7"><div class="card sunat-summary-card h-100"><div class="card-header"><div><i class="bi bi-calendar2-check me-2"></i>Boletas pendientes de declarar</div><form method="GET" class="sunat-date-form"><label for="resumenFecha">Fecha</label><input id="resumenFecha" type="date" name="fecha" value="{{ $fecha->toDateString() }}" onchange="this.form.submit()"></form></div><div class="sunat-date-banner"><span><i class="bi bi-calendar-event"></i><strong>{{ $fecha->translatedFormat('l d \d\e F \d\e Y') }}</strong></span><small>{{ $totalPendientes ? 'Estas boletas se incluirán en el próximo resumen.' : 'No hay boletas pendientes para esta fecha.' }}</small></div><div class="table-responsive"><table class="table align-middle mb-0 sunat-table"><thead><tr><th>Comprobante</th><th>Huésped</th><th class="text-end">Total</th><th>Estado</th></tr></thead><tbody>
            @forelse ($boletas as $b)<tr><td><strong>{{ $b->comprobanteNumero() ?? $b->numero }}</strong><small>{{ $b->fecha?->format('d/m/Y') }}</small></td><td>{{ $b->reserva->huesped->nombre_completo ?? 'Consumidor final' }}</td><td class="text-end fw-semibold">S/ {{ number_format($b->total, 2) }}</td><td><span class="sunat-status is-pending"><i class="bi bi-clock"></i>{{ $b->sunatEstadoLabel() }}</span></td></tr>@empty<tr><td colspan="4"><div class="sunat-empty"><i class="bi bi-check2-circle"></i><strong>Todo declarado</strong><small>No hay boletas pendientes para la fecha seleccionada.</small></div></td></tr>@endforelse
        </tbody></table></div>@if ($boletas->isNotEmpty())<div class="sunat-action-footer"><div><strong>{{ $totalPendientes }}</strong> {{ $totalPendientes === 1 ? 'boleta' : 'boletas' }} · <strong>S/ {{ number_format($montoPendiente, 2) }}</strong></div><form method="POST" action="{{ route('facturacion.resumen.generar') }}" onsubmit="return confirm('¿Generar y enviar el resumen a SUNAT?')">@csrf<input type="hidden" name="fecha" value="{{ $fecha->toDateString() }}"><button class="btn btn-primary"><i class="bi bi-cloud-arrow-up me-1"></i> Generar y enviar</button></form></div>@endif</div></div>
        <div class="col-xl-5"><div class="card sunat-summary-card h-100"><div class="card-header"><div><i class="bi bi-collection me-2"></i>Historial de resúmenes</div><span class="sunat-count-chip">{{ $resumenes->count() }} recientes</span></div><div class="sunat-resumen-list">
            @forelse ($resumenes as $r)
                @php $clase = match ($r->estado) { 'aceptado' => 'accepted', 'rechazado' => 'rejected', 'procesando','enviado' => 'processing', default => 'created' }; @endphp
                <article class="sunat-resumen-item"><span class="sunat-resumen-icon is-{{ $clase }}"><i class="bi bi-{{ $clase === 'accepted' ? 'check-lg' : ($clase === 'rejected' ? 'x-lg' : ($clase === 'processing' ? 'arrow-repeat' : 'file-earmark')) }}"></i></span><div class="sunat-resumen-copy"><strong>{{ $r->identificador }}</strong><small>{{ $r->fecha_referencia->format('d/m/Y') }} · {{ $r->total_boletas }} boletas</small>@if ($r->ticket)<small>Ticket: {{ \Illuminate\Support\Str::limit($r->ticket, 18) }}</small>@endif</div><div class="sunat-resumen-actions"><span class="sunat-status is-{{ $clase }}">{{ $r->estadoLabel() }}</span>@if ($r->enProceso())<form method="POST" action="{{ route('facturacion.resumen.consultar', $r) }}">@csrf<button class="btn btn-sm btn-outline-primary" title="Consultar estado"><i class="bi bi-arrow-repeat"></i></button></form>@endif @if ($r->cdr_path)<a href="{{ route('facturacion.resumen.cdr', $r) }}" class="btn btn-sm btn-outline-secondary" title="Descargar CDR"><i class="bi bi-file-earmark-zip"></i></a>@endif</div></article>
            @empty<div class="sunat-empty"><i class="bi bi-inbox"></i><strong>Aún no hay resúmenes</strong><small>Los envíos realizados aparecerán aquí.</small></div>@endforelse
        </div></div></div>
    </div>
    <div class="sunat-help"><i class="bi bi-info-circle-fill"></i><div><strong>¿Cómo funciona?</strong><span>Selecciona la fecha, revisa las boletas pendientes y envía el resumen. SUNAT responde de forma asíncrona; usa <i class="bi bi-arrow-repeat"></i> para consultar el ticket y descarga el CDR cuando esté disponible.</span></div></div>
</section>
@endsection
