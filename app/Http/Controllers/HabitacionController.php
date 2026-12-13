<?php

namespace App\Http\Controllers;

use App\Models\Habitacion;
use App\Models\HabitacionImagen;
use App\Models\TipoHabitacion;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Support\Facades\Storage;

class HabitacionController extends Controller
{
    public function index(Request $request)
    {
        $query = Habitacion::with('tipo');

        if ($request->filled('estado')) {
            $query->where('estado', $request->estado);
        }
        if ($request->filled('q')) {
            $termino = trim($request->q);
            $query->where(function ($q) use ($termino) {
                $q->where('numero', 'like', '%'.$termino.'%')
                    ->orWhere('descripcion', 'like', '%'.$termino.'%')
                    ->orWhereHas('tipo', fn ($tipo) => $tipo->where('nombre', 'like', '%'.$termino.'%'));
            });
        }
        if ($request->filled('piso')) {
            $query->where('piso', $request->piso);
        }
        if ($request->filled('tipo')) {
            $query->where('tipo_habitacion_id', $request->tipo);
        }

        $habitaciones = $query->orderBy('numero')->paginate(12)->withQueryString();
        $estados = Habitacion::ESTADOS;
        $pisos = Habitacion::query()->distinct()->orderBy('piso')->pluck('piso');
        $resumenPisos = Habitacion::query()
            ->selectRaw('piso, COUNT(*) as total')
            ->groupBy('piso')
            ->orderBy('piso')
            ->pluck('total', 'piso');
        $tiposHabitacion = TipoHabitacion::query()
            ->where('activo', true)
            ->withCount('habitaciones')
            ->orderBy('nombre')
            ->get();
        $resumenEstados = Habitacion::query()
            ->selectRaw('estado, COUNT(*) as total')
            ->groupBy('estado')
            ->pluck('total', 'estado');
        $totalHabitaciones = $resumenEstados->sum();

        return view('habitaciones.index', compact(
            'habitaciones',
            'estados',
            'pisos',
            'resumenPisos',
            'tiposHabitacion',
            'resumenEstados',
            'totalHabitaciones'
        ));
    }

    public function create()
    {
        $tipos = TipoHabitacion::where('activo', true)->orderBy('nombre')->get();
        return view('habitaciones.form', ['habitacion' => new Habitacion(), 'tipos' => $tipos]);
    }

    public function show(Habitacion $habitacione)
    {
        $habitacione->load(['tipo', 'imagenes', 'ultimaTareaHousekeeping.responsable']);
        $reservas = $habitacione->reservas()->with(['huesped', 'factura.pagos'])
            ->orderByDesc('fecha_checkin')->paginate(8);
        $reservaActual = $habitacione->reservas()->with(['huesped', 'factura.pagos'])
            ->where('estado', 'checkin')->latest('fecha_checkin')->first();
        $proximaReserva = $habitacione->reservas()->with('huesped')
            ->whereIn('estado', ['pendiente', 'confirmada'])
            ->whereDate('fecha_checkin', '>=', today())->orderBy('fecha_checkin')->first();

        return view('habitaciones.show', compact('habitacione', 'reservas', 'reservaActual', 'proximaReserva'));
    }

    public function store(Request $request)
    {
        $empresa = $request->user()->empresa;
        if ($empresa && ! $empresa->puedeAgregarHabitacion()) {
            return back()->withInput()->with('error',
                "Tu plan ({$empresa->plan?->nombre}) permite hasta {$empresa->plan?->max_habitaciones} habitaciones. Mejora tu plan para agregar más.");
        }

        $data = $this->validar($request);
        $habitacion = Habitacion::create($data);
        $this->guardarImagenes($request, $habitacion);

        return redirect()->route('habitaciones.index')->with('ok', 'Habitación creada correctamente.');
    }

    public function edit(Habitacion $habitacione)
    {
        $habitacione->load('imagenes');
        $tipos = TipoHabitacion::where('activo', true)->orderBy('nombre')->get();
        return view('habitaciones.form', ['habitacion' => $habitacione, 'tipos' => $tipos]);
    }

    public function update(Request $request, Habitacion $habitacione)
    {
        $data = $this->validar($request, $habitacione->id);
        $habitacione->update($data);
        $this->guardarImagenes($request, $habitacione);

        return redirect()->route('habitaciones.index')->with('ok', 'Habitación actualizada.');
    }

