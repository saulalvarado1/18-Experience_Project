<?php

namespace Tests\Feature;

use App\Modules\WhatsApp\Models\WhatsAppActivityLog;
use App\Modules\WhatsApp\Models\WhatsAppSetting;
use App\Modules\WhatsApp\Services\WhatsAppAudit;
use App\Modules\WhatsApp\Services\WhatsAppService;
use App\Modules\WhatsApp\Services\WhatsAppSettings;
use Illuminate\Auth\Access\AuthorizationException;
use Tests\WhatsAppTestCase;

class WhatsAppSecurityTest extends WhatsAppTestCase
{
    public function test_usuarios_y_roles_inactivos_no_administran_ni_consultan_historial(): void
    {
        $user = $this->userFor('GERENTE');
        $user->update(['activo' => false]);
        $this->actingAs($user)->get(route('whatsapp.settings'))->assertForbidden();
        $this->get(route('whatsapp.history'))->assertForbidden();
        $this->get(route('whatsapp.preview', 'atencion'))->assertForbidden();
        $user->update(['activo' => true]);
        $user->rol->update(['activo' => false]);
        $this->get(route('whatsapp.settings'))->assertForbidden();
        $this->get(route('whatsapp.history'))->assertForbidden();
    }

    public function test_produccion_no_reutiliza_numero_de_pruebas_y_bloquea_proveedor_no_autorizado(): void
    {
        $service = app(WhatsAppSettings::class);
        config(['whatsapp.test_mode' => false]);
        WhatsAppSetting::find(1)->update(['numero_comercial' => null]);
        config(['whatsapp.business_number' => null]);
        $this->assertFalse($service->available());
        WhatsAppSetting::find(1)->update(['numero_comercial' => '51999999999']);
        $this->assertFalse($service->available());
        WhatsAppSetting::find(1)->update(['numero_comercial' => '51988888888']);
        config(['whatsapp.provider' => 'no_autorizado']);
        $this->assertFalse($service->available());
        config(['whatsapp.provider' => 'click_to_chat']);
        $this->assertTrue($service->available());
    }

    public function test_historial_filtra_por_fecha_tipo_y_responsable_sin_exponer_otro_personal(): void
    {
        $counter = $this->userFor('COUNTER');
        $manager = $this->userFor('GERENTE');
        $audit = app(WhatsAppAudit::class);
        $audit->record($counter, 'GENERADO', 'cotizacion');
        $target = WhatsAppActivityLog::latest('id_actividad')->firstOrFail();
        $target->update(['fecha_hora' => '2026-10-15 10:00:00']);
        $audit->record($manager, 'GENERADO', 'cotizacion');
        $audit->record($counter, 'GENERADO', 'reserva');
        $filters = ['desde' => '2026-10-01', 'hasta' => '2026-10-31', 'tipo' => 'cotizacion', 'responsable' => $counter->id_usuario];
        $response = $this->actingAs($manager)->get(route('whatsapp.history', $filters))->assertOk();
        $this->assertSame([$target->id_actividad], $response->viewData('logs')->pluck('id_actividad')->all());
        $response = $this->actingAs($counter)->get(route('whatsapp.history', ['responsable' => $manager->id_usuario]))->assertOk();
        $this->assertCount(0, $response->viewData('logs'));
        $this->getJson(route('whatsapp.history', ['desde' => '2026-11-30', 'hasta' => '2026-01-01']))->assertUnprocessable()->assertJsonValidationErrors('hasta');
    }

    public function test_itinerario_y_recordatorio_conservan_contexto_de_salida_y_omiten_tramos_cancelados(): void
    {
        config(['whatsapp.test_mode' => false]);
        $res = $this->reservationFor();
        $detail = $res->detalles->first();
        $detail->producto->update(['itinerario' => '09:00 Reunión 👋 | 12:00 Regreso a Tacna']);
        $detail->salida->update(['hora' => '09:00:00']);
        $service = app(WhatsAppService::class);
        $user = $this->userFor('COUNTER');
        $itinerary = $service->prepare($user, 'itinerario', 'reserva', $res->id_reserva);
        $this->assertStringContainsString('09:00 Reunión 👋 | 12:00 Regreso a Tacna', $itinerary['message']);
        $reminder = $service->prepare($user, 'recordatorio', 'reserva', $res->id_reserva);
        $this->assertStringContainsString($detail->salida->fecha->format('d/m/Y'), $reminder['message']);
        $this->assertStringContainsString('09:00', $reminder['message']);
        $this->assertStringContainsString('Plaza de prueba', $reminder['message']);
        $detail->update(['estado' => 'CANCELADO']);
        $this->expectException(\InvalidArgumentException::class);
        $service->prepare($user, 'recordatorio', 'reserva', $res->id_reserva);
    }

    public function test_publico_tambien_requiere_csrf_y_no_puede_resolver_contextos_privados(): void
    {
        $this->app->instance('env', 'production');
        $this->post(route('whatsapp.public.action'), ['accion' => 'abrir', 'fingerprint' => str_repeat('a', 64)])->assertStatus(419);
        $this->app->instance('env', 'testing');
        $this->expectException(AuthorizationException::class);
        // Una identidad de cliente tampoco puede utilizar una acción comercial del personal.
        $res = $this->reservationFor($this->userFor('CLIENTE'));
        app(WhatsAppService::class)->prepare($this->userFor('CLIENTE'), 'cotizacion', 'cotizacion', $res->id_cotizacion);
    }
}
