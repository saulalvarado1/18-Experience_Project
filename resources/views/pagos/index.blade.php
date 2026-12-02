@extends('layouts.app')

@section('title', 'Pagos y Finanzas — 18 Grados Sur')
@section('page_title', 'Pagos')

@section('content')
@inject('whatsappSettings', 'App\Modules\WhatsApp\Services\WhatsAppSettings')
@if($whatsappSettings->available())
<details class="card border-0 shadow-sm p-3 mb-3"><summary class="fw-semibold">Comunicar saldo por WhatsApp</summary>
    <form method="GET" action="{{ route('whatsapp.balance') }}" class="row g-2 mt-2">
        <div class="col-md-6"><label class="form-label" for="wa-cotizacion">Cotización aceptada</label><select name="id_cotizacion" id="wa-cotizacion" class="form-select" required><option value="">Selecciona una cotización</option>@foreach($cotizaciones->where('estado', 'ACEPTADA') as $cot)<option value="{{ $cot->id_cotizacion }}">{{ $cot->codigo }}</option>@endforeach</select></div>
        <div class="col-md-4"><label class="form-label" for="wa-financiero">Comunicación</label><select id="wa-financiero" name="tipo" class="form-select"><option value="pago_pendiente">Saldo pendiente</option><option value="regularizacion">Regularización</option></select></div>
        <div class="col-md-2 d-flex align-items-end"><button class="btn btn-outline-success">Vista previa</button></div>
    </form>
</details>
@endif
<div class="d-flex justify-content-between align-items-center mb-4">
    <div>
        <h2 class="fw-bold text-dark mb-1">Pagos y validación</h2>
        <p class="text-muted mb-0">Recepción de pagos, verificación de comprobantes y validación contable para reservas.</p>
    </div>
    @if($puedeRegistrar)
    <div>
        <button class="btn btn-success shadow-sm" data-bs-toggle="modal" data-bs-target="#modalRegistrarPago">
            <i class="bi bi-plus-circle me-1"></i> Registrar Pago
        </button>
    </div>
    @endif
</div>

<div class="card border-0 shadow-sm mb-4">
    <div class="card-body">
        <form method="GET" action="{{ route('pagos.index') }}" class="row g-2 align-items-center">
            <div class="col-md-3">
                <select name="estado" class="form-select">
                    <option value="TODOS" {{ ($filtros['estado'] ?? '') === 'TODOS' ? 'selected' : '' }}>Todos los estados</option>
                    <option value="PENDIENTE_VALIDACION" {{ ($filtros['estado'] ?? '') === 'PENDIENTE_VALIDACION' ? 'selected' : '' }}>PENDIENTE DE VALIDACIÓN</option>
                    <option value="VALIDADO" {{ ($filtros['estado'] ?? '') === 'VALIDADO' ? 'selected' : '' }}>VALIDADO</option>
                    <option value="RECHAZADO" {{ ($filtros['estado'] ?? '') === 'RECHAZADO' ? 'selected' : '' }}>RECHAZADO</option>
                </select>
            </div>
            <div class="col-md-3">
                <input type="date" name="fecha_desde" class="form-control" placeholder="Desde" value="{{ $filtros['fecha_desde'] ?? '' }}">
            </div>
            <div class="col-md-3">
                <input type="date" name="fecha_hasta" class="form-control" placeholder="Hasta" value="{{ $filtros['fecha_hasta'] ?? '' }}">
            </div>
            <div class="col-md-3">
                <button type="submit" class="btn btn-secondary w-100"><i class="bi bi-funnel me-1"></i> Filtrar</button>
            </div>
        </form>
    </div>
</div>

