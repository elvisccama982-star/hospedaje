@extends('layouts.app')
@section('title', 'Usuarios')
@section('breadcrumb', 'Inicio / Usuarios')

@php
    $roleMeta = [
        'admin' => ['Administrador', 'Acceso total y configuración', 'command', 'admin'],
        'recepcionista' => ['Recepción', 'Reservas, huéspedes y atención', 'bell', 'reception'],
        'housekeeping' => ['Housekeeping', 'Limpieza y habitaciones', 'stars', 'housekeeping'],
        'superadmin' => ['Superadministrador', 'Administración de plataforma', 'shield-fill', 'admin'],
    ];
    $permissionIcons = [
        'calendario.ver' => 'calendar3',
        'reservas.gestionar' => 'journal-check',
        'huespedes.gestionar' => 'people',
        'facturacion.ver' => 'receipt',
        'facturacion.anular' => 'receipt-cutoff',
        'caja.gestionar' => 'cash-stack',
        'housekeeping.gestionar' => 'stars',
        'habitaciones.gestionar' => 'door-closed',
        'productos.gestionar' => 'box-seam',
        'tarifas.gestionar' => 'tags',
        'reportes.ver' => 'bar-chart',
    ];
    $permissionLabels = collect($permissionsCatalog)->flatMap(fn($group) => $group)->all();
    $planLimit = $plan?->max_usuarios;
    $usagePercent = $planLimit ? min(100, round(($stats['total'] + $invitations->count()) / $planLimit * 100)) : 0;
@endphp

@section('content')
<div class="hp-page-header users-page-header">
    <div><span class="users-eyebrow"><i class="bi bi-people-fill"></i> Gestión del equipo</span><h1 class="hp-pagetitle">Usuarios</h1><p>Administra accesos, roles y seguridad del personal de tu hotel.</p></div>
    <div class="users-header-actions"><a href="{{ route('usuarios.activity') }}" class="btn btn-outline-primary"><i class="bi bi-clock-history"></i> Actividad</a><a href="{{ route('usuarios.create') }}" class="btn btn-light"><i class="bi bi-person-plus"></i> Crear manualmente</a><button class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#inviteUserModal" @disabled($planLimit && ($stats['total'] + $invitations->count()) >= $planLimit)><i class="bi bi-send"></i> Invitar usuario</button></div>
</div>

@if(session('temporary_password'))
<div class="user-sensitive-notice"><span><i class="bi bi-key-fill"></i></span><div><strong>Contraseña temporal para {{ session('temporary_password_user') }}</strong><p>Se envió por correo. En entorno local puedes copiarla aquí; no volverá a mostrarse.</p><code id="temporaryPassword">{{ session('temporary_password') }}</code></div><button type="button" data-copy="#temporaryPassword"><i class="bi bi-copy"></i> Copiar</button></div>
@endif
@if(session('invitation_url'))
<div class="user-sensitive-notice is-invite"><span><i class="bi bi-link-45deg"></i></span><div><strong>Enlace de invitación local</strong><p>El correo se registró en el log. Puedes copiar este enlace para probar la invitación.</p><code id="invitationUrl">{{ session('invitation_url') }}</code></div><button type="button" data-copy="#invitationUrl"><i class="bi bi-copy"></i> Copiar</button></div>
@endif

