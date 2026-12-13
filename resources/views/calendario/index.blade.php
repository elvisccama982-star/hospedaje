@extends('layouts.app')
@section('title', 'Calendario')
@section('breadcrumb', 'Inicio / Calendario')
@section('body-class', 'hp-calendar-page')

@section('content')
<div class="hotel-calendar-page">
    <header class="calendar-page-header">
        <div>
            <span class="calendar-eyebrow"><i class="bi bi-calendar2-week-fill"></i> Planificación hotelera</span>
            <h1 class="hp-pagetitle">Planning de habitaciones</h1>
            <p>Visualiza la ocupación por habitación y detecta espacios disponibles de inmediato.</p>
        </div>
        <div class="calendar-header-actions">
            <a href="{{ route('habitaciones.index') }}" class="btn btn-outline-primary"><i class="bi bi-door-open me-1"></i> Ver disponibilidad</a>
            <a href="{{ route('reservas.create') }}" class="btn btn-primary"><i class="bi bi-plus-lg me-1"></i> Nueva reserva</a>
        </div>
    </header>

    <section class="calendar-stats" aria-label="Resumen de reservas">
        <article class="calendar-stat calendar-stat-reservations">
            <span class="calendar-stat-icon"><i class="bi bi-journal-check"></i></span>
            <span><small>Reservas del mes</small><strong>{{ $reservasMes }}</strong><em>activas en el periodo</em></span>
        </article>
        <article class="calendar-stat calendar-stat-arrivals">
            <span class="calendar-stat-icon"><i class="bi bi-box-arrow-in-right"></i></span>
            <span><small>Llegadas de hoy</small><strong>{{ $llegadasHoy }}</strong><em>check-ins programados</em></span>
        </article>
        <article class="calendar-stat calendar-stat-stays">
            <span class="calendar-stat-icon"><i class="bi bi-person-check"></i></span>
            <span><small>En estancia</small><strong>{{ $enEstancia }}</strong><em>huéspedes alojados</em></span>
        </article>
        <article class="calendar-stat calendar-stat-departures">
            <span class="calendar-stat-icon"><i class="bi bi-box-arrow-right"></i></span>
            <span><small>Salidas de hoy</small><strong>{{ $salidasHoy }}</strong><em>check-outs programados</em></span>
        </article>
    </section>

    <section class="calendar-workspace" aria-label="Planificación de habitaciones">
        <div class="calendar-workspace-head">
            <div class="calendar-workspace-title">
                <span><i class="bi bi-grid-3x3-gap-fill"></i></span>
                <div><strong class="calendar-workspace-name">Planning de habitaciones</strong><small class="calendar-range-label">Preparando ocupación…</small></div>
            </div>

            <div class="calendar-view-switch" role="group" aria-label="Tipo de calendario">
                <button type="button" class="is-active" data-calendar-mode="planner" aria-pressed="true"><i class="bi bi-layout-three-columns"></i> Planning</button>
                <button type="button" data-calendar-mode="month" aria-pressed="false"><i class="bi bi-calendar3"></i> Mes</button>
            </div>
        </div>

        <div class="planner-toolbar">
            <div class="planner-navigation" aria-label="Navegación de fechas">
                <button type="button" data-planner-nav="prev" aria-label="Periodo anterior"><i class="bi bi-chevron-left"></i></button>
                <button type="button" data-planner-nav="today">Hoy</button>
                <button type="button" data-planner-nav="next" aria-label="Periodo siguiente"><i class="bi bi-chevron-right"></i></button>
            </div>

            <div class="planner-filters">
                <label class="planner-filter">
                    <i class="bi bi-layers"></i>
                    <select id="plannerFloor" aria-label="Filtrar planning por piso">
                        <option value="">Todos los pisos</option>
                        @foreach ($habitaciones->pluck('piso')->unique()->sort() as $piso)
                            <option value="{{ $piso }}">Piso {{ $piso }}</option>
                        @endforeach
                    </select>
                </label>
                <label class="planner-filter">
                    <i class="bi bi-stars"></i>
                    <select id="plannerType" aria-label="Filtrar planning por tipo">
                        <option value="">Todos los tipos</option>
                        @foreach ($habitaciones->pluck('tipo.nombre')->filter()->unique()->sort() as $tipo)
                            <option value="{{ $tipo }}">{{ $tipo }}</option>
                        @endforeach
                    </select>
                </label>
                <label class="planner-search">
                    <i class="bi bi-search"></i>
                    <input id="plannerSearch" type="search" placeholder="Buscar habitación" aria-label="Buscar habitación en el planning">
                </label>
            </div>

            <span class="planner-result-count" aria-live="polite">{{ $habitaciones->count() }} habitaciones</span>
        </div>

        <div class="calendar-legend planner-legend" aria-label="Estados de reserva">
            <span class="calendar-legend-label">Estados de reserva</span>
            <span><i class="is-pending"></i> Pendiente</span>
            <span><i class="is-confirmed"></i> Confirmada</span>
            <span><i class="is-checkin"></i> Check-in</span>
            <span><i class="is-checkout"></i> Check-out</span>
            <span class="planner-legend-help"><i class="bi bi-arrows-move"></i> Arrastra una estancia para reprogramarla; en Semana también puedes cambiar su duración</span>
        </div>

        <div id="plannerView" class="planner-view">
            <div class="planner-loading is-visible" aria-live="polite">
                <span class="spinner-border spinner-border-sm" aria-hidden="true"></span>
                <span>Cargando ocupación…</span>
            </div>
            <div class="calendar-error planner-error" role="alert" hidden>
                <i class="bi bi-exclamation-triangle-fill"></i>
                <span>No pudimos cargar la ocupación. Intenta actualizar la página.</span>
            </div>
            <div class="planner-scroll" tabindex="0" aria-label="Planning horizontal por habitaciones">
                <div id="roomPlanner" class="room-planner"></div>
            </div>
            <div class="planner-empty" hidden>
                <span><i class="bi bi-door-open"></i></span>
                <strong>No encontramos habitaciones</strong>
                <small>Prueba cambiando los filtros del planning.</small>
            </div>
        </div>

        <div id="monthView" class="calendar-month-view" hidden>
            <div class="calendar-tip">
                <span><i class="bi bi-lightbulb-fill"></i></span>
                <p><strong>Vista mensual:</strong> pulsa una reserva para abrir su ficha. Usa “Agenda” cuando quieras una lista compacta.</p>
                <button type="button" class="calendar-tip-close" aria-label="Ocultar recomendación"><i class="bi bi-x-lg"></i></button>
            </div>
            <div class="calendar-body">
                <div class="calendar-loading" aria-live="polite">
                    <span class="spinner-border spinner-border-sm" aria-hidden="true"></span>
                    <span>Cargando reservas…</span>
                </div>
                <div class="calendar-error month-error" role="alert" hidden>
                    <i class="bi bi-exclamation-triangle-fill"></i>
                    <span>No pudimos cargar las reservas. Intenta actualizar la página.</span>
                </div>
                <div id="calendar"></div>
            </div>
        </div>
    </section>
