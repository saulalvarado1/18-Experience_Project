@extends('layouts.app')

@php
    // Esta vista sirve para registrar (CU15) y para editar una cotización VIGENTE (CU15, flujo Editar).
    $editando = isset($cotizacion);
    $itemsIniciales = old('items', $itemsIniciales ?? []);
@endphp

@section('title', ($editando ? 'Editar cotización' : 'Nueva Cotización') . ' — 18 Grados Sur')
@section('page_title', $editando ? 'Editar cotización' : 'Nueva cotización')

@section('content')
<div class="mb-4">
    <a href="{{ route('cotizaciones.index') }}" class="text-decoration-none text-muted mb-2 d-inline-block">
        <i class="bi bi-arrow-left me-1"></i> Volver a Cotizaciones
    </a>
    @if($editando)
        <h2 class="fw-bold text-dark mb-1">Editar cotización {{ $cotizacion->codigo }}</h2>
        <p class="text-muted mb-0">Solo las cotizaciones vigentes se pueden editar. Los servicios se reemplazan por los de este formulario.</p>
    @else
        <h2 class="fw-bold text-dark mb-1">Nueva cotización</h2>
        <p class="text-muted mb-0">Seleccione el cliente activo y añada tours con salidas programadas.</p>
    @endif
</div>

<form method="POST" action="{{ $editando ? route('cotizaciones.update', $cotizacion->id_cotizacion) : route('cotizaciones.store') }}" id="formCotizacion">
    @csrf
    <div class="row g-4">
        <div class="col-lg-4">
            <div class="card border-0 shadow-sm">
                <div class="card-header bg-white py-3 fw-bold">1. Datos del Cliente y Vigencia</div>
                <div class="card-body">
                    <div class="mb-3">
                        <label class="form-label fw-semibold" for="clienteCotizacion">Cliente <span class="text-danger">*</span></label>
                        @if($editando)
                        <input type="text" id="clienteCotizacion" class="form-control bg-light" readonly value="{{ $cotizacion->cliente->persona->numero_documento }} — {{ $cotizacion->cliente->persona->nombreCompleto() }}">
                        @else
                        <input type="search" id="buscarCliente" class="form-control mb-2" aria-label="Buscar cliente por documento o nombre" placeholder="Documento o nombre">
                        <select name="id_cliente" id="clienteCotizacion" class="form-select" required>
                            <option value="">-- Seleccione un Cliente --</option>
                            @foreach($clientes as $cli)
                            <option value="{{ $cli->id_cliente }}" {{ old('id_cliente', request('cliente_id')) == $cli->id_cliente ? 'selected' : '' }}>
                                {{ $cli->persona->numero_documento }} — {{ $cli->persona->nombreCompleto() }}
                            </option>
                            @endforeach
                        </select>
                        <a class="btn btn-link px-0" href="{{ route('clientes.index', ['origen' => 'cotizacion']) }}">Registrar cliente</a>
                        @error('id_cliente')<p class="text-danger small mb-0">{{ $message }}</p>@enderror
                        @endif
                    </div>

                    <div class="mb-3">
                        <label class="form-label fw-semibold">Vigente hasta</label>
                        <input type="date" name="vigencia_hasta" class="form-control" value="{{ old('vigencia_hasta', $editando && $cotizacion->vigencia_hasta ? $cotizacion->vigencia_hasta->format('Y-m-d') : now()->addDays(7)->format('Y-m-d')) }}">
                        <small class="text-muted">Por defecto: 7 días de vigencia.</small>
                    </div>

                    <div class="mb-3">
                        <label class="form-label fw-semibold">Observaciones</label>
                        <textarea name="observacion" rows="3" class="form-control" placeholder="Notas internas o solicitudes del cliente">{{ old('observacion', $editando ? $cotizacion->observacion : '') }}</textarea>
                    </div>

                    <hr>
                    <div class="d-flex justify-content-between align-items-center">
                        <span class="fs-5 fw-bold text-dark">Total Estimado:</span>
                        <span class="fs-4 fw-bold text-primary" id="lblTotalCotizacion" aria-live="polite">0.00</span>
                    </div>

                    <button type="submit" class="btn btn-primary w-100 mt-3 shadow-sm py-2">
                        <i class="bi bi-save me-1"></i> {{ $editando ? 'Guardar cambios' : 'Emitir Cotización' }}
                    </button>
                </div>
            </div>
        </div>

        <div class="col-lg-8">
            <div class="card border-0 shadow-sm">
                <div class="card-header bg-white py-3 d-flex justify-content-between align-items-center">
                    <span class="fw-bold">2. Tours y Paquetes a Cotizar</span>
                    <button type="button" class="btn btn-sm btn-outline-primary" id="btnAgregarItem">
                        <i class="bi bi-plus-lg me-1"></i> Añadir Tour
                    </button>
                </div>
                <div class="card-body">
                    <div id="itemsContainer">
                        <!-- Items dinámicos -->
                    </div>
                </div>
            </div>
        </div>
    </div>