<section class="users-summary" aria-label="Resumen de usuarios">
    <article class="users-summary-card is-total"><span><i class="bi bi-people-fill"></i></span><div><strong>{{ $stats['total'] }}</strong><small>Total de usuarios</small></div></article>
    <article class="users-summary-card is-active"><span><i class="bi bi-person-check-fill"></i></span><div><strong>{{ $stats['activos'] }}</strong><small>Activos</small></div></article>
    <article class="users-summary-card is-inactive"><span><i class="bi bi-person-dash-fill"></i></span><div><strong>{{ $stats['inactivos'] }}</strong><small>Inactivos</small></div></article>
    <article class="users-summary-card is-admin"><span><i class="bi bi-shield-fill-check"></i></span><div><strong>{{ $stats['admins'] }}</strong><small>Administradores</small></div></article>
    <article class="users-summary-card is-online"><span><i class="bi bi-broadcast-pin"></i></span><div><strong>{{ $stats['online'] }}</strong><small>En línea</small></div></article>
    <article class="users-summary-card is-risk"><span><i class="bi bi-shield-exclamation"></i></span><div><strong>{{ $stats['sin_2fa'] }}</strong><small>Sin 2FA</small></div></article>
    <article class="users-plan-card"><div><span><i class="bi bi-gem"></i> Uso del plan</span><strong>{{ $stats['total'] + $invitations->count() }} <small>de {{ $planLimit ?: '∞' }}</small></strong></div><div class="progress"><div class="progress-bar" style="width:{{ $planLimit ? $usagePercent : 18 }}%"></div></div><small>{{ $invitations->count() }} {{ $invitations->count() === 1 ? 'invitación pendiente' : 'invitaciones pendientes' }}</small></article>
</section>

<section class="users-quick-filters" aria-label="Filtros rápidos">
    <a class="{{ !request()->filled('estado') && !request()->filled('rol') && !request()->filled('seguridad') ? 'is-active' : '' }}" href="{{ route('usuarios.index') }}"><i class="bi bi-people"></i> Todos</a>
    <a class="{{ request('estado') === 'activo' ? 'is-active' : '' }}" href="{{ route('usuarios.index', array_filter(['q'=>request('q'), 'estado'=>'activo'])) }}"><i class="bi bi-person-check"></i> Activos</a>
    <a class="{{ request('estado') === 'inactivo' ? 'is-active' : '' }}" href="{{ route('usuarios.index', array_filter(['q'=>request('q'), 'estado'=>'inactivo'])) }}"><i class="bi bi-person-dash"></i> Inactivos</a>
    <a class="{{ request('rol') === 'admin' ? 'is-active' : '' }}" href="{{ route('usuarios.index', array_filter(['q'=>request('q'), 'rol'=>'admin'])) }}"><i class="bi bi-shield-check"></i> Administradores</a>
    <a class="{{ request('seguridad') === 'online' ? 'is-active' : '' }}" href="{{ route('usuarios.index', array_filter(['q'=>request('q'), 'seguridad'=>'online'])) }}"><i class="bi bi-broadcast"></i> En línea</a>
    <a class="{{ request('seguridad') === 'sin_2fa' ? 'is-active' : '' }}" href="{{ route('usuarios.index', array_filter(['q'=>request('q'), 'seguridad'=>'sin_2fa'])) }}"><i class="bi bi-shield-exclamation"></i> Sin 2FA</a>
</section>

<section class="users-filter-panel">
    <form id="usersFilterForm" method="GET" class="users-filter-form">
        <div class="users-filter-search"><i class="bi bi-search"></i><input id="usersSearch" type="search" name="q" value="{{ request('q') }}" class="form-control" placeholder="Buscar nombre, correo o teléfono…" aria-label="Buscar usuarios"></div>
        <div class="users-filter-select"><i class="bi bi-person-badge"></i><select name="rol" class="form-select" aria-label="Filtrar por rol"><option value="">Todos los roles</option><option value="admin" @selected(request('rol')==='admin')>Administrador</option><option value="recepcionista" @selected(request('rol')==='recepcionista')>Recepción</option><option value="housekeeping" @selected(request('rol')==='housekeeping')>Housekeeping</option></select></div>
        <div class="users-filter-select"><i class="bi bi-activity"></i><select name="estado" class="form-select" aria-label="Filtrar por estado"><option value="">Todos los estados</option><option value="activo" @selected(request('estado')==='activo')>Activos</option><option value="inactivo" @selected(request('estado')==='inactivo')>Inactivos</option></select></div>
        <div class="users-filter-select"><i class="bi bi-shield-check"></i><select name="seguridad" class="form-select" aria-label="Filtrar por seguridad"><option value="">Toda seguridad</option><option value="online" @selected(request('seguridad')==='online')>En línea</option><option value="sin_2fa" @selected(request('seguridad')==='sin_2fa')>Sin 2FA</option><option value="con_2fa" @selected(request('seguridad')==='con_2fa')>Con 2FA</option><option value="sin_actividad" @selected(request('seguridad')==='sin_actividad')>Sin actividad</option></select></div>
        @if(request()->filled('q') || request()->filled('rol') || request()->filled('estado') || request()->filled('seguridad'))<a href="{{ route('usuarios.index') }}" class="btn btn-light" title="Limpiar filtros"><i class="bi bi-x-lg"></i></a>@endif
        <span class="users-filter-loading" aria-live="polite"><span class="spinner-border spinner-border-sm"></span> Buscando…</span>
    </form>
