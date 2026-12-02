<?php

namespace App\Modules\Catalogo\Models;

use App\Modules\Seguridad\Models\Usuario;
use App\Modules\Ventas\Models\Reserva;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

class AvisoReprogramacion extends Model
{
    protected $table = 'aviso_reprogramacion';
    protected $primaryKey = 'id_aviso';
    public $timestamps = false;

    protected $casts = ['confirmado_en' => 'datetime'];

    public function reprogramacion()
    {
        return $this->belongsTo(ReprogramacionSalida::class, 'id_reprogramacion');
    }

    public function reserva()
    {
        return $this->belongsTo(Reserva::class, 'id_reserva');
    }

    public function usuarioConfirmacion()
    {
        return $this->belongsTo(Usuario::class, 'id_usuario_confirmacion');
    }

    public function scopeReservaActiva(Builder $query): Builder
    {
        return $query->whereHas('reserva', fn ($reserva) => $reserva->where('estado', 'CONFIRMADA'))
            ->whereExists(fn ($detalle) => $detalle->selectRaw('1')->from('detalle_reserva')
                ->join('reprogramacion_salida', 'reprogramacion_salida.id_salida', '=', 'detalle_reserva.id_salida')
                ->whereColumn('reprogramacion_salida.id_reprogramacion', 'aviso_reprogramacion.id_reprogramacion')
                ->whereColumn('detalle_reserva.id_reserva', 'aviso_reprogramacion.id_reserva')
                ->where('detalle_reserva.estado', 'ACTIVO'));
    }

    public function scopePendiente(Builder $query): Builder
    {
        return $query->reservaActiva()->whereNull('confirmado_en');
    }
}
