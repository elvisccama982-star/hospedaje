<?php

namespace App\Http\Controllers;

use App\Models\Huesped;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class HuespedController extends Controller
{
    public function index(Request $request)
    {
        $hoy = now()->toDateString();
        $inicioMes = now()->startOfMonth();

        $base = Huesped::query();
        $totalHuespedes = (clone $base)->count();
        $vipHuespedes = (clone $base)->where('vip', true)->count();
        $nuevosMes = (clone $base)->where('created_at', '>=', $inicioMes)->count();
        $conReservaActiva = (clone $base)->whereHas('reservas', fn ($query) => $query
            ->whereIn('estado', ['confirmada', 'checkin'])
            ->whereDate('fecha_checkout', '>=', $hoy)
        )->count();
        $sinContacto = (clone $base)->where(function ($query) {
            $query->whereNull('telefono')->orWhere('telefono', '')
                ->orWhereNull('email')->orWhere('email', '');
        })->count();

        $query = Huesped::query()
            ->withCount([
                'reservas',
                'reservas as reservas_activas_count' => fn ($query) => $query
                    ->whereIn('estado', ['confirmada', 'checkin'])
                    ->whereDate('fecha_checkout', '>=', $hoy),
            ])
            ->withMax('reservas as ultima_reserva_fecha', 'fecha_checkin')
            ->withSum(['reservas as reservas_total_sum' => fn ($query) => $query->whereNotIn('estado', ['cancelada'])], 'total');

        if ($request->filled('q')) {
            $q = $request->q;
            $query->where(function ($w) use ($q) {
                $w->where('nombres', 'like', "%$q%")
                    ->orWhere('apellidos', 'like', "%$q%")
                    ->orWhere('documento_numero', 'like', "%$q%")
                    ->orWhere('telefono', 'like', "%$q%")
                    ->orWhere('email', 'like', "%$q%")
                    ->orWhere('nacionalidad', 'like', "%$q%");
            });
        }

        match ($request->input('segmento')) {
            'vip' => $query->where('vip', true),
            'peruanos' => $query->where('nacionalidad', 'like', 'Per%'),
            'extranjeros' => $query->where('nacionalidad', 'not like', 'Per%'),
            'reserva_activa' => $query->whereHas('reservas', fn ($reserva) => $reserva
                ->whereIn('estado', ['confirmada', 'checkin'])
                ->whereDate('fecha_checkout', '>=', $hoy)),
            'incompletos' => $query->where(function ($w) {
                $w->whereNull('telefono')->orWhere('telefono', '')
                    ->orWhereNull('email')->orWhere('email', '');
            }),
            'nuevos' => $query->where('created_at', '>=', $inicioMes),
            default => null,
        };

        if ($request->filled('documento_tipo')) {
            $query->where('documento_tipo', $request->documento_tipo);
        }

        match ($request->input('orden')) {
            'nombre' => $query->orderBy('apellidos')->orderBy('nombres'),
            'vip' => $query->orderByDesc('vip')->orderByDesc('id'),
            'reservas' => $query->orderByDesc('reservas_count')->orderByDesc('id'),
            'gasto' => $query->orderByDesc('reservas_total_sum')->orderByDesc('id'),
            default => $query->orderByDesc('id'),
        };

        $huespedes = $query->paginate(12)->withQueryString();

        return view('huespedes.index', compact(
            'huespedes',
            'totalHuespedes',
            'vipHuespedes',
            'nuevosMes',
            'conReservaActiva',
            'sinContacto'
        ));
    }

    public function create()
    {
        return view('huespedes.form', ['huesped' => new Huesped]);
    }

    public function store(Request $request)
    {
        Huesped::create($this->validar($request));

        return redirect()->route('huespedes.index')->with('ok', 'Huésped registrado.');
    }

    public function edit(Huesped $huesped)
    {
        return view('huespedes.form', compact('huesped'));
    }

    public function show(Huesped $huesped)
    {
        $huesped->load(['reservas' => fn ($query) => $query->with(['habitacion.tipo', 'factura.pagos', 'consumos'])->orderByDesc('fecha_checkin')]);
        $totalEstadias = $huesped->reservas->where('estado', 'checkout')->count();
        $totalNoches = $huesped->reservas->whereNotIn('estado', ['cancelada'])->sum('noches');
        $acompanantes = $huesped->reservas->whereNotIn('estado', ['cancelada'])
            ->sum(fn ($reserva) => max(0, (int) $reserva->adultos + (int) $reserva->ninos - 1));
        $gastoTotal = $huesped->reservas->whereNotIn('estado', ['cancelada'])->sum(fn ($reserva) => $reserva->totalCuenta());
        $saldoPendiente = $huesped->reservas->sum(fn ($reserva) => $reserva->factura?->saldo() ?? 0);

        return view('huespedes.show', compact('huesped', 'totalEstadias', 'totalNoches', 'acompanantes', 'gastoTotal', 'saldoPendiente'));
    }

    public function update(Request $request, Huesped $huesped)
    {
        $huesped->update($this->validar($request, $huesped));

        return redirect()->route('huespedes.index')->with('ok', 'Huésped actualizado.');
    }

    public function destroy(Huesped $huesped)
    {
        if ($huesped->reservas()->exists()) {
            return back()->with('error', 'No se puede eliminar: el huésped tiene reservas.');
        }
        $huesped->delete();

        return back()->with('ok', 'Huésped eliminado.');
    }

    private function validar(Request $request, ?Huesped $huesped = null): array
    {
        $empresaId = $request->user()->empresa_id;

        $data = $request->validate([
            'nombres' => 'required|string|max:120',
            'apellidos' => 'required|string|max:120',
            'documento_tipo' => 'required|in:DNI,CE,Pasaporte,RUC',
            'documento_numero' => [
                'required',
                'string',
                'max:20',
                Rule::when($request->input('documento_tipo') === 'DNI', ['regex:/^[0-9]{8}$/']),
                Rule::unique('huespedes', 'documento_numero')
                    ->where(fn ($query) => $query
                        ->where('empresa_id', $empresaId)
                        ->where('documento_tipo', $request->input('documento_tipo')))
                    ->ignore($huesped?->id),
            ],
            'telefono' => 'nullable|string|max:20',
            'email' => 'nullable|email|max:120',
            'nacionalidad' => 'required|string|max:60',
            'direccion' => 'nullable|string|max:255',
            'fecha_nacimiento' => 'nullable|date',
            'notas' => 'nullable|string',
            'preferencias' => 'nullable|string|max:1000',
            'vip' => 'nullable|boolean',
        ], [
            'documento_numero.regex' => 'El DNI debe contener exactamente 8 números.',
            'documento_numero.unique' => 'Ya existe un huésped con ese tipo y número de documento.',
        ]);
        $data['vip'] = $request->boolean('vip');

        return $data;
    }
}
