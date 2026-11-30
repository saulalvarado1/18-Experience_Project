<?php

namespace Tests\Feature;

use App\Modules\Catalogo\Models\ProductoTuristico;
use App\Modules\Clientes\Models\Cliente;
use App\Modules\Ventas\Models\Cotizacion;
use App\Modules\WhatsApp\Models\WhatsAppActivityLog;
use App\Modules\WhatsApp\Models\WhatsAppTemplate;
use App\Modules\WhatsApp\Services\WhatsAppService;
use Tests\WhatsAppTestCase;

class WhatsAppPortalTest extends WhatsAppTestCase
{
    public function test_visitante_dispone_de_atencion_publica_sin_acceso_a_datos_comerciales(): void
    {
        $this->get('/login')->assertOk()->assertSee('Atención por WhatsApp')->assertSee('hora de Perú')->assertSee('aria-label="Atención por WhatsApp', false);
        $this->get(route('whatsapp.public'))->assertOk()->assertSee('[PRUEBA 18 EXPERIENCE]')->assertSee(route('whatsapp.public.action'))->assertDontSee('Cerrar sesión');
        $log = WhatsAppActivityLog::latest('id_actividad')->firstOrFail();
        $this->assertNull($log->id_usuario);
        $this->assertSame('VISITANTE', $log->rol);
        $preview = app(WhatsAppService::class)->prepare(null, 'atencion', null, null);
        $this->post(route('whatsapp.public.action'), ['accion' => 'abrir', 'fingerprint' => $preview['fingerprint'], 'id_cotizacion' => 1])->assertRedirect($preview['url']);
        $this->get(route('whatsapp.preview', ['cotizacion', 'cotizacion', 1]))->assertRedirect(route('login'));
    }

    public function test_portal_incluye_botones_contextuales_en_catalogo_detalle_cotizaciones_pagos_y_reservas(): void
    {
        $user = $this->userFor('CLIENTE');
        $res = $this->reservationFor($user);
        $product = $res->detalles->first()->producto;
        $this->actingAs($user)->get('/mi-portal')->assertOk()->assertSee('Atención por WhatsApp');
        $this->get('/mi-portal/tours')->assertOk()->assertSee(route('whatsapp.preview', ['consulta_paquete', 'producto', $product->id_producto]))->assertSee(route('whatsapp.preview', ['solicitar_cotizacion', 'producto', $product->id_producto]))->assertSee('detalleWhatsApp');
        $this->get('/mi-portal/cotizaciones')->assertOk()->assertSee(route('whatsapp.preview', ['consulta_cotizacion', 'cotizacion', $res->id_cotizacion]))->assertSee(route('whatsapp.preview', ['consulta_pago', 'cotizacion', $res->id_cotizacion]));
        $this->get('/mi-portal/reservas')->assertOk()->assertSee(route('whatsapp.preview', ['consulta_reserva', 'reserva', $res->id_reserva]))->assertSee('Consultar boleto')->assertSee('Consultar itinerario');
        $this->get('/asistente-ia')->assertOk()->assertDontSee('class="btn btn-success wa-floating"', false);
    }

    public function test_cliente_solo_consulta_documentos_propios_y_destino_es_el_numero_comercial(): void
    {
        config(['whatsapp.test_mode' => false]);
        $user = $this->userFor('CLIENTE');
        $res = $this->reservationFor($user);
        $preview = app(WhatsAppService::class)->prepare($user, 'consulta_cotizacion', 'cotizacion', $res->id_cotizacion);
        $this->assertSame('51988888888', $preview['phone']);
        $this->assertStringContainsString($res->cotizacion->codigo, $preview['message']);
        $this->assertStringNotContainsString('NOMBRE_PRIVADO', $preview['message']);
        $other = $this->quoteFor();
        $other->update(['id_cliente' => Cliente::where('id_persona', '!=', $user->id_persona)->firstOrFail()->id_cliente]);
        foreach (['consulta_cotizacion', 'consulta_pago'] as $type) {
            $this->actingAs($user)->get(route('whatsapp.preview', [$type, 'cotizacion', $other->id_cotizacion]))->assertForbidden();
        }
    }

    public function test_consulta_y_solicitud_de_paquete_respetan_actividad_y_no_crean_cotizaciones(): void
    {
        config(['whatsapp.test_mode' => false]);
        $product = ProductoTuristico::where('activo', true)->firstOrFail();
        $before = Cotizacion::count();
        $this->actingAs($this->userFor('CLIENTE'));
        foreach (['consulta_paquete', 'solicitar_cotizacion'] as $type) {
            $this->get(route('whatsapp.preview', [$type, 'producto', $product->id_producto]))->assertOk()->assertSee($product->nombre);
        }
        $this->assertSame($before, Cotizacion::count());
        $product->update(['activo' => false]);
        $this->get(route('whatsapp.preview', ['consulta_paquete', 'producto', $product->id_producto]))->assertStatus(422);
    }

    public function test_desactivacion_y_plantilla_inactiva_ocultan_acciones_y_bloquean_generacion(): void
    {
        $this->actingAs($this->userFor('CLIENTE'));
        WhatsAppTemplate::where('codigo', 'consulta_paquete')->update(['activo' => false]);
        $this->get('/mi-portal/tours')->assertOk()->assertDontSee('id="detalleWhatsApp"', false);
        config(['whatsapp.enabled' => false]);
        $this->get('/mi-portal')->assertOk()->assertDontSee('class="btn btn-success wa-floating"', false);
        $this->get('/mi-portal/tours')->assertOk()->assertDontSee('Cotizar por WhatsApp');
        $this->get(route('whatsapp.public'))->assertStatus(422);
    }

    public function test_vista_previa_escapa_contenido_contextual_y_limita_peticion_publica(): void
    {
        config(['whatsapp.test_mode' => false]);
        $product = ProductoTuristico::where('activo', true)->firstOrFail();
        $product->update(['nombre' => '<img src=x onerror=alert(1)>']);
        $this->actingAs($this->userFor('CLIENTE'))->get(route('whatsapp.preview', ['consulta_paquete', 'producto', $product->id_producto]))->assertOk()->assertSee('&lt;img src=x onerror=alert(1)&gt;', false)->assertDontSee('<img src=x onerror=alert(1)>', false);
        auth()->forgetGuards();
        for ($i = 0; $i < 15; $i++) {
            $this->get(route('whatsapp.public'))->assertOk();
        }
        $this->get(route('whatsapp.public'))->assertStatus(429);
    }
}
