<?php

namespace Tests\Feature;

use Illuminate\Support\Facades\Schema;
use RuntimeException;
use Tests\TestCase;

class WhatsAppDisabledTest extends TestCase
{
    public function test_login_funciona_con_whatsapp_apagado_y_base_no_disponible(): void
    {
        config(['whatsapp.enabled' => false]);
        Schema::shouldReceive('hasTable')->andThrow(new RuntimeException('Base de datos no disponible.'));

        $this->get(route('login'))->assertOk()->assertSee('Iniciar sesión')->assertDontSee('Atención por WhatsApp');
    }
}
