<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\CajaSesion;
use App\Models\Consumo;
use App\Models\Factura;
use App\Models\Habitacion;
use App\Models\HousekeepingTask;
use App\Models\Huesped;
use App\Models\Pago;
use App\Models\Reserva;
use App\Models\User;
use App\Services\ActivityLogger;
use App\Services\Ia\IaService;
use App\Services\OperacionService;
use App\Services\TotpService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

/**
 * API de la app móvil (v1).
 *
 * Todas las consultas pasan por los modelos con el scope de empresa, y cada
 * acción exige el mismo permiso que su pantalla equivalente del panel web.
 */
class AppController extends Controller
{
    public function __construct(private readonly OperacionService $operacion) {}

    // ---------------------------------------------------------------- Sesión

    public function login(Request $request, TotpService $totp): JsonResponse
    {
        $data = $request->validate([
            'email' => ['required', 'email'],
            'password' => ['required', 'string'],
            'code' => ['nullable', 'string', 'max:30'],
            'dispositivo' => ['nullable', 'string', 'max:60'],
        ]);

        $user = User::where('email', $data['email'])->first();
        if (! $user || ! Hash::check($data['password'], $user->password)) {
            return $this->error('El correo o la contraseña no son correctos.', 422);
        }
        if (! $user->activo) {
            return $this->error('Tu cuenta está desactivada. Contacta al administrador.', 403);
        }
        if ($user->rol === 'superadmin' || ! $user->empresa_id) {
            return $this->error('La app es para el personal de un hotel. Usa el panel web de la plataforma.', 403);
        }

        // Si la cuenta tiene verificación en dos pasos, la app debe enviar el código.
        if ($user->hasTwoFactorEnabled()) {
            if (blank($data['code'] ?? null)) {
                return response()->json(['ok' => false, 'requiere_2fa' => true, 'mensaje' => 'Ingresa el código de tu app de autenticación.'], 200);
            }
            $valid = $totp->verify($user->two_factor_secret, $data['code']);
            if (! $valid) {
                $restantes = $totp->consumeRecoveryCode($user->two_factor_recovery_codes ?? [], $data['code']);
                if ($restantes !== false) {
                    $user->two_factor_recovery_codes = $restantes;
                    $user->saveQuietly();
                    $valid = true;
                }
            }
            if (! $valid) {
                return $this->error('El código de verificación no es válido.', 422);
            }
        }

        $token = $user->createToken(Str::limit($data['dispositivo'] ?? 'App móvil', 60, ''))->plainTextToken;
        $user->forceFill(['last_login_at' => now(), 'last_seen_at' => now()])->saveQuietly();
        ActivityLogger::record('auth.login_app', 'Inició sesión desde la app móvil.', $user, actor: $user);

        return response()->json(['ok' => true, 'token' => $token, 'usuario' => $this->usuario($user)]);
    }

    public function logout(Request $request): JsonResponse
    {
        $request->user()->currentAccessToken()?->delete();

        return response()->json(['ok' => true]);
    }

    public function me(Request $request): JsonResponse
    {
        return response()->json(['ok' => true, 'usuario' => $this->usuario($request->user())]);
    }

    // ---------------------------------------------------------------- Inicio

