<?php

namespace App\Http\Controllers;

use App\Models\IaConsulta;
use App\Services\Ia\IaService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Response;
use Throwable;

class AsistenteController extends Controller
{
    public function __construct(private readonly IaService $ia) {}

    public function index() { return view('asistente.index'); }
    public function estado(): JsonResponse { return response()->json($this->ia->estado()); }

    public function guardarConfig(Request $request): JsonResponse
    {
        $data = $request->validate(['provider' => ['nullable', 'string', 'max:30'], 'base_url' => ['nullable', 'url', 'max:255'], 'model' => ['nullable', 'string', 'max:100'], 'api_key' => ['nullable', 'string', 'max:500'], 'image_api_key' => ['nullable', 'string', 'max:500'], 'use_resumen' => ['nullable', 'boolean']]);
        $this->ia->guardarConfig($data);
        return response()->json(['ok' => true, 'mensaje' => 'Configuración guardada de forma segura.']);
    }

    public function probar(): JsonResponse { return response()->json($this->ia->probar()); }

    public function preguntar(Request $request): JsonResponse
    {
        $data = $request->validate(['pregunta' => ['required', 'string', 'max:500'], 'previo' => ['nullable', 'array']]);
        try { return response()->json(array_merge(['ok' => true], $this->ia->preguntar($data['pregunta'], $data['previo'] ?? null))); }
        catch (Throwable $e) { report($e); return response()->json(['ok' => false, 'mensaje' => 'No se pudo preparar el reporte. Intenta nuevamente.'], 500); }
    }

    public function ejecutar(Request $request): JsonResponse
    {
        $data = $request->validate(['id' => ['required', 'integer']]);
        return response()->json(array_merge(['ok' => true], $this->ia->ejecutar((int) $data['id'])));
    }

    public function resumir(Request $request): JsonResponse
    {
        $data = $request->validate(['pregunta' => ['required', 'string', 'max:500'], 'columnas' => ['required', 'array'], 'filas' => ['required', 'array']]);
        return response()->json(['ok' => true, 'resumen' => $this->ia->resumir($data['pregunta'], $data['columnas'], $data['filas'])]);
    }

    public function favorito(Request $request): JsonResponse
    {
        $data = $request->validate(['id' => ['required', 'integer']]);
        $consulta = IaConsulta::where('empresa_id', auth()->user()->empresa_id)->where('user_id', auth()->id())->findOrFail($data['id']);
        $consulta->update(['favorito' => ! $consulta->favorito]);
        return response()->json(['ok' => true]);
    }

    public function borrar(Request $request): JsonResponse
    {
        $data = $request->validate(['id' => ['required', 'integer']]);
        IaConsulta::where('empresa_id', auth()->user()->empresa_id)->where('user_id', auth()->id())->findOrFail($data['id'])->delete();
        return response()->json(['ok' => true]);
    }

    public function csv(Request $request)
    {
        $data = $request->validate(['columnas' => ['required', 'array'], 'filas' => ['nullable', 'array']]);
        $columns = $data['columnas']; $rows = $data['filas'] ?? [];
        return Response::streamDownload(function () use ($columns, $rows) {
            $handle = fopen('php://output', 'wb'); fputcsv($handle, $columns);
            foreach ($rows as $row) fputcsv($handle, array_map(fn ($column) => $row[$column] ?? '', $columns));
            fclose($handle);
        }, 'reporte-ia-'.now()->format('Ymd-His').'.csv', ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    public function esquema(): JsonResponse { return response()->json(['esquema' => $this->ia->esquema()]); }

    /** Compatibilidad con el widget anterior. */
    public function ask(Request $request): JsonResponse
    {
        $data = $request->validate(['pregunta' => ['required', 'string', 'max:2000']]);
        return response()->json(['answer' => $this->ia->chat($data['pregunta'])['texto'], 'ok' => true]);
    }
}
