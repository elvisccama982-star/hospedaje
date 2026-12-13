<?php

namespace App\Http\Controllers;

use App\Models\Empresa;
use App\Models\Plan;
use App\Models\SuscripcionPago;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;

class PlanController extends Controller
{
    public function index(Request $request)
    {
        $empresa = $request->user()->empresa;
        $empresa?->load(['plan', 'suscripcionPagos' => fn ($query) => $query->latest('fecha_pago')->latest('id')]);
        $planes = Plan::where('activo', true)->orderBy('precio_mensual')->get();

        $uso = $empresa ? [
            'habitaciones' => $empresa->numHabitaciones(),
            'usuarios' => $empresa->numUsuarios(),
        ] : ['habitaciones' => 0, 'usuarios' => 0];
        $planActual = $empresa?->plan;
        $maxHabitaciones = $planActual?->max_habitaciones;
        $maxUsuarios = $planActual?->max_usuarios;
        $usoHabitacionesPct = $maxHabitaciones ? min(100, round($uso['habitaciones'] / max(1, $maxHabitaciones) * 100)) : 0;
        $usoUsuariosPct = $maxUsuarios ? min(100, round($uso['usuarios'] / max(1, $maxUsuarios) * 100)) : 0;
        $estado = $empresa?->estadoSuscripcion() ?? 'sin empresa';
        $diasRestantes = $empresa?->diasRestantes() ?? 0;
        $fechaVencimiento = $empresa?->suscripcion_hasta ?? $empresa?->trial_ends_at;
        $pagos = $empresa?->suscripcionPagos ?? collect();
        $pagadoHoy = $empresa && $planActual && SuscripcionPago::where('empresa_id', $empresa->id)
            ->where('plan_id', $planActual->id)
            ->whereDate('fecha_pago', Carbon::today())
            ->where('estado', 'pagado')
            ->exists();

        return view('plan.index', compact(
            'empresa',
            'planes',
            'uso',
            'planActual',
            'maxHabitaciones',
            'maxUsuarios',
            'usoHabitacionesPct',
            'usoUsuariosPct',
            'estado',
            'diasRestantes',
            'fechaVencimiento',
            'pagos',
            'pagadoHoy'
        ));
    }

    public function cambiar(Request $request)
    {
        $request->validate(['plan_id' => 'required|exists:planes,id']);
        $empresa = $request->user()->empresa;
        abort_unless($empresa, 404);

        $empresa->update(['plan_id' => $request->plan_id]);

        return back()->with('ok', 'Plan actualizado correctamente.');
    }
}
