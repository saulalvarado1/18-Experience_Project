@inject('waSettings', 'App\Modules\WhatsApp\Services\WhatsAppSettings')
@if($waSettings->actionAvailable('atencion') && !request()->is('asistente-ia*', 'whatsapp/*', 'contacto/whatsapp*'))
@php $waOffice = $waSettings->current(); @endphp
<style>
    .wa-floating { position:fixed; right:1rem; bottom:calc(1rem + env(safe-area-inset-bottom)); z-index:1010; max-width:min(270px, calc(100vw - 2rem)); text-align:left; box-shadow:0 4px 14px #0003; }
    .wa-floating small { display:block; font-size:.68rem; white-space:normal; }
    .wa-floating:focus-visible { outline:3px solid #b88720; outline-offset:3px; }
    .wa-guest { flex-direction:column; }
    .wa-guest > .wa-floating { position:static; margin-top:1rem; width:min(920px, 100%); max-width:none; flex-shrink:0; }
    main { padding-bottom:120px !important; }
    @media print { .wa-floating { display:none; } }
</style>
<a class="btn btn-success wa-floating" href="{{ auth()->check() ? route('whatsapp.preview', 'atencion') : route('whatsapp.public') }}" aria-label="Atención por WhatsApp, consultar horario y vista previa">
    <i class="bi bi-whatsapp" aria-hidden="true"></i> Atención por WhatsApp
    <small>{{ $waSettings->hours($waOffice) }}</small>
    <small>{{ $waSettings->isOpen($waOffice) ? 'En horario de atención' : 'Fuera de horario: te responderemos al regresar' }}</small>
    @if(config('whatsapp.test_mode'))<small>Modo de pruebas</small>@endif
</a>
@endif
