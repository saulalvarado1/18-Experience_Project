<?php

namespace App\Modules\WhatsApp\Policies;

use App\Modules\Catalogo\Models\ProductoTuristico;
use App\Modules\Seguridad\Models\Usuario;
use App\Modules\Ventas\Models\Cotizacion;
use Illuminate\Database\Eloquent\Model;

class WhatsAppPolicy
{
    public function communicate(Usuario $user, string $type, ?Model $record): bool
    {
        if (! $user->activo || ! $user->rol?->activo) {
            return false;
        }
        if ($type === 'diagnostico') {
            return $user->tieneRol('GERENTE');
        }
        if ($type === 'atencion') {
            return $user->tieneRol('GERENTE', 'COUNTER', 'CONTABILIDAD', 'CLIENTE');
        }
        if ($type === 'pago_confirmado') {
            return $user->tieneRol('GERENTE', 'CONTABILIDAD');
        }
        if (in_array($type, ['pago_pendiente', 'regularizacion', 'pago_registrado'], true)) {
            return $user->tieneRol('GERENTE', 'COUNTER', 'CONTABILIDAD');
        }
        if ($record instanceof ProductoTuristico) {
            return $user->tieneRol('GERENTE', 'COUNTER', 'CLIENTE');
        }
        if ($user->tieneRol('CLIENTE')) {
            if (! in_array($type, ['consulta_cotizacion', 'consulta_reserva', 'consulta_pago', 'voucher_cliente', 'itinerario_cliente'], true)) {
                return false;
            }
            $quote = $record instanceof Cotizacion ? $record : $record?->cotizacion;

            return $quote && $quote->cliente->id_persona === $user->id_persona;
        }
        if (in_array($type, ['consulta_cotizacion', 'consulta_reserva', 'consulta_pago', 'voucher_cliente', 'itinerario_cliente'], true)) {
            return false;
        }

        return $user->tieneRol('GERENTE', 'COUNTER');
    }

    public function administer(Usuario $user): bool
    {
        return $user->activo && $user->rol?->activo && $user->tieneRol('GERENTE');
    }

    public function history(Usuario $user): bool
    {
        return $user->activo && $user->rol?->activo && $user->tieneRol('GERENTE', 'COUNTER', 'CONTABILIDAD');
    }
}
