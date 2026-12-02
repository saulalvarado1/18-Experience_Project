<?php

namespace App\Modules\Catalogo\Models;

use App\Modules\Clientes\Models\Cliente;
use App\Modules\Ventas\Models\Cotizacion;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

class ListaEsperaSalida extends Model
{
    protected $table = 'lista_espera_salida';
    protected $primaryKey = 'id_espera';
    public $timestamps = false;

    protected $fillable = ['id_salida', 'id_cliente', 'pasajeros', 'inscrito_en'];

    protected $casts = [
        'pasajeros' => 'integer',
        'inscrito_en' => 'datetime',
        'retirado_en' => 'datetime',
    ];

    public function salida()
    {
        return $this->belongsTo(Salida::class, 'id_salida');
    }

    public function cliente()
    {
        return $this->belongsTo(Cliente::class, 'id_cliente');
    }

    public function cotizacion()
    {
        return $this->belongsTo(Cotizacion::class, 'id_cotizacion');
    }

    public function scopePendiente(Builder $query): Builder
    {
        return $query->whereNull('lista_espera_salida.id_cotizacion')
            ->whereNull('lista_espera_salida.retirado_en');
    }
}
