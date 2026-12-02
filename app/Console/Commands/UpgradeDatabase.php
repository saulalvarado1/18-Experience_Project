<?php

namespace App\Console\Commands;

use App\Support\DatabaseInstallation;
use Database\Seeders\WhatsAppSeeder;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Artisan;
use Throwable;

class UpgradeDatabase extends Command
{
    protected $signature = 'app:database-upgrade {--yes : Confirmar que se revisó el destino y existe respaldo}';

    protected $description = 'Aplicar únicamente cambios SQL incrementales idempotentes';

    public function handle(DatabaseInstallation $installation): int
    {
        if (! $this->option('yes')) {
            $this->error('Revise conexión y respaldo. Use --yes para autorizar la actualización incremental.');

            return self::FAILURE;
        }
        try {
            $installation->upgrade();
            if (class_exists(WhatsAppSeeder::class)) {
                Artisan::call('db:seed', ['--class' => 'WhatsAppSeeder', '--force' => true]);
            }
            if (! $installation->ready()) {
                $this->error('Actualización incompleta. No se habilita el arranque de la aplicación.');

                return self::FAILURE;
            }
        } catch (Throwable) {
            $this->error('Falló la actualización incremental; revise el esquema sin reimportar ni borrar datos.');

            return self::FAILURE;
        }
        $this->info('Actualización incremental completada; esquema verificado.');

        return self::SUCCESS;
    }
}
