<?php

namespace App\Http\Controllers;

use App\Models\PermisoRol;
use App\Services\ActivityLogger;
use App\Support\Permisos;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class RolPermisoController extends Controller
{
    public function index(Request $request)
    {
        $roles = Permisos::rolesEditables();

        // Matriz actual: [rol => [permiso => true]]
        $asignados = [];
        foreach (array_keys($roles) as $rol) {
            $asignados[$rol] = PermisoRol::where('empresa_id', $request->user()->empresa_id)
                ->where('rol', $rol)->pluck('permiso')->all();
        }

        return view('roles.index', [
            'catalogo' => Permisos::CATALOGO,
            'roles' => $roles,
            'asignados' => $asignados,
            'recomendados' => Permisos::DEFAULTS,
        ]);
    }

    public function update(Request $request)
    {
        $roles = array_keys(Permisos::rolesEditables());
        $validos = Permisos::todos();
        $permisos = (array) $request->input('permisos', []);
        $empresaId = $request->user()->empresa_id;

        $resultado = [];
        DB::transaction(function () use ($roles, $permisos, $validos, $empresaId, &$resultado) {
            foreach ($roles as $rol) {
                PermisoRol::where('empresa_id', $empresaId)->where('rol', $rol)->delete();

                $seleccionados = array_values(array_intersect((array) ($permisos[$rol] ?? []), $validos));
                $resultado[$rol] = $seleccionados;
                foreach ($seleccionados as $permiso) {
                    PermisoRol::create([
                        'empresa_id' => $empresaId,
                        'rol' => $rol,
                        'permiso' => $permiso,
                    ]);
                }
            }
        });

        ActivityLogger::record(
            'roles.permissions_updated',
            'Actualizó los permisos de Recepción y Housekeeping.',
            metadata: ['permissions' => $resultado],
        );

        return back()->with('ok', 'Permisos actualizados correctamente.');
    }
}
