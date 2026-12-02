<?php

namespace App\Support;

use Illuminate\Support\Facades\DB;
use RuntimeException;

class DatabaseInstallation
{
    private const OPTIONAL_SCHEMAS = [
        '2026_11_30_comprobantes_pago' => ['pago_comprobante'],
        '2026_11_30_lista_espera_salida' => ['lista_espera_salida'],
        '2026_11_30_reprogramaciones_salida' => ['reprogramacion_salida', 'aviso_reprogramacion'],
        '2026_11_30_asistencia_salida' => ['asistencia_pasajero', 'abordaje_salida'],
        '2026_11_30_whatsapp' => ['whatsapp_configuracion', 'whatsapp_plantilla', 'whatsapp_actividad'],
    ];

    public function ready(): bool
    {
        $ready = DB::selectOne(file_get_contents(database_path('schema/check-installation.sql')))->ready;
        if (! $ready) {
            return false;
        }
        foreach (self::OPTIONAL_SCHEMAS as $script => $tables) {
            if (! is_file(database_path('sql/'.$script.'.sql'))) {
                continue;
            }
            foreach ($tables as $table) {
                if (! DB::selectOne('SELECT to_regclass(?) IS NOT NULL AS ready', ['public.'.$table])->ready) {
                    return false;
                }
            }
        }

        return true;
    }

    public function upgrade(): void
    {
        if (DB::getDriverName() !== 'pgsql' || ! DB::selectOne("SELECT to_regclass('public.usuario') IS NOT NULL AS present")->present) {
            throw new RuntimeException('El esquema base debe existir antes de la actualización incremental.');
        }
        // Lista explícita: nunca reimportar el snapshot ni corregir fechas históricas automáticamente.
        DB::transaction(function () {
            $scripts = array_merge(['2026_11_12_composicion_producto', '2026_11_12_devoluciones_pago', '2026_11_12_pasarela_online', '2026_11_26_asistente_ia_log', '2026_12_02_destinos_geolocalizacion_estructura'], array_keys(self::OPTIONAL_SCHEMAS));
            foreach ($scripts as $name) {
                $path = database_path('sql/'.$name.'.sql');
                if (is_file($path)) {
                    // Los scripts permitidos también se ejecutan con psql. Sus delimitadores
                    // externos no deben confirmar prematuramente esta transacción de Laravel.
                    $sql = preg_replace('/^\h*(?:BEGIN|COMMIT);\h*\r?$/mi', '', file_get_contents($path));
                    DB::unprepared($sql);
                }
            }
        });
    }
}
