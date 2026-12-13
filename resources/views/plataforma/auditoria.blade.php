@extends('layouts.plataforma')
@section('title', 'Auditoría')

@section('content')
<section class="platform-companies-page">
    <div class="platform-hero">
        <div>
            <span class="platform-eyebrow"><i class="bi bi-shield-check"></i> Seguridad y control</span>
            <h1 class="hp-pagetitle mb-1">Auditoría de plataforma</h1>
            <p>Consulta las acciones realizadas por los superadministradores sobre las empresas.</p>
        </div>
        <div class="platform-hero-actions"><span class="platform-counter"><i class="bi bi-clock-history me-1"></i>{{ $logs->total() }} eventos</span><a href="{{ route('plataforma.empresas.index') }}" class="btn btn-light"><i class="bi bi-arrow-left me-1"></i> Empresas</a></div>
    </div>

    <div class="platform-command-strip"><span><i class="platform-activity-dot"></i><strong>Registro protegido</strong> · Los eventos no se eliminan desde esta vista.</span><span class="d-none d-md-inline">Últimos movimientos primero</span></div>

    <div class="platform-company-toolbar">
        <form method="GET" class="platform-company-filter" style="grid-template-columns:minmax(260px,1fr) auto">
            <label class="platform-search"><i class="bi bi-search"></i><input type="search" name="q" value="{{ request('q') }}" placeholder="Buscar por descripción..." autocomplete="off"></label>
            <button class="btn btn-primary"><i class="bi bi-search me-1"></i> Buscar</button>
        </form>
    </div>

    <div class="platform-company-table card">
        <div class="table-responsive">
            <table class="table align-middle mb-0 platform-audit-table">
                <thead><tr><th>Acción</th><th>Descripción</th><th>Responsable</th><th>Empresa</th><th>Fecha</th></tr></thead>
                <tbody>
                    @forelse ($logs as $log)
                        <tr>
                            <td><span class="platform-audit-action">{{ $log->action }}</span></td>
                            <td><span class="platform-audit-description">{{ $log->description }}</span><span class="platform-audit-meta">IP {{ $log->ip_address ?: 'no disponible' }}</span></td>
                            <td>{{ $log->actor?->name ?: 'Sistema' }}<span class="platform-audit-meta">{{ $log->actor?->email ?: '—' }}</span></td>
                            <td>{{ $log->subject?->nombre ?: 'Empresa #'.$log->subject_id }}</td>
                            <td class="text-muted">{{ optional($log->created_at)->format('d/m/Y H:i') }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="5"><div class="platform-empty-state"><i class="bi bi-shield-check"></i><strong>Aún no hay eventos de plataforma</strong><small>Las próximas acciones del superadmin aparecerán aquí.</small></div></td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
    <div class="platform-pagination">{{ $logs->links() }}</div>
</section>
@endsection
