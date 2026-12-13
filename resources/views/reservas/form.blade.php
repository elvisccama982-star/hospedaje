@extends('layouts.app')
@section('title', $reserva->exists ? 'Editar Reserva' : 'Nueva Reserva')
@section('breadcrumb', 'Inicio / Reservas / ' . ($reserva->exists ? 'Editar' : 'Nueva'))

@section('content')
<div class="hp-page-header hp-reservation-header">
    <div>
        <a href="{{ route('reservas.index') }}" class="hp-back-link"><i class="bi bi-arrow-left"></i> Volver a reservas</a>
        <h1 class="hp-pagetitle">{{ $reserva->exists ? 'Editar reserva' : 'Nueva reserva' }}</h1>
        <p>Completa los datos de la estadía. La tarifa y la disponibilidad se validan automáticamente.</p>
    </div>
    <div class="hp-page-chip"><i class="bi bi-shield-check"></i> Reserva segura</div>
</div>

<nav class="reservation-stepper" aria-label="Progreso de la reserva">
    <button type="button" class="is-active" data-step-target="1"><span>1</span><strong>Huésped</strong><small>Titular</small></button>
    <i class="bi bi-chevron-right"></i>
    <button type="button" data-step-target="2"><span>2</span><strong>Estadía</strong><small>Fechas y habitación</small></button>
    <i class="bi bi-chevron-right"></i>
    <button type="button" data-step-target="3"><span>3</span><strong>Servicios</strong><small>Extras opcionales</small></button>
    <i class="bi bi-chevron-right"></i>
    <button type="button" data-step-target="4"><span>4</span><strong>Confirmación</strong><small>Estado y pago</small></button>
</nav>