</section>

@if($usuarios->count())
<section class="users-table-card">
    <div class="table-responsive"><table class="users-table"><thead><tr><th>Usuario</th><th>Contacto</th><th>Rol y acceso</th><th>Actividad</th><th>Seguridad</th><th>Estado</th><th><span class="visually-hidden">Acciones</span></th></tr></thead><tbody>
    @foreach($usuarios as $u)
        @php
            [$roleLabel,$roleDescription,$roleIcon,$roleTone] = $roleMeta[$u->rol] ?? [ucfirst($u->rol),'Acceso personalizado','person','default'];
            $initials = collect(explode(' ', trim($u->name)))->filter()->take(2)->map(fn($part)=>mb_strtoupper(mb_substr($part,0,1)))->join('');
            $userPermissions = $u->esAdmin() ? $allPermissions : $u->permisos();
            $extraPermissions = $u->permissionOverrides->where('allowed', true)->pluck('permiso')->values()->all();
            $profileData = [
                'name' => $u->name,
                'email' => $u->email,
                'phone' => $u->telefono ?: 'Sin teléfono',
                'role' => $roleLabel,
                'roleDescription' => $roleDescription,
                'status' => $u->activo ? 'Activo' : 'Inactivo',
                'statusClass' => $u->activo ? 'is-active' : 'is-inactive',
                'online' => $u->isOnline(),
                'twoFactor' => $u->hasTwoFactorEnabled(),
                'lastSeen' => $u->isOnline() ? 'En línea ahora' : ($u->last_seen_at?->diffForHumans() ?? 'Sin actividad'),
                'lastLogin' => $u->last_login_at?->format('d/m/Y H:i') ?? 'Nunca',
                'permissions' => collect($userPermissions)->map(fn($permission) => ['icon' => $permissionIcons[$permission] ?? 'check2-square', 'label' => $permissionLabels[$permission] ?? $permission])->values()->all(),
                'extraPermissions' => collect($extraPermissions)->map(fn($permission) => $permissionLabels[$permission] ?? $permission)->values()->all(),
                'activity' => $u->activityLogs->map(fn($log) => ['description' => $log->description, 'time' => $log->created_at->diffForHumans()])->values()->all(),
            ];
        @endphp
        <tr>
            <td><div class="user-identity"><span class="user-avatar is-{{ $roleTone }}">{{ $initials ?: 'U' }}<i class="{{ $u->isOnline() ? 'is-online' : '' }}"></i></span><span><strong>{{ $u->name }} @if($u->id===auth()->id())<em>Tú</em>@endif</strong><small>Creado {{ $u->created_at->diffForHumans() }}</small></span></div></td>
            <td><div class="user-contact"><span><i class="bi bi-envelope"></i>{{ $u->email }}</span><span><i class="bi bi-phone"></i>{{ $u->telefono ?: 'Sin teléfono' }}</span></div></td>
            <td><div class="user-role is-{{ $roleTone }}"><i class="bi bi-{{ $roleIcon }}"></i><span><strong>{{ $roleLabel }}</strong><small>{{ $roleDescription }}</small></span></div></td>
            <td><div class="user-last-seen"><strong>{{ $u->isOnline() ? 'En línea ahora' : ($u->last_seen_at?->diffForHumans() ?? 'Sin actividad') }}</strong><small>Último acceso: {{ $u->last_login_at?->format('d/m/Y H:i') ?? 'Nunca' }}</small></div></td>
            <td><div class="user-security-stack"><span class="user-security-badge {{ $u->hasTwoFactorEnabled() ? 'is-safe' : 'is-warning' }}"><i class="bi bi-{{ $u->hasTwoFactorEnabled() ? 'shield-check' : 'shield-exclamation' }}"></i>{{ $u->hasTwoFactorEnabled() ? '2FA activo' : 'Sin 2FA' }}</span>@if(count($extraPermissions))<span class="user-security-badge is-extra"><i class="bi bi-person-check"></i>{{ count($extraPermissions) }} extra</span>@endif</div></td>
            <td><span class="user-status {{ $u->activo ? 'is-active' : 'is-inactive' }}"><i></i>{{ $u->activo ? 'Activo' : 'Inactivo' }}</span></td>
            <td>
                <div class="user-actions">
                    <button type="button" class="user-action-menu user-profile-open" data-user-profile='@json($profileData)' title="Ver ficha de {{ $u->name }}">
                        <i class="bi bi-eye"></i>
                    </button>
                    <a href="{{ route('usuarios.edit', $u) }}" class="user-action-edit">
                        <i class="bi bi-pencil-square"></i><span>Editar</span>
                    </a>

                    @if($u->id !== auth()->id())
                        <form method="POST" action="{{ route('usuarios.toggle', $u) }}" data-confirm="¿{{ $u->activo ? 'Desactivar' : 'Activar' }} a {{ $u->name }}?">
                            @csrf
                            @method('PATCH')
                            <button class="user-action-toggle" title="{{ $u->activo ? 'Desactivar' : 'Activar' }}">
                                <i class="bi bi-{{ $u->activo ? 'person-slash' : 'person-check' }}"></i>
                            </button>
                        </form>
                    @endif

                    <div class="dropdown">
                        <button class="user-action-menu" data-bs-toggle="dropdown" aria-label="Más acciones para {{ $u->name }}">
                            <i class="bi bi-three-dots-vertical"></i>
                        </button>
                        <ul class="dropdown-menu dropdown-menu-end">
                            <li>
                                <a class="dropdown-item" href="{{ route('usuarios.activity', ['user' => $u->id]) }}">
                                    <i class="bi bi-clock-history"></i> Ver actividad
                                </a>
                            </li>
                            <li>
                                <a class="dropdown-item" href="{{ route('roles') }}">
                                    <i class="bi bi-shield-lock"></i> Ver permisos
                                </a>
                            </li>
                            <li>
                                <form method="POST" action="{{ route('usuarios.password.reset', $u) }}" data-confirm="¿Restablecer la contraseña de {{ $u->name }}?">
                                    @csrf
                                    <button class="dropdown-item"><i class="bi bi-key"></i> Restablecer contraseña</button>
                                </form>
                            </li>

                            @if($u->hasTwoFactorEnabled())
                                <li>
                                    <form method="POST" action="{{ route('usuarios.2fa.reset', $u) }}" data-confirm="¿Restablecer el segundo factor de {{ $u->name }}?">
                                        @csrf
                                        @method('DELETE')
                                        <button class="dropdown-item"><i class="bi bi-shield-x"></i> Restablecer 2FA</button>
                                    </form>
                                </li>
                            @endif

                            @if($u->id !== auth()->id())
                                <li><hr class="dropdown-divider"></li>
                                <li>
                                    <form method="POST" action="{{ route('usuarios.destroy', $u) }}" data-confirm="¿Eliminar definitivamente a {{ $u->name }}? Esta acción no se puede deshacer.">
                                        @csrf
                                        @method('DELETE')
                                        <button class="dropdown-item text-danger"><i class="bi bi-trash3"></i> Eliminar usuario</button>
                                    </form>
                                </li>
                            @endif
                        </ul>
                    </div>
                </div>
            </td>
        </tr>
    @endforeach
    </tbody></table></div>
