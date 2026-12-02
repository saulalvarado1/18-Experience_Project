<?php

namespace App\Modules\WhatsApp\Services;

use InvalidArgumentException;

class WhatsAppPhoneNormalizer
{
    public function normalize(?string $phone): string
    {
        $phone = trim($phone ?? '');
        if (! preg_match('/^\+?[0-9 ()\-]+$/D', $phone)) {
            throw new InvalidArgumentException('Indique un teléfono internacional válido.');
        }
        $number = preg_replace('/[ ()\-]/', '', $phone);
        $international = str_starts_with($number, '+') || str_starts_with($number, '00');
        $number = ltrim($number, '+');
        if (str_starts_with($number, '00')) {
            $number = substr($number, 2);
        }
        if (! $international && preg_match('/^9[0-9]{8}$/D', $number)) {
            $number = (string) config('whatsapp.country_code', '51').$number;
        }
        // E.164: sin prefijo de troncal ni extensiones. No verifica que exista la cuenta.
        if (! preg_match('/^[1-9][0-9]{7,14}$/D', $number)
            || (str_starts_with($number, '51') && ! preg_match('/^519[0-9]{8}$/D', $number))
            || (str_starts_with($number, '1') && strlen($number) !== 11)
            || (! $international && strlen($number) < 10)) {
            throw new InvalidArgumentException('El teléfono no tiene un formato internacional válido.');
        }
        // Prefijos internacionales asignados; evita aceptar códigos inexistentes como +999.
        $codes = '1 7 20 27 30 31 32 33 34 36 39 40 41 43 44 45 46 47 48 49 51 52 53 54 55 56 57 58 60 61 62 63 64 65 66 81 82 84 86 90 91 92 93 94 95 98 211 212 213 216 218 220 221 222 223 224 225 226 227 228 229 230 231 232 233 234 235 236 237 238 239 240 241 242 243 244 245 246 247 248 249 250 251 252 253 254 255 256 257 258 260 261 262 263 264 265 266 267 268 269 290 291 297 298 299 350 351 352 353 354 355 356 357 358 359 370 371 372 373 374 375 376 377 378 380 381 382 383 385 386 387 389 420 421 423 500 501 502 503 504 505 506 507 508 509 590 591 592 593 594 595 596 597 598 599 670 672 673 674 675 676 677 678 679 680 681 682 683 685 686 687 688 689 690 691 692 850 852 853 855 856 880 886 960 961 962 963 964 965 966 967 968 970 971 972 973 974 975 976 977 992 993 994 995 996 998';
        foreach (explode(' ', $codes) as $code) {
            if (str_starts_with($number, $code)) {
                return $number;
            }
        }
        throw new InvalidArgumentException('Código internacional no reconocido.');
    }

    public function mask(string $phone): string
    {
        return str_repeat('*', max(0, strlen($phone) - 3)).substr($phone, -3);
    }
}
