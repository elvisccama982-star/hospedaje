@extends('layouts.app')
@section('title', 'Housekeeping')
@section('breadcrumb', 'Inicio / Housekeeping')
@section('body-class', 'hp-housekeeping-page')

@php
    $workflow = [
        'pendiente' => ['Pendiente', 'clipboard2-check', 'danger', 'Esperando atención'],
        'en_limpieza' => ['En limpieza', 'stars', 'info', 'Trabajo en curso'],
        'inspeccion' => ['Inspección', 'search-heart', 'warning', 'Validación final'],
        'mantenimiento' => ['Mantenimiento', 'tools', 'secondary', 'Revisión técnica'],
        'lista' => ['Lista', 'check2-circle', 'success', 'Preparada para vender'],
        'ocupada' => ['Ocupada', 'person-fill-lock', 'primary', 'Con huésped'],
    ];
    $nextStates = [
        'pendiente' => ['en_limpieza' => ['Iniciar', 'play-fill']],
        'en_limpieza' => ['inspeccion' => ['Enviar a inspección', 'arrow-right']],
        'inspeccion' => ['lista' => ['Aprobar', 'check2'], 'en_limpieza' => ['Devolver', 'arrow-counterclockwise']],
        'mantenimiento' => ['en_limpieza' => ['Enviar a limpieza', 'brush']],
        'lista' => ['pendiente' => ['Solicitar limpieza', 'brush'], 'mantenimiento' => ['Reportar incidencia', 'tools']],
        'ocupada' => ['en_limpieza' => ['Liberar y limpiar', 'box-arrow-right']],
    ];
    $pisos = $habitaciones->pluck('piso')->filter()->unique()->sort()->values();
    $listas = $habitaciones->where('workflow_estado', 'lista')->count();
    $porcentajeListas = $habitaciones->count() ? round($listas / $habitaciones->count() * 100) : 0;
@endphp

@section('content')
<div class="hp-page-header hk-page-header">
    <div>
        <span class="hk-eyebrow"><i class="bi bi-stars"></i> Operación diaria</span>
        <h1 class="hp-pagetitle">Tablero de Housekeeping</h1>
        <p>Asigna responsables, registra incidencias y acompaña cada habitación hasta quedar lista.</p>
    </div>
    <div class="hk-header-actions">
        <span class="hk-updated"><i class="bi bi-arrow-repeat"></i> Actualizado {{ now()->format('H:i') }}</span>
        <a href="{{ route('habitaciones.index') }}" class="btn btn-outline-primary"><i class="bi bi-door-open me-1"></i> Habitaciones</a>
    </div>
</div>

<section class="hk-command-grid" aria-label="Estado operativo de housekeeping">
    <article class="hk-readiness-card">
        <span class="hk-readiness-icon"><i class="bi bi-check2-all"></i></span>
        <div><small>Inventario preparado</small><strong>{{ $porcentajeListas }}%</strong><span>{{ $listas }} de {{ $habitaciones->count() }} habitaciones listas</span></div>
        <div class="progress"><div class="progress-bar" style="width:{{ $porcentajeListas }}%"></div></div>
    </article>
    <article><span class="hk-command-icon is-danger"><i class="bi bi-clipboard2-check"></i></span><div><strong>{{ $tareasActivas }}</strong><small>Tareas activas</small></div></article>
    <article><span class="hk-command-icon is-warning"><i class="bi bi-exclamation-diamond"></i></span><div><strong>{{ $urgentes }}</strong><small>Prioridad alta</small></div></article>
    <article><span class="hk-command-icon is-info"><i class="bi bi-brush"></i></span><div><strong>{{ $resumen['limpieza'] }}</strong><small>En preparación</small></div></article>
</section>

