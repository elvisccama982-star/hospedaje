@extends('layouts.app')
@section('title', 'Chat IA')
@section('breadcrumb', 'Inicio / Chat IA')
@section('content')
<div class="ia-page-head"><div><span class="ia-eyebrow"><i class="bi bi-chat-dots"></i> Conversación inteligente</span><h1>Chat IA</h1><p>Conversa sobre la operación de tu hotel y aprende a usar el sistema.</p></div><a href="{{ route('asistente') }}" class="btn btn-ia-outline"><i class="bi bi-bar-chart"></i> Asistente de reportes</a></div>
<div class="card ia-chat-page-card"><div id="chatPage" class="ia-chat-page"></div></div>
<p class="ia-chat-note"><i class="bi bi-info-circle"></i> La IA puede equivocarse. Verifica los datos importantes antes de tomar decisiones.</p>
@endsection
