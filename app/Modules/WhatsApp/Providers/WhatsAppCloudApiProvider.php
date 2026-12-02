<?php

namespace App\Modules\WhatsApp\Providers;

use App\Modules\WhatsApp\Contracts\WhatsAppCloudTransportInterface;
use App\Modules\WhatsApp\Contracts\WhatsAppProviderInterface;
use LogicException;

class WhatsAppCloudApiProvider implements WhatsAppCloudTransportInterface, WhatsAppProviderInterface
{
    public function link(string $phone, string $message): string
    {
        $this->unavailable();
    }

    public function sendText(string $recipient, string $text, string $consentId, string $idempotencyKey): void
    {
        $this->unavailable();
    }

    public function conversation(string $phone): string
    {
        $this->unavailable();
    }

    public function sendApprovedTemplate(string $recipient, string $templateId, array $parameters, string $consentId, string $idempotencyKey): void
    {
        $this->unavailable();
    }

    public function sendMedia(string $recipient, string $mediaType, string $mediaId, string $consentId, string $idempotencyKey): void
    {
        $this->unavailable();
    }

    public function verifyWebhook(string $rawBody, string $signature): void
    {
        $this->unavailable();
    }

    public function processWebhook(array $event): void
    {
        $this->unavailable();
    }

    private function unavailable(): never
    {
        throw new LogicException('WhatsApp Cloud API requiere una integración y autorización futuras.');
    }
}
