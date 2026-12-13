<?php

namespace App\Http\Controllers;

use App\Models\Factura;
use App\Models\Backup;
use App\Services\DatabaseBackupService;
use App\Models\Habitacion;
use App\Models\Huesped;
use App\Models\Reserva;
use App\Models\User;
use Illuminate\Support\Facades\Artisan;

class SistemaController extends Controller
{
    public function index()
    {
        $info = [
            'php' => PHP_VERSION,
            'laravel' => app()->version(),
            'base_datos' => config('database.connections.mysql.database'),
            'host' => config('database.connections.mysql.host').':'.config('database.connections.mysql.port'),
            'entorno' => app()->environment(),
        ];

        $conteos = [
            'Usuarios' => User::count(),
            'Habitaciones' => Habitacion::count(),
            'Huéspedes' => Huesped::count(),
            'Reservas' => Reserva::count(),
            'Facturas' => Factura::count(),
        ];

        $backups = Backup::with('usuario')->latest()->paginate(8);

        return view('sistema.index', compact('info', 'conteos', 'backups'));
    }

    /** Genera y descarga un respaldo .sql completo (estructura + datos) usando PHP. */
    public function backup(DatabaseBackupService $service)
    {
        $registro = $service->generate(auth()->user());
        return response()->download(storage_path($registro->ruta), $registro->nombre, ['Content-Type' => 'application/sql']);
    }

    public function descargarBackup(Backup $backup)
    {
        abort_unless(is_file(storage_path($backup->ruta)), 404);

        return response()->download(storage_path($backup->ruta), $backup->nombre, ['Content-Type' => 'application/sql']);
    }

    public function eliminarBackup(Backup $backup)
    {
        $ruta = storage_path($backup->ruta);
        if (is_file($ruta)) {
            unlink($ruta);
        }
        $backup->delete();

        return back()->with('ok', 'Respaldo eliminado correctamente.');
    }


    public function limpiarCache()
    {
        Artisan::call('optimize:clear');
        return back()->with('ok', 'Caché del sistema limpiada correctamente.');
    }
}
