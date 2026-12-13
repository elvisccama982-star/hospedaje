<?php

namespace App\Http\Controllers;

use App\Models\Factura;
use App\Models\Habitacion;
use App\Models\HousekeepingTask;
use App\Models\Huesped;
use App\Models\Producto;
use App\Models\Reserva;
use App\Models\User;
use Illuminate\Support\Carbon;

class DashboardController extends Controller
{
    public function index()
    {
        $hoy = Carbon::today();
        $user = auth()->user();
        $roleMode = match ($user->rol) {
            'housekeeping' => 'housekeeping',
            'recepcion' => 'recepcion',
            default => 'gerencia',
        };

        $totalHab       = Habitacion::count();
        $disponibles    = Habitacion::where('estado', 'disponible')->count();
        $ocupadas       = Habitacion::where('estado', 'ocupada')->count();
        $mantenimiento  = Habitacion::where('estado', 'mantenimiento')->count();
        $ocupacionPct   = $totalHab > 0 ? round($ocupadas / $totalHab * 100, 1) : 0;

        $checkinsHoy  = Reserva::whereDate('fecha_checkin', $hoy)->whereIn('estado', ['confirmada', 'checkin', 'pendiente'])->count();
        $checkoutsHoy = Reserva::whereDate('fecha_checkout', $hoy)->whereIn('estado', ['checkin', 'checkout'])->count();
        $totalHuespedes = Huesped::count();
        $reservasMes = Reserva::whereMonth('created_at', $hoy->month)->whereYear('created_at', $hoy->year)->count();

        $ingresosMes = (float) Factura::where('estado', 'pagada')
            ->whereMonth('fecha', $hoy->month)->whereYear('fecha', $hoy->year)->sum('total');
        $facturasPendientes = Factura::where('estado', 'pendiente')->count();

        // Centro operativo: acciones concretas que deben resolverse hoy.
        $llegadasOperativas = Reserva::with(['huesped', 'habitacion', 'factura'])
            ->whereDate('fecha_checkin', $hoy)
            ->whereIn('estado', ['pendiente', 'confirmada'])
            ->orderBy('fecha_checkin')->get();
        $salidasOperativas = Reserva::with(['huesped', 'habitacion', 'factura'])
            ->whereDate('fecha_checkout', $hoy)
            ->where('estado', 'checkin')
            ->orderBy('fecha_checkout')->get();
        $pagosOperativos = Factura::with(['reserva.huesped', 'reserva.habitacion'])
            ->where('estado', 'pendiente')
            ->orderBy('fecha')->limit(8)->get();
        $habitacionesOperacion = Habitacion::with(['tipo', 'ultimaTareaHousekeeping.responsable'])
            ->whereIn('estado', ['limpieza', 'mantenimiento'])
            ->orderByRaw("FIELD(estado, 'limpieza', 'mantenimiento')")
            ->orderBy('numero')->limit(10)->get();
        $tareasUrgentes = HousekeepingTask::with(['habitacion.tipo', 'responsable'])
            ->whereIn('estado', ['pendiente', 'en_limpieza', 'inspeccion', 'mantenimiento'])
            ->whereIn('prioridad', ['alta', 'urgente'])
            ->latest()->limit(6)->get();
        $alertasOperacion = $llegadasOperativas->count() + $salidasOperativas->count()
            + $habitacionesOperacion->count() + $pagosOperativos->count();

        // Ocupación últimos 7 días
        $labels7 = [];
        $data7 = [];
        for ($i = 6; $i >= 0; $i--) {
            $dia = (clone $hoy)->subDays($i);
            $labels7[] = $dia->format('d/m');
            $data7[] = Reserva::whereDate('fecha_checkin', '<=', $dia)
                ->whereDate('fecha_checkout', '>', $dia)
                ->whereIn('estado', ['confirmada', 'checkin', 'checkout'])
                ->count();
        }

        // Ingresos últimos 6 meses
        $labels6 = [];
        $data6 = [];
        for ($i = 5; $i >= 0; $i--) {
            $mes = (clone $hoy)->startOfMonth()->subMonths($i);
            $labels6[] = ucfirst($mes->locale('es')->isoFormat('MMM'));
            $data6[] = (float) Factura::where('estado', 'pagada')
                ->whereMonth('fecha', $mes->month)
                ->whereYear('fecha', $mes->year)
                ->sum('total');
        }

        $proximas = Reserva::with(['huesped', 'habitacion'])
            ->whereIn('estado', ['pendiente', 'confirmada'])
            ->whereDate('fecha_checkin', '>=', $hoy)
            ->orderBy('fecha_checkin')
            ->limit(6)->get();

        // Indicadores hoteleros del mes (ADR / RevPAR / ocupación)
        $iniMes = $hoy->copy()->startOfMonth();
        $finMes = $hoy->copy()->endOfMonth();
        $resMes = Reserva::where('estado', '!=', 'cancelada')->whereBetween('fecha_checkin', [$iniMes, $finMes]);
        $ingresoHabMes = (float) (clone $resMes)->sum('total');
        $nochesMes = (int) (clone $resMes)->sum('noches');
        $capMes = max(1, $totalHab * $hoy->daysInMonth);
        $adrMes = $nochesMes > 0 ? round($ingresoHabMes / $nochesMes, 2) : 0;
        $revparMes = round($ingresoHabMes / $capMes, 2);
        $ocupMes = round($nochesMes / $capMes * 100, 1);

        // Onboarding (primeros pasos)
        $onboarding = [
            ['t' => 'Crea tus habitaciones', 'done' => Habitacion::exists(), 'url' => $user->puede('habitaciones.gestionar') ? route('habitaciones.create') : null, 'icon' => 'door-closed'],
            ['t' => 'Registra productos y servicios', 'done' => Producto::exists(), 'url' => $user->puede('productos.gestionar') ? route('productos.create') : null, 'icon' => 'box-seam'],
            ['t' => 'Registra tu primer huésped', 'done' => Huesped::exists(), 'url' => $user->puede('huespedes.gestionar') ? route('huespedes.create') : null, 'icon' => 'people'],
            ['t' => 'Crea tu primera reserva', 'done' => Reserva::exists(), 'url' => $user->puede('reservas.gestionar') ? route('reservas.create') : null, 'icon' => 'journal-check'],
            ['t' => 'Invita a tu equipo', 'done' => User::where('empresa_id', $user->empresa_id)->count() > 1, 'url' => $user->esAdmin() ? route('usuarios.create') : null, 'icon' => 'person-plus'],
        ];
        $onbHechos = count(array_filter($onboarding, fn ($p) => $p['done']));
        $onbTotal = count($onboarding);

        // Distribución de estado de habitaciones (dona)
        $estadosHab = ['disponible' => 0, 'ocupada' => 0, 'mantenimiento' => 0, 'limpieza' => 0];
        foreach (Habitacion::selectRaw('estado, COUNT(*) as c')->groupBy('estado')->pluck('c', 'estado') as $est => $c) {
            $estadosHab[$est] = (int) $c;
        }
        $habEstadoLabels = ['Disponibles', 'Ocupadas', 'Mantenimiento', 'Limpieza'];
        $habEstadoData   = array_values($estadosHab);
        $habEstadoColors = ['#22a565', '#e0524d', '#e3a72f', '#2563eb'];

        // Reservas por estado (mes actual)
        $estadosRes = ['pendiente' => 0, 'confirmada' => 0, 'checkin' => 0, 'checkout' => 0, 'cancelada' => 0];
        foreach (Reserva::whereMonth('fecha_checkin', $hoy->month)->whereYear('fecha_checkin', $hoy->year)
                    ->selectRaw('estado, COUNT(*) as c')->groupBy('estado')->pluck('c', 'estado') as $est => $c) {
            if (array_key_exists($est, $estadosRes)) {
                $estadosRes[$est] = (int) $c;
            }
        }
        $resEstadoLabels = ['Pendientes', 'Confirmadas', 'Check-in', 'Check-out', 'Canceladas'];
        $resEstadoData   = array_values($estadosRes);
        $resEstadoColors = ['#6c757d', '#2563eb', '#22a565', '#0fb6a8', '#e0524d'];

        // ---------- Datos del diseño nuevo ----------
        $mesAnt = $hoy->copy()->startOfMonth()->subMonth();
        $tendencia = function (float $actual, float $anterior): ?float {
            if ($anterior <= 0) return $actual > 0 ? 100.0 : null;
            return round(($actual - $anterior) / $anterior * 100, 1);
        };
        $reservasMesAnt = Reserva::whereMonth('created_at', $mesAnt->month)->whereYear('created_at', $mesAnt->year)->count();
        $ingresosMesAnt = (float) Factura::where('estado', 'pagada')->whereMonth('fecha', $mesAnt->month)->whereYear('fecha', $mesAnt->year)->sum('total');
        $huespedesMes = Huesped::whereMonth('created_at', $hoy->month)->whereYear('created_at', $hoy->year)->count();
        $huespedesMesAnt = Huesped::whereMonth('created_at', $mesAnt->month)->whereYear('created_at', $mesAnt->year)->count();
        $saldoPendiente = (float) Factura::with('pagos')->where('estado', 'pendiente')->get()->sum(fn ($f) => $f->saldo());

        $stats = [
            ['label' => 'Ocupación hoy', 'valor' => $ocupacionPct.'%', 'detalle' => $ocupadas.' de '.$totalHab.' habitaciones', 'icono' => 'door-open', 'tono' => 'violet', 'trend' => null, 'url' => route('habitaciones.index')],
            ['label' => 'Reservas del mes', 'valor' => (string) $reservasMes, 'detalle' => 'vs mes anterior', 'icono' => 'journal-check', 'tono' => 'green', 'trend' => $tendencia($reservasMes, $reservasMesAnt), 'url' => route('reservas.index')],
            ['label' => 'Ingresos del mes', 'valor' => 'S/ '.number_format($ingresosMes, 0), 'detalle' => 'vs mes anterior', 'icono' => 'cash-coin', 'tono' => 'pink', 'trend' => $tendencia($ingresosMes, $ingresosMesAnt), 'url' => route('reportes')],
            ['label' => 'Por cobrar', 'valor' => 'S/ '.number_format($saldoPendiente, 0), 'detalle' => $facturasPendientes.' facturas pendientes', 'icono' => 'receipt', 'tono' => 'blue', 'trend' => null, 'url' => route('facturacion')],
        ];

        // Analítica: reservas creadas vs estadías completadas (últimos 6 meses)
        $serieCreadas = [];
        $serieCompletadas = [];
        for ($i = 5; $i >= 0; $i--) {
            $mes = $hoy->copy()->startOfMonth()->subMonths($i);
            $serieCreadas[] = Reserva::whereMonth('created_at', $mes->month)->whereYear('created_at', $mes->year)->count();
            $serieCompletadas[] = Reserva::where('estado', 'checkout')->whereMonth('fecha_checkout', $mes->month)->whereYear('fecha_checkout', $mes->year)->count();
        }

        // Calendario del mes: llegadas por día
        $calMes = $hoy->copy()->startOfMonth();
        if (preg_match('/^\d{4}-\d{2}$/', (string) request('mes'))) {
            $calMes = Carbon::createFromFormat('Y-m-d', request('mes').'-01')->startOfMonth();
        }
        $llegadasPorDia = Reserva::where('estado', '!=', 'cancelada')
            ->whereBetween('fecha_checkin', [$calMes->copy(), $calMes->copy()->endOfMonth()])
            ->get(['fecha_checkin'])->countBy(fn ($r) => (int) $r->fecha_checkin->format('j'))->all();

        // Ocupación por tipo de habitación
        $ocupacionTipos = Habitacion::with('tipo')->get()->groupBy(fn ($h) => $h->tipo?->nombre ?? 'Sin tipo')
            ->map(function ($items, $nombre) {
                $total = $items->count();
                $ocup = $items->where('estado', 'ocupada')->count();
                $pct = $total ? (int) round($ocup / $total * 100) : 0;
                return ['nombre' => $nombre, 'total' => $total, 'ocupadas' => $ocup, 'pct' => $pct,
                    'estado' => $pct >= 70 ? ['Alta', 'green'] : ($pct >= 30 ? ['Media', 'amber'] : ['Baja', 'violet'])];
            })->sortByDesc('total')->values()->take(5);

        // Actividad reciente (reservas, pagos y consumos)
        $actividad = collect()
            ->merge(Reserva::with('huesped')->latest()->limit(5)->get()->map(fn ($r) => [
                'quien' => $r->huesped?->nombre_completo ?? 'Huésped', 'texto' => 'reservó '.$r->codigo, 'icono' => 'journal-plus', 'tono' => 'violet', 'cuando' => $r->created_at]))
            ->merge(\App\Models\Pago::with('reserva.huesped')->latest()->limit(5)->get()->map(fn ($p) => [
                'quien' => $p->reserva?->huesped?->nombre_completo ?? 'Cliente', 'texto' => 'pagó S/ '.number_format((float) $p->monto, 2), 'icono' => 'cash-coin', 'tono' => 'green', 'cuando' => $p->created_at]))
            ->merge(\App\Models\Consumo::with('reserva.huesped')->latest()->limit(5)->get()->map(fn ($c) => [
                'quien' => $c->reserva?->huesped?->nombre_completo ?? 'Huésped', 'texto' => 'consumió '.$c->descripcion.' x'.$c->cantidad, 'icono' => 'cup-straw', 'tono' => 'pink', 'cuando' => $c->created_at]))
            ->filter(fn ($a) => $a['cuando'])->sortByDesc('cuando')->take(5)->values();

        // Equipo y última opinión de huéspedes
        $equipo = User::where('empresa_id', $user->empresa_id)->where('activo', true)->orderByDesc('last_seen_at')->get(['id', 'name', 'rol', 'last_seen_at']);
        $ultimaOpinion = \App\Models\GuestSurvey::whereHas('reserva')->with('reserva.huesped')->whereNotNull('comentario')->latest()->first();

        $hora = (int) now()->format('G');
        $saludo = $hora < 12 ? 'Buenos días' : ($hora < 19 ? 'Buenas tardes' : 'Buenas noches');

        if ($roleMode === 'housekeeping') {
            // El tablero de housekeeping conserva el diseño anterior, centrado en limpieza.
            return view('dashboard-clasico', compact(
                'totalHab', 'disponibles', 'ocupadas', 'mantenimiento', 'ocupacionPct',
                'checkinsHoy', 'checkoutsHoy', 'totalHuespedes', 'reservasMes',
                'ingresosMes', 'facturasPendientes',
                'labels7', 'data7', 'labels6', 'data6', 'proximas',
                'adrMes', 'revparMes', 'ocupMes',
                'onboarding', 'onbHechos', 'onbTotal',
                'habEstadoLabels', 'habEstadoData', 'habEstadoColors',
                'resEstadoLabels', 'resEstadoData', 'resEstadoColors'
                ,'roleMode', 'llegadasOperativas', 'salidasOperativas', 'pagosOperativos',
                'habitacionesOperacion', 'tareasUrgentes', 'alertasOperacion'
            ));
        }

        return view('dashboard', compact(
            'stats', 'saludo', 'serieCreadas', 'serieCompletadas', 'calMes', 'llegadasPorDia',
            'ocupacionTipos', 'actividad', 'equipo', 'ultimaOpinion', 'saldoPendiente',
            'totalHab', 'disponibles', 'ocupadas', 'mantenimiento', 'ocupacionPct',
            'checkinsHoy', 'checkoutsHoy', 'totalHuespedes', 'reservasMes',
            'ingresosMes', 'facturasPendientes',
            'labels7', 'data7', 'labels6', 'data6', 'proximas',
            'adrMes', 'revparMes', 'ocupMes',
            'onboarding', 'onbHechos', 'onbTotal',
            'habEstadoLabels', 'habEstadoData', 'habEstadoColors',
            'resEstadoLabels', 'resEstadoData', 'resEstadoColors'
            ,'roleMode', 'llegadasOperativas', 'salidasOperativas', 'pagosOperativos',
            'habitacionesOperacion', 'tareasUrgentes', 'alertasOperacion'
        ));
    }
}
