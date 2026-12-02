<?php

namespace App\Modules\WhatsApp\Services;

use App\Modules\Seguridad\Models\Usuario;
use App\Modules\WhatsApp\Contracts\WhatsAppProviderInterface;
use App\Modules\WhatsApp\Models\WhatsAppTemplate;
use InvalidArgumentException;

class WhatsAppService
{
    public function __construct(private WhatsAppSettings $settings, private WhatsAppContext $context, private WhatsAppTemplateRenderer $renderer, private WhatsAppRecipientResolver $recipients, private WhatsAppProviderInterface $provider) {}

    public function prepare(?Usuario $user, string $type, ?string $entity, ?int $id): array
    {
        $settings = $this->settings->assertEnabled();
        $record = $this->context->resolve($user, $type, $entity, $id);
        $test = (bool) config('whatsapp.test_mode');
        $template = $type === 'diagnostico' ? null : WhatsAppTemplate::where('codigo', $type)->where('activo', true)->first();
        if ($type !== 'diagnostico' && ! $template) {
            throw new InvalidArgumentException('La plantilla está desactivada o no está instalada.');
        }
        // En prueba no se leen datos comerciales para interpolar ni textos personalizados.
        $values = $test ? $this->context->synthetic() : $this->context->values($record, $type);
        $values += ['nombre_empresa' => $test ? '18 Grados Sur (demostración)' : $settings->nombre_empresa, 'horario_atencion' => $this->settings->hours($settings)];
        $message = $type === 'diagnostico' ? WhatsAppDefaults::diagnostic() : $this->renderer->render($test ? WhatsAppDefaults::templates()[$type][1] : $template->contenido, $values);
        if ($type === 'atencion' && ! $this->settings->isOpen($settings)) {
            $message .= "\n\n".($test ? 'Te atenderemos en nuestro próximo horario de atención.' : $settings->fuera_horario);
        }
        if ($test) {
            $message = "[PRUEBA 18 EXPERIENCE]\n\n".$message;
        }
        $phone = $this->recipients->resolve($user, $record, $settings);
        $url = $this->provider->link($phone, $message);
        $parameters = WhatsAppLink::parameters($url);
        if ($parameters['phone'] !== $phone || $parameters['text'] !== $message) {
            throw new InvalidArgumentException('El enlace no conserva el destinatario o el mensaje original.');
        }
        $conversationUrl = $this->provider->conversation($phone);
        if (WhatsAppLink::parameters($conversationUrl, false)['phone'] !== $phone) {
            throw new InvalidArgumentException('La conversación no conserva el destinatario autorizado.');
        }

        return ['type' => $type, 'entity' => $entity, 'id' => $id, 'message' => $message, 'phone' => $phone, 'masked' => (new WhatsAppPhoneNormalizer)->mask($phone), 'url' => $url, 'conversation_url' => $conversationUrl, 'test' => $test,
            'client' => $values['nombre_cliente'] ?? 'Consulta turística', 'title' => $template?->nombre ?? 'Diagnóstico Unicode',
            'fingerprint' => hash_hmac('sha256', $url."\n".$conversationUrl, (string) config('app.key'))];
    }
}
