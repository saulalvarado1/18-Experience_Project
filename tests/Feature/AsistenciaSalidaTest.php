<?php

namespace Tests\Feature;

use App\Modules\Catalogo\Models\ProductoTuristico;
use App\Modules\Catalogo\Models\Salida;
use App\Modules\Clientes\Models\Cliente;
use App\Modules\Finanzas\Models\MetodoPago;
use App\Modules\Finanzas\Services\PagoService;
use App\Modules\Seguridad\Models\Usuario;
use App\Modules\Ventas\Models\Reserva;
use App\Modules\Ventas\Models\ReservaPasajero;
use App\Modules\Ventas\Services\CotizacionService;
use App\Modules\Ventas\Services\ReservaService;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class AsistenciaSalidaTest extends TestCase
{
    private Usuario $counter;
    private Salida $salida;

    protected function setUp(): void
    {
        parent::setUp();
        DB::beginTransaction();

        $this->counter = $this->usuario('COUNTER');
        $producto = ProductoTuristico::where('activo', true)->where('precio_base', '>', 0)->firstOrFail();
        $producto->update(['minimo_pasajeros' => 1, 'porcentaje_reserva' => 50]);
        $this->salida = $this->programarSalida($producto->id_producto, 30);
    }

    protected function tearDown(): void
    {
        DB::rollBack();
        parent::tearDown();
    }

    public function test_permite_marcar_presentes_y_ausentes_y_guarda_el_resumen_al_cerrar(): void
    {
        $primeraReserva = $this->reservar($this->salida, 2);
        $pasajeros = $primeraReserva->detalles()->firstOrFail()->pasajeros()->orderBy('id_reserva_pasajero')->get();
        $segundaReserva = $this->reservar($this->salida, 1);
        $tercerPasajero = $segundaReserva->detalles()->firstOrFail()->pasajeros()->firstOrFail();

        $cancelada = $this->reservar($this->salida, 1);
        app(ReservaService::class)->cancelar($cancelada->id_reserva, 'Grupo cancelado', $this->counter->id_usuario);
        $otraSalida = $this->programarSalida($this->salida->id_producto, 40);
        $reservaAjena = $this->reservar($otraSalida, 1);
        $pasajeroAjeno = $reservaAjena->detalles()->firstOrFail()->pasajeros()->firstOrFail();

        $this->actingAs($this->counter);
        $this->get('/reservas')->assertOk()->assertSee('ID_SALIDA', false);
        $this->getJson(route('reservas.show', $primeraReserva))->assertOk()
            ->assertJsonPath('detalles.0.salida.id_salida', $this->salida->id_salida);
        $this->get('/salidas')->assertOk()->assertSee(route('asistencia.show', $this->salida));

        $this->get(route('asistencia.show', $this->salida))->assertOk()->assertSee('Manifiesto y asistencia')
            ->assertViewHas('totales', ['total' => 3, 'presentes' => 0, 'ausentes' => 0, 'pendientes' => 3])
            ->assertSee($primeraReserva->codigo)->assertSee($segundaReserva->codigo)
            ->assertDontSee($cancelada->codigo)->assertDontSee($reservaAjena->codigo);

        $this->post($this->rutaMarca($pasajeroAjeno), ['estado' => 'AUSENTE'])
            ->assertSessionHas('error', 'El pasajero no pertenece a una reserva activa de esta salida.');
        $this->post($this->rutaMarca($pasajeros[0]), ['estado' => 'PRESENTE'])->assertSessionHas('success');
        $this->post(route('asistencia.cerrar', $this->salida))
            ->assertSessionHas('error', 'Marca a todos los pasajeros antes de cerrar el abordaje.');
        $this->assertDatabaseMissing('abordaje_salida', ['id_salida' => $this->salida->id_salida]);

        $this->post($this->rutaMarca($pasajeros[1]), ['estado' => 'AUSENTE'])->assertSessionHas('success');
        $this->post($this->rutaMarca($tercerPasajero), ['estado' => 'PRESENTE'])->assertSessionHas('success');
        $this->post(route('asistencia.cerrar', $this->salida))->assertRedirect(route('asistencia.show', $this->salida))
            ->assertSessionHas('success');
        $this->assertDatabaseHas('abordaje_salida', ['id_salida' => $this->salida->id_salida, 'id_usuario' => $this->counter->id_usuario]);

        $totales = ['total' => 3, 'presentes' => 2, 'ausentes' => 1, 'pendientes' => 0];
        $this->get(route('asistencia.show', $this->salida))->assertOk()->assertViewHas('totales', $totales)
            ->assertSee('Resumen del abordaje cerrado')->assertSee('Quiénes faltaron')
            ->assertSee($pasajeros[1]->persona->nombreCompleto())->assertDontSee('Cerrar abordaje');
        $this->post($this->rutaMarca($pasajeros[1]), ['estado' => 'PRESENTE'])
            ->assertSessionHas('error', 'El abordaje ya está cerrado.');

        $this->post(route('asistencia.cerrar', $this->salida))->assertSessionHas('success');
        $this->assertSame(1, DB::table('auditoria')->where('accion', 'CERRAR_ABORDAJE')
            ->where('id_registro', $this->salida->id_salida)->count());

        app(ReservaService::class)->cancelar($segundaReserva->id_reserva, 'Cancelada luego del cierre', $this->counter->id_usuario);
        $this->get(route('asistencia.show', $this->salida))->assertOk()->assertViewHas('totales', $totales)
            ->assertSee($segundaReserva->codigo);
    }

    public function test_la_marca_se_conserva_al_actualizar_el_recojo_del_mismo_pasajero(): void
    {
        $reserva = $this->reservar($this->salida, 1);
        $detalle = $reserva->detalles()->firstOrFail();
        $pasajero = $detalle->pasajeros()->firstOrFail();

        $this->actingAs($this->counter)->post($this->rutaMarca($pasajero), ['estado' => 'PRESENTE'])
            ->assertSessionHas('success');
        app(ReservaService::class)->modificar($reserva->id_reserva, [
            $detalle->id_detalle_reserva => [
                'punto_recojo' => 'Nuevo punto de recojo',
                'pasajeros' => [$pasajero->persona->only(['tipo_documento', 'numero_documento', 'nombres', 'apellidos'])],
            ],
        ], null, $this->counter->id_usuario);
        $nuevoRegistro = $detalle->pasajeros()->firstOrFail();
        $this->assertNotSame($pasajero->id_reserva_pasajero, $nuevoRegistro->id_reserva_pasajero);

        $this->get(route('asistencia.show', $this->salida))->assertOk()
            ->assertViewHas('totales', ['total' => 1, 'presentes' => 1, 'ausentes' => 0, 'pendientes' => 0]);
        $this->post($this->rutaMarca($nuevoRegistro), ['estado' => 'PENDIENTE'])->assertSessionHas('success');
        $this->get(route('asistencia.show', $this->salida))->assertViewHas(
            'totales', ['total' => 1, 'presentes' => 0, 'ausentes' => 0, 'pendientes' => 1]
        );
    }

    public function test_solo_el_personal_operativo_puede_registrar_asistencia(): void
    {
        $reserva = $this->reservar($this->salida, 1);
        $pasajero = $reserva->detalles()->firstOrFail()->pasajeros()->firstOrFail();
        $this->actingAs($this->usuario('CLIENTE'))->get(route('asistencia.show', $this->salida))->assertForbidden();
        $this->actingAs($this->usuario('CONTABILIDAD'))->post($this->rutaMarca($pasajero), ['estado' => 'PRESENTE'])->assertForbidden();
        $this->post(route('asistencia.cerrar', $this->salida))->assertForbidden();

        $this->actingAs($this->usuario('GERENTE'))->get(route('asistencia.show', $this->salida))->assertOk();
        $this->post($this->rutaMarca($pasajero), ['estado' => 'PRESENTE'])->assertSessionHas('success');
    }

    private function rutaMarca(ReservaPasajero $pasajero): string
    {
        return route('asistencia.marcar', [
            'salida' => $this->salida,
            'detalle' => $pasajero->id_detalle_reserva,
            'persona' => $pasajero->id_persona,
        ]);
    }

    private function programarSalida(int $idProducto, int $dias): Salida
    {
        return Salida::create([
            'id_producto' => $idProducto,
            'fecha' => now()->addDays($dias)->toDateString(),
            'hora' => '08:00:00',
            'capacidad' => 12,
            'estado' => 'PROGRAMADA',
        ]);
    }

    private function usuario(string $rol): Usuario
    {
        return Usuario::whereHas('rol', fn ($q) => $q->where('nombre', $rol))->firstOrFail();
    }

    private function reservar(Salida $salida, int $pasajeros): Reserva
    {
        $idCliente = Cliente::where('activo', true)->orderBy('id_cliente')->firstOrFail()->id_cliente;
        $servicio = app(CotizacionService::class);
        $cotizacion = $servicio->crear(['id_cliente' => $idCliente], [[
            'id_producto' => $salida->id_producto,
            'id_salida' => $salida->id_salida,
            'cantidad_pasajeros' => $pasajeros,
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