    public function inicio(Request $request): JsonResponse
    {
        $user = $request->user();
        $hoy = Carbon::today();
        $mesAnt = $hoy->copy()->startOfMonth()->subMonth();

        $ingresosMes = (float) Factura::where('estado', 'pagada')->whereMonth('fecha', $hoy->month)->whereYear('fecha', $hoy->year)->sum('total');
        $ingresosAnt = (float) Factura::where('estado', 'pagada')->whereMonth('fecha', $mesAnt->month)->whereYear('fecha', $mesAnt->year)->sum('total');
        $totalHab = Habitacion::count();
        $ocupadas = Habitacion::where('estado', 'ocupada')->count();
        $porCobrar = (float) Factura::with('pagos')->where('estado', 'pendiente')->get()->sum(fn ($f) => $f->saldo());

        $hora = (int) now()->format('G');

        return response()->json([
            'ok' => true,
            'saludo' => $hora < 12 ? 'Buenos días' : ($hora < 19 ? 'Buenas tardes' : 'Buenas noches'),
            'usuario' => $this->usuario($user),
            'ingresos_mes' => $ingresosMes,
            'ingresos_tendencia' => $ingresosAnt > 0 ? round(($ingresosMes - $ingresosAnt) / $ingresosAnt * 100, 1) : null,
            'ocupacion' => ['pct' => $totalHab ? round($ocupadas / $totalHab * 100, 1) : 0, 'ocupadas' => $ocupadas, 'total' => $totalHab],
            'llegadas_hoy' => Reserva::whereDate('fecha_checkin', $hoy)->whereIn('estado', ['pendiente', 'confirmada'])->count(),
            'salidas_hoy' => Reserva::whereDate('fecha_checkout', $hoy)->where('estado', 'checkin')->count(),
            'por_cobrar' => round($porCobrar, 2),
            'limpieza_pendiente' => Habitacion::where('estado', 'limpieza')->count(),
            'actividad' => $this->actividad(6),
        ]);
    }

    public function analitica(Request $request): JsonResponse
    {
        $this->autorizar($request, 'reportes.ver');
        $hoy = Carbon::today();

        $meses = [];
        for ($i = 5; $i >= 0; $i--) {
            $mes = $hoy->copy()->startOfMonth()->subMonths($i);
            $meses[] = [
                'mes' => ucfirst($mes->locale('es')->isoFormat('MMM')),
                'ingresos' => (float) Factura::where('estado', 'pagada')->whereMonth('fecha', $mes->month)->whereYear('fecha', $mes->year)->sum('total'),
                'reservas' => Reserva::where('estado', '!=', 'cancelada')->whereMonth('fecha_checkin', $mes->month)->whereYear('fecha_checkin', $mes->year)->count(),
            ];
        }

        $porTipo = Habitacion::with('tipo')->get()->groupBy(fn ($h) => $h->tipo?->nombre ?? 'Sin tipo')
            ->map(fn ($items, $nombre) => ['tipo' => $nombre, 'total' => $items->count(), 'ocupadas' => $items->where('estado', 'ocupada')->count()])
            ->values();

        $estados = Habitacion::selectRaw('estado, COUNT(*) as c')->groupBy('estado')->pluck('c', 'estado');

        $topProductos = Consumo::with('producto')->get()
            ->groupBy(fn ($c) => $c->producto?->nombre ?? $c->descripcion ?? 'Otros')
            ->map(fn ($items, $nombre) => ['producto' => $nombre, 'total' => round((float) $items->sum('subtotal'), 2)])
            ->sortByDesc('total')->values()->take(5);

        return response()->json(['ok' => true, 'meses' => $meses, 'por_tipo' => $porTipo, 'estados' => $estados, 'top_productos' => $topProductos]);
    }

    // ---------------------------------------------------------------- Reservas

    public function reservas(Request $request): JsonResponse
    {
        $this->autorizar($request, 'reservas.gestionar');
        $hoy = Carbon::today();

        $query = Reserva::with(['huesped', 'habitacion.tipo']);
        match ($request->input('filtro', 'activas')) {
            'hoy' => $query->where(fn ($q) => $q->whereDate('fecha_checkin', $hoy)->orWhereDate('fecha_checkout', $hoy))->whereNotIn('estado', ['cancelada']),
            'proximas' => $query->whereDate('fecha_checkin', '>', $hoy)->whereIn('estado', ['pendiente', 'confirmada']),
            'estadia' => $query->where('estado', 'checkin'),
            'activas' => $query->whereIn('estado', ['pendiente', 'confirmada', 'checkin']),
            default => null,
        };
        if ($request->filled('q')) {
            $q = $request->input('q');
            $query->where(fn ($w) => $w->where('codigo', 'like', "%{$q}%")
                ->orWhereHas('huesped', fn ($h) => $h->where('nombres', 'like', "%{$q}%")->orWhere('apellidos', 'like', "%{$q}%")->orWhere('documento_numero', 'like', "%{$q}%")));
        }

        $page = $query->orderByDesc('fecha_checkin')->paginate(20);

        return response()->json([
            'ok' => true,
            'data' => collect($page->items())->map(fn ($r) => $this->reservaResumen($r)),
            'pagina' => $page->currentPage(),
            'hay_mas' => $page->hasMorePages(),
        ]);
    }

