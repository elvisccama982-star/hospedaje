@extends('layouts.app')

@section('title', 'Medallia')
@section('breadcrumb', 'Inicio / Medallia')

@php
    $periodoTexto = $desde->format('d/m/Y').' al '.$hasta->format('d/m/Y');
    $presets = [
        ['label' => '7 días', 'from' => now()->subDays(6), 'to' => now()],
        ['label' => '30 días', 'from' => now()->subDays(29), 'to' => now()],
        ['label' => 'Mes actual', 'from' => now()->startOfMonth(), 'to' => now()->endOfMonth()],
    ];
@endphp

@section('content')
<div class="medallia-page">
    <header class="hp-page-header medallia-page-header">
        <div>
            <span class="medallia-eyebrow"><i class="bi bi-chat-heart-fill"></i> Experiencia del huésped</span>
            <h1 class="hp-pagetitle">Medallia</h1>
            <p>Escucha a tus huéspedes y convierte sus opiniones en mejores estadías.</p>
        </div>
        <a href="{{ route('reportes', request()->only('desde', 'hasta')) }}" class="btn btn-light medallia-report-link">
            <i class="bi bi-bar-chart-line"></i> Ver reportes
        </a>
    </header>

    <section class="medallia-toolbar" aria-label="Filtros de opiniones">
        <form method="GET" class="medallia-date-form">
            <label><span>Desde</span><input type="date" name="desde" value="{{ $desde->format('Y-m-d') }}" class="form-control"></label>
            <label><span>Hasta</span><input type="date" name="hasta" value="{{ $hasta->format('Y-m-d') }}" class="form-control"></label>
            <button class="btn btn-primary"><i class="bi bi-funnel"></i> Aplicar periodo</button>
        </form>
        <nav class="medallia-presets" aria-label="Periodos rápidos">
            @foreach ($presets as $preset)
                <a href="{{ route('medallia', ['desde' => $preset['from']->format('Y-m-d'), 'hasta' => $preset['to']->format('Y-m-d')]) }}">
                    <i class="bi bi-calendar-range"></i> {{ $preset['label'] }}
                </a>
            @endforeach
        </nav>
    </section>

    <section class="medallia-kpis">
        <article class="medallia-kpi medallia-kpi-rating">
            <span><i class="bi bi-star-fill"></i></span>
            <div><small>Calificación promedio</small><strong>{{ $totalOpiniones ? number_format($promedioCalificacion, 1) : '—' }}</strong><em>{{ $totalOpiniones ? 'sobre 5 estrellas' : 'Sin calificaciones todavía' }}</em></div>
        </article>
        <article class="medallia-kpi">
            <span><i class="bi bi-chat-square-heart-fill"></i></span>
            <div><small>Opiniones recibidas</small><strong>{{ $totalOpiniones }}</strong><em>En el periodo seleccionado</em></div>
        </article>
        <article class="medallia-kpi">
            <span><i class="bi bi-pencil-square"></i></span>
            <div><small>Con comentario</small><strong>{{ $conComentario }}</strong><em>Reseñas con texto escrito</em></div>
        </article>
    </section>

    <section class="medallia-review-card">
        <header class="medallia-section-head">
            <div>
                <span class="medallia-section-eyebrow"><i class="bi bi-stars"></i> Comentarios de huéspedes</span>
                <h2>Lo que opinan tus huéspedes</h2>
                <p>Opiniones registradas del {{ $periodoTexto }}.</p>
            </div>
            <span class="medallia-count"><i class="bi bi-chat-left-text"></i> {{ $totalOpiniones }} resultado{{ $totalOpiniones === 1 ? '' : 's' }}</span>
        </header>

        <div class="medallia-review-list">
            @forelse ($opiniones as $opinion)
                @php
                    $huesped = $opinion->reserva?->huesped;
                    $habitacion = $opinion->reserva?->habitacion;
                    $calificacion = (int) $opinion->calificacion;
                    $iniciales = collect(explode(' ', trim($huesped?->nombre_completo ?? 'Huésped')))->filter()->map(fn ($parte) => mb_strtoupper(mb_substr($parte, 0, 1)))->take(2)->implode('');
                @endphp
                <article class="medallia-review">
                    <div class="medallia-review-avatar">{{ $iniciales ?: 'H' }}</div>
                    <div class="medallia-review-body">
                        <div class="medallia-review-head">
                            <div><strong>{{ $huesped?->nombre_completo ?: 'Huésped' }}</strong><small><i class="bi bi-door-open"></i> Habitación {{ $habitacion?->numero ?? '—' }} <b>·</b> <i class="bi bi-calendar3"></i> {{ $opinion->created_at?->format('d/m/Y') ?? 'Sin fecha' }}</small></div>
                            <div class="medallia-stars" aria-label="{{ $calificacion }} de 5 estrellas">
                                @for ($star = 1; $star <= 5; $star++)
                                    <i class="bi {{ $star <= $calificacion ? 'bi-star-fill is-on' : 'bi-star' }}"></i>
                                @endfor
                                <b>{{ $calificacion }}/5</b>
                            </div>
                        </div>
                        <p>{{ $opinion->comentario ?: 'El huésped no dejó un comentario escrito.' }}</p>
                    </div>
                </article>
            @empty
                <div class="medallia-empty">
                    <span><i class="bi bi-chat-heart"></i></span>
                    <strong>Aún no hay opiniones en este periodo</strong>
                    <small>Cuando un huésped califique su estadía desde el portal web, su comentario aparecerá aquí.</small>
                </div>
            @endforelse
        </div>
    </section>
</div>
@endsection
