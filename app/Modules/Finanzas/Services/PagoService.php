<?php

namespace App\Modules\Finanzas\Services;

use App\Modules\Finanzas\Models\MetodoPago;
use App\Modules\Finanzas\Models\Pago;
use App\Modules\Seguridad\Models\Auditoria;
use App\Modules\Ventas\Models\Cotizacion;
use App\Modules\Ventas\Models\Reserva;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

class PagoService
{
    public function montoValidado(int $idCotizacion): float
    {
        return (float) Pago::where('id_cotizacion', $idCotizacion)
            ->where('estado', 'VALIDADO')
            ->sum(DB::raw('monto_base - monto_base_devuelto')); // descuenta devoluciones
    }

    public function saldoPendiente(int $idCotizacion): float
    {
        $cotizacion = Cotizacion::findOrFail($idCotizacion);
        $validado = $this->montoValidado($idCotizacion);
        $saldo = (float) $cotizacion->total - $validado;
        return max(0.0, round($saldo, 2));
    }

    public function saldoDisponible(Cotizacion $cotizacion): float
    {
        $comprometido = (float) $cotizacion->pagos()
            ->whereIn('estado', ['PENDIENTE_VALIDACION', 'VALIDADO'])
            ->sum(DB::raw('monto_base - monto_base_devuelto'));

        return max(0.0, round((float) $cotizacion->total - $comprometido, 2));
    }

    public function listar(array $filtros = [])
    {
        $query = Pago::with(['metodoPago', 'cotizacion.cliente.persona', 'usuarioRegistro', 'usuarioValidacion'])
            ->addSelect(['tiene_comprobante' => DB::table('pago_comprobante')
                ->selectRaw('true')->whereColumn('pago_comprobante.id_pago', 'pago.id_pago')])
            ->orderBy('id_pago', 'desc');

        if (!empty($filtros['estado']) && $filtros['estado'] !== 'TODOS') {
            $query->where('estado', $filtros['estado']);
        }

        if (!empty($filtros['id_cotizacion'])) {
            $query->where('id_cotizacion', $filtros['id_cotizacion']);
        }

        if (!empty($filtros['fecha_desde'])) {
            $query->whereDate('fecha_pago', '>=', $filtros['fecha_desde']);
        }

        if (!empty($filtros['fecha_hasta'])) {
            $query->whereDate('fecha_pago', '<=', $filtros['fecha_hasta']);
        }

        return $query->paginate(15)->withQueryString();
    }

