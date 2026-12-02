<?php

namespace Tests;

use App\Modules\Catalogo\Models\ProductoTuristico;
use App\Modules\Clientes\Models\Cliente;
use App\Modules\Seguridad\Models\Usuario;
use App\Modules\Ventas\Models\Cotizacion;
use App\Modules\Ventas\Models\Reserva;
use App\Modules\Ventas\Services\CotizacionService;
use App\Modules\WhatsApp\Models\WhatsAppSetting;
use Database\Seeders\WhatsAppSeeder;
use Illuminate\Support\Facades\DB;

abstract class WhatsAppTestCase extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        DB::beginTransaction();
        config(['whatsapp.enabled' => true, 'whatsapp.test_mode' => true, 'whatsapp.test_number' => '51999999999', 'whatsapp.provider' => 'click_to_chat', 'whatsapp.cloud.enabled' => false]);
        (new WhatsAppSeeder)->run();
        WhatsAppSetting::findOrFail(1)->update(['activo' => true, 'numero_comercial' => '51988888888']);
    }

    protected function tearDown(): void
    {
        DB::rollBack();
        parent::tearDown();
    }

    protected function userFor(string $role): Usuario
    {
        return Usuario::whereHas('rol', fn ($q) => $q->where('nombre', $role))->firstOrFail();
    }

    protected function quoteFor(?Usuario $user = null): Cotizacion
    {
        $this->sinMinimoDePasajeros();
        $client = $user ? $user->cliente : Cliente::firstOrFail();
        $client->persona->update(['nombres' => 'NOMBRE_PRIVADO', 'telefono' => '977777777']);
        $product = ProductoTuristico::where('activo', true)->where('precio_base', '>', 0)->firstOrFail();
        $exit = $this->salidaFutura($product->id_producto);

        return app(CotizacionService::class)->crear(['id_cliente' => $client->id_cliente], [['id_producto' => $product->id_producto, 'id_salida' => $exit->id_salida, 'cantidad_pasajeros' => 3]], $this->userFor('COUNTER')->id_usuario);
    }

    protected function reservationFor(?Usuario $user = null): Reserva
    {
        $quote = $this->quoteFor($user);
        $quote->update(['estado' => 'ACEPTADA']);
        $reservation = Reserva::create(['codigo' => 'RES-WA-'.uniqid(), 'id_cotizacion' => $quote->id_cotizacion, 'id_usuario_counter' => $this->userFor('COUNTER')->id_usuario, 'fecha_reserva' => now(), 'estado' => 'CONFIRMADA', 'moneda' => 'PEN', 'total_contratado' => $quote->total]);
        $detail = $quote->detalles->firstOrFail();
        $exit = $this->salidaFutura($detail->id_producto);
        $reservation->detalles()->create(['id_producto' => $detail->id_producto, 'id_salida' => $exit->id_salida, 'cantidad_pasajeros' => 3, 'precio_unitario' => $detail->precio_unitario, 'subtotal' => $detail->subtotal, 'punto_recojo' => 'Plaza de prueba', 'estado' => 'ACTIVO']);

        return $reservation->fresh();
    }
}