</section>

<section class="users-mobile-list">
@foreach($usuarios as $u)
    @php
        [$roleLabel,$roleDescription,$roleIcon,$roleTone] = $roleMeta[$u->rol] ?? [ucfirst($u->rol),'Acceso personalizado','person','default'];
        $initials = collect(explode(' ', trim($u->name)))->filter()->take(2)->map(fn($part)=>mb_strtoupper(mb_substr($part,0,1)))->join('');
        $userPermissions = $u->esAdmin() ? $allPermissions : $u->permisos();
        $extraPermissions = $u->permissionOverrides->where('allowed', true)->pluck('permiso')->values()->all();
        $profileData = [
            'name' => $u->name,
            'email' => $u->email,
            'phone' => $u->telefono ?: 'Sin teléfono',
            'role' => $roleLabel,
            'roleDescription' => $roleDescription,
            'status' => $u->activo ? 'Activo' : 'Inactivo',
            'statusClass' => $u->activo ? 'is-active' : 'is-inactive',
            'online' => $u->isOnline(),
            'twoFactor' => $u->hasTwoFactorEnabled(),
            'lastSeen' => $u->isOnline() ? 'En línea ahora' : ($u->last_seen_at?->diffForHumans() ?? 'Sin actividad'),
            'lastLogin' => $u->last_login_at?->format('d/m/Y H:i') ?? 'Nunca',
            'permissions' => collect($userPermissions)->map(fn($permission) => ['icon' => $permissionIcons[$permission] ?? 'check2-square', 'label' => $permissionLabels[$permission] ?? $permission])->values()->all(),
            'extraPermissions' => collect($extraPermissions)->map(fn($permission) => $permissionLabels[$permission] ?? $permission)->values()->all(),
            'activity' => $u->activityLogs->map(fn($log) => ['description' => $log->description, 'time' => $log->created_at->diffForHumans()])->values()->all(),
        ];
    @endphp
    <article class="user-mobile-card"><header><span class="user-avatar is-{{ $roleTone }}">{{ $initials ?: 'U' }}<i class="{{ $u->isOnline() ? 'is-online' : '' }}"></i></span><div><strong>{{ $u->name }} @if($u->id===auth()->id())<em>Tú</em>@endif</strong><small>{{ $u->email }}</small></div><span class="user-status {{ $u->activo ? 'is-active' : 'is-inactive' }}"><i></i>{{ $u->activo ? 'Activo' : 'Inactivo' }}</span></header><div class="user-role is-{{ $roleTone }}"><i class="bi bi-{{ $roleIcon }}"></i><span><strong>{{ $roleLabel }}</strong><small>{{ $roleDescription }}</small></span></div><div class="user-mobile-meta"><span><i class="bi bi-clock"></i>{{ $u->isOnline() ? 'En línea ahora' : ($u->last_seen_at?->diffForHumans() ?? 'Sin actividad') }}</span><span><i class="bi bi-shield-check"></i>{{ $u->hasTwoFactorEnabled() ? '2FA activo' : 'Sin 2FA' }}</span></div><footer><button type="button" class="btn btn-light user-profile-open" data-user-profile='@json($profileData)'><i class="bi bi-eye"></i> Ficha</button><a href="{{ route('usuarios.edit',$u) }}" class="btn btn-outline-primary"><i class="bi bi-pencil-square"></i> Editar</a><a href="{{ route('usuarios.activity',['user'=>$u->id]) }}" class="btn btn-light"><i class="bi bi-clock-history"></i> Actividad</a></footer></article>
