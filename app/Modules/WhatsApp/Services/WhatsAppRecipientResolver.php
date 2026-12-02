<?php

namespace App\Modules\WhatsApp\Services;

use App\Modules\Catalogo\Models\ProductoTuristico;
use App\Modules\Seguridad\Models\Usuario;
use App\Modules\Ventas\Models\Cotizacion;
use App\Modules\WhatsApp\Models\WhatsAppSetting;
use Illuminate\Database\Eloquent\Model;

class WhatsAppRecipientResolver
{
    public function resolve(?Usuario $user, ?Model $record, WhatsAppSetting $settings): string
    {
        $normalizer = new WhatsAppPhoneNormalizer;
        if (config('whatsapp.test_mode')) {
            return $normalizer->normalize(config('whatsapp.test_number'));
        }
        if ($user?->tieneRol('CLIENTE') || ! $record || $record instanceof ProductoTuristico) {
            return $normalizer->normalize($settings->numero_comercial ?: config('whatsapp.business_number'));
        }
        $quote = $record instanceof Cotizacion ? $record : $record->cotizacion;

        return $normalizer->normalize($quote->cliente->persona->telefono);
    }
}
