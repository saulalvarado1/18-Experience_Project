<?php

namespace App\Modules\WhatsApp\Models;

use App\Modules\Seguridad\Models\Usuario;
use Illuminate\Database\Eloquent\Model;

class WhatsAppActivityLog extends Model
{
    protected $table = 'whatsapp_actividad';

    protected $primaryKey = 'id_actividad';

    public $timestamps = false;

    protected $guarded = [];

    protected $casts = ['modo_prueba' => 'boolean', 'fecha_hora' => 'datetime'];

    public function usuario()
    {
        return $this->belongsTo(Usuario::class, 'id_usuario');
    }
}