@endforeach
</section>
<div class="mt-3">{{ $usuarios->links() }}</div>
@else
<section class="user-empty-state"><span><i class="bi bi-person-search"></i></span><h2>No encontramos usuarios</h2><p>Prueba cambiando los filtros o invita a un nuevo integrante del equipo.</p><div><a href="{{ route('usuarios.index') }}" class="btn btn-light">Limpiar filtros</a><button class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#inviteUserModal"><i class="bi bi-send"></i> Invitar usuario</button></div></section>
@endif

@if($invitations->isNotEmpty())
<section class="user-invitations"><header><div><span><i class="bi bi-envelope-paper"></i></span><div><h2>Invitaciones pendientes</h2><p>Accesos enviados que todavía no fueron activados.</p></div></div><strong>{{ $invitations->count() }}</strong></header><div class="user-invitation-list">@foreach($invitations as $invitation)<article><span class="user-avatar is-invite"><i class="bi bi-envelope"></i></span><div><strong>{{ $invitation->name ?: $invitation->email }}</strong><small>{{ $invitation->email }} · {{ ucfirst($invitation->rol) }}</small></div><span>Vence {{ $invitation->expires_at->diffForHumans() }}</span><div><form method="POST" action="{{ route('usuarios.invitations.resend',$invitation) }}">@csrf<button title="Reenviar"><i class="bi bi-arrow-repeat"></i></button></form><form method="POST" action="{{ route('usuarios.invitations.destroy',$invitation) }}" data-confirm="¿Cancelar la invitación de {{ $invitation->email }}?">@csrf @method('DELETE')<button class="is-danger" title="Cancelar"><i class="bi bi-x-lg"></i></button></form></div></article>@endforeach</div></section>
@endif

