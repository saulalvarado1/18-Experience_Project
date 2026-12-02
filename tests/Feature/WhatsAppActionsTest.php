<?php

namespace Tests\Feature;

use App\Modules\Clientes\Models\Cliente;
use App\Modules\WhatsApp\Contracts\WhatsAppProviderInterface;
use App\Modules\WhatsApp\Models\WhatsAppActivityLog;
use App\Modules\WhatsApp\Models\WhatsAppTemplate;
use App\Modules\WhatsApp\Services\WhatsAppService;
use Illuminate\Support\Facades\Http;
use Tests\WhatsAppTestCase;

class WhatsAppActionsTest extends WhatsAppTestCase
{
    public function test_prueba_redirige_solo_al_numero_tecnico_y_no_expone_datos_reales_ni_plantillas_personalizadas(): void
    {
        Http::preventStrayRequests();
        $quote = $this->quoteFor();
        WhatsAppTemplate::where('codigo', 'cotizacion')->update(['contenido' => 'SECRETO_PERSONALIZADO {{nombre_cliente}}']);
        $user = $this->userFor('COUNTER');
        $preview = app(WhatsAppService::class)->prepare($user, 'cotizacion', 'cotizacion', $quote->id_cotizacion);
        $this->assertSame('51999999999', $preview['phone']);
        $this->assertStringStartsWith('[PRUEBA 18 EXPERIENCE]', $preview['message']);
        foreach (['NOMBRE_PRIVADO', $quote->codigo, 'SECRETO_PERSONALIZADO', '977777777'] as $private) {
            $this->assertStringNotContainsString($private, $preview['message']);
        }
        $this->actingAs($user)->get(route('whatsapp.preview', ['cotizacion', 'cotizacion', $quote->id_cotizacion]))->assertOk()->assertSee('Cliente de demostración')->assertDontSee('NOMBRE_PRIVADO')->assertHeader('Cache-Control', 'no-store, private');
        $this->assertSame('VIGENTE', $quote->fresh()->estado);
        $log = WhatsAppActivityLog::latest('id_actividad')->firstOrFail();
        $this->assertSame('********999', $log->destinatario);
        $this->assertTrue($log->modo_prueba);
        $this->assertSame('GENERADO', $log->accion);
        $this->assertArrayNotHasKey('message', $log->getAttributes());
        Http::assertNothingSent();
    }

    public function test_produccion_usa_cliente_internacional_sin_fallback_y_contexto_real_autorizado(): void
    {
        config(['whatsapp.test_mode' => false]);
        $quote = $this->quoteFor();
        $quote->cliente->persona->update(['telefono' => '+34 612 345 678']);
        $service = app(WhatsAppService::class);
        $preview = $service->prepare($this->userFor('COUNTER'), 'cotizacion', 'cotizacion', $quote->id_cotizacion);
        $this->assertSame('34612345678', $preview['phone']);
        $this->assertStringContainsString($quote->codigo, $preview['message']);
        $this->assertStringContainsString('NOMBRE_PRIVADO', $preview['message']);
        $this->assertStringContainsString('S/ '.number_format($quote->total, 2), $preview['message']);
        $quote->cliente->persona->update(['telefono' => 'invalido']);
        $this->expectException(\InvalidArgumentException::class);
        $service->prepare($this->userFor('COUNTER'), 'cotizacion', 'cotizacion', $quote->id_cotizacion);
    }

    public function test_copia_y_apertura_se_registran_sin_cambiar_estado_ni_confirmar_envio(): void
    {
        $quote = $this->quoteFor();
        $user = $this->userFor('COUNTER');
        $preview = app(WhatsAppService::class)->prepare($user, 'cotizacion', 'cotizacion', $quote->id_cotizacion);
        $url = route('whatsapp.action', ['cotizacion', 'cotizacion', $quote->id_cotizacion]);
        $this->actingAs($user)->postJson($url, ['accion' => 'copiar', 'fingerprint' => $preview['fingerprint']])->assertOk()->assertJson(['registrado' => true]);
        $this->assertSame('COPIADO', WhatsAppActivityLog::latest('id_actividad')->first()->accion);
        $this->post($url, ['accion' => 'abrir', 'fingerprint' => $preview['fingerprint'], 'url' => 'https://evil.example'])->assertRedirect($preview['url']);
        $this->assertSame('REDIRECCION_SOLICITADA', WhatsAppActivityLog::latest('id_actividad')->first()->accion);
        $this->assertSame('VIGENTE', $quote->fresh()->estado);
        $this->assertSame(0, $quote->pagos()->count());
    }

