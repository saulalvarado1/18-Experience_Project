@extends('layouts.app')
@section('title', 'Configuración de WhatsApp')
@section('page_title', 'Configuración de WhatsApp')
@section('content')
<h2 class="fw-bold text-dark mb-1">Configuración de WhatsApp</h2>
<p class="text-muted">Atención asistida mediante Click to Chat. Cloud API permanece deshabilitada.</p>
<div class="alert {{ $available ? 'alert-success' : 'alert-warning' }}">Integración {{ $available ? 'disponible' : 'desactivada o bloqueada por configuración técnica' }}.
    @if(config('whatsapp.test_mode')) <strong>Modo de pruebas: datos ficticios y destinatario técnico.</strong> @endif
</div>
<a href="{{ route('whatsapp.history') }}" class="btn btn-outline-primary mb-3">Historial de actividad</a>
@if($available && config('whatsapp.test_mode'))<a href="{{ route('whatsapp.preview', 'diagnostico') }}" class="btn btn-outline-success mb-3">Diagnóstico Unicode con datos ficticios</a>@endif
<form action="{{ route('whatsapp.settings.update') }}" method="POST" class="card border-0 shadow-sm mb-4">
    @csrf @method('PUT')
    <div class="card-body row g-3">
        <div class="col-md-4"><label class="form-label" for="activo">Módulo</label><select id="activo" name="activo" class="form-select"><option value="0">Desactivado</option><option value="1" @selected(old('activo', $settings->activo))>Activado</option></select></div>
        <div class="col-md-4"><label class="form-label" for="numero">Número comercial internacional</label><input id="numero" name="numero_comercial" class="form-control" value="{{ old('numero_comercial', $settings->numero_comercial) }}" maxlength="40" autocomplete="off"></div>
        <div class="col-md-4"><label class="form-label" for="empresa">Nombre comercial</label><input id="empresa" name="nombre_empresa" required maxlength="100" class="form-control" value="{{ old('nombre_empresa', $settings->nombre_empresa) }}"></div>
        <div class="col-md-6"><label class="form-label" for="inicio">Inicio de atención (Perú)</label><input id="inicio" type="time" name="hora_inicio" required class="form-control" value="{{ old('hora_inicio', substr($settings->hora_inicio, 0, 5)) }}"></div>
        <div class="col-md-6"><label class="form-label" for="fin">Fin de atención (mismo día)</label><input id="fin" type="time" name="hora_fin" required class="form-control" value="{{ old('hora_fin', substr($settings->hora_fin, 0, 5)) }}"></div>
        <fieldset class="col-12"><legend class="fs-6">Días laborables</legend>
            @foreach([1 => 'Lunes', 2 => 'Martes', 3 => 'Miércoles', 4 => 'Jueves', 5 => 'Viernes', 6 => 'Sábado', 7 => 'Domingo'] as $day => $label)
            <label class="form-check form-check-inline"><input type="checkbox" name="dias_laborables[]" value="{{ $day }}" class="form-check-input" @checked(in_array($day, old('dias_laborables', $settings->dias_laborables ?? [])))>{{ $label }}</label>
            @endforeach
        </fieldset>
        <div class="col-12"><label class="form-label" for="fuera">Mensaje fuera de horario</label><textarea id="fuera" name="fuera_horario" required maxlength="500" class="form-control">{{ old('fuera_horario', $settings->fuera_horario) }}</textarea></div>
        <div class="col-12"><button class="btn btn-primary">Guardar configuración</button></div>
    </div>
</form>
<h3 class="h5">Plantillas de mensajes</h3>
<p class="text-muted small">Variables permitidas: {{ implode(', ', \App\Modules\WhatsApp\Services\WhatsAppTemplateRenderer::VARIABLES) }}. En modo de pruebas se usan los textos predeterminados para proteger los datos.</p>
@foreach($templates as $template)
<details class="card border-0 shadow-sm mb-3 p-3">
    <summary class="fw-semibold">{{ $template->nombre }} · {{ $template->activo ? 'Activa' : 'Inactiva' }}</summary>
    <form action="{{ route('whatsapp.templates.update', $template->codigo) }}" method="POST" class="mt-3">
        @csrf @method('PUT')
        <label for="plantilla-{{ $template->codigo }}" class="form-label">Texto Unicode</label>
        <textarea id="plantilla-{{ $template->codigo }}" name="contenido" rows="9" maxlength="4000" required class="form-control mb-2">{{ $template->contenido }}</textarea>
        <label class="form-label" for="estado-{{ $template->codigo }}">Estado</label><select id="estado-{{ $template->codigo }}" name="activo" class="form-select mb-2"><option value="1">Activa</option><option value="0" @selected(!$template->activo)>Inactiva</option></select>
        <button class="btn btn-primary">Guardar plantilla</button>
    </form>
    <form action="{{ route('whatsapp.templates.restore', $template->codigo) }}" method="POST" class="mt-2">@csrf<button class="btn btn-outline-secondary" data-confirm="Se restaurará el texto predeterminado de esta plantilla.">Restaurar predeterminada</button></form>
</details>
@endforeach
@endsection
