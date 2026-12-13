@extends('layouts.app')
@section('title', 'Seguridad de la cuenta')
@section('breadcrumb', 'Inicio / Mi cuenta / Seguridad')

@section('content')
<div class="hp-page-header user-security-header">
    <div><a href="{{ route('cuenta') }}" class="hp-back-link"><i class="bi bi-arrow-left"></i> Volver a mi cuenta</a><h1 class="hp-pagetitle">Autenticación en dos pasos</h1><p>Protege tu acceso con una aplicación como Google Authenticator, Microsoft Authenticator o Authy.</p></div>
    <span class="user-security-status {{ $user->hasTwoFactorEnabled() ? 'is-enabled' : '' }}"><i class="bi bi-{{ $user->hasTwoFactorEnabled() ? 'shield-check' : 'shield-exclamation' }}"></i>{{ $user->hasTwoFactorEnabled() ? 'Protección activa' : 'Pendiente de activar' }}</span>
</div>

@if (session('recovery_codes'))
<section class="user-recovery-panel">
    <div><i class="bi bi-key-fill"></i><span><strong>Guarda estos códigos de recuperación</strong><small>Se muestran una sola vez. Cada código sirve para un único acceso.</small></span></div>
    <div class="user-recovery-grid">@foreach(session('recovery_codes') as $code)<code>{{ $code }}</code>@endforeach</div>
</section>
@endif

@if (! $user->hasTwoFactorEnabled())
<section class="user-security-setup">
    <div class="user-security-steps">
        <span><b>1</b><strong>Escanea el código</strong><small>Abre tu aplicación autenticadora y agrega una cuenta.</small></span>
        <span><b>2</b><strong>Confirma el código</strong><small>Ingresa los seis dígitos generados por la aplicación.</small></span>
        <span><b>3</b><strong>Guarda la recuperación</strong><small>Conserva los códigos en un lugar seguro.</small></span>
    </div>
    <div class="user-security-config">
        <div class="user-qr-card"><div class="user-qr-frame" aria-label="Código QR para autenticación">{!! $qrSvg !!}</div><small>¿No puedes escanearlo?</small><code id="twoFactorSecret">{{ $secret }}</code><button type="button" id="copyTwoFactorSecret"><i class="bi bi-copy"></i> Copiar clave</button></div>
        <form method="POST" action="{{ route('cuenta.2fa.enable') }}" class="user-security-form">@csrf<h2>Verificar configuración</h2><p>El código cambia cada 30 segundos.</p><label class="form-label" for="code">Código de seis dígitos</label><input id="code" name="code" inputmode="numeric" autocomplete="one-time-code" maxlength="6" class="form-control @error('code') is-invalid @enderror" placeholder="000000" required>@error('code')<div class="invalid-feedback">{{ $message }}</div>@enderror<button class="btn btn-primary"><i class="bi bi-shield-check"></i> Activar protección</button></form>
    </div>
</section>
@else
<section class="user-security-active-grid">
    <article><span class="user-security-active-icon"><i class="bi bi-shield-fill-check"></i></span><div><h2>Tu cuenta está protegida</h2><p>Desde {{ $user->two_factor_confirmed_at?->format('d/m/Y H:i') }}. Se solicitará un código adicional cada vez que inicies sesión.</p></div></article>
    <form method="POST" action="{{ route('cuenta.2fa.regenerate') }}">@csrf<h3>Regenerar códigos</h3><p>Invalida los códigos anteriores y crea ocho nuevos.</p><input type="password" name="current_password" class="form-control" placeholder="Contraseña actual" required><input name="code" class="form-control" placeholder="Código 2FA o recuperación" required><button class="btn btn-outline-primary"><i class="bi bi-arrow-repeat"></i> Regenerar códigos</button></form>
    <form method="POST" action="{{ route('cuenta.2fa.disable') }}" data-confirm="¿Desactivar la autenticación de dos pasos de tu cuenta?">@csrf @method('DELETE')<h3>Desactivar protección</h3><p>Tu cuenta volverá a depender únicamente de la contraseña.</p><input type="password" name="current_password" class="form-control" placeholder="Contraseña actual" required><input name="code" class="form-control" placeholder="Código 2FA o recuperación" required><button class="btn btn-outline-danger"><i class="bi bi-shield-x"></i> Desactivar 2FA</button></form>
</section>
@endif
@endsection

@if (! $user->hasTwoFactorEnabled())
@push('scripts')
<script>
    document.getElementById('copyTwoFactorSecret').addEventListener('click', async event => { await navigator.clipboard.writeText(document.getElementById('twoFactorSecret').textContent.trim()); event.currentTarget.innerHTML='<i class="bi bi-check2"></i> Copiado'; });
</script>
@endpush
@endif
