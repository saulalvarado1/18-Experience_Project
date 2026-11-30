<?php

namespace Tests;

use App\Modules\Seguridad\Models\Usuario;
use App\Modules\WhatsApp\Models\WhatsAppSetting;
use Database\Seeders\WhatsAppSeeder;
use Illuminate\Support\Facades\DB;

abstract class WhatsAppTestCase extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        DB::beginTransaction();
        config(['whatsapp.enabled' => true, 'whatsapp.test_mode' => true, 'whatsapp.test_number' => '51999999999', 'whatsapp.provider' => 'click_to_chat', 'whatsapp.cloud.enabled' => false]);
        (new WhatsAppSeeder)->run();
        WhatsAppSetting::findOrFail(1)->update(['activo' => true, 'numero_comercial' => '51988888888']);
    }

    protected function tearDown(): void
    {
        DB::rollBack();
        parent::tearDown();
    }

    protected function userFor(string $role): Usuario
    {
        return Usuario::whereHas('rol', fn ($q) => $q->where('nombre', $role))->firstOrFail();
    }
}
