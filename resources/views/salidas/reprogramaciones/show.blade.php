@extends('layouts.app')

@section('title', 'Reservas afectadas')
@section('page_title', 'Reservas afectadas')

@section('content')
<div class="mb-4">
    <a class="d-inline-block mb-2" href="{{ route('reprogramaciones.index', ['salida' => $reprogramacion->id_salida]) }}">Volver a Reprogramaciones</a>
    <h2 class="h4 mb-3">{{ $reprogramacion->salida->producto->nombre }}</h2>
    <dl class="row mb-0">
        <dt class="col-sm-3">Horario anterior</dt>
        <dd class="col-sm-9">{{ $reprogramacion->horario_anterior->format('d/m/Y H:i') }}</dd>
        <dt class="col-sm-3">Nuevo horario</dt>
        <dd class="col-sm-9">{{ $reprogramacion->horario_nuevo->format('d/m/Y H:i') }}</dd>
    </dl>
    @unless($enSeguimiento)
        <div class="alert alert-secondary mb-0">Seguimiento cerrado. Las confirmaciones se conservan en el historial.</div>
    @endunless
</div>

<div class="card border-0 shadow-sm">
    <div class="table-responsive">
        <table class="table align-middle mb-0">
            <thead class="table-light">
                <tr>
                    <th scope="col">Reserva</th>
                    <th scope="col">Cliente</th>
                    <th scope="col">Confirmación del cambio</th>
                    <th scope="col" class="text-end">Acciones</th>
                </tr>
            </thead>
            <tbody>
                @forelse($avisos as $aviso)
                    @php
                        $persona = $aviso->reserva->cotizacion->cliente->persona;
                        $mensaje = $mensajes->get($aviso->id_aviso);
                    @endphp
                    <tr>
                        <td class="fw-semibold">{{ $aviso->reserva->codigo }}</td>
                        <td>{{ $persona->nombreCompleto() }}</td>
                        <td>
                            @if($aviso->confirmado_en)
                                <span class="badge text-bg-success">Confirmada</span>
                                <small class="d-block text-muted">
                                    {{ $aviso->confirmado_en->format('d/m/Y H:i') }} · {{ $aviso->usuarioConfirmacion->nombre_usuario }}
                                </small>
                            @elseif($mensaje)
                                <span class="badge text-bg-warning">Pendiente</span>
                            @else
                                <span class="text-muted">Seguimiento cerrado</span>
                            @endif
                        </td>
                        <td class="text-end">
                            @if($mensaje)
                                <div class="d-flex flex-wrap justify-content-end gap-2 align-items-start">
                                    <details class="text-start" data-mensaje-reprogramacion>
                                        <summary class="btn btn-sm btn-outline-primary">Preparar mensaje</summary>
                                        <div class="border rounded p-3 mt-2">
                                            <label class="form-label" for="mensajeReprogramacion{{ $aviso->id_aviso }}">Mensaje para {{ $aviso->reserva->codigo }}</label>
                                            <form method="POST" action="{{ route('reprogramaciones.whatsapp', $aviso) }}" target="_blank" rel="noopener noreferrer" data-whatsapp-form>
                                            @csrf
                                            <input type="hidden" name="fingerprint" value="{{ $mensaje['fingerprint'] ?? '' }}">
                                            <textarea name="mensaje" class="form-control mb-2" rows="7" maxlength="4000" @readonly(config('whatsapp.test_mode')) id="mensajeReprogramacion{{ $aviso->id_aviso }}">{{ $mensaje['texto'] }}</textarea>
                                            <div class="d-flex flex-wrap gap-2 align-items-center">
                                                <button type="button" class="btn btn-sm btn-outline-secondary" data-copiar-mensaje>Copiar mensaje</button>
                                                @if($mensaje['whatsapp'])
                                                    <button class="btn btn-sm btn-success" name="accion" value="abrir">Abrir WhatsApp</button>
                                                    <button class="btn btn-sm btn-outline-success" name="accion" value="conversacion">Abrir conversación sin mensaje</button>
                                                    <small>Destinatario: {{ $mensaje['whatsapp']['masked'] }}</small>
                                                @else
                                                    <small class="text-muted">El cliente no tiene un número de WhatsApp válido o la integración está desactivada. Puedes copiar el mensaje.</small>
                                                @endif
                                            </div>
                                            </form>
                                            <small class="d-block text-muted mt-2" role="status" data-copia-estado></small>
                                        </div>
                                    </details>
                                    <form method="POST" action="{{ route('reprogramaciones.confirmar', $aviso) }}">
                                        @csrf
                                        <input type="hidden" name="confirmado" value="{{ $aviso->confirmado_en ? '0' : '1' }}">
                                        <button type="submit" class="btn btn-sm {{ $aviso->confirmado_en ? 'btn-outline-secondary' : 'btn-primary' }}">
                                            {{ $aviso->confirmado_en ? 'Volver a pendiente' : 'Marcar confirmada' }}
                                        </button>
                                    </form>
                                </div>
                            @endif
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="4" class="text-center text-muted py-4">La salida no tenía reservas confirmadas cuando se cambió el horario.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    @if($avisos->hasPages())
        <div class="card-footer bg-white">{{ $avisos->links() }}</div>
    @endif
</div>
@endsection

@section('scripts')
<script>
document.querySelectorAll('[data-mensaje-reprogramacion]').forEach(editor => {
    const mensaje = editor.querySelector('textarea');
    const form = editor.querySelector('[data-whatsapp-form]');
    const estado = editor.querySelector('[data-copia-estado]');

    mensaje.addEventListener('input', () => {
        estado.textContent = '';
    });

    editor.querySelector('[data-copiar-mensaje]').addEventListener('click', async () => {
        try {
            await navigator.clipboard.writeText(mensaje.value);
            if (form.elements.fingerprint.value) {
                const data = new FormData(form); data.set('accion', 'copiar');
                const response = await fetch(form.action, {method: 'POST', body: data, headers: {'Accept': 'application/json'}});
                estado.textContent = response.ok ? 'Mensaje copiado; acción registrada.' : 'Mensaje copiado; regenera la vista para registrar la acción.';
            } else { estado.textContent = 'Mensaje copiado.'; }
        } catch {
            mensaje.focus();
            mensaje.select();
            estado.textContent = 'Mensaje seleccionado. Usa la opción de copiar de tu dispositivo.';
        }
    });
});
</script>
@endsection