<section class="hk-toolbar" aria-label="Filtros de habitaciones">
    <div class="hk-search"><i class="bi bi-search"></i><input id="hkSearch" type="search" class="form-control" placeholder="Buscar habitación, tipo o responsable…"></div>
    <div class="hk-floor-filter"><i class="bi bi-layers"></i><select id="hkFloor" class="form-select"><option value="">Todos los pisos</option>@foreach($pisos as $piso)<option value="{{ $piso }}">Piso {{ $piso }}</option>@endforeach</select></div>
    <div class="hk-floor-filter"><i class="bi bi-person-check"></i><select id="hkOwner" class="form-select"><option value="">Todo el equipo</option>@foreach($equipo as $persona)<option value="{{ $persona->id }}">{{ $persona->name }}</option>@endforeach</select></div>
    <button id="hkClear" type="button" class="btn btn-light"><i class="bi bi-x-circle me-1"></i> Limpiar</button>
    <span id="hkResultsCount" class="hk-results-count">{{ $habitaciones->count() }} habitaciones</span>
</section>

<section class="hk-workflow" aria-label="Flujo de limpieza por habitación">
    @foreach ($workflow as $estado => [$titulo, $icono, $color, $descripcion])
        @php $items = $columnas[$estado] ?? collect(); @endphp
        <article class="hk-workflow-column is-{{ $estado }}" data-hk-column="{{ $estado }}">
            <header>
                <span class="hk-workflow-icon"><i class="bi bi-{{ $icono }}"></i></span>
                <div><strong>{{ $titulo }}</strong><small>{{ $descripcion }}</small></div>
                <span class="hk-workflow-count" data-hk-count>{{ $items->count() }}</span>
            </header>
            <div class="hk-workflow-list">
                @foreach ($items as $habitacion)
                    @php $tarea = $habitacion->ultimaTareaHousekeeping; @endphp
                    <article class="hk-task-card {{ (string) request('focus') === (string) $habitacion->id ? 'is-focused' : '' }}" data-hk-room data-room-id="{{ $habitacion->id }}" data-piso="{{ $habitacion->piso }}" data-owner="{{ $tarea?->asignado_a }}" data-search="{{ mb_strtolower($habitacion->numero.' '.($habitacion->tipo->nombre ?? '').' '.($tarea?->responsable?->name ?? '')) }}">
                        <div class="hk-task-top">
                            <span class="hk-task-room"><small>Habitación</small><strong>{{ $habitacion->numero }}</strong></span>
                            <span class="hk-task-floor">Piso {{ $habitacion->piso }}</span>
                        </div>
                        <div class="hk-task-type"><i class="bi bi-door-closed"></i> {{ $habitacion->tipo->nombre ?? 'Sin tipo' }}</div>
                        <div class="hk-task-badges">
                            <span class="hk-priority is-{{ $tarea?->prioridad ?? 'normal' }}"><i class="bi bi-flag-fill"></i> {{ ucfirst($tarea?->prioridad ?? 'normal') }}</span>
                            @if($tarea?->responsable)<span><i class="bi bi-person-check"></i> {{ $tarea->responsable->name }}</span>@else<span class="is-unassigned"><i class="bi bi-person-dash"></i> Sin asignar</span>@endif
                        </div>
                        @if($tarea?->notas)<p class="hk-task-note"><i class="bi bi-chat-left-text"></i> {{ str($tarea->notas)->limit(90) }}</p>@endif
                        @if($tarea?->foto_path)<a class="hk-task-photo" href="{{ Storage::url($tarea->foto_path) }}" target="_blank"><img src="{{ Storage::url($tarea->foto_path) }}" alt="Incidencia habitación {{ $habitacion->numero }}"><span><i class="bi bi-image"></i> Ver evidencia</span></a>@endif
                        @if($tarea?->iniciada_at)<div class="hk-task-time"><i class="bi bi-clock-history"></i> Iniciada {{ $tarea->iniciada_at->diffForHumans() }}</div>@endif

                        <div class="hk-task-actions">
                            @foreach($nextStates[$estado] ?? [] as $destino => [$label, $actionIcon])
                                <form method="POST" action="{{ route('housekeeping.estado', $habitacion) }}">@csrf @method('PATCH')<input type="hidden" name="estado_tarea" value="{{ $destino }}"><button class="btn {{ $destino === 'lista' ? 'btn-success' : 'btn-primary' }} btn-sm"><i class="bi bi-{{ $actionIcon }}"></i> {{ $label }}</button></form>
                            @endforeach
                            @if($estado !== 'ocupada')
                            <button type="button" class="hk-task-edit-button" data-bs-toggle="modal" data-bs-target="#hkTaskModal"
                                    data-hk-edit-task data-action="{{ route('housekeeping.estado', $habitacion) }}"
                                    data-room="{{ $habitacion->numero }}" data-room-type="{{ $habitacion->tipo->nombre ?? 'Habitación' }}"
                                    data-state="{{ $estado }}" data-owner="{{ $tarea?->asignado_a }}"
                                    data-priority="{{ $tarea?->prioridad ?? 'normal' }}" data-notes="{{ $tarea?->notas ?? '' }}"
                                    data-photo="{{ $tarea?->foto_path ? Storage::url($tarea->foto_path) : '' }}"
                                    aria-label="Editar tarea de la habitación {{ $habitacion->numero }}">
                                <i class="bi bi-sliders"></i>
                            </button>
                            @endif
                        </div>
                    </article>
                @endforeach
                <div class="hk-column-empty"><i class="bi bi-check2-circle"></i><span>Sin habitaciones</span></div>
            </div>
        </article>
    @endforeach
