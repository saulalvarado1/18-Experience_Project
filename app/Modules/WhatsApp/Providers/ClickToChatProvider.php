<?php

namespace App\Modules\WhatsApp\Providers;

use App\Modules\WhatsApp\Contracts\WhatsAppProviderInterface;
use App\Modules\WhatsApp\Services\WhatsAppPhoneNormalizer;
use App\Modules\WhatsApp\Services\WhatsAppText;

class ClickToChatProvider implements WhatsAppProviderInterface
{
    public function link(string $phone, string $message): string
    {
        $phone = (new WhatsAppPhoneNormalizer)->normalize($phone);
        WhatsAppText::validate($message);

        return 'https://api.whatsapp.com/send?phone='.rawurlencode($phone).'&text='.rawurlencode($message);
    }
}
