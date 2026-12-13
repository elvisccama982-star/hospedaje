@extends('layouts.plataforma')
@section('title', 'Empresas')

@section('content')
@php
    $hayFiltros = request()->filled('q') || request()->filled('estado') || request()->filled('plan_id') || request()->filled('vigencia') || request()->filled('riesgo');
@endphp

<section class="platform-companies-page">
    <div class="platform-hero">
        <div>
            <span class="platform-eyebrow"><i class="bi bi-buildings"></i> Directorio SaaS</span>
            <h1 class="hp-pagetitle mb-1">Empresas registradas</h1>
            <p>Supervisa hoteles, planes, usuarios y vigencia de suscripciones desde una vista más clara.</p>
        </div>
        <div class="platform-hero-actions">
            <a href="{{ route('plataforma.empresas.create') }}" class="btn btn-primary">
                <i class="bi bi-plus-lg me-1"></i> Nueva empresa
            </a>
            <a href="{{ route('plataforma.empresas.export') }}" class="btn btn-light">
                <i class="bi bi-download me-1"></i> Exportar CSV
            </a>
            <a href="{{ route('plataforma.auditoria') }}" class="btn btn-light">
                <i class="bi bi-shield-check me-1"></i> Auditoría
            </a>
            <span class="platform-counter">{{ $empresas->total() }} resultados</span>
            @if ($hayFiltros)
                <a href="{{ route('plataforma.empresas.index') }}" class="btn btn-light">
                    <i class="bi bi-x-circle me-1"></i> Limpiar filtros
                </a>
            @endif
        </div>
    </div>

    <div class="platform-company-kpis">
        <article>
            <span><i class="bi bi-building-check"></i></span>
            <div>
                <small>Total empresas</small>
                <strong>{{ $resumen['total'] ?? $empresas->total() }}</strong>
            </div>
        </article>
        <article class="is-success">
            <span><i class="bi bi-check2-circle"></i></span>
            <div>
                <small>Activas</small>
                <strong>{{ $resumen['activas'] ?? 0 }}</strong>
            </div>
        </article>
        <article class="is-danger">
            <span><i class="bi bi-pause-circle"></i></span>
            <div>
                <small>Suspendidas</small>
                <strong>{{ $resumen['suspendidas'] ?? 0 }}</strong>
            </div>
        </article>
        <article class="is-info">
            <span><i class="bi bi-hourglass-split"></i></span>
            <div>
                <small>En prueba</small>
                <strong>{{ $resumen['prueba'] ?? 0 }}</strong>
            </div>
        </article>
        <article class="is-warning">
            <span><i class="bi bi-exclamation-triangle"></i></span>
            <div>
                <small>Atención</small>
                <strong>{{ ($resumen['vencidas'] ?? 0) + ($resumen['por_vencer'] ?? 0) }}</strong>
                <small class="platform-kpi-note">{{ $resumen['por_vencer'] ?? 0 }} por vencer · {{ $resumen['vencidas'] ?? 0 }} vencidas</small>
            </div>
        </article>
    </div>

    <div class="platform-company-toolbar">
        <form method="GET" class="platform-company-filter">
            <label class="platform-search">
                <i class="bi bi-search"></i>
                <input id="companySearch" type="search" name="q" value="{{ request('q') }}" placeholder="Buscar por nombre, RUC o correo..." autocomplete="off">
            </label>

            <label class="platform-select">
                <i class="bi bi-funnel"></i>
                <select name="estado">
                    <option value="">Todas las empresas</option>
                    <option value="activas" @selected(request('estado') === 'activas')>Solo activas</option>
                    <option value="suspendidas" @selected(request('estado') === 'suspendidas')>Solo suspendidas</option>
                </select>
            </label>

            <label class="platform-select">
                <i class="bi bi-gem"></i>
                <select name="plan_id">
                    <option value="">Todos los planes</option>
                    @foreach ($planes as $plan)
                        <option value="{{ $plan->id }}" @selected((string) request('plan_id') === (string) $plan->id)>{{ $plan->nombre }}</option>
                    @endforeach
                </select>
            </label>

            <label class="platform-select">
                <i class="bi bi-calendar2-check"></i>
                <select name="vigencia">
                    <option value="">Toda vigencia</option>
                    <option value="prueba" @selected(request('vigencia') === 'prueba')>En prueba</option>
                    <option value="activa" @selected(request('vigencia') === 'activa')>Vigentes</option>
                    <option value="vencida" @selected(request('vigencia') === 'vencida')>Vencidas</option>
                    <option value="suspendida" @selected(request('vigencia') === 'suspendida')>Suspendidas</option>
                </select>
            </label>

            <label class="platform-risk-toggle">
                <input type="checkbox" name="riesgo" value="1" @checked(request()->boolean('riesgo'))>
                <span><i class="bi bi-bell"></i> Vencen en 7 días</span>
            </label>

            <button class="btn btn-primary">
                <i class="bi bi-sliders me-1"></i> Aplicar
            </button>
        </form>
    </div>

    <form method="POST" action="{{ route('plataforma.empresas.bulk') }}" id="bulkSelectionForm" class="platform-bulk-toolbar" data-bulk-form>
        @csrf
        <div><i class="bi bi-check2-square"></i><strong data-selected-count>0 seleccionadas</strong><small>Aplica una acción a varias empresas.</small></div>
        <select name="accion" class="form-select form-select-sm" aria-label="Acción masiva"><option value="suspender">Suspender seleccionadas</option><option value="activar">Activar seleccionadas</option></select>
        <button class="btn btn-sm btn-outline-primary" disabled data-bulk-submit><i class="bi bi-lightning-charge me-1"></i> Aplicar</button>
    </form>

    <div class="platform-company-table card d-none d-lg-block">
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead>
                    <tr>
                        <th class="platform-select-cell"><input type="checkbox" id="selectAllCompanies" aria-label="Seleccionar todas"></th>
                        <th>Empresa</th>
                        <th>Plan</th>
                        <th>Uso</th>
                        <th>Suscripción</th>
                        <th>Estado</th>
                        <th class="text-end">Acciones</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($empresas as $e)
                        @php
                            $suscripcion = $e->estadoSuscripcion();
                            $dias = $e->diasRestantes();
                            $iniciales = collect(explode(' ', trim($e->nombre)))->filter()->take(2)->map(fn ($p) => mb_substr($p, 0, 1))->implode('');
                        @endphp
                        <tr data-company-item data-search-text="{{ strtolower($e->nombre.' '.$e->email.' '.$e->ruc) }}">
                            <td class="platform-select-cell"><input type="checkbox" name="empresa_ids[]" value="{{ $e->id }}" form="bulkSelectionForm" data-company-check aria-label="Seleccionar {{ $e->nombre }}"></td>
                            <td>
                                <div class="platform-company-name">
                                    <span>{{ $iniciales ?: 'HP' }}</span>
                                    <div>
                                        <a href="{{ route('plataforma.empresas.show', $e) }}">{{ $e->nombre }}</a>
                                        <small>{{ $e->email ?: 'Sin correo registrado' }}</small>
                                        @if ($e->usuarios->first())
                                            <em><i class="bi bi-person me-1"></i>{{ $e->usuarios->first()->name }} · último acceso {{ optional($e->usuarios->first()->last_login_at)->diffForHumans() ?: 'nunca' }}</em>
                                        @endif
                                        @if ($e->ruc)
                                            <em>RUC {{ $e->ruc }}</em>
                                        @endif
                                    </div>
                                </div>
                            </td>
                            <td>
                                <span class="platform-plan-badge">
                                    <i class="bi bi-gem"></i> {{ $e->plan->nombre ?? 'Sin plan' }}
                                </span>
                            </td>
                            <td>
                                <div class="platform-usage-mini">
                                    <strong>{{ $e->usuarios_count }} <small>usuarios</small></strong>
                                    <div><span style="width:{{ $e->plan?->max_usuarios ? min(100, round(($e->usuarios_count / $e->plan->max_usuarios) * 100)) : 14 }}%"></span></div>
                                    <small>{{ $e->habitaciones_count }} habitaciones · {{ $e->reservas_count }} reservas</small>
                                </div>
                            </td>
                            <td>
                                <span class="platform-subscription is-{{ $suscripcion }}">
                                    {{ ucfirst($suscripcion) }}
                                </span>
                                <small class="platform-date">
                                    @if ($dias > 0)
                                        {{ $dias }} días restantes
                                    @else
                                        Sin días vigentes
                                    @endif
                                </small>
                            </td>
                            <td>
                                @if ($e->activo)
                                    <span class="platform-status is-active"><i class="bi bi-check-circle-fill"></i> Activa</span>
                                @else
                                    <span class="platform-status is-paused"><i class="bi bi-pause-circle-fill"></i> Suspendida</span>
                                @endif
                            </td>
                            <td class="text-end">
                                <div class="platform-actions">
                                    <a href="{{ route('plataforma.empresas.show', $e) }}" class="btn btn-sm btn-outline-primary">
                                        <i class="bi bi-eye me-1"></i> Ver
                                    </a>
                                    <button
                                        type="button"
                                        class="btn btn-sm btn-outline-{{ $e->activo ? 'danger' : 'success' }}"
                                        data-company-toggle
                                        data-action="{{ route('plataforma.empresas.toggle', $e) }}"
                                        data-name="{{ $e->nombre }}"
                                        data-state="{{ $e->activo ? 'suspender' : 'activar' }}">
                                        <i class="bi bi-{{ $e->activo ? 'pause' : 'play' }}-fill me-1"></i>
                                        {{ $e->activo ? 'Suspender' : 'Activar' }}
                                    </button>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7">
                                <div class="platform-empty-state">
                                    <i class="bi bi-search-heart"></i>
                                    <strong>No encontramos empresas</strong>
                                    <small>Prueba limpiar filtros o buscar con otro nombre, RUC o correo.</small>
                                </div>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    <div class="platform-company-cards d-lg-none">
        @forelse ($empresas as $e)
            @php
                $suscripcion = $e->estadoSuscripcion();
                $dias = $e->diasRestantes();
                $iniciales = collect(explode(' ', trim($e->nombre)))->filter()->take(2)->map(fn ($p) => mb_substr($p, 0, 1))->implode('');
            @endphp
            <article class="platform-company-card" data-company-item data-search-text="{{ strtolower($e->nombre.' '.$e->email.' '.$e->ruc) }}">
                <header>
                    <input type="checkbox" name="empresa_ids[]" value="{{ $e->id }}" form="bulkSelectionForm" data-company-check aria-label="Seleccionar {{ $e->nombre }}">
                    <span>{{ $iniciales ?: 'HP' }}</span>
                    <div>
                        <strong>{{ $e->nombre }}</strong>
                        <small>{{ $e->email ?: 'Sin correo registrado' }}</small>
                    </div>
                    @if ($e->activo)
                        <em class="platform-status is-active">Activa</em>
                    @else
                        <em class="platform-status is-paused">Suspendida</em>
                    @endif
                </header>

                <div class="platform-company-card-grid">
                    <span><small>Plan</small><strong>{{ $e->plan->nombre ?? 'Sin plan' }}</strong></span>
                    <span><small>Usuarios</small><strong>{{ $e->usuarios_count }}</strong></span>
                    <span><small>Suscripción</small><strong>{{ ucfirst($suscripcion) }}</strong></span>
                    <span><small>Vigencia</small><strong>{{ $dias > 0 ? $dias.' días' : 'Sin vigencia' }}</strong></span>
                </div>

                <footer>
                    <a href="{{ route('plataforma.empresas.show', $e) }}" class="btn btn-outline-primary btn-sm">
                        <i class="bi bi-eye me-1"></i> Ver detalle
                    </a>
                    <button
                        type="button"
                        class="btn btn-sm btn-outline-{{ $e->activo ? 'danger' : 'success' }}"
                        data-company-toggle
                        data-action="{{ route('plataforma.empresas.toggle', $e) }}"
                        data-name="{{ $e->nombre }}"
                        data-state="{{ $e->activo ? 'suspender' : 'activar' }}">
                        <i class="bi bi-{{ $e->activo ? 'pause' : 'play' }}-fill me-1"></i>
                        {{ $e->activo ? 'Suspender' : 'Activar' }}
                    </button>
                </footer>
            </article>
        @empty
            <div class="platform-empty-state">
                <i class="bi bi-search-heart"></i>
                <strong>No encontramos empresas</strong>
                <small>Prueba limpiar filtros o buscar con otro nombre, RUC o correo.</small>
            </div>
        @endforelse
    </div>

    <div class="platform-pagination">
        {{ $empresas->links() }}
    </div>