    public function registrar(array $datos, ?UploadedFile $comprobante, int $idUsuario): Pago
    {
        return DB::transaction(function () use ($datos, $comprobante, $idUsuario) {
            $idCotizacion = (int) $datos['id_cotizacion'];
            $cotizacion = Cotizacion::whereKey($idCotizacion)->lockForUpdate()->firstOrFail();

            // Solo cotizaciones ACEPTADA o con reserva activa pueden recibir pagos
            $tieneReserva = Reserva::where('id_cotizacion', $idCotizacion)
                ->where('estado', 'CONFIRMADA')
                ->exists();

            if ($cotizacion->estado !== 'ACEPTADA' && !$tieneReserva) {
                throw new InvalidArgumentException("Solo se pueden registrar pagos a cotizaciones ACEPTADAS o con reserva confirmada.");
            }

            $montoBase = round((float) $datos['monto_base'], 2);
            if ($montoBase <= 0) {
                throw new InvalidArgumentException("El monto base debe ser mayor a 0.");
            }

            $maximoPermitido = $this->saldoDisponible($cotizacion);
            if ($tieneReserva && $this->montoValidado($idCotizacion) >= (float) $cotizacion->total) {
                throw new InvalidArgumentException('Esta reserva ya se encuentra totalmente pagada.');
            }
            if ($montoBase > $maximoPermitido) {
                throw new InvalidArgumentException(
                    "El monto excede el saldo restante de la cotización. Máximo registrable: {$cotizacion->moneda} "
                    . number_format($maximoPermitido, 2)
                );
            }

            $metodo = MetodoPago::findOrFail((int) $datos['id_metodo_pago']);
            if (!$metodo->activo) {
                throw new InvalidArgumentException("El método de pago seleccionado no está activo.");
            }

            // RN11 / CU18 3a: los pagos que requieren verificación llevan n.º de operación y comprobante.
            if ($metodo->requiere_validacion) {
                if (trim((string) ($datos['numero_operacion'] ?? '')) === '') {
                    throw new InvalidArgumentException("Ingrese el número de operación del pago con {$metodo->nombre}.");
                }
                if (!$comprobante || !$comprobante->isValid()) {
                    throw new InvalidArgumentException("Adjunte el comprobante del pago con {$metodo->nombre} (imagen o PDF, máx. 5 MB).");
                }
            }

            $recargo = 0.00;
            if ($metodo->aplica_recargo && (float) $metodo->porcentaje_recargo > 0) {
                $recargo = round($montoBase * ((float) $metodo->porcentaje_recargo / 100), 2);
            }
            $montoTotal = round($montoBase + $recargo, 2);

            $requiereVal = (bool) $metodo->requiere_validacion;
            $estadoInicial = $requiereVal ? 'PENDIENTE_VALIDACION' : 'VALIDADO';
            $idValidador = $requiereVal ? null : $idUsuario;
            $fechaVal = $requiereVal ? null : now();

            $pago = Pago::create([
                'id_cotizacion' => $idCotizacion,
                'id_metodo_pago' => $metodo->id_metodo_pago,
                'id_usuario_registro' => $idUsuario,
                'id_usuario_validacion' => $idValidador,
                'fecha_pago' => now(),
                'moneda' => $cotizacion->moneda ?? 'PEN',
                'monto_base' => $montoBase,
                'recargo' => $recargo,
                'monto_total_pagado' => $montoTotal,
                'estado' => $estadoInicial,
                'numero_operacion' => $datos['numero_operacion'] ?? null,
                'fecha_validacion' => $fechaVal,
                'observacion' => $datos['observacion'] ?? null,
            ]);

            if ($comprobante && $comprobante->isValid()) {
                DB::insert(
                    "INSERT INTO pago_comprobante (id_pago, mime, contenido) VALUES (?, ?, decode(?, 'base64'))",
                    [$pago->id_pago, $comprobante->getMimeType(), base64_encode($comprobante->get())]
                );
            }

            Auditoria::registrar(
                $idUsuario,
                'REGISTRAR_PAGO',
                'pago',
                $pago->id_pago,
                "Pago de S/ {$montoBase} (+recargo S/ {$recargo}) con {$metodo->nombre} para cotización {$cotizacion->codigo}. Estado: {$estadoInicial}"
            );

            return $pago;
        });
    }

    public function validar(int $idPago, int $idValidador, ?string $obs = null): Pago
    {
        return DB::transaction(function () use ($idPago, $idValidador, $obs) {
            $pago = Pago::whereKey($idPago)->lockForUpdate()->firstOrFail();

            if ($pago->estado !== 'PENDIENTE_VALIDACION') {
                throw new InvalidArgumentException("Solo se pueden validar pagos en estado PENDIENTE_VALIDACION.");
            }

            $pago->estado = 'VALIDADO';
            $pago->id_usuario_validacion = $idValidador;
            $pago->fecha_validacion = now();
            if (!empty($obs)) {
                $pago->observacion = ($pago->observacion ? $pago->observacion . " | " : "") . "Validación: " . $obs;
            }
            $pago->save();

            Auditoria::registrar(
                $idValidador,
                'VALIDAR_PAGO',
                'pago',
                $pago->id_pago,
                "Pago ID {$idPago} por S/ {$pago->monto_base} VALIDADO exitosamente."
            );

            return $pago;
        });
    }

    public function rechazar(int $idPago, string $motivo, int $idValidador): Pago
    {
        if (trim($motivo) === '') {
            throw new InvalidArgumentException("El motivo de rechazo es obligatorio.");
        }

        return DB::transaction(function () use ($idPago, $motivo, $idValidador) {
            $pago = Pago::whereKey($idPago)->lockForUpdate()->firstOrFail();

            if ($pago->estado !== 'PENDIENTE_VALIDACION') {
                throw new InvalidArgumentException("Solo se pueden rechazar pagos en estado PENDIENTE_VALIDACION.");
            }

            $pago->estado = 'RECHAZADO';
            $pago->id_usuario_validacion = $idValidador;
            $pago->fecha_validacion = now();
            $pago->observacion = ($pago->observacion ? $pago->observacion . " | " : "") . "RECHAZO: " . trim($motivo);
            $pago->save();

            Auditoria::registrar(
                $idValidador,
                'RECHAZAR_PAGO',
                'pago',
                $pago->id_pago,
                "Pago ID {$idPago} RECHAZADO. Motivo: {$motivo}"
            );

            return $pago;
        });
    }
}
