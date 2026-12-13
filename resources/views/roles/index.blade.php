@extends('layouts.app')
@section('title', 'Roles y permisos')
@section('breadcrumb', 'Inicio / Roles y permisos')

@php
    $totalPermisos = count(\App\Support\Permisos::todos());
    $roleMeta = [
        'recepcionista' => ['Recepción', 'Reservas, huéspedes y atención diaria', 'bell-fill', 'reception'],
        'housekeeping' => ['Housekeeping', 'Limpieza y preparación de habitaciones', 'stars', 'housekeeping'],
    ];
    $groupMeta = [
        'Operaciones' => ['Operación del hotel', 'Tareas del día a día', 'building-gear'],
        'Administración' => ['Administración', 'Configuración y análisis', 'sliders'],
    ];
    $permissionMeta = [
        'calendario.ver' => ['calendar3', 'Consultar ocupación, llegadas y salidas.'],
        'reservas.gestionar' => ['journal-check', 'Crear, editar y gestionar reservas y consumos.'],
        'huespedes.gestionar' => ['people', 'Registrar y actualizar información de huéspedes.'],
        'facturacion.ver' => ['receipt', 'Consultar facturas, cobros y saldos pendientes.'],
        'facturacion.anular' => ['receipt-cutoff', 'Anular comprobantes emitidos; permiso sensible.'],
        'caja.gestionar' => ['cash-stack', 'Abrir, operar y cerrar turnos de caja.'],
        'housekeeping.gestionar' => ['stars', 'Asignar y actualizar tareas de limpieza.'],
        'habitaciones.gestionar' => ['door-closed', 'Crear, editar y cambiar habitaciones.'],
        'productos.gestionar' => ['box-seam', 'Gestionar productos y servicios adicionales.'],
        'tarifas.gestionar' => ['tags', 'Configurar precios y tarifas de temporada.'],
        'reportes.ver' => ['bar-chart', 'Consultar indicadores y reportes del hotel.'],
    ];
@endphp

@section('content')
<div class="hp-page-header roles-page-header">
    <div>
        <span class="users-eyebrow"><i class="bi bi-shield-lock-fill"></i> CONTROL DE ACCESO</span>
        <h1 class="hp-pagetitle">Roles y permisos</h1>
        <p>Elige qué secciones puede ver y utilizar cada integrante de tu hotel.</p>
    </div>
    <a href="{{ route('usuarios.index') }}" class="btn btn-light"><i class="bi bi-people"></i> Ver usuarios</a>
</div>

<section class="roles-explainer" aria-label="Cómo funcionan los permisos">
    <span><i class="bi bi-lightbulb-fill"></i></span>
    <div><strong>Es muy simple</strong><p>Cuando un permiso está en <b>“Puede”</b>, el módulo aparece en el menú y la persona puede ingresar. En <b>“No puede”</b>, queda oculto y el acceso directo también se bloquea.</p></div>
    <div class="roles-explainer-status"><span class="is-on"><i class="bi bi-check2"></i> Puede</span><span class="is-off"><i class="bi bi-x"></i> No puede</span></div>
</section>

<section class="roles-overview" aria-label="Resumen de roles">
    <article class="role-overview-card is-admin">
        <span><i class="bi bi-command"></i></span>
        <div><small>ROL PROTEGIDO</small><h2>Administrador</h2><p>Control total del hotel, usuarios, configuración y seguridad.</p></div>
        <strong><i class="bi bi-check-circle-fill"></i> {{ $totalPermisos }} de {{ $totalPermisos }} accesos</strong>
        <em>Siempre activo</em>
    </article>
    @foreach($roles as $rol => $fallbackLabel)
        @php [$roleLabel,$roleDescription,$roleIcon,$roleTone] = $roleMeta[$rol] ?? [$fallbackLabel,'Acceso personalizado','person-badge','default']; $assignedCount = count($asignados[$rol] ?? []); @endphp
        <article class="role-overview-card is-{{ $roleTone }}" data-role-summary="{{ $rol }}">
            <span><i class="bi bi-{{ $roleIcon }}"></i></span>
            <div><small>ROL EDITABLE</small><h2>{{ $roleLabel }}</h2><p>{{ $roleDescription }}.</p></div>
            <strong><i class="bi bi-shield-check"></i> <b data-role-count>{{ $assignedCount }}</b> de {{ $totalPermisos }} accesos</strong>
            <em>Personalizable</em>
        </article>
    @endforeach
</section>

