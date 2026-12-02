<?php

namespace App\Modules\WhatsApp\Contracts;

interface WhatsAppProviderInterface
{
    /** Preparar un enlace no prueba el envío, entrega o lectura del mensaje. */
    public function link(string $phone, string $message): string;

    public function conversation(string $phone): string;
}
