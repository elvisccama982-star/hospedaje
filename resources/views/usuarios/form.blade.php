@extends('layouts.app')
@section('title', $usuario->exists ? 'Editar usuario' : 'Nuevo usuario')
@section('breadcrumb', 'Inicio / Usuarios / '.($usuario->exists ? 'Editar' : 'Nuevo'))

@section('content')
@php
    $selectedRole = old('rol', $usuario->rol ?? 'recepcionista');
    $overridePermissions = old('permission_overrides', $usuario->exists ? $usuario->permissionOverrides->where('allowed', true)->pluck('permiso')->all() : []);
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
@endphp
<div class="hp-page-header user-form-header">
    <div>
        <a href="{{ route('usuarios.index') }}" class="hp-back-link"><i class="bi bi-arrow-left"></i> Volver al equipo</a>
        <span class="users-eyebrow"><i class="bi bi-person-gear"></i> {{ $usuario->exists ? 'GESTIONAR ACCESO' : 'NUEVO INTEGRANTE' }}</span>
        <h1 class="hp-pagetitle">{{ $usuario->exists ? 'Editar usuario' : 'Crear usuario' }}</h1>
        <p>{{ $usuario->exists ? 'Actualiza los datos, el rol o el estado de acceso.' : 'Crea un acceso manual y define exactamente qué podrá utilizar.' }}</p>
    </div>
    <span class="hp-page-chip"><i class="bi bi-shield-check"></i> Acceso protegido</span>
</div>

