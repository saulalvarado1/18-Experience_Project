<?php

namespace App\Modules\WhatsApp\Services;

use App\Modules\Seguridad\Models\Usuario;
use App\Modules\WhatsApp\Models\WhatsAppActivityLog;

class WhatsAppAudit
{
    public function record(?Usuario $user, string $action, string $type, ?string $entity = null, ?int $id = null, ?string $phone = null): void
    {
        WhatsAppActivityLog::create([
            'id_usuario' => $user?->id_usuario, 'rol' => $user?->rol->nombre ?? 'VISITANTE',
            'tipo' => $type, 'entidad' => $entity, 'id_entidad' => $id,
            'plantilla' => array_key_exists($type, WhatsAppDefaults::templates()) ? $type : null,
            'proveedor' => 'click_to_chat', 'modo_prueba' => (bool) config('whatsapp.test_mode'),
            'destinatario' => $phone ? (new WhatsAppPhoneNormalizer)->mask($phone) : null,
            'accion' => $action, 'resultado' => $action === 'FALLO_GENERACION' ? 'BLOQUEADO' : ($action === 'GENERADO' ? 'PREPARADO' : 'REGISTRADO'),
            'fecha_hora' => now(),
        ]);
    }
}
