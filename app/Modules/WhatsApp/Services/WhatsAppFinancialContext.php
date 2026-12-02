<?php

namespace App\Modules\WhatsApp\Services;

use App\Modules\Finanzas\Models\Pago;
use App\Modules\Finanzas\Services\PagoService;
use App\Modules\Ventas\Models\Cotizacion;
use Illuminate\Database\Eloquent\Model;
use InvalidArgumentException;

class WhatsAppFinancialContext
{
    public const TYPES = ['pago_pendiente', 'regularizacion', 'pago_registrado', 'pago_confirmado'];

    public function __construct(private PagoService $payments) {}

    public function validate(string $type, Model $record): void
    {
        $quote = $record instanceof Cotizacion ? $record : $record->cotizacion;
        if ($quote->estado !== 'ACEPTADA' || $quote->reserva?->estado === 'CANCELADA') {
            throw new InvalidArgumentException('La comunicación financiera requiere una cotización aceptada y una reserva no cancelada.');
        }
        if (in_array($type, ['pago_pendiente', 'regularizacion'], true) && $this->payments->saldoPendiente($quote->id_cotizacion) <= 0) {
            throw new InvalidArgumentException('La cotización no tiene saldo pendiente.');
        }
        if ($type === 'pago_confirmado' && (! $record instanceof Pago || $record->estado !== 'VALIDADO' || (float) $record->monto_base <= (float) $record->monto_base_devuelto)) {
            throw new InvalidArgumentException('El pago aún no está validado o fue devuelto por completo.');
        }
        if ($type === 'pago_registrado' && (! $record instanceof Pago || $record->estado !== 'PENDIENTE_VALIDACION')) {
            throw new InvalidArgumentException('El pago no está pendiente de validación.');
        }
    }

    public function values(Cotizacion $quote): array
    {
        $currency = $quote->moneda === 'PEN' ? 'S/' : $quote->moneda;

        return [
            'importe_pagado' => $currency.' '.number_format($this->payments->montoValidado($quote->id_cotizacion), 2),
            'saldo_pendiente' => $currency.' '.number_format($this->payments->saldoPendiente($quote->id_cotizacion), 2),
        ];
    }
}
