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
use Illuminate\Support\Facades\DB;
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
        $this->assertSame($diaAnterior . ' 08:00', $cambio->horario_anterior->format('d/m/Y H:i'));
        $this->assertSame($nuevoDia->format('d/m/Y') . ' 10:45', $cambio->horario_nuevo->format('d/m/Y H:i'));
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
            ->assertSee('https://wa.me/51987654321?text=', false)
            ->assertSee('El nuevo horario es el ' . $nuevoDia->format('d/m/Y') . ' a las 10:45')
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
