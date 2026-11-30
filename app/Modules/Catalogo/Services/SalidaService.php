<?php

namespace App\Modules\Catalogo\Services;

use App\Modules\Catalogo\Models\ProductoTuristico;
use App\Modules\Catalogo\Models\Salida;
use App\Modules\Seguridad\Models\Auditoria;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;

class SalidaService
{
    public function __construct(private ReprogramacionService $reprogramaciones)
    {
    }

    public function listarSalidas(?string $desde = null, ?string $hasta = null, ?int $idProducto = null, ?string $estado = 'TODOS')
    {
        $query = DB::table('vw_disponibilidad_salida as v')
            ->join('salida as s', 's.id_salida', '=', 'v.id_salida')
            ->select('v.*', 's.observacion');

        if (!empty($desde)) {
            $query->whereDate('v.fecha', '>=', $desde);
        }

        if (!empty($hasta)) {
            $query->whereDate('v.fecha', '<=', $hasta);
        }

        if (!empty($idProducto) && $idProducto > 0) {
            $query->where('v.id_producto', $idProducto);
        }

        if (!empty($estado) && $estado !== 'TODOS') {
            $query->where('v.estado', $estado);
        }

        return $query->orderBy('v.fecha', 'desc')
                     ->orderBy('v.hora', 'asc')
                     ->paginate(15);
    }

    /**
     * CU12 flujo 1a – Editar salida: fecha, hora y observación. No se permite si está CANCELADA o FINALIZADA
     * y se vuelve a validar la duplicidad (RN06). La capacidad se cambia con CU13.
     */
    public function editarSalida(int $idSalida, array $datos, int $idUsuario): Salida
    {
        $datos = $this->validarHorario($datos);

        return DB::transaction(function () use ($idSalida, $datos, $idUsuario) {
            $salida = Salida::whereKey($idSalida)->lockForUpdate()->firstOrFail();

            if (in_array($salida->estado, ['CANCELADA', 'FINALIZADA'], true)) {
                throw new \InvalidArgumentException("No se puede editar una salida {$salida->estado}.");
            }

            ProductoTuristico::whereKey($salida->id_producto)->lockForUpdate()->firstOrFail();
            $this->verificarHorarioDisponible($salida->id_producto, $datos, $idSalida);
            $horarioAnterior = $salida->fecha->format('Y-m-d') . ' ' . $salida->hora;
            $horarioNuevo = $datos['fecha'] . ' ' . $datos['hora'];
            $salida->fill($datos);
            $salida->save();

            if ($horarioAnterior !== $horarioNuevo) {
                $this->reprogramaciones->registrar($salida, $horarioAnterior, $horarioNuevo);
            }

            $antes = substr($horarioAnterior, 0, 16);

            $ocupados = (int) $salida->disponibilidad->ocupados;
            Auditoria::registrar(
                $idUsuario,
                'EDITAR_SALIDA',
                'salida',
                $salida->id_salida,
                "Salida editada: {$antes} → {$datos['fecha']} " . substr($datos['hora'], 0, 5)
                . ($ocupados > 0 ? " (afecta a {$ocupados} pasajero(s) reservados)" : '')
            );

            return $salida;
        });
    }

    public function programarSalida(array $datos, int $idUsuario): Salida
    {
        $idProducto = filter_var($datos['id_producto'] ?? null, FILTER_VALIDATE_INT);
        $capacidad = filter_var($datos['capacidad'] ?? 17, FILTER_VALIDATE_INT);
        if ($idProducto === false || $idProducto <= 0) {
            throw new \InvalidArgumentException('Seleccione el producto turístico de la salida.');
        }
        if ($capacidad === false || $capacidad < 1 || $capacidad > 32767) {
            throw new \InvalidArgumentException('La capacidad debe ser un número entero entre 1 y 32767.');
        }
        $datos = $this->validarHorario($datos);

        return DB::transaction(function () use ($idProducto, $capacidad, $datos, $idUsuario) {
            $producto = ProductoTuristico::whereKey($idProducto)->where('activo', true)->lockForUpdate()->first();
            if (!$producto) {
                throw new \InvalidArgumentException('Seleccione un producto activo para programar la salida.');
            }
            $this->verificarHorarioDisponible($idProducto, $datos);

            $salida = Salida::create($datos + [
                'id_producto' => $idProducto,
                'capacidad' => $capacidad,
                'estado' => 'PROGRAMADA',
            ]);

            Auditoria::registrar(
                $idUsuario,
                'PROGRAMAR_SALIDA',
                'salida',
                $salida->id_salida,
                "Salida programada para {$datos['fecha']} {$datos['hora']} (Capacidad: {$capacidad})"
            );

            return $salida;
        });
    }

