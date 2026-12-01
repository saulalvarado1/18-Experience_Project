<?php

namespace Tests\Feature;

use App\Support\DatabaseInstallation;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class DatabaseInstallationTest extends TestCase
{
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
}
