<?php

namespace Tests\Feature;

use App\Modules\WhatsApp\Models\WhatsAppActivityLog;
use App\Modules\WhatsApp\Models\WhatsAppSetting;
use App\Modules\WhatsApp\Models\WhatsAppTemplate;
use App\Modules\WhatsApp\Services\WhatsAppAudit;
use App\Modules\WhatsApp\Services\WhatsAppDefaults;
use App\Modules\WhatsApp\Services\WhatsAppSettings;
use Carbon\CarbonImmutable;
use Database\Seeders\WhatsAppSeeder;
use Tests\WhatsAppTestCase;

class WhatsAppAdministrationTest extends WhatsAppTestCase
{
    private function settingsData(): array
    {
        return ['activo' => '1', 'numero_comercial' => '+51 988 888 888', 'nombre_empresa' => 'Turismo Ñandú 🌎', 'hora_inicio' => '09:00', 'hora_fin' => '18:00', 'dias_laborables' => [1, 2, 3, 4, 5], 'fuera_horario' => '¡Gracias! 👋 Te atenderemos mañana.'];
    }

    public function test_gerente_guarda_configuracion_unicode_y_audita_sin_secretos(): void
    {
        $this->actingAs($this->userFor('GERENTE'))->put(route('whatsapp.settings.update'), $this->settingsData())->assertRedirect()->assertSessionHas('success');
        $this->assertSame('Turismo Ñandú 🌎', WhatsAppSetting::find(1)->nombre_empresa);
        $this->assertSame('51988888888', WhatsAppSetting::find(1)->numero_comercial);
        $log = WhatsAppActivityLog::latest('id_actividad')->firstOrFail();
        $this->assertSame('CONFIGURACION_ACTUALIZADA', $log->accion);
        $this->assertNull($log->destinatario);
        $this->actingAs($this->userFor('GERENTE'))->get(route('whatsapp.settings'))->assertOk()->assertDontSee('51999999999')->assertSee('Modo de pruebas');
    }

    public function test_solo_gerente_administra_y_personal_solo_ve_su_historial(): void
    {
        foreach (['COUNTER', 'CONTABILIDAD', 'CLIENTE'] as $role) {
            $this->actingAs($this->userFor($role))->get(route('whatsapp.settings'))->assertForbidden();
            $this->put(route('whatsapp.settings.update'), $this->settingsData())->assertForbidden();
            $this->put(route('whatsapp.templates.update', 'cotizacion'), ['contenido' => 'Hola', 'activo' => true])->assertForbidden();
        }
        $audit = app(WhatsAppAudit::class);
        $audit->record($this->userFor('COUNTER'), 'GENERADO', 'cotizacion', phone: '51999999999');
        $audit->record($this->userFor('GERENTE'), 'GENERADO', 'reserva');
        $this->actingAs($this->userFor('COUNTER'))->get(route('whatsapp.history'))->assertOk()->assertSee('********999')->assertDontSee('reserva ·');
        $this->actingAs($this->userFor('CLIENTE'))->get(route('whatsapp.history'))->assertForbidden();
    }

    public function test_no_permite_secretos_numero_tecnico_ni_horarios_invalidos(): void
    {
        $this->actingAs($this->userFor('GERENTE'));
        $this->putJson(route('whatsapp.settings.update'), $this->settingsData() + ['test_number' => '51999999999'])->assertUnprocessable()->assertJsonValidationErrors('test_number');
        $this->putJson(route('whatsapp.settings.update'), array_replace($this->settingsData(), ['numero_comercial' => '51999999999']))->assertUnprocessable()->assertJsonValidationErrors('configuracion');
        $this->putJson(route('whatsapp.settings.update'), array_replace($this->settingsData(), ['hora_fin' => '08:00']))->assertUnprocessable()->assertJsonValidationErrors('hora_fin');
    }

    public function test_persistencia_unicode_edicion_desactivacion_restauracion_y_semilla_idempotente(): void
    {
        $text = "¡Hola {{nombre_cliente}}! 👋 🏝️\náéíóú ñ Ñ ¿ ¡";
        $this->actingAs($this->userFor('GERENTE'))->put(route('whatsapp.templates.update', 'cotizacion'), ['contenido' => $text, 'activo' => false])->assertRedirect();
        $template = WhatsAppTemplate::where('codigo', 'cotizacion')->firstOrFail();
        $this->assertSame($text, $template->contenido);
        $this->assertFalse($template->activo);
        (new WhatsAppSeeder)->run();
        (new WhatsAppSeeder)->run();
        $this->assertSame($text, $template->fresh()->contenido);
        $this->assertSame(1, WhatsAppTemplate::where('codigo', 'cotizacion')->count());
        $this->post(route('whatsapp.templates.restore', 'cotizacion'))->assertRedirect();
        $this->assertTrue($template->fresh()->activo);
        $this->assertSame(WhatsAppDefaults::templates()['cotizacion'][1], $template->fresh()->contenido);
    }

    public function test_rechaza_plantilla_con_variables_desconocidas_y_xss(): void
    {
        $this->actingAs($this->userFor('GERENTE'));
        foreach (['{{dni}}', '<script>alert(1)</script>'] as $text) {
            $this->putJson(route('whatsapp.templates.update', 'cotizacion'), ['contenido' => $text, 'activo' => true])->assertUnprocessable()->assertJsonValidationErrors('contenido');
        }
    }

    public function test_disponibilidad_respeta_interruptores_y_configuracion_incompatible(): void
    {
        $service = app(WhatsAppSettings::class);
        $this->assertTrue($service->available());
        config(['whatsapp.enabled' => false]);
        $this->assertFalse($service->available());
        config(['whatsapp.enabled' => true, 'whatsapp.test_number' => 'invalido']);
        $this->assertFalse($service->available());
        config(['whatsapp.test_number' => '51999999999', 'whatsapp.cloud.enabled' => true]);
        $this->assertFalse($service->available());
        config(['whatsapp.cloud.enabled' => false]);
        $this->app->instance('env', 'production');
        $this->assertFalse($service->available());
        $this->app->instance('env', 'testing');
        WhatsAppSetting::find(1)->update(['activo' => false]);
        $this->assertFalse($service->available());
    }

    public function test_horario_peru_respeta_dias_y_limites(): void
    {
        $service = app(WhatsAppSettings::class);
        $s = $service->current();
        $s->dias_laborables = [1];
        try {
            CarbonImmutable::setTestNow('2026-11-30 09:00:00 America/Lima');
            $this->assertTrue($service->isOpen($s));
            CarbonImmutable::setTestNow('2026-11-30 18:00:00 America/Lima');
            $this->assertFalse($service->isOpen($s));
            CarbonImmutable::setTestNow('2026-12-01 10:00:00 America/Lima');
            $this->assertFalse($service->isOpen($s));
            $this->assertSame('lun 09:00–18:00 (hora de Perú)', $service->hours($s));
        } finally {
            CarbonImmutable::setTestNow();
        }
    }
}
