@extends('layouts.app')
@section('title', 'Dashboard')
@section('breadcrumb', 'Inicio / Dashboard')
@section('body-class', 'hp-dashboard-page')

@php
    $nombre = \Illuminate\Support\Str::of(auth()->user()->name)->explode(' ')->first();
    $iniciales = fn ($texto) => \Illuminate\Support\Str::of($texto)->explode(' ')->filter()->take(2)->map(fn ($p) => mb_strtoupper(mb_substr($p, 0, 1)))->implode('');
    $tonosAvatar = ['violet', 'pink', 'green', 'blue', 'amber'];
    $tonoDe = fn ($texto) => $tonosAvatar[abs(crc32((string) $texto)) % count($tonosAvatar)];
    $totalEstados = max(1, array_sum($habEstadoData));
@endphp

@section('content')
<div class="pd">

    {{-- Saludo --}}
    <header class="pd-head">
        <div>
            <h1>{{ $saludo }}, {{ $nombre }} <span aria-hidden="true">👋</span></h1>
            <p>Esto es lo que está pasando hoy en <strong>{{ auth()->user()->empresa?->nombre ?? 'tu hotel' }}</strong>.</p>
        </div>
        <div class="pd-head-actions">
            <span class="pd-date"><i class="bi bi-calendar3"></i> {{ ucfirst(now()->locale('es')->isoFormat('ddd, D MMM YYYY')) }}</span>
            <a href="{{ route('reservas.create') }}" class="pd-btn-grad"><i class="bi bi-plus-lg"></i> Nueva reserva</a>
        </div>
    </header>

    @if ($onbHechos < $onbTotal)
        <section class="pd-card pd-onboarding">
            <div class="pd-onboarding-head">
                <span class="pd-ico is-violet"><i class="bi bi-rocket-takeoff"></i></span>
                <div><h2>Primeros pasos</h2><p>Completa lo básico para operar sin fricción.</p></div>
                <strong>{{ $onbHechos }}/{{ $onbTotal }}</strong>
            </div>
            <div class="pd-bar"><span style="width:{{ round($onbHechos / $onbTotal * 100) }}%"></span></div>
            <div class="pd-onboarding-list">
                @foreach ($onboarding as $paso)
                    <a @if(! $paso['done'] && $paso['url']) href="{{ $paso['url'] }}" @endif class="{{ $paso['done'] ? 'is-done' : '' }}">
                        <i class="bi bi-{{ $paso['done'] ? 'check-circle-fill' : ($paso['icon'] ?? 'circle') }}"></i> {{ $paso['t'] }}
                    </a>
                @endforeach
            </div>
        </section>
    @endif

    {{-- Indicadores --}}
    <section class="pd-stats">
        @foreach ($stats as $s)
            <a href="{{ $s['url'] }}" class="pd-card pd-stat">
                <span class="pd-ico is-{{ $s['tono'] }}"><i class="bi bi-{{ $s['icono'] }}"></i></span>
                <div>
                    <small>{{ $s['label'] }}</small>
                    <strong>{{ $s['valor'] }}</strong>
                    <em>
                        @if (! is_null($s['trend']))
                            <b class="{{ $s['trend'] >= 0 ? 'is-up' : 'is-down' }}"><i class="bi bi-arrow-{{ $s['trend'] >= 0 ? 'up' : 'down' }}"></i> {{ abs($s['trend']) }}%</b>
                        @endif
                        {{ $s['detalle'] }}
                    </em>
                </div>
            </a>
        @endforeach
    </section>

    {{-- Analítica + calendario --}}
    <section class="pd-grid pd-grid-main">
        <article class="pd-card">
            <header class="pd-card-head">
                <div><h2>Analítica de reservas</h2><p>Reservas creadas y estadías completadas · últimos 6 meses</p></div>
                <div class="pd-legend">
                    <span><i class="is-pink"></i> Completadas</span>
                    <span><i class="is-violet"></i> Creadas</span>
                </div>
            </header>
            <div class="pd-chart" style="height:250px"><canvas id="pdAnalitica"></canvas></div>
        </article>

        <article class="pd-card pd-calendar">
            @php
                $inicioGrid = $calMes->copy()->startOfWeek(\Carbon\Carbon::MONDAY);
                $mesPrev = $calMes->copy()->subMonth()->format('Y-m');
                $mesNext = $calMes->copy()->addMonth()->format('Y-m');
                $celdas = (int) ceil(($inicioGrid->diffInDays($calMes) + $calMes->daysInMonth) / 7) * 7;
            @endphp
            <header class="pd-card-head">
                <div><h2>Calendario</h2><p>Puntos = llegadas del día</p></div>
                <a href="{{ route('calendario') }}" class="pd-link">Ver todo <i class="bi bi-arrow-right"></i></a>
            </header>
            <div class="pd-cal-nav">
                <a href="{{ route('dashboard', ['mes' => $mesPrev]) }}" aria-label="Mes anterior"><i class="bi bi-chevron-left"></i></a>
                <strong>{{ ucfirst($calMes->locale('es')->isoFormat('MMMM YYYY')) }}</strong>
                <a href="{{ route('dashboard', ['mes' => $mesNext]) }}" aria-label="Mes siguiente"><i class="bi bi-chevron-right"></i></a>
            </div>
            <div class="pd-cal-grid">
                @foreach (['Lu','Ma','Mi','Ju','Vi','Sá','Do'] as $d)<span class="pd-cal-wd">{{ $d }}</span>@endforeach
                @for ($i = 0; $i < $celdas; $i++)
                    @php
                        $dia = $inicioGrid->copy()->addDays($i);
                        $enMes = $dia->month === $calMes->month;
                        $llegadas = $enMes ? ($llegadasPorDia[$dia->day] ?? 0) : 0;
                    @endphp
                    <span class="pd-cal-day {{ $enMes ? '' : 'is-out' }} {{ $dia->isToday() ? 'is-today' : '' }}" @if($llegadas) title="{{ $llegadas }} llegada{{ $llegadas === 1 ? '' : 's' }}" @endif>
                        {{ $dia->day }}@if($llegadas)<i></i>@endif
                    </span>
                @endfor
            </div>
        </article>
    </section>

    {{-- Ocupación por tipo + estado de habitaciones --}}
    <section class="pd-grid pd-grid-half">
        <article class="pd-card">
            <header class="pd-card-head">
                <div><h2>Ocupación por tipo</h2><p>Habitaciones ocupadas ahora</p></div>
                <a href="{{ route('habitaciones.index') }}" class="pd-link">Ver todo <i class="bi bi-arrow-right"></i></a>
            </header>
            <div class="pd-progress-list">
                @forelse ($ocupacionTipos as $t)
                    <div class="pd-progress-row">
                        <span class="pd-ico is-sm is-{{ $tonoDe($t['nombre']) }}"><i class="bi bi-door-closed"></i></span>
                        <div class="pd-progress-name"><strong>{{ $t['nombre'] }}</strong><small>{{ $t['ocupadas'] }}/{{ $t['total'] }} hab.</small></div>
                        <div class="pd-bar is-{{ $t['estado'][1] }}"><span style="width:{{ max(3, $t['pct']) }}%"></span></div>
                        <b>{{ $t['pct'] }}%</b>
                        <span class="pd-pill is-{{ $t['estado'][1] }}">{{ $t['estado'][0] }}</span>
                    </div>
                @empty
                    <div class="pd-empty"><i class="bi bi-door-closed"></i><span>Aún no hay habitaciones registradas.</span></div>
                @endforelse
            </div>
        </article>

        <article class="pd-card">
            <header class="pd-card-head">
                <div><h2>Estado de habitaciones</h2><p>Distribución actual de {{ $totalHab }} habitaciones</p></div>
            </header>
            <div class="pd-donut-wrap">
                <div class="pd-donut">
                    <canvas id="pdDonut"></canvas>
                    <div class="pd-donut-center"><strong>{{ $ocupacionPct }}%</strong><small>Ocupación</small></div>
                </div>
                <ul class="pd-donut-legend">
                    @foreach ($habEstadoLabels as $i => $label)
                        <li><i style="background:{{ ['#22c55e', '#ec4899', '#f59e0b', '#8b5cf6'][$i] }}"></i><span>{{ $label }}</span><b>{{ round($habEstadoData[$i] / $totalEstados * 100) }}%</b></li>
                    @endforeach
                </ul>
            </div>
        </article>
    </section>

    {{-- Actividad + equipo --}}
    <section class="pd-grid pd-grid-half">
        <article class="pd-card">
            <header class="pd-card-head">
                <div><h2>Actividad reciente</h2><p>Reservas, pagos y consumos</p></div>
                <a href="{{ route('reservas.index') }}" class="pd-link">Ver todo <i class="bi bi-arrow-right"></i></a>
            </header>
            <ul class="pd-activity">
                @forelse ($actividad as $a)
                    <li>
                        <span class="pd-ico is-sm is-{{ $a['tono'] }}"><i class="bi bi-{{ $a['icono'] }}"></i></span>
                        <span class="pd-avatar is-{{ $tonoDe($a['quien']) }}">{{ $iniciales($a['quien']) }}</span>
                        <div><strong>{{ $a['quien'] }}</strong><small>{{ $a['texto'] }}</small></div>
                        <time datetime="{{ $a['cuando']->toIso8601String() }}">{{ $a['cuando']->locale('es')->diffForHumans(null, true, true) }}</time>
                    </li>
                @empty
                    <li class="pd-empty"><i class="bi bi-clock-history"></i><span>Todavía no hay actividad.</span></li>
                @endforelse
            </ul>
        </article>

        <article class="pd-card">
            <header class="pd-card-head">
                <div><h2>Equipo del hotel</h2><p>{{ $equipo->count() }} miembro{{ $equipo->count() === 1 ? '' : 's' }} activo{{ $equipo->count() === 1 ? '' : 's' }}</p></div>
                @if (auth()->user()->esAdmin())<a href="{{ route('usuarios.index') }}" class="pd-link">Gestionar <i class="bi bi-arrow-right"></i></a>@endif
            </header>
            <div class="pd-team">
                @foreach ($equipo->take(6) as $m)
                    <span class="pd-avatar is-lg is-{{ $tonoDe($m->name) }}" title="{{ $m->name }} · {{ ucfirst($m->rol) }}">{{ $iniciales($m->name) }}</span>
                @endforeach
                @if (auth()->user()->esAdmin())
                    <a href="{{ route('usuarios.create') }}" class="pd-avatar is-lg is-add" title="Invitar miembro" aria-label="Invitar miembro"><i class="bi bi-plus-lg"></i></a>
                @endif
            </div>
            @if ($ultimaOpinion)
                @php $autor = $ultimaOpinion->reserva?->huesped?->nombre_completo ?? 'Huésped'; @endphp
                <div class="pd-quote">
                    <span class="pd-avatar is-{{ $tonoDe($autor) }}">{{ $iniciales($autor) }}</span>
                    <div>
                        <header><strong>{{ $autor }}</strong><span class="pd-stars">{{ str_repeat('★', (int) $ultimaOpinion->calificacion) }}<i>{{ str_repeat('★', max(0, 5 - (int) $ultimaOpinion->calificacion)) }}</i></span><time>{{ $ultimaOpinion->created_at?->locale('es')->diffForHumans(null, true, true) }}</time></header>
                        <p>{{ \Illuminate\Support\Str::limit($ultimaOpinion->comentario, 140) }}</p>
                    </div>
                </div>
            @else
                <div class="pd-quote is-empty"><i class="bi bi-chat-heart"></i><p>Aquí verás la última opinión que dejen tus huéspedes en la encuesta.</p></div>
            @endif
        </article>
    </section>

    {{-- Operación de hoy (acciones de recepción) --}}
    <section class="pd-card pd-ops">
        <header class="pd-card-head">
            <div><h2>Operación de hoy</h2><p>Llegadas, salidas y cobros que requieren seguimiento</p></div>
            <span class="pd-pill is-violet">{{ $alertasOperacion }} acciones</span>
        </header>
        <div class="pd-ops-cols">
            <div>
                <h3><i class="bi bi-box-arrow-in-right"></i> Llegadas</h3>
                @forelse($llegadasOperativas as $reserva)
                    <div class="pd-ops-row"><span class="pd-room">{{ $reserva->habitacion->numero }}</span><a href="{{ route('reservas.show',$reserva) }}"><strong>{{ $reserva->huesped->nombre_completo }}</strong><small>{{ $reserva->codigo }} · {{ ucfirst($reserva->estado) }}</small></a>@if(auth()->user()->puede('reservas.gestionar'))<form method="POST" action="{{ route('reservas.estado',$reserva) }}">@csrf @method('PATCH')<input type="hidden" name="estado" value="checkin"><button class="btn btn-success btn-sm">Check-in</button></form>@endif</div>
                @empty
                    <div class="pd-empty is-sm"><i class="bi bi-check2-circle"></i><span>Sin llegadas pendientes hoy.</span></div>
                @endforelse
            </div>
            <div>
                <h3><i class="bi bi-box-arrow-right"></i> Salidas</h3>
                @forelse($salidasOperativas as $reserva)
                    <div class="pd-ops-row"><span class="pd-room is-blue">{{ $reserva->habitacion->numero }}</span><a href="{{ route('reservas.show',$reserva) }}"><strong>{{ $reserva->huesped->nombre_completo }}</strong><small>{{ $reserva->codigo }} · Saldo S/ {{ number_format($reserva->factura?->saldo() ?? 0,2) }}</small></a>@if(auth()->user()->puede('reservas.gestionar'))<form method="POST" action="{{ route('reservas.estado',$reserva) }}" onsubmit="return confirm('¿Confirmar check-out de {{ $reserva->codigo }}?')">@csrf @method('PATCH')<input type="hidden" name="estado" value="checkout"><button class="btn btn-info text-white btn-sm">Check-out</button></form>@endif</div>
                @empty
                    <div class="pd-empty is-sm"><i class="bi bi-check2-circle"></i><span>Sin salidas pendientes hoy.</span></div>
                @endforelse
            </div>
            <div>
                <h3><i class="bi bi-credit-card"></i> Cobros pendientes <a href="{{ route('facturacion') }}" class="pd-link ms-auto">Ver {{ $facturasPendientes }}</a></h3>
                @forelse($pagosOperativos->take(4) as $factura)
                    <a href="{{ route('facturacion.show',$factura) }}" class="pd-ops-row"><span class="pd-room is-amber"><i class="bi bi-currency-dollar"></i></span><span><strong>S/ {{ number_format($factura->saldo(),2) }}</strong><small>{{ $factura->reserva?->huesped?->nombre_completo ?? 'Sin huésped' }} · {{ $factura->numero }}</small></span><i class="bi bi-chevron-right"></i></a>
                @empty
                    <div class="pd-empty is-sm"><i class="bi bi-check2-circle"></i><span>No hay cobros pendientes.</span></div>
                @endforelse
            </div>
        </div>
    </section>
