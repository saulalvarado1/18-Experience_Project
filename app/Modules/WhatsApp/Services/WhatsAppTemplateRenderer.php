<?php

namespace App\Modules\WhatsApp\Services;

use InvalidArgumentException;

class WhatsAppTemplateRenderer
{
    public const VARIABLES = ['nombre_empresa', 'nombre_cliente', 'codigo_cotizacion', 'codigo_reserva', 'codigo_voucher', 'nombre_paquete', 'destino', 'fecha_salida', 'hora_salida', 'punto_encuentro', 'cantidad_pasajeros', 'importe_total', 'importe_pagado', 'saldo_pendiente', 'enlace_autorizado', 'horario_atencion', 'itinerario'];

    public function validate(string $template): void
    {
        WhatsAppText::validate($template);
        preg_match_all('/\{\{\s*([a-z_]+)\s*\}\}/', $template, $matches);
        if (array_diff($matches[1], self::VARIABLES)
            || preg_match('/[{}]|<|>|https?:\/\/|www\./iu', preg_replace('/\{\{\s*[a-z_]+\s*\}\}/', '', $template))) {
            throw new InvalidArgumentException('La plantilla contiene variables, código o enlaces no permitidos.');
        }
    }

    public function render(string $template, array $values): string
    {
        $this->validate($template);
        $lines = [];
        foreach (explode("\n", str_replace("\r\n", "\n", $template)) as $line) {
            preg_match_all('/\{\{\s*([a-z_]+)\s*\}\}/', $line, $matches);
            foreach ($matches[1] as $name) {
                if (! isset($values[$name]) || trim((string) $values[$name]) === '') {
                    continue 2; // Omite toda la línea opcional, sin placeholders visibles.
                }
            }
            $lines[] = preg_replace_callback('/\{\{\s*([a-z_]+)\s*\}\}/', fn ($m) => (string) $values[$m[1]], $line);
        }
        $message = trim(preg_replace('/\n{3,}/', "\n\n", implode("\n", $lines)));
        if (str_contains($message, '{{') || str_contains($message, '}}')) {
            throw new InvalidArgumentException('El contexto contiene variables sin resolver.');
        }
        WhatsAppText::validate($message);

        return $message;
    }
}
