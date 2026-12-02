<?php

namespace Tests\Feature;

use App\Support\DatabaseInstallation;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class DatabaseInstallationTest extends TestCase
{
    public static function optionalSchemas(): array
    {
        return [
            ['2026_11_30_comprobantes_pago', ['pago_comprobante']],
            ['2026_11_30_lista_espera_salida', ['lista_espera_salida']],
            ['2026_11_30_reprogramaciones_salida', ['reprogramacion_salida', 'aviso_reprogramacion']],
            ['2026_11_30_asistencia_salida', ['asistencia_pasajero', 'abordaje_salida']],
            ['2026_11_30_whatsapp', ['whatsapp_configuracion', 'whatsapp_plantilla', 'whatsapp_actividad']],
        ];
    }

    #[DataProvider('optionalSchemas')]
    public function test_cada_incremento_presente_requiere_todas_sus_tablas(string $script, array $tables): void
    {
        $this->withTemporaryDatabasePath([$script => '-- Marcador de incremento instalado.'], function () use ($tables) {
            DB::beginTransaction();
            try {
                foreach ($tables as $table) {
                    DB::statement('CREATE TABLE IF NOT EXISTS "'.$table.'" (id integer)');
                }
                $this->assertTrue(app(DatabaseInstallation::class)->ready());
                foreach ($tables as $table) {
                    DB::statement('ALTER TABLE "'.$table.'" RENAME TO "'.$table.'_comprobacion"');
                    $this->assertFalse(app(DatabaseInstallation::class)->ready(), $table);
                    DB::statement('ALTER TABLE "'.$table.'_comprobacion" RENAME TO "'.$table.'"');
                }
                $this->assertTrue(app(DatabaseInstallation::class)->ready());
            } finally {
                DB::rollBack();
            }
        });
    }

    public function test_un_incremento_fallido_revierte_los_anteriores(): void
    {
        $this->withTemporaryDatabasePath([
            '2026_11_30_comprobantes_pago' => "-- Script también ejecutable por psql.\nBEGIN;\nCREATE TABLE cierre_incremento_atomico (id integer);\nCOMMIT;\n",
            '2026_11_30_lista_espera_salida' => 'SENTENCIA_INVALIDA_DE_PRUEBA',
        ], function () {
            try {
                app(DatabaseInstallation::class)->upgrade();
                $this->fail('El incremento inválido debe fallar.');
            } catch (QueryException) {
                $this->assertNull(DB::selectOne("SELECT to_regclass('public.cierre_incremento_atomico') AS name")->name);
            }
        });
    }

    private function withTemporaryDatabasePath(array $scripts, callable $test): void
    {
        $original = database_path();
        $temporary = sys_get_temp_dir().'/18exp-incremental-'.bin2hex(random_bytes(8));
        mkdir($temporary.'/schema', 0700, true);
        mkdir($temporary.'/sql', 0700, true);
        copy($original.'/schema/check-installation.sql', $temporary.'/schema/check-installation.sql');
        foreach ($scripts as $name => $sql) {
            file_put_contents($temporary.'/sql/'.$name.'.sql', $sql);
        }
        app()->useDatabasePath($temporary);
        try {
            $test();
        } finally {
            app()->useDatabasePath($original);
            foreach (array_keys($scripts) as $name) {
                unlink($temporary.'/sql/'.$name.'.sql');
            }
            unlink($temporary.'/schema/check-installation.sql');
            rmdir($temporary.'/schema');
            rmdir($temporary.'/sql');
            rmdir($temporary);
        }
    }

    public function test_el_entorno_de_pruebas_aisla_cache_sesion_correo_y_cola(): void
    {
        $this->assertTrue(app()->environment('testing'));
        $this->assertSame('array', config('cache.default'));
        $this->assertSame('array', config('session.driver'));
        $this->assertSame('array', config('mail.default'));
        $this->assertSame('sync', config('queue.default'));
    }

    public function test_reconoce_un_esquema_completo_y_la_comprobacion_termina_correctamente(): void
    {
        $this->assertTrue(app(DatabaseInstallation::class)->ready());
        $this->assertSame(0, Artisan::call('app:database-check'));
    }

    public function test_rechaza_un_esquema_incompleto_aunque_postgresql_acepte_conexiones(): void
    {
        DB::beginTransaction();
        try {
            DB::statement('ALTER TABLE public.destino RENAME TO destino_comprobacion_temporal');
            $this->assertSame(1, (int) DB::selectOne('SELECT 1 AS value')->value);
            $this->assertFalse(app(DatabaseInstallation::class)->ready());
            $this->assertSame(1, Artisan::call('app:database-check'));
        } finally {
            DB::rollBack();
        }
        $this->assertTrue(app(DatabaseInstallation::class)->ready());
    }

    public function test_un_fallo_de_conexion_no_imprime_la_credencial(): void
    {
        $previous = config('database.connections.pgsql');
        try {
            config(['database.connections.pgsql.port' => 1, 'database.connections.pgsql.password' => 'credencial-ficticia-no-publicable']);
            DB::purge('pgsql');
            $this->assertSame(1, Artisan::call('app:database-check'));
            $this->assertStringNotContainsString('credencial-ficticia-no-publicable', Artisan::output());
        } finally {
            config(['database.connections.pgsql' => $previous]);
            DB::purge('pgsql');
        }
    }

    public function test_la_actualizacion_incremental_requiere_confirmar_destino_y_respaldo(): void
    {
        $before = DB::table('auditoria')->count();
        $this->assertSame(1, Artisan::call('app:database-upgrade'));
        $this->assertSame($before, DB::table('auditoria')->count());
    }

    public function test_actualizacion_conserva_geolocalizacion_vacia_y_personalizada(): void
    {
        DB::beginTransaction();
        try {
            $id = DB::table('destino')->orderBy('id_destino')->value('id_destino');
            DB::table('destino')->where('id_destino', $id)->update(['latitud' => null, 'longitud' => -70.123456, 'radio_zona_m' => 1733]);
            $before = (array) DB::table('destino')->where('id_destino', $id)->first();
            app(DatabaseInstallation::class)->upgrade();
            $this->assertSame($before, (array) DB::table('destino')->where('id_destino', $id)->first());
            app(DatabaseInstallation::class)->upgrade();
            $this->assertSame($before, (array) DB::table('destino')->where('id_destino', $id)->first());
        } finally {
            DB::rollBack();
        }
    }
}