<form method="POST" action="{{ route('roles.update') }}" id="rolesPermissionsForm">
    @csrf
    @method('PUT')

    <div class="roles-workspace">
        @foreach($roles as $rol => $fallbackLabel)
            @php [$roleLabel,$roleDescription,$roleIcon,$roleTone] = $roleMeta[$rol] ?? [$fallbackLabel,'Acceso personalizado','person-badge','default']; @endphp
            <section class="role-permission-panel is-{{ $roleTone }}" data-role-panel="{{ $rol }}">
                <header class="role-panel-header">
                    <div class="role-panel-title"><span><i class="bi bi-{{ $roleIcon }}"></i></span><div><small>CONFIGURAR ROL</small><h2>{{ $roleLabel }}</h2><p>{{ $roleDescription }}.</p></div></div>
                    <div class="role-panel-actions">
                        <button type="button" data-role-action="recommended" data-role="{{ $rol }}"><i class="bi bi-arrow-counterclockwise"></i> Recomendado</button>
                        <button type="button" data-role-action="all" data-role="{{ $rol }}">Permitir todo</button>
                        <button type="button" data-role-action="none" data-role="{{ $rol }}">Quitar todo</button>
                    </div>
                </header>

                @foreach($catalogo as $grupo => $permisos)
                    @php [$groupLabel,$groupDescription,$groupIcon] = $groupMeta[$grupo] ?? [$grupo,'Permisos del módulo','grid']; @endphp
                    <div class="role-permission-group">
                        <div class="role-group-heading"><span><i class="bi bi-{{ $groupIcon }}"></i></span><div><h3>{{ $groupLabel }}</h3><p>{{ $groupDescription }}</p></div><b>{{ count($permisos) }}</b></div>
                        <div class="role-permission-list">
                            @foreach($permisos as $clave => $etiqueta)
                                @php [$permissionIcon,$permissionDescription] = $permissionMeta[$clave] ?? ['check2-square','Acceso a esta función del sistema.']; @endphp
                                <label class="role-permission-row">
                                    <span class="role-permission-icon"><i class="bi bi-{{ $permissionIcon }}"></i></span>
                                    <span class="role-permission-copy"><strong>{{ $etiqueta }}</strong><small>{{ $permissionDescription }}</small></span>
                                    <span class="role-permission-control">
                                        <input type="checkbox" name="permisos[{{ $rol }}][]" value="{{ $clave }}" @checked(in_array($clave, $asignados[$rol] ?? []))>
                                        <span class="role-toggle-track"><i></i></span>
                                        <span class="role-toggle-state"><b class="is-enabled"><i class="bi bi-check2"></i> Puede</b><b class="is-disabled"><i class="bi bi-x"></i> No puede</b></span>
                                    </span>
                                </label>
                            @endforeach
                        </div>
                    </div>
                @endforeach
            </section>
        @endforeach
    </div>

    <div class="roles-save-bar">
        <div><span><i class="bi bi-shield-check"></i></span><div><strong id="rolesSaveTitle">Permisos configurados</strong><small id="rolesSaveMessage">Los cambios se aplicarán al próximo ingreso de cada usuario.</small></div></div>
        <button class="btn btn-primary"><i class="bi bi-check2-circle"></i> Guardar permisos</button>
    </div>
</form>
@endsection

@push('scripts')
<script>
(() => {
    const form = document.getElementById('rolesPermissionsForm');
    const recommended = @json($recomendados);
    const total = {{ $totalPermisos }};
    const title = document.getElementById('rolesSaveTitle');
    const message = document.getElementById('rolesSaveMessage');

    const updateRole = role => {
        const checked = form.querySelectorAll(`[data-role-panel="${role}"] input[type="checkbox"]:checked`).length;
        const counter = document.querySelector(`[data-role-summary="${role}"] [data-role-count]`);
        if (counter) counter.textContent = checked;
    };
    const markChanged = () => {
        form.classList.add('has-changes');
        title.textContent = 'Tienes cambios sin guardar';
        message.textContent = 'Guarda para aplicar esta configuración al equipo.';
    };

    form.querySelectorAll('input[type="checkbox"]').forEach(input => input.addEventListener('change', () => {
        updateRole(input.closest('[data-role-panel]').dataset.rolePanel);
        markChanged();
    }));

    document.querySelectorAll('[data-role-action]').forEach(button => button.addEventListener('click', () => {
        const role = button.dataset.role;
        const action = button.dataset.roleAction;
        const allowed = recommended[role] || [];
        form.querySelectorAll(`[data-role-panel="${role}"] input[type="checkbox"]`).forEach(input => {
            input.checked = action === 'all' || (action === 'recommended' && allowed.includes(input.value));
        });
        updateRole(role);
        markChanged();
    }));

    form.addEventListener('submit', () => form.querySelector('button[type="submit"]')?.setAttribute('disabled', 'disabled'));
})();
</script>
@endpush