</section>

<div class="modal fade" id="companyToggleModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <form method="POST" class="modal-content platform-confirm-modal" data-company-toggle-form>
            @csrf
            <div class="modal-header">
                <div class="platform-confirm-title">
                    <span><i class="bi bi-shield-exclamation"></i></span>
                    <div>
                        <h5 class="modal-title">Confirmar cambio de estado</h5>
                        <small>Esta acción afecta el acceso de la empresa al sistema.</small>
                    </div>
                </div>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Cerrar"></button>
            </div>
            <div class="modal-body">
                <p class="mb-0" data-company-toggle-copy>¿Deseas cambiar el estado de esta empresa?</p>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-light" data-bs-dismiss="modal">Cancelar</button>
                <button type="submit" class="btn btn-primary" data-company-toggle-submit>Confirmar</button>
            </div>
        </form>
    </div>
</div>

@if (session('temporary_password'))
    <div class="modal fade" id="temporaryPasswordModal" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content platform-confirm-modal">
                <div class="modal-header"><div class="platform-confirm-title"><span><i class="bi bi-key-fill"></i></span><div><h5 class="modal-title">Contraseña temporal generada</h5><small>Entrégala al administrador y solicita que la cambie.</small></div></div><button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Cerrar"></button></div>
                <div class="modal-body"><div class="platform-temporary-password">{{ session('temporary_password') }}</div><button type="button" class="btn btn-light w-100" data-copy-password><i class="bi bi-copy me-1"></i> Copiar contraseña</button></div>
            </div>
        </div>
    </div>