<form id="reservaForm" class="hp-reservation-form" method="POST" action="{{ $reserva->exists ? route('reservas.update', $reserva) : route('reservas.store') }}">
    @csrf
    @if ($reserva->exists) @method('PUT') @endif
    <div class="row g-4 align-items-start">
        <div class="col-xl-8">
            <div class="hp-form-section reservation-step-panel" data-step-panel="1">
                <div class="hp-section-heading">
                    <span class="hp-section-number">1</span>
                    <span><strong>¿Quién se hospedará?</strong><small>Selecciona al titular de la reserva</small></span>
                    <i class="bi bi-person-check"></i>
                </div>
                <div class="hp-section-body">
                    @unless($reserva->exists)
                    <div class="hp-dni-lookup" id="reservationDniLookup">
                        <span class="hp-dni-lookup-icon"><i class="bi bi-person-vcard"></i></span>
                        <div class="hp-dni-lookup-copy"><strong>Consultar huésped por DNI</strong><small>Busca en PeruDevs; si es nuevo, se registra y selecciona automáticamente.</small></div>
                        <div class="hp-dni-lookup-control">
                            <input id="reservationDni" type="text" inputmode="numeric" autocomplete="off" maxlength="8" class="form-control" placeholder="8 dígitos" aria-label="Número de DNI">
                            <button id="reservationDniButton" type="button" class="btn btn-primary"><i class="bi bi-search"></i><span>Consultar</span></button>
                        </div>
                        <div id="reservationDniStatus" class="hp-dni-status" role="status" aria-live="polite"><i class="bi bi-shield-check"></i><span>El token se usa únicamente desde el servidor y nunca se expone al navegador.</span></div>
                    </div>
                    @endunless
                    <label class="form-label" for="selHuesped">Huésped <span class="hp-required">Obligatorio</span></label>
                    <div class="hp-guest-picker @error('huesped_id') is-invalid @enderror" id="guestPicker">
                        <button id="guestPickerTrigger" type="button" class="hp-guest-picker-trigger" role="combobox" aria-label="Seleccionar huésped" aria-haspopup="listbox" aria-expanded="false" aria-controls="guestPickerList">
                            <span class="hp-guest-picker-avatar"><i class="bi bi-person"></i></span>
                            <span class="hp-guest-picker-value"><strong>Seleccionar huésped</strong><small>Busca por nombre o número de DNI</small></span>
                            <span class="hp-guest-picker-action"><i class="bi bi-chevron-down"></i></span>
                        </button>
                        <div id="guestPickerPanel" class="hp-guest-picker-panel" hidden>
                            <div class="hp-guest-picker-search"><i class="bi bi-search"></i><input id="guestPickerSearch" type="search" autocomplete="off" placeholder="Buscar por nombre o DNI…" aria-label="Buscar huésped"></div>
                            <div class="hp-guest-picker-meta"><span><i class="bi bi-people"></i> <b id="guestPickerCount">{{ $huespedes->count() }}</b> huéspedes</span><button id="guestPickerClear" type="button"><i class="bi bi-x-circle"></i> Limpiar selección</button></div>
                            <div id="guestPickerList" class="hp-guest-picker-list" role="listbox" aria-label="Huéspedes registrados"></div>
                            <div id="guestPickerEmpty" class="hp-guest-picker-empty" hidden><i class="bi bi-person-x"></i><strong>Sin resultados</strong><small>Prueba con otro nombre o DNI.</small></div>
                            <a href="{{ route('huespedes.create') }}" class="hp-guest-picker-create"><i class="bi bi-person-plus"></i><span><strong>Registrar nuevo huésped</strong><small>Crear una ficha manualmente</small></span><i class="bi bi-arrow-right"></i></a>
                        </div>
                        <select name="huesped_id" id="selHuesped" hidden>
                            <option value="">Seleccione un huésped...</option>
                            @foreach ($huespedes as $h)
                                <option value="{{ $h->id }}" data-name="{{ $h->nombre_completo }}" data-document="{{ $h->documento_numero }}" @selected(old('huesped_id', $reserva->huesped_id)==$h->id)>{{ $h->nombre_completo }} — {{ $h->documento_numero }}</option>
                            @endforeach
                        </select>
                        @error('huesped_id')<div class="hp-guest-picker-error">{{ $message }}</div>@enderror
                    </div>
                    <div class="hp-field-help"><i class="bi bi-info-circle"></i> ¿No aparece? <a href="{{ route('huespedes.create') }}">Registrar un nuevo huésped</a></div>
                    <div class="reservation-step-actions"><span></span><button type="button" class="btn btn-primary" data-next-step="2">Continuar <i class="bi bi-arrow-right"></i></button></div>
                </div>
            </div>

            <div class="hp-form-section reservation-step-panel" data-step-panel="2" hidden>
                <div class="hp-section-heading">
                    <span class="hp-section-number">2</span>
                    <span><strong>Datos de la estadía</strong><small>Elige habitación, fechas y número de huéspedes</small></span>
                    <i class="bi bi-calendar2-week"></i>
                </div>
                <div class="hp-section-body">
                    <div class="mb-4">
                        <label class="form-label" for="roomPickerTrigger">Habitación <span class="hp-required">Obligatorio</span></label>
                        <div class="hp-room-picker @error('habitacion_id') is-invalid @enderror" id="roomPicker">
                            <button id="roomPickerTrigger" type="button" class="hp-room-picker-trigger" role="combobox" aria-label="Seleccionar habitación" aria-haspopup="listbox" aria-expanded="false" aria-controls="roomPickerList">
                                <span class="hp-room-picker-icon"><i class="bi bi-door-closed"></i></span>
                                <span class="hp-room-picker-value"><strong>Seleccionar habitación</strong><small>Busca por número, tipo o piso</small></span>
                                <span class="hp-room-picker-action"><i class="bi bi-chevron-down"></i></span>
                            </button>
                            <div id="roomPickerPanel" class="hp-room-picker-panel" hidden>
                                <div class="hp-room-picker-search"><i class="bi bi-search"></i><input id="roomPickerSearch" type="search" autocomplete="off" placeholder="Buscar por habitación, tipo o piso…" aria-label="Buscar habitación"></div>
                                <div class="hp-room-picker-meta"><span><i class="bi bi-building"></i> <b id="roomPickerCount">{{ $habitaciones->count() }}</b> habitaciones</span><button id="roomPickerClear" type="button"><i class="bi bi-x-circle"></i> Limpiar selección</button></div>
                                <div id="roomPickerList" class="hp-room-picker-list" role="listbox" aria-label="Habitaciones registradas"></div>
                                <div id="roomPickerEmpty" class="hp-room-picker-empty" hidden><i class="bi bi-door-closed"></i><strong>Sin habitaciones</strong><small>Prueba con otro número, tipo o piso.</small></div>
                            </div>
                            <select name="habitacion_id" id="selHab" hidden>
                                <option value="">Seleccione una habitación...</option>
                                @foreach ($habitaciones as $hab)
                                    <option value="{{ $hab->id }}" data-precio="{{ $hab->precio_noche }}" data-numero="{{ $hab->numero }}" data-tipo="{{ $hab->tipo->nombre ?? 'Sin tipo' }}" data-piso="{{ $hab->piso }}" data-estado="{{ $hab->estado }}" @disabled(!$reserva->exists && $hab->estado === 'mantenimiento')
                                        @selected(old('habitacion_id', $reserva->habitacion_id)==$hab->id)>
                                        N° {{ $hab->numero }} · {{ $hab->tipo->nombre ?? '' }} · S/ {{ number_format($hab->precio_noche,2) }} · {{ ucfirst($hab->estado) }}{{ $hab->estado === 'mantenimiento' ? ' — no reservable' : '' }}
                                    </option>
                                @endforeach
                            </select>
                            @error('habitacion_id')<div class="hp-room-picker-error">{{ $message }}</div>@enderror
                        </div>
                    </div>
                    <div class="hp-date-panel">
                        <div>
                            <label class="form-label" for="fIn">Llegada</label>
                            <span class="hp-date-label"><i class="bi bi-box-arrow-in-right"></i> Check-in</span>
                            <input type="date" name="fecha_checkin" id="fIn" required value="{{ old('fecha_checkin', optional($reserva->fecha_checkin)->format('Y-m-d')) }}" class="form-control @error('fecha_checkin') is-invalid @enderror">
                            @error('fecha_checkin')<div class="invalid-feedback">{{ $message }}</div>@enderror
                        </div>
                        <div class="hp-date-connector"><span id="dateNights">1 noche</span><i class="bi bi-arrow-right"></i></div>
                        <div>
                            <label class="form-label" for="fOut">Salida</label>
                            <span class="hp-date-label"><i class="bi bi-box-arrow-right"></i> Check-out</span>
                            <input type="date" name="fecha_checkout" id="fOut" required value="{{ old('fecha_checkout', optional($reserva->fecha_checkout)->format('Y-m-d')) }}" class="form-control @error('fecha_checkout') is-invalid @enderror">
                            @error('fecha_checkout')<div class="invalid-feedback">{{ $message }}</div>@enderror
                        </div>
                    </div>
                    <div id="rDispo" class="hp-availability hp-availability-idle" role="status" aria-live="polite">
                        <i class="bi bi-calendar-check"></i><span>Selecciona una habitación y fechas para validar disponibilidad.</span>
                    </div>
                    <div class="row g-3 mt-1">
                        <div class="col-sm-4">
                            <label class="form-label" for="fAdultos">Adultos</label>
                            <div class="hp-control-wrap"><i class="bi bi-person hp-control-icon"></i><input type="number" id="fAdultos" name="adultos" required value="{{ old('adultos', $reserva->adultos ?? 1) }}" class="form-control hp-has-icon" min="1"></div>
                        </div>
                        <div class="col-sm-4">
                            <label class="form-label" for="fNinos">Niños</label>
                            <div class="hp-control-wrap"><i class="bi bi-person-heart hp-control-icon"></i><input type="number" id="fNinos" name="ninos" required value="{{ old('ninos', $reserva->ninos ?? 0) }}" class="form-control hp-has-icon" min="0"></div>
                        </div>
                        <div class="col-sm-4">
                            <label class="form-label" for="fTarifa">Tarifa por noche</label>
                            <div class="input-group hp-money-input"><span class="input-group-text">S/</span><input type="number" step="0.01" min="0" required name="tarifa_noche" id="fTarifa" value="{{ old('tarifa_noche', $reserva->tarifa_noche) }}" class="form-control @error('tarifa_noche') is-invalid @enderror"></div>
                            @error('tarifa_noche')<div class="invalid-feedback">{{ $message }}</div>@enderror
                        </div>
                    </div>
                    <div class="reservation-step-actions"><button type="button" class="btn btn-light" data-prev-step="1"><i class="bi bi-arrow-left"></i> Atrás</button><button type="button" class="btn btn-primary" data-next-step="3">Continuar <i class="bi bi-arrow-right"></i></button></div>
                </div>
            </div>

            <div class="hp-form-section reservation-step-panel" data-step-panel="3" hidden>
                <div class="hp-section-heading">
                    <span class="hp-section-number">3</span>
                    <span><strong>Servicios adicionales</strong><small>Personaliza la estadía antes de confirmar</small></span>
                    <i class="bi bi-bag-plus"></i>
                </div>
                <div class="hp-section-body">
                    @if($reserva->exists)
                        <div class="hp-availability hp-availability-idle"><i class="bi bi-info-circle"></i><span>Los consumos de una reserva existente se gestionan desde su ficha.</span></div>
                    @else
                        <div class="reservation-extras-grid">
                            @forelse($productos as $producto)
                                <label class="reservation-extra-card">
                                    <span class="reservation-extra-icon"><i class="bi bi-bag-heart"></i></span>
                                    <span><strong>{{ $producto->nombre }}</strong><small>S/ {{ number_format($producto->precio,2) }} por unidad</small></span>
                                    <input type="number" min="0" max="20" value="{{ old('extras.'.$producto->id,0) }}" name="extras[{{ $producto->id }}]" class="form-control hp-extra-qty" data-price="{{ $producto->precio }}" aria-label="Cantidad de {{ $producto->nombre }}">
                                </label>
                            @empty
                                <div class="reservation-no-extras"><i class="bi bi-box-seam"></i><span>No hay productos o servicios activos.</span></div>
                            @endforelse
                        </div>
                    @endif
                    <div class="reservation-step-actions"><button type="button" class="btn btn-light" data-prev-step="2"><i class="bi bi-arrow-left"></i> Atrás</button><button type="button" class="btn btn-primary" data-next-step="4">Continuar <i class="bi bi-arrow-right"></i></button></div>
                </div>
            </div>

            <div class="hp-form-section reservation-step-panel" data-step-panel="4" hidden>
                <div class="hp-section-heading">
                    <span class="hp-section-number">4</span>
                    <span><strong>Confirmación y pago</strong><small>Define el estado inicial, el adelanto y las indicaciones</small></span>
                    <i class="bi bi-sliders"></i>
                </div>
                <div class="hp-section-body">
                    <div class="row g-3">
                        <div class="col-md-5">
                            <label class="form-label" for="fEstado">Estado inicial</label>
                            <select name="estado" id="fEstado" class="form-select">
                                @foreach (['pendiente','confirmada','checkin','checkout','cancelada'] as $e)
                                    <option value="{{ $e }}" @selected(old('estado', $reserva->estado ?? 'pendiente')===$e)>{{ ucfirst($e) }}</option>
                                @endforeach
                            </select>
                            <div class="hp-field-help"><i class="bi bi-lightbulb"></i> Usa “Confirmada” si el huésped ya aseguró su llegada.</div>
                        </div>
                        <div class="col-md-7">
                            <label class="form-label" for="fNotas">Notas internas <span class="hp-optional">Opcional</span></label>
                            <textarea name="notas" id="fNotas" rows="3" maxlength="500" placeholder="Ej.: llegada tarde, cama adicional o preferencias del huésped…" class="form-control">{{ old('notas', $reserva->notas) }}</textarea>
                            <div class="hp-character-count"><span id="noteCount">0</span>/500</div>
                        </div>
                        @unless($reserva->exists)
                        <div class="col-md-5">
                            <label class="form-label" for="fPayment">Pago inicial <span class="hp-optional">Opcional</span></label>
                            <div class="input-group hp-money-input"><span class="input-group-text">S/</span><input type="number" step="0.01" min="0" name="pago_monto" id="fPayment" value="{{ old('pago_monto',0) }}" class="form-control @error('pago_monto') is-invalid @enderror"></div>
                            @error('pago_monto')<div class="invalid-feedback d-block">{{ $message }}</div>@enderror
                        </div>
                        <div class="col-md-7">
                            <label class="form-label" for="fPaymentMethod">Método de pago</label>
                            <select name="metodo_pago" id="fPaymentMethod" class="form-select"><option value="efectivo">Efectivo</option><option value="tarjeta">Tarjeta</option><option value="yape">Yape</option><option value="transferencia">Transferencia</option></select>
                        </div>
                        @endunless
                    </div>
                    <div class="reservation-step-actions"><button type="button" class="btn btn-light" data-prev-step="3"><i class="bi bi-arrow-left"></i> Atrás</button><span class="text-muted small"><i class="bi bi-shield-check"></i> Revisa el resumen antes de confirmar.</span></div>
                </div>
            </div>
        </div>

        <div class="col-xl-4">
            <aside class="hp-booking-summary">
                <div class="hp-summary-head">
                    <span class="hp-summary-icon"><i class="bi bi-receipt-cutoff"></i></span>
                    <span><strong>Resumen de reserva</strong><small>El total se actualiza al instante</small></span>
                </div>
                <div class="hp-summary-stay">
                    <span><i class="bi bi-moon-stars"></i> Estadía</span>
                    <strong><span id="rNoches">0</span> <span id="rNochesLabel">noches</span></strong>
                </div>
                <div class="hp-summary-row"><span>Tarifa por noche</span><strong id="rTarifa">S/ 0.00</strong></div>
                <div class="hp-summary-row"><span>Servicios adicionales</span><strong id="rExtras">S/ 0.00</strong></div>
                <div class="hp-summary-row"><span>Pago inicial</span><strong id="rPayment">S/ 0.00</strong></div>
                <div id="rTemporada" class="hp-season" style="display:none"></div>
                <div class="hp-summary-total">
                    <span><small>Total estimado</small><strong id="rTotal">S/ 0.00</strong></span>
                    <i class="bi bi-stars"></i>
                </div>
                <div class="hp-ready-list">
                    <div id="readyGuest"><i class="bi bi-circle"></i> Huésped seleccionado</div>
                    <div id="readyRoom"><i class="bi bi-circle"></i> Habitación seleccionada</div>
                    <div id="readyDates"><i class="bi bi-circle"></i> Fechas válidas</div>
                </div>
                <button id="btnGuardar" type="submit" class="btn btn-primary btn-lg w-100"><i class="bi bi-check2-circle me-2"></i>{{ $reserva->exists ? 'Guardar cambios' : 'Crear reserva' }}</button>
                <a href="{{ route('reservas.index') }}" class="btn btn-link hp-cancel-link w-100">Cancelar y volver</a>
                <div class="hp-summary-note"><i class="bi bi-lock"></i> Los datos se guardan de forma segura.</div>
            </aside>
        </div>
    </div>
