<?php

namespace Tests\Unit;

use App\Modules\WhatsApp\Providers\ClickToChatProvider;
use App\Modules\WhatsApp\Providers\WhatsAppCloudApiProvider;
use App\Modules\WhatsApp\Services\WhatsAppPhoneNormalizer;
use App\Modules\WhatsApp\Services\WhatsAppTemplateRenderer;
use Illuminate\Support\Facades\Http;
use InvalidArgumentException;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class WhatsAppCoreTest extends TestCase
{
    public static function phones(): array
    {
        return [['+51 999 999 999', '51999999999'], ['999999999', '51999999999'], ['51999999999', '51999999999'], ['+1 (202) 555-0123', '12025550123'], ['0056 9 1234 5678', '56912345678'], ['+34 612 345 678', '34612345678']];
    }

    #[DataProvider('phones')]
    public function test_normaliza_telefonos_sin_duplicar_pais(string $input, string $expected): void
    {
        $this->assertSame($expected, (new WhatsAppPhoneNormalizer)->normalize($input));
    }

    public static function invalidPhones(): array
    {
        return [[''], ['abc999999999'], ['999'], ['519999999999'], ['12345678'], ['+0123456789'], ['+99912345678'], ['+51+999999999'], ['+1202555012345678'], ['91234567']];
    }

    #[DataProvider('invalidPhones')]
    public function test_rechaza_telefonos_invalidos(string $phone): void
    {
        $this->expectException(InvalidArgumentException::class);
        (new WhatsAppPhoneNormalizer)->normalize($phone);
    }

    public function test_enlace_conserva_unicode_compuesto_tildes_saltos_y_porcentajes_una_sola_vez(): void
    {
        $message = "¡Hola! 👋 🏝️ 👩🏽‍💻 🌎\náéíóú ñ Ñ ¿ ¡\nTotal: S/ 450.00 · 50% & más + #";
        $url = (new ClickToChatProvider)->link('999999999', $message);
        $this->assertStringStartsWith('https://api.whatsapp.com/send?phone=51999999999&text=', $url);
        parse_str(parse_url($url, PHP_URL_QUERY), $parameters);
        $this->assertSame(['phone' => '51999999999', 'text' => $message], $parameters);
        $this->assertStringContainsString('%F0%9F%91%8B', $url);
        $this->assertStringNotContainsString('%25F0', $url);
    }

    public static function corruptTexts(): array
    {
        return [['Hola �'], ['Hola ðŸ'], ['Hola &amp;'], ['Hola \\uD83D'], ['Hola %F0%9F'], ['Hola %20'], ['Hola %E2%9C'], ['Hola ??'], ["\xC3\x28"]];
    }

    #[DataProvider('corruptTexts')]
    public function test_rechaza_contenido_corrupto_o_previamente_codificado(string $text): void
    {
        $this->expectException(InvalidArgumentException::class);
        (new ClickToChatProvider)->link('999999999', $text);
    }

    public function test_plantilla_interpolada_omite_lineas_sin_datos(): void
    {
        $this->assertSame("¡Hola Ana! 👋\n\nGracias", (new WhatsAppTemplateRenderer)->render("¡Hola {{nombre_cliente}}! 👋\n📅 {{fecha_salida}}\n\nGracias", ['nombre_cliente' => 'Ana']));
    }

    public static function unsafeTemplates(): array
    {
        return [['{{password}}'], ['{{ phpinfo() }}'], ['<script>alert(1)</script>'], ['Visita https://evil.example'], [str_repeat('a', 4001)]];
    }

    #[DataProvider('unsafeTemplates')]
    public function test_rechaza_variables_desconocidas_codigo_y_enlaces(string $template): void
    {
        $this->expectException(InvalidArgumentException::class);
        (new WhatsAppTemplateRenderer)->validate($template);
    }

    public function test_cloud_permanece_bloqueada(): void
    {
        Http::preventStrayRequests();
        $this->expectException(\LogicException::class);
        (new WhatsAppCloudApiProvider)->link('51999999999', 'Hola');
    }

    public function test_rechaza_placeholders_inyectados_desde_el_contexto(): void
    {
        $this->expectException(InvalidArgumentException::class);
        (new WhatsAppTemplateRenderer)->render('Hola {{nombre_cliente}}', ['nombre_cliente' => '{{otra_variable}}']);
    }

    public static function cloudOperations(): array
    {
        return [['sendText', ['51999999999', 'Hola', 'consentimiento-demo', 'id-demo']], ['sendApprovedTemplate', ['51999999999', 'plantilla-demo', [], 'consentimiento-demo', 'id-demo']], ['sendMedia', ['51999999999', 'document', 'media-demo', 'consentimiento-demo', 'id-demo']], ['verifyWebhook', ['{}', 'firma-demo']], ['processWebhook', [[]]]];
    }

    #[DataProvider('cloudOperations')]
    public function test_contratos_cloud_no_envian_ni_aceptan_eventos_simulados(string $operation, array $args): void
    {
        Http::preventStrayRequests();
        $this->expectException(\LogicException::class);
        try {
            (new WhatsAppCloudApiProvider)->{$operation}(...$args);
        } finally {
            Http::assertNothingSent();
        }
    }
}
