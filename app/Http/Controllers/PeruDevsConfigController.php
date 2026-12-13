<?php

namespace App\Http\Controllers;

use App\Models\PeruDevsConfig;
use App\Services\PeruDevsDni;
use Illuminate\Http\Request;
use RuntimeException;

class PeruDevsConfigController extends Controller
{
    public function edit(PeruDevsDni $service)
    {
        return view('configuracion.perudevs', [
            'config' => $service->configuracion(),
        ]);
    }

    public function update(Request $request, PeruDevsDni $service)
    {
        $data = $request->validate([
            'base_url' => ['required', 'url', 'max:255'],
            'token' => ['nullable', 'string', 'max:500'],
            'timeout' => ['required', 'integer', 'min:3', 'max:60'],
            'habilitado' => ['nullable', 'boolean'],
        ]);

        $service->guardarConfiguracion($data);

        return back()->with('ok', 'Configuración de RENIEC guardada de forma segura.');
    }

    public function probar(Request $request, PeruDevsDni $service)
    {
        $data = $request->validate([
            'dni_prueba' => ['nullable', 'string', 'regex:/^[0-9]{8}$/'],
        ], [
            'dni_prueba.regex' => 'El DNI de prueba debe contener exactamente 8 números.',
        ]);

        try {
            $result = $service->probar($data['dni_prueba'] ?? null);

            return back()
                ->with($result['ok'] ? 'ok' : 'error', $result['mensaje'])
                ->with('perudevs_test', $result);
        } catch (RuntimeException $exception) {
            return back()->with('error', $exception->getMessage());
        }
    }
}