</form>

@push('styles')
<style>
    .hp-reservation-form{--booking-accent:#0f766e}
</style>
@endpush

@push('scripts')
<script>
    const reservaForm = document.getElementById('reservaForm');
    const selHuesped = document.getElementById('selHuesped');
    const selHab = document.getElementById('selHab');
    const fIn = document.getElementById('fIn'), fOut = document.getElementById('fOut');
    const fTarifa = document.getElementById('fTarifa');
    const fNotas = document.getElementById('fNotas');
    const rNoches = document.getElementById('rNoches'), rNochesLabel = document.getElementById('rNochesLabel');
    const rTarifa = document.getElementById('rTarifa'), rTotal = document.getElementById('rTotal');
    const rTemporada = document.getElementById('rTemporada');
    const rDispo = document.getElementById('rDispo');
    const btnGuardar = document.getElementById('btnGuardar');
    const dateNights = document.getElementById('dateNights');
    const noteCount = document.getElementById('noteCount');
    const extraInputs = [...document.querySelectorAll('.hp-extra-qty')];
    const fPayment = document.getElementById('fPayment');
    const rExtras = document.getElementById('rExtras');
    const rPayment = document.getElementById('rPayment');
    const stepPanels = [...document.querySelectorAll('[data-step-panel]')];
    const stepButtons = [...document.querySelectorAll('[data-step-target]')];
    const URL_TARIFA = '{{ route('reservas.tarifa-sugerida') }}';
    const URL_DISPO = '{{ route('reservas.disponibilidad') }}';
    const URL_DNI = @json(route('consultas.dni'));
    const RESERVA_ID = '{{ $reserva->id ?? '' }}';
    let habitacionOcupada = false;
    let currentStep = 1;

    const reservationDni = document.getElementById('reservationDni');
    const reservationDniButton = document.getElementById('reservationDniButton');
    const reservationDniStatus = document.getElementById('reservationDniStatus');
    const guestPicker = document.getElementById('guestPicker');
    const guestPickerTrigger = document.getElementById('guestPickerTrigger');
    const guestPickerPanel = document.getElementById('guestPickerPanel');
    const guestPickerSearch = document.getElementById('guestPickerSearch');
    const guestPickerList = document.getElementById('guestPickerList');
    const guestPickerEmpty = document.getElementById('guestPickerEmpty');
    const guestPickerCount = document.getElementById('guestPickerCount');
    const guestPickerClear = document.getElementById('guestPickerClear');
    const roomPicker = document.getElementById('roomPicker');
    const roomPickerTrigger = document.getElementById('roomPickerTrigger');
    const roomPickerPanel = document.getElementById('roomPickerPanel');
    const roomPickerSearch = document.getElementById('roomPickerSearch');
    const roomPickerList = document.getElementById('roomPickerList');
    const roomPickerEmpty = document.getElementById('roomPickerEmpty');
    const roomPickerCount = document.getElementById('roomPickerCount');
    const roomPickerClear = document.getElementById('roomPickerClear');

    function normalizeGuestText(value){
        return (value || '').normalize('NFD').replace(/[\u0300-\u036f]/g, '').toLocaleLowerCase('es').trim();
    }

    function guestData(option){
        const parts = option.textContent.split('—').map(part => part.trim());
        return {
            value: option.value,
            name: option.dataset.name || parts[0] || option.textContent.trim(),
            document: option.dataset.document || parts.at(-1) || '',
        };
    }

    function guestInitials(name){
        const parts = name.trim().split(/\s+/).filter(Boolean);
        return `${parts[0]?.[0] || ''}${parts[1]?.[0] || ''}`.toLocaleUpperCase('es');
    }

    function guestOptions(){
        return [...selHuesped.options].filter(option => option.value).map(guestData);
    }

    function selectGuest(value){
        selHuesped.value = String(value || '');
        selHuesped.dispatchEvent(new Event('change', {bubbles: true}));
    }

    function renderGuestOptions(){
        const query = normalizeGuestText(guestPickerSearch.value);
        const matches = guestOptions().filter(guest => !query || normalizeGuestText(`${guest.name} ${guest.document}`).includes(query));
        const fragment = document.createDocumentFragment();

        matches.forEach(guest => {
            const option = document.createElement('button');
            option.type = 'button';
            option.className = 'hp-guest-picker-option';
            option.dataset.value = guest.value;
            option.setAttribute('role', 'option');
            option.setAttribute('aria-selected', String(selHuesped.value === guest.value));
            if (selHuesped.value === guest.value) option.classList.add('is-selected');

            const avatar = document.createElement('span');
            avatar.className = 'hp-guest-option-avatar';
            avatar.textContent = guestInitials(guest.name);

            const copy = document.createElement('span');
            const name = document.createElement('strong');
            name.textContent = guest.name;
            const documentNumber = document.createElement('small');
            documentNumber.innerHTML = '<i class="bi bi-person-vcard"></i> DNI ';
            documentNumber.append(document.createTextNode(guest.document));
            copy.append(name, documentNumber);

            const check = document.createElement('i');
            check.className = 'bi bi-check2-circle hp-guest-option-check';
            option.append(avatar, copy, check);
            option.addEventListener('click', () => { selectGuest(guest.value); closeGuestPicker(); guestPickerTrigger.focus(); });
            fragment.append(option);
        });

        guestPickerList.replaceChildren(fragment);
        guestPickerCount.textContent = matches.length;
        guestPickerEmpty.hidden = matches.length > 0;
        guestPickerList.hidden = matches.length === 0;
    }

    function syncGuestPicker(){
        const selected = selHuesped.selectedOptions[0];
        const avatar = guestPickerTrigger.querySelector('.hp-guest-picker-avatar');
        const value = guestPickerTrigger.querySelector('.hp-guest-picker-value');
        guestPicker.classList.toggle('has-value', Boolean(selected?.value));
        guestPicker.classList.remove('is-invalid');

        if (selected?.value) {
            const guest = guestData(selected);
            avatar.textContent = guestInitials(guest.name);
            value.querySelector('strong').textContent = guest.name;
            value.querySelector('small').textContent = `DNI ${guest.document}`;
        } else {
            avatar.innerHTML = '<i class="bi bi-person"></i>';
            value.querySelector('strong').textContent = 'Seleccionar huésped';
            value.querySelector('small').textContent = 'Busca por nombre o número de DNI';
        }
        renderGuestOptions();
    }

    function openGuestPicker(){
        guestPickerPanel.hidden = false;
        guestPicker.classList.add('is-open');
        guestPicker.classList.remove('opens-up');
        guestPicker.closest('.hp-form-section')?.classList.add('has-picker-open');
        guestPickerTrigger.setAttribute('aria-expanded', 'true');
        renderGuestOptions();
        requestAnimationFrame(() => {
            const triggerRect = guestPickerTrigger.getBoundingClientRect();
            const spaceBelow = window.innerHeight - triggerRect.bottom - 12;
            const preferredSpace = Math.min(430, window.innerHeight - 104);
            if (spaceBelow < preferredSpace) {
                const scrollDistance = Math.min(preferredSpace - spaceBelow, Math.max(0, triggerRect.top - 92));
                window.scrollBy({ top: scrollDistance, behavior: 'auto' });
            }
            const adjustedRect = guestPickerTrigger.getBoundingClientRect();
            const adjustedSpace = window.innerHeight - adjustedRect.bottom - 12;
            guestPickerPanel.style.setProperty('--hp-picker-space', `${Math.max(220, Math.floor(adjustedSpace))}px`);
            guestPickerSearch.focus();
        });
    }

    function closeGuestPicker(){
        guestPickerPanel.hidden = true;
        guestPicker.classList.remove('is-open');
        guestPicker.classList.remove('opens-up');
        guestPicker.closest('.hp-form-section')?.classList.remove('has-picker-open');
        guestPickerTrigger.setAttribute('aria-expanded', 'false');
        guestPickerSearch.value = '';
        guestPickerPanel.style.removeProperty('--hp-picker-space');
    }

    guestPickerTrigger.addEventListener('click', () => guestPickerPanel.hidden ? openGuestPicker() : closeGuestPicker());
    guestPickerTrigger.addEventListener('keydown', event => {
        if (event.key === 'ArrowDown') { event.preventDefault(); openGuestPicker(); }
        if (event.key === 'Escape') closeGuestPicker();
    });
    guestPickerSearch.addEventListener('input', renderGuestOptions);
    guestPickerSearch.addEventListener('keydown', event => {
        if (event.key === 'Escape') { event.preventDefault(); closeGuestPicker(); guestPickerTrigger.focus(); }
        if (event.key === 'ArrowDown') { event.preventDefault(); guestPickerList.querySelector('button')?.focus(); }
    });
    guestPickerList.addEventListener('keydown', event => {
        if (!['ArrowDown','ArrowUp','Escape'].includes(event.key)) return;
        event.preventDefault();
        if (event.key === 'Escape') { closeGuestPicker(); guestPickerTrigger.focus(); return; }
        const options = [...guestPickerList.querySelectorAll('button')];
        const index = options.indexOf(document.activeElement);
        options[event.key === 'ArrowDown' ? Math.min(options.length - 1, index + 1) : Math.max(0, index - 1)]?.focus();
    });
    guestPickerClear.addEventListener('click', () => { selectGuest(''); guestPickerSearch.focus(); });
    document.addEventListener('click', event => { if (!guestPicker.contains(event.target) && !guestPickerPanel.hidden) closeGuestPicker(); });
    selHuesped.addEventListener('change', syncGuestPicker);
    syncGuestPicker();

    function roomData(option){
        return {
            value: option.value,
            number: option.dataset.numero || '',
            type: option.dataset.tipo || 'Sin tipo',
            floor: option.dataset.piso || '',
            price: Number(option.dataset.precio || 0),
            status: option.dataset.estado || 'disponible',
            disabled: option.disabled,
        };
    }

    function roomOptions(){
        return [...selHab.options].filter(option => option.value).map(roomData);
    }

    function roomStatusLabel(status){
        return ({disponible:'Disponible', ocupada:'Ocupada', limpieza:'En limpieza', mantenimiento:'Mantenimiento'})[status] || status;
    }

    function selectRoom(value){
        selHab.value = String(value || '');
        selHab.dispatchEvent(new Event('change', {bubbles: true}));
    }

    function renderRoomOptions(){
        const query = normalizeGuestText(roomPickerSearch.value);
        const matches = roomOptions().filter(room => !query || normalizeGuestText(`${room.number} habitacion ${room.type} piso ${room.floor} ${room.status}`).includes(query));
        const fragment = document.createDocumentFragment();

        matches.forEach(room => {
            const option = document.createElement('button');
            option.type = 'button';
            option.className = `hp-room-picker-option status-${room.status.replace(/[^a-z0-9_-]/gi, '')}`;
            option.dataset.value = room.value;
            option.setAttribute('role', 'option');
            option.setAttribute('aria-selected', String(selHab.value === room.value));
            option.setAttribute('aria-disabled', String(room.disabled));
            option.disabled = room.disabled;
            if (selHab.value === room.value) option.classList.add('is-selected');

            const icon = document.createElement('span');
            icon.className = 'hp-room-option-icon';
            icon.innerHTML = '<i class="bi bi-door-closed"></i>';

            const copy = document.createElement('span');
            copy.className = 'hp-room-option-copy';
            const title = document.createElement('strong');
            title.textContent = `Habitación ${room.number}`;
            const details = document.createElement('small');
            details.textContent = `${room.type} · Piso ${room.floor}`;
            copy.append(title, details);

            const summary = document.createElement('span');
            summary.className = 'hp-room-option-summary';
            const price = document.createElement('strong');
            price.textContent = `S/ ${room.price.toFixed(2)}`;
            const status = document.createElement('small');
            status.textContent = room.disabled ? 'No reservable' : roomStatusLabel(room.status);
            summary.append(price, status);

            const check = document.createElement('i');
            check.className = 'bi bi-check2-circle hp-room-option-check';
            option.append(icon, copy, summary, check);
            option.addEventListener('click', () => { selectRoom(room.value); closeRoomPicker(); roomPickerTrigger.focus(); });
            fragment.append(option);
        });

        roomPickerList.replaceChildren(fragment);
        roomPickerCount.textContent = matches.length;
        roomPickerEmpty.hidden = matches.length > 0;
        roomPickerList.hidden = matches.length === 0;
    }

    function syncRoomPicker(){
        const selected = selHab.selectedOptions[0];
        const icon = roomPickerTrigger.querySelector('.hp-room-picker-icon');
        const value = roomPickerTrigger.querySelector('.hp-room-picker-value');
        roomPicker.classList.toggle('has-value', Boolean(selected?.value));
        roomPicker.classList.remove('is-invalid');

        if (selected?.value) {
            const room = roomData(selected);
            icon.innerHTML = '<i class="bi bi-door-open"></i>';
            value.querySelector('strong').textContent = `Habitación ${room.number} · ${room.type}`;
            value.querySelector('small').textContent = `Piso ${room.floor} · S/ ${room.price.toFixed(2)} · ${roomStatusLabel(room.status)}`;
        } else {
            icon.innerHTML = '<i class="bi bi-door-closed"></i>';
            value.querySelector('strong').textContent = 'Seleccionar habitación';
            value.querySelector('small').textContent = 'Busca por número, tipo o piso';
        }
        renderRoomOptions();
    }

    function openRoomPicker(){
        roomPickerPanel.hidden = false;
        roomPicker.classList.add('is-open');
        roomPicker.closest('.hp-form-section')?.classList.add('has-picker-open');
        roomPickerTrigger.setAttribute('aria-expanded', 'true');
        renderRoomOptions();
        requestAnimationFrame(() => {
            const triggerRect = roomPickerTrigger.getBoundingClientRect();
            const spaceBelow = window.innerHeight - triggerRect.bottom - 12;
            const preferredSpace = Math.min(430, window.innerHeight - 104);
            if (spaceBelow < preferredSpace) {
                const scrollDistance = Math.min(preferredSpace - spaceBelow, Math.max(0, triggerRect.top - 92));
                window.scrollBy({top: scrollDistance, behavior: 'auto'});
            }
            const adjustedRect = roomPickerTrigger.getBoundingClientRect();
            const adjustedSpace = window.innerHeight - adjustedRect.bottom - 12;
            roomPickerPanel.style.setProperty('--hp-picker-space', `${Math.max(220, Math.floor(adjustedSpace))}px`);
            roomPickerSearch.focus();
        });
    }

    function closeRoomPicker(){
        roomPickerPanel.hidden = true;
        roomPicker.classList.remove('is-open');
        roomPicker.closest('.hp-form-section')?.classList.remove('has-picker-open');
        roomPickerTrigger.setAttribute('aria-expanded', 'false');
        roomPickerSearch.value = '';
        roomPickerPanel.style.removeProperty('--hp-picker-space');
    }

    roomPickerTrigger.addEventListener('click', () => roomPickerPanel.hidden ? openRoomPicker() : closeRoomPicker());
    roomPickerTrigger.addEventListener('keydown', event => {
        if (event.key === 'ArrowDown') { event.preventDefault(); openRoomPicker(); }
        if (event.key === 'Escape') closeRoomPicker();
    });
    roomPickerSearch.addEventListener('input', renderRoomOptions);
    roomPickerSearch.addEventListener('keydown', event => {
        if (event.key === 'Escape') { event.preventDefault(); closeRoomPicker(); roomPickerTrigger.focus(); }
        if (event.key === 'ArrowDown') { event.preventDefault(); roomPickerList.querySelector('button:not(:disabled)')?.focus(); }
    });
    roomPickerList.addEventListener('keydown', event => {
        if (!['ArrowDown','ArrowUp','Escape'].includes(event.key)) return;
        event.preventDefault();
        if (event.key === 'Escape') { closeRoomPicker(); roomPickerTrigger.focus(); return; }
        const options = [...roomPickerList.querySelectorAll('button:not(:disabled)')];
        const index = options.indexOf(document.activeElement);
        options[event.key === 'ArrowDown' ? Math.min(options.length - 1, index + 1) : Math.max(0, index - 1)]?.focus();
    });
    roomPickerClear.addEventListener('click', () => { selectRoom(''); roomPickerSearch.focus(); });
    document.addEventListener('click', event => { if (!roomPicker.contains(event.target) && !roomPickerPanel.hidden) closeRoomPicker(); });
    selHab.addEventListener('change', syncRoomPicker);
    syncRoomPicker();

    function setDniStatus(type, message, icon = 'info-circle'){
        if (!reservationDniStatus) return;
        reservationDniStatus.className = `hp-dni-status is-${type}`;
        const iconElement = document.createElement('i');
        iconElement.className = `bi bi-${icon}`;
        const messageElement = document.createElement('span');
        messageElement.textContent = message;
        reservationDniStatus.replaceChildren(iconElement, messageElement);
    }

    async function consultarDniReserva(){
        const dni = reservationDni.value.replace(/\D/g, '').slice(0, 8);
        reservationDni.value = dni;
        if (dni.length !== 8) {
            setDniStatus('danger', 'Ingresa un DNI válido de 8 dígitos.', 'exclamation-circle');
            reservationDni.focus();
            return;
        }

        reservationDniButton.disabled = true;
        reservationDniButton.innerHTML = '<span class="spinner-border spinner-border-sm"></span><span>Consultando…</span>';
        setDniStatus('loading', 'Buscando primero en tus huéspedes y luego en PeruDevs…', 'arrow-repeat');

        try {
            const response = await fetch(URL_DNI, {
                method: 'POST',
                headers: {
                    'Accept': 'application/json',
                    'Content-Type': 'application/json',
                    'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content,
                },
                body: JSON.stringify({dni, guardar: true}),
            });
            const data = await response.json();
            if (!response.ok || !data.ok) throw new Error(data.mensaje || data.errors?.dni?.[0] || 'No fue posible consultar el DNI.');

            const guest = data.huesped;
            let option = [...selHuesped.options].find(item => item.value === String(guest.id));
            if (!option) {
                option = new Option(`${guest.nombre_completo} — ${guest.documento_numero}`, guest.id);
                option.dataset.name = guest.nombre_completo;
                option.dataset.document = guest.documento_numero;
                selHuesped.add(option);
            }
            option.selected = true;
            selHuesped.dispatchEvent(new Event('change', {bubbles: true}));
            setDniStatus('success', data.mensaje, 'check-circle-fill');
        } catch (error) {
            setDniStatus('danger', error.message, 'exclamation-triangle-fill');
        } finally {
            reservationDniButton.disabled = false;
            reservationDniButton.innerHTML = '<i class="bi bi-search"></i><span>Consultar</span>';
        }
    }

    if (reservationDni) {
        reservationDni.addEventListener('input', () => reservationDni.value = reservationDni.value.replace(/\D/g, '').slice(0, 8));
        reservationDni.addEventListener('keydown', event => { if (event.key === 'Enter') { event.preventDefault(); consultarDniReserva(); } });
        reservationDniButton.addEventListener('click', consultarDniReserva);
    }

    selHuesped.addEventListener('change', updateReadiness);
    selHab.addEventListener('change', () => { sugerir(); checkDispo(); updateReadiness(); });
    fIn.addEventListener('change', () => {
        if (fIn.value) {
            fOut.min = fIn.value;
            if (!fOut.value || new Date(fOut.value) <= new Date(fIn.value)) {
                const next = new Date(`${fIn.value}T12:00:00`);
                next.setDate(next.getDate() + 1);
                fOut.value = next.toISOString().slice(0, 10);
            }
        }
        sugerir(); checkDispo(); calc(); updateReadiness();
    });
    fOut.addEventListener('change', () => { calc(); checkDispo(); updateReadiness(); });
    fTarifa.addEventListener('input', calc);
    fNotas.addEventListener('input', updateNoteCount);
    extraInputs.forEach(input => input.addEventListener('input', calc));
    if (fPayment) fPayment.addEventListener('input', calc);

    function panelIsValid(step){
        const panel = document.querySelector(`[data-step-panel="${step}"]`);
        if (step === 1 && !selHuesped.value) {
            guestPicker.classList.add('is-invalid');
            openGuestPicker();
            return false;
        }
        if (step === 2 && !selHab.value) {
            roomPicker.classList.add('is-invalid');
            openRoomPicker();
            return false;
        }
        for (const field of panel.querySelectorAll('[required]')) {
            if (!field.checkValidity()) { field.reportValidity(); return false; }
        }
        if (step === 2 && habitacionOcupada) { rDispo.scrollIntoView({behavior:'smooth',block:'center'}); return false; }
        return true;
    }

    function showStep(step, shouldScroll = true){
        currentStep = Number(step);
        stepPanels.forEach(panel => panel.hidden = Number(panel.dataset.stepPanel) !== currentStep);
        stepButtons.forEach(button => {
            const number = Number(button.dataset.stepTarget);
            button.classList.toggle('is-active', number === currentStep);
            button.classList.toggle('is-complete', number < currentStep);
            button.setAttribute('aria-current', number === currentStep ? 'step' : 'false');
        });
        btnGuardar.hidden = currentStep !== 4;
        if (shouldScroll) document.querySelector('.reservation-stepper').scrollIntoView({behavior:'smooth',block:'start'});
    }

    document.querySelectorAll('[data-next-step]').forEach(button => button.addEventListener('click', () => {
        if (panelIsValid(currentStep)) showStep(button.dataset.nextStep);
    }));
    document.querySelectorAll('[data-prev-step]').forEach(button => button.addEventListener('click', () => showStep(button.dataset.prevStep)));
    stepButtons.forEach(button => button.addEventListener('click', () => {
        const target = Number(button.dataset.stepTarget);
        if (target <= currentStep || panelIsValid(currentStep)) showStep(target);
    }));

    function setAvailability(type, html){
        rDispo.className = `hp-availability hp-availability-${type}`;
        rDispo.innerHTML = html;
    }

    function checkDispo(){
        const hab = selHab.value, ci = fIn.value, co = fOut.value;
        if (!hab || !ci || !co || new Date(co) <= new Date(ci)){
            habitacionOcupada = false;
            setAvailability('idle', '<i class="bi bi-calendar-check"></i><span>Selecciona una habitación y fechas válidas para verificar disponibilidad.</span>');
            setBloqueo(false); return;
        }
        setAvailability('loading', '<span class="spinner-border spinner-border-sm"></span><span>Verificando disponibilidad…</span>');
        let url = `${URL_DISPO}?habitacion_id=${hab}&fecha_checkin=${ci}&fecha_checkout=${co}`;
        if (RESERVA_ID) url += `&reserva_id=${RESERVA_ID}`;
        fetch(url, { headers: { 'Accept': 'application/json' } })
            .then(r => r.json())
            .then(d => {
                habitacionOcupada = !d.disponible;
                if (d.disponible){
                    setAvailability('success', '<i class="bi bi-check-circle-fill"></i><span><strong>Habitación disponible</strong> para las fechas seleccionadas.</span>');
                    setBloqueo(false);
                } else {
                    setAvailability('danger', '<i class="bi bi-x-circle-fill"></i><span><strong>No disponible.</strong> Existe otra reserva en este período.</span>');
                    setBloqueo(true);
                }
                updateReadiness();
            })
            .catch(() => {
                habitacionOcupada = false;
                setAvailability('warning', '<i class="bi bi-exclamation-circle"></i><span>No se pudo verificar ahora. Revisa los datos antes de guardar.</span>');
                setBloqueo(false);
            });
    }

    function setBloqueo(b){
        btnGuardar.disabled = b;
        btnGuardar.classList.toggle('disabled', b);
    }

    function sugerir(){
        const hab = selHab.value, fecha = fIn.value;
        if (!hab || !fecha){ calc(); return; }
        fetch(`${URL_TARIFA}?habitacion_id=${hab}&fecha=${fecha}`, { headers: { 'Accept': 'application/json' } })
            .then(r => r.json())
            .then(d => {
                if (d.tarifa != null) fTarifa.value = parseFloat(d.tarifa).toFixed(2);
                if (d.temporada){
                    rTemporada.style.display = 'flex';
                    rTemporada.innerHTML = `<i class="bi bi-tag-fill"></i><span><strong>${d.temporada}</strong><small>Tarifa base S/ ${parseFloat(d.base).toFixed(2)}</small></span>`;
                } else {
                    rTemporada.style.display = 'none';
                }
                calc();
            })
            .catch(() => calc());
    }

    function getNights(){
        if (!fIn.value || !fOut.value) return 0;
        const d = (new Date(`${fOut.value}T12:00:00`) - new Date(`${fIn.value}T12:00:00`)) / 86400000;
        return d > 0 ? Math.round(d) : 0;
    }

    function calc(){
        const noches = getNights();
        const tarifa = parseFloat(fTarifa.value) || 0;
        const extras = extraInputs.reduce((sum, input) => sum + (parseInt(input.value || 0, 10) * parseFloat(input.dataset.price || 0)), 0);
        const payment = parseFloat(fPayment?.value || 0) || 0;
        const total = noches * tarifa + extras;
        rNoches.textContent = noches;
        rNochesLabel.textContent = noches === 1 ? 'noche' : 'noches';
        dateNights.textContent = `${noches} ${noches === 1 ? 'noche' : 'noches'}`;
        rTarifa.textContent = 'S/ ' + tarifa.toFixed(2);
        rExtras.textContent = 'S/ ' + extras.toFixed(2);
        rPayment.textContent = 'S/ ' + payment.toFixed(2);
        rTotal.textContent = 'S/ ' + total.toFixed(2);
        if (fPayment) fPayment.max = total.toFixed(2);
        updateReadiness();
    }

    function setReady(id, ready){
        const el = document.getElementById(id);
        el.classList.toggle('is-ready', ready);
        el.querySelector('i').className = ready ? 'bi bi-check-circle-fill' : 'bi bi-circle';
    }

    function updateReadiness(){
        if (selHuesped.value) guestPicker.classList.remove('is-invalid');
        setReady('readyGuest', Boolean(selHuesped.value));
        setReady('readyRoom', Boolean(selHab.value) && !habitacionOcupada);
        setReady('readyDates', getNights() > 0);
    }

    function updateNoteCount(){ noteCount.textContent = fNotas.value.length; }

    reservaForm.addEventListener('submit', event => {
        if (currentStep !== 4) { event.preventDefault(); showStep(4); return; }
        if (!btnGuardar.disabled) {
            btnGuardar.innerHTML = '<span class="spinner-border spinner-border-sm me-2"></span>Guardando reserva…';
            btnGuardar.disabled = true;
        }
    });

    if (fIn.value) fOut.min = fIn.value;
    updateNoteCount();
    calc();
    checkDispo();
    const invalidPanel = document.querySelector('[data-step-panel] .is-invalid')?.closest('[data-step-panel]');
    showStep(invalidPanel?.dataset.stepPanel || 1, false);
</script>
@endpush
@endsection
