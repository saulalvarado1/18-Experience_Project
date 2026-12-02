<?php

namespace App\Modules\Catalogo\Services;

use App\Modules\Catalogo\Models\ListaEsperaSalida;
use App\Modules\Catalogo\Models\Salida;
use App\Modules\Clientes\Models\Cliente;
use App\Modules\Seguridad\Models\Auditoria;
use App\Modules\Ventas\Models\Cotizacion;
use App\Modules\Ventas\Services\CotizacionService;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

class ListaEsperaService
{
    public function __construct(private CotizacionService $cotizaciones)
    {
    }

    public function admiteInscripciones(Salida $salida): bool
    {
        return $salida->producto->activo
            && in_array($salida->estado, ['PROGRAMADA', 'COMPLETA'], true)
            && $salida->fecha->setTimeFromTimeString($salida->hora)->isFuture();
    }

    public function avisos(): Collection
    {
        return $this->candidatos()
            ->selectRaw('DISTINCT ON (lista_espera_salida.id_salida) lista_espera_salida.id_espera')
            ->orderBy('lista_espera_salida.id_salida')
            ->orderBy('lista_espera_salida.id_espera')
            ->pluck('lista_espera_salida.id_espera');
    }

    public function inscribir(int $idSalida, int $idCliente, int $pasajeros, int $idUsuario): void
    {
        DB::transaction(function () use ($idSalida, $idCliente, $pasajeros, $idUsuario) {
            $salida = Salida::with('producto')->lockForUpdate()->findOrFail($idSalida);
            if (!$this->admiteInscripciones($salida)) {
                throw new InvalidArgumentException('La salida debe estar activa y tener fecha y hora futuras.');
            }

            if (!Cliente::whereKey($idCliente)->where('activo', true)->exists()) {
                throw new InvalidArgumentException('Selecciona un cliente activo.');
            }
            if ($pasajeros < $salida->producto->minimo_pasajeros || $pasajeros > $salida->capacidad) {
                throw new InvalidArgumentException('El grupo debe cumplir el mínimo del tour y la capacidad de la salida.');
            }
            if ($salida->disponibilidad->disponibles >= $pasajeros) {
                throw new InvalidArgumentException('Ya hay cupos para todo el grupo. Puedes crear una cotización.');
            }
            if (ListaEsperaSalida::pendiente()->where('id_salida', $idSalida)->where('id_cliente', $idCliente)->exists()) {
                throw new InvalidArgumentException('El cliente ya está en espera para esta salida.');
            }

            $espera = ListaEsperaSalida::create([
                'id_salida' => $idSalida,
                'id_cliente' => $idCliente,
                'pasajeros' => $pasajeros,
                'inscrito_en' => now(),
            ]);

            Auditoria::registrar($idUsuario, 'INSCRIBIR_ESPERA', 'lista_espera_salida', $espera->id_espera,
                "Cliente {$idCliente} en espera para la salida {$idSalida} con {$pasajeros} pasajeros.");
        });
    }

    public function retirar(ListaEsperaSalida $espera, int $idUsuario): void
    {
        DB::transaction(function () use ($espera, $idUsuario) {
            $actualizados = ListaEsperaSalida::pendiente()->whereKey($espera->id_espera)
                ->update(['retirado_en' => now()]);
            if (!$actualizados) {
                throw new InvalidArgumentException('Esta solicitud ya se atendió o se retiró.');
            }

            Auditoria::registrar($idUsuario, 'RETIRAR_ESPERA', 'lista_espera_salida', $espera->id_espera,
                "Solicitud retirada de la salida {$espera->id_salida}.");
        });
    }

    public function cotizar(ListaEsperaSalida $espera, int $idUsuario): Cotizacion
    {
        return DB::transaction(function () use ($espera, $idUsuario) {
            $salida = Salida::lockForUpdate()->findOrFail($espera->id_salida);
            $espera = ListaEsperaSalida::lockForUpdate()->findOrFail($espera->id_espera);

            $primerGrupo = $this->candidatos()
                ->where('lista_espera_salida.id_salida', $salida->id_salida)
                ->orderBy('lista_espera_salida.id_espera')
                ->value('lista_espera_salida.id_espera');

            if ((int) $primerGrupo !== (int) $espera->id_espera) {
                throw new InvalidArgumentException('Los cupos ya no alcanzan para este grupo o hay otro grupo con prioridad.');
            }

            $cotizacion = $this->cotizaciones->crear(['id_cliente' => $espera->id_cliente], [[
                'id_producto' => $salida->id_producto,
                'id_salida' => $salida->id_salida,
                'cantidad_pasajeros' => $espera->pasajeros,
            ]], $idUsuario);

            $espera->id_cotizacion = $cotizacion->id_cotizacion;
            $espera->save();

            Auditoria::registrar($idUsuario, 'COTIZAR_ESPERA', 'lista_espera_salida', $espera->id_espera,
                "Cotización {$cotizacion->codigo} emitida desde la lista de espera.");

            return $cotizacion;
        });
    }

    private function candidatos(): Builder
    {
        return ListaEsperaSalida::pendiente()
            ->join('vw_disponibilidad_salida as cupos', 'cupos.id_salida', '=', 'lista_espera_salida.id_salida')
            ->join('producto_turistico as producto', 'producto.id_producto', '=', 'cupos.id_producto')
            ->join('cliente', 'cliente.id_cliente', '=', 'lista_espera_salida.id_cliente')
            ->where('cliente.activo', true)
            ->where('producto.activo', true)
            ->where('cupos.estado', 'PROGRAMADA')
            ->whereRaw('cupos.fecha + cupos.hora > ?', [now()->format('Y-m-d H:i:s')])
            ->whereColumn('lista_espera_salida.pasajeros', '<=', 'cupos.cupos_disponibles')
            ->whereColumn('lista_espera_salida.pasajeros', '>=', 'producto.minimo_pasajeros');
    }
}