</section>

<div class="modal fade" id="hkTaskModal" tabindex="-1" aria-labelledby="hkTaskModalTitle" aria-hidden="true">
    <div class="modal-dialog modal-dialog-scrollable">
        <div class="modal-content hk-task-modal">
            <form id="hkTaskModalForm" method="POST" enctype="multipart/form-data">
                @csrf @method('PATCH')
                <div class="modal-header">
                    <div class="hk-modal-heading">
                        <span><i class="bi bi-stars"></i></span>
                        <div><small>GESTIÓN DE HOUSEKEEPING</small><h2 class="modal-title" id="hkTaskModalTitle">Habitación <b id="hkModalRoom">—</b></h2><p id="hkModalRoomType">—</p></div>
                    </div>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Cerrar"></button>
                </div>
                <div class="modal-body">
                    <div class="hk-modal-grid">
                        <label><span><i class="bi bi-kanban"></i> Etapa de la tarea</span><select id="hkModalState" name="estado_tarea" class="form-select" required><option value="pendiente">Pendiente</option><option value="en_limpieza">En limpieza</option><option value="inspeccion">Inspección</option><option value="lista">Lista</option><option value="mantenimiento">Mantenimiento</option></select></label>
                        <label><span><i class="bi bi-person-check"></i> Responsable</span><select id="hkModalOwner" name="asignado_a" class="form-select"><option value="">Sin asignar</option>@foreach($equipo as $persona)<option value="{{ $persona->id }}">{{ $persona->name }} · {{ ucfirst($persona->rol) }}</option>@endforeach</select></label>
                        <label><span><i class="bi bi-flag"></i> Prioridad</span><select id="hkModalPriority" name="prioridad" class="form-select">@foreach(['baja','normal','alta','urgente'] as $prioridad)<option value="{{ $prioridad }}">{{ ucfirst($prioridad) }}</option>@endforeach</select></label>
                        <label class="is-full"><span><i class="bi bi-chat-left-text"></i> Observaciones</span><textarea id="hkModalNotes" name="notas" rows="4" maxlength="1000" class="form-control" placeholder="Describe indicaciones, hallazgos o incidencias de la habitación…"></textarea><small><span id="hkModalNoteCount">0</span>/1000 caracteres</small></label>
                        <label class="is-full hk-modal-file"><span><i class="bi bi-camera"></i> Evidencia fotográfica</span><input id="hkModalPhoto" type="file" name="foto" accept="image/*" class="form-control"><small>JPG, PNG o WEBP · máximo 4 MB.</small></label>
                        <a id="hkModalCurrentPhoto" class="hk-modal-current-photo" href="#" target="_blank" hidden><i class="bi bi-image"></i><span>Ver fotografía actual</span><i class="bi bi-box-arrow-up-right"></i></a>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-light" data-bs-dismiss="modal">Cancelar</button>
                    <button type="submit" class="btn btn-primary" id="hkModalSave"><i class="bi bi-check2-circle me-1"></i> Guardar tarea</button>
                </div>
            </form>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script>
