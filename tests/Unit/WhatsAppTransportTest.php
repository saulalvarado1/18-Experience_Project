<?php

namespace Tests\Unit;

use App\Modules\WhatsApp\Providers\ClickToChatProvider;
use App\Modules\WhatsApp\Providers\WhatsAppCloudApiProvider;
use App\Modules\WhatsApp\Services\WhatsAppLink;
use InvalidArgumentException;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class WhatsAppTransportTest extends TestCase
{
    public static function unicodeMessages(): array
    {
        return [
            'tres bytes' => ['✅ ⭐', '%E2%9C%85%20%E2%AD%90'],
            'cuatro bytes' => ['👋 🌎', '%F0%9F%91%8B%20%F0%9F%8C%8E'],
            'tono compuesto' => ['👍🏽', '%F0%9F%91%8D%F0%9F%8F%BD'],
            'ZWJ' => ['👩🏽‍💻', '%F0%9F%91%A9%F0%9F%8F%BD%E2%80%8D%F0%9F%92%BB'],
            'selector variacion' => ['🏝️', '%F0%9F%8F%9D%EF%B8%8F'],
            'espanol' => ['áéíóú ñ Ñ ¿ ¡', '%C3%A1%C3%A9%C3%AD%C3%B3%C3%BA%20%C3%B1%20%C3%91%20%C2%BF%20%C2%A1'],
            'saltos' => ["Uno\nDos\r\nTres", 'Uno%0ADos%0D%0ATres'],
            'reservados' => ['50% + más & # ? =', '50%25%20%2B%20m%C3%A1s%20%26%20%23%20%3F%20%3D'],
        ];
    }

    #[DataProvider('unicodeMessages')]
    public function test_enlace_oficial_recupera_unicode_original_sin_doble_codificacion(string $message, string $encoded): void
    {
        $url = (new ClickToChatProvider)->link('+51 999 999 999', $message);
        $this->assertSame('https://api.whatsapp.com/send?phone=51999999999&text='.$encoded, $url);
        $this->assertSame('https', parse_url($url, PHP_URL_SCHEME));
        $this->assertSame('api.whatsapp.com', parse_url($url, PHP_URL_HOST));
        $this->assertSame('/send', parse_url($url, PHP_URL_PATH));
        $parameters = WhatsAppLink::parameters($url);
        $this->assertSame(['phone' => '51999999999', 'text' => $message], $parameters);
        $this->assertStringNotContainsString("\u{FFFD}", $parameters['text']);
    }

    public static function unsafeLinks(): array
    {
        $suffix = '?phone=51999999999&text=Hola';

        return [
            ['http://api.whatsapp.com/send'.$suffix],
            ['https://wa.me/51999999999?text=Hola'],
            ['https://api.whatsapp.com.evil.example/send'.$suffix],
            ['https://evil.example/send'.$suffix],
            ['https://api.whatsapp.com/otro'.$suffix],
            ['https://usuario@api.whatsapp.com/send'.$suffix],
            ['https://api.whatsapp.com:443/send'.$suffix],
            ['https://api.whatsapp.com/send'.$suffix.'#oculto'],
            ['https://api.whatsapp.com/send'.$suffix.'&redirect=https://evil.example'],
            ['https://api.whatsapp.com/send'.$suffix.'&text=Otra'],
            ['https://api.whatsapp.com/send?phone[]=51999999999&text=Hola'],
            ['https://api.whatsapp.com/send?phone=999999999&text=Hola'],
            ['https://api.whatsapp.com/send?phone=51999999999'],
            ['https://api.whatsapp.com/send?phone=51999999999&text=%EF%BF%BD'],
            ['https://api.whatsapp.com/send?phone=51999999999&text=%25F0%259F%2591%258B'],
        ];
    }

    #[DataProvider('unsafeLinks')]
    public function test_inspector_rechaza_destinos_y_parametros_no_autorizados(string $url): void
    {
        $this->expectException(InvalidArgumentException::class);
        WhatsAppLink::parameters($url);
    }

    public function test_inspector_lee_parametros_en_cualquier_orden_sin_decodificar_dos_veces(): void
    {
        $this->assertSame(['text' => 'Hola + 50% & ñ', 'phone' => '51999999999'],
            WhatsAppLink::parameters('https://api.whatsapp.com/send?text=Hola%20%2B%2050%25%20%26%20%C3%B1&phone=51999999999'));
    }

    public function test_conversacion_sin_mensaje_conserva_destino_oficial(): void
    {
        $url = (new ClickToChatProvider)->conversation('+51 999 999 999');
        $this->assertSame('https://api.whatsapp.com/send?phone=51999999999', $url);
        $this->assertSame(['phone' => '51999999999'], WhatsAppLink::parameters($url, false));
        $this->expectException(InvalidArgumentException::class);
        WhatsAppLink::parameters($url.'&text=Hola', false);
    }

    public function test_conversacion_sin_mensaje_rechaza_telefono_invalido(): void
    {
        $this->expectException(InvalidArgumentException::class);
        (new ClickToChatProvider)->conversation('https://evil.example');
    }

    public function test_cloud_no_permite_abrir_conversaciones(): void
    {
        $this->expectException(\LogicException::class);
        (new WhatsAppCloudApiProvider)->conversation('51999999999');
    }
}
