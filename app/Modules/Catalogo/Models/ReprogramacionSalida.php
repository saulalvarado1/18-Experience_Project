<?php

namespace App\Modules\Catalogo\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

class ReprogramacionSalida extends Model
{
    protected $table = 'reprogramacion_salida';
    protected $primaryKey = 'id_reprogramacion';
    public $timestamps = false;

    protected $fillable = ['id_salida', 'horario_anterior', 'horario_nuevo', 'registrado_en'];

    protected $casts = [
        'horario_anterior' => 'datetime',
        'horario_nuevo' => 'datetime',
        'registrado_en' => 'datetime',
    ];

    public function salida()
    {
        return $this->belongsTo(Salida::class, 'id_salida');
    }

    public function avisos()
    {
        return $this->hasMany(AvisoReprogramacion::class, 'id_reprogramacion');
    }

    public function scopeEnSeguimiento(Builder $query): Builder
    {
        return $query->where('horario_nuevo', '>', now())
            ->whereHas('salida', fn ($salida) => $salida->whereIn('estado', ['PROGRAMADA', 'COMPLETA']))
            ->whereNotExists(fn ($posterior) => $posterior->selectRaw('1')
                ->from('reprogramacion_salida as posterior')
                ->whereColumn('posterior.id_salida', 'reprogramacion_salida.id_salida')
                ->whereColumn('posterior.id_reprogramacion', '>', 'reprogramacion_salida.id_reprogramacion'));
    }
}
