<?php

namespace App\Modules\Catalogo\Services;

use App\Modules\Catalogo\Models\Salida;
use App\Modules\Seguridad\Models\Auditoria;
use Illuminate\Database\Query\Builder;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

class AsistenciaService
{
    public function consultar(Salida $salida): array
    {
        $cierre = DB::table('abordaje_salida as cierre')
            ->join('usuario', 'usuario.id_usuario', '=', 'cierre.id_usuario')
            ->where('cierre.id_salida', $salida->id_salida)
            ->first(['cierre.horario', 'cierre.cerrado_en', 'cierre.manifiesto', 'usuario.nombre_usuario']);

        $pasajeros = $cierre
            ? collect(json_decode($cierre->manifiesto, true, flags: JSON_THROW_ON_ERROR))
            : $this->pasajeros($salida->id_salida);
        $totales = $this->contarEstados($pasajeros);

        return [
            'cierre' => $cierre,
            'pasajeros' => $pasajeros,
            'totales' => $totales,
            'editable' => !$cierre && $this->salidaActiva($salida),
        ];
    }

    public function marcar(Salida $salida, int $idDetalle, int $idPersona, string $estado, int $idUsuario): void
    {
        DB::transaction(function () use ($salida, $idDetalle, $idPersona, $estado, $idUsuario) {
            $salida = Salida::lockForUpdate()->findOrFail($salida->id_salida);
            if ($this->abordajeCerrado($salida->id_salida)) {
                throw new InvalidArgumentException('El abordaje ya está cerrado.');
            }
            $this->verificarSalidaActiva($salida);

            $pasajero = $this->manifiesto($salida->id_salida)
                ->where('pasajero.id_detalle_reserva', $idDetalle)
                ->where('pasajero.id_persona', $idPersona)
                ->first();

            if (!$pasajero) {
                throw new InvalidArgumentException('El pasajero no pertenece a una reserva activa de esta salida.');
            }
            if ($pasajero->estado === $estado) {
                return;
            }

            $clave = ['id_detalle_reserva' => $idDetalle, 'id_persona' => $idPersona];
            if ($estado === 'PENDIENTE') {
                DB::table('asistencia_pasajero')->where($clave)->delete();
            } else {
                DB::table('asistencia_pasajero')->upsert($clave + [
                    'estado' => $estado,
                    'registrado_en' => now(),
                    'id_usuario' => $idUsuario,
                ], ['id_detalle_reserva', 'id_persona'], ['estado', 'registrado_en', 'id_usuario']);
            }

            Auditoria::registrar($idUsuario, 'MARCAR_ASISTENCIA', 'salida', $salida->id_salida,
                "Persona {$idPersona} de la reserva {$pasajero->codigo_reserva}: {$estado}.");
        });
    }

    public function cerrar(Salida $salida, int $idUsuario): void
    {
        DB::transaction(function () use ($salida, $idUsuario) {
            $salida = Salida::lockForUpdate()->findOrFail($salida->id_salida);
            if ($this->abordajeCerrado($salida->id_salida)) {
                return;
            }
            $this->verificarSalidaActiva($salida);

            $pasajeros = $this->pasajeros($salida->id_salida);
            if ($pasajeros->isEmpty()) {
                throw new InvalidArgumentException('La salida no tiene pasajeros de reservas confirmadas.');
            }

            $totales = $this->contarEstados($pasajeros);
            if ($totales['pendientes'] > 0) {
                throw new InvalidArgumentException('Marca a todos los pasajeros antes de cerrar el abordaje.');
            }

            DB::table('abordaje_salida')->insert([
                'id_salida' => $salida->id_salida,
                'horario' => $salida->fecha->format('Y-m-d') . ' ' . $salida->hora,
                'cerrado_en' => now(),
                'id_usuario' => $idUsuario,
                'manifiesto' => json_encode($pasajeros->all(), JSON_THROW_ON_ERROR),
            ]);

            Auditoria::registrar($idUsuario, 'CERRAR_ABORDAJE', 'salida', $salida->id_salida,
                "Abordaje cerrado con {$totales['presentes']} presentes y {$totales['ausentes']} ausentes.");
        });
    }

    private function manifiesto(int $idSalida): Builder
    {
        // La marca sigue a la persona del servicio aunque se vuelva a guardar la lista de pasajeros.
        return DB::table('reserva_pasajero as pasajero')
            ->join('detalle_reserva as detalle', 'detalle.id_detalle_reserva', '=', 'pasajero.id_detalle_reserva')
            ->join('reserva', 'reserva.id_reserva', '=', 'detalle.id_reserva')
            ->join('persona', 'persona.id_persona', '=', 'pasajero.id_persona')
            ->leftJoin('asistencia_pasajero as asistencia', fn ($join) => $join
                ->on('asistencia.id_detalle_reserva', '=', 'pasajero.id_detalle_reserva')
                ->on('asistencia.id_persona', '=', 'pasajero.id_persona'))
            ->where('detalle.id_salida', $idSalida)
            ->where('detalle.estado', 'ACTIVO')
            ->where('reserva.estado', 'CONFIRMADA')
            ->select('pasajero.id_detalle_reserva', 'pasajero.id_persona', 'reserva.codigo as codigo_reserva')
            ->selectRaw("trim(concat_ws(' ', persona.nombres, persona.apellidos)) as nombre, coalesce(asistencia.estado, 'PENDIENTE') as estado")
            ->orderBy('reserva.id_reserva')
            ->orderBy('pasajero.id_reserva_pasajero');
    }

    private function pasajeros(int $idSalida): Collection
    {
        return $this->manifiesto($idSalida)->get()->map(fn ($pasajero) => (array) $pasajero);
    }

    private function contarEstados(Collection $pasajeros): array
    {
        $conteo = $pasajeros->countBy('estado');

        return [
            'total' => $pasajeros->count(),
            'presentes' => $conteo->get('PRESENTE', 0),
            'ausentes' => $conteo->get('AUSENTE', 0),
            'pendientes' => $conteo->get('PENDIENTE', 0),
        ];
    }

    private function abordajeCerrado(int $idSalida): bool
    {
        return DB::table('abordaje_salida')->where('id_salida', $idSalida)->exists();
    }

    private function salidaActiva(Salida $salida): bool
    {
        return in_array($salida->estado, ['PROGRAMADA', 'COMPLETA'], true);
    }

    private function verificarSalidaActiva(Salida $salida): void
    {
        if (!$this->salidaActiva($salida)) {
            throw new InvalidArgumentException('La salida debe estar activa para registrar asistencia o cerrar el abordaje.');
        }
    }
}
