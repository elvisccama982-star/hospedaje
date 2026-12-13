@extends('layouts.app')
@section('title', 'Configuración')
@section('breadcrumb', 'Inicio / Configuración')

@section('content')
@php
    $camposCompletos = collect(['nombre_hotel', 'ruc', 'direccion', 'telefono', 'email'])->filter(fn ($campo) => filled($config[$campo] ?? null))->count();
@endphp
<section class="general-config-page">
<div class="general-config-heading"><div><span class="general-config-eyebrow"><i class="bi bi-gear-wide-connected"></i> Preferencias del hospedaje</span><h1 class="hp-pagetitle mb-1">Configuración del sistema</h1><p>Personaliza los datos que utiliza tu hotel en reservas, comprobantes y comunicaciones.</p></div><div class="d-flex align-items-center gap-2 flex-wrap justify-content-end"><a href="{{ route('perudevs.config') }}" class="btn btn-sm btn-outline-primary"><i class="bi bi-person-vcard me-1"></i> Configurar API RENIEC</a><span class="general-config-progress"><i class="bi bi-check2-circle"></i> {{ $camposCompletos }}/5 datos principales completos</span></div></div>

<form method="POST" action="{{ route('configuracion.update') }}">
    @csrf @method('PUT')
    <div class="row g-3">
        <div class="col-lg-7">
            <div class="card general-config-card">
                <div class="card-header"><div class="general-config-card-title"><span class="general-config-section-icon is-blue"><i class="bi bi-building"></i></span><div><strong>Datos del establecimiento</strong><small>Información visible para tus huéspedes</small></div></div></div>
                <div class="card-body row g-3">
                    <div class="col-md-12">
                        <label class="form-label">Nombre del hotel *</label>
                        <input name="nombre_hotel" value="{{ old('nombre_hotel', $config['nombre_hotel'] ?? '') }}" class="form-control @error('nombre_hotel') is-invalid @enderror">
                        @error('nombre_hotel')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    </div>
                    <div class="col-md-6">
                        <label class="form-label">RUC</label>
                        <input name="ruc" value="{{ old('ruc', $config['ruc'] ?? '') }}" class="form-control">
                    </div>
                    <div class="col-md-6">
                        <label class="form-label">Teléfono</label>
                        <input name="telefono" value="{{ old('telefono', $config['telefono'] ?? '') }}" class="form-control">
                    </div>
                    <div class="col-md-12">
                        <label class="form-label">Dirección</label>
                        <input name="direccion" value="{{ old('direccion', $config['direccion'] ?? '') }}" class="form-control">
                    </div>
                    <div class="col-md-12">
                        <label class="form-label">Email de contacto</label>
                        <input type="email" name="email" value="{{ old('email', $config['email'] ?? '') }}" class="form-control @error('email') is-invalid @enderror">
                        @error('email')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    </div>
                </div>
            </div>
        </div>
        <div class="col-lg-5">
            <div class="card general-config-card">
                <div class="card-header"><div class="general-config-card-title"><span class="general-config-section-icon is-purple"><i class="bi bi-sliders"></i></span><div><strong>Parámetros operativos</strong><small>Moneda, impuestos y horarios</small></div></div></div>
                <div class="card-body row g-3">
                    <div class="col-6">
                        <label class="form-label">Símbolo moneda *</label>
                        <input name="simbolo_moneda" value="{{ old('simbolo_moneda', $config['simbolo_moneda'] ?? 'S/') }}" class="form-control">
                    </div>
                    <div class="col-6">
                        <label class="form-label">IGV (%) *</label>
                        <input type="number" step="0.01" name="igv" value="{{ old('igv', $config['igv'] ?? '18') }}" class="form-control">
                    </div>
                    <div class="col-6">
                        <label class="form-label">Hora check-in</label>
                        <input type="time" name="checkin_hora" value="{{ old('checkin_hora', $config['checkin_hora'] ?? '14:00') }}" class="form-control">
                    </div>
                    <div class="col-6">
                        <label class="form-label">Hora check-out</label>
                        <input type="time" name="checkout_hora" value="{{ old('checkout_hora', $config['checkout_hora'] ?? '12:00') }}" class="form-control">
                    </div>
                </div>
            </div>
            <div class="general-config-preview"><span><i class="bi bi-eye"></i></span><div><small>Vista rápida</small><strong>{{ $config['nombre_hotel'] ?? 'Nombre de tu hospedaje' }}</strong><em>{{ $config['simbolo_moneda'] ?? 'S/' }} · IGV {{ $config['igv'] ?? '18' }}% · Check-in {{ $config['checkin_hora'] ?? '14:00' }}</em></div></div>
        </div>
    </div>
    <div class="card general-config-save"><div><strong>¿Todo listo?</strong><small>Los cambios se aplicarán en todo el sistema.</small></div><div class="d-flex gap-2"><a href="{{ route('dashboard') }}" class="btn btn-light">Cancelar</a><button class="btn btn-primary general-config-save-button"><i class="bi bi-check-lg me-1"></i> Guardar configuración</button></div></div>
</form>
</section>
@endsection

@push('scripts')
<script>
document.querySelector('form[action="{{ route('configuracion.update') }}"]')?.addEventListener('submit', event => { const button = event.currentTarget.querySelector('.general-config-save-button'); if (!button) return; button.disabled = true; button.innerHTML = '<span class="spinner-border spinner-border-sm me-1"></span> Guardando…'; });
const preview = document.querySelector('.general-config-preview');
['nombre_hotel','simbolo_moneda','igv','checkin_hora'].forEach(name => document.querySelector(`[name="${name}"]`)?.addEventListener('input', () => { if (name === 'nombre_hotel') preview?.querySelector('strong') && (preview.querySelector('strong').textContent = document.querySelector(`[name="${name}"]`).value || 'Nombre de tu hospedaje'); }));
</script>
@endpush
