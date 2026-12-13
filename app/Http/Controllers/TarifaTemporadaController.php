<?php

namespace App\Http\Controllers;

use App\Models\TarifaTemporada;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;

class TarifaTemporadaController extends Controller
{
    public function index(Request $request)
    {
        $hoy = Carbon::today();
        $query = TarifaTemporada::query();

        if ($request->filled('q')) {
            $q = $request->q;
            $query->where('nombre', 'like', '%'.$q.'%');
        }

        if ($request->filled('tipo')) {
            $query->where('tipo', $request->tipo);
        }

        if ($request->filled('estado')) {
            match ($request->estado) {
                'vigente' => $query->where('activo', true)
                    ->whereDate('fecha_inicio', '<=', $hoy)
                    ->whereDate('fecha_fin', '>=', $hoy),
                'programada' => $query->where('activo', true)->whereDate('fecha_inicio', '>', $hoy),
                'vencida' => $query->whereDate('fecha_fin', '<', $hoy),
                'inactiva' => $query->where('activo', false),
                default => null,
            };
        }

        $tarifas = $query->orderByDesc('fecha_inicio')->paginate(15)->withQueryString();
        $baseResumen = TarifaTemporada::query();
        $resumen = [
            'total' => (clone $baseResumen)->count(),
            'vigentes' => TarifaTemporada::where('activo', true)
                ->whereDate('fecha_inicio', '<=', $hoy)
                ->whereDate('fecha_fin', '>=', $hoy)
                ->count(),
            'programadas' => TarifaTemporada::where('activo', true)->whereDate('fecha_inicio', '>', $hoy)->count(),
            'vencidas' => TarifaTemporada::whereDate('fecha_fin', '<', $hoy)->count(),
            'inactivas' => TarifaTemporada::where('activo', false)->count(),
        ];
        $porTipo = TarifaTemporada::selectRaw('tipo, COUNT(*) as total')->groupBy('tipo')->pluck('total', 'tipo');

        return view('tarifas.index', compact('tarifas', 'resumen', 'porTipo', 'hoy'));
    }

    public function create()
    {
        return view('tarifas.form', ['tarifa' => new TarifaTemporada()]);
    }

    public function store(Request $request)
    {
        TarifaTemporada::create($this->validar($request));
        return redirect()->route('tarifas.index')->with('ok', 'Temporada creada.');
    }

    public function edit(TarifaTemporada $tarifa)
    {
        return view('tarifas.form', compact('tarifa'));
    }

    public function update(Request $request, TarifaTemporada $tarifa)
    {
        $tarifa->update($this->validar($request));
        return redirect()->route('tarifas.index')->with('ok', 'Temporada actualizada.');
    }

    public function destroy(TarifaTemporada $tarifa)
    {
        $tarifa->delete();
        return back()->with('ok', 'Temporada eliminada.');
    }

    private function validar(Request $request): array
    {
        return $request->validate([
            'nombre' => 'required|string|max:150',
            'tipo' => 'required|in:alta,baja,especial',
            'fecha_inicio' => 'required|date',
            'fecha_fin' => 'required|date|after_or_equal:fecha_inicio',
            'ajuste_tipo' => 'required|in:porcentaje,fijo',
            'ajuste_valor' => 'required|numeric',
            'activo' => 'required|boolean',
        ]);
    }
}
