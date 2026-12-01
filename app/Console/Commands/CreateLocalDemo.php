<?php

namespace App\Console\Commands;

use App\Modules\Clientes\Models\Cliente;
use App\Modules\Seguridad\Models\Persona;
use App\Modules\Seguridad\Models\Rol;
use App\Modules\Seguridad\Models\Usuario;
use App\Modules\Seguridad\Services\PasswordService;
use Database\Seeders\DemoTacnaSeeder;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

class CreateLocalDemo extends Command
{
    protected $signature = 'app:demo-setup';

    protected $description = 'Crear cuentas ficticias solo en una instalación local sin usuarios';

    public function handle(): int
    {
        $password = (string) config('local.demo_password');
        if (! app()->environment('local', 'testing') || strlen($password) < 16 || Usuario::exists()) {
            $this->error('Requiere entorno local/testing, clave local aleatoria y una instalación sin usuarios. No se sobrescriben cuentas.');

            return self::FAILURE;
        }
        DB::transaction(function () use ($password) {
            foreach (['GERENTE' => 'admin', 'COUNTER' => 'counter1', 'CONTABILIDAD' => 'contabilidad1', 'CLIENTE' => 'cliente_demo'] as $role => $username) {
                $person = Persona::create(['tipo_documento' => 'PASAPORTE', 'numero_documento' => 'DEMO-'.$role, 'nombres' => 'Cuenta de demostración', 'apellidos' => $role, 'correo' => $username.'@example.invalid', 'activo' => true]);
                Usuario::create(['id_persona' => $person->id_persona, 'id_rol' => Rol::where('nombre', $role)->firstOrFail()->id_rol, 'nombre_usuario' => $username, 'password_hash' => app(PasswordService::class)->hash($password), 'activo' => true, 'fecha_creacion' => now()]);
                if ($role === 'CLIENTE') {
                    Cliente::create(['id_persona' => $person->id_persona, 'fecha_registro' => now(), 'tipo_cliente' => 'DIRECTO', 'activo' => true]);
                }
            }
            $person = Persona::create(['tipo_documento' => 'PASAPORTE', 'numero_documento' => 'DEMO-OTRO', 'nombres' => 'Otro cliente ficticio', 'apellidos' => 'Demostración', 'correo' => 'otro@example.invalid', 'activo' => true]);
            Cliente::create(['id_persona' => $person->id_persona, 'fecha_registro' => now(), 'tipo_cliente' => 'DIRECTO', 'activo' => true]);
            (new DemoTacnaSeeder)->run();
        });
        $this->info('Cuentas ficticias creadas: admin, counter1, contabilidad1, cliente_demo. La contraseña permanece únicamente en LOCAL_DEMO_PASSWORD.');

        return self::SUCCESS;
    }
}
