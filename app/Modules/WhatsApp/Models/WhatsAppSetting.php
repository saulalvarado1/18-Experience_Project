<?php

namespace App\Modules\WhatsApp\Models;

use Illuminate\Database\Eloquent\Model;

class WhatsAppSetting extends Model
{
    protected $table = 'whatsapp_configuracion';

    protected $primaryKey = 'id_configuracion';

    public $timestamps = false;

    protected $guarded = [];

    protected $casts = ['activo' => 'boolean', 'dias_laborables' => 'array', 'actualizado_en' => 'datetime'];
}