    public function reserva(Request $request, int $id): JsonResponse
    {
        $this->autorizar($request, 'reservas.gestionar');
        $r = Reserva::with(['huesped', 'habitacion.tipo', 'factura.pagos', 'consumos'])->findOrFail($id);

        return response()->json(['ok' => true, 'reserva' => $this->reservaResumen($r) + [
            'adultos' => $r->adultos,
            'ninos' => $r->ninos,
            'tarifa_noche' => (float) $r->tarifa_noche,
            'notas' => $r->notas,
            'huesped_detalle' => $r->huesped ? [
                'id' => $r->huesped->id,
                'documento' => trim(($r->huesped->documento_tipo ?? '').' '.($r->huesped->documento_numero ?? '')),
                'telefono' => $r->huesped->telefono,
                'email' => $r->huesped->email,
                'nacionalidad' => $r->huesped->nacionalidad,
            ] : null,
            'factura' => $r->factura ? [
                'id' => $r->factura->id,
                'numero' => $r->factura->numero,
                'total' => (float) $r->factura->total,
                'pagado' => (float) $r->factura->montoPagado(),
                'saldo' => (float) $r->factura->saldo(),
                'estado' => $r->factura->estado,
            ] : null,
            'consumos' => $r->consumos->map(fn ($c) => ['descripcion' => $c->descripcion, 'cantidad' => (int) $c->cantidad, 'subtotal' => (float) $c->subtotal, 'fecha' => optional($c->fecha)->format('Y-m-d')]),
            'acciones' => $this->accionesReserva($r),
        ]]);
    }

    public function cambiarEstado(Request $request, int $id): JsonResponse
    {
        $this->autorizar($request, 'reservas.gestionar');
        $data = $request->validate(['estado' => ['required', 'in:'.implode(',', OperacionService::ESTADOS_RESERVA)]]);
        $reserva = Reserva::with('habitacion')->findOrFail($id);

        $r = $this->operacion->cambiarEstadoReserva($reserva, $data['estado'], $request->user());

        return response()->json($r, $r['ok'] ? 200 : 422);
    }

    // ---------------------------------------------------------------- Habitaciones

    public function habitaciones(Request $request): JsonResponse
    {
        $user = $request->user();
        abort_unless($user->puede('reservas.gestionar') || $user->puede('habitaciones.gestionar') || $user->puede('housekeeping.gestionar'), 403, 'No tienes permiso para ver habitaciones.');

        $query = Habitacion::with('tipo')->orderBy('piso')->orderBy('numero');
        if ($request->filled('estado')) {
            $query->where('estado', $request->input('estado'));
        }
        $estadias = Reserva::with('huesped')->where('estado', 'checkin')->get()->keyBy('habitacion_id');

        $habitaciones = $query->get()->map(fn ($h) => [
            'id' => $h->id,
            'numero' => $h->numero,
            'piso' => $h->piso,
            'tipo' => $h->tipo?->nombre,
            'capacidad' => $h->capacidad,
            'precio_noche' => (float) $h->precio_noche,
            'estado' => $h->estado,
            'huesped' => $estadias->get($h->id)?->huesped?->nombre_completo,
        ]);

        $conteo = Habitacion::selectRaw('estado, COUNT(*) as c')->groupBy('estado')->pluck('c', 'estado');

        return response()->json(['ok' => true, 'data' => $habitaciones, 'conteo' => $conteo]);
    }

    // ---------------------------------------------------------------- Huéspedes

