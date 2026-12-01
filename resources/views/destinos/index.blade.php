@extends('layouts.app')

@section('title', 'Destinos')
@section('page_title', 'Destinos')

@section('styles')
<link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css" crossorigin="" />
<style>
    #mapaSelectorDestino {
        height: 220px;
        border-radius: 10px;
        border: 1px solid #dee2e6;
        background: #f1f5f9;
        z-index: 1;
    }
</style>
@endsection

@section('content')
<div class="container-fluid">
    <div class="mb-4">
        <h2 class="fw-bold text-dark mb-1">Destinos</h2>
        <p class="text-muted mb-0">Lugares turísticos que forman parte de los tours.</p>
    </div>

    <!-- Filtros y Botón Nuevo Destino -->
    <div class="card border-0 shadow-sm rounded-3 mb-4">
        <div class="card-body p-3">
            <form action="{{ route('destinos.index') }}" method="GET" class="row g-2 align-items-center">
                <div class="col-md-5">
                    <div class="input-group">
                        <span class="input-group-text bg-light"><i class="bi bi-search"></i></span>
                        <input type="text" class="form-control" name="buscar" value="{{ $termino ?? '' }}" placeholder="Buscar por nombre, ubicación o descripción...">
                    </div>
                </div>
                <div class="col-md-3">
                    <select class="form-select" name="estado">
                        <option value="TODOS" {{ ($estado ?? '') === 'TODOS' ? 'selected' : '' }}>Estado: Todos</option>
                        <option value="ACTIVOS" {{ ($estado ?? '') === 'ACTIVOS' ? 'selected' : '' }}>Estado: Solo Activos</option>
                        <option value="INACTIVOS" {{ ($estado ?? '') === 'INACTIVOS' ? 'selected' : '' }}>Estado: Solo Inactivos</option>
                    </select>
                </div>
                <div class="col-md-2">
                    <button type="submit" class="btn btn-secondary w-100 fw-semibold">
                        <i class="bi bi-filter me-1"></i> Filtrar
                    </button>
                </div>
                <div class="col-md-2 text-end">
                    <button type="button" class="btn btn-primary w-100 fw-semibold" data-bs-toggle="modal" data-bs-target="#modalDestino" onclick="prepararNuevoDestino()">
                        <i class="bi bi-plus-circle-fill me-1"></i> Nuevo destino
                    </button>
                </div>
            </form>
        </div>
    </div>

    <!-- Tabla de Destinos (PnlDestinos) -->
    <div class="card border-0 shadow-sm rounded-3">
        <div class="card-body p-0">
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0">
                    <thead class="table-light text-secondary text-uppercase" style="font-size: 0.75rem;">
                        <tr>
                            <th class="ps-4">ID</th>
                            <th>Nombre</th>
                            <th>Ubicación</th>
                            <th>Altitud</th>
                            <th>Temporada</th>
                            <th class="text-center">Estado</th>
                            <th class="pe-4 text-end">Acciones</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($destinos as $d)
                            <tr>
                                <td class="ps-4 fw-semibold text-muted">#{{ $d->id_destino }}</td>
                                <td class="fw-bold text-dark">{{ $d->nombre }}</td>
                                <td>
                                    <i class="bi bi-geo-alt text-danger me-1"></i> {{ $d->ubicacion ?? '—' }}
                                    @if ($d->latitud !== null && $d->longitud !== null)
                                        <span class="badge bg-success bg-opacity-10 text-success ms-1" title="Ubicado en el mapa ({{ $d->latitud }}, {{ $d->longitud }})">
                                            <i class="bi bi-pin-map-fill"></i> Mapa
                                        </span>
                                    @endif
                                </td>
                                <td>{{ $d->altitud_msnm ? number_format($d->altitud_msnm, 0) . ' msnm' : '—' }}</td>
                                <td><span class="badge bg-light text-dark border">{{ $d->temporada_recomendada ?? 'Todo el año' }}</span></td>
                                <td class="text-center">
                                    @if ($d->activo)
                                        <span class="badge bg-success bg-opacity-10 text-success fw-bold px-2 py-1">ACTIVO</span>
                                    @else
                                        <span class="badge bg-danger bg-opacity-10 text-danger fw-bold px-2 py-1">INACTIVO</span>
                                    @endif
                                </td>
                                <td class="pe-4 text-end">
                                    <div class="btn-group btn-group-sm">
                                        <button type="button" class="btn btn-outline-secondary" title="Editar" onclick='editarDestino(@json($d))'>
                                            <i class="bi bi-pencil-square"></i> Editar
                                        </button>
                                        <form action="{{ route('destinos.toggle', $d->id_destino) }}" method="POST" class="d-inline" data-confirm="El destino pasará a activo o inactivo." data-confirm-title="¿Cambiar estado del destino?" data-confirm-ok="Sí, cambiar" data-confirm-variant="warning">
                                            @csrf
                                            <button type="submit" class="btn {{ $d->activo ? 'btn-outline-danger' : 'btn-outline-success' }}">
                                                <i class="bi {{ $d->activo ? 'bi-eye-slash' : 'bi-eye' }}"></i>
                                            </button>
                                        </form>
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="7" class="text-center py-5 text-muted">
                                    <i class="bi bi-compass fs-2 d-block mb-2"></i>
                                    No hay destinos turísticos registrados.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            <div class="p-3 border-top d-flex justify-content-end">
                {{ $destinos->withQueryString()->links() }}
            </div>
        </div>
    </div>