<div class="card border-0 shadow-sm">
    <div class="table-responsive">
        <table class="table table-hover align-middle mb-0">
            <thead class="table-light">
                <tr>
                    <th>ID / Fecha</th>
                    <th>Cotización / Cliente</th>
                    <th>Método</th>
                    <th>Monto Base</th>
                    <th>Recargo</th>
                    <th>Total Pagado</th>
                    <th>Estado</th>
                    <th>Comprobante</th>
                    <th class="text-end">Acciones</th>
                </tr>
            </thead>
            <tbody>
                @forelse($pagos as $p)
                <tr>
                    <td>
                        <span class="fw-bold">#{{ $p->id_pago }}</span>
                        <div class="small text-muted">{{ $p->fecha_pago ? $p->fecha_pago->format('d/m/Y H:i') : '' }}</div>
                    </td>
                    <td>
                        <div class="fw-semibold text-primary">{{ $p->cotizacion->codigo ?? 'N/A' }}</div>
                        <small class="text-muted">{{ $p->cotizacion->cliente->persona->nombreCompleto() ?? '' }}</small>
                    </td>
                    <td>
                        <span class="badge bg-light text-dark border">{{ $p->metodoPago->nombre ?? 'N/A' }}</span>
                        @if($p->numero_operacion)
                        <div class="small text-muted">Op: {{ $p->numero_operacion }}</div>
                        @endif
                    </td>
                    <td class="fw-semibold">{{ $p->moneda }} {{ number_format($p->monto_base, 2) }}</td>
                    <td class="text-danger">{{ $p->recargo > 0 ? '+ S/ ' . number_format($p->recargo, 2) : '-' }}</td>
                    <td class="fw-bold text-success">
                        {{ $p->moneda }} {{ number_format($p->monto_total_pagado, 2) }}
                        @if($p->monto_devuelto > 0)
                        <div class="small text-danger fw-normal">Devuelto: S/ {{ number_format($p->monto_devuelto, 2) }}</div>
                        @endif
                    </td>
                    <td>
                        @if($p->estado === 'VALIDADO')
                            <span class="badge bg-success"><i class="bi bi-check2-circle me-1"></i>VALIDADO</span>
                            <div class="small text-muted" style="font-size: 10px;">Por: {{ $p->usuarioValidacion->nombre_usuario ?? 'Sistema' }}</div>
                        @elseif($p->estado === 'PENDIENTE_VALIDACION')
                            <span class="badge bg-warning text-dark"><i class="bi bi-hourglass-split me-1"></i>POR VALIDAR</span>
                        @elseif($p->estado === 'DEVUELTO')
                            <span class="badge bg-secondary"><i class="bi bi-arrow-counterclockwise me-1"></i>DEVUELTO</span>
                        @else
                            <span class="badge bg-danger"><i class="bi bi-x-circle me-1"></i>RECHAZADO</span>
                            @if($p->observacion)
                            <div class="small text-danger text-truncate" style="max-width: 140px;" title="{{ $p->observacion }}">{{ $p->observacion }}</div>
                            @endif
                        @endif
                    </td>
                    <td>
                        @if($p->tiene_comprobante || $p->ruta_comprobante)
                            <a href="{{ route('pagos.comprobante', $p->id_pago) }}" target="_blank" class="btn btn-sm btn-outline-info">
                                <i class="bi bi-file-earmark-image"></i> Ver
                            </a>
                        @else
                            <span class="text-muted small">Sin adjunto</span>
                        @endif
                    </td>
                    <td class="text-end">
                        @if($p->estado === 'PENDIENTE_VALIDACION')
                            @include('whatsapp.actions', ['waType' => 'pago_registrado', 'waEntity' => 'pago', 'waId' => $p->id_pago, 'waLabel' => 'En validación'])
                        @elseif($p->estado === 'VALIDADO' && auth()->user()->tieneRol('GERENTE', 'CONTABILIDAD'))
                            @include('whatsapp.actions', ['waType' => 'pago_confirmado', 'waEntity' => 'pago', 'waId' => $p->id_pago, 'waLabel' => 'Pago validado'])
                        @endif
                        @if($p->estado === 'PENDIENTE_VALIDACION' && in_array(Auth::user()->rol->nombre ?? '', ['GERENTE', 'CONTABILIDAD']))
                        <div class="btn-group">
                            <form action="{{ route('pagos.validar', $p->id_pago) }}" method="POST" class="d-inline">
                                @csrf
                                <button type="submit" class="btn btn-sm btn-success" title="Aprobar y Validar Pago" data-confirm="El monto contará para el saldo y el anticipo de la cotización." data-confirm-title="¿Validar este pago?" data-confirm-ok="Sí, validar" data-confirm-variant="success">
                                    <i class="bi bi-check-lg"></i>
                                </button>
                            </form>
                            <button type="button" class="btn btn-sm btn-outline-danger btn-rechazar-pago" data-id="{{ $p->id_pago }}" title="Rechazar Pago">
                                <i class="bi bi-x-lg"></i>
                            </button>
                        </div>
                        @endif
                        @if($p->estado === 'VALIDADO'
                            && ($p->metodoPago->nombre ?? '') === config('services.pasarela.metodo_pago')
                            && $p->montoDevolvible() > 0
                            && in_array(Auth::user()->rol->nombre ?? '', ['GERENTE', 'CONTABILIDAD']))
                        <button type="button" class="btn btn-sm btn-outline-secondary btn-devolver-pago"
                            data-id="{{ $p->id_pago }}"
                            data-operacion="{{ $p->numero_operacion }}"
                            data-devolvible="{{ number_format($p->montoDevolvible(), 2, '.', '') }}"
                            data-mismo-dia="{{ $p->fecha_pago && $p->fecha_pago->isToday() ? '1' : '0' }}"
                            title="Devolver al cliente por la pasarela">
                            <i class="bi bi-arrow-counterclockwise"></i> Devolver
                        </button>
                        @endif
                    </td>
                </tr>
                @empty
                <tr>
                    <td colspan="9" class="text-center py-4 text-muted">
                        <i class="bi bi-inbox fs-2 d-block mb-2"></i>
                        No se encontraron registros de pagos.
                    </td>
                </tr>
                @endforelse
            </tbody>
        </table>
    </div>
    @if($pagos->hasPages())
    <div class="card-footer bg-white border-0 py-3">
        {{ $pagos->links() }}
    </div>
    @endif
