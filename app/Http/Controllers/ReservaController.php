<?php

namespace App\Http\Controllers;

use App\Models\Factura;
use App\Models\CajaSesion;
use App\Models\Configuracion;
use App\Models\Consumo;
use App\Models\Habitacion;
use App\Models\HousekeepingTask;
use App\Models\Huesped;
use App\Models\Pago;
use App\Models\Producto;
use App\Models\Reserva;
use App\Models\TarifaTemporada;
use App\Services\Facturacion\FacturacionElectronica;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class ReservaController extends Controller
{
    /** Tarifa sugerida (con temporada aplicada) para una habitación y fecha. */
    public function tarifaSugerida(Request $request)
    {
        $request->validate([
            'habitacion_id' => 'required|exists:habitaciones,id',
            'fecha' => 'required|date',
        ]);

        $habitacion = Habitacion::findOrFail($request->habitacion_id);
        return response()->json(TarifaTemporada::tarifaPara($habitacion, $request->fecha));
    }

    /** Verifica disponibilidad de una habitación para un rango de fechas. */
    public function disponibilidad(Request $request)
    {
        $request->validate([
            'habitacion_id' => 'required|exists:habitaciones,id',
            'fecha_checkin' => 'required|date',
            'fecha_checkout' => 'required|date|after:fecha_checkin',
        ]);

        $disponible = $this->habitacionDisponible(
            $request->habitacion_id,
            $request->fecha_checkin,
            $request->fecha_checkout,
            $request->integer('reserva_id') ?: null
        );

        return response()->json(['disponible' => $disponible]);
    }

    /** ¿La habitación está libre en el rango (sin solape con otras reservas activas)? */
    private function habitacionDisponible($habitacionId, $checkin, $checkout, $ignorarId = null): bool
    {
        $query = Reserva::where('habitacion_id', $habitacionId)
            ->where('estado', '!=', 'cancelada')
            ->whereDate('fecha_checkin', '<', $checkout)
            ->whereDate('fecha_checkout', '>', $checkin);

        if ($ignorarId) {
            $query->where('id', '!=', $ignorarId);
        }

        return ! $query->exists();
    }

    private function asegurarDisponibilidad(array $data, $ignorarId = null): void
    {
        $habitacion = Habitacion::findOrFail($data['habitacion_id']);
        if ($habitacion->estado === 'mantenimiento' && ! $ignorarId) {
            throw ValidationException::withMessages([
                'habitacion_id' => 'La habitación está en mantenimiento y no puede reservarse hasta ser habilitada.',
            ]);
        }
        if (! $this->habitacionDisponible($data['habitacion_id'], $data['fecha_checkin'], $data['fecha_checkout'], $ignorarId)) {
            throw ValidationException::withMessages([
                'habitacion_id' => 'La habitación ya tiene una reserva que se cruza con esas fechas. Elige otra habitación o ajusta las fechas.',
            ]);
        }
    }

    public function index(Request $request)
    {
        $hoy = now()->toDateString();
        $base = Reserva::query();

        $reservasHoy = (clone $base)->whereDate('fecha_checkin', '<=', $hoy)
            ->whereDate('fecha_checkout', '>=', $hoy)
            ->whereNotIn('estado', ['cancelada', 'checkout'])
            ->count();
        $llegadasHoy = (clone $base)->whereDate('fecha_checkin', $hoy)
            ->whereIn('estado', ['pendiente', 'confirmada'])
            ->count();
        $salidasHoy = (clone $base)->whereDate('fecha_checkout', $hoy)
            ->where('estado', 'checkin')
            ->count();
        $enEstadia = (clone $base)->where('estado', 'checkin')->count();
        $pendientes = (clone $base)->where('estado', 'pendiente')->count();
        $pendientesPago = (clone $base)->whereHas('factura', fn ($factura) => $factura->where('estado', 'pendiente'))->count();

        $query = Reserva::with(['huesped', 'habitacion.tipo', 'factura.pagos']);

        if ($request->filled('estado')) {
            $query->where('estado', $request->estado);
        }
        match ($request->input('segmento')) {
            'hoy' => $query->whereDate('fecha_checkin', '<=', $hoy)
                ->whereDate('fecha_checkout', '>=', $hoy)
                ->whereNotIn('estado', ['cancelada', 'checkout']),
            'llegadas' => $query->whereDate('fecha_checkin', $hoy)
                ->whereIn('estado', ['pendiente', 'confirmada']),
            'salidas' => $query->whereDate('fecha_checkout', $hoy)
                ->where('estado', 'checkin'),
            'alojados' => $query->where('estado', 'checkin'),
            'pendientes_pago' => $query->whereHas('factura', fn ($factura) => $factura->where('estado', 'pendiente')),
            'proximas' => $query->whereDate('fecha_checkin', '>', $hoy)
                ->whereIn('estado', ['pendiente', 'confirmada']),
            default => null,
        };
        if ($request->filled('q')) {
            $q = $request->q;
            $query->where(function ($w) use ($q) {
                $w->where('codigo', 'like', "%$q%")
                    ->orWhereHas('huesped', fn ($guest) => $guest
                        ->where('nombres', 'like', "%$q%")
                        ->orWhere('apellidos', 'like', "%$q%")
                        ->orWhere('documento_numero', 'like', "%$q%"))
                    ->orWhereHas('habitacion', fn ($room) => $room->where('numero', 'like', "%$q%"));
            });
        }

        match ($request->input('orden')) {
            'checkin' => $query->orderBy('fecha_checkin')->orderBy('fecha_checkout'),
            'checkout' => $query->orderBy('fecha_checkout')->orderBy('fecha_checkin'),
            'total' => $query->orderByDesc('total'),
            default => $query->orderByDesc('id'),
        };

        $reservas = $query->paginate(12)->withQueryString();
        $estados = ['pendiente', 'confirmada', 'checkin', 'checkout', 'cancelada'];

        return view('reservas.index', compact(
            'reservas',
            'estados',
            'reservasHoy',
            'llegadasHoy',
            'salidasHoy',
            'enEstadia',
            'pendientes',
            'pendientesPago'
        ));
    }

    public function create()
    {
        return view('reservas.form', [
            'reserva' => new Reserva([
                'fecha_checkin' => today()->toDateString(),
                'fecha_checkout' => today()->addDay()->toDateString(),
                'huesped_id' => request('huesped_id'),
                'habitacion_id' => request('habitacion_id'),
            ]),
            'huespedes' => Huesped::orderBy('apellidos')->get(),
            'habitaciones' => Habitacion::with('tipo')->orderBy('numero')->get(),
            'productos' => Producto::where('activo', true)->orderBy('nombre')->get(),
        ]);
    }

    public function store(Request $request)
    {
        $data = $this->validar($request);
        $this->asegurarDisponibilidad($data);
        $data = $this->calcular($data);
        $data['codigo'] = $this->nuevoCodigo();
        $data['user_id'] = $request->user()->id;

        $checkout = $request->validate([
            'extras' => 'nullable|array',
            'extras.*' => 'nullable|integer|min:0|max:20',
            'pago_monto' => 'nullable|numeric|min:0',
            'metodo_pago' => 'nullable|in:efectivo,tarjeta,yape,transferencia',
        ]);
        $extras = collect($checkout['extras'] ?? [])->filter(fn ($cantidad) => (int) $cantidad > 0);
        $productos = Producto::whereIn('id', $extras->keys())->get()->keyBy('id');
        $extraTotal = $extras->reduce(
            fn ($total, $cantidad, $productoId) => $total + round((float) ($productos[$productoId]->precio ?? 0) * (int) $cantidad, 2),
            0
        );
        $totalCuenta = round((float) $data['total'] + $extraTotal, 2);
        $pagoInicial = (float) ($checkout['pago_monto'] ?? 0);
        if ($pagoInicial > $totalCuenta) {
            throw ValidationException::withMessages(['pago_monto' => 'El pago inicial no puede superar el total de la reserva.']);
        }

        [$reserva, $factura] = DB::transaction(function () use ($data, $extras, $productos, $extraTotal, $pagoInicial, $checkout, $request) {
            $reserva = Reserva::create($data);
            foreach ($extras as $productoId => $cantidad) {
                $producto = $productos[$productoId] ?? null;
                if (! $producto) continue;
                Consumo::create([
                    'reserva_id' => $reserva->id,
                    'producto_id' => $producto->id,
                    'descripcion' => $producto->nombre,
                    'cantidad' => (int) $cantidad,
                    'precio_unit' => $producto->precio,
                    'subtotal' => round((float) $producto->precio * (int) $cantidad, 2),
                    'fecha' => now()->toDateString(),
                    'user_id' => $request->user()->id,
                ]);
            }
            $factura = $this->generarFactura($reserva, $extraTotal);
            if ($pagoInicial > 0) {
                $sesion = CajaSesion::where('estado', 'abierta')->latest('id')->first();
                Pago::create([
                    'factura_id' => $factura->id,
                    'reserva_id' => $reserva->id,
                    'caja_sesion_id' => $sesion?->id,
                    'user_id' => $request->user()->id,
                    'monto' => $pagoInicial,
                    'metodo_pago' => $checkout['metodo_pago'] ?? 'efectivo',
                    'fecha' => now()->toDateString(),
                    'nota' => 'Pago inicial registrado durante la reserva.',
                ]);
                $factura->update(['metodo_pago' => $checkout['metodo_pago'] ?? 'efectivo']);
                $factura->actualizarEstadoPorPagos();
            }
            return [$reserva, $factura];
        });

        // Emisión automática ante SUNAT (fuera de la transacción para no
        // bloquear la reserva si el web service tarda o falla).
        $this->emitirSiCorresponde($factura);

        return redirect()->route('reservas.show', $reserva)->with('ok', 'Reserva registrada correctamente.');
    }

    public function show(Reserva $reserva)
    {
        $reserva->load(['huesped', 'habitacion.tipo', 'usuario', 'factura', 'consumos.producto']);
        $productos = Producto::where('activo', true)->orderBy('nombre')->get();
        return view('reservas.show', compact('reserva', 'productos'));
    }

    /** Ticket en formato térmico (80 mm) para imprimir o previsualizar. */
    public function ticket(Reserva $reserva)
    {
        $reserva->load(['huesped', 'habitacion.tipo', 'usuario', 'factura.pagos', 'consumos']);
        $empresa = auth()->user()->empresa;
        $hotel = [
            'nombre' => Configuracion::get('nombre_hotel', $empresa->nombre ?? 'Hotel'),
            'ruc' => Configuracion::get('ruc', $empresa->ruc ?? ''),
            'direccion' => Configuracion::get('direccion', $empresa->direccion ?? ''),
            'telefono' => Configuracion::get('telefono', $empresa->telefono ?? ''),
        ];
        $factura = $reserva->factura;
        $pagado = $factura ? $factura->montoPagado() : 0.0;
        $total = $factura ? (float) $factura->total : $reserva->totalCuenta();
        $metodos = $factura ? $factura->pagos->pluck('metodo_pago')->filter()->unique()->values() : collect();
        if ($metodos->isEmpty() && $factura?->metodo_pago) $metodos = collect([$factura->metodo_pago]);

        return view('reservas.ticket', compact('reserva', 'hotel', 'factura', 'pagado', 'total', 'metodos'));
    }

    public function edit(Reserva $reserva)
    {
        return view('reservas.form', [
            'reserva' => $reserva,
            'huespedes' => Huesped::orderBy('apellidos')->get(),
            'habitaciones' => Habitacion::with('tipo')->orderBy('numero')->get(),
            'productos' => Producto::where('activo', true)->orderBy('nombre')->get(),
        ]);
    }

    public function update(Request $request, Reserva $reserva)
    {
        $data = $this->validar($request);
        $this->asegurarDisponibilidad($data, $reserva->id);
        $data = $this->calcular($data);
        $reserva->update($data);

        return redirect()->route('reservas.index')->with('ok', 'Reserva actualizada.');
    }

    public function destroy(Reserva $reserva)
    {
        $reserva->delete();
        return back()->with('ok', 'Reserva eliminada.');
    }

    public function cambiarEstado(Request $request, Reserva $reserva)
    {
        $request->validate(['estado' => 'required|in:pendiente,confirmada,checkin,checkout,cancelada']);

        $r = app(\App\Services\OperacionService::class)->cambiarEstadoReserva($reserva, $request->estado, $request->user());

        return back()->with($r['ok'] ? 'ok' : 'error', $r['mensaje']);
    }

    public function cobrarYCheckout(Request $request, Reserva $reserva)
    {
        if ($reserva->estado !== 'checkin') {
            return back()->with('error', 'Solo se puede cobrar y hacer check-out a una reserva en estadía.');
        }

        $factura = $reserva->factura()->with('pagos')->first();
        if (! $factura) {
            return back()->with('error', "La reserva {$reserva->codigo} no tiene factura asociada para registrar el cobro.");
        }
        if ($factura->estado === 'anulada') {
            return back()->with('error', 'La factura está anulada. No se puede registrar el cobro.');
        }

        $saldo = $factura->saldo();
        if ($saldo <= 0.001) {
            $this->finalizarCheckout($request, $reserva);

            return back()->with('ok', "Reserva {$reserva->codigo} finalizada. La habitación pasó a limpieza.");
        }

        $data = $request->validate([
            'monto' => "required|numeric|min:0.01|max:$saldo",
            'metodo_pago' => 'required|in:efectivo,tarjeta,yape,transferencia',
            'nota' => 'nullable|string|max:255',
        ], [
            'monto.max' => "El monto no puede superar el saldo pendiente (S/ ".number_format($saldo, 2).").",
        ]);

        $saldoRestante = DB::transaction(function () use ($request, $reserva, $factura, $data) {
            $sesion = CajaSesion::where('estado', 'abierta')->latest('id')->first();

            Pago::create([
                'factura_id' => $factura->id,
                'reserva_id' => $reserva->id,
                'caja_sesion_id' => $sesion?->id,
                'user_id' => $request->user()->id,
                'monto' => $data['monto'],
                'metodo_pago' => $data['metodo_pago'],
                'fecha' => now()->toDateString(),
                'nota' => $data['nota'] ?? "Cobro registrado durante el check-out {$reserva->codigo}.",
            ]);

            $factura->update(['metodo_pago' => $data['metodo_pago']]);
            $factura->actualizarEstadoPorPagos();
            $factura->refresh();

            if ($factura->saldo() <= 0.001) {
                $this->finalizarCheckout($request, $reserva);
            }

            return $factura->saldo();
        });

        if ($saldoRestante > 0.001) {
            return back()->with('ok', "Pago registrado. Aún queda saldo pendiente: S/ ".number_format($saldoRestante, 2).'.');
        }

        return back()->with('ok', "Pago registrado y check-out completado para {$reserva->codigo}. La habitación pasó a limpieza.");
    }

    private function saldoPendiente(Reserva $reserva): float
    {
        return app(\App\Services\OperacionService::class)->saldoPendiente($reserva);
    }

    private function finalizarCheckout(Request $request, Reserva $reserva): void
    {
        app(\App\Services\OperacionService::class)->finalizarCheckout($reserva, $request->user());
    }

    private function validar(Request $request): array
    {
        return $request->validate([
            'huesped_id' => 'required|exists:huespedes,id',
            'habitacion_id' => 'required|exists:habitaciones,id',
            'fecha_checkin' => 'required|date',
            'fecha_checkout' => 'required|date|after:fecha_checkin',
            'adultos' => 'required|integer|min:1|max:10',
            'ninos' => 'required|integer|min:0|max:10',
            'tarifa_noche' => 'required|numeric|min:0',
            'estado' => 'required|in:pendiente,confirmada,checkin,checkout,cancelada',
            'notas' => 'nullable|string',
        ]);
    }

    private function calcular(array $data): array
    {
        $in = Carbon::parse($data['fecha_checkin']);
        $out = Carbon::parse($data['fecha_checkout']);
        $noches = max(1, $in->diffInDays($out));
        $data['noches'] = $noches;
        $data['total'] = round($noches * (float) $data['tarifa_noche'], 2);
        return $data;
    }

    private function nuevoCodigo(): string
    {
        $ultimo = Reserva::max('id') + 1;
        return 'RSV-'.str_pad((string) $ultimo, 5, '0', STR_PAD_LEFT);
    }

    private function generarFactura(Reserva $reserva, float $extras = 0): Factura
    {
        $total = round((float) $reserva->total + $extras, 2);
        $subtotal = round($total / 1.18, 2);
        $igv = round($total - $subtotal, 2);
        $num = Factura::max('id') + 1;

        return Factura::create([
            'numero' => 'F001-'.str_pad((string) $num, 6, '0', STR_PAD_LEFT),
            'reserva_id' => $reserva->id,
            'fecha' => $reserva->fecha_checkout,
            'subtotal' => $subtotal,
            'igv' => $igv,
            'total' => $total,
            'estado' => 'pendiente',
        ]);
    }

    /** Emite el comprobante automáticamente si así está configurado. */
    private function emitirSiCorresponde(?Factura $factura): void
    {
        if (! $factura) {
            return;
        }

        $fe = FacturacionElectronica::actual();
        if ($fe->config->habilitado && $fe->config->emitir_automatico && $fe->activa()) {
            try {
                $fe->emitir($factura);
            } catch (\Throwable $e) {
                report($e); // la factura queda pendiente; no rompe el registro de la reserva
            }
        }
    }
}