</form>

<template id="itemTemplate">
    <div class="border rounded p-3 mb-3 item-row bg-light">
        <div class="d-flex justify-content-between align-items-center mb-2">
            <span class="fw-bold text-primary item-numero">Ítem #1</span>
            <button type="button" class="btn btn-sm btn-outline-danger btn-eliminar-item" aria-label="Quitar servicio">
                <i class="bi bi-trash"></i>
            </button>
        </div>
        <div class="row g-2">
            <div class="col-md-4">
                <label class="form-label small fw-semibold">Producto Turístico</label>
                <select class="form-select form-select-sm select-producto" required>
                    <option value="" data-precio="0">-- Seleccione Tour --</option>
                    @foreach($productos as $p)
                    <option value="{{ $p->id_producto }}" data-precio="{{ $p->precio_base }}" data-moneda="{{ $p->moneda }}" data-tipo="{{ $p->tipo_producto }}" data-minimo="{{ max(1, (int) $p->minimo_pasajeros) }}">
                        {{ $p->codigo }} - {{ $p->nombre }} ({{ $p->moneda }} {{ number_format($p->precio_base, 2) }}{{ $p->minimo_pasajeros > 1 ? ' · mín. ' . $p->minimo_pasajeros . ' pax' : '' }})
                    </option>
                    @endforeach
                </select>
            </div>
            <div class="col-md-4">
                <label class="form-label small fw-semibold">Salida Programada</label>
                <select class="form-select form-select-sm select-salida">
                    <option value="">Cualquiera / Por definir</option>
                    @foreach($productos as $p)
                        @foreach($p->salidas as $s)
                        <option value="{{ $s->id_salida }}" data-producto="{{ $p->id_producto }}" data-cupos="{{ $s->cupos_disponibles }}">
                            {{ $s->fecha->format('d/m/Y') }} {{ substr($s->hora, 0, 5) }} ({{ $s->cupos_disponibles }} cupos)
                        </option>
                        @endforeach
                    @endforeach
                </select>
            </div>
            <div class="col-md-2">
                <label class="form-label small fw-semibold">Pasajeros</label>
                <input type="number" class="form-control form-control-sm input-pasajeros" value="1" min="1" required>
            </div>
            <div class="col-md-2">
                <label class="form-label small fw-semibold">Precio unitario</label>
                <input type="number" min="0" step="0.01" class="form-control form-control-sm input-precio" value="0.00" required>
            </div>
            <div class="col-md-3">
                <label class="form-label small fw-semibold">Monto adicional</label>
                <input type="number" min="0" step="0.01" class="form-control form-control-sm input-adicional" value="0.00">
            </div>
            <input type="hidden" class="input-observacion">
        </div>
        <div class="text-end mt-2">
            <span class="small text-muted me-2">Subtotal:</span>
            <span class="fw-bold text-success span-subtotal">S/ 0.00</span>
        </div>
    </div>
</template>

