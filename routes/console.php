<?php

\Illuminate\Support\Facades\Artisan::command('whatsapp:install', function () {
    if (\Illuminate\Support\Facades\DB::getDriverName() !== 'pgsql') {
        $this->error('La instalación requiere PostgreSQL.');
        return 1;
    }
    \Illuminate\Support\Facades\DB::unprepared(file_get_contents(database_path('sql/2026_11_30_whatsapp.sql')));
    $this->call('db:seed', ['--class' => \Database\Seeders\WhatsAppSeeder::class, '--force' => true]);
    $this->info('WhatsApp instalado sin sobrescribir configuraciones existentes.');
})->purpose('Instalar incrementalmente las tablas y plantillas de WhatsApp');

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');