    public function test_revalida_estado_plantilla_y_fingerprint_antes_de_abrir(): void
    {
        $quote = $this->quoteFor();
        $user = $this->userFor('COUNTER');
        $preview = app(WhatsAppService::class)->prepare($user, 'cotizacion', 'cotizacion', $quote->id_cotizacion);
        $url = route('whatsapp.action', ['cotizacion', 'cotizacion', $quote->id_cotizacion]);
        $this->actingAs($user)->post($url, ['accion' => 'abrir', 'fingerprint' => str_repeat('a', 64)])->assertStatus(409);
        WhatsAppTemplate::where('codigo', 'cotizacion')->update(['activo' => false]);
        $this->post($url, ['accion' => 'abrir', 'fingerprint' => $preview['fingerprint']])->assertStatus(422);
        WhatsAppTemplate::where('codigo', 'cotizacion')->update(['activo' => true]);
        $quote->update(['estado' => 'CANCELADA']);
        $this->post($url, ['accion' => 'abrir', 'fingerprint' => $preview['fingerprint']])->assertStatus(422);
        $this->assertDatabaseMissing('whatsapp_actividad', ['accion' => 'REDIRECCION_SOLICITADA', 'id_entidad' => $quote->id_cotizacion]);
    }

    public function test_seguimiento_solo_para_cotizaciones_pendientes_no_vencidas(): void
    {
        $quote = $this->quoteFor();
        $url = route('whatsapp.preview', ['seguimiento', 'cotizacion', $quote->id_cotizacion]);
        $this->actingAs($this->userFor('COUNTER'))->get($url)->assertOk();
        $quote->update(['estado' => 'ACEPTADA']);
        $this->get($url)->assertStatus(422);
        $quote->update(['estado' => 'VIGENTE', 'vigencia_hasta' => now()->subSecond()]);
        $this->get($url)->assertStatus(422);
    }

    public function test_reserva_itinerario_recordatorio_y_opinion_respetan_estados_reales(): void
    {
        $res = $this->reservationFor();
        $this->actingAs($this->userFor('COUNTER'));
        foreach (['reserva', 'itinerario', 'voucher', 'recordatorio'] as $type) {
            $this->get(route('whatsapp.preview', [$type, 'reserva', $res->id_reserva]))->assertOk();
        }
        $this->get(route('whatsapp.preview', ['satisfaccion', 'reserva', $res->id_reserva]))->assertStatus(422);
        $res->detalles->first()->salida->update(['fecha' => now()->subDay()->toDateString()]);
        $this->get(route('whatsapp.preview', ['recordatorio', 'reserva', $res->id_reserva]))->assertStatus(422);
        $res->update(['estado' => 'COMPLETADA']);
        $this->get(route('whatsapp.preview', ['satisfaccion', 'reserva', $res->id_reserva]))->assertOk();
        $this->get(route('whatsapp.preview', ['reserva', 'reserva', $res->id_reserva]))->assertStatus(422);
        $res->update(['estado' => 'CANCELADA']);
        $this->get(route('whatsapp.preview', ['voucher', 'reserva', $res->id_reserva]))->assertStatus(422);
    }

