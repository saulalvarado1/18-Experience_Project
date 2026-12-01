<?php

namespace App\Console\Commands;

use App\Support\DatabaseInstallation;
use Illuminate\Console\Command;
use Throwable;

class CheckDatabase extends Command
{
    protected $signature = 'app:database-check';

    protected $description = 'Comprobar conexión, tablas, vistas y columnas de la instalación';

    public function handle(DatabaseInstallation $installation): int
    {
        try {
            if ($installation->ready()) {
                $this->info('Conexión y esquema de aplicación completos.');

                return self::SUCCESS;
            }
        } catch (Throwable) {
            // No imprimir DSN, parámetros de conexión ni consultas con datos privados.
        }
        $this->error('Base no disponible o esquema incompleto. Revise la instalación y ejecute la actualización autorizada.');

        return self::FAILURE;
    }
}
