<?php

namespace App\Modules\WhatsApp\Services;

use InvalidArgumentException;

class WhatsAppText
{
    public static function validate(string $text): void
    {
        if (! mb_check_encoding($text, 'UTF-8') || mb_strlen($text) > 4000 || trim($text) === ''
            || preg_match('/[\x{FFFD}\x{0000}-\x{0008}\x{000B}\x{000C}\x{000E}-\x{001F}]|Ã[\x{0080}-\x{00BF}]|Â[\x{0080}-\x{00BF}]|ðŸ|\\\\u[0-9a-f]{4}|&(?:#\d+|#x[0-9a-f]+|[a-z]+);|%(?:25|0a|f0|c3)|\?{2,}/iu', $text)) {
            throw new InvalidArgumentException('Use texto Unicode original, sin entidades ni codificación URL previa (máximo 4000 caracteres).');
        }
    }
}
