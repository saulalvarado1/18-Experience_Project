<?php

namespace Tests\Feature;

use App\Modules\Finanzas\Models\Pago;
use App\Modules\WhatsApp\Services\WhatsAppService;
use Tests\WhatsAppTestCase;

class WhatsAppAccountingTest extends WhatsAppTestCase
{
    private function payment(string $state = 'VALIDADO'): Pago
    {
        $quote = $this->quoteFor();
        $quote->update(['estado' => 'ACEPTADA', 'total' => 300]);

        return Pago::create(['id_cotizacion' => $quote->id_cotizacion, 'id_metodo_pago' => 2, 'id_usuario_registro' => $this->userFor('COUNTER')->id_usuario,
            'id_usuario_validacion' => $state === 'VALIDADO' ? $this->userFor('CONTABILIDAD')->id_usuario : null,
            'fecha_pago' => now(), 'fecha_validacion' => $state === 'VALIDADO' ? now() : null, 'moneda' => 'PEN', 'monto_base' => 150, 'recargo' => 0, 'monto_total_pagado' => 150,
            'estado' => $state, 'monto_base_devuelto' => 25, 'monto_devuelto' => 25, 'numero_operacion' => 'OPERACION_PRIVADA', 'ruta_comprobante' => 'privado/comprobante.pdf', 'observacion' => 'OBSERVACION_PRIVADA']);
    }

    public function test_saldo_y_abonado_reutilizan_calculo_neto_de_devoluciones_sin_datos_privados(): void
    {
        config(['whatsapp.test_mode' => false]);
        $payment = $this->payment();
        $preview = app(WhatsAppService::class)->prepare($this->userFor('CONTABILIDAD'), 'pago_pendiente', 'cotizacion', $payment->id_cotizacion);
        $this->assertStringContainsString('Total: S/ 300.00', $preview['message']);
        $this->assertStringContainsString('Abonado: S/ 125.00', $preview['message']);
        $this->assertStringContainsString('Saldo pendiente: S/ 175.00', $preview['message']);
        $this->assertSame('51977777777', $preview['phone']);
        foreach (['OPERACION_PRIVADA', 'OBSERVACION_PRIVADA', 'privado/comprobante.pdf', $payment->cotizacion->cliente->persona->numero_documento] as $secret) {
            $this->assertStringNotContainsString($secret, $preview['url']);
        }
        $this->assertSame('VALIDADO', $payment->fresh()->estado);
    }

    public function test_confirmacion_solo_por_contabilidad_o_gerente_y_pago_validado_no_devuelto(): void
    {
        $payment = $this->payment('PENDIENTE_VALIDACION');
        $url = route('whatsapp.preview', ['pago_confirmado', 'pago', $payment->id_pago]);
        $this->actingAs($this->userFor('COUNTER'))->get($url)->assertForbidden();
        $this->actingAs($this->userFor('CONTABILIDAD'))->get($url)->assertStatus(422);
        $payment->update(['estado' => 'VALIDADO']);
        $this->get($url)->assertOk();
        $this->actingAs($this->userFor('GERENTE'))->get($url)->assertOk();
        $payment->update(['monto_base_devuelto' => 150]);
        $this->get($url)->assertStatus(422);
        $payment->update(['estado' => 'RECHAZADO']);
        $this->get($url)->assertStatus(422);
        $this->actingAs($this->userFor('CLIENTE'))->get($url)->assertForbidden();
    }

    public function test_pago_registrado_no_se_presenta_como_validado_y_regularizacion_requiere_saldo(): void
    {
        $payment = $this->payment('PENDIENTE_VALIDACION');
        $this->actingAs($this->userFor('COUNTER'))->get(route('whatsapp.preview', ['pago_registrado', 'pago', $payment->id_pago]))->assertOk()->assertSee('pendiente de validación contable')->assertDontSee('ha sido validado correctamente');
        $url = route('whatsapp.preview', ['regularizacion', 'cotizacion', $payment->id_cotizacion]);
        $this->actingAs($this->userFor('CONTABILIDAD'))->get($url)->assertOk();
        $payment->update(['estado' => 'VALIDADO', 'monto_base' => 325]);
        $this->get($url)->assertStatus(422);
        $this->get(route('whatsapp.preview', ['pago_registrado', 'pago', $payment->id_pago]))->assertStatus(422);
    }

    public function test_no_comunica_pagos_de_cotizacion_o_reserva_canceladas(): void
    {
        $res = $this->reservationFor();
        $res->update(['estado' => 'CANCELADA']);
        $url = route('whatsapp.preview', ['pago_pendiente', 'cotizacion', $res->id_cotizacion]);
        $this->actingAs($this->userFor('CONTABILIDAD'))->get($url)->assertStatus(422);
        $res->update(['estado' => 'CONFIRMADA']);
        $res->cotizacion->update(['estado' => 'CANCELADA']);
        $this->get($url)->assertStatus(422);
    }

    public function test_panel_financiero_incluye_acciones_segun_rol_y_selector_de_saldos(): void
    {
        $payment = $this->payment();
        $this->actingAs($this->userFor('CONTABILIDAD'))->get('/pagos')->assertOk()->assertSee('Comunicar saldo por WhatsApp')->assertSee(route('whatsapp.preview', ['pago_confirmado', 'pago', $payment->id_pago]));
        $this->actingAs($this->userFor('COUNTER'))->get('/pagos')->assertOk()->assertDontSee(route('whatsapp.preview', ['pago_confirmado', 'pago', $payment->id_pago]));
        $this->get(route('whatsapp.balance', ['id_cotizacion' => $payment->id_cotizacion, 'tipo' => 'pago_pendiente']))->assertRedirect(route('whatsapp.preview', ['pago_pendiente', 'cotizacion', $payment->id_cotizacion]));
    }
}
