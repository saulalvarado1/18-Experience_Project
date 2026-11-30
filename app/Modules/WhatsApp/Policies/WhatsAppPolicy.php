<?php

namespace App\Modules\WhatsApp\Policies;

use App\Modules\Seguridad\Models\Usuario;

class WhatsAppPolicy
{
    public function administer(Usuario $user): bool
    {
        return $user->activo && $user->tieneRol('GERENTE');
    }
}
