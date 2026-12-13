@extends('layouts.app')
@section('title', $tarifa->exists ? 'Editar Temporada' : 'Nueva Temporada')
@section('breadcrumb', 'Inicio / Tarifas Temporada / ' . ($tarifa->exists ? 'Editar' : 'Nueva'))

@php
    $isEdit = $tarifa->exists;
    $tipoActual = old('tipo', $tarifa->tipo ?? 'alta');
    $ajusteTipoActual = old('ajuste_tipo', $tarifa->ajuste_tipo ?? 'porcentaje');
    $activoActual = old('activo', $tarifa->activo ?? 1);
@endphp

@section('content')
<div class="rate-form-page">
    <div class="rate-form-header">
        <div>
            <span class="rate-form-eyebrow"><i class="bi bi-tags"></i> {{ $isEdit ? 'Editar regla' : 'Nueva regla de precio' }}</span>
            <h1 class="hp-pagetitle mb-1">{{ $isEdit ? 'Editar temporada' : 'Nueva temporada' }}</h1>
            <p>Define cuándo aplica la temporada y cuánto debe subir o bajar la tarifa sugerida al crear reservas.</p>
        </div>
        <a href="{{ route('tarifas.index') }}" class="btn btn-light"><i class="bi bi-arrow-left"></i> Volver</a>
    </div>

    <form method="POST" action="{{ $isEdit ? route('tarifas.update', $tarifa) : route('tarifas.store') }}" class="rate-form-layout">
        @csrf
        @if ($isEdit) @method('PUT') @endif

        <main class="rate-form-main">
            <section class="rate-form-card">
                <header>
                    <span><i class="bi bi-pencil-square"></i></span>
                    <div>
                        <h2>Información principal</h2>
                        <p>Nombre y tipo de temporada para identificarla rápido.</p>
                    </div>
                </header>
                <div class="rate-form-grid">
                    <div class="rate-field is-wide">
                        <label>Nombre de la temporada *</label>
                        <input name="nombre" value="{{ old('nombre', $tarifa->nombre) }}" class="form-control @error('nombre') is-invalid @enderror" placeholder="Ej. Temporada Alta - Fiestas Patrias">
                        @error('nombre')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    </div>

                    <div class="rate-field">
                        <label>Tipo *</label>
                        <div class="rate-type-options">
                            @foreach (['alta'=>['Alta','graph-up-arrow'], 'baja'=>['Baja','graph-down-arrow'], 'especial'=>['Especial','stars']] as $value => [$label, $icon])
                                <label>
                                    <input type="radio" name="tipo" value="{{ $value }}" @checked($tipoActual === $value)>
                                    <span><i class="bi bi-{{ $icon }}"></i><strong>{{ $label }}</strong></span>
                                </label>
                            @endforeach
                        </div>
                    </div>
                </div>
            </section>

            <section class="rate-form-card">
                <header>
                    <span><i class="bi bi-calendar-range"></i></span>
                    <div>
                        <h2>Vigencia</h2>
                        <p>El ajuste se aplicará si el check-in cae dentro de estas fechas.</p>
                    </div>
                </header>
                <div class="rate-form-grid is-three">
                    <div class="rate-field">
                        <label>Desde *</label>
                        <input type="date" name="fecha_inicio" value="{{ old('fecha_inicio', optional($tarifa->fecha_inicio)->format('Y-m-d')) }}" class="form-control @error('fecha_inicio') is-invalid @enderror" data-rate-start>
                        @error('fecha_inicio')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    </div>
                    <div class="rate-field">
                        <label>Hasta *</label>
                        <input type="date" name="fecha_fin" value="{{ old('fecha_fin', optional($tarifa->fecha_fin)->format('Y-m-d')) }}" class="form-control @error('fecha_fin') is-invalid @enderror" data-rate-end>
                        @error('fecha_fin')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    </div>
                    <div class="rate-field">
                        <label>Estado *</label>
                        <select name="activo" class="form-select" data-rate-active>
                            <option value="1" @selected((int) $activoActual === 1)>Activa</option>
                            <option value="0" @selected((int) $activoActual === 0)>Inactiva</option>
                        </select>
                    </div>
                </div>
            </section>

            <section class="rate-form-card">
                <header>
                    <span><i class="bi bi-percent"></i></span>
                    <div>
                        <h2>Ajuste de precio</h2>
                        <p>Usa valores positivos para recargo y negativos para descuento.</p>
                    </div>
                </header>
                <div class="rate-form-grid is-two">
                    <div class="rate-field">
                        <label>Tipo de ajuste *</label>
                        <div class="rate-adjust-options">
                            <label>
                                <input type="radio" name="ajuste_tipo" value="porcentaje" @checked($ajusteTipoActual === 'porcentaje') data-rate-adjust-type>
                                <span><i class="bi bi-percent"></i><strong>Porcentaje</strong><small>Ej. +20% o -10%</small></span>
                            </label>
                            <label>
                                <input type="radio" name="ajuste_tipo" value="fijo" @checked($ajusteTipoActual === 'fijo') data-rate-adjust-type>
                                <span><i class="bi bi-cash"></i><strong>Monto fijo</strong><small>Ej. +S/ 30 o -S/ 15</small></span>
                            </label>
                        </div>
                    </div>
                    <div class="rate-field">
                        <label>Valor del ajuste *</label>
                        <div class="input-group rate-value-input">
                            <span class="input-group-text" data-rate-symbol>{{ $ajusteTipoActual === 'fijo' ? 'S/' : '%' }}</span>
                            <input type="number" step="0.01" name="ajuste_valor" value="{{ old('ajuste_valor', $tarifa->ajuste_valor) }}" class="form-control @error('ajuste_valor') is-invalid @enderror" placeholder="Ej. 20 o -10" data-rate-value>
                            @error('ajuste_valor')<div class="invalid-feedback">{{ $message }}</div>@enderror
                        </div>
                        <small>Si colocas negativo, funcionará como descuento.</small>
                    </div>
                </div>
            </section>

            <div class="rate-form-actions">
                <button class="btn btn-primary"><i class="bi bi-check-lg"></i> {{ $isEdit ? 'Guardar cambios' : 'Crear temporada' }}</button>
                <a href="{{ route('tarifas.index') }}" class="btn btn-light">Cancelar</a>
            </div>
        </main>

        <aside class="rate-form-side">
            <article class="rate-preview-card">
                <header>
                    <span><i class="bi bi-eye"></i></span>
                    <div>
                        <h2>Vista previa</h2>
                        <p>Simulación con una habitación de S/ 100.00.</p>
                    </div>
                </header>
                <div class="rate-preview-body">
                    <div class="rate-preview-type" data-rate-preview-type>Temporada alta</div>
                    <strong data-rate-preview-price>S/ 100.00</strong>
                    <small data-rate-preview-adjust>Sin ajuste aplicado todavía</small>
                    <div class="rate-preview-period">
                        <span><i class="bi bi-calendar-event"></i><b data-rate-preview-period>Selecciona fechas</b></span>
                        <span><i class="bi bi-toggle-on"></i><b data-rate-preview-status>{{ (int) $activoActual === 1 ? 'Activa' : 'Inactiva' }}</b></span>
                    </div>
                </div>
            </article>

            <article class="rate-help-card">
                <h2><i class="bi bi-lightbulb"></i> Recomendación</h2>
                <ul>
                    <li>Alta: feriados, eventos o fines de semana con demanda.</li>
                    <li>Baja: días con poca ocupación para incentivar reservas.</li>
                    <li>Especial: campañas puntuales o fechas internas del hotel.</li>
                </ul>
            </article>
        </aside>
    </form>
