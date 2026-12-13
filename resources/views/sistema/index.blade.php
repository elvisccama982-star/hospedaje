@extends('layouts.app')
@section('title', 'Backup & Sistema')
@section('breadcrumb', 'Inicio / Backup & Sistema')

@section('content')
<section class="system-page">
    <div class="system-hero">
        <div><span class="system-eyebrow"><i class="bi bi-shield-check"></i> Administración técnica</span><h1 class="hp-pagetitle">Backup &amp; Sistema</h1><p>Protege la información de tu hospedaje y revisa el estado técnico de la plataforma.</p></div>
        <div class="system-health"><i class="bi bi-check-circle-fill"></i><div><strong>Sistema operativo</strong><small>Todos los servicios disponibles</small></div></div>
    </div>

    <div class="system-stat-grid">
        <article><span class="is-blue"><i class="bi bi-people-fill"></i></span><div><small>Usuarios</small><strong>{{ number_format($conteos['Usuarios']) }}</strong></div></article>
        <article><span class="is-teal"><i class="bi bi-door-open-fill"></i></span><div><small>Habitaciones</small><strong>{{ number_format($conteos['Habitaciones']) }}</strong></div></article>
        <article><span class="is-purple"><i class="bi bi-person-vcard-fill"></i></span><div><small>Huéspedes</small><strong>{{ number_format($conteos['Huéspedes']) }}</strong></div></article>
        <article><span class="is-gold"><i class="bi bi-journal-check"></i></span><div><small>Reservas</small><strong>{{ number_format($conteos['Reservas']) }}</strong></div></article>
        <article><span class="is-red"><i class="bi bi-receipt"></i></span><div><small>Facturas</small><strong>{{ number_format($conteos['Facturas']) }}</strong></div></article>
    </div>

    <div class="row g-3">
        <div class="col-xl-7">
            <div class="system-backup-card">
                <div class="system-backup-icon"><i class="bi bi-cloud-arrow-down-fill"></i></div>
                <div class="system-backup-copy"><span class="system-eyebrow">Copia completa</span><h2>Respalda tu base de datos</h2><p>Descarga un archivo SQL con la estructura y todos los datos actuales. El respaldo se genera en el momento y no modifica tu información.</p><div class="system-backup-meta"><span><i class="bi bi-filetype-sql"></i> Formato SQL</span><span><i class="bi bi-database"></i> {{ $info['base_datos'] }}</span><span><i class="bi bi-lock-fill"></i> Descarga segura</span></div><a href="{{ route('sistema.backup') }}" class="btn btn-light system-backup-button" data-backup-download data-turbo="false"><i class="bi bi-download me-2"></i> Descargar respaldo</a></div>
            </div>
        </div>
        <div class="col-xl-5">
            <div class="card system-card h-100"><div class="card-header"><div><i class="bi bi-tools me-2"></i>Mantenimiento</div><span class="system-chip"><i class="bi bi-lightning-charge-fill"></i> Acción rápida</span></div><div class="card-body system-maintenance-body"><div class="system-maintenance-icon"><i class="bi bi-arrow-repeat"></i></div><div><h3>Limpiar caché</h3><p>Actualiza configuración, rutas y vistas después de realizar cambios en el sistema.</p></div><form method="POST" action="{{ route('sistema.cache') }}" data-cache-form>@csrf<button class="btn btn-outline-primary"><i class="bi bi-trash3 me-1"></i> Limpiar caché</button></form></div></div>
        </div>
    </div>

    <div class="row g-3">
        <div class="col-lg-7"><div class="card system-card h-100"><div class="card-header"><div><i class="bi bi-info-circle me-2"></i>Información del entorno</div><span class="system-chip">{{ ucfirst($info['entorno']) }}</span></div><div class="card-body"><div class="system-info-grid"><div><small>PHP</small><strong>{{ $info['php'] }}</strong></div><div><small>Laravel</small><strong>{{ $info['laravel'] }}</strong></div><div><small>Base de datos</small><strong>{{ $info['base_datos'] }}</strong></div><div><small>Servidor</small><strong>{{ $info['host'] }}</strong></div></div></div></div></div>
        <div class="col-lg-5"><div class="card system-card h-100"><div class="card-header"><div><i class="bi bi-shield-lock me-2"></i>Recomendaciones</div></div><div class="card-body system-tips"><p><i class="bi bi-check2-circle"></i> Realiza respaldos antes de cambios importantes.</p><p><i class="bi bi-check2-circle"></i> Guarda el archivo fuera del servidor.</p><p><i class="bi bi-check2-circle"></i> Verifica periódicamente que puedas restaurarlo.</p></div></div></div>
    </div>

    <div class="card system-card system-history-card"><div class="card-header"><div><i class="bi bi-clock-history me-2"></i>Historial de respaldos</div><span class="system-chip">{{ $backups->total() }} registrados</span></div><div class="table-responsive"><table class="table align-middle mb-0 system-history-table"><thead><tr><th>Archivo</th><th>Fecha</th><th>Generado por</th><th>Tamaño</th><th class="text-end">Acciones</th></tr></thead><tbody>
        @forelse ($backups as $backup)
            <tr><td><div class="system-file-cell"><span><i class="bi bi-filetype-sql"></i></span><div><strong>{{ $backup->nombre }}</strong><small><i class="bi bi-check-circle-fill me-1"></i>{{ ucfirst($backup->estado) }}</small></div></div></td><td>{{ $backup->created_at->format('d/m/Y H:i') }}</td><td>{{ $backup->usuario?->name ?? 'Sistema' }}</td><td>{{ $backup->tamano_legible }}</td><td class="text-end"><div class="system-history-actions"><a href="{{ route('sistema.backup.descargar', $backup) }}" class="btn btn-sm btn-outline-primary" title="Descargar"><i class="bi bi-download"></i></a><form method="POST" action="{{ route('sistema.backup.eliminar', $backup) }}" onsubmit="return confirm('¿Eliminar este respaldo? El archivo no podrá recuperarse.')">@csrf @method('DELETE')<button class="btn btn-sm btn-outline-danger" title="Eliminar"><i class="bi bi-trash3"></i></button></form></div></td></tr>
        @empty
            <tr><td colspan="5"><div class="system-empty-history"><i class="bi bi-archive"></i><strong>Aún no hay respaldos registrados</strong><small>El primer respaldo aparecerá aquí después de generarlo.</small></div></td></tr>
        @endforelse
    </tbody></table></div>@if ($backups->hasPages())<div class="system-history-footer">{{ $backups->links() }}</div>@endif</div>
</section>
@endsection

@push('scripts')
<script>
document.querySelector('[data-backup-download]')?.addEventListener('click', event => {
    const button = event.currentTarget;
    button.classList.add('disabled');
    button.innerHTML = '<span class="spinner-border spinner-border-sm me-2"></span> Generando respaldo…';
});
document.querySelector('[data-cache-form]')?.addEventListener('submit', event => {
    const button = event.currentTarget.querySelector('button');
    button.disabled = true;
    button.innerHTML = '<span class="spinner-border spinner-border-sm me-1"></span> Limpiando…';
});
</script>
@endpush
