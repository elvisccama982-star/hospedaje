<?php

namespace App\Http\Controllers;

use App\Models\SuscripcionPago;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

class SuscripcionController extends Controller
{
    public function renovar(Request $request)
    {
        $empresa = $request->user()->empresa;
        $empresa->load('plan', 'suscripcionPagos');
        $plan = $empresa->plan;
        $pagadoHoy = $empresa->plan && SuscripcionPago::where('empresa_id', $empresa->id)
            ->where('plan_id', $empresa->plan->id)
            ->whereDate('fecha_pago', Carbon::today())
            ->where('estado', 'pagado')
            ->exists();

        $estado = $empresa->estadoSuscripcion();
        $diasRestantes = $empresa->diasRestantes();
        $fechaVigencia = $empresa->suscripcion_hasta ?? $empresa->trial_ends_at;
        $precio = (float) ($plan->precio_mensual ?? 0);
        $inicioRenovacion = $empresa->suscripcionVigente()
            ? $empresa->suscripcion_hasta->copy()->addDay()
            : Carbon::today();
        $finRenovacion = $inicioRenovacion->copy()->addMonth();
        $habitacionesActuales = $empresa->numHabitaciones();
        $usuariosActuales = $empresa->numUsuarios();
        $habitacionesMaximas = (int) ($plan->max_habitaciones ?? 0);
        $usuariosMaximos = (int) ($plan->max_usuarios ?? 0);
        $porcentajeHabitaciones = $habitacionesMaximas > 0
            ? min(100, round(($habitacionesActuales / $habitacionesMaximas) * 100))
            : 100;
        $porcentajeUsuarios = $usuariosMaximos > 0
            ? min(100, round(($usuariosActuales / $usuariosMaximos) * 100))
            : 100;
        $ultimosPagos = $empresa->suscripcionPagos->sortByDesc('id');

        return view('suscripcion.renovar', compact(
            'empresa', 'plan', 'pagadoHoy', 'estado', 'diasRestantes',
            'fechaVigencia', 'precio', 'inicioRenovacion', 'finRenovacion',
            'habitacionesActuales', 'usuariosActuales', 'habitacionesMaximas',
            'usuariosMaximos', 'porcentajeHabitaciones', 'porcentajeUsuarios',
            'ultimosPagos',
        ));
    }

    public function pagar(Request $request)
    {
        $request->validate(['metodo' => 'required|in:tarjeta,yape,transferencia']);

        $empresa = $request->user()->empresa;
        $plan = $empresa->plan;
        abort_unless($empresa && $plan, 404);

        $precio = (float) ($plan->precio_mensual ?? 0);
        if ($precio <= 0) {
            return back()->with('error', 'Este plan no tiene monto de renovación para cobrar.');
        }

        $resultado = DB::transaction(function () use ($empresa, $plan, $precio, $request) {
            $empresa = $empresa->newQuery()->whereKey($empresa->id)->lockForUpdate()->firstOrFail();

            $yaPagoHoy = SuscripcionPago::where('empresa_id', $empresa->id)
                ->where('plan_id', $plan->id)
                ->whereDate('fecha_pago', Carbon::today())
                ->where('estado', 'pagado')
                ->exists();

            if ($yaPagoHoy) {
                return ['duplicado' => true];
            }

            $inicio = $empresa->suscripcionVigente()
                ? $empresa->suscripcion_hasta->copy()->addDay()
                : Carbon::today();
            $fin = $inicio->copy()->addMonth();

            SuscripcionPago::create([
                'empresa_id' => $empresa->id,
                'plan_id' => $plan->id,
                'plan_nombre' => $plan->nombre,
                'monto' => $precio,
                'periodo_inicio' => $inicio->toDateString(),
                'periodo_fin' => $fin->toDateString(),
                'fecha_pago' => Carbon::today()->toDateString(),
                'metodo' => $request->metodo,
                'estado' => 'pagado',
            ]);

            $empresa->update([
                'suscripcion_hasta' => $fin->toDateString(),
                'activo' => true,
            ]);

            return ['duplicado' => false, 'fin' => $fin];
        });

        if ($resultado['duplicado']) {
            return redirect()->route('suscripcion.renovar')
                ->with('error', 'Ya existe una renovación pagada hoy para este plan. Se bloqueó el cobro duplicado.');
        }

        return redirect()->route('dashboard')
            ->with('ok', 'Renovación simulada registrada hasta el '.$resultado['fin']->format('d/m/Y').'.');
    }
}
