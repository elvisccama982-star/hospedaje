@extends('layouts.plataforma')
@section('title', 'Nueva empresa')

@section('content')
<section class="platform-create-page">
    <div class="platform-create-hero">
        <div><span class="platform-eyebrow"><i class="bi bi-building-add"></i> Alta de cliente</span><h1 class="hp-pagetitle mb-1">Crear una nueva empresa</h1><p>Configura el hotel, asigna su plan y crea el primer administrador en un solo paso.</p></div>
        <a href="{{ route('plataforma.empresas.index') }}" class="btn btn-light"><i class="bi bi-arrow-left me-1"></i> Volver a empresas</a>
    </div>

    @if ($errors->any())
        <div class="alert alert-danger platform-form-alert"><i class="bi bi-exclamation-triangle me-2"></i><div><strong>Revisa los datos del formulario</strong><ul class="mb-0 mt-1">@foreach ($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul></div></div>
    @endif

    <form method="POST" action="{{ route('plataforma.empresas.store') }}" class="row g-4">
        @csrf
        <div class="col-xl-7">
            <div class="card platform-create-card">
                <div class="card-header"><div class="platform-create-section-title"><span>01</span><div><strong>Datos de la empresa</strong><small>Información visible en el panel del hotel.</small></div></div></div>
                <div class="card-body row g-3">
                    <div class="col-12"><label class="platform-form-label">Nombre comercial *</label><input name="empresa_nombre" value="{{ old('empresa_nombre') }}" class="form-control" placeholder="Ej. Hotel Casa Blanca" required></div>
                    <div class="col-md-6"><label class="platform-form-label">RUC</label><input name="ruc" value="{{ old('ruc') }}" class="form-control" placeholder="20123456789"></div>
                    <div class="col-md-6"><label class="platform-form-label">Teléfono</label><input name="empresa_telefono" value="{{ old('empresa_telefono') }}" class="form-control" placeholder="+51 999 000 000"></div>
                    <div class="col-12"><label class="platform-form-label">Dirección</label><input name="empresa_direccion" value="{{ old('empresa_direccion') }}" class="form-control" placeholder="Dirección del hotel"></div>
                    <div class="col-12"><div class="platform-form-tip"><i class="bi bi-lightbulb"></i><span>El nombre se usará para generar una dirección pública de reservas y la identidad del hotel.</span></div></div>
                </div>
            </div>

            <div class="card platform-create-card mt-4">
                <div class="card-header"><div class="platform-create-section-title"><span>02</span><div><strong>Administrador principal</strong><small>Será la primera persona con acceso completo.</small></div></div></div>
                <div class="card-body row g-3">
                    <div class="col-md-6"><label class="platform-form-label">Nombre completo *</label><input name="name" value="{{ old('name') }}" class="form-control" placeholder="Nombre del administrador" required></div>
                    <div class="col-md-6"><label class="platform-form-label">Correo de acceso *</label><input type="email" name="email" value="{{ old('email') }}" class="form-control" placeholder="admin@hotel.com" required></div>
                    <div class="col-md-6"><label class="platform-form-label">Contraseña *</label><div class="input-group"><input type="password" name="password" class="form-control" minlength="6" required><button type="button" class="btn btn-light platform-password-toggle" data-target="input[name=password]"><i class="bi bi-eye"></i></button></div></div>
                    <div class="col-md-6"><label class="platform-form-label">Confirmar contraseña *</label><input type="password" name="password_confirmation" class="form-control" minlength="6" required></div>
                    <div class="col-12"><div class="platform-form-tip is-safe"><i class="bi bi-shield-check"></i><span>El administrador podrá crear usuarios, habitaciones, reservas y gestionar la operación del hotel.</span></div></div>
                </div>
            </div>
        </div>

        <div class="col-xl-5">
            <div class="card platform-create-card platform-plan-picker">
                <div class="card-header"><div class="platform-create-section-title"><span>03</span><div><strong>Selecciona un plan</strong><small>La suscripción iniciará con 30 días de prueba.</small></div></div></div>
                <div class="card-body">
                    <div class="platform-plan-options">
                        @foreach ($planes as $plan)
                            <label class="platform-plan-option"><input type="radio" name="plan_id" value="{{ $plan->id }}" @checked(old('plan_id', $planes->first()?->id) == $plan->id)><span><strong>{{ $plan->nombre }}</strong><small>{{ $plan->descripcion ?: 'Herramientas para administrar tu hotel.' }}</small><em>S/ {{ number_format($plan->precio_mensual, 0) }} <small>/ mes</small></em></span><i class="bi bi-check-circle-fill"></i></label>
                        @endforeach
                    </div>
                </div>
            </div>
            <div class="platform-create-summary mt-4"><i class="bi bi-stars"></i><div><strong>Listo para comenzar</strong><p>Se crearán la empresa, su configuración inicial y los permisos predeterminados.</p></div></div>
            <button class="btn btn-primary btn-lg w-100 mt-4"><i class="bi bi-rocket-takeoff me-2"></i> Crear empresa</button>
        </div>
    </form>
</section>
@endsection

@push('styles')
<style>
    .platform-create-page{display:grid;gap:1rem}.platform-create-hero{display:flex;align-items:flex-end;justify-content:space-between;gap:1rem;padding:1.35rem 1.25rem;border:1px solid var(--hp-border);border-radius:1.1rem;background:radial-gradient(circle at 88% 0,rgba(var(--hp-primary-rgb),.18),transparent 28rem),linear-gradient(135deg,var(--hp-surface),var(--hp-surface-2));box-shadow:var(--hp-shadow)}.platform-create-hero p{margin:.2rem 0 0;color:var(--hp-muted);font-size:.7rem}.platform-create-card{border:1px solid var(--hp-border);border-radius:1rem;background:var(--hp-surface);box-shadow:var(--hp-shadow);overflow:hidden}.platform-create-card .card-header{padding:1rem;border-color:var(--hp-border);background:linear-gradient(135deg,var(--hp-surface),var(--hp-surface-2))}.platform-create-card .card-body{padding:1.1rem}.platform-create-section-title{display:flex;align-items:center;gap:.7rem}.platform-create-section-title>span{display:grid;place-items:center;width:32px;height:32px;border-radius:.65rem;background:var(--hp-accent-soft);color:var(--hp-primary);font-size:.65rem;font-weight:900}.platform-create-section-title strong,.platform-create-section-title small{display:block}.platform-create-section-title strong{color:var(--hp-ink);font-size:.76rem}.platform-create-section-title small{margin-top:.15rem;color:var(--hp-muted);font-size:.58rem}.platform-form-tip{display:flex;align-items:flex-start;gap:.5rem;padding:.65rem .75rem;border-radius:.7rem;background:var(--hp-surface-2);color:var(--hp-muted);font-size:.6rem;line-height:1.45}.platform-form-tip i{color:var(--hp-primary);font-size:.9rem}.platform-form-tip.is-safe{background:rgba(29,174,109,.08);color:#42806a}.platform-form-tip.is-safe i{color:#16a067}.platform-plan-options{display:grid;gap:.65rem}.platform-plan-option{position:relative;display:flex;align-items:flex-start;gap:.65rem;padding:.8rem;border:1px solid var(--hp-border);border-radius:.8rem;background:var(--hp-surface-2);cursor:pointer;transition:.18s ease}.platform-plan-option input{position:absolute;opacity:0}.platform-plan-option>span{display:block;flex:1}.platform-plan-option strong,.platform-plan-option small,.platform-plan-option em{display:block}.platform-plan-option strong{color:var(--hp-ink);font-size:.72rem}.platform-plan-option small{margin-top:.2rem;color:var(--hp-muted);font-size:.56rem;line-height:1.35}.platform-plan-option em{margin-top:.5rem;color:var(--hp-primary);font-size:.85rem;font-style:normal;font-weight:900}.platform-plan-option em small{display:inline;margin:0;color:var(--hp-muted);font-size:.55rem}.platform-plan-option>i{color:var(--hp-border);font-size:1rem}.platform-plan-option:has(input:checked){border-color:var(--hp-primary);background:var(--hp-accent-soft);box-shadow:0 0 0 3px rgba(var(--hp-primary-rgb),.08)}.platform-plan-option:has(input:checked)>i{color:var(--hp-primary)}.platform-create-summary{display:flex;gap:.7rem;padding:1rem;border:1px solid rgba(var(--hp-primary-rgb),.2);border-radius:1rem;background:linear-gradient(135deg,var(--hp-accent-soft),var(--hp-surface));color:var(--hp-primary)}.platform-create-summary>i{font-size:1.2rem}.platform-create-summary strong{display:block;color:var(--hp-ink);font-size:.72rem}.platform-create-summary p{margin:.25rem 0 0;color:var(--hp-muted);font-size:.6rem;line-height:1.45}.platform-form-alert{display:flex;align-items:flex-start;font-size:.65rem}.platform-password-toggle{border-color:var(--hp-border)}@media(max-width:767px){.platform-create-hero{align-items:flex-start;flex-direction:column}.platform-create-hero .btn{width:100%}}
</style>
@endpush

@push('scripts')
<script>
document.querySelectorAll('.platform-password-toggle').forEach(button => button.addEventListener('click', () => { const input = document.querySelector(button.dataset.target); input.type = input.type === 'password' ? 'text' : 'password'; button.querySelector('i').className = input.type === 'password' ? 'bi bi-eye' : 'bi bi-eye-slash'; }));
</script>
@endpush