<script>
document.addEventListener('DOMContentLoaded', function () {
    const container = document.getElementById('itemsContainer');
    const template = document.getElementById('itemTemplate');
    const btnAgregar = document.getElementById('btnAgregarItem');
    const lblTotal = document.getElementById('lblTotalCotizacion');

    let itemIndex = 0;

    const buscarCliente = document.getElementById('buscarCliente');
    const cliente = document.getElementById('clienteCotizacion');
    buscarCliente?.addEventListener('input', function () {
        const termino = buscarCliente.value.trim().toLocaleLowerCase();
        for (const opcion of cliente.options) {
            const visible = !opcion.value || opcion.textContent.toLocaleLowerCase().includes(termino);
            opcion.hidden = !visible;
            opcion.disabled = !visible;
        }
        if (cliente.selectedOptions[0]?.disabled) cliente.value = '';
    });

    function recalcularTotales() {
        let total = 0;
        const rows = container.querySelectorAll('.item-row');
        const monedas = new Set();
        const servicios = new Set();
        rows.forEach((row, idx) => {
            row.querySelector('.item-numero').textContent = `Ítem #${idx + 1}`;
            const cant = parseInt(row.querySelector('.input-pasajeros').value) || 0;
            const precio = parseFloat(row.querySelector('.input-precio').value) || 0;
            const adicional = parseFloat(row.querySelector('.input-adicional').value) || 0;
            const producto = row.querySelector('.select-producto');
            const salida = row.querySelector('.select-salida');
            const moneda = producto.selectedOptions[0]?.dataset.moneda;
            const clave = producto.value + ':' + salida.value;
            let error = '';
            if (moneda && monedas.size && !monedas.has(moneda)) {
                error = 'Todos los servicios deben usar la misma moneda.';
            } else if (producto.value && servicios.has(clave)) {
                error = 'El producto y la salida ya están en la cotización.';
            }
            producto.setCustomValidity(error);
            if (moneda) monedas.add(moneda);
            if (producto.value) servicios.add(clave);
            const subtotal = Math.round((cant * precio + adicional) * 100) / 100;
            row.querySelector('.span-subtotal').textContent = [moneda, subtotal.toFixed(2)].filter(Boolean).join(' ');
            total += subtotal;
        });
        lblTotal.textContent = monedas.size > 1 ? 'Monedas distintas' : [...monedas, total.toFixed(2)].join(' ');
    }

    function agregarFila(inicial) {
        const clone = template.content.cloneNode(true);
        const row = clone.querySelector('.item-row');
        const idx = itemIndex++;

        const selectProd = row.querySelector('.select-producto');
        selectProd.name = `items[${idx}][id_producto]`;

        const selectSalida = row.querySelector('.select-salida');
        selectSalida.name = `items[${idx}][id_salida]`;

        const inputPasajeros = row.querySelector('.input-pasajeros');
        inputPasajeros.name = `items[${idx}][cantidad_pasajeros]`;

        const inputPrecio = row.querySelector('.input-precio');
        inputPrecio.name = `items[${idx}][precio_unitario]`;

        const inputAdicional = row.querySelector('.input-adicional');
        inputAdicional.name = 'items[' + idx + '][monto_adicional]';
        const inputObservacion = row.querySelector('.input-observacion');
        inputObservacion.name = 'items[' + idx + '][observacion]';

        for (const campo of [selectProd, selectSalida, inputPasajeros, inputPrecio, inputAdicional]) {
            campo.id = campo.name;
            campo.previousElementSibling.htmlFor = campo.id;
        }

        function filtrarSalidas() {
            const requiereSalida = selectProd.selectedOptions[0]?.dataset.tipo === 'TOUR_LOCAL';
            selectSalida.required = requiereSalida;
            selectSalida.options[0].textContent = requiereSalida ? 'Seleccione una salida' : 'Por definir';
            for (const opcion of selectSalida.options) {
                if (!opcion.value) continue;
                const disponible = opcion.dataset.producto === selectProd.value
                    && Number(opcion.dataset.cupos) >= Number(inputPasajeros.value);
                opcion.hidden = !disponible;
                opcion.disabled = !disponible;
            }
            if (selectSalida.selectedOptions[0]?.disabled) selectSalida.value = '';
        }

        selectProd.addEventListener('change', function () {
            const opt = selectProd.options[selectProd.selectedIndex];
            const precio = opt.getAttribute('data-precio') || 0;
            inputPrecio.value = parseFloat(precio).toFixed(2);

            // Mínimo de pasajeros del tour (RN09 / CU15)
            const minimo = parseInt(opt.getAttribute('data-minimo')) || 1;
            inputPasajeros.min = minimo;
            if ((parseInt(inputPasajeros.value) || 0) < minimo) inputPasajeros.value = minimo;

            selectSalida.value = '';
            filtrarSalidas();
            recalcularTotales();
        });

        inputPasajeros.addEventListener('input', () => {
            filtrarSalidas();
            recalcularTotales();
        });
        selectSalida.addEventListener('change', recalcularTotales);
        inputAdicional.addEventListener('input', recalcularTotales);
        inputPrecio.addEventListener('input', recalcularTotales);

        row.querySelector('.btn-eliminar-item').addEventListener('click', function () {
            if (container.querySelectorAll('.item-row').length > 1) {
                row.remove();
                recalcularTotales();
            } else {
                alert('Debe conservar al menos un ítem en la cotización.');
            }
        });

        container.appendChild(row);

        // Precarga (edición o regreso con errores)
        if (inicial && inicial.id_producto) {
            selectProd.value = String(inicial.id_producto);
            selectProd.dispatchEvent(new Event('change'));
            inputPasajeros.value = inicial.cantidad_pasajeros || 1;
            if (inicial.precio_unitario != null) inputPrecio.value = Number(inicial.precio_unitario).toFixed(2);
            inputAdicional.value = Number(inicial.monto_adicional || 0).toFixed(2);
            inputObservacion.value = inicial.observacion || '';
            selectSalida.value = inicial.id_salida ? String(inicial.id_salida) : '';
        }
        filtrarSalidas();
        recalcularTotales();
    }

    btnAgregar.addEventListener('click', () => agregarFila());
    const iniciales = Object.values(@json($itemsIniciales));
    if (iniciales.length) {
        iniciales.forEach(agregarFila);
    } else {
        agregarFila(); // inicializar con un ítem
    }
});
</script>
@endsection