<form method="POST" action="{{ $usuario->exists ? route('usuarios.update', $usuario) : route('usuarios.store') }}" class="user-form-layout">
    @csrf
    @if($usuario->exists) @method('PUT') @endif

    <div class="user-form-main">
        <section class="user-form-section">
            <header><span><i class="bi bi-person-vcard"></i></span><div><h2>Datos del usuario</h2><p>Información para identificar y contactar al integrante.</p></div></header>
            <div class="row g-3">
                <div class="col-md-6"><label class="form-label" for="name">Nombre completo *</label><input id="name" name="name" value="{{ old('name', $usuario->name) }}" class="form-control @error('name') is-invalid @enderror" required autocomplete="name">@error('name')<div class="invalid-feedback">{{ $message }}</div>@enderror</div>
                <div class="col-md-6"><label class="form-label" for="email">Correo electrónico *</label><input id="email" type="email" name="email" value="{{ old('email', $usuario->email) }}" class="form-control @error('email') is-invalid @enderror" required autocomplete="email">@error('email')<div class="invalid-feedback">{{ $message }}</div>@enderror</div>
                <div class="col-md-6"><label class="form-label" for="telefono">Teléfono</label><input id="telefono" name="telefono" value="{{ old('telefono', $usuario->telefono) }}" class="form-control @error('telefono') is-invalid @enderror" autocomplete="tel" placeholder="Ej. 999 000 000">@error('telefono')<div class="invalid-feedback">{{ $message }}</div>@enderror</div>
                <div class="col-md-6"><label class="form-label" for="activo">Estado de acceso *</label><select id="activo" name="activo" class="form-select"><option value="1" @selected((string)old('activo', $usuario->activo ?? 1)==='1')>Activo · puede iniciar sesión</option><option value="0" @selected((string)old('activo', $usuario->activo ?? 1)==='0')>Inactivo · acceso suspendido</option></select></div>
            </div>
        </section>

        <section class="user-form-section">
            <header><span><i class="bi bi-shield-lock"></i></span><div><h2>Rol y permisos</h2><p>El menú y las rutas se adaptarán automáticamente a este rol.</p></div></header>
            <div class="user-form-roles">
                @foreach([
                    'admin' => ['Administrador','Acceso total, configuración, usuarios y permisos.','command','admin'],
                    'recepcionista' => ['Recepción','Reservas, huéspedes, caja y atención diaria.','bell','reception'],
                    'housekeeping' => ['Housekeeping','Limpieza, inspección y estado de habitaciones.','stars','housekeeping'],
                ] as $value => [$label,$description,$icon,$tone])
                    <label class="is-{{ $tone }}"><input type="radio" name="rol" value="{{ $value }}" @checked($selectedRole===$value)><span><i class="bi bi-{{ $icon }}"></i><strong>{{ $label }}</strong><small>{{ $description }}</small><b><i class="bi bi-check2"></i></b></span></label>
                @endforeach
            </div>
            @error('rol')<div class="text-danger small mt-2">{{ $message }}</div>@enderror
            <a href="{{ route('roles') }}" class="user-form-permissions-link"><i class="bi bi-sliders"></i><span><strong>Configurar permisos detallados</strong><small>Define qué módulos puede ver y utilizar cada rol.</small></span><i class="bi bi-arrow-right"></i></a>
        </section>

        <section class="user-form-section user-extra-permissions">
            <header><span><i class="bi bi-person-check"></i></span><div><h2>Permisos especiales</h2><p>Agrega accesos puntuales sin cambiar el rol principal del usuario.</p></div></header>
            <div class="user-extra-permissions-note"><i class="bi bi-info-circle"></i><span>Los permisos marcados aquí se suman al rol. Si eliges Administrador, ya tendrá acceso total.</span></div>
            <div class="user-extra-permissions-grid">
                @foreach($permissionsCatalog as $group => $permissions)
                    <div class="user-extra-permissions-group">
                        <h3>{{ $group }}</h3>
                        @foreach($permissions as $permission => $label)
                            <label data-permission="{{ $permission }}">
                                <input type="checkbox" name="permission_overrides[]" value="{{ $permission }}" @checked(in_array($permission, $overridePermissions, true))>
                                <span><i class="bi bi-{{ $permissionIcons[$permission] ?? 'check2-square' }}"></i><strong>{{ $label }}</strong><small data-role-included>Acceso extra</small></span>
                            </label>
                        @endforeach
                    </div>
                @endforeach
            </div>
        </section>

        <section class="user-form-section">
            <header><span><i class="bi bi-key"></i></span><div><h2>{{ $usuario->exists ? 'Cambiar contraseña' : 'Contraseña inicial' }}</h2><p>{{ $usuario->exists ? 'Déjala vacía para conservar la contraseña actual.' : 'Debe tener al menos ocho caracteres.' }}</p></div></header>
            <div class="row g-3">
                <div class="col-md-6"><label class="form-label" for="password">{{ $usuario->exists ? 'Nueva contraseña' : 'Contraseña *' }}</label><input id="password" type="password" name="password" class="form-control @error('password') is-invalid @enderror" {{ $usuario->exists ? '' : 'required' }} autocomplete="new-password">@error('password')<div class="invalid-feedback">{{ $message }}</div>@enderror</div>
                <div class="col-md-6"><label class="form-label" for="password_confirmation">Confirmar contraseña</label><input id="password_confirmation" type="password" name="password_confirmation" class="form-control" {{ $usuario->exists ? '' : 'required' }} autocomplete="new-password"></div>
            </div>
        </section>
    </div>

    <aside class="user-form-aside">
        <div class="user-form-preview"><span class="user-avatar is-{{ $selectedRole === 'admin' ? 'admin' : ($selectedRole === 'housekeeping' ? 'housekeeping' : 'reception') }}">{{ mb_strtoupper(mb_substr(old('name', $usuario->name ?: 'U'), 0, 1)) }}</span><small>VISTA PREVIA</small><strong>{{ old('name', $usuario->name ?: 'Nuevo usuario') }}</strong><p>{{ old('email', $usuario->email ?: 'correo@hotel.com') }}</p><span class="user-status {{ (bool)old('activo', $usuario->activo ?? true) ? 'is-active' : 'is-inactive' }}"><i></i>{{ (bool)old('activo', $usuario->activo ?? true) ? 'Activo' : 'Inactivo' }}</span></div>
        <div class="user-form-safety"><i class="bi bi-info-circle"></i><p>Los cambios de rol y estado quedan registrados en el historial de actividad.</p></div>
        <button class="btn btn-primary"><i class="bi bi-check2-circle"></i> {{ $usuario->exists ? 'Guardar cambios' : 'Crear usuario' }}</button>
        <a href="{{ route('usuarios.index') }}" class="btn btn-light">Cancelar</a>
    </aside>
</form>
@endsection

@push('scripts')
<script>
(() => {
    const rolePermissions = @json($rolePermissionsByRole);
    const roleInputs = [...document.querySelectorAll('input[name="rol"]')];
    const permissionRows = [...document.querySelectorAll('[data-permission]')];

    const refreshPermissions = () => {
        const role = roleInputs.find(input => input.checked)?.value || 'recepcionista';
        const included = rolePermissions[role] || [];
        permissionRows.forEach(row => {
            const permission = row.dataset.permission;
            const checkbox = row.querySelector('input');
            const helper = row.querySelector('[data-role-included]');
            const isIncluded = included.includes(permission);
            row.classList.toggle('is-role-included', isIncluded);
            checkbox.disabled = role === 'admin' || isIncluded;
            if (isIncluded || role === 'admin') checkbox.checked = false;
            helper.textContent = role === 'admin' ? 'Administrador ya puede' : (isIncluded ? 'Incluido en el rol' : 'Acceso extra');
        });
    };

    roleInputs.forEach(input => input.addEventListener('change', refreshPermissions));
    refreshPermissions();
})();
</script>
@endpush
