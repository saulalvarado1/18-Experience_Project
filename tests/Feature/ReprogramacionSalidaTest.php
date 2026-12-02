<?php

namespace Tests\Feature;

use App\Modules\Catalogo\Models\ProductoTuristico;
use App\Modules\Catalogo\Models\ReprogramacionSalida;
use App\Modules\Catalogo\Models\Salida;
use App\Modules\Clientes\Models\Cliente;
use App\Modules\Finanzas\Models\MetodoPago;
use App\Modules\Finanzas\Services\PagoService;
use App\Modules\Seguridad\Models\Usuario;
use App\Modules\Ventas\Models\Reserva;
use App\Modules\Ventas\Services\CotizacionService;
use App\Modules\Ventas\Services\ReservaService;
use App\Modules\WhatsApp\Models\WhatsAppSetting;
use Database\Seeders\WhatsAppSeeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class ReprogramacionSalidaTest extends TestCase
{
    private Usuario $counter;

    private Salida $salida;

    private Cliente $cliente;

    protected function setUp(): void
    {
        parent::setUp();
        DB::beginTransaction();
        config(['whatsapp.enabled' => true, 'whatsapp.test_mode' => false, 'whatsapp.test_number' => '51999999999', 'whatsapp.provider' => 'click_to_chat', 'whatsapp.cloud.enabled' => false]);
        (new WhatsAppSeeder)->run();
        WhatsAppSetting::findOrFail(1)->update(['activo' => true, 'numero_comercial' => '51988888888']);

        $this->counter = $this->usuario('COUNTER');
        $this->cliente = Cliente::where('activo', true)->orderBy('id_cliente')->firstOrFail();
        $producto = ProductoTuristico::where('activo', true)->where('precio_base', '>', 0)->firstOrFail();
        $producto->update(['minimo_pasajeros' => 1, 'porcentaje_reserva' => 50]);
        $this->salida = Salida::create([
            'id_producto' => $producto->id_producto,
            'fecha' => now()->addDays(30)->toDateString(),
            'hora' => '08:00:00',
            'capacidad' => 12,
            'estado' => 'PROGRAMADA',
        ]);
    }

    protected function tearDown(): void
    {
        DB::rollBack();
        parent::tearDown();
    }

    public function test_avisa_por_las_reservas_activas_y_permite_preparar_mensajes_y_confirmarlas(): void
    {
        $this->cliente->persona->update(['telefono' => '+51 987 654 321']);
        $segundoCliente = Cliente::where('activo', true)->whereKeyNot($this->cliente->id_cliente)->firstOrFail();
        $segundoCliente->persona->update(['telefono' => null]);

        $reserva = $this->reservar($this->salida, $this->cliente);
        $sinTelefono = $this->reservar($this->salida, $segundoCliente);
        $cancelada = $this->reservar($this->salida, $this->cliente);
        app(ReservaService::class)->cancelar($cancelada->id_reserva, 'Cancelación de prueba', $this->counter->id_usuario);

        $otraSalida = Salida::create([
            'id_producto' => $this->salida->id_producto,
            'fecha' => now()->addDays(40)->toDateString(), 'hora' => '08:00:00',
            'capacidad' => 12, 'estado' => 'PROGRAMADA',
        ]);
        $noAfectada = $this->reservar($otraSalida, $this->cliente);

        $this->actingAs($this->counter);
        $this->getJson(route('reprogramaciones.avisos'))->assertExactJson(['pendientes' => 0]);

        $diaAnterior = $this->salida->fecha->format('d/m/Y');
        $nuevoDia = now()->addDays(35);
        $cambio = $this->reprogramar($nuevoDia->toDateString(), '10:45');
        $this->assertSame($diaAnterior.' 08:00', $cambio->horario_anterior->format('d/m/Y H:i'));
        $this->assertSame($nuevoDia->format('d/m/Y').' 10:45', $cambio->horario_nuevo->format('d/m/Y H:i'));
        $this->assertEqualsCanonicalizing([$reserva->id_reserva, $sinTelefono->id_reserva], $cambio->avisos()->pluck('id_reserva')->all());

        $this->getJson(route('reprogramaciones.avisos'))->assertOk()->assertExactJson(['pendientes' => 2]);
        $this->get('/')->assertOk()->assertSee('avisoReprogramaciones', false);
        $this->get(route('reprogramaciones.index', ['pendientes' => 1]))->assertOk()
            ->assertSee(route('reprogramaciones.show', $cambio));
        $this->get(route('reprogramaciones.show', $cambio))->assertOk()
            ->assertSee($reserva->codigo)
            ->assertSee($sinTelefono->codigo)
            ->assertDontSee($cancelada->codigo)
            ->assertDontSee($noAfectada->codigo)
            ->assertSee('Abrir WhatsApp')->assertDontSee('https://wa.me/')
            ->assertSee(route('reprogramaciones.whatsapp', $cambio->avisos()->where('id_reserva', $reserva->id_reserva)->firstOrFail()))
            ->assertSee('El nuevo horario es el '.$nuevoDia->format('d/m/Y').' a las 10:45')
            ->assertSee('El cliente no tiene un número de WhatsApp válido');

        $aviso = $cambio->avisos()->where('id_reserva', $reserva->id_reserva)->firstOrFail();
        $url = route('reprogramaciones.confirmar', $aviso);
        $this->post($url, ['confirmado' => 1])->assertRedirect(route('reprogramaciones.show', $cambio))
            ->assertSessionHas('success');
        $aviso->refresh();
        $this->assertNotNull($aviso->confirmado_en);
        $this->assertSame($this->counter->id_usuario, $aviso->id_usuario_confirmacion);
        $this->getJson(route('reprogramaciones.avisos'))->assertExactJson(['pendientes' => 1]);
        $this->get(route('reprogramaciones.show', $cambio))->assertOk()->assertSee('Volver a pendiente');

        $this->post($url, ['confirmado' => 0])->assertSessionHas('success');
        $this->assertNull($aviso->fresh()->confirmado_en);
        $this->getJson(route('reprogramaciones.avisos'))->assertExactJson(['pendientes' => 2]);
    }

    public function test_solo_el_horario_vigente_admite_confirmaciones_y_editar_notas_no_genera_aviso(): void
    {
        $reserva = $this->reservar($this->salida, $this->cliente);
        $this->actingAs($this->counter)->post(route('salidas.editar', $this->salida->id_salida), [
            'fecha' => $this->salida->fecha->toDateString(), 'hora' => '08:00', 'observacion' => 'Nota actualizada',
        ])->assertSessionHas('success');
        $this->assertDatabaseMissing('reprogramacion_salida', ['id_salida' => $this->salida->id_salida]);

        $anterior = $this->reprogramar($this->salida->fecha->toDateString(), '09:15');
        $avisoAnterior = $anterior->avisos()->firstOrFail();
        $this->post(route('reprogramaciones.confirmar', $avisoAnterior), ['confirmado' => 1])->assertSessionHas('success');
        $this->getJson(route('reprogramaciones.avisos'))->assertExactJson(['pendientes' => 0]);

        $actual = $this->reprogramar($this->salida->fecha->toDateString(), '11:00');
        $avisoActual = $actual->avisos()->firstOrFail();
        $this->assertNull($avisoActual->confirmado_en);
        $this->getJson(route('reprogramaciones.avisos'))->assertExactJson(['pendientes' => 1]);
        $this->get(route('reprogramaciones.index', ['pendientes' => 1]))->assertOk()
            ->assertSee(route('reprogramaciones.show', $actual))->assertDontSee(route('reprogramaciones.show', $anterior));
        $this->get(route('reprogramaciones.show', $anterior))->assertOk()->assertSee('Seguimiento cerrado')
            ->assertDontSee('Preparar mensaje');
        $this->post(route('reprogramaciones.confirmar', $avisoAnterior), ['confirmado' => 0])->assertSessionHas('error');
        $this->assertNotNull($avisoAnterior->fresh()->confirmado_en);

        app(ReservaService::class)->cancelar($reserva->id_reserva, 'Cancelación de prueba', $this->counter->id_usuario);
        $this->getJson(route('reprogramaciones.avisos'))->assertExactJson(['pendientes' => 0]);
        $this->post(route('reprogramaciones.confirmar', $avisoActual), ['confirmado' => 1])->assertSessionHas('error');
        $this->assertNull($avisoActual->fresh()->confirmado_en);
    }

    public function test_solo_counter_y_gerencia_pueden_consultar_alertas_o_confirmar(): void
    {
        $this->reservar($this->salida, $this->cliente);
        $this->actingAs($this->counter);
        $cambio = $this->reprogramar($this->salida->fecha->toDateString(), '09:00');
        $aviso = $cambio->avisos()->firstOrFail();
        $this->actingAs($this->usuario('CLIENTE'))->getJson(route('reprogramaciones.avisos'))->assertForbidden();
        $this->actingAs($this->usuario('CONTABILIDAD'))->get(route('reprogramaciones.show', $cambio))->assertForbidden();
        $this->post(route('reprogramaciones.confirmar', $aviso), ['confirmado' => 1])->assertForbidden();
        $this->actingAs($this->usuario('GERENTE'))->getJson(route('reprogramaciones.avisos'))->assertExactJson(['pendientes' => 1]);
    }

    private function reprogramar(string $fecha, string $hora): ReprogramacionSalida
    {
        $this->post(route('salidas.editar', $this->salida->id_salida), compact('fecha', 'hora'))
            ->assertSessionHas('success');

        return ReprogramacionSalida::where('id_salida', $this->salida->id_salida)->latest('id_reprogramacion')->firstOrFail();
    }

    public function test_edicion_operativa_usa_proveedor_central_y_auditoria_sin_confirmar_envio(): void
    {
        Http::preventStrayRequests();
        $this->cliente->persona->update(['telefono' => '+51 987 654 321']);
        $this->reservar($this->salida, $this->cliente);
        $this->actingAs($this->counter);
        $cambio = $this->reprogramar($this->salida->fecha->toDateString(), '09:15');
        $aviso = $cambio->avisos()->firstOrFail();
        $message = $this->get(route('reprogramaciones.show', $cambio))->assertOk()->viewData('mensajes')->get($aviso->id_aviso);
        $url = route('reprogramaciones.whatsapp', $aviso);
        $edited = "Horario editado 👩🏽‍💻\n¿Confirmas? ✅ ñ";
        $data = ['accion' => 'abrir', 'fingerprint' => $message['fingerprint'], 'mensaje' => $edited, 'url' => 'https://evil.example'];
        $response = $this->post($url, $data)->assertStatus(302)->assertHeader('Cache-Control', 'no-store, private');
        $this->assertStringStartsWith('https://api.whatsapp.com/send?', $response->headers->get('Location'));
        parse_str(parse_url($response->headers->get('Location'), PHP_URL_QUERY), $parameters);
        $this->assertSame(['phone' => '51987654321', 'text' => $edited], $parameters);
        $this->assertDatabaseHas('whatsapp_actividad', ['tipo' => 'reprogramacion', 'id_entidad' => $aviso->id_aviso, 'destinatario' => '********321', 'accion' => 'REDIRECCION_SOLICITADA']);
        $this->assertNull($aviso->fresh()->confirmado_en);
        $this->post($url, array_merge($data, ['accion' => 'copiar']))->assertOk()->assertJson(['registrado' => true]);
        $this->post($url, array_merge($data, ['fingerprint' => str_repeat('a', 64)]))->assertStatus(409);
        $this->post($url, array_merge($data, ['mensaje' => "Hola \u{FFFD}"]))->assertStatus(422);
        $this->actingAs($this->usuario('CONTABILIDAD'))->post($url, $data)->assertForbidden();
        $this->actingAs($this->counter);
        $this->app->instance('env', 'production');
        $this->post($url, $data)->assertStatus(419);
        $this->app->instance('env', 'testing');
        Http::assertNothingSent();
    }

    public function test_aviso_de_prueba_no_usa_cliente_real_y_admite_conversacion_vacia(): void
    {
        config(['whatsapp.test_mode' => true]);
        $reservation = $this->reservar($this->salida, $this->cliente);
        $this->actingAs($this->counter);
        $cambio = $this->reprogramar($this->salida->fecha->toDateString(), '09:15');
        $aviso = $cambio->avisos()->firstOrFail();
        $message = $this->get(route('reprogramaciones.show', $cambio))->assertOk()->viewData('mensajes')->get($aviso->id_aviso);
        $this->assertStringNotContainsString($reservation->codigo, $message['texto']);
        $this->assertStringContainsString('[PRUEBA 18 EXPERIENCE]', $message['texto']);
        $data = ['accion' => 'abrir', 'fingerprint' => $message['fingerprint'], 'mensaje' => 'DATOS_PRIVADOS'];
        $url = route('reprogramaciones.whatsapp', $aviso);
        $response = $this->post($url, $data)->assertStatus(302);
        parse_str(parse_url($response->headers->get('Location'), PHP_URL_QUERY), $parameters);
        $this->assertSame(['phone' => '51999999999', 'text' => $message['texto']], $parameters);
        $this->post($url, array_merge($data, ['accion' => 'conversacion']))->assertRedirect('https://api.whatsapp.com/send?phone=51999999999');
        config(['whatsapp.enabled' => false]);
        $this->get(route('reprogramaciones.show', $cambio))->assertOk()->assertDontSee('Abrir WhatsApp')->assertSee('Copiar mensaje');
        $this->post($url, $data)->assertStatus(422)->assertHeaderMissing('Location');
        config(['whatsapp.enabled' => true]);
        app(ReservaService::class)->cancelar($reservation->id_reserva, 'Cancelación de prueba', $this->counter->id_usuario);
        $this->post($url, $data)->assertStatus(422)->assertHeaderMissing('Location');
        $this->assertDatabaseMissing('whatsapp_actividad', ['accion' => 'ENVIADO']);
    }

    private function usuario(string $rol): Usuario
    {
        return Usuario::whereHas('rol', fn ($q) => $q->where('nombre', $rol))->firstOrFail();
    }

    private function reservar(Salida $salida, Cliente $cliente): Reserva
    {
        $servicio = app(CotizacionService::class);
        $cotizacion = $servicio->crear(['id_cliente' => $cliente->id_cliente], [[
            'id_producto' => $salida->id_producto,
            'id_salida' => $salida->id_salida,
            'cantidad_pasajeros' => 1,
        ]], $this->counter->id_usuario);
        $servicio->cambiarEstado($cotizacion->id_cotizacion, 'ACEPTADA', $this->counter->id_usuario);
        app(PagoService::class)->registrar([
            'id_cotizacion' => $cotizacion->id_cotizacion,
            'id_metodo_pago' => MetodoPago::where('nombre', 'EFECTIVO')->value('id_metodo_pago'),
            'monto_base' => $cotizacion->total,
        ], null, $this->counter->id_usuario);

        return app(ReservaService::class)->confirmarDesdeCotizacion(
            $cotizacion->id_cotizacion, $this->counter->id_usuario, $this->pasajerosPara($cotizacion)
        );
    }
}
