<?php

namespace App\Modules\WhatsApp\Contracts;

/** Contrato futuro. Ninguna implementación actual envía mensajes ni acepta webhooks. */
interface WhatsAppCloudTransportInterface
{
    public function sendText(string $recipient, string $text, string $consentId, string $idempotencyKey): void;

    public function sendApprovedTemplate(string $recipient, string $templateId, array $parameters, string $consentId, string $idempotencyKey): void;

    /** Media: document, image o sticker. El identificador debe provenir de almacenamiento autorizado. */
    public function sendMedia(string $recipient, string $mediaType, string $mediaId, string $consentId, string $idempotencyKey): void;

    public function verifyWebhook(string $rawBody, string $signature): void;

    public function processWebhook(array $event): void;
}
