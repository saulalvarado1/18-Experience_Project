<?php

namespace App\Support;

use Illuminate\Support\Facades\DB;
use RuntimeException;

class DatabaseInstallation
{
    public function ready(): bool
    {
        $ready = DB::selectOne(file_get_contents(database_path('schema/check-installation.sql')))->ready;
        if (! $ready) {
            return false;
        }
        if (is_file(database_path('sql/2026_11_30_whatsapp.sql'))) {
            return (bool) DB::selectOne("SELECT to_regclass('public.whatsapp_configuracion') IS NOT NULL AND to_regclass('public.whatsapp_plantilla') IS NOT NULL AND to_regclass('public.whatsapp_actividad') IS NOT NULL AS ready")->ready;
        }

        return true;
    }

    public function upgrade(): void
    {
        if (DB::getDriverName() !== 'pgsql' || ! DB::selectOne("SELECT to_regclass('public.usuario') IS NOT NULL AS present")->present) {
            throw new RuntimeException('El esquema base debe existir antes de la actualización incremental.');
        }
        // Lista explícita: nunca reimportar el snapshot ni corregir fechas históricas automáticamente.
        foreach (['2026_11_12_composicion_producto', '2026_11_12_devoluciones_pago', '2026_11_12_pasarela_online', '2026_11_26_asistente_ia_log', '2026_12_01_destinos_geolocalizacion', '2026_11_30_whatsapp'] as $name) {
            $path = database_path('sql/'.$name.'.sql');
            if (is_file($path)) {
                DB::unprepared(file_get_contents($path));
            }
        }
    }
}
