<?php

namespace App\Http\Controllers;

use App\Models\Habitacion;
use App\Models\HousekeepingTask;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

class HousekeepingController extends Controller
{
    public function index()
    {
        $habitaciones = Habitacion::with(['tipo', 'ultimaTareaHousekeeping.responsable'])
            ->orderBy('piso')->orderBy('numero')->get();

        $habitaciones->each(function (Habitacion $habitacion) {
            $estadoTarea = $habitacion->ultimaTareaHousekeeping?->estado;
            $habitacion->workflow_estado = match ($habitacion->estado) {
                'ocupada' => 'ocupada',
                'mantenimiento' => in_array($estadoTarea, ['en_limpieza', 'inspeccion'], true)
                    ? $estadoTarea
                    : 'mantenimiento',
                'limpieza' => in_array($estadoTarea, ['pendiente', 'en_limpieza', 'inspeccion'], true)
                    ? $estadoTarea
                    : 'pendiente',
                default => 'lista',
            };
        });

        $columnas = $habitaciones->groupBy('workflow_estado');

        $resumen = [
            'disponible'    => Habitacion::where('estado', 'disponible')->count(),
            'ocupada'       => Habitacion::where('estado', 'ocupada')->count(),
            'limpieza'      => Habitacion::where('estado', 'limpieza')->count(),
            'mantenimiento' => Habitacion::where('estado', 'mantenimiento')->count(),
        ];

        $equipo = User::query()->where('activo', true)
            ->whereIn('rol', ['admin', 'recepcion', 'housekeeping'])
            ->orderBy('name')->get(['id', 'name', 'rol']);

        $tareasActivas = $habitaciones->whereIn('workflow_estado', ['pendiente', 'en_limpieza', 'inspeccion', 'mantenimiento'])->count();
        $urgentes = HousekeepingTask::whereIn('estado', ['pendiente', 'en_limpieza', 'inspeccion', 'mantenimiento'])
            ->whereIn('prioridad', ['alta', 'urgente'])->count();

        return view('housekeeping.index', compact('habitaciones', 'columnas', 'resumen', 'equipo', 'tareasActivas', 'urgentes'));
    }

    public function actualizar(Request $request, Habitacion $habitacion)
    {
        if ($request->filled('estado') && ! $request->filled('estado_tarea')) {
            $request->merge(['estado_tarea' => match ($request->estado) {
                'disponible' => 'lista',
                'mantenimiento' => 'mantenimiento',
                default => 'pendiente',
            }]);
        }

        $data = $request->validate([
            'estado_tarea' => 'required|in:pendiente,en_limpieza,inspeccion,lista,mantenimiento',
            'prioridad' => 'nullable|in:baja,normal,alta,urgente',
            'asignado_a' => 'nullable|exists:users,id',
            'notas' => 'nullable|string|max:1000',
            'foto' => 'nullable|image|max:4096',
        ]);

        $tarea = $habitacion->ultimaTareaHousekeeping;
        if (! $tarea || ($tarea->estado === 'lista' && $data['estado_tarea'] === 'pendiente')) {
            $tarea = new HousekeepingTask([
                'habitacion_id' => $habitacion->id,
                'creado_por' => $request->user()->id,
            ]);
        }

        if ($request->hasFile('foto')) {
            if ($tarea->foto_path) {
                Storage::disk('public')->delete($tarea->foto_path);
            }
            $data['foto_path'] = $request->file('foto')->store('housekeeping', 'public');
        }

        $data['prioridad'] = $data['prioridad'] ?? $tarea->prioridad ?? 'normal';
        $data['asignado_a'] = array_key_exists('asignado_a', $data) ? $data['asignado_a'] : $tarea->asignado_a;
        $data['notas'] = array_key_exists('notas', $data) ? $data['notas'] : $tarea->notas;
        if ($data['estado_tarea'] === 'en_limpieza' && ! $tarea->iniciada_at) {
            $data['iniciada_at'] = now();
        }
        if ($data['estado_tarea'] === 'lista') {
            $data['completada_at'] = now();
        }

        $tarea->fill([
            'estado' => $data['estado_tarea'],
            'prioridad' => $data['prioridad'],
            'asignado_a' => $data['asignado_a'],
            'notas' => $data['notas'],
            'foto_path' => $data['foto_path'] ?? $tarea->foto_path,
            'iniciada_at' => $data['iniciada_at'] ?? $tarea->iniciada_at,
            'completada_at' => $data['estado_tarea'] === 'lista'
                ? ($data['completada_at'] ?? now())
                : null,
        ])->save();

        $habitacion->update(['estado' => match ($data['estado_tarea']) {
            'lista' => 'disponible',
            'mantenimiento' => 'mantenimiento',
            default => 'limpieza',
        }]);

        $etiqueta = str_replace('_', ' ', $data['estado_tarea']);
        return redirect()->route('housekeeping', [
            'focus' => $habitacion->id,
            'state' => $data['estado_tarea'],
        ])->with('ok', "Habitación {$habitacion->numero}: tarea actualizada a {$etiqueta}.");
    }
}