@endif
@endsection

@push('scripts')
<script>
    (() => {
        const search = document.getElementById('companySearch');
        const items = [...document.querySelectorAll('[data-company-item]')];
        if (!search || !items.length) return;
        let empty = document.querySelector('[data-company-search-empty]');
        if (!empty) {
            empty = document.createElement('div');
            empty.className = 'platform-empty-state';
            empty.dataset.companySearchEmpty = 'true';
            empty.innerHTML = '<i class="bi bi-search-heart"></i><strong>No se encontraron coincidencias</strong><small>Prueba con otro nombre, RUC o correo.</small>';
            document.querySelector('.platform-company-cards')?.appendChild(empty);
            empty.style.display = 'none';
        }
        const filter = () => {
            const query = search.value.trim().toLowerCase();
            let visible = 0;
            items.forEach(item => { const matches = !query || item.dataset.searchText.includes(query); item.hidden = !matches; if (matches) visible++; });
            if (empty) empty.style.display = visible ? 'none' : '';
        };
        search.addEventListener('input', filter);
        filter();
    })();

    document.querySelectorAll('[data-company-toggle]').forEach(button => {
        button.addEventListener('click', () => {
            const modalElement = document.getElementById('companyToggleModal');
            const form = document.querySelector('[data-company-toggle-form]');
            const copy = document.querySelector('[data-company-toggle-copy]');
            const submit = document.querySelector('[data-company-toggle-submit]');
            const state = button.dataset.state || 'cambiar';
            const company = button.dataset.name || 'esta empresa';

            form.action = button.dataset.action;
            copy.textContent = `¿Seguro que deseas ${state} la empresa "${company}"?`;
            submit.innerHTML = state === 'activar'
                ? '<i class="bi bi-play-fill me-1"></i> Activar empresa'
                : '<i class="bi bi-pause-fill me-1"></i> Suspender empresa';
            submit.className = state === 'activar' ? 'btn btn-success' : 'btn btn-danger';

            bootstrap.Modal.getOrCreateInstance(modalElement).show();
        });
    });

    const passwordModal = document.getElementById('temporaryPasswordModal');
    if (passwordModal) {
        bootstrap.Modal.getOrCreateInstance(passwordModal).show();
        passwordModal.querySelector('[data-copy-password]')?.addEventListener('click', async event => {
            await navigator.clipboard?.writeText(passwordModal.querySelector('.platform-temporary-password')?.textContent.trim() || '');
            event.currentTarget.innerHTML = '<i class="bi bi-check2 me-1"></i> Copiada';
        });
    }

    const bulkForm = document.querySelector('[data-bulk-form]');
    const selectAll = document.getElementById('selectAllCompanies');
    const companyChecks = [...document.querySelectorAll('[data-company-check]')];
    const selectedCount = document.querySelector('[data-selected-count]');
    const bulkSubmit = document.querySelector('[data-bulk-submit]');
    const refreshBulkState = () => {
        const selected = companyChecks.filter(check => check.checked).length;
        if (selectedCount) selectedCount.textContent = selected + (selected === 1 ? ' seleccionada' : ' seleccionadas');
        if (bulkSubmit) bulkSubmit.disabled = selected === 0;
        if (selectAll) selectAll.checked = companyChecks.length > 0 && selected === companyChecks.length;
    };
    selectAll?.addEventListener('change', () => { companyChecks.forEach(check => { check.checked = selectAll.checked; }); refreshBulkState(); });
    companyChecks.forEach(check => check.addEventListener('change', refreshBulkState));
    bulkForm?.addEventListener('submit', event => { if (!companyChecks.some(check => check.checked) || !confirm('¿Aplicar esta acción a las empresas seleccionadas?')) event.preventDefault(); });
    refreshBulkState();
</script>
@endpush
