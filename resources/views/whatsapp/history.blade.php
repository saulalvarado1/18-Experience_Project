@extends('layouts.app')
@section('title', 'Historial de WhatsApp')
@section('page_title', 'Historial de WhatsApp')
@section('content')
<h2 class="fw-bold text-dark mb-1">Historial de WhatsApp</h2>
<p class="text-muted">Generar, copiar o abrir un enlace no confirma el envío, entrega ni lectura. El personal consulta su propia actividad.</p>
<form class="row g-2 mb-3" method="GET">
    <div class="col-md-3"><label class="form-label" for="desde">Desde</label><input id="desde" type="date" name="desde" value="{{ request('desde') }}" class="form-control"></div>
    <div class="col-md-3"><label class="form-label" for="hasta">Hasta</label><input id="hasta" type="date" name="hasta" value="{{ request('hasta') }}" class="form-control"></div>
    <div class="col-md-3"><label class="form-label" for="tipo">Tipo</label><select id="tipo" name="tipo" class="form-select"><option value="">Todos</option>@foreach(\App\Modules\WhatsApp\Services\WhatsAppDefaults::templates() as $code => $item)<option value="{{ $code }}" @selected(request('tipo') === $code)>{{ $item[0] }}</option>@endforeach</select></div>
    <div class="col-md-3"><label class="form-label" for="responsable">ID responsable</label><input id="responsable" type="number" min="1" name="responsable" value="{{ request('responsable') }}" class="form-control"></div>
    <div class="col-12"><button class="btn btn-primary">Filtrar</button></div>
</form>
<div class="table-responsive"><table class="table table-hover align-middle"><thead class="table-light"><tr><th>Fecha (Perú)</th><th>Responsable</th><th>Tipo / entidad</th><th>Acción / resultado</th><th>Destinatario</th><th>Modo</th></tr></thead><tbody>
@forelse($logs as $log)
<tr><td>{{ $log->fecha_hora->format('d/m/Y H:i') }}</td><td>{{ $log->usuario?->nombre_usuario ?? 'Usuario eliminado' }} · {{ $log->rol }}</td><td>{{ $log->tipo }} · {{ $log->entidad }} {{ $log->id_entidad }}</td><td>{{ $log->accion }} · {{ $log->resultado }}</td><td>{{ $log->destinatario ?? '—' }}</td><td>{{ $log->modo_prueba ? 'Prueba' : 'Comercial' }}</td></tr>
@empty <tr><td colspan="6">Sin actividad para los filtros seleccionados.</td></tr> @endforelse
</tbody></table></div>
{{ $logs->links() }}
@endsection