</div>
@endsection

@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', () => {
    const typeLabels = { alta: 'Temporada alta', baja: 'Temporada baja', especial: 'Temporada especial' };
    const adjustTypes = document.querySelectorAll('[data-rate-adjust-type]');
    const typeInputs = document.querySelectorAll('input[name="tipo"]');
    const valueInput = document.querySelector('[data-rate-value]');
    const symbol = document.querySelector('[data-rate-symbol]');
    const startInput = document.querySelector('[data-rate-start]');
    const endInput = document.querySelector('[data-rate-end]');
    const activeInput = document.querySelector('[data-rate-active]');
    const previewType = document.querySelector('[data-rate-preview-type]');
    const previewPrice = document.querySelector('[data-rate-preview-price]');
    const previewAdjust = document.querySelector('[data-rate-preview-adjust]');
    const previewPeriod = document.querySelector('[data-rate-preview-period]');
    const previewStatus = document.querySelector('[data-rate-preview-status]');
    const base = 100;

    const formatDate = value => {
        if (!value) return '';
        const [year, month, day] = value.split('-');
        return `${day}/${month}/${year}`;
    };

    const refresh = () => {
        const selectedType = document.querySelector('input[name="tipo"]:checked')?.value || 'alta';
        const selectedAdjust = document.querySelector('input[name="ajuste_tipo"]:checked')?.value || 'porcentaje';
        const value = Number(valueInput?.value || 0);
        const price = selectedAdjust === 'porcentaje' ? base * (1 + value / 100) : base + value;
        const sign = value > 0 ? '+' : '';

        if (previewType) previewType.textContent = typeLabels[selectedType] || 'Temporada';
        if (symbol) symbol.textContent = selectedAdjust === 'fijo' ? 'S/' : '%';
        if (previewPrice) previewPrice.textContent = `S/ ${Math.max(0, price).toFixed(2)}`;
        if (previewAdjust) previewAdjust.textContent = value
            ? `${sign}${value}${selectedAdjust === 'porcentaje' ? '%' : ' soles'} sobre una tarifa base de S/ 100.00`
            : 'Sin ajuste aplicado todavía';
        if (previewPeriod) {
            previewPeriod.textContent = startInput?.value && endInput?.value
                ? `${formatDate(startInput.value)} → ${formatDate(endInput.value)}`
                : 'Selecciona fechas';
        }
        if (previewStatus) previewStatus.textContent = activeInput?.value === '1' ? 'Activa' : 'Inactiva';
    };

    [...adjustTypes, ...typeInputs, valueInput, startInput, endInput, activeInput].filter(Boolean).forEach(element => {
        element.addEventListener('input', refresh);
        element.addEventListener('change', refresh);
    });
    refresh();
});
</script>
@endpush
