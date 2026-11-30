@inject('whatsappSettings', 'App\Modules\WhatsApp\Services\WhatsAppSettings')
@if($whatsappSettings->available())
    <a href="{{ route('whatsapp.preview', [$waType, $waEntity ?? null, $waId ?? null]) }}" class="btn btn-sm btn-outline-success" title="Vista previa de WhatsApp"><i class="bi bi-whatsapp" aria-hidden="true"></i> {{ $waLabel ?? 'WhatsApp' }}</a>
@endif