    public function huespedes(Request $request): JsonResponse
    {
        $this->autorizar($request, 'huespedes.gestionar');
        $query = Huesped::withCount('reservas');
        if ($request->filled('q')) {
            $q = $request->input('q');
            $query->where(fn ($w) => $w->where('nombres', 'like', "%{$q}%")->orWhere('apellidos', 'like', "%{$q}%")
                ->orWhere('documento_numero', 'like', "%{$q}%")->orWhere('email', 'like', "%{$q}%"));
        }
        $page = $query->orderBy('nombres')->paginate(25);

        return response()->json([
            'ok' => true,
            'data' => collect($page->items())->map(fn ($h) => [
                'id' => $h->id,
                'nombre' => $h->nombre_completo,
                'documento' => trim(($h->documento_tipo ?? '').' '.($h->documento_numero ?? '')),
                'telefono' => $h->telefono,
                'email' => $h->email,
                'nacionalidad' => $h->nacionalidad,
                'vip' => (bool) $h->vip,
                'reservas' => (int) $h->reservas_count,
            ]),
            'hay_mas' => $page->hasMorePages(),
        ]);
    }

    public function huesped(Request $request, int $id): JsonResponse
    {
        $this->autorizar($request, 'huespedes.gestionar');
        $h = Huesped::with(['reservas' => fn ($q) => $q->with('habitacion')->latest('fecha_checkin')->limit(10)])->findOrFail($id);

        return response()->json(['ok' => true, 'huesped' => [
            'id' => $h->id,
            'nombre' => $h->nombre_completo,
            'documento' => trim(($h->documento_tipo ?? '').' '.($h->documento_numero ?? '')),
            'telefono' => $h->telefono,
            'email' => $h->email,
            'nacionalidad' => $h->nacionalidad,
            'vip' => (bool) $h->vip,
            'notas' => $h->notas,
            'reservas' => $h->reservas->map(fn ($r) => $this->reservaResumen($r)),
        ]]);
    }

    // ---------------------------------------------------------------- Housekeeping

    public function housekeeping(Request $request): JsonResponse
    {
        $this->autorizar($request, 'housekeeping.gestionar');
        $habitaciones = Habitacion::with(['tipo', 'ultimaTareaHousekeeping.responsable'])
            ->whereIn('estado', ['limpieza', 'mantenimiento'])
            ->orderByRaw("FIELD(estado, 'limpieza', 'mantenimiento')")->orderBy('numero')->get()
            ->map(fn ($h) => [
                'id' => $h->id,
                'numero' => $h->numero,
                'piso' => $h->piso,
                'tipo' => $h->tipo?->nombre,
                'estado' => $h->estado,
                'tarea' => $h->ultimaTareaHousekeeping ? [
                    'estado' => $h->ultimaTareaHousekeeping->estado,
                    'prioridad' => $h->ultimaTareaHousekeeping->prioridad,
                    'responsable' => $h->ultimaTareaHousekeeping->responsable?->name,
                    'notas' => $h->ultimaTareaHousekeeping->notas,
                ] : null,
            ]);

        return response()->json(['ok' => true, 'data' => $habitaciones, 'listas_hoy' => HousekeepingTask::where('estado', 'lista')->whereDate('completada_at', today())->count()]);
    }

    /** Misma lógica que HousekeepingController::actualizar, sin la carga de fotos. */
    public function actualizarHousekeeping(Request $request, int $id): JsonResponse
    {
        $this->autorizar($request, 'housekeeping.gestionar');
        $data = $request->validate(['estado_tarea' => ['required', 'in:pendiente,en_limpieza,inspeccion,lista,mantenimiento'], 'notas' => ['nullable', 'string', 'max:1000']]);
        $habitacion = Habitacion::with('ultimaTareaHousekeeping')->findOrFail($id);

        $tarea = $habitacion->ultimaTareaHousekeeping;
        if (! $tarea || ($tarea->estado === 'lista' && $data['estado_tarea'] === 'pendiente')) {
            $tarea = new HousekeepingTask(['habitacion_id' => $habitacion->id, 'creado_por' => $request->user()->id, 'prioridad' => 'normal']);
        }
        $tarea->fill([
            'estado' => $data['estado_tarea'],
            'notas' => array_key_exists('notas', $data) && $data['notas'] !== null ? $data['notas'] : $tarea->notas,
            'iniciada_at' => $data['estado_tarea'] === 'en_limpieza' && ! $tarea->iniciada_at ? now() : $tarea->iniciada_at,
            'completada_at' => $data['estado_tarea'] === 'lista' ? now() : null,
        ])->save();

        $habitacion->update(['estado' => match ($data['estado_tarea']) {
            'lista' => 'disponible',
            'mantenimiento' => 'mantenimiento',
            default => 'limpieza',
        }]);

        return response()->json(['ok' => true, 'mensaje' => "Habitación {$habitacion->numero} actualizada."]);
    }