</div>
@endsection

@push('scripts')
<script src="https://cdn.jsdelivr.net/npm/fullcalendar@6.1.11/index.global.min.js"></script>
<script>
    document.addEventListener('DOMContentLoaded', function () {
        const rooms = @json($habitacionesPlanning);
        const eventsUrl = @json(route('calendario.eventos'));
        const updateUrlTemplate = @json(route('calendario.reprogramar', ['reserva' => '__ID__']));
        const canEditReservations = @json(auth()->user()->puede('reservas.gestionar'));
        const csrfToken = document.querySelector('meta[name="csrf-token"]').content;
        const plannerElement = document.getElementById('roomPlanner');
        const plannerView = document.getElementById('plannerView');
        const monthView = document.getElementById('monthView');
        const plannerLoading = document.querySelector('.planner-loading');
        const plannerError = document.querySelector('.planner-error');
        const plannerEmpty = document.querySelector('.planner-empty');
        const resultCount = document.querySelector('.planner-result-count');
        const rangeElement = document.querySelector('.calendar-range-label');
        const workspaceName = document.querySelector('.calendar-workspace-name');
        const floorFilter = document.getElementById('plannerFloor');
        const typeFilter = document.getElementById('plannerType');
        const searchFilter = document.getElementById('plannerSearch');
        const dateFormatter = new Intl.DateTimeFormat('es-PE', { day: 'numeric', month: 'short' });
        const rangeFormatter = new Intl.DateTimeFormat('es-PE', { day: 'numeric', month: 'short', year: 'numeric' });
        const weekdayFormatter = new Intl.DateTimeFormat('es-PE', { weekday: 'short' });
        const monthFormatter = new Intl.DateTimeFormat('es-PE', { month: 'long', year: 'numeric' });

        let plannerEvents = [];
        let plannerDays = window.innerWidth < 768 ? 7 : 14;
        let plannerStart = startOfDay(new Date());
        let monthCalendar = null;
        let resizeTimer = null;
        let draggingEvent = null;

        function notifyCalendar(message, type = 'success') {
            let notice = document.querySelector('.calendar-save-notice');
            if (!notice) {
                notice = createElement('div', 'calendar-save-notice');
                document.querySelector('.calendar-workspace').append(notice);
            }
            notice.className = `calendar-save-notice is-${type}`;
            notice.innerHTML = `<i class="bi bi-${type === 'success' ? 'check-circle-fill' : 'exclamation-triangle-fill'}"></i><span>${message}</span>`;
            clearTimeout(notice.hideTimer);
            notice.hideTimer = setTimeout(() => notice.classList.add('is-hidden'), 3500);
        }

        async function updateReservation(id, roomId, checkin, checkout, onError = null) {
            try {
                const response = await fetch(updateUrlTemplate.replace('__ID__', id), {
                    method: 'PATCH',
                    headers: {'Accept':'application/json','Content-Type':'application/json','X-CSRF-TOKEN':csrfToken},
                    body: JSON.stringify({habitacion_id: roomId, fecha_checkin: checkin, fecha_checkout: checkout})
                });
                const data = await response.json();
                if (!response.ok) throw new Error(data.message || Object.values(data.errors || {})[0]?.[0] || 'No fue posible reprogramar la reserva.');
                notifyCalendar(data.mensaje || 'Reserva actualizada.');
                await loadPlanner();
                if (monthCalendar) monthCalendar.refetchEvents();
                return true;
            } catch (error) {
                if (onError) onError();
                notifyCalendar(error.message, 'danger');
                return false;
            }
        }

        function startOfDay(date) {
            const copy = new Date(date);
            copy.setHours(0, 0, 0, 0);
            return copy;
        }

        function addDays(date, amount) {
            const copy = new Date(date);
            copy.setDate(copy.getDate() + amount);
            return copy;
        }

        function toIsoDate(date) {
            const year = date.getFullYear();
            const month = String(date.getMonth() + 1).padStart(2, '0');
            const day = String(date.getDate()).padStart(2, '0');
            return `${year}-${month}-${day}`;
        }

        function fromIsoDate(value) {
            return startOfDay(new Date(`${value}T00:00:00`));
        }

        function differenceInDays(from, to) {
            return Math.round((startOfDay(to) - startOfDay(from)) / 86400000);
        }

        function isSameDay(first, second) {
            return toIsoDate(first) === toIsoDate(second);
        }

        function createElement(tag, className, text) {
            const element = document.createElement(tag);
            if (className) element.className = className;
            if (text !== undefined) element.textContent = text;
            return element;
        }

        function updatePlannerRange() {
            const lastDay = addDays(plannerStart, plannerDays - 1);
            rangeElement.textContent = `${rangeFormatter.format(plannerStart)} – ${rangeFormatter.format(lastDay)}`;
        }

        function filteredRooms() {
            const query = searchFilter.value.trim().toLocaleLowerCase('es');
            return rooms.filter(room => {
                const sameFloor = !floorFilter.value || String(room.piso) === floorFilter.value;
                const sameType = !typeFilter.value || room.tipo === typeFilter.value;
                const matchesSearch = !query || String(room.numero).toLocaleLowerCase('es').includes(query) || room.tipo.toLocaleLowerCase('es').includes(query);
                return sameFloor && sameType && matchesSearch;
            });
        }

        function renderPlanner() {
            const visibleRooms = filteredRooms();
            const visibleRoomIds = new Set(visibleRooms.map(room => Number(room.id)));
            const visibleEvents = plannerEvents.filter(event => visibleRoomIds.has(Number(event.extendedProps.habitacionId)));
            plannerElement.replaceChildren();
            plannerElement.style.setProperty('--planner-days', plannerDays);
            plannerEmpty.hidden = visibleRooms.length > 0;
            document.querySelector('.planner-scroll').hidden = visibleRooms.length === 0;
            const roomLabel = visibleRooms.length === 1 ? 'habitación' : 'habitaciones';
            const reservationLabel = visibleEvents.length === 1 ? 'reserva' : 'reservas';
            resultCount.textContent = `${visibleRooms.length} ${roomLabel} · ${visibleEvents.length} ${reservationLabel}`;
            updatePlannerRange();
            if (!visibleRooms.length) return;

            const dates = Array.from({ length: plannerDays }, (_, index) => addDays(plannerStart, index));
            const header = createElement('div', 'planner-row planner-header-row');
            const roomHeader = createElement('div', 'planner-room-heading');
            roomHeader.append(createElement('strong', '', 'Habitación'), createElement('small', '', 'Tipo y estado'));
            header.append(roomHeader);

            dates.forEach(date => {
                const cell = createElement('div', 'planner-date-heading');
                if ([0, 6].includes(date.getDay())) cell.classList.add('is-weekend');
                if (isSameDay(date, new Date())) cell.classList.add('is-today');
                cell.append(
                    createElement('small', '', weekdayFormatter.format(date).replace('.', '')),
                    createElement('strong', '', String(date.getDate()))
                );
                header.append(cell);
            });
            plannerElement.append(header);

            const roomsByFloor = Map.groupBy
                ? Map.groupBy(visibleRooms, room => room.piso)
                : visibleRooms.reduce((map, room) => map.set(room.piso, [...(map.get(room.piso) || []), room]), new Map());

            roomsByFloor.forEach((floorRooms, floor) => {
                const floorRow = createElement('div', 'planner-floor-row');
                floorRow.append(createElement('span', '', `Piso ${floor}`), createElement('small', '', `${floorRooms.length} habitaciones`));
                plannerElement.append(floorRow);

                floorRooms.forEach(room => {
                    const row = createElement('div', 'planner-row planner-room-row');
                    const roomCell = createElement('div', 'planner-room-cell');
                    const roomBadge = createElement('span', 'planner-room-number', String(room.numero));
                    const roomCopy = createElement('span', 'planner-room-copy');
                    const statusText = room.estado === 'mantenimiento' ? 'Mantenimiento' : room.estado === 'limpieza' ? 'En limpieza' : room.estado === 'ocupada' ? 'Ocupada' : 'Disponible';
                    roomCopy.append(createElement('strong', '', room.tipo), createElement('small', `planner-room-status is-${room.estado}`, statusText));
                    roomCell.append(roomBadge, roomCopy);
                    row.append(roomCell);

                    dates.forEach(date => {
                        const cell = createElement('div', 'planner-day-cell');
                        cell.dataset.date = toIsoDate(date);
                        cell.dataset.roomId = room.id;
                        if ([0, 6].includes(date.getDay())) cell.classList.add('is-weekend');
                        if (isSameDay(date, new Date())) cell.classList.add('is-today');
                        if (canEditReservations) {
                            cell.addEventListener('dragover', event => { event.preventDefault(); cell.classList.add('is-drop-target'); });
                            cell.addEventListener('dragleave', () => cell.classList.remove('is-drop-target'));
                            cell.addEventListener('drop', event => {
                                event.preventDefault(); cell.classList.remove('is-drop-target');
                                if (!draggingEvent) return;
                                const duration = Math.max(1, differenceInDays(fromIsoDate(draggingEvent.extendedProps.checkin), fromIsoDate(draggingEvent.extendedProps.checkout)));
                                const newStart = fromIsoDate(cell.dataset.date);
                                updateReservation(draggingEvent.id, room.id, toIsoDate(newStart), toIsoDate(addDays(newStart, duration)));
                            });
                        }
                        row.append(cell);
                    });

                    visibleEvents
                        .filter(event => Number(event.extendedProps.habitacionId) === Number(room.id))
                        .forEach(event => {
                            const eventStart = fromIsoDate(event.start);
                            const eventEnd = fromIsoDate(event.end || event.start);
                            const rangeEnd = addDays(plannerStart, plannerDays);
                            if (eventEnd <= plannerStart || eventStart >= rangeEnd) return;

                            const clippedStart = eventStart < plannerStart ? plannerStart : eventStart;
                            const clippedEnd = eventEnd > rangeEnd ? rangeEnd : eventEnd;
                            const startIndex = Math.max(0, differenceInDays(plannerStart, clippedStart));
                            const endIndex = Math.max(startIndex + 1, differenceInDays(plannerStart, clippedEnd));
                            const state = event.extendedProps.estadoKey || 'pendiente';
                            const reservation = createElement('a', `planner-reservation is-${state}`);
                            reservation.href = event.url;
                            reservation.draggable = canEditReservations;
                            reservation.style.gridColumn = `${startIndex + 2} / ${endIndex + 2}`;
                            reservation.title = `${event.extendedProps.codigo} · ${event.extendedProps.huesped} · ${event.extendedProps.estado}`;
                            reservation.setAttribute('aria-label', reservation.title);
                            reservation.append(
                                createElement('strong', '', event.extendedProps.huesped),
                                createElement('small', '', `${event.extendedProps.codigo} · ${event.extendedProps.estado}`)
                            );
                            if (canEditReservations) {
                                reservation.addEventListener('dragstart', dragEvent => { draggingEvent = event; dragEvent.dataTransfer.effectAllowed = 'move'; reservation.classList.add('is-dragging'); });
                                reservation.addEventListener('dragend', () => { draggingEvent = null; reservation.classList.remove('is-dragging'); document.querySelectorAll('.is-drop-target').forEach(cell => cell.classList.remove('is-drop-target')); });
                            }
                            row.append(reservation);
                        });

                    plannerElement.append(row);
                });
            });
        }

        async function loadPlanner() {
            plannerLoading.classList.add('is-visible');
            plannerError.hidden = true;
            try {
                const url = new URL(eventsUrl, window.location.origin);
                url.searchParams.set('start', toIsoDate(plannerStart));
                url.searchParams.set('end', toIsoDate(addDays(plannerStart, plannerDays)));
                const response = await fetch(url, { headers: { Accept: 'application/json' } });
                if (!response.ok) throw new Error('No fue posible cargar el planning');
                plannerEvents = await response.json();
                renderPlanner();
            } catch (error) {
                plannerError.hidden = false;
            } finally {
                plannerLoading.classList.remove('is-visible');
            }
        }

        function ensureMonthCalendar() {
            if (monthCalendar) {
                monthCalendar.updateSize();
                return;
            }
            const loadingElement = monthView.querySelector('.calendar-loading');
            const errorElement = monthView.querySelector('.month-error');
            monthCalendar = new FullCalendar.Calendar(document.getElementById('calendar'), {
                initialView: window.innerWidth < 768 ? 'listWeek' : 'dayGridMonth',
                locale: 'es', firstDay: 1, height: 'auto', fixedWeekCount: false,
                editable: canEditReservations, eventStartEditable: canEditReservations, eventDurationEditable: canEditReservations,
                dayMaxEvents: 3, navLinks: true, nowIndicator: true, displayEventTime: false, eventDisplay: 'block',
                headerToolbar: { left: 'prev,next today', center: 'title', right: 'dayGridMonth,timeGridWeek,listWeek' },
                buttonText: { today: 'Hoy', month: 'Mes', week: 'Semana', list: 'Agenda' },
                moreLinkContent: args => `+${args.num} más`,
                noEventsContent: 'No hay reservas programadas para este periodo.',
                events: eventsUrl,
                loading: isLoading => loadingElement.classList.toggle('is-visible', isLoading),
                eventSourceFailure: () => { loadingElement.classList.remove('is-visible'); errorElement.hidden = false; },
                datesSet: info => {
                    if (monthView.hidden) return;
                    const middleDate = new Date((info.start.getTime() + info.end.getTime()) / 2);
                    rangeElement.textContent = `Vista de ${monthFormatter.format(middleDate)}`;
                },
                eventClassNames: info => [`calendar-event-${info.event.extendedProps.estadoKey || 'pendiente'}`],
                eventContent: info => {
                    const wrapper = createElement('div', 'calendar-event-content');
                    const room = createElement('strong', '', `Hab. ${info.event.extendedProps.habitacion}`);
                    const guest = createElement('span', '', info.event.extendedProps.huesped);
                    wrapper.append(room, guest);
                    return { domNodes: [wrapper] };
                },
                eventDidMount: info => {
                    info.el.title = `${info.event.extendedProps.codigo} · Hab. ${info.event.extendedProps.habitacion} · ${info.event.extendedProps.huesped} · ${info.event.extendedProps.estado}`;
                    info.el.setAttribute('aria-label', info.el.title);
                },
                eventDrop: info => {
                    const checkout = addDays(info.event.end || addDays(info.event.start, 1), -1);
                    updateReservation(info.event.id, info.event.extendedProps.habitacionId, toIsoDate(info.event.start), toIsoDate(checkout), () => info.revert());
                },
                eventResize: info => {
                    const checkout = addDays(info.event.end, -1);
                    updateReservation(info.event.id, info.event.extendedProps.habitacionId, toIsoDate(info.event.start), toIsoDate(checkout), () => info.revert());
                },
                eventClick: info => { info.jsEvent.preventDefault(); if (info.event.url) window.location.href = info.event.url; }
            });
            monthCalendar.render();
        }

        function setMode(mode) {
            const plannerMode = mode === 'planner';
            plannerView.hidden = !plannerMode;
            monthView.hidden = plannerMode;
            document.querySelector('.planner-toolbar').hidden = !plannerMode;
            document.querySelector('.planner-legend').hidden = !plannerMode;
            workspaceName.textContent = plannerMode ? 'Planning de habitaciones' : 'Calendario mensual';
            document.querySelectorAll('[data-calendar-mode]').forEach(button => {
                const active = button.dataset.calendarMode === mode;
                button.classList.toggle('is-active', active);
                button.setAttribute('aria-pressed', String(active));
            });
            if (plannerMode) updatePlannerRange(); else requestAnimationFrame(ensureMonthCalendar);
        }

        document.querySelectorAll('[data-calendar-mode]').forEach(button => button.addEventListener('click', () => setMode(button.dataset.calendarMode)));
        document.querySelectorAll('[data-planner-nav]').forEach(button => button.addEventListener('click', () => {
            const direction = button.dataset.plannerNav;
            plannerStart = direction === 'today' ? startOfDay(new Date()) : addDays(plannerStart, direction === 'prev' ? -plannerDays : plannerDays);
            loadPlanner();
        }));
        [floorFilter, typeFilter].forEach(filter => filter.addEventListener('change', renderPlanner));
        searchFilter.addEventListener('input', renderPlanner);
        document.querySelector('.calendar-tip-close').addEventListener('click', event => event.currentTarget.closest('.calendar-tip').remove());
        window.addEventListener('resize', () => {
            clearTimeout(resizeTimer);
            resizeTimer = setTimeout(() => {
                const nextDays = window.innerWidth < 768 ? 7 : 14;
                if (nextDays !== plannerDays) { plannerDays = nextDays; loadPlanner(); }
            }, 180);
        });

        loadPlanner();
    });
</script>
@endpush
