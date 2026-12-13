@extends('layouts.app')
@section('title', 'Mi cuenta')
@section('breadcrumb', 'Inicio / Mi cuenta')

@php
    $initials = collect(explode(' ', trim($user->name)))
        ->filter()
        ->take(2)
        ->map(fn ($part) => mb_substr($part, 0, 1))
        ->implode('');
    $roleLabels = [
        'admin' => ['Administrador', 'Acceso total al sistema.', 'shield-check', 'admin'],
        'recepcion' => ['Recepción', 'Reservas, huéspedes, caja y atención diaria.', 'bell', 'reception'],
        'housekeeping' => ['Housekeeping', 'Limpieza y preparación de habitaciones.', 'stars', 'housekeeping'],
    ];
    $role = $roleLabels[$user->rol] ?? [ucfirst($user->rol), 'Rol personalizado del sistema.', 'person-badge', 'custom'];
    $lastLogin = $user->last_login_at?->format('d/m/Y H:i') ?? 'Sin registro';
    $lastSeen = $user->last_seen_at?->diffForHumans() ?? 'Sin actividad reciente';
@endphp

@section('content')
<div class="account-page">
    <div class="account-header">
        <div>
            <span class="account-eyebrow"><i class="bi bi-person-circle"></i> Perfil personal</span>
            <h1 class="hp-pagetitle mb-1">Mi cuenta</h1>
            <p>Actualiza tus datos, cambia tu contraseña y refuerza la seguridad de tu acceso.</p>
        </div>
        <a href="{{ route('cuenta.2fa') }}" class="btn {{ $user->hasTwoFactorEnabled() ? 'btn-outline-primary' : 'btn-primary' }}">
            <i class="bi bi-shield-check"></i> {{ $user->hasTwoFactorEnabled() ? 'Administrar 2FA' : 'Activar 2FA' }}
        </a>
    </div>

    <section class="account-hero">
        <article class="account-profile-card">
            <span class="account-avatar">{{ $initials ?: 'U' }}</span>
            <div>
                <span class="account-role-chip is-{{ $role[3] }}"><i class="bi bi-{{ $role[2] }}"></i> {{ $role[0] }}</span>
                <h2>{{ $user->name }}</h2>
                <p>{{ $user->email }}</p>
            </div>
            <div class="account-profile-meta">
                <span><i class="bi bi-building"></i><strong>{{ $user->empresa?->nombre ?? 'Sin empresa' }}</strong><small>Hotel / empresa</small></span>
                <span><i class="bi bi-activity"></i><strong>{{ $user->isOnline() ? 'En línea' : $lastSeen }}</strong><small>Actividad</small></span>
                <span><i class="bi bi-clock-history"></i><strong>{{ $lastLogin }}</strong><small>Último acceso</small></span>
            </div>
        </article>

        <article class="account-security-card">
            <header>
                <span><i class="bi bi-shield-lock"></i></span>
                <div>
                    <h2>Seguridad</h2>
                    <p>Estado de protección de tu cuenta.</p>
                </div>
            </header>
            <div class="account-security-body">
                <span class="account-security-status {{ $user->hasTwoFactorEnabled() ? 'is-enabled' : 'is-warning' }}">
                    <i class="bi bi-{{ $user->hasTwoFactorEnabled() ? 'check-circle-fill' : 'exclamation-triangle' }}"></i>
                    {{ $user->hasTwoFactorEnabled() ? '2FA activo' : '2FA sin activar' }}
                </span>
                <p>{{ $user->hasTwoFactorEnabled() ? 'Tu cuenta solicita un código adicional al iniciar sesión.' : 'Activa la autenticación en dos pasos para proteger el acceso al panel del hotel.' }}</p>
                <a href="{{ route('cuenta.2fa') }}" class="btn {{ $user->hasTwoFactorEnabled() ? 'btn-outline-primary' : 'btn-primary' }} w-100">
                    <i class="bi bi-shield-check"></i> {{ $user->hasTwoFactorEnabled() ? 'Gestionar seguridad' : 'Configurar ahora' }}
                </a>
            </div>
        </article>
    </section>

    <form method="POST" action="{{ route('cuenta.update') }}" class="account-form-layout">
        @csrf @method('PUT')

        <main class="account-form-main">
            <section class="account-form-card">
                <header>
                    <span><i class="bi bi-person-lines-fill"></i></span>
                    <div>
                        <h2>Datos personales</h2>
                        <p>Estos datos identifican tu usuario dentro del sistema.</p>
                    </div>
                </header>
                <div class="account-form-grid">
                    <div class="account-field">
                        <label>Nombre completo *</label>
                        <input name="name" value="{{ old('name', $user->name) }}" class="form-control @error('name') is-invalid @enderror" placeholder="Tu nombre">
                        @error('name')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    </div>
                    <div class="account-field">
                        <label>Correo *</label>
                        <input type="email" name="email" value="{{ old('email', $user->email) }}" class="form-control @error('email') is-invalid @enderror" placeholder="correo@hotel.com">
                        @error('email')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    </div>
                    <div class="account-field">
                        <label>Teléfono</label>
                        <input name="telefono" value="{{ old('telefono', $user->telefono) }}" class="form-control" placeholder="Ej. 999 999 999">
                    </div>
                    <div class="account-role-info">
                        <i class="bi bi-{{ $role[2] }}"></i>
                        <div>
                            <small>Rol asignado</small>
                            <strong>{{ $role[0] }}</strong>
                            <span>{{ $role[1] }}</span>
                        </div>
                    </div>
                </div>
            </section>

            <section class="account-form-card">
                <header>
                    <span><i class="bi bi-key"></i></span>
                    <div>
                        <h2>Cambiar contraseña</h2>
                        <p>Déjalo vacío si no deseas actualizar tu contraseña.</p>
                    </div>
                </header>
                <div class="account-form-grid">
                    <div class="account-field">
                        <label>Contraseña actual</label>
                        <div class="account-password-field">
                            <input type="password" name="current_password" class="form-control @error('current_password') is-invalid @enderror" autocomplete="current-password">
                            <button type="button" data-toggle-password><i class="bi bi-eye"></i></button>
                            @error('current_password')<div class="invalid-feedback">{{ $message }}</div>@enderror
                        </div>
                    </div>
                    <div class="account-field">
                        <label>Nueva contraseña</label>
                        <div class="account-password-field">
                            <input type="password" name="password" class="form-control @error('password') is-invalid @enderror" autocomplete="new-password" data-password-strength>
                            <button type="button" data-toggle-password><i class="bi bi-eye"></i></button>
                            @error('password')<div class="invalid-feedback">{{ $message }}</div>@enderror
                        </div>
                    </div>
                    <div class="account-field">
                        <label>Confirmar nueva contraseña</label>
                        <div class="account-password-field">
                            <input type="password" name="password_confirmation" class="form-control" autocomplete="new-password">
                            <button type="button" data-toggle-password><i class="bi bi-eye"></i></button>
                        </div>
                    </div>
                    <div class="account-password-meter">
                        <span><i class="bi bi-shield-check"></i> Seguridad de contraseña</span>
                        <div><b data-password-meter></b></div>
                        <small data-password-label>Ingresa una nueva contraseña para medirla.</small>
                    </div>
                </div>
            </section>

            <div class="account-save-bar">
                <div>
                    <span><i class="bi bi-check2-circle"></i></span>
                    <div><strong>Cambios de cuenta</strong><small>Se guardarán solo tus datos personales y contraseña.</small></div>
                </div>
                <button class="btn btn-primary"><i class="bi bi-check-lg"></i> Guardar cambios</button>
            </div>
        </main>

        <aside class="account-side">
            <article class="account-info-card">
                <h2><i class="bi bi-info-circle"></i> Información rápida</h2>
                <div>
                    <span><small>Correo verificado</small><strong>{{ $user->email_verified_at ? 'Sí' : 'Pendiente' }}</strong></span>
                    <span><small>Estado</small><strong>{{ $user->activo ? 'Activo' : 'Inactivo' }}</strong></span>
                    <span><small>Teléfono</small><strong>{{ $user->telefono ?: 'No registrado' }}</strong></span>
                </div>
            </article>

            <article class="account-help-card">
                <h2><i class="bi bi-lightbulb"></i> Recomendación</h2>
                <p>Usa una contraseña única y activa 2FA, especialmente si este usuario puede cobrar, anular facturas o gestionar permisos.</p>
            </article>
        </aside>
    </form>
