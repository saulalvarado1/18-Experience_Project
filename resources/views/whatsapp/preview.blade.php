@extends(auth()->check() ? 'layouts.app' : 'layouts.guest')
@section('title', 'Vista previa de WhatsApp')
@section('page_title', 'Vista previa de WhatsApp')
@section('content')
<div @guest class="card border-0 shadow-sm p-3 p-md-4 w-100" style="max-width:1100px" @endguest>
<h2 class="fw-bold text-dark mb-1">{{ $preview['title'] }}</h2>
<p class="text-muted">Revisa el mensaje antes de abrir WhatsApp. El envío requiere tu intervención en WhatsApp.</p>
@if($preview['test'])<div class="alert alert-warning"><strong>Modo de pruebas</strong>: contenido ficticio y destinatario técnico autorizado.</div>@endif
<div class="row g-3">
    <div class="col-lg-5"><div class="card border-0 shadow-sm"><div class="card-body">
        <p><strong>Cliente:</strong> {{ $preview['client'] }}</p>
        <p><strong>Destinatario:</strong> {{ $preview['masked'] }}</p>
        <p><strong>Tipo:</strong> {{ $preview['title'] }}</p>
        @if(in_array($preview['type'], ['voucher', 'cotizacion'], true))
            <p>Descarga el documento protegido y adjúntalo manualmente en WhatsApp. No se incluyen enlaces privados en el mensaje.</p>
            @if(!$preview['test'])
                <a class="btn btn-outline-secondary mb-3" href="{{ $preview['type'] === 'cotizacion' ? route('cotizaciones.pdf', $preview['id']) : route('whatsapp.document', $preview['id']) }}">Descargar PDF autorizado</a>
            @else <p class="text-muted">Las descargas de documentos reales están deshabilitadas en esta prueba.</p> @endif
        @endif
        <form method="POST" action="{{ auth()->check() ? route('whatsapp.action', [$preview['type'], $preview['entity'], $preview['id']]) : route('whatsapp.public.action') }}" id="wa-action" target="_blank" rel="noopener noreferrer">
            @csrf
            <input type="hidden" name="fingerprint" value="{{ $preview['fingerprint'] }}">
            <button name="accion" value="abrir" class="btn btn-success mb-2">Abrir WhatsApp</button>
            <button type="button" id="wa-copy" class="btn btn-outline-primary mb-2">Copiar mensaje</button>
            <button name="accion" value="conversacion" class="btn btn-outline-success mb-2">Abrir conversación sin mensaje</button>
        </form>
        <p id="wa-copy-result" class="small" aria-live="polite"></p>
        <p class="small text-muted">Si tu navegador altera los emojis, copia el mensaje, abre la conversación sin mensaje y pégalo manualmente.</p>
        <a href="{{ route('dashboard') }}" class="btn btn-link">Volver al inicio</a>
    </div></div></div>
    <div class="col-lg-7"><div class="p-3 rounded" style="background:#e8eee8"><div class="bg-white rounded p-3 shadow-sm" style="white-space:pre-wrap;overflow-wrap:anywhere" id="wa-message">{{ $preview['message'] }}</div></div></div>
</div>
@if($preview['type'] === 'diagnostico')
@php
    $recovered = \App\Modules\WhatsApp\Services\WhatsAppLink::parameters($preview['url'])['text'];
@endphp
<details class="mt-3"><summary>Diagnóstico de codificación</summary>
    <p>Destino autorizado: <strong>https://api.whatsapp.com/send</strong>. El número permanece enmascarado.</p>
    <p>Mensaje original y parámetro text recuperado una sola vez: {{ $recovered === $preview['message'] ? 'Coinciden exactamente' : 'No coinciden' }}.</p>
    <p>UTF-8 válido: {{ mb_check_encoding($recovered, 'UTF-8') ? 'Sí' : 'No' }}. Caracteres de reemplazo U+FFFD: {{ str_contains($recovered, "\u{FFFD}") ? 'Detectados' : 'Ninguno' }}. Saltos de línea: {{ substr_count($recovered, "\n") }}.</p>
    <p>Parámetro text recuperado (datos ficticios):</p>
    <pre class="text-wrap">{{ $recovered }}</pre>
    <p>Comprobar manualmente WhatsApp Web, Android e iOS sin enviar datos de clientes.</p>
</details>
@endif
<script>
document.getElementById('wa-copy').addEventListener('click', async () => {
    const status = document.getElementById('wa-copy-result');
    try {
        await navigator.clipboard.writeText(document.getElementById('wa-message').textContent);
        const form = document.getElementById('wa-action');
        const data = new FormData(form); data.set('accion', 'copiar');
        const response = await fetch(form.action, {method: 'POST', body: data, headers: {'Accept': 'application/json'}});
        status.textContent = response.ok ? 'Mensaje copiado; acción registrada.' : 'Mensaje copiado. Regenera la vista previa para registrar la acción.';
    } catch (_) { status.textContent = 'No se pudo copiar. Selecciona el mensaje y cópialo manualmente.'; }
});
</script>
</div>
@endsection