</div>

<!-- Modal: Registrar / Editar Destino (DlgDestino) -->
<div class="modal fade" id="modalDestino" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-lg">
        <div class="modal-content border-0 shadow">
            <div class="modal-header bg-light">
                <h5 class="modal-title fw-bold" id="modalDestinoTitulo">Registrar Destino Turístico</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <form id="formDestino" method="POST" action="{{ route('destinos.store') }}">
                @csrf
                <input type="hidden" name="_method" id="formDestinoMethod" value="POST">

                <div class="modal-body p-4">
                    <div class="row g-3 mb-3">
                        <div class="col-md-7">
                            <label class="form-label small fw-semibold">Nombre del Destino *</label>
                            <input type="text" class="form-control" name="nombre" id="dest_nombre" placeholder="Ej: Valle de los Géiseres" required>
                        </div>
                        <div class="col-md-5">
                            <label class="form-label small fw-semibold">Ubicación</label>
                            <input type="text" class="form-control" name="ubicacion" id="dest_ubicacion" placeholder="Ej: Candarave - Tacna">
                        </div>
                        <div class="col-md-4">
                            <label class="form-label small fw-semibold">Altitud (msnm)</label>
                            <input type="number" step="0.01" class="form-control" name="altitud_msnm" id="dest_altitud" placeholder="Ej: 4320">
                        </div>
                        <div class="col-md-8">
                            <label class="form-label small fw-semibold">Temporada Recomendada</label>
                            <input type="text" class="form-control" name="temporada_recomendada" id="dest_temporada" placeholder="Ej: Mayo a Noviembre">
                        </div>
                    </div>

                    <div class="mb-3">
                        <label class="form-label small fw-semibold">Descripción del Destino</label>
                        <textarea class="form-control" name="descripcion" id="dest_descripcion" rows="2" placeholder="Resumen de los atractivos del lugar..."></textarea>
                    </div>

                    <div class="mb-3">
                        <label class="form-label small fw-semibold">¿Cómo llegar? (Accesibilidad)</label>
                        <textarea class="form-control" name="como_llegar" id="dest_como_llegar" rows="2" placeholder="Ruta terrestre, tiempo estimado de viaje..."></textarea>
                    </div>

                    <div class="mb-3">
                        <label class="form-label small fw-semibold">Recomendaciones para el Turista</label>
                        <textarea class="form-control" name="recomendaciones" id="dest_recomendaciones" rows="2" placeholder="Llevar ropa abrigadora, bloqueador, pastillas para la altura..."></textarea>
                    </div>

                    <!-- Geolocalización opcional para el Mapa de Zonas -->
                    <div class="border rounded-3 p-3 bg-light bg-opacity-50">
                        <div class="d-flex justify-content-between align-items-center mb-2">
                            <label class="form-label small fw-bold text-dark mb-0">
                                <i class="bi bi-pin-map-fill text-teal me-1" style="color: #0f766e;"></i> Ubicación en el Mapa de Zonas (Opcional)
                            </label>
                            <button type="button" class="btn btn-outline-secondary btn-sm py-0 px-2" style="font-size: 0.72rem;" onclick="limpiarCoordenadasDestino()">
                                <i class="bi bi-x-circle me-1"></i> Quitar pin
                            </button>
                        </div>
                        <small class="text-muted d-block mb-2" style="font-size: 0.75rem;">
                            Haz clic en el mapa para marcar la zona del destino en Tacna, o deja los campos vacíos si aún no tienes las coordenadas.
                        </small>
                        <div class="row g-2 mb-2">
                            <div class="col-md-4">
                                <input type="number" step="0.000001" min="-90" max="90" class="form-control form-control-sm" name="latitud" id="dest_latitud" placeholder="Latitud (ej. -17.878300)">
                            </div>
                            <div class="col-md-4">
                                <input type="number" step="0.000001" min="-180" max="180" class="form-control form-control-sm" name="longitud" id="dest_longitud" placeholder="Longitud (ej. -70.111900)">
                            </div>
                            <div class="col-md-4">
                                <div class="input-group input-group-sm">
                                    <input type="number" min="200" max="50000" step="100" class="form-control" name="radio_zona_m" id="dest_radio_zona" placeholder="1500" value="1500">
                                    <span class="input-group-text">m zona</span>
                                </div>
                            </div>
                        </div>
                        <div id="mapaSelectorDestino"></div>
                        <div id="mapaSelectorOffline" class="d-none small text-muted text-center py-3">
                            <i class="bi bi-wifi-off me-1"></i> Mapa interactivo no disponible sin conexión. Puedes ingresar latitud y longitud manualmente.
                        </div>
                    </div>
                </div>

                <div class="modal-footer bg-light">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancelar</button>
                    <button type="submit" class="btn btn-primary fw-semibold">Guardar Destino</button>
                </div>
            </form>
        </div>
    </div>