    // ---------------------------------------------------------------- Cobros y caja

    public function cobros(Request $request): JsonResponse
    {
        $this->autorizar($request, 'facturacion.ver');
        $facturas = Factura::with(['pagos', 'reserva.huesped', 'reserva.habitacion'])->where('estado', 'pendiente')->orderBy('fecha')->get()
            ->map(fn ($f) => [
                'id' => $f->id,
                'numero' => $f->numero,
                'fecha' => optional($f->fecha)->format('Y-m-d'),
                'total' => (float) $f->total,
                'saldo' => (float) $f->saldo(),
                'huesped' => $f->reserva?->huesped?->nombre_completo,
                'habitacion' => $f->reserva?->habitacion?->numero,
                'reserva_id' => $f->reserva_id,
            ])->filter(fn ($f) => $f['saldo'] > 0.001)->values();

        return response()->json(['ok' => true, 'data' => $facturas, 'total' => round($facturas->sum('saldo'), 2)]);
    }

    public function registrarPago(Request $request, int $id): JsonResponse
    {
        $this->autorizar($request, 'facturacion.ver');
        $data = $request->validate([
            'monto' => ['required', 'numeric', 'min:0.01'],
            'metodo_pago' => ['required', 'in:'.implode(',', OperacionService::METODOS_PAGO)],
            'nota' => ['nullable', 'string', 'max:255'],
        ]);
        $factura = Factura::with('pagos')->findOrFail($id);
        $r = $this->operacion->registrarPago($factura, (float) $data['monto'], $data['metodo_pago'], $data['nota'] ?? null, $request->user());

        return response()->json($r, $r['ok'] ? 200 : 422);
    }

    public function caja(Request $request): JsonResponse
    {
        $this->autorizar($request, 'caja.gestionar');
        $sesion = CajaSesion::with('usuario')->where('estado', 'abierta')->latest('id')->first();
        $resumen = ['efectivo' => 0, 'tarjeta' => 0, 'yape' => 0, 'transferencia' => 0, 'total' => 0];
        $movimientos = collect();

        if ($sesion) {
            $movimientos = Pago::with('factura.reserva.huesped')->where('caja_sesion_id', $sesion->id)->orderByDesc('id')->limit(30)->get();
            foreach ($movimientos as $p) {
                $resumen[$p->metodo_pago] = ($resumen[$p->metodo_pago] ?? 0) + (float) $p->monto;
                $resumen['total'] += (float) $p->monto;
            }
        }

        return response()->json([
            'ok' => true,
            'sesion' => $sesion ? [
                'id' => $sesion->id,
                'abierta' => optional($sesion->abierta_at)->format('Y-m-d H:i'),
                'usuario' => $sesion->usuario?->name,
                'monto_inicial' => (float) $sesion->monto_inicial,
                'efectivo_esperado' => (float) $sesion->efectivoEsperado(),
            ] : null,
            'resumen' => $resumen,
            'movimientos' => $movimientos->map(fn ($p) => [
                'monto' => (float) $p->monto,
                'metodo' => $p->metodo_pago,
                'hora' => optional($p->created_at)->format('H:i'),
                'huesped' => $p->factura?->reserva?->huesped?->nombre_completo,
                'factura' => $p->factura?->numero,
            ]),
        ]);
    }

    // ---------------------------------------------------------------- Asistente IA

