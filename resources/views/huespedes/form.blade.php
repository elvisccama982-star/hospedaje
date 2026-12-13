@extends('layouts.app')
@section('title', $huesped->exists ? 'Editar Huésped' : 'Nuevo Huésped')
@section('breadcrumb', 'Inicio / Huéspedes / ' . ($huesped->exists ? 'Editar' : 'Nuevo'))

@section('content')
<h1 class="hp-pagetitle mb-3">{{ $huesped->exists ? 'Editar Huésped' : 'Nuevo Huésped' }}</h1>

<div class="card">
    <div class="card-body">
        <form method="POST" action="{{ $huesped->exists ? route('huespedes.update', $huesped) : route('huespedes.store') }}">
            @csrf
            @if ($huesped->exists) @method('PUT') @endif

            @unless($huesped->exists)
            <div class="hp-dni-lookup mb-4" id="guestDniLookup">
                <span class="hp-dni-lookup-icon"><i class="bi bi-person-bounding-box"></i></span>
                <div class="hp-dni-lookup-copy"><strong>DNI</strong><small>Consulta nombres y apellidos .</small></div>
                <div class="hp-dni-lookup-control">
                    <input id="guestDniQuery" type="text" inputmode="numeric" autocomplete="off" maxlength="8" class="form-control" placeholder="8 dígitos" aria-label="Número de DNI a consultar">
                    <button id="guestDniButton" type="button" class="btn btn-primary"><i class="bi bi-search"></i><span>Buscar DNI</span></button>
                </div>
                <div id="guestDniStatus" class="hp-dni-status" role="status" aria-live="polite"><i class="bi bi-info-circle"></i><span>También puedes completar el formulario manualmente.</span></div>
            </div>
            @endunless

            <div class="row g-3">
                <div class="col-md-6">
                    <label class="form-label">Nombres *</label>
                    <input id="guestNames" name="nombres" value="{{ old('nombres', $huesped->nombres) }}" class="form-control @error('nombres') is-invalid @enderror">
                    @error('nombres')<div class="invalid-feedback">{{ $message }}</div>@enderror
                </div>
                <div class="col-md-6">
                    <label class="form-label">Apellidos *</label>
                    <input id="guestLastNames" name="apellidos" value="{{ old('apellidos', $huesped->apellidos) }}" class="form-control @error('apellidos') is-invalid @enderror">
                    @error('apellidos')<div class="invalid-feedback">{{ $message }}</div>@enderror
                </div>
                <div class="col-md-3">
                    <label class="form-label">Tipo Doc. *</label>
                    <select id="guestDocumentType" name="documento_tipo" class="form-select">
                        @foreach (['DNI','CE','Pasaporte','RUC'] as $d)
                            <option value="{{ $d }}" @selected(old('documento_tipo', $huesped->documento_tipo)===$d)>{{ $d }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-md-3">
                    <label class="form-label">N° Documento *</label>
                    <input id="guestDocumentNumber" name="documento_numero" value="{{ old('documento_numero', $huesped->documento_numero) }}" class="form-control @error('documento_numero') is-invalid @enderror">
                    @error('documento_numero')<div class="invalid-feedback">{{ $message }}</div>@enderror
                </div>
                <div class="col-md-3">
                    <label class="form-label">Teléfono</label>
                    <input name="telefono" value="{{ old('telefono', $huesped->telefono) }}" class="form-control">
                </div>
                <div class="col-md-3">
                    <label class="form-label">Nacionalidad *</label>
                    <input id="guestNationality" name="nacionalidad" value="{{ old('nacionalidad', $huesped->nacionalidad ?? 'Peru') }}" class="form-control">
                </div>
                <div class="col-md-5">
                    <label class="form-label">Email</label>
                    <input type="email" name="email" value="{{ old('email', $huesped->email) }}" class="form-control">
                </div>
                <div class="col-md-3">
                    <label class="form-label">Fecha de nacimiento</label>
                    <input type="date" name="fecha_nacimiento" value="{{ old('fecha_nacimiento', optional($huesped->fecha_nacimiento)->format('Y-m-d')) }}" class="form-control">
                </div>
                <div class="col-md-4">
                    <label class="form-label">Dirección</label>
                    <input id="guestAddress" name="direccion" value="{{ old('direccion', $huesped->direccion) }}" class="form-control">
                </div>
                <div class="col-12">
                    <label class="form-label">Notas</label>
                    <textarea name="notas" rows="2" class="form-control">{{ old('notas', $huesped->notas) }}</textarea>
                </div>
                <div class="col-lg-9">
                    <label class="form-label">Preferencias de estadía</label>
                    <textarea name="preferencias" rows="2" class="form-control" placeholder="Ej.: habitación silenciosa, almohada firme, desayuno sin gluten…">{{ old('preferencias', $huesped->preferencias) }}</textarea>
                </div>
                <div class="col-lg-3 d-flex align-items-end">
                    <label class="form-check form-switch border rounded-3 p-3 ps-5 w-100 mb-0">
                        <input class="form-check-input" type="checkbox" name="vip" value="1" @checked(old('vip', $huesped->vip))>
                        <span class="form-check-label fw-semibold"><i class="bi bi-gem text-warning me-1"></i> Huésped VIP</span>
                    </label>
                </div>
            </div>

            <div class="mt-4">
                <button class="btn btn-primary"><i class="bi bi-check-lg me-1"></i> Guardar</button>
                <a href="{{ route('huespedes.index') }}" class="btn btn-light">Cancelar</a>
            </div>
        </form>
    </div>
</div>

@unless($huesped->exists)
@push('scripts')
<script>
(() => {
    const input = document.getElementById('guestDniQuery');
    const button = document.getElementById('guestDniButton');
    const status = document.getElementById('guestDniStatus');
    const url = @json(route('consultas.dni'));

    function showStatus(type, message, icon = 'info-circle') {
        status.className = `hp-dni-status is-${type}`;
        const iconElement = document.createElement('i');
        iconElement.className = `bi bi-${icon}`;
        const messageElement = document.createElement('span');
        messageElement.textContent = message;
        status.replaceChildren(iconElement, messageElement);
    }

    async function lookup() {
        const dni = input.value.replace(/\D/g, '').slice(0, 8);
        input.value = dni;
        if (dni.length !== 8) {
            showStatus('danger', 'Ingresa un DNI válido de 8 dígitos.', 'exclamation-circle');
            input.focus(); return;
        }

        button.disabled = true;
        button.innerHTML = '<span class="spinner-border spinner-border-sm"></span><span>Consultando…</span>';
        showStatus('loading', 'Consultando los datos del DNI…', 'arrow-repeat');

        try {
            const response = await fetch(url, {
                method: 'POST',
                headers: {
                    'Accept': 'application/json',
                    'Content-Type': 'application/json',
                    'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content,
                },
                body: JSON.stringify({dni, guardar: false}),
            });
            const data = await response.json();
            if (!response.ok || !data.ok) throw new Error(data.mensaje || data.errors?.dni?.[0] || 'No fue posible consultar el DNI.');

            const person = data.persona || data.huesped;
            document.getElementById('guestNames').value = person.nombres || '';
            document.getElementById('guestLastNames').value = person.apellidos || '';
            document.getElementById('guestDocumentType').value = 'DNI';
            document.getElementById('guestDocumentNumber').value = person.numero || person.documento_numero || dni;
            document.getElementById('guestNationality').value = person.nacionalidad || 'Peru';
            if (person.direccion) document.getElementById('guestAddress').value = person.direccion;
            showStatus('success', data.origen === 'local' ? 'Este huésped ya existe. Revisa los datos antes de continuar.' : data.mensaje, 'check-circle-fill');
            document.getElementById('guestNames').focus();
        } catch (error) {
            showStatus('danger', error.message, 'exclamation-triangle-fill');
        } finally {
            button.disabled = false;
            button.innerHTML = '<i class="bi bi-search"></i><span>Buscar DNI</span>';
        }
    }

    input.addEventListener('input', () => input.value = input.value.replace(/\D/g, '').slice(0, 8));
    input.addEventListener('keydown', event => { if (event.key === 'Enter') { event.preventDefault(); lookup(); } });
    button.addEventListener('click', lookup);
})();
</script>
@endpush
@endunless
@endsection
