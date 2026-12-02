<?php

namespace App\Modules\WhatsApp\Providers;

use App\Modules\WhatsApp\Contracts\WhatsAppProviderInterface;
use App\Modules\WhatsApp\Services\WhatsAppPhoneNormalizer;
use App\Modules\WhatsApp\Services\WhatsAppText;

class ClickToChatProvider implements WhatsAppProviderInterface
{
    public function link(string $phone, string $message): string
    {
        WhatsAppText::validate($message);

        return $this->build($phone, $message);
    }

    public function conversation(string $phone): string
    {
        return $this->build($phone, null);
    }

    private function build(string $phone, ?string $message): string
    {
        $phone = (new WhatsAppPhoneNormalizer)->normalize($phone);

        return 'https://api.whatsapp.com/send?phone='.rawurlencode($phone)
            .($message === null ? '' : '&text='.rawurlencode($message));
    }
}