    public function asistente(Request $request, IaService $ia): JsonResponse
    {
        abort_unless($request->user()->esAdmin(), 403, 'El asistente IA está disponible para administradores.');
        $data = $request->validate([
            'mensaje' => ['required', 'string', 'max:500'],
            'historial' => ['nullable', 'array', 'max:12'],
            'historial.*.role' => ['required_with:historial', 'in:user,assistant'],
            'historial.*.content' => ['required_with:historial', 'string', 'max:2000'],
        ]);

        return response()->json(['ok' => true, 'texto' => $ia->chat($data['mensaje'], $data['historial'] ?? [])['texto']]);
    }

    // ---------------------------------------------------------------- Ayudantes

    private function autorizar(Request $request, string $permiso): void
    {
        abort_unless($request->user()->puede($permiso), 403, 'No tienes permiso para esta sección.');
    }

    private function error(string $mensaje, int $status): JsonResponse
    {
        return response()->json(['ok' => false, 'mensaje' => $mensaje], $status);
    }

    private function usuario(User $user): array
    {
        $empresa = $user->empresa;

        return [
            'id' => $user->id,
            'nombre' => $user->name,
            'email' => $user->email,
            'rol' => $user->rol,
            'empresa' => $empresa?->nombre,
            'permisos' => [
                'reservas' => $user->puede('reservas.gestionar'),
                'huespedes' => $user->puede('huespedes.gestionar'),
                'habitaciones' => $user->puede('reservas.gestionar') || $user->puede('habitaciones.gestionar') || $user->puede('housekeeping.gestionar'),
                'housekeeping' => $user->puede('housekeeping.gestionar'),
                'cobros' => $user->puede('facturacion.ver'),
                'caja' => $user->puede('caja.gestionar'),
                'reportes' => $user->puede('reportes.ver'),
                'asistente' => $user->esAdmin(),
            ],
        ];
    }

    private function reservaResumen(Reserva $r): array
    {
        return [
            'id' => $r->id,
            'codigo' => $r->codigo,
            'huesped' => $r->huesped?->nombre_completo,
            'habitacion' => $r->habitacion?->numero,
            'tipo' => $r->habitacion?->tipo?->nombre,
            'checkin' => optional($r->fecha_checkin)->format('Y-m-d'),
            'checkout' => optional($r->fecha_checkout)->format('Y-m-d'),
            'noches' => (int) $r->noches,
            'total' => (float) $r->total,
            'estado' => $r->estado,
        ];
    }

    private function accionesReserva(Reserva $r): array
    {
        return match ($r->estado) {
            'pendiente' => ['confirmada', 'checkin', 'cancelada'],
            'confirmada' => ['checkin', 'cancelada'],
            'checkin' => ['checkout'],
            default => [],
        };
    }

    private function actividad(int $limite): array
    {
        return collect()
            ->merge(Reserva::with('huesped')->latest()->limit($limite)->get()->map(fn ($r) => [
                'tipo' => 'reserva', 'titulo' => $r->huesped?->nombre_completo ?? 'Huésped', 'detalle' => 'Reservó '.$r->codigo, 'monto' => (float) $r->total, 'fecha' => $r->created_at]))
            ->merge(Pago::with('reserva.huesped')->latest()->limit($limite)->get()->map(fn ($p) => [
                'tipo' => 'pago', 'titulo' => $p->reserva?->huesped?->nombre_completo ?? 'Pago', 'detalle' => 'Pago con '.$p->metodo_pago, 'monto' => (float) $p->monto, 'fecha' => $p->created_at]))
            ->merge(Consumo::with('reserva.huesped')->latest()->limit($limite)->get()->map(fn ($c) => [
                'tipo' => 'consumo', 'titulo' => $c->descripcion ?? 'Consumo', 'detalle' => $c->reserva?->huesped?->nombre_completo ?? 'Huésped', 'monto' => (float) $c->subtotal, 'fecha' => $c->created_at]))
            ->filter(fn ($a) => $a['fecha'])->sortByDesc('fecha')->take($limite)
            ->map(fn ($a) => array_merge($a, ['hace' => $a['fecha']->locale('es')->diffForHumans(null, true, true), 'fecha' => $a['fecha']->toIso8601String()]))
            ->values()->all();
    }
}