(() => {
    const search = document.getElementById('hkSearch');
    const floor = document.getElementById('hkFloor');
    const owner = document.getElementById('hkOwner');
    const rooms = [...document.querySelectorAll('[data-hk-room]')];
    const columns = [...document.querySelectorAll('[data-hk-column]')];
    const storageKey = 'hp-housekeeping-filters';
    const focusedRoom = document.querySelector('.hk-task-card.is-focused');
    const taskModal = document.getElementById('hkTaskModal');
    const taskModalForm = document.getElementById('hkTaskModalForm');
    const modalNotes = document.getElementById('hkModalNotes');
    const modalNoteCount = document.getElementById('hkModalNoteCount');
    if (!focusedRoom) {
        try { const saved = JSON.parse(localStorage.getItem(storageKey) || '{}'); search.value = saved.q || ''; floor.value = saved.floor || ''; owner.value = saved.owner || ''; } catch (_) {}
    }
    function filter(){
        const q = search.value.trim().toLocaleLowerCase('es'); let count = 0;
        rooms.forEach(room => { const visible = (!q || room.dataset.search.includes(q)) && (!floor.value || room.dataset.piso === floor.value) && (!owner.value || room.dataset.owner === owner.value); room.hidden = !visible; if(visible) count++; });
        columns.forEach(column => { const visible = [...column.querySelectorAll('[data-hk-room]')].filter(room => !room.hidden).length; column.querySelector('[data-hk-count]').textContent = visible; column.classList.toggle('has-no-results', visible === 0); });
        document.getElementById('hkResultsCount').textContent = `${count} ${count === 1 ? 'habitación' : 'habitaciones'}`;
        localStorage.setItem(storageKey, JSON.stringify({q:q,floor:floor.value,owner:owner.value}));
    }
    [search, floor, owner].forEach(input => input.addEventListener(input === search ? 'input' : 'change', filter));
    document.getElementById('hkClear').addEventListener('click', () => { search.value=''; floor.value=''; owner.value=''; filter(); search.focus(); });
    document.querySelectorAll('.hk-task-card form').forEach(form => form.addEventListener('submit', () => { const button=form.querySelector('button[type="submit"],button:not([type])'); if(button){button.disabled=true;button.innerHTML='<span class="spinner-border spinner-border-sm"></span> Guardando…';} }));
    taskModal.addEventListener('show.bs.modal', event => {
        const button = event.relatedTarget;
        taskModalForm.action = button.dataset.action;
        document.getElementById('hkModalRoom').textContent = button.dataset.room;
        document.getElementById('hkModalRoomType').textContent = button.dataset.roomType;
        document.getElementById('hkModalState').value = button.dataset.state;
        document.getElementById('hkModalOwner').value = button.dataset.owner || '';
        document.getElementById('hkModalPriority').value = button.dataset.priority || 'normal';
        modalNotes.value = button.dataset.notes || '';
        modalNoteCount.textContent = modalNotes.value.length;
        document.getElementById('hkModalPhoto').value = '';
        const currentPhoto = document.getElementById('hkModalCurrentPhoto');
        currentPhoto.hidden = !button.dataset.photo;
        currentPhoto.href = button.dataset.photo || '#';
    });
    modalNotes.addEventListener('input', () => modalNoteCount.textContent = modalNotes.value.length);
    taskModalForm.addEventListener('submit', () => {
        const button = document.getElementById('hkModalSave');
        button.disabled = true;
        button.innerHTML = '<span class="spinner-border spinner-border-sm me-1"></span> Guardando tarea…';
    });
    filter();
    if (focusedRoom) {
        requestAnimationFrame(() => {
            focusedRoom.scrollIntoView({behavior:'smooth', block:'center', inline:'center'});
            setTimeout(() => focusedRoom.classList.remove('is-focused'), 4200);
        });
    }
})();
</script>
@endpush
