@extends('layouts.marketing')
@section('title', 'Planes y precios | Hospedaje Pro')
@section('content')
<main class="marketing-main">
    <section class="marketing-hero marketing-hero-compact"><span class="m-eyebrow"><i class="bi bi-stars"></i> Planes simples</span><h1>Elige el ritmo de crecimiento de tu hospedaje.</h1><p>Comienza con lo esencial y escala cuando tu operación lo necesite. Todos los planes incluyen una prueba gratuita.</p></section>
    <section class="m-pricing marketing-pricing"><div class="m-section"><div class="m-price-grid">
        @foreach($planes as $plan)
            <article class="m-price {{ $plan->slug === 'pro' ? 'feat' : '' }}">
                @if($plan->slug === 'pro')<span class="tag">MÁS POPULAR</span>@endif
                <h3>{{ $plan->nombre }}</h3>
                <div class="amt">@if($plan->precio_mensual > 0)S/ {{ number_format($plan->precio_mensual,0) }}<small>/mes</small>@else Gratis @endif</div>
                <p class="marketing-price-copy">Para {{ $plan->slug === 'free' ? 'comenzar sin complicaciones' : ($plan->slug === 'pro' ? 'equipos que quieren crecer' : 'operaciones más exigentes') }}.</p>
                <ul><li><i class="bi bi-check-circle-fill"></i> {{ $plan->limiteHabitaciones() }} habitaciones</li><li><i class="bi bi-check-circle-fill"></i> {{ $plan->limiteUsuarios() }} usuarios</li><li><i class="bi bi-{{ $plan->permite_reportes ? 'check-circle-fill' : 'dash-circle text-muted' }}"></i> Reportes y exportación</li><li><i class="bi bi-{{ $plan->permite_temporadas ? 'check-circle-fill' : 'dash-circle text-muted' }}"></i> Tarifas de temporada</li></ul>
                <a href="{{ route('registro', ['plan' => $plan->slug]) }}" class="m-btn {{ $plan->slug === 'pro' ? 'm-btn-gold' : 'm-btn-brand' }}" style="width:100%">Elegir {{ $plan->nombre }}</a>
            </article>
        @endforeach
    </div></div></section>
    <section class="marketing-faq-note"><i class="bi bi-shield-check"></i><div><strong>¿Todavía tienes dudas?</strong><p>Puedes comenzar sin tarjeta, probar el sistema y cambiar de plan cuando tu hospedaje crezca.</p></div><a href="{{ route('landing') }}#preguntas">Preguntas frecuentes <i class="bi bi-arrow-right"></i></a></section>
</main>
@endsection