</div>
@endsection

@section('scripts')
<script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js" crossorigin=""></script>
<script>
    const TACNA_CENTRO = [-17.75, -70.18];
    let mapaSelector = null;
    let marcadorSelector = null;
    let circuloSelector = null;

    function inicializarMapaSelector() {
        const cont = document.getElementById('mapaSelectorDestino');
        const aviso = document.getElementById('mapaSelectorOffline');

        if (typeof L === 'undefined') {
            cont.classList.add('d-none');
            aviso.classList.remove('d-none');
            return;
        }

        if (!mapaSelector) {
            mapaSelector = L.map('mapaSelectorDestino').setView(TACNA_CENTRO, 9);
            L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
                attribution: '&copy; OpenStreetMap',
                maxZoom: 18
            }).addTo(mapaSelector);

            mapaSelector.on('click', function (e) {
                const lat = Number(e.latlng.lat.toFixed(6));
                const lng = Number(e.latlng.lng.toFixed(6));
                document.getElementById('dest_latitud').value = lat;
                document.getElementById('dest_longitud').value = lng;
                actualizarPinSelector(lat, lng);
            });
        }

        setTimeout(() => {
            mapaSelector.invalidateSize();
            const latVal = parseFloat(document.getElementById('dest_latitud').value);
            const lngVal = parseFloat(document.getElementById('dest_longitud').value);
            if (!isNaN(latVal) && !isNaN(lngVal)) {
                actualizarPinSelector(latVal, lngVal, true);
            } else {
                quitarCapasSelector();
                mapaSelector.setView(TACNA_CENTRO, 9);
            }
        }, 180);
    }

    function actualizarPinSelector(lat, lng, centrar = false) {
        if (!mapaSelector || typeof L === 'undefined') return;
        const radio = parseInt(document.getElementById('dest_radio_zona').value, 10) || 1500;

        quitarCapasSelector();
        marcadorSelector = L.marker([lat, lng]).addTo(mapaSelector);
        circuloSelector = L.circle([lat, lng], {
            radius: radio,
            color: '#0f766e',
            fillColor: '#14b8a6',
            fillOpacity: 0.2,
            weight: 2
        }).addTo(mapaSelector);

        if (centrar) {
            mapaSelector.setView([lat, lng], 12);
        }
    }

    function quitarCapasSelector() {
        if (marcadorSelector && mapaSelector) {
            mapaSelector.removeLayer(marcadorSelector);
            marcadorSelector = null;
        }
        if (circuloSelector && mapaSelector) {
            mapaSelector.removeLayer(circuloSelector);
            circuloSelector = null;
        }
    }

    function limpiarCoordenadasDestino() {
        document.getElementById('dest_latitud').value = '';
        document.getElementById('dest_longitud').value = '';
        document.getElementById('dest_radio_zona').value = '1500';
        quitarCapasSelector();
    }

    document.getElementById('modalDestino').addEventListener('shown.bs.modal', inicializarMapaSelector);

    ['dest_latitud', 'dest_longitud', 'dest_radio_zona'].forEach(id => {
        document.getElementById(id).addEventListener('change', () => {
            const lat = parseFloat(document.getElementById('dest_latitud').value);
            const lng = parseFloat(document.getElementById('dest_longitud').value);
            if (!isNaN(lat) && !isNaN(lng)) {
                actualizarPinSelector(lat, lng, true);
            }
        });
    });

    function prepararNuevoDestino() {
        document.getElementById('modalDestinoTitulo').innerText = 'Registrar Destino Turístico';
        document.getElementById('formDestino').action = '{{ route('destinos.store') }}';
        document.getElementById('formDestinoMethod').value = 'POST';
        document.getElementById('formDestino').reset();
        document.getElementById('dest_radio_zona').value = '1500';
        quitarCapasSelector();
    }

    function editarDestino(d) {
        document.getElementById('modalDestinoTitulo').innerText = 'Editar Destino: ' + d.nombre;
        document.getElementById('formDestino').action = '/destinos/' + d.id_destino;
        document.getElementById('formDestinoMethod').value = 'PUT';

        document.getElementById('dest_nombre').value = d.nombre;
        document.getElementById('dest_ubicacion').value = d.ubicacion || '';
        document.getElementById('dest_altitud').value = d.altitud_msnm || '';
        document.getElementById('dest_temporada').value = d.temporada_recomendada || '';
        document.getElementById('dest_descripcion').value = d.descripcion || '';
        document.getElementById('dest_como_llegar').value = d.como_llegar || '';
        document.getElementById('dest_recomendaciones').value = d.recomendaciones || '';
        document.getElementById('dest_latitud').value = d.latitud ?? '';
        document.getElementById('dest_longitud').value = d.longitud ?? '';
        document.getElementById('dest_radio_zona').value = d.radio_zona_m ?? 1500;

        new bootstrap.Modal(document.getElementById('modalDestino')).show();
    }
</script>
@endsection