</div>

@if($puedeRegistrar)
<div class="modal fade" id="modalRegistrarPago" tabindex="-1" aria-labelledby="tituloRegistrarPago" aria-hidden="true">
    <div class="modal-dialog">
        <form method="POST" action="{{ route('pagos.store') }}" enctype="multipart/form-data">
            @csrf
            <div class="modal-content">
                <div class="modal-header">
                    <h5 id="tituloRegistrarPago" class="modal-title fw-bold"><i class="bi bi-cash-stack me-2 text-success"></i>Registrar Pago</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <div class="mb-3">
                        <label class="form-label fw-semibold" for="selectCotizacionPago">Cotización asociada <span class="text-danger">*</span></label>
                        <select name="id_cotizacion" id="selectCotizacionPago" class="form-select" required>
                            <option value="">-- Seleccione Cotización --</option>
                            @foreach($cotizaciones as $cot)
                            <option value="{{ $cot->id_cotizacion }}" @selected(old('id_cotizacion', $seleccion) == $cot->id_cotizacion)
                                data-moneda="{{ $cot->moneda }}" data-total="{{ $cot->total }}"
                                data-validado="{{ round((float) $cot->validado, 2) }}"
                                data-saldo="{{ max(0, round((float) $cot->total - (float) $cot->validado, 2)) }}"
                                data-maximo="{{ max(0, round((float) $cot->total - (float) $cot->comprometido, 2)) }}">
                                {{ $cot->codigo }} — {{ $cot->cliente->persona->nombreCompleto() }}
                            </option>
                            @endforeach
                        </select>
                        @error('id_cotizacion')<p class="text-danger small mb-0">{{ $message }}</p>@enderror
                    </div>

                    <dl id="resumenCotizacionPago" class="row small rounded bg-light px-2 py-3 mx-0 d-none" aria-live="polite">
                        <dt class="col-7">Total cotizado</dt><dd class="col-5 text-end" id="pagoCotizado"></dd>
                        <dt class="col-7">Monto validado</dt><dd class="col-5 text-end" id="pagoValidado"></dd>
                        <dt class="col-7">Saldo pendiente</dt><dd class="col-5 text-end" id="pagoPendiente"></dd>
                        <dt class="col-7">Disponible para registrar</dt><dd class="col-5 text-end mb-0" id="pagoDisponible"></dd>
                    </dl>
                    <p class="small text-muted d-none" id="avisoSaldoPago" role="status"></p>

                    <div class="mb-3">
                        <label class="form-label fw-semibold" for="selectMetodoPago">Método de Pago <span class="text-danger">*</span></label>
                        <select name="id_metodo_pago" id="selectMetodoPago" class="form-select" required>
                            <option value="">-- Seleccione Método --</option>
                            @foreach($metodos as $m)
                            <option value="{{ $m->id_metodo_pago }}" @selected(old('id_metodo_pago') == $m->id_metodo_pago) data-recargo="{{ $m->aplica_recargo ? $m->porcentaje_recargo : 0 }}" data-requiere="{{ $m->requiere_validacion ? 1 : 0 }}">
                                {{ $m->nombre }} {{ $m->aplica_recargo ? '(Recargo: ' . $m->porcentaje_recargo . '%)' : '' }}
                            </option>
                            @endforeach
                        </select>
                    </div>

                    <div class="row g-2 mb-3">
                        <div class="col-md-6">
                            <label class="form-label fw-semibold" for="inputMontoBase">Monto base <span class="text-danger">*</span></label>
                            <input type="number" step="0.01" min="0.01" name="monto_base" id="inputMontoBase" class="form-control" value="{{ old('monto_base') }}" required>
                            @error('monto_base')<p class="text-danger small mb-0">{{ $message }}</p>@enderror
                        </div>
                        <div class="col-md-6">
                            <label class="form-label fw-semibold" for="inputMontoTotal">Total con recargo</label>
                            <input type="text" id="inputMontoTotal" class="form-control bg-light fw-bold text-success" readonly value="0.00">
                            <small id="montoRecargo" class="form-text"></small>
                        </div>
                    </div>

                    <div class="mb-3">
                        <label class="form-label fw-semibold" for="inputNumeroOperacion">N.º Operación / Referencia <span class="text-danger d-none marca-requiere">*</span></label>
                        <input type="text" name="numero_operacion" id="inputNumeroOperacion" class="form-control" placeholder="Ej: OP-987654321" maxlength="100" value="{{ old('numero_operacion') }}">
                    </div>

                    <div class="mb-3">
                        <label class="form-label fw-semibold" for="inputComprobante">Comprobante / Voucher (Máx. 5MB) <span class="text-danger d-none marca-requiere">*</span></label>
                        <input type="file" name="comprobante" id="inputComprobante" class="form-control" accept="image/jpeg,image/png,.pdf">
                        @error('comprobante')<p class="text-danger small mb-0">{{ $message }}</p>@enderror
                        <div class="form-text d-none marca-requiere">Este método requiere validación de Contabilidad: adjunta el comprobante.</div>
                    </div>

                    <div class="mb-3">
                        <label class="form-label fw-semibold" for="observacionPago">Observaciones</label>
                        <textarea name="observacion" id="observacionPago" rows="2" class="form-control">{{ old('observacion') }}</textarea>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-light" data-bs-dismiss="modal">Cancelar</button>
                    <button type="submit" id="guardarPago" class="btn btn-success"><i class="bi bi-save me-1"></i> Guardar Pago</button>
                </div>
            </div>
        </form>
    </div>