<div class="modal fade" id="inviteUserModal" tabindex="-1" aria-labelledby="inviteUserTitle" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content user-invite-modal">
            <form method="POST" action="{{ route('usuarios.invitations.store') }}">
                @csrf
                <div class="modal-header">
                    <div><span><i class="bi bi-send-fill"></i></span><div><small>INCORPORAR AL EQUIPO</small><h2 class="modal-title" id="inviteUserTitle">Invitar usuario</h2></div></div>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Cerrar"></button>
                </div>
                <div class="modal-body">
                    <p>La persona recibirá un enlace seguro para crear su contraseña. El enlace vence en tres días.</p>
                    @if($errors->any())
                        <div class="user-invite-error" role="alert"><i class="bi bi-exclamation-circle-fill"></i><span><strong>No pudimos enviar la invitación</strong><small>{{ $errors->first() }}</small></span></div>
                    @endif
                    <div class="row g-3">
                        <div class="col-12"><label class="form-label" for="inviteEmail">Correo electrónico *</label><input id="inviteEmail" type="email" name="email" value="{{ old('email') }}" class="form-control @error('email') is-invalid @enderror" required>@error('email')<div class="invalid-feedback">{{ $message }}</div>@enderror</div>
                        <div class="col-md-7"><label class="form-label" for="inviteName">Nombre</label><input id="inviteName" name="name" value="{{ old('name') }}" class="form-control @error('name') is-invalid @enderror" placeholder="Puede completarlo al aceptar">@error('name')<div class="invalid-feedback">{{ $message }}</div>@enderror</div>
                        <div class="col-md-5"><label class="form-label" for="invitePhone">Teléfono</label><input id="invitePhone" name="telefono" value="{{ old('telefono') }}" class="form-control @error('telefono') is-invalid @enderror">@error('telefono')<div class="invalid-feedback">{{ $message }}</div>@enderror</div>
                        <div class="col-12"><label class="form-label">Rol *</label><div class="user-invite-roles">@foreach(['recepcionista'=>['Recepción','bell'],'housekeeping'=>['Housekeeping','stars'],'admin'=>['Administrador','shield-check']] as $value=>[$label,$icon])<label><input type="radio" name="rol" value="{{ $value }}" @checked(old('rol','recepcionista')===$value)><span><i class="bi bi-{{ $icon }}"></i><strong>{{ $label }}</strong></span></label>@endforeach</div>@error('rol')<div class="text-danger small mt-2">{{ $message }}</div>@enderror</div>
                    </div>
                </div>
                <div class="modal-footer"><button type="button" class="btn btn-light" data-bs-dismiss="modal">Cancelar</button><button class="btn btn-primary"><i class="bi bi-send"></i> Enviar invitación</button></div>
            </form>
        </div>
    </div>
</div>