    public function destroy(Habitacion $habitacione)
    {
        if ($habitacione->reservas()->exists()) {
            return back()->with('error', 'No se puede eliminar: la habitación tiene reservas asociadas.');
        }
        $paths = $habitacione->imagenes()->pluck('ruta')->filter()->all();
        if ($habitacione->foto_path) $paths[] = $habitacione->foto_path;
        $habitacione->delete();
        foreach (array_unique($paths) as $path) Storage::disk('public')->delete($path);

        return back()->with('ok', 'Habitación eliminada.');
    }

    public function eliminarImagen(Habitacion $habitacione, HabitacionImagen $imagen)
    {
        abort_unless($imagen->habitacion_id === $habitacione->id, 404);

        $eraPrincipal = $imagen->es_principal || $habitacione->foto_path === $imagen->ruta;
        $ruta = $imagen->ruta;
        $imagen->delete();
        Storage::disk('public')->delete($ruta);

        if ($eraPrincipal) {
            $siguiente = $habitacione->imagenes()->first();
            $habitacione->update([
                'foto_path' => $siguiente?->ruta,
            ]);
            if ($siguiente) {
                $habitacione->imagenes()->update(['es_principal' => false]);
                $siguiente->update(['es_principal' => true, 'orden' => 0]);
            }
        }

        return back()->with('ok', 'Imagen eliminada de la galería.');
    }

    private function validar(Request $request, $id = null): array
    {
        $empresaId = $request->user()->empresa_id;

        return $request->validate([
            'numero' => ['required', 'string', 'max:10',
                Rule::unique('habitaciones', 'numero')
                    ->where(fn ($q) => $q->where('empresa_id', $empresaId))
                    ->ignore($id),
            ],
            'tipo_habitacion_id' => 'required|exists:tipo_habitaciones,id',
            'piso' => 'required|integer|min:1|max:50',
            'precio_noche' => 'required|numeric|min:0',
            'capacidad' => 'required|integer|min:1|max:10',
            'estado' => 'required|in:disponible,ocupada,mantenimiento,limpieza',
            'descripcion' => 'nullable|string',
            'amenidades' => 'nullable|array',
            'amenidades.*' => 'string|in:wifi,aire_acondicionado,tv,minibar,caja_fuerte,balcon,escritorio,banera',
            'foto' => 'nullable|image|max:4096',
            'fotos' => 'nullable|array|max:8',
            'fotos.*' => 'image|max:4096',
        ]);
    }

    private function guardarImagenes(Request $request, Habitacion $habitacion): void
    {
        if ($request->hasFile('foto')) {
            $rutaAnterior = $habitacion->foto_path;
            $rutaNueva = $request->file('foto')->store('habitaciones/'.$habitacion->id, 'public');

            $habitacion->update(['foto_path' => $rutaNueva]);
            $habitacion->imagenes()->where('es_principal', true)->update(['es_principal' => false]);
            if ($rutaAnterior) {
                $habitacion->imagenes()->where('ruta', $rutaAnterior)->delete();
                Storage::disk('public')->delete($rutaAnterior);
            }
            $habitacion->imagenes()->create([
                'ruta' => $rutaNueva,
                'orden' => 0,
                'es_principal' => true,
                'alt_text' => 'Habitación '.$habitacion->numero,
            ]);
        }

        $archivos = $request->file('fotos', []);
        if (!$archivos) return;

        $orden = ((int) $habitacion->imagenes()->max('orden')) + 1;
        foreach ($archivos as $archivo) {
            $ruta = $archivo->store('habitaciones/'.$habitacion->id, 'public');
            $habitacion->imagenes()->create([
                'ruta' => $ruta,
                'orden' => $orden++,
                'es_principal' => false,
                'alt_text' => 'Habitación '.$habitacion->numero.' - fotografía',
            ]);
        }

        if (!$habitacion->foto_path) {
            $principal = $habitacion->imagenes()->first();
            if ($principal) {
                $habitacion->update(['foto_path' => $principal->ruta]);
                $principal->update(['es_principal' => true, 'orden' => 0]);
            }
        }
    }
}
