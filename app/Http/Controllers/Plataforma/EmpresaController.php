<?php

namespace App\Http\Controllers\Plataforma;

use App\Http\Controllers\Controller;
use App\Models\ActivityLog;
use App\Models\Empresa;
use App\Models\Habitacion;
use App\Models\Configuracion;
use App\Models\PermisoRol;
use App\Models\Plan;
use App\Models\Reserva;
use App\Models\User;
use App\Support\Permisos;
use App\Services\ActivityLogger;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Auth;
use Illuminate\Http\Request;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Str;

class EmpresaController extends Controller
{
    public function create()
    {
        $planes = Plan::where('activo', true)->orderBy('precio_mensual')->get();

        return view('plataforma.empresas.create', compact('planes'));
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'empresa_nombre' => ['required', 'string', 'max:150'],
            'ruc' => ['nullable', 'string', 'max:20'],
            'empresa_telefono' => ['nullable', 'string', 'max:30'],
            'empresa_direccion' => ['nullable', 'string', 'max:255'],
            'plan_id' => ['required', 'exists:planes,id'],
            'name' => ['required', 'string', 'max:120'],
            'email' => ['required', 'email', 'unique:users,email'],
            'password' => ['required', 'string', 'min:6', 'confirmed'],
        ]);

        $user = DB::transaction(function () use ($data) {
            $empresa = Empresa::create([
                'nombre' => $data['empresa_nombre'],
                'slug' => $this->slugUnico($data['empresa_nombre']),
                'ruc' => $data['ruc'] ?? null,
                'telefono' => $data['empresa_telefono'] ?? null,
                'direccion' => $data['empresa_direccion'] ?? null,
                'email' => $data['email'],
                'plan_id' => $data['plan_id'],
                'activo' => true,
                'trial_ends_at' => now()->addDays(30),
            ]);

            $user = User::create([
                'empresa_id' => $empresa->id,
                'name' => $data['name'],
                'email' => $data['email'],
                'rol' => 'admin',
                'activo' => true,
                'password' => $data['password'],
            ]);

            foreach ([
                'nombre_hotel' => $data['empresa_nombre'],
                'ruc' => $data['ruc'] ?? '',
                'telefono' => $data['empresa_telefono'] ?? '',
                'direccion' => $data['empresa_direccion'] ?? '',
                'email' => $data['email'],
                'simbolo_moneda' => 'S/',
                'igv' => '18',
                'checkin_hora' => '14:00',
                'checkout_hora' => '12:00',
            ] as $clave => $valor) {
                Configuracion::create(['empresa_id' => $empresa->id, 'clave' => $clave, 'valor' => $valor]);
            }

            foreach (Permisos::rolesEditables() as $rol => $label) {
                foreach (Permisos::porDefecto($rol) as $permiso) {
                    PermisoRol::create(['empresa_id' => $empresa->id, 'rol' => $rol, 'permiso' => $permiso]);
                }
            }

            return $user;
        });

        $user->load('empresa');
        ActivityLogger::record('platform.company.created', "Creó la empresa {$user->empresa?->nombre}.", $user->empresa, ['admin_id' => $user->id], auth()->user(), $user->empresa_id);

        return redirect()->route('plataforma.empresas.index')
            ->with('ok', "Empresa creada correctamente. Usuario administrador: {$user->email}");
    }

    public function index(Request $request)
    {
        $query = Empresa::with(['plan', 'usuarios' => fn ($query) => $query->where('rol', 'admin')->orderBy('id')])->withCount(['usuarios', 'habitaciones', 'reservas']);
        $summaryQuery = Empresa::query();

        if ($request->filled('q')) {
            $q = $request->q;
            $query->where(function ($w) use ($q) {
                $w->where('nombre', 'like', "%$q%")->orWhere('ruc', 'like', "%$q%")->orWhere('email', 'like', "%$q%");
            });
            $summaryQuery->where(function ($w) use ($q) {
                $w->where('nombre', 'like', "%$q%")->orWhere('ruc', 'like', "%$q%")->orWhere('email', 'like', "%$q%");
            });
        }
        if ($request->filled('estado')) {
            $query->where('activo', $request->estado === 'activas');
            $summaryQuery->where('activo', $request->estado === 'activas');
        }
        if ($request->filled('plan_id')) {
            $query->where('plan_id', $request->integer('plan_id'));
            $summaryQuery->where('plan_id', $request->integer('plan_id'));
        }

        $summaryEmpresas = $summaryQuery->get(['id', 'activo', 'trial_ends_at', 'suscripcion_hasta']);
        $resumen = [
            'total' => $summaryEmpresas->count(),
            'activas' => $summaryEmpresas->where('activo', true)->count(),
            'suspendidas' => $summaryEmpresas->where('activo', false)->count(),
            'prueba' => $summaryEmpresas->filter(fn (Empresa $empresa) => $empresa->estadoSuscripcion() === 'prueba')->count(),
            'vencidas' => $summaryEmpresas->filter(fn (Empresa $empresa) => $empresa->estadoSuscripcion() === 'vencida')->count(),
            'por_vencer' => $summaryEmpresas->filter(fn (Empresa $empresa) => $empresa->activo && $empresa->diasRestantes() > 0 && $empresa->diasRestantes() <= 7)->count(),
        ];

        $empresas = $query->latest()->get();
        if ($request->filled('vigencia')) {
            $vigencia = $request->string('vigencia')->toString();
            $empresas = $empresas->filter(fn (Empresa $empresa) => $empresa->estadoSuscripcion() === $vigencia);
        }
        if ($request->filled('riesgo')) {
            $empresas = $empresas->filter(fn (Empresa $empresa) => $empresa->diasRestantes() > 0 && $empresa->diasRestantes() <= 7);
        }

        $empresas = $this->paginateCollection($empresas->values(), $request, 15);
        $planes = Plan::where('activo', true)->orderBy('precio_mensual')->get();

        return view('plataforma.empresas.index', compact('empresas', 'resumen', 'planes'));
    }

    public function show(Empresa $empresa)
    {
        $empresa->load('plan', 'usuarios', 'suscripcionPagos');

        $stats = [
            'habitaciones' => Habitacion::withoutGlobalScopes()->where('empresa_id', $empresa->id)->count(),
            'habitaciones_disponibles' => Habitacion::withoutGlobalScopes()->where('empresa_id', $empresa->id)->where('estado', 'disponible')->count(),
            'reservas' => Reserva::withoutGlobalScopes()->where('empresa_id', $empresa->id)->count(),
            'reservas_activas' => Reserva::withoutGlobalScopes()->where('empresa_id', $empresa->id)->whereNotIn('estado', ['cancelada', 'checkout'])->count(),
            'usuarios' => $empresa->usuarios->count(),
        ];
        $planes = Plan::orderBy('precio_mensual')->get();
        $actividad = ActivityLog::withoutGlobalScopes()
            ->with('actor')
            ->where('subject_type', Empresa::class)
            ->where('subject_id', $empresa->id)
            ->latest()
            ->limit(12)
            ->get();

        return view('plataforma.empresas.show', compact('empresa', 'stats', 'planes', 'actividad'));
    }

    public function update(Request $request, Empresa $empresa)
    {
        $data = $request->validate([
            'nombre' => ['required', 'string', 'max:150'],
            'ruc' => ['nullable', 'string', 'max:20'],
            'email' => ['nullable', 'email', 'max:150'],
            'telefono' => ['nullable', 'string', 'max:30'],
            'direccion' => ['nullable', 'string', 'max:255'],
        ]);

        $empresa->update($data);
        ActivityLogger::record('platform.company.updated', "Actualizó los datos de {$empresa->nombre}.", $empresa, actor: auth()->user(), empresaId: $empresa->id);

        return back()->with('ok', 'Datos de la empresa actualizados.');
    }

    public function toggle(Empresa $empresa)
    {
        $empresa->update(['activo' => ! $empresa->activo]);
        $msg = $empresa->activo ? 'Empresa activada.' : 'Empresa suspendida.';
        ActivityLogger::record(
            $empresa->activo ? 'platform.company.activated' : 'platform.company.suspended',
            ($empresa->activo ? 'Activó' : 'Suspendió').' la empresa '.$empresa->nombre.'.',
            $empresa,
            actor: auth()->user(),
            empresaId: $empresa->id,
        );

        return back()->with('ok', $msg);
    }

    public function cambiarPlan(Request $request, Empresa $empresa)
    {
        $request->validate(['plan_id' => 'required|exists:planes,id']);
        $planAnterior = $empresa->plan?->nombre;
        $empresa->update(['plan_id' => $request->plan_id]);
        $empresa->load('plan');
        ActivityLogger::record(
            'platform.company.plan_changed',
            "Cambió el plan de {$empresa->nombre} de ".($planAnterior ?: 'sin plan').' a '.($empresa->plan?->nombre ?: 'sin plan').'.',
            $empresa,
            ['plan_anterior' => $planAnterior, 'plan_nuevo' => $empresa->plan?->nombre],
            auth()->user(),
            $empresa->id,
        );

        return back()->with('ok', 'Plan de la empresa actualizado.');
    }

    public function extender(Request $request, Empresa $empresa)
    {
        $data = $request->validate(['dias' => ['required', 'integer', 'min:1', 'max:3650']]);
        $inicio = $empresa->suscripcionVigente() ? $empresa->suscripcion_hasta->copy()->addDay() : now()->startOfDay();
        $fin = $inicio->copy()->addDays($data['dias'] - 1);
        $empresa->update(['suscripcion_hasta' => $fin->toDateString(), 'trial_ends_at' => null, 'activo' => true]);

        SuscripcionPago::create([
            'empresa_id' => $empresa->id,
            'plan_id' => $empresa->plan_id,
            'plan_nombre' => $empresa->plan?->nombre ?: 'Plan manual',
            'monto' => $empresa->plan?->precio_mensual ?: 0,
            'periodo_inicio' => $inicio->toDateString(),
            'periodo_fin' => $fin->toDateString(),
            'fecha_pago' => today()->toDateString(),
            'metodo' => 'manual',
            'estado' => 'pagado',
        ]);

        ActivityLogger::record('platform.company.subscription_extended', "Extendió la suscripción de {$empresa->nombre} por {$data['dias']} días.", $empresa, ['dias' => $data['dias'], 'hasta' => $fin->toDateString()], auth()->user(), $empresa->id);

        return back()->with('ok', "Suscripción extendida hasta {$fin->format('d/m/Y')}.");
    }

    public function resetAdminPassword(Empresa $empresa)
    {
        $admin = $empresa->usuarios()->where('rol', 'admin')->where('activo', true)->first();
        if (! $admin) {
            return back()->with('error', 'La empresa no tiene un administrador activo.');
        }

        $temporaryPassword = Str::password(12, true, true, false, false);
        $admin->forceFill(['password' => $temporaryPassword])->save();
        ActivityLogger::record('platform.company.admin_password_reset', "Restableció la contraseña del administrador de {$empresa->nombre}.", $empresa, ['admin_id' => $admin->id], auth()->user(), $empresa->id);

        return back()->with('temporary_password', $temporaryPassword)->with('ok', "Contraseña temporal generada para {$admin->email}.");
    }

    public function impersonate(Empresa $empresa)
    {
        $superAdmin = auth()->user();
        $admin = $empresa->usuarios()->where('rol', 'admin')->where('activo', true)->first();
        if (! $admin || ! $empresa->activo) {
            return back()->with('error', 'La empresa debe estar activa y tener un administrador activo.');
        }

        ActivityLogger::record('platform.company.impersonation_started', "Entró temporalmente como administrador de {$empresa->nombre}.", $empresa, ['admin_id' => $admin->id], $superAdmin, $empresa->id);
        session()->put([
            'platform.impersonator_id' => $superAdmin->id,
            'platform.impersonated_company_id' => $empresa->id,
        ]);
        Auth::login($admin);

        return redirect()->route('dashboard')->with('ok', 'Estás viendo el panel como administrador de '.$empresa->nombre.'.');
    }

    public function stopImpersonation()
    {
        $superAdminId = session('platform.impersonator_id');
        if (! $superAdminId) {
            return redirect()->route('dashboard');
        }

        $superAdmin = User::where('id', $superAdminId)->where('rol', 'superadmin')->firstOrFail();
        session()->forget(['platform.impersonator_id', 'platform.impersonated_company_id']);
        Auth::login($superAdmin);

        return redirect()->route('plataforma.dashboard')->with('ok', 'Has vuelto al panel de plataforma.');
    }

    public function export(Request $request)
    {
        $empresas = Empresa::with('plan')->withCount(['usuarios', 'habitaciones', 'reservas'])->latest()->get();
        $filename = 'empresas-'.now()->format('Y-m-d-His').'.csv';

        return response()->streamDownload(function () use ($empresas) {
            $output = fopen('php://output', 'w');
            fputcsv($output, ['Empresa', 'RUC', 'Correo', 'Plan', 'Usuarios', 'Habitaciones', 'Reservas', 'Suscripción', 'Días restantes', 'Estado']);
            foreach ($empresas as $empresa) {
                fputcsv($output, [$empresa->nombre, $empresa->ruc, $empresa->email, $empresa->plan?->nombre, $empresa->usuarios_count, $empresa->habitaciones_count, $empresa->reservas_count, $empresa->estadoSuscripcion(), $empresa->diasRestantes(), $empresa->activo ? 'Activa' : 'Suspendida']);
            }
            fclose($output);
        }, $filename, ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    public function bulk(Request $request)
    {
        $data = $request->validate([
            'empresa_ids' => ['required', 'array', 'min:1'],
            'empresa_ids.*' => ['integer', 'exists:empresas,id'],
            'accion' => ['required', 'in:activar,suspender'],
        ]);
        $empresas = Empresa::whereIn('id', $data['empresa_ids'])->get();
        $activo = $data['accion'] === 'activar';
        foreach ($empresas as $empresa) {
            $empresa->update(['activo' => $activo]);
            ActivityLogger::record($activo ? 'platform.company.activated' : 'platform.company.suspended', ($activo ? 'Activó' : 'Suspendió').' la empresa '.$empresa->nombre.' desde una acción masiva.', $empresa, ['bulk' => true], auth()->user(), $empresa->id);
        }

        return back()->with('ok', $empresas->count().' empresas actualizadas.');
    }

    public function audit(Request $request)
    {
        $logs = ActivityLog::withoutGlobalScopes()
            ->with(['actor', 'subject'])
            ->where('action', 'like', 'platform.%')
            ->when($request->filled('q'), function ($query) use ($request) {
                $query->where('description', 'like', '%'.$request->q.'%');
            })
            ->latest()
            ->paginate(25)
            ->withQueryString();

        return view('plataforma.auditoria', compact('logs'));
    }

    private function paginateCollection($items, Request $request, int $perPage): LengthAwarePaginator
    {
        $page = LengthAwarePaginator::resolveCurrentPage();
        $slice = $items->slice(($page - 1) * $perPage, $perPage)->values();

        return new LengthAwarePaginator($slice, $items->count(), $perPage, $page, [
            'path' => $request->url(),
            'query' => $request->query(),
        ]);
    }

    private function slugUnico(string $nombre): string
    {
        $base = Str::slug($nombre) ?: 'empresa';
        $slug = $base;
        $i = 1;
        while (Empresa::where('slug', $slug)->exists()) {
            $slug = $base.'-'.(++$i);
        }

        return $slug;
    }
}
