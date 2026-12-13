@extends('layouts.app')
@section('title', 'Asistente IA')
@section('breadcrumb', 'Inicio / Asistente IA')

@section('content')
<div class="ia-assistant-page ax">
    {{-- 1. Encabezado y buscador en un solo bloque --}}
    <section class="ax-hero">
        <span class="ax-eyebrow"><i class="bi bi-stars"></i> Asistente inteligente</span>
        <h1>¿Qué quieres saber de tu hotel?</h1>
        <p>Pregunta como hablas: la IA consulta tus datos reales, los analiza y te responde.</p>

        <div class="ax-composer">
            <textarea id="iaInput" rows="1" placeholder="Ej.: ¿Cuál fue mi mejor mes en ingresos y por qué?" aria-label="Escribe tu pregunta"></textarea>
            <button type="button" class="ax-send" id="iaAsk" aria-label="Enviar pregunta"><i class="bi bi-arrow-up"></i></button>
        </div>
        <div class="ax-composer-foot">
            <span><i class="bi bi-shield-lock-fill"></i> Solo lectura · consulta únicamente datos de tu empresa</span>
            <span class="ax-tools">
                <button type="button" id="iaBtnSchema"><i class="bi bi-grid-3x3-gap"></i> Datos disponibles</button>
                <button type="button" id="iaBtnConfig"><i class="bi bi-sliders2"></i> Configurar IA</button>
            </span>
        </div>
    </section>

    <div class="ia-setup card" id="iaSetup" hidden><div class="card-body"><div class="ia-setup-icon"><i class="bi bi-lightning-charge-fill"></i></div><div><h3>Activa el asistente en 2 minutos</h3><p>Pega una clave gratuita de Google Gemini. Se guarda cifrada y solo la usa esta empresa.</p><div class="input-group"><input type="password" id="iaQuickKey" class="form-control" placeholder="Clave de Gemini"><button class="btn btn-ia" id="iaQuickSave">Activar</button></div><small>Obtén tu clave en <a href="https://aistudio.google.com/apikey" target="_blank" rel="noopener">Google AI Studio</a>.</small></div></div></div>

    <div class="ax-layout">
        <div class="ax-main">
            {{-- 2. Sugerencias agrupadas (se ocultan al iniciar una conversación) --}}
            <section class="ax-suggest" id="axSuggest">
                <div id="iaChips" class="ax-cards"></div>
                <div id="axMore" class="ax-more" hidden></div>
            </section>

            {{-- 3 y 6. Conversación con hilo de preguntas y respuestas --}}
            <div class="ax-thread-head" id="axThreadHead" hidden>
                <span><i class="bi bi-chat-square-text"></i> Conversación</span>
                <button type="button" id="axNew"><i class="bi bi-plus-lg"></i> Nueva conversación</button>
            </div>
            <div id="iaResult" class="ax-thread" aria-live="polite"></div>
        </div>

        <aside class="ax-side">
            <div class="ax-side-card"><header><span><i class="bi bi-star-fill"></i> Favoritas</span></header><div id="iaFav" class="ia-list"></div></div>
            <div class="ax-side-card"><header><span><i class="bi bi-clock-history"></i> Recientes</span></header><div id="iaHist" class="ia-list"></div></div>
        </aside>
    </div>
</div>

<div class="modal fade" id="iaConfigModal" tabindex="-1"><div class="modal-dialog modal-lg"><div class="modal-content"><div class="modal-header"><h5><i class="bi bi-gear me-2"></i>Configurar IA</h5><button class="btn-close" data-bs-dismiss="modal"></button></div><div class="modal-body"><div class="row g-3"><div class="col-md-6"><label class="form-label">Proveedor</label><select id="cfgProvider" class="form-select"></select></div><div class="col-md-6"><label class="form-label">Modelo</label><input id="cfgModel" class="form-control"></div><div class="col-12"><label class="form-label">URL base</label><input id="cfgBaseUrl" class="form-control"></div><div class="col-12"><label class="form-label">Clave API</label><div class="input-group"><input id="cfgKey" type="password" class="form-control" placeholder="Ingresa la clave API"><button class="btn btn-outline-secondary" type="button" id="cfgKeyToggle" title="Mostrar u ocultar clave"><i id="cfgKeyEye" class="bi bi-eye"></i></button></div><div class="form-text" id="cfgHelp"></div></div><div class="col-12"><div class="ia-image-config"><div class="ia-image-config-title"><i class="bi bi-images"></i><div><strong>Imágenes de Unsplash</strong><small>Permite mostrar fotos cuando preguntes “dame una imagen de…”</small></div></div><div class="input-group mt-2"><input id="cfgUnsplashKey" type="password" class="form-control" placeholder="Access Key de Unsplash"><button class="btn btn-outline-secondary" type="button" id="cfgUnsplashToggle" title="Mostrar u ocultar clave"><i id="cfgUnsplashEye" class="bi bi-eye"></i></button></div><div class="form-text">Crea una aplicación en <a href="https://unsplash.com/developers" target="_blank" rel="noopener">Unsplash Developers</a>. La clave se guarda cifrada.</div></div></div><div class="col-12 form-check form-switch ms-2"><input class="form-check-input" type="checkbox" id="cfgResumen" checked><label class="form-check-label" for="cfgResumen">Generar resumen en lenguaje natural de cada resultado</label></div></div><div class="alert alert-info mt-3 mb-0 small"><i class="bi bi-shield-lock me-1"></i>La IA solo recibe el esquema seguro y los datos del resultado; nunca tus credenciales. Las claves se guardan cifradas.</div><div id="cfgMsg" class="small mt-2"></div></div><div class="modal-footer"><button class="btn btn-ia-outline" id="cfgTest"><i class="bi bi-plug"></i> Probar conexión</button><button class="btn btn-ia" id="cfgSave"><i class="bi bi-check-lg"></i> Guardar</button></div></div></div></div>
<div class="modal fade" id="iaSchemaModal" tabindex="-1"><div class="modal-dialog modal-lg"><div class="modal-content"><div class="modal-header"><h5><i class="bi bi-table me-2"></i>Datos que puede consultar la IA</h5><button class="btn-close" data-bs-dismiss="modal"></button></div><div class="modal-body"><pre id="iaSchemaBox" class="ia-schema">Cargando…</pre></div></div></div></div>
@endsection

@push('styles')<link href="{{ asset('css/asistente-v2.css') }}?v=2" rel="stylesheet">@endpush
@push('scripts')<script src="{{ asset('js/ia-common.js') }}"></script><script src="{{ asset('js/asistente.js') }}?v=2"></script>@endpush
