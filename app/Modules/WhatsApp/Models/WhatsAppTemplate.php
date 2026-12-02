<?php

namespace App\Modules\WhatsApp\Models;

use Illuminate\Database\Eloquent\Model;

class WhatsAppTemplate extends Model
{
    protected $table = 'whatsapp_plantilla';

    protected $primaryKey = 'id_plantilla';

    public $timestamps = false;

    protected $guarded = [];

    protected $casts = ['activo' => 'boolean', 'actualizado_en' => 'datetime'];
}