    public function test_permiso_por_rol_idor_y_descarga_privada_del_boleto(): void
    {
        $client = $this->userFor('CLIENTE');
        $res = $this->reservationFor($client);
        $this->actingAs($this->userFor('CONTABILIDAD'))->get(route('whatsapp.preview', ['reserva', 'reserva', $res->id_reserva]))->assertForbidden();
        $this->actingAs($client)->get(route('whatsapp.preview', ['reserva', 'reserva', $res->id_reserva]))->assertForbidden();
        $this->get(route('whatsapp.preview', ['consulta_reserva', 'reserva', $res->id_reserva]))->assertOk();
        $this->get(route('whatsapp.document', $res->id_reserva))->assertForbidden();
        config(['whatsapp.test_mode' => false]);
        $this->get(route('whatsapp.document', $res->id_reserva))->assertOk()->assertHeader('Content-Type', 'application/pdf');
        $other = $this->reservationFor();
        if ($other->cotizacion->id_cliente === $res->cotizacion->id_cliente) {
            $other->cotizacion->update(['id_cliente' => Cliente::where('id_persona', '!=', $client->id_persona)->firstOrFail()->id_cliente]);
        }
        $this->get(route('whatsapp.document', $other->id_reserva))->assertForbidden();
        $this->get(route('whatsapp.preview', ['consulta_reserva', 'reserva', $other->id_reserva]))->assertForbidden();
        $this->actingAs($this->userFor('COUNTER'))->get(route('whatsapp.document', $res->id_reserva))->assertOk()->assertHeader('Content-Type', 'application/pdf');
    }

    public function test_diagnostico_es_ficticio_exclusivo_del_gerente_y_preserva_unicode(): void
    {
        $this->actingAs($this->userFor('COUNTER'))->get(route('whatsapp.preview', 'diagnostico'))->assertForbidden();
        $this->actingAs($this->userFor('GERENTE'))->get(route('whatsapp.preview', 'diagnostico'))->assertOk()
            ->assertSee('Coinciden exactamente')->assertSee('áéíóú ñ Ñ ¿ ¡')->assertSee('👋')
            ->assertSee('https://api.whatsapp.com/send')->assertSee('U+FFFD: Ninguno')
            ->assertSee('Saltos de línea: 13')->assertDontSee('51999999999');
        config(['whatsapp.test_mode' => false]);
        $this->get(route('whatsapp.preview', 'diagnostico'))->assertStatus(422);
    }

    public function test_location_oficial_conserva_el_mensaje_y_no_acepta_destino_del_navegador(): void
    {
        Http::preventStrayRequests();
        $user = $this->userFor('GERENTE');
        $preview = app(WhatsAppService::class)->prepare($user, 'diagnostico', null, null);
        $response = $this->actingAs($user)->post(route('whatsapp.action', 'diagnostico'), [
            'accion' => 'abrir', 'fingerprint' => $preview['fingerprint'], 'url' => 'https://evil.example',
        ])->assertStatus(302)->assertHeader('Referrer-Policy', 'no-referrer')->assertHeader('Cache-Control', 'no-store, private');
        $location = $response->headers->get('Location');
        $this->assertStringStartsWith('https://api.whatsapp.com/send?phone=51999999999&text=', $location);
        parse_str(parse_url($location, PHP_URL_QUERY), $parameters);
        $this->assertSame(['phone' => '51999999999', 'text' => $preview['message']], $parameters);
        $this->assertStringNotContainsString('%25F0', $location);
        $this->assertStringNotContainsString("\u{FFFD}", $parameters['text']);
        $log = WhatsAppActivityLog::latest('id_actividad')->firstOrFail();
        $this->assertSame('REDIRECCION_SOLICITADA', $log->accion);
        $this->assertSame('********999', $log->destinatario);
        $this->assertSame('REGISTRADO', $log->resultado);
        $this->assertArrayNotHasKey('url', $log->getAttributes());
        Http::assertNothingSent();
    }

    public function test_proveedor_no_autorizado_se_bloquea_antes_de_auditar_redireccion(): void
    {
        $this->mock(WhatsAppProviderInterface::class, function ($mock) {
            $mock->shouldReceive('link')->once()->andReturn('https://evil.example/?phone=51999999999&text=Hola');
        });
        $this->actingAs($this->userFor('GERENTE'))->post(route('whatsapp.action', 'diagnostico'), [
            'accion' => 'abrir', 'fingerprint' => str_repeat('a', 64),
        ])->assertStatus(422)->assertHeaderMissing('Location');
        $this->assertDatabaseMissing('whatsapp_actividad', ['accion' => 'REDIRECCION_SOLICITADA']);
        $this->assertSame('FALLO_GENERACION', WhatsAppActivityLog::latest('id_actividad')->firstOrFail()->accion);
    }