</div>

@endif

<!-- Modal Rechazar Pago -->
<div class="modal fade" id="modalRechazar" tabindex="-1">
    <div class="modal-dialog">
        <form method="POST" id="formRechazar" action="">
            @csrf
            <div class="modal-content">
                <div class="modal-header bg-danger text-white">
                    <h5 class="modal-title fw-bold"><i class="bi bi-exclamation-triangle me-2"></i>Rechazar Pago</h5>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <p class="mb-2">Indique el motivo por el cual se rechaza el comprobante o depósito:</p>
                    <textarea name="motivo" rows="3" class="form-control" required placeholder="Ej: Depósito no se refleja en la cuenta bancaria de la empresa."></textarea>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-light" data-bs-dismiss="modal">Cancelar</button>
                    <button type="submit" class="btn btn-danger">Confirmar Rechazo</button>
                </div>
            </div>
        </form>
    </div>
</div>

<!-- Modal Devolver Pago Online -->
<div class="modal fade" id="modalDevolver" tabindex="-1">
    <div class="modal-dialog">
        <form method="POST" id="formDevolver" action="">
            @csrf
            <div class="modal-content">
                <div class="modal-header bg-secondary text-white">
                    <h5 class="modal-title fw-bold"><i class="bi bi-arrow-counterclockwise me-2"></i>Devolver Pago Online</h5>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <p class="mb-2 small">Operación: <strong id="devolverOperacion"></strong></p>
                    <div id="devolverAvisoComision" class="alert alert-warning py-2 small">
                        <i class="bi bi-exclamation-triangle me-1"></i> Este pago no es del día de hoy: la pasarela <strong>descontará su comisión</strong> de la devolución a la agencia.
                    </div>
                    <div class="mb-3">
                        <label class="form-label fw-semibold">Monto a devolver (S/) <span class="text-danger">*</span></label>
                        <input type="number" step="0.01" min="0.01" name="monto" id="devolverMonto" class="form-control" required>
                        <div class="form-text">Máximo: S/ <span id="devolverMaximo"></span>. Puedes devolver una parte (p. ej. descontando penalidad).</div>
                    </div>
                    <div class="mb-3">
                        <label class="form-label fw-semibold">Motivo <span class="text-danger">*</span></label>
                        <textarea name="motivo" rows="2" class="form-control" required minlength="3" placeholder="Ej: Reserva cancelada por el cliente con 10 días de anticipación."></textarea>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-light" data-bs-dismiss="modal">Cancelar</button>
                    <button type="submit" class="btn btn-secondary" data-confirm="El dinero se devolverá al cliente por la pasarela. Esta acción no se puede deshacer." data-confirm-title="¿Confirmar la devolución?" data-confirm-ok="Sí, devolver" data-confirm-variant="danger">Confirmar Devolución</button>
                </div>
            </div>
        </form>
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function () {
    // Modal Devolver (pagos online)
    const modalDevolverEl = document.getElementById('modalDevolver');
    if (modalDevolverEl) {
        const modalDevolver = new bootstrap.Modal(modalDevolverEl);
        const formDevolver = document.getElementById('formDevolver');
        document.querySelectorAll('.btn-devolver-pago').forEach(btn => {
            btn.addEventListener('click', function () {
                const max = this.getAttribute('data-devolvible');
                formDevolver.action = `/pagos/${this.getAttribute('data-id')}/devolver`;
                document.getElementById('devolverOperacion').textContent = this.getAttribute('data-operacion');
                document.getElementById('devolverMaximo').textContent = max;
                const inputMonto = document.getElementById('devolverMonto');
                inputMonto.max = max;
                inputMonto.value = max;
                document.getElementById('devolverAvisoComision').classList.toggle('d-none', this.getAttribute('data-mismo-dia') === '1');
                modalDevolver.show();
            });
        });
    }

    const modalRegistro = document.getElementById('modalRegistrarPago');
    if (modalRegistro) {
        const cotizacion = document.getElementById('selectCotizacionPago');
        const metodo = document.getElementById('selectMetodoPago');
        const monto = document.getElementById('inputMontoBase');

        const monedaActual = () => cotizacion.selectedOptions[0]?.dataset.moneda || 'PEN';
        const formatear = (valor) => monedaActual() + ' ' + (Number(valor) || 0).toFixed(2);

        function actualizarTotal() {
            const base = Number(monto.value) || 0;
            const porcentaje = Number(metodo.selectedOptions[0]?.dataset.recargo) || 0;
            const recargo = Math.round(base * porcentaje) / 100;
            document.getElementById('inputMontoTotal').value = formatear(base + recargo);
            document.getElementById('montoRecargo').textContent = 'Recargo ' + formatear(recargo);
        }

        function mostrarSaldo() {
            const opcion = cotizacion.selectedOptions[0];
            const elegida = Boolean(cotizacion.value);
            const maximo = Number(opcion?.dataset.maximo) || 0;
            const aviso = document.getElementById('avisoSaldoPago');

            document.getElementById('resumenCotizacionPago').classList.toggle('d-none', !elegida);
            document.getElementById('pagoCotizado').textContent = formatear(opcion?.dataset.total);
            document.getElementById('pagoValidado').textContent = formatear(opcion?.dataset.validado);
            document.getElementById('pagoPendiente').textContent = formatear(opcion?.dataset.saldo);
            document.getElementById('pagoDisponible').textContent = formatear(maximo);
            aviso.classList.toggle('d-none', !elegida || maximo > 0);
            aviso.textContent = Number(opcion?.dataset.saldo) > 0
                ? 'El saldo está cubierto por pagos pendientes de revisión.'
                : 'El total ya está pagado.';
            monto.max = elegida ? maximo : '';
            document.getElementById('guardarPago').disabled = !elegida || maximo <= 0;
            actualizarTotal();
        }

        function sincronizarMetodo() {
            const requiere = metodo.selectedOptions[0]?.dataset.requiere === '1';
            document.getElementById('inputNumeroOperacion').required = requiere;
            document.getElementById('inputComprobante').required = requiere;
            document.querySelectorAll('.marca-requiere').forEach(el => el.classList.toggle('d-none', !requiere));
            actualizarTotal();
        }

        cotizacion.addEventListener('change', mostrarSaldo);
        metodo.addEventListener('change', sincronizarMetodo);
        monto.addEventListener('input', actualizarTotal);
        mostrarSaldo();
        sincronizarMetodo();

        @if($abrirRegistro)
            bootstrap.Modal.getOrCreateInstance(modalRegistro).show();
        @endif
    }

    // Modal Rechazar
    const modalRechazar = new bootstrap.Modal(document.getElementById('modalRechazar'));
    const formRechazar = document.getElementById('formRechazar');
    document.querySelectorAll('.btn-rechazar-pago').forEach(btn => {
        btn.addEventListener('click', function () {
            const id = this.getAttribute('data-id');
            formRechazar.action = `/pagos/${id}/rechazar`;
            modalRechazar.show();
        });
    });
});
</script>
@endsection
