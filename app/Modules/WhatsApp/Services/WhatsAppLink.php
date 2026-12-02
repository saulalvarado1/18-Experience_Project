<?php

namespace App\Modules\WhatsApp\Services;

use InvalidArgumentException;

class WhatsAppLink
{
    /** Devuelve parámetros ya decodificados una sola vez; nunca una URL del navegador. */
    public static function parameters(string $url, bool $withMessage = true): array
    {
        $parts = parse_url($url);
        if (! is_array($parts) || ($parts['scheme'] ?? null) !== 'https'
            || ($parts['host'] ?? null) !== 'api.whatsapp.com' || ($parts['path'] ?? null) !== '/send'
            || array_intersect(['user', 'pass', 'port', 'fragment'], array_keys($parts))) {
            throw new InvalidArgumentException('El destino de WhatsApp no está autorizado.');
        }
        $query = $parts['query'] ?? '';
        $pairs = explode('&', $query);
        foreach ($pairs as $pair) {
            if (! preg_match('/^(phone|text)=/', $pair)) {
                throw new InvalidArgumentException('Parámetros de WhatsApp no autorizados.');
            }
        }
        parse_str($query, $parameters);
        $expectedKeys = $withMessage ? ['phone', 'text'] : ['phone'];
        if (count($pairs) !== count($expectedKeys) || count($parameters) !== count($expectedKeys)
            || array_diff(array_keys($parameters), $expectedKeys)
            || ! is_string($parameters['phone'] ?? null) || ($withMessage && ! is_string($parameters['text'] ?? null))
            || ! preg_match('/^[1-9][0-9]{7,14}$/D', $parameters['phone'])
            || (new WhatsAppPhoneNormalizer)->normalize($parameters['phone']) !== $parameters['phone']) {
            throw new InvalidArgumentException('Parámetros de WhatsApp inválidos o duplicados.');
        }
        if ($withMessage) {
            WhatsAppText::validate($parameters['text']);
        }

        return $parameters;
    }
}
