<?php

namespace App\Modules\WhatsApp\Providers;

use App\Modules\WhatsApp\Contracts\WhatsAppProviderInterface;
use LogicException;

class WhatsAppCloudApiProvider implements WhatsAppProviderInterface
{
    public function link(string $phone, string $message): string
    {
        throw new LogicException('WhatsApp Cloud API requiere una integración y autorización futuras.');
    }
}