    public function test_rutas_requieren_sesion_csrf_y_destinos_conocidos(): void
    {
        $this->get(route('whatsapp.preview', 'atencion'))->assertRedirect(route('login'));
        $user = $this->userFor('COUNTER');
        $this->actingAs($user)->get(route('whatsapp.preview', ['cotizacion', 'reserva', 1]))->assertNotFound();
        $this->get(route('whatsapp.preview', 'desconocida'))->assertNotFound();
        $this->app->instance('env', 'production');
        $this->post(route('whatsapp.action', 'atencion'), ['accion' => 'abrir', 'fingerprint' => str_repeat('a', 64)])->assertStatus(419);
        $this->post(route('whatsapp.action', 'atencion'), ['accion' => 'conversacion', 'fingerprint' => str_repeat('a', 64)])->assertStatus(419);
        $this->app->instance('env', 'testing');
    }

    public function test_apertura_sin_mensaje_es_firmada_revalida_permisos_y_audita_sin_envio(): void
    {
        Http::preventStrayRequests();
        $quote = $this->quoteFor();
        $user = $this->userFor('COUNTER');
        $preview = app(WhatsAppService::class)->prepare($user, 'cotizacion', 'cotizacion', $quote->id_cotizacion);
        $url = route('whatsapp.action', ['cotizacion', 'cotizacion', $quote->id_cotizacion]);
        $data = ['accion' => 'conversacion', 'fingerprint' => $preview['fingerprint'], 'url' => 'https://evil.example', 'phone' => '34612345678', 'text' => 'Texto no autorizado'];
        $this->actingAs($user)->get(route('whatsapp.preview', ['cotizacion', 'cotizacion', $quote->id_cotizacion]))
            ->assertOk()->assertSee('Abrir conversación sin mensaje');
        $this->post($url, $data)->assertRedirect('https://api.whatsapp.com/send?phone=51999999999')
            ->assertHeader('Cache-Control', 'no-store, private')->assertHeader('Referrer-Policy', 'no-referrer');
        $log = WhatsAppActivityLog::latest('id_actividad')->firstOrFail();
        $this->assertSame('REDIRECCION_SOLICITADA', $log->accion);
        $this->assertSame('********999', $log->destinatario);
        $this->assertSame('VIGENTE', $quote->fresh()->estado);
        $this->post($url, array_merge($data, ['fingerprint' => str_repeat('a', 64)]))->assertStatus(409);
        $quote->update(['estado' => 'CANCELADA']);
        $this->post($url, $data)->assertStatus(422);
        $quote->update(['estado' => 'VIGENTE']);
        $this->actingAs($this->userFor('CONTABILIDAD'))->post($url, $data)->assertForbidden();
        Http::assertNothingSent();
    }

    public function test_apertura_publica_sin_mensaje_solo_usa_destino_tecnico(): void
    {
        $preview = app(WhatsAppService::class)->prepare(null, 'atencion', null, null);
        $this->post(route('whatsapp.public.action'), ['accion' => 'conversacion', 'fingerprint' => $preview['fingerprint']])
            ->assertRedirect('https://api.whatsapp.com/send?phone=51999999999');
        $this->assertDatabaseHas('whatsapp_actividad', ['rol' => 'VISITANTE', 'accion' => 'REDIRECCION_SOLICITADA', 'destinatario' => '********999']);
    }

    public function test_bloquea_conversacion_de_proveedor_con_destino_diferente(): void
    {
        $this->mock(WhatsAppProviderInterface::class, function ($mock) {
            $mock->shouldReceive('link')->once()->andReturnUsing(fn ($phone, $message) => 'https://api.whatsapp.com/send?phone='.$phone.'&text='.rawurlencode($message));
            $mock->shouldReceive('conversation')->once()->andReturn('https://api.whatsapp.com/send?phone=34612345678');
        });
        $this->actingAs($this->userFor('GERENTE'))->post(route('whatsapp.action', 'diagnostico'), [
            'accion' => 'conversacion', 'fingerprint' => str_repeat('a', 64),
        ])->assertStatus(422)->assertHeaderMissing('Location');
        $this->assertDatabaseMissing('whatsapp_actividad', ['accion' => 'REDIRECCION_SOLICITADA']);
    }
}
