<?php

namespace Tests\Feature;

use App\Modules\WhatsApp\Services\WhatsAppService;
use Illuminate\Auth\Access\AuthorizationException;
use Tests\WhatsAppTestCase;

class WhatsAppOperationalTest extends WhatsAppTestCase
{
    public function test_aviso_operativo_en_pruebas_ignora_datos_y_edicion_reales(): void
    {
        $reservation = $this->reservationFor();
        $preview = app(WhatsAppService::class)->prepareOperational($this->userFor('COUNTER'), $reservation, 'DATOS_PRIVADOS 👋');
        $this->assertSame('51999999999', $preview['phone']);
        $this->assertTrue($preview['test']);
        $this->assertStringStartsWith('[PRUEBA 18 EXPERIENCE]', $preview['message']);
        $this->assertStringContainsString('RES-DEMO', $preview['message']);
        $this->assertStringNotContainsString('DATOS_PRIVADOS', $preview['message']);
        $this->assertStringNotContainsString($reservation->codigo, $preview['message']);
    }

    public function test_aviso_operativo_conserva_edicion_unicode_y_numero_autorizado(): void
    {
        config(['whatsapp.test_mode' => false]);
        $reservation = $this->reservationFor();
        $message = "Horario actualizado 👩🏽‍💻\n¿Confirmas? ✅ ñ";
        $preview = app(WhatsAppService::class)->prepareOperational($this->userFor('COUNTER'), $reservation, $message);
        $this->assertSame($message, $preview['message']);
        $this->assertSame('51977777777', $preview['phone']);
        $this->assertSame('CONFIRMADA', $reservation->fresh()->estado);
    }

    public function test_aviso_operativo_rechaza_rol_sin_permiso(): void
    {
        $reservation = $this->reservationFor();
        $this->expectException(AuthorizationException::class);
        app(WhatsAppService::class)->prepareOperational($this->userFor('CONTABILIDAD'), $reservation, 'Hola');
    }

    public function test_aviso_operativo_rechaza_reserva_cancelada(): void
    {
        $reservation = $this->reservationFor();
        $reservation->update(['estado' => 'CANCELADA']);
        $this->expectException(\InvalidArgumentException::class);
        app(WhatsAppService::class)->prepareOperational($this->userFor('COUNTER'), $reservation, 'Hola');
    }
}
