@if (auth()->check() && in_array(auth()->user()->rol, ['admin', 'superadmin'], true))
@php
    $iaChatRoutes = auth()->user()->rol === 'superadmin'
        ? ['enviar' => route('plataforma.asistente.ask'), 'legacy' => true]
        : ['estado' => route('ia.chat.estado'), 'enviar' => route('ia.chat.enviar'), 'limpiar' => route('ia.chat.limpiar')];
    $iaAssistantRoutes = auth()->user()->rol === 'superadmin'
        ? []
        : [
            'estado' => route('ia.asistente.estado'),
            'config' => route('ia.asistente.config'),
            'probar' => route('ia.asistente.probar'),
            'preguntar' => route('ia.asistente.preguntar'),
            'ejecutar' => route('ia.asistente.ejecutar'),
            'resumir' => route('ia.asistente.resumir'),
            'favorito' => route('ia.asistente.favorito'),
            'borrar' => route('ia.asistente.borrar'),
            'csv' => route('ia.asistente.csv'),
            'esquema' => route('ia.asistente.esquema'),
        ];
@endphp
<script>
window.IA = {
    csrf: @json(csrf_token()),
    moneda: 'S/',
    rutas: {
        chat: @json($iaChatRoutes),
        asistente: @json($iaAssistantRoutes)
    }
};
</script>
<button id="iaFab" class="ia-fab" type="button" title="Chat IA" aria-label="Abrir Chat IA"><i class="bi bi-chat-dots-fill"></i></button>
<div id="iaChatFloat" class="ia-chat-float" hidden></div>
<script src="{{ asset('js/ia-common.js') }}"></script><script src="{{ asset('js/chat-ia.js') }}"></script>
@endif
