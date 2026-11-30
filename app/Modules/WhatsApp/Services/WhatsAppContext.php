<?php

namespace App\Modules\WhatsApp\Services;

use App\Modules\Catalogo\Models\ProductoTuristico;
use App\Modules\Finanzas\Models\Pago;
use App\Modules\Seguridad\Models\Usuario;
use App\Modules\Ventas\Models\Cotizacion;
use App\Modules\Ventas\Models\Reserva;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Gate;
use InvalidArgumentException;

class WhatsAppContext
{
    public const ENTITIES = [
        'pago_pendiente' => 'cotizacion', 'regularizacion' => 'cotizacion', 'pago_registrado' => 'pago', 'pago_confirmado' => 'pago',
        'atencion' => null, 'diagnostico' => null,
        'consulta_paquete' => 'producto', 'solicitar_cotizacion' => 'producto',
        'cotizacion' => 'cotizacion', 'seguimiento' => 'cotizacion', 'consulta_cotizacion' => 'cotizacion', 'consulta_pago' => 'cotizacion',
        'reserva' => 'reserva', 'voucher' => 'reserva', 'recordatorio' => 'reserva', 'itinerario' => 'reserva', 'satisfaccion' => 'reserva',
        'consulta_reserva' => 'reserva', 'voucher_cliente' => 'reserva', 'itinerario_cliente' => 'reserva',
    ];

    public function resolve(?Usuario $user, string $type, ?string $entity, ?int $id): ?Model
    {
        abort_unless(array_key_exists($type, self::ENTITIES) && self::ENTITIES[$type] === $entity, 404);
        if (! $user) {
            abort_unless($type === 'atencion' && $entity === null && $id === null, 403);

            return null;
        }
        $record = match ($entity) {
            'pago' => Pago::with(['cotizacion.cliente.persona', 'cotizacion.detalles.producto.destinos', 'cotizacion.detalles.salida', 'cotizacion.reserva'])->findOrFail($id),
            'producto' => ProductoTuristico::findOrFail($id),
            'cotizacion' => Cotizacion::with(['cliente.persona', 'detalles.producto.destinos', 'detalles.salida', 'reserva'])->findOrFail($id),
            'reserva' => Reserva::with(['cotizacion.cliente.persona', 'detalles.producto.destinos', 'detalles.salida'])->findOrFail($id),
            default => null,
        };
        Gate::forUser($user)->authorize('whatsapp-communicate', [$type, $record]);
        $this->validateState($type, $record);

        return $record;
    }

    public function validateState(string $type, ?Model $record): void
    {
        if (in_array($type, WhatsAppFinancialContext::TYPES, true)) {
            app(WhatsAppFinancialContext::class)->validate($type, $record);
        }
        if ($record instanceof ProductoTuristico && ! $record->activo) {
            throw new InvalidArgumentException('El paquete no está disponible.');
        }
        if ($type === 'diagnostico' && ! config('whatsapp.test_mode')) {
            throw new InvalidArgumentException('El diagnóstico requiere modo de pruebas.');
        }
        if ($record instanceof Cotizacion) {
            if (! in_array($record->estado, ['VIGENTE', 'ACEPTADA'], true)) {
                throw new InvalidArgumentException('La cotización no está vigente ni aceptada.');
            }
            if ($record->estado === 'VIGENTE' && $record->vigencia_hasta?->isPast()) {
                throw new InvalidArgumentException('La cotización ha vencido.');
            }
            if ($type === 'seguimiento' && $record->estado !== 'VIGENTE') {
                throw new InvalidArgumentException('El seguimiento requiere una cotización pendiente vigente.');
            }
        }
        if ($record instanceof Reserva) {
            if ($record->estado === 'CANCELADA') {
                throw new InvalidArgumentException('La reserva está cancelada.');
            }
            if (in_array($type, ['reserva', 'recordatorio'], true) && $record->estado !== 'CONFIRMADA') {
                throw new InvalidArgumentException('La acción requiere una reserva confirmada.');
            }
            if ($type === 'satisfaccion' && $record->estado !== 'COMPLETADA') {
                throw new InvalidArgumentException('Solo se solicita opinión después de completar el tour.');
            }
            if ($type === 'recordatorio' && $this->details($record, true)->isEmpty()) {
                throw new InvalidArgumentException('No hay salidas futuras activas para recordar.');
            }
            if ($type === 'itinerario' && ! $this->details($record)->contains(fn ($d) => filled($d->producto?->itinerario))) {
                throw new InvalidArgumentException('La reserva no tiene itinerario registrado.');
            }
        }
    }