</div>
@endsection

@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', () => {
    document.querySelectorAll('[data-toggle-password]').forEach(button => {
        button.addEventListener('click', () => {
            const input = button.parentElement.querySelector('input');
            if (!input) return;
            const visible = input.type === 'text';
            input.type = visible ? 'password' : 'text';
            button.innerHTML = `<i class="bi bi-${visible ? 'eye' : 'eye-slash'}"></i>`;
        });
    });

    const strengthInput = document.querySelector('[data-password-strength]');
    const meter = document.querySelector('[data-password-meter]');
    const label = document.querySelector('[data-password-label]');
    if (strengthInput && meter && label) {
        strengthInput.addEventListener('input', () => {
            const value = strengthInput.value;
            let score = 0;
            if (value.length >= 6) score++;
            if (value.length >= 10) score++;
            if (/[A-Z]/.test(value) && /[a-z]/.test(value)) score++;
            if (/\d/.test(value)) score++;
            if (/[^A-Za-z0-9]/.test(value)) score++;
            const percent = value ? Math.min(100, score * 20) : 0;
            meter.style.width = `${percent}%`;
            meter.className = score >= 4 ? 'is-strong' : (score >= 3 ? 'is-medium' : 'is-weak');
            label.textContent = !value ? 'Ingresa una nueva contraseña para medirla.' : (score >= 4 ? 'Fuerte: buena protección.' : (score >= 3 ? 'Media: puedes mejorarla con símbolos o más caracteres.' : 'Débil: usa más caracteres, números y símbolos.'));
        });
    }
});
</script>
@endpush