<div class="modal fade" id="userProfileModal" tabindex="-1" aria-labelledby="userProfileTitle" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-lg user-profile-dialog">
        <div class="modal-content user-profile-modal">
            <div class="modal-header">
                <div class="user-profile-heading">
                    <span id="userProfileInitial">U</span>
                    <div><small>FICHA DEL USUARIO</small><h2 class="modal-title" id="userProfileTitle">Usuario</h2><p id="userProfileEmail">correo@hotel.com</p></div>
                </div>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Cerrar"></button>
            </div>
            <div class="modal-body">
                <section class="user-profile-summary">
                    <article><i class="bi bi-person-badge"></i><span>Rol</span><strong id="userProfileRole">Recepción</strong></article>
                    <article><i class="bi bi-activity"></i><span>Estado</span><strong id="userProfileStatus">Activo</strong></article>
                    <article><i class="bi bi-shield-check"></i><span>Seguridad</span><strong id="userProfile2fa">Sin 2FA</strong></article>
                    <article><i class="bi bi-clock-history"></i><span>Último acceso</span><strong id="userProfileLogin">Nunca</strong></article>
                </section>
                <div class="user-profile-grid">
                    <section>
                        <h3><i class="bi bi-shield-lock"></i> Permisos efectivos</h3>
                        <div class="user-profile-permissions" id="userProfilePermissions"></div>
                    </section>
                    <section>
                        <h3><i class="bi bi-lightning-charge"></i> Actividad reciente</h3>
                        <div class="user-profile-activity" id="userProfileActivity"></div>
                    </section>
                </div>
            </div>
            <div class="modal-footer">
                <span id="userProfileExtras">Sin permisos especiales</span>
                <button type="button" class="btn btn-light" data-bs-dismiss="modal">Cerrar</button>
            </div>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script>
(() => {
    const form=document.getElementById('usersFilterForm'), search=document.getElementById('usersSearch'), selects=[...form.querySelectorAll('select')], loading=form.querySelector('.users-filter-loading'); let timer;
    const submit=()=>{loading.classList.add('is-visible'); form.requestSubmit();};
    search.addEventListener('input',()=>{clearTimeout(timer);timer=setTimeout(submit,380)});
    selects.forEach(select=>select.addEventListener('change',submit));
    document.querySelectorAll('[data-copy]').forEach(button=>button.addEventListener('click',async()=>{const target=document.querySelector(button.dataset.copy);await navigator.clipboard.writeText(target.textContent.trim());button.innerHTML='<i class="bi bi-check2"></i> Copiado';}));
    const profileModalElement=document.getElementById('userProfileModal'), profileModal=profileModalElement?bootstrap.Modal.getOrCreateInstance(profileModalElement):null;
    const escapeHtml=value=>String(value??'').replace(/[&<>"']/g,char=>({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#039;'}[char]));
    const renderEmpty=(target, icon, text)=>{target.innerHTML=`<div class="user-profile-empty"><i class="bi bi-${icon}"></i><span>${text}</span></div>`};
    document.querySelectorAll('.user-profile-open').forEach(button=>button.addEventListener('click',()=>{
        const user=JSON.parse(button.dataset.userProfile);
        document.getElementById('userProfileInitial').textContent=(user.name||'U').trim().slice(0,1).toUpperCase();
        document.getElementById('userProfileTitle').textContent=user.name;
        document.getElementById('userProfileEmail').textContent=`${user.email} · ${user.phone}`;
        document.getElementById('userProfileRole').textContent=user.role;
        document.getElementById('userProfileStatus').textContent=user.online?'En línea ahora':user.status;
        document.getElementById('userProfile2fa').textContent=user.twoFactor?'2FA activo':'Sin 2FA';
        document.getElementById('userProfileLogin').textContent=user.lastLogin;
        document.getElementById('userProfileExtras').textContent=user.extraPermissions.length?`${user.extraPermissions.length} permiso(s) especial(es): ${user.extraPermissions.join(', ')}`:'Sin permisos especiales';
        const permissions=document.getElementById('userProfilePermissions'), activity=document.getElementById('userProfileActivity');
        if(user.permissions.length){permissions.innerHTML=user.permissions.map(item=>`<span><i class="bi bi-${escapeHtml(item.icon)}"></i>${escapeHtml(item.label)}</span>`).join('')}else{renderEmpty(permissions,'shield-slash','Sin permisos activos')};
        if(user.activity.length){activity.innerHTML=user.activity.map(item=>`<article><strong>${escapeHtml(item.description)}</strong><small>${escapeHtml(item.time)}</small></article>`).join('')}else{renderEmpty(activity,'clock','Sin actividad reciente')};
        profileModal?.show();
    }));
    @if($errors->any()) bootstrap.Modal.getOrCreateInstance(document.getElementById('inviteUserModal')).show(); @endif
})();
</script>
@endpush
