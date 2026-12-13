<?php

namespace App\Console\Commands;

use App\Services\DatabaseBackupService;
use Illuminate\Console\Command;

class GenerateDatabaseBackup extends Command
{
    protected $signature = 'backup:database';
    protected $description = 'Genera y registra un respaldo completo de la base de datos';

    public function handle(DatabaseBackupService $service): int
    {
        $backup = $service->generate();
        $this->info("Respaldo generado: {$backup->nombre} ({$backup->tamano_legible})");

        return self::SUCCESS;
    }
}
