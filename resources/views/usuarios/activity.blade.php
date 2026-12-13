@extends('layouts.app')
@section('title', 'Actividad del equipo')
@section('breadcrumb', 'Inicio / Usuarios / Actividad')

@section('content')
<div class="hp-page-header user-activity-header"><div><a href="{{ route('usuarios.index') }}" class="hp-back-link"><i class="bi bi-arrow-left"></i> Volver a usuarios</a><h1 class="hp-pagetitle">Historial de actividad</h1><p>Registro de accesos y cambios administrativos realizados por el equipo.</p></div><span class="hp-page-chip"><i class="bi bi-shield-check"></i> Auditoría protegida</span></div>
<form method="GET" class="user-activity-filters"><select name="user" class="form-select"><option value="">Todo el equipo</option>@foreach($users as $user)<option value="{{ $user->id }}" @selected((string)request('user')===(string)$user->id)>{{ $user->name }}</option>@endforeach</select><select name="action" class="form-select"><option value="">Todas las acciones</option><option value="auth" @selected(request('action')==='auth')>Accesos</option><option value="users" @selected(request('action')==='users')>Usuarios</option><option value="security" @selected(request('action')==='security')>Seguridad</option></select><input type="date" name="date" value="{{ request('date') }}" class="form-control"><button class="btn btn-primary"><i class="bi bi-funnel"></i> Filtrar</button>@if(request()->hasAny(['user','action','date']))<a href="{{ route('usuarios.activity') }}" class="btn btn-light"><i class="bi bi-x-lg"></i></a>@endif</form>
<section class="user-activity-timeline">
@forelse($logs as $log)
    @php $tone = str_starts_with($log->action,'auth') ? 'success' : (str_contains($log->action,'deleted') || str_contains($log->action,'disabled') ? 'danger' : (str_starts_with($log->action,'security') ? 'warning' : 'primary')); @endphp
    <article><span class="user-activity-icon is-{{ $tone }}"><i class="bi bi-{{ str_starts_with($log->action,'auth') ? 'box-arrow-in-right' : (str_starts_with($log->action,'security') ? 'shield-lock' : 'person-gear') }}"></i></span><div><div class="user-activity-title"><strong>{{ $log->description }}</strong><time datetime="{{ $log->created_at->toIso8601String() }}">{{ $log->created_at->diffForHumans() }}</time></div><p>{{ $log->actor?->name ?? 'Sistema' }} · {{ $log->ip_address ?: 'IP no disponible' }}</p><code>{{ $log->action }}</code></div></article>
@empty
    <div class="user-empty-state"><span><i class="bi bi-clock-history"></i></span><h2>Sin actividad registrada</h2><p>Las acciones nuevas del equipo aparecerán aquí.</p></div>
@endforelse
</section>
<div class="mt-3">{{ $logs->links() }}</div>
@endsection
