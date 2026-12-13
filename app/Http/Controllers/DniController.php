<?php

namespace App\Http\Controllers;

use App\Models\Huesped;
use App\Services\PeruDevsDni;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use RuntimeException;

class DniController extends Controller
{
    public function consultar(Request $request, PeruDevsDni $peruDevs): JsonResponse
    {
        abort_unless(
            $request->user()->puede('reservas.gestionar') || $request->user()->puede('huespedes.gestionar'),
            403
        );

        $data = $request->validate([
            'dni' => ['required', 'string', 'regex:/^[0-9]{8}$/'],
            'guardar' => ['nullable', 'boolean'],
        ], [
            'dni.regex' => 'El DNI debe contener exactamente 8 números.',
        ]);

        $huesped = Huesped::query()
            ->where('documento_tipo', 'DNI')
            ->where('documento_numero', $data['dni'])
            ->first();

        if ($huesped) {
            return response()->json([
                'ok' => true,
                'origen' => 'local',
                'creado' => false,
                'mensaje' => 'El huésped ya estaba registrado y fue seleccionado.',
                'huesped' => $this->huespedPayload($huesped),
            ]);
        }

        try {
            $persona = $peruDevs->consultar($data['dni']);
        } catch (RuntimeException $exception) {
            $status = in_array($exception->getCode(), [404, 422, 429, 503], true)
                ? $exception->getCode()
                : 503;

            return response()->json([
                'ok' => false,
                'mensaje' => $exception->getMessage(),
            ], $status);
        }

        if ($persona['nombres'] === '' || $persona['apellidos'] === '') {
            return response()->json([
                'ok' => false,
                'mensaje' => 'La consulta respondió sin nombres completos. Registra al huésped manualmente.',
            ], 422);
        }

        if (! $request->boolean('guardar')) {
            return response()->json([
                'ok' => true,
                'origen' => 'perudevs',
                'creado' => false,
                'mensaje' => 'DNI encontrado. Revisa los datos antes de guardar.',
                'persona' => $persona,
            ]);
        }

        $huesped = Huesped::firstOrCreate(
            ['documento_tipo' => 'DNI', 'documento_numero' => $data['dni']],
            [
                'nombres' => $persona['nombres'],
                'apellidos' => $persona['apellidos'],
                'nacionalidad' => 'Peru',
                'direccion' => $persona['direccion'] ?: null,
            ]
        );

        return response()->json([
            'ok' => true,
            'origen' => 'perudevs',
            'creado' => $huesped->wasRecentlyCreated,
            'mensaje' => $huesped->wasRecentlyCreated
                ? 'Huésped consultado, registrado y seleccionado automáticamente.'
                : 'El huésped ya estaba registrado y fue seleccionado.',
            'huesped' => $this->huespedPayload($huesped),
        ]);
    }

    private function huespedPayload(Huesped $huesped): array
    {
        return [
            'id' => $huesped->id,
            'nombres' => $huesped->nombres,
            'apellidos' => $huesped->apellidos,
            'nombre_completo' => $huesped->nombre_completo,
            'documento_tipo' => $huesped->documento_tipo,
            'documento_numero' => $huesped->documento_numero,
            'nacionalidad' => $huesped->nacionalidad,
            'direccion' => $huesped->direccion,
        ];
    }
}