    public function details(Model $record, bool $upcoming = false)
    {
        return $record->detalles->filter(function ($detail) use ($upcoming) {
            if ($detail->estado === 'CANCELADO' || $detail->salida?->estado === 'CANCELADA') {
                return false;
            }
            if (! $upcoming) {
                return true;
            }
            if (! $detail->salida) {
                return false;
            }

            return Carbon::parse($detail->salida->fecha->toDateString().' '.($detail->salida->hora ?: '00:00:00'), 'America/Lima')->isFuture();
        });
    }

    public function values(?Model $record, string $type): array
    {
        if ($record instanceof Pago) {
            $record = $record->cotizacion;
        }
        if (! $record) {
            return [];
        }
        if ($record instanceof ProductoTuristico) {
            return ['nombre_paquete' => $record->nombre, 'destino' => $record->destinos->pluck('nombre')->implode(', '), 'itinerario' => $record->itinerario];
        }
        $quote = $record instanceof Cotizacion ? $record : $record->cotizacion;
        $details = $this->details($record, $type === 'recordatorio');
        $values = [
            'nombre_cliente' => $quote->cliente->persona->nombres,
            'codigo_cotizacion' => $quote->codigo,
            'codigo_reserva' => $record instanceof Reserva ? $record->codigo : $quote->reserva?->codigo,
            'importe_total' => ($record->moneda === 'PEN' ? 'S/' : $record->moneda).' '.number_format((float) ($record instanceof Reserva ? $record->total_contratado : $record->total), 2),
            'nombre_paquete' => $details->map(fn ($d) => $d->producto->nombre)->implode(' | '),
            'destino' => $details->flatMap(fn ($d) => $d->producto->destinos->pluck('nombre'))->unique()->implode(', '),
            'cantidad_pasajeros' => $details->map(fn ($d) => $d->producto->nombre.': '.$d->cantidad_pasajeros)->implode(' | '),
            'fecha_salida' => $details->filter(fn ($d) => $d->salida)->map(fn ($d) => $d->producto->nombre.': '.$d->salida->fecha->format('d/m/Y'))->implode(' | '),
            'hora_salida' => $details->filter(fn ($d) => $d->salida?->hora)->map(fn ($d) => $d->producto->nombre.': '.substr($d->salida->hora, 0, 5))->implode(' | '),
            'punto_encuentro' => $details->filter(fn ($d) => filled($d->punto_recojo))->map(fn ($d) => $d->producto->nombre.': '.$d->punto_recojo)->implode(' | '),
            'itinerario' => $details->filter(fn ($d) => filled($d->producto->itinerario))->map(fn ($d) => $d->producto->nombre."\n".$d->producto->itinerario)->implode("\n\n"),
        ];

        if (in_array($type, WhatsAppFinancialContext::TYPES, true)) {
            $values += app(WhatsAppFinancialContext::class)->values($quote);
        }

        return $values;
    }

    public function synthetic(): array
    {
        return ['nombre_cliente' => 'Cliente de demostración', 'codigo_cotizacion' => 'COT-DEMO', 'codigo_reserva' => 'RES-DEMO', 'nombre_paquete' => 'Circuito turístico ficticio', 'destino' => 'Tarata (demostración)', 'cantidad_pasajeros' => '3', 'fecha_salida' => '12/12/2026', 'hora_salida' => '09:00', 'punto_encuentro' => 'Plaza de demostración', 'importe_total' => 'S/ 450.00', 'importe_pagado' => 'S/ 225.00', 'saldo_pendiente' => 'S/ 225.00', 'itinerario' => '09:00 Reunión ficticia | 12:00 Retorno ficticio'];
    }
}