</div>
@endsection

@push('styles')
<link href="{{ asset('css/dashboard-v2.css') }}?v=1" rel="stylesheet">
@endpush

@push('scripts')
<script>
(() => {
    const css = (name, fallback) => (getComputedStyle(document.documentElement).getPropertyValue(name).trim() || fallback);
    const grid = css('--hp-chart-grid', 'rgba(100,116,139,.15)');
    const muted = css('--hp-muted', '#8a94a6');

    const analitica = document.getElementById('pdAnalitica');
    if (analitica) {
        const ctx = analitica.getContext('2d');
        const fill = (rgb) => { const g = ctx.createLinearGradient(0, 0, 0, 250); g.addColorStop(0, `rgba(${rgb},.28)`); g.addColorStop(1, `rgba(${rgb},0)`); return g; };
        new Chart(analitica, {
            type: 'line',
            data: {
                labels: @json($labels6),
                datasets: [
                    { label: 'Completadas', data: @json($serieCompletadas), borderColor: '#ec4899', backgroundColor: fill('236,72,153'), fill: true, tension: .42, borderWidth: 2.5, pointRadius: 3, pointBackgroundColor: '#fff', pointBorderColor: '#ec4899', pointBorderWidth: 2 },
                    { label: 'Creadas', data: @json($serieCreadas), borderColor: '#8b5cf6', backgroundColor: fill('139,92,246'), fill: true, tension: .42, borderWidth: 2.5, pointRadius: 3, pointBackgroundColor: '#fff', pointBorderColor: '#8b5cf6', pointBorderWidth: 2 },
                ],
            },
            options: {
                responsive: true, maintainAspectRatio: false, interaction: { mode: 'index', intersect: false },
                plugins: { legend: { display: false }, tooltip: { backgroundColor: '#fff', titleColor: '#1f2937', bodyColor: '#4b5563', borderColor: 'rgba(139,92,246,.25)', borderWidth: 1, padding: 10, boxPadding: 4, usePointStyle: true } },
                scales: {
                    x: { grid: { display: false }, ticks: { color: muted } },
                    y: { beginAtZero: true, grid: { color: grid }, border: { display: false }, ticks: { color: muted, precision: 0 } },
                },
            },
        });
    }

    const donut = document.getElementById('pdDonut');
    if (donut) {
        const data = @json($habEstadoData);
        const vacio = data.reduce((a, b) => a + b, 0) === 0;
        new Chart(donut, {
            type: 'doughnut',
            data: { labels: @json($habEstadoLabels), datasets: [{ data: vacio ? [1] : data, backgroundColor: vacio ? [grid] : ['#22c55e', '#ec4899', '#f59e0b', '#8b5cf6'], borderWidth: 0, borderRadius: 6, spacing: 3 }] },
            options: { responsive: true, maintainAspectRatio: false, cutout: '72%', plugins: { legend: { display: false }, tooltip: { enabled: !vacio, callbacks: { label: c => ` ${c.label}: ${c.parsed} hab.` } } } },
        });
    }
})();
</script>
@endpush
