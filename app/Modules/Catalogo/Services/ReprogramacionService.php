<?php

namespace App\Modules\Catalogo\Services;

use App\Modules\Catalogo\Models\AvisoReprogramacion;
use App\Modules\Catalogo\Models\ReprogramacionSalida;
use App\Modules\Catalogo\Models\Salida;
use App\Modules\Seguridad\Models\Auditoria;
use App\Modules\Ventas\Models\Reserva;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

class ReprogramacionService
{
    /**
     * Registra el cambio junto con la edición de la salida, bajo el mismo bloqueo.
     */
    public function registrar(Salida $salida, string $horarioAnterior, string $horarioNuevo): void
    {
        $cambio = ReprogramacionSalida::create([
            'id_salida' => $salida->id_salida,
            'horario_anterior' => $horarioAnterior,
            'horario_nuevo' => $horarioNuevo,
            'registrado_en' => now(),
        ]);

        $reservas = Reserva::where('estado', 'CONFIRMADA')
            ->whereHas('detalles', fn ($detalle) => $detalle
                ->where('id_salida', $salida->id_salida)->where('estado', 'ACTIVO'))
            ->selectRaw('CAST(? AS integer) AS id_reprogramacion, id_reserva', [$cambio->id_reprogramacion]);

        DB::table('aviso_reprogramacion')->insertUsing(['id_reprogramacion', 'id_reserva'], $reservas->toBase());
    }

    public function pendientes(): int
    {
        return AvisoReprogramacion::pendiente()
            ->whereHas('reprogramacion', fn ($cambio) => $cambio->enSeguimiento())
            ->count();
    }

    public function cambiarConfirmacion(AvisoReprogramacion $aviso, bool $confirmado, int $idUsuario): void
    {
        DB::transaction(function () use ($aviso, $confirmado, $idUsuario) {
            // Mismo orden de bloqueo que el flujo de cancelación de reservas.
            Reserva::lockForUpdate()->findOrFail($aviso->id_reserva);
            Salida::lockForUpdate()->findOrFail($aviso->reprogramacion->id_salida);

            $vigente = AvisoReprogramacion::whereKey($aviso->id_aviso)->reservaActiva()
                ->whereHas('reprogramacion', fn ($cambio) => $cambio->enSeguimiento())
                ->first();

            if (!$vigente) {
                throw new InvalidArgumentException('El aviso ya no está vigente para esta reserva.');
            }

            if (($vigente->confirmado_en !== null) === $confirmado) {
                return;
            }

            $vigente->confirmado_en = $confirmado ? now() : null;
            $vigente->id_usuario_confirmacion = $confirmado ? $idUsuario : null;
            $vigente->save();

            Auditoria::registrar(
                $idUsuario,
                $confirmado ? 'CONFIRMAR_REPROGRAMACION' : 'REABRIR_REPROGRAMACION',
                'aviso_reprogramacion',
                $vigente->id_aviso,
                "Reserva {$vigente->id_reserva} para la reprogramación {$vigente->id_reprogramacion}."
            );
        });
    }

    public function prepararMensaje(ReprogramacionSalida $cambio, Reserva $reserva): array
    {
        $persona = $reserva->cotizacion->cliente->persona;
        $tour = $cambio->salida->producto->nombre;
        $anterior = $cambio->horario_anterior->format('d/m/Y \a \l\a\s H:i');
        $nuevo = $cambio->horario_nuevo->format('d/m/Y \a \l\a\s H:i');

        return [
            'texto' => "Hola, {$persona->nombreCompleto()}. Te saluda 18 Grados Sur.\n\n"
                . "La salida de {$tour} de tu reserva {$reserva->codigo} se reprogramó. "
                . "El horario anterior era el {$anterior}. El nuevo horario es el {$nuevo} (hora de Perú).\n\n"
                . "¿Puedes confirmarnos si este nuevo horario te acomoda? Gracias.",
            'telefono' => $this->telefonoWhatsApp($persona->telefono ?? ''),
        ];
    }

    private function telefonoWhatsApp(string $telefono): ?string
    {
        $telefono = trim($telefono);
        $numero = preg_replace('/[^0-9]/', '', $telefono);

        if (preg_match('/^9[0-9]{8}$/', $numero)) {
            return '51' . $numero;
        }
        if (preg_match('/^519[0-9]{8}$/', $numero)) {
            return $numero;
        }
        if (str_starts_with($telefono, '00')) {
            $numero = substr($numero, 2);
        } elseif (!str_starts_with($telefono, '+')) {
            return null;
        }

        return preg_match('/^[1-9][0-9]{7,14}$/', $numero) ? $numero : null;
    }
}
