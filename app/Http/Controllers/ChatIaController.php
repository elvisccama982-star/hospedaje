<?php

namespace App\Http\Controllers;

use App\Services\Ia\IaService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class ChatIaController extends Controller
{
    public function __construct(private readonly IaService $ia) {}

    // El Chat IA se unificó con el Asistente IA (conversación con seguimiento, tablas y gráficos).
    // Se conserva la ruta para que los enlaces y marcadores antiguos sigan funcionando.
    public function index() { return redirect()->route('asistente'); }

    public function estado(): JsonResponse
    {
        $estado = $this->ia->estado();
        return response()->json(['ok' => true, 'listo' => $estado['listo'], 'historial' => session($this->sessionKey(), []), 'sugerencias' => $estado['sugerencias']]);
    }

    public function enviar(Request $request): JsonResponse
    {
        $data = $request->validate(['mensaje' => ['required', 'string', 'max:500']]);
        $history = session($this->sessionKey(), []);
        $answer = $this->ia->chat($data['mensaje'], $history);
        $history[] = ['role' => 'user', 'content' => $data['mensaje']];
        $history[] = ['role' => 'assistant', 'content' => $answer['texto']];
        session([$this->sessionKey() => array_slice($history, -12)]);
        return response()->json(['ok' => true, 'texto' => $answer['texto']]);
    }

    public function limpiar(): JsonResponse
    {
        session()->forget($this->sessionKey());
        return response()->json(['ok' => true]);
    }

    private function sessionKey(): string
    {
        return 'ia_chat_'.auth()->user()->empresa_id.'_'.auth()->id();
    }
}
