<?php

namespace App\Http\Controllers;

use App\Models\Habitacion;
use App\Models\Reserva;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Validation\ValidationException;

class CalendarioController extends Controller
{
    public function index()
    {
        $hoy = now()->startOfDay();
        $inicioMes = $hoy->copy()->startOfMonth();
        $finMes = $hoy->copy()->endOfMonth();

        $reservasMes = Reserva::query()
            ->where('estado', '!=', 'cancelada')
            ->whereDate('fecha_checkout', '>=', $inicioMes)
            ->whereDate('fecha_checkin', '<=', $finMes)
            ->count();

        $llegadasHoy = Reserva::query()
            ->where('estado', '!=', 'cancelada')
            ->whereDate('fecha_checkin', $hoy)
            ->count();

        $salidasHoy = Reserva::query()
            ->where('estado', '!=', 'cancelada')
            ->whereDate('fecha_checkout', $hoy)
            ->count();

        $enEstancia = Reserva::query()
            ->where('estado', 'checkin')
            ->whereDate('fecha_checkin', '<=', $hoy)
            ->whereDate('fecha_checkout', '>=', $hoy)
            ->count();

        $habitaciones = Habitacion::query()
            ->with('tipo:id,nombre')
            ->orderBy('piso')
            ->orderBy('numero')
            ->get(['id', 'numero', 'piso', 'tipo_habitacion_id', 'estado']);

        $habitacionesPlanning = $habitaciones->map(fn (Habitacion $habitacion) => [
            'id' => $habitacion->id,
            'numero' => $habitacion->numero,
            'piso' => $habitacion->piso,
            'tipo' => $habitacion->tipo?->nombre ?? 'Sin tipo',
            'estado' => $habitacion->estado,
        ])->values();

        return view('calendario.index', compact(
            'reservasMes',
            'llegadasHoy',
            'salidasHoy',
            'enEstancia',
            'habitaciones',
            'habitacionesPlanning',
        ));
    }

    public function eventos(Request $request)
    {
        $colores = [
            'pendiente'  => '#6c757d',
            'confirmada' => '#2563eb',
            'checkin'    => '#22a565',
            'checkout'   => '#16a2b8',
            'cancelada'  => '#e0524d',
        ];

        $query = Reserva::with(['huesped', 'habitacion'])
            ->where('estado', '!=', 'cancelada');

        if ($request->filled('start')) {
            $query->whereDate('fecha_checkout', '>=', $request->start);
        }
        if ($request->filled('end')) {
            $query->whereDate('fecha_checkin', '<=', $request->end);
        }

        $eventos = $query->get()->map(function (Reserva $r) use ($colores) {
            return [
                'id' => $r->id,
                'title' => 'Hab. '.($r->habitacion->numero ?? '?').' · '.($r->huesped->nombre_completo ?? ''),
                'start' => $r->fecha_checkin->toDateString(),
                // FullCalendar trata 'end' como exclusivo: sumamos 1 día para incluir el checkout
                'end' => $r->fecha_checkout->copy()->addDay()->toDateString(),
                'color' => $colores[$r->estado] ?? '#6c757d',
                'url' => route('reservas.show', $r),
                'extendedProps' => [
                    'estado' => ucfirst($r->estado),
                    'estadoKey' => $r->estado,
                    'codigo' => $r->codigo,
                    'habitacion' => $r->habitacion->numero ?? '?',
                    'habitacionId' => $r->habitacion_id,
                    'huesped' => $r->huesped->nombre_completo ?? 'Huésped sin nombre',
                    'checkin' => $r->fecha_checkin->toDateString(),
                    'checkout' => $r->fecha_checkout->toDateString(),
                ],
            ];
        });

        return response()->json($eventos);
    }

    public function reprogramar(Request $request, Reserva $reserva)
    {
        $data = $request->validate([
            'habitacion_id' => 'required|exists:habitaciones,id',
            'fecha_checkin' => 'required|date',
            'fecha_checkout' => 'required|date|after:fecha_checkin',
        ]);

        $habitacionDestino = Habitacion::findOrFail($data['habitacion_id']);
        if ($habitacionDestino->estado === 'mantenimiento' && $habitacionDestino->id !== $reserva->habitacion_id) {
            throw ValidationException::withMessages(['habitacion_id' => 'La habitación destino está en mantenimiento.']);
        }

        $conflicto = Reserva::where('habitacion_id', $data['habitacion_id'])
            ->where('id', '!=', $reserva->id)
            ->where('estado', '!=', 'cancelada')
            ->whereDate('fecha_checkin', '<', $data['fecha_checkout'])
            ->whereDate('fecha_checkout', '>', $data['fecha_checkin'])
            ->exists();

        if ($conflicto) {
            throw ValidationException::withMessages([
                'habitacion_id' => 'La habitación seleccionada ya está ocupada en ese periodo.',
            ]);
        }

        $noches = max(1, Carbon::parse($data['fecha_checkin'])->diffInDays(Carbon::parse($data['fecha_checkout'])));
        $reserva->update($data + [
            'noches' => $noches,
            'total' => round($noches * (float) $reserva->tarifa_noche, 2),
        ]);
        if ($reserva->factura && $reserva->factura->estado !== 'anulada') {
            $total = round((float) $reserva->total + $reserva->totalConsumos(), 2);
            $subtotal = round($total / 1.18, 2);
            $reserva->factura->update(['total' => $total, 'subtotal' => $subtotal, 'igv' => round($total - $subtotal, 2)]);
            $reserva->factura->actualizarEstadoPorPagos();
        }

        return response()->json([
            'ok' => true,
            'mensaje' => "{$reserva->codigo} reprogramada correctamente.",
        ]);
    }
}
