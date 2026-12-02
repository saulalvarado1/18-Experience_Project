<?php

namespace Tests\Feature;

use App\Modules\Catalogo\Models\ListaEsperaSalida;
use App\Modules\Catalogo\Models\ProductoTuristico;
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

class ListaEsperaSalidaTest extends TestCase
{
    private Usuario $counter;
    private Salida $salida;
    private array $clientes;

    protected function setUp(): void
    {
        parent::setUp();
        DB::beginTransaction();

        $this->counter = $this->usuario('COUNTER');
        $this->clientes = Cliente::where('activo', true)->orderBy('id_cliente')->limit(3)->get()->all();
        $producto = ProductoTuristico::where('activo', true)->where('precio_base', '>', 0)->firstOrFail();
        $producto->update(['minimo_pasajeros' => 1, 'porcentaje_reserva' => 50]);
        $this->salida = Salida::create([
            'id_producto' => $producto->id_producto,
            'fecha' => now()->addDays(45)->toDateString(),
            'hora' => '09:00:00',
            'capacidad' => 5,
            'estado' => 'PROGRAMADA',
        ]);
    }

    protected function tearDown(): void
    {
        DB::rollBack();
        parent::tearDown();
    }

    public function test_la_cancelacion_avisa_y_permite_cotizar_al_primer_grupo_que_cabe(): void
    {
        $primeraReserva = $this->reservar(2);
        $segundaReserva = $this->reservar(3);
        $this->assertSame('COMPLETA', $this->salida->fresh()->estado);

        $this->actingAs($this->counter)->get(route('lista-espera.index', ['salida' => $this->salida->id_salida]))
            ->assertOk()->assertSee('Inscribir grupo');
        $grupoGrande = $this->inscribir(0, 4);
        $grupoElegible = $this->inscribir(1, 2);
        $grupoPequeno = $this->inscribir(2, 1);
        $this->getJson(route('lista-espera.avisos'))->assertOk()->assertExactJson(['salidas' => 0]);

        $this->post(route('reservas.cancelar', $primeraReserva->id_reserva), ['motivo' => 'Cancelación de prueba'])
            ->assertSessionHas('warning');
        $this->getJson(route('lista-espera.avisos'))->assertOk()->assertExactJson(['salidas' => 1]);
        $this->get('/')->assertOk()->assertSee('avisoListaEspera', false);
        $this->get(route('lista-espera.index', ['disponibles' => 1]))->assertOk()
            ->assertSee(route('lista-espera.cotizar', $grupoElegible))
            ->assertDontSee(route('lista-espera.cotizar', $grupoGrande))
            ->assertDontSee(route('lista-espera.cotizar', $grupoPequeno));

        $this->post(route('lista-espera.cotizar', $grupoPequeno))->assertSessionHas('error');
        $this->post(route('lista-espera.cotizar', $grupoGrande))->assertSessionHas('error');
        $respuesta = $this->post(route('lista-espera.cotizar', $grupoElegible))->assertSessionHas('success');

        $cotizacion = $grupoElegible->fresh()->cotizacion;
        $respuesta->assertRedirect(route('cotizaciones.show', $cotizacion));
        $this->assertSame($grupoElegible->id_cliente, $cotizacion->id_cliente);
        $this->assertSame($this->salida->id_salida, $cotizacion->detalles()->firstOrFail()->id_salida);
        $this->assertSame(2, $cotizacion->detalles()->firstOrFail()->cantidad_pasajeros);
        $this->assertSame(2, (int) $this->salida->disponibilidad->disponibles);
        $this->post(route('lista-espera.cotizar', $grupoElegible))->assertSessionHas('error');

        $this->post(route('reservas.cancelar', $segundaReserva->id_reserva), ['motivo' => 'Se libera otro grupo'])
            ->assertSessionHas('warning');
        $this->get(route('lista-espera.index', ['disponibles' => 1]))->assertOk()
            ->assertSee(route('lista-espera.cotizar', $grupoGrande))
            ->assertDontSee(route('lista-espera.cotizar', $grupoPequeno));
    }

    public function test_el_aumento_de_capacidad_genera_el_aviso_y_retirar_el_grupo_lo_limpia(): void
    {
        $this->reservar(5);
        $this->actingAs($this->counter);
        $entrada = $this->inscribir(0, 2);
        $this->post(route('lista-espera.store', $this->salida), [
            'id_cliente' => $entrada->id_cliente,
            'pasajeros' => 2,
        ])->assertSessionHas('error', 'El cliente ya está en espera para esta salida.');
        $this->assertSame(1, ListaEsperaSalida::pendiente()->where('id_salida', $this->salida->id_salida)->count());

        $this->post(route('salidas.capacidad', $this->salida->id_salida), [
            'nueva_capacidad' => 7, 'motivo' => 'Vehículo más grande',
        ])->assertSessionHas('success');
        $this->getJson(route('lista-espera.avisos'))->assertExactJson(['salidas' => 1]);

        $this->post(route('lista-espera.retirar', $entrada))->assertSessionHas('success');
        $this->assertNotNull($entrada->fresh()->retirado_en);
        $this->getJson(route('lista-espera.avisos'))->assertExactJson(['salidas' => 0]);
    }

    public function test_las_inscripciones_requieren_cupos_insuficientes_y_rol_operativo(): void
    {
        $datos = ['id_cliente' => $this->clientes[0]->id_cliente, 'pasajeros' => 2];

        $this->actingAs($this->usuario('CONTABILIDAD'))->getJson(route('lista-espera.avisos'))->assertForbidden();
        $this->actingAs($this->usuario('CLIENTE'))->post(route('lista-espera.store', $this->salida), $datos)->assertForbidden();
        $this->actingAs($this->counter)->post(route('lista-espera.store', $this->salida), $datos)
            ->assertSessionHas('error', 'Ya hay cupos para todo el grupo. Puedes crear una cotización.');

        $this->salida->update(['estado' => 'CANCELADA']);
        $this->post(route('lista-espera.store', $this->salida), $datos)
            ->assertSessionHas('error', 'La salida debe estar activa y tener fecha y hora futuras.');
        $this->assertDatabaseMissing('lista_espera_salida', ['id_salida' => $this->salida->id_salida]);
    }

    private function usuario(string $rol): Usuario
    {
        return Usuario::whereHas('rol', fn ($q) => $q->where('nombre', $rol))->firstOrFail();
    }

    private function inscribir(int $indiceCliente, int $pasajeros): ListaEsperaSalida
    {
        $idCliente = $this->clientes[$indiceCliente]->id_cliente;
        $this->post(route('lista-espera.store', $this->salida), ['id_cliente' => $idCliente, 'pasajeros' => $pasajeros])
            ->assertRedirect(route('lista-espera.index', ['salida' => $this->salida->id_salida]))
            ->assertSessionHas('success');

        return ListaEsperaSalida::where('id_salida', $this->salida->id_salida)->where('id_cliente', $idCliente)->firstOrFail();
    }

    private function reservar(int $pasajeros): Reserva
    {
        $servicio = app(CotizacionService::class);
        $cotizacion = $servicio->crear(['id_cliente' => $this->clientes[0]->id_cliente], [[
            'id_producto' => $this->salida->id_producto,
            'id_salida' => $this->salida->id_salida,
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
