<?php

namespace App\Services;

use App\Models\Backup;
use App\Models\User;
use Illuminate\Support\Facades\DB;

class DatabaseBackupService
{
    public function generate(?User $user = null): Backup
    {
        $database = config('database.connections.mysql.database');
        $nombre = 'backup_'.$database.'_'.now()->format('Ymd_His').'.sql';
        $directorio = storage_path('app/backups');
        if (! is_dir($directorio)) {
            mkdir($directorio, 0755, true);
        }
        $ruta = $directorio.DIRECTORY_SEPARATOR.$nombre;
        $archivo = fopen($ruta, 'wb');
        $escribir = static fn (string $contenido): int => fwrite($archivo, $contenido);
        $escribir("-- Respaldo de la base de datos `{$database}`\n");
        $escribir('-- Generado: '.now()->toDateTimeString()."\n");
        $escribir("SET FOREIGN_KEY_CHECKS=0;\n\n");

        $pdo = DB::getPdo();
        foreach (array_map('current', DB::select('SHOW TABLES')) as $tabla) {
            $create = DB::select("SHOW CREATE TABLE `{$tabla}`")[0];
            $createSql = $create->{'Create Table'} ?? array_values((array) $create)[1];
            $escribir("DROP TABLE IF EXISTS `{$tabla}`;\n".$createSql.";\n\n");
            foreach (DB::table($tabla)->cursor() as $fila) {
                $columnas = array_keys((array) $fila);
                $valores = array_map(fn ($valor) => $valor === null ? 'NULL' : $pdo->quote((string) $valor), array_values((array) $fila));
                $escribir("INSERT INTO `{$tabla}` (`".implode('`,`', $columnas)."`) VALUES (".implode(',', $valores).");\n");
            }
            $escribir("\n");
        }
        $escribir("SET FOREIGN_KEY_CHECKS=1;\n");
        fclose($archivo);

        return Backup::create([
            'empresa_id' => $user?->empresa_id,
            'user_id' => $user?->id,
            'nombre' => $nombre,
            'ruta' => 'app/backups/'.$nombre,
            'tamano' => filesize($ruta),
            'estado' => 'completo',
        ]);
    }
}