    private function validarHorario(array $datos): array
    {
        $validacion = Validator::make($datos, [
            'fecha' => 'required|date_format:Y-m-d',
            'hora' => 'required|date_format:H:i,H:i:s',
            'observacion' => 'nullable|string|max:500',
        ], [
            'fecha.required' => 'Ingrese la fecha de la salida.',
            'hora.required' => 'Ingrese la hora de la salida.',
            'fecha.date_format' => 'Formato de fecha u hora inválido.',
            'hora.date_format' => 'Formato de fecha u hora inválido.',
            'observacion.max' => 'La observación no debe superar 500 caracteres.',
        ]);

        if ($validacion->fails()) {
            throw new \InvalidArgumentException($validacion->errors()->first());
        }

        $horario = $validacion->validated();
        $horario['hora'] = strlen($horario['hora']) === 5 ? $horario['hora'] . ':00' : $horario['hora'];

        return $horario + ['observacion' => null];
    }

    private function verificarHorarioDisponible(int $idProducto, array $datos, ?int $idSalida = null): void
    {
        $duplicada = Salida::where('id_producto', $idProducto)
            ->where('fecha', $datos['fecha'])
            ->where('hora', $datos['hora'])
            ->where('estado', '<>', 'CANCELADA')
            ->when($idSalida !== null, fn ($query) => $query->where('id_salida', '<>', $idSalida))
            ->exists();

        if ($duplicada) {
            throw new \InvalidArgumentException('Ya existe otra salida de este tour en la misma fecha y hora.');
        }
    }

    public function cambiarCapacidad(int $idSalida, int $nuevaCapacidad, string $motivo, int $idUsuario): Salida
    {
        if ($nuevaCapacidad < 1 || $nuevaCapacidad > 32767) {
            throw new \InvalidArgumentException('La capacidad debe estar entre 1 y 32767.');
        }

        if (empty(trim($motivo))) {
            throw new \InvalidArgumentException('Debe ingresar el motivo del cambio de capacidad.');
        }

        return DB::transaction(function () use ($idSalida, $nuevaCapacidad, $motivo, $idUsuario) {
            // Bloqueo pesimista de salida
            $salida = Salida::where('id_salida', $idSalida)->lockForUpdate()->firstOrFail();

            if (in_array($salida->estado, ['CANCELADA', 'FINALIZADA'])) {
                throw new \InvalidArgumentException('No se puede modificar la capacidad de una salida cancelada o finalizada.');
            }

            $capacidadAnterior = $salida->capacidad;
            if ($nuevaCapacidad === $capacidadAnterior) {
                throw new \InvalidArgumentException('La nueva capacidad debe ser distinta de la capacidad actual.');
            }

            $ocupados = $salida->disponibilidad->ocupados;

            if ($nuevaCapacidad < $ocupados) {
                throw new \InvalidArgumentException("La nueva capacidad ({$nuevaCapacidad}) no puede ser menor a los {$ocupados} cupos actualmente ocupados.");
            }

            $salida->capacidad = $nuevaCapacidad;
            $salida->estado = ($nuevaCapacidad == $ocupados) ? 'COMPLETA' : 'PROGRAMADA';
            $salida->save();

            Auditoria::registrar(
                $idUsuario,
                'CAMBIO_CAPACIDAD',
                'salida',
                $salida->id_salida,
                "Capacidad anterior: {$capacidadAnterior} | Nueva capacidad: {$nuevaCapacidad} | Motivo: {$motivo}"
            );

            return $salida;
        });
    }

    public function cancelarSalida(int $idSalida, string $motivo, int $idUsuario): Salida
    {
        if (empty(trim($motivo))) {
            throw new \InvalidArgumentException('Debe ingresar el motivo de cancelación de la salida.');
        }

        return DB::transaction(function () use ($idSalida, $motivo, $idUsuario) {
            $salida = Salida::where('id_salida', $idSalida)->lockForUpdate()->firstOrFail();

            if (in_array($salida->estado, ['CANCELADA', 'FINALIZADA'], true)) {
                throw new \InvalidArgumentException("No se puede cancelar una salida {$salida->estado}.");
            }

            // RN08: Solo cancelar si no tiene cupos ocupados
            $ocupados = $salida->disponibilidad->ocupados;
            if ($ocupados > 0) {
                throw new \InvalidArgumentException("No se puede cancelar una salida que tiene {$ocupados} pasajeros con reserva.");
            }

            $estadoAnterior = $salida->estado;
            $salida->estado = 'CANCELADA';
            $nota = ($salida->observacion ? $salida->observacion . ' | ' : '') . "CANCELADA: {$motivo}";
            $salida->observacion = mb_substr($nota, 0, 500);
            $salida->save();

            Auditoria::registrar(
                $idUsuario,
                'CANCELAR_SALIDA',
                'salida',
                $salida->id_salida,
                "Estado anterior: {$estadoAnterior} | Nuevo estado: CANCELADA | Motivo: {$motivo}"
            );

            return $salida;
        });
    }
}
