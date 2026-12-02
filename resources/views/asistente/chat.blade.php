@extends('layouts.app')

@section('title', 'Asistente IA de Recomendaciones')
@section('page_title', 'Asistente Turístico con Inteligencia Artificial')

@section('styles')
<link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css" crossorigin="" />
<style>
    #mapa-zonas-tacna {
        height: 270px;
        width: 100%;
        border-radius: 0 0 1rem 1rem;
        background: #eef2f6;
        transition: height 0.25s ease;
        z-index: 1;
    }
    #mapa-zonas-tacna.mapa-expandido {
        height: 430px;
    }
    .destino-chip {
        cursor: pointer;
        transition: all 0.15s ease;
    }
    .destino-chip:hover {
        background-color: #ecfdf5 !important;
        border-color: #0d9488 !important;
        transform: translateY(-1px);
    }
    .destino-chip.destino-resaltado {
        background-color: #ccfbf1 !important;
        border-color: #0f766e !important;
        box-shadow: 0 0 0 2px rgba(13, 148, 136, 0.2);
    }
    .leyenda-punto {
        display: inline-block;
        width: 10px;
        height: 10px;
        border-radius: 50%;
        margin-right: 4px;
    }
</style>
@endsection

@section('content')
@php
    $destinosMapa = $destinos->filter(fn($d) => $d->latitud !== null && $d->longitud !== null)->values();
@endphp
<div class="container-fluid px-2 px-md-3 py-2">
    <div class="row g-3">
        <!-- Panel Lateral: Destinos, Sugerencias Rápidas y Métricas BI -->
        <div class="col-lg-4 col-xl-3">
            <!-- Tarjeta de bienvenida de Inti -->
            <div class="card border-0 shadow-sm rounded-4 mb-3" style="background: linear-gradient(135deg, #0f766e 0%, #115e59 100%); color: white;">
                <div class="card-body p-3 p-md-4">
                    <div class="d-flex align-items-center gap-3 mb-2">
                        <div class="bg-white text-teal p-2 rounded-circle shadow-sm d-flex align-items-center justify-content-center" style="width: 48px; height: 48px; color: #0f766e;">
                            <i class="bi bi-robot fs-3"></i>
                        </div>
                        <div>
                            <h5 class="fw-bold mb-0 text-white">Inti AI</h5>
                            <span class="badge bg-light text-dark fw-bold rounded-pill" style="font-size: 0.7rem;">
                                <i class="bi bi-circle-fill text-success" style="font-size: 8px;"></i> Activo • RAG Tacna
                            </span>
                        </div>
                    </div>
                    <p class="small text-white-50 mb-0">
                        Asistente turístico conectado en tiempo real con la base de datos de <strong>18 Experience</strong> para recomendar destinos, zonas y cupos en Tacna.
                    </p>
                </div>
            </div>

            <!-- Preguntas Sugeridas / Más Frecuentes (Dinámicas con BI) -->
            <div class="card border-0 shadow-sm rounded-4 mb-3">
                <div class="card-header bg-white border-0 pt-3 pb-2 px-3 d-flex align-items-center justify-content-between">
                    <span class="fw-bold text-dark small"><i class="bi bi-lightning-charge-fill text-warning me-1"></i> Preguntas Más Frecuentes</span>
                    <span class="badge bg-light text-muted border" style="font-size: 0.65rem;">Top Consultas</span>
                </div>
                <div class="card-body p-2 p-md-3 pt-0">
                    <div class="d-flex flex-column gap-2" id="quick-questions">
                        @foreach($preguntasSugeridas as $sugerencia)
                            <button type="button" class="btn btn-outline-secondary btn-sm text-start rounded-3 p-2 d-flex align-items-start gap-2 border-1 bg-light bg-opacity-50 hover-shadow transition" onclick="usarPreguntaSugerida(this)" style="font-size: 0.8rem;">
                                <i class="bi bi-chat-dots text-teal mt-0.5" style="color: #0d9488;"></i>
                                <span class="text-secondary fw-semibold">{{ $sugerencia }}</span>
                            </button>
                        @endforeach
                    </div>
                </div>
            </div>

            <!-- Destinos Registrados en Tacna (Click para enfocar en el mapa) -->
            <div class="card border-0 shadow-sm rounded-4 mb-3">
                <div class="card-header bg-white border-0 pt-3 pb-2 px-3 d-flex align-items-center justify-content-between">
                    <span class="fw-bold text-dark small"><i class="bi bi-geo-alt-fill text-danger me-1"></i> Destinos Activos ({{ count($destinos) }})</span>
                    <span class="badge bg-secondary bg-opacity-10 text-secondary" style="font-size: 0.7rem;">Clic para ver zona</span>
                </div>
                <div class="card-body p-2 p-md-3 pt-0">
                    <div class="d-flex flex-wrap gap-1">
                        @foreach($destinos as $dest)
                            <button type="button"
                                    id="chip-destino-{{ $dest->id_destino }}"
                                    onclick="enfocarDestinoEnMapa({{ $dest->id_destino }})"
                                    class="btn bg-light text-dark border p-2 rounded-3 text-start mb-1 w-100 d-flex justify-content-between align-items-center destino-chip">
                                <span>
                                    <strong class="d-block" style="font-size: 0.8rem;">{{ $dest->nombre }}</strong>
                                    <small class="d-block text-muted" style="font-size: 0.7rem;">{{ $dest->ubicacion }}</small>
                                </span>
                                <span class="badge bg-teal bg-opacity-10 text-success border border-success border-opacity-25 flex-shrink-0 ms-1" style="font-size: 0.65rem;">
                                    {{ round($dest->altitud_msnm) }} msnm
                                </span>
                            </button>
                        @endforeach
                    </div>
                </div>
            </div>

            @if(auth()->check() && auth()->user()->tieneRol('GERENTE', 'COUNTER'))
                <!-- Botón de Analítica de Demanda BI para Personal -->
                <button type="button" class="btn btn-outline-teal w-100 rounded-4 py-2.5 shadow-sm fw-bold d-flex align-items-center justify-content-center gap-2" data-bs-toggle="modal" data-bs-target="#modalMetricasIa" style="color: #0f766e; border-color: #0f766e;">
                    <i class="bi bi-bar-chart-fill"></i> Analítica de Demanda IA (BI)
                </button>
            @endif
        </div>

        <!-- Panel Central: Mapa de Zonas + Chat de Conversación -->
        <div class="col-lg-8 col-xl-9 d-flex flex-column gap-3">

            <!-- Tarjeta del Mapa Interactivo de Zonas en Tacna -->
            <div class="card border-0 shadow-sm rounded-4" id="card-mapa-zonas">
                <div class="card-header bg-white border-bottom px-3 py-2 d-flex flex-wrap align-items-center justify-content-between gap-2 rounded-top-4">
                    <div class="d-flex align-items-center gap-2">
                        <div class="p-1.5 rounded-circle d-flex align-items-center justify-content-center" style="width: 34px; height: 34px; background-color: rgba(13, 148, 136, 0.12); color: #0f766e;">
                            <i class="bi bi-map-fill"></i>
                        </div>
                        <div>
                            <h6 class="fw-bold mb-0 text-dark" style="font-size: 0.92rem;">Mapa de Zonas Turísticas de Tacna</h6>
                            <small class="text-muted" id="mapa-estado-texto" style="font-size: 0.72rem;">
                                {{ count($destinosMapa) }} zonas geolocalizadas • Se sincroniza automáticamente con Inti
                            </small>
                        </div>
                    </div>

                    <div class="d-flex align-items-center gap-2 flex-wrap">
                        <div class="d-none d-md-flex align-items-center gap-2 me-2" style="font-size: 0.7rem;">
                            <span class="text-muted"><span class="leyenda-punto" style="background:#10b981;"></span>Valle (&lt;1500m)</span>
                            <span class="text-muted"><span class="leyenda-punto" style="background:#f59e0b;"></span>Sierra (1500-3500m)</span>
                            <span class="text-muted"><span class="leyenda-punto" style="background:#ef4444;"></span>Alta montaña (&gt;3500m)</span>
                        </div>
                        <button type="button" class="btn btn-outline-secondary btn-sm rounded-pill px-2 py-1" style="font-size: 0.72rem;" onclick="verTodasLasZonas()" title="Ver toda la región Tacna">
                            <i class="bi bi-arrows-fullscreen me-1"></i> Ver todo
                        </button>
                        <button type="button" class="btn btn-outline-secondary btn-sm rounded-pill px-2 py-1" style="font-size: 0.72rem;" id="btn-expandir-mapa" onclick="alternarTamanoMapa()">
                            <i class="bi bi-arrows-angle-expand"></i>
                        </button>
                        <button type="button" class="btn btn-outline-secondary btn-sm rounded-pill px-2 py-1" style="font-size: 0.72rem;" id="btn-toggle-mapa" onclick="alternarVisibilidadMapa()">
                            <i class="bi bi-chevron-up" id="icon-toggle-mapa"></i>
                        </button>
                    </div>
                </div>

                <div id="contenedor-mapa-body">
                    <div id="mapa-zonas-tacna"></div>
                    <div id="mapa-offline-fallback" class="d-none p-4 text-center text-muted small">
                        <i class="bi bi-wifi-off fs-4 d-block mb-1"></i>
                        No se pudieron cargar los mapas en línea (modo sin conexión). El chat y las recomendaciones siguen funcionando normalmente.
                    </div>
                </div>
            </div>

            <!-- Tarjeta del Chat -->
            <div class="card border-0 shadow-sm rounded-4 d-flex flex-column" style="height: 520px; min-height: 440px;">
                <!-- Header del Chat -->
                <div class="card-header bg-white border-bottom p-3 d-flex align-items-center justify-content-between rounded-top-4">
                    <div class="d-flex align-items-center gap-2">
                        <div class="p-2 rounded-circle" style="background-color: rgba(13, 148, 136, 0.1); color: #0d9488;">
                            <i class="bi bi-stars fs-5"></i>
                        </div>
                        <div>
                            <h6 class="fw-bold mb-0 text-dark">Asistente Virtual de Rutas y Recomendaciones</h6>
                            <small class="text-muted" id="chat-engine-badge">Motor Híbrido: Google Gemini + Respaldo Heurístico</small>
                        </div>
                    </div>
                    <div>
                        <button type="button" class="btn btn-outline-danger btn-sm rounded-pill px-3" onclick="limpiarChat()" title="Reiniciar chat">
                            <i class="bi bi-trash3 me-1"></i> <span class="d-none d-sm-inline">Limpiar</span>
                        </button>
                    </div>
                </div>

                <!-- Cuerpo de Mensajes (Scrollable) -->
                <div class="card-body p-3 p-md-4 overflow-auto flex-grow-1" id="chat-messages-container" style="background-color: #f8fafc;">
                    <!-- Mensaje inicial del bot -->
                    <div class="d-flex gap-2 mb-3">
                        <div class="rounded-circle d-flex align-items-center justify-content-center text-white flex-shrink-0" style="width: 38px; height: 38px; background: #0f766e;">
                            <i class="bi bi-robot"></i>
                        </div>
                        <div class="p-3 rounded-4 shadow-sm bg-white border" style="max-width: 85%;">
                            <div class="fw-bold text-dark small mb-1">Inti • 18 Experience</div>
                            <div class="text-secondary small" style="line-height: 1.6;">
                                ¡Hola! 👋 Soy <strong>Inti</strong>, tu asesor inteligente para viajes y experiencias turísticas en Tacna.
                                <br><br>
                                Conozco todos los circuitos de la agencia: <strong>Géiseres de Candarave</strong>, <strong>Petroglifos de Miculla</strong>, <strong>Ruta del Pisco en Pocollay</strong>, <strong>Alto de la Alianza</strong> y <strong>Tarata</strong>.
                                <br><br>
                                Cuéntame qué tipo de experiencia buscas y te mostraré <strong>en el mapa superior</strong> las zonas recomendadas junto con sus precios y salidas.
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Input Footer -->
                <div class="card-footer bg-white border-top p-2 p-md-3 rounded-bottom-4">
                    <form id="form-chat" onsubmit="enviarMensaje(event)" class="d-flex gap-2 align-items-center">
                        <input type="text" id="input-mensaje" class="form-control form-control-lg border-2 rounded-pill px-3 px-md-4 fs-6" placeholder="Escribe tu consulta turística aquí (ej. tour para niños, aguas termales...)" autocomplete="off" required>
                        <button type="submit" id="btn-enviar" class="btn btn-lg rounded-circle d-flex align-items-center justify-content-center text-white flex-shrink-0 shadow-sm" style="width: 48px; height: 48px; background: #0d9488;">
                            <i class="bi bi-send-fill" id="btn-icon"></i>
                            <div class="spinner-border spinner-border-sm text-light d-none" id="btn-spinner" role="status"></div>
                        </button>
                    </form>
                    <div class="d-flex justify-content-between align-items-center mt-2 px-2 text-muted" style="font-size: 0.72rem;">
                        <span><i class="bi bi-shield-check text-success me-1"></i> Precios, cupos y zonas sincronizados con 18 Experience</span>
                        <span class="d-none d-sm-inline">Presiona <kbd class="bg-light text-dark border">Enter</kbd> para enviar</span>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Modal de Analítica de Demanda Turística (BI) -->
@if(auth()->check() && auth()->user()->tieneRol('GERENTE', 'COUNTER'))
<div class="modal fade" id="modalMetricasIa" tabindex="-1" aria-labelledby="modalMetricasIaLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-lg">
        <div class="modal-content border-0 shadow-lg rounded-4">
            <div class="modal-header border-bottom px-4 py-3 bg-light rounded-top-4">
                <div class="d-flex align-items-center gap-2">
                    <i class="bi bi-graph-up-arrow fs-4 text-teal" style="color: #0f766e;"></i>
                    <h5 class="modal-title fw-bold text-dark" id="modalMetricasIaLabel">Analítica de Consultas IA (Business Intelligence)</h5>
                </div>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body p-4">
                <!-- Tarjetas KPI -->
                <div class="row g-3 mb-4">
                    <div class="col-sm-6 col-md-4">
                        <div class="p-3 bg-light rounded-3 border">
                            <span class="text-muted small fw-semibold">TOTAL CONSULTAS</span>
                            <h3 class="fw-bold text-teal mb-0" style="color: #0f766e;">{{ $metricas['total_consultas'] }}</h3>
                            <small class="text-muted">Preguntas registradas</small>
                        </div>
                    </div>
                    <div class="col-sm-6 col-md-4">
                        <div class="p-3 bg-light rounded-3 border">
                            <span class="text-muted small fw-semibold">TOP CATEGORÍA</span>
                            <h5 class="fw-bold text-dark mb-0 mt-1">
                                {{ $metricas['por_categoria']->first()?->categoria_detectada ?? 'N/A' }}
                            </h5>
                            <small class="text-muted">{{ $metricas['por_categoria']->first()?->total ?? 0 }} consultas</small>
                        </div>
                    </div>
                    <div class="col-sm-12 col-md-4">
                        <div class="p-3 bg-light rounded-3 border">
                            <span class="text-muted small fw-semibold">ESTADO DEL MOTOR</span>
                            <h6 class="fw-bold text-success mb-0 mt-1">
                                <i class="bi bi-shield-check"></i> Activo y Resiliente
                            </h6>
                            <small class="text-muted">Gemini RAG + Heurístico</small>
                        </div>
                    </div>
                </div>

                <!-- Desglose por Categoría de Interés -->
                <h6 class="fw-bold text-dark mb-3"><i class="bi bi-pie-chart-fill text-teal me-1" style="color: #0f766e;"></i> Demanda de Viajeros por Tipo de Experiencia:</h6>
                <div class="mb-4">
                    @forelse($metricas['por_categoria'] as $cat)
                        @php
                            $pct = $metricas['total_consultas'] > 0 ? round(($cat->total / $metricas['total_consultas']) * 100) : 0;
                        @endphp
                        <div class="mb-2">
                            <div class="d-flex justify-content-between small fw-semibold mb-1">
                                <span>{{ str_replace('_', ' ', $cat->categoria_detectada) }}</span>
                                <span class="text-muted">{{ $cat->total }} consultas ({{ $pct }}%)</span>
                            </div>
                            <div class="progress" style="height: 8px;">
                                <div class="progress-bar" style="width: {{ $pct }}%; background-color: #0d9488;"></div>
                            </div>
                        </div>
                    @empty
                        <p class="text-muted small">No hay suficientes datos registrados aún.</p>
                    @endforelse
                </div>

                <!-- Últimas consultas realizadas -->
                <h6 class="fw-bold text-dark mb-3"><i class="bi bi-clock-history text-teal me-1" style="color: #0f766e;"></i> Historial Reciente de Consultas:</h6>
                <div class="table-responsive">
                    <table class="table table-sm table-hover align-middle" style="font-size: 0.8rem;">
                        <thead class="table-light">
                            <tr>
                                <th>Fecha/Hora</th>
                                <th>Usuario</th>
                                <th>Pregunta</th>
                                <th>Categoría</th>
                                <th>Motor</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse($metricas['ultimas'] as $u)
                                <tr>
                                    <td class="text-muted">{{ $u->creado_en ? $u->creado_en->format('d/m H:i') : '-' }}</td>
                                    <td>{{ $u->usuario?->nombre_usuario ?? 'Visitante' }}</td>
                                    <td class="text-truncate" style="max-width: 200px;">{{ $u->pregunta }}</td>
                                    <td><span class="badge bg-secondary bg-opacity-10 text-secondary">{{ $u->categoria_detectada }}</span></td>
                                    <td><span class="badge bg-info bg-opacity-10 text-info">{{ $u->motor_usado }}</span></td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="5" class="text-center text-muted py-2">Sin consultas recientes.</td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
            <div class="modal-footer border-top px-4 py-2 bg-light rounded-bottom-4">
                <button type="button" class="btn btn-secondary btn-sm rounded-pill px-3" data-bs-dismiss="modal">Cerrar</button>
            </div>
        </div>
    </div>
</div>
@endif
@endsection

@section('scripts')
<script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js" crossorigin=""></script>
<script>
    const csrfToken = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '{{ csrf_token() }}';
    const chatContainer = document.getElementById('chat-messages-container');
    const inputMensaje = document.getElementById('input-mensaje');
    const btnEnviar = document.getElementById('btn-enviar');
    const btnIcon = document.getElementById('btn-icon');
    const btnSpinner = document.getElementById('btn-spinner');
    const DESTINOS_GEO = @json($destinosMapa);
    const TACNA_PLAZA = [-18.0146, -70.2536];

    let historialChat = [];
    let mapaZonas = null;
    let capasDestinos = {}; // id_destino => { marker, circle, data, color }
    let lineasRuta = [];

    function colorPorAltitud(altitud) {
        const m = parseFloat(altitud) || 0;
        if (m >= 3500) return { color: '#dc2626', fill: '#ef4444', etiqueta: 'Alta montaña' };
        if (m >= 1500) return { color: '#d97706', fill: '#f59e0b', etiqueta: 'Sierra andina' };
        return { color: '#059669', fill: '#10b981', etiqueta: 'Valle / baja altitud' };
    }

    function escaparHtml(str) {
        if (!str) return '';
        return String(str).replace(/&/g, '&amp;').replace(/</g, '&lt;').replace(/>/g, '&gt;').replace(/"/g, '&quot;');
    }

    function inicializarMapaZonas() {
        const cont = document.getElementById('mapa-zonas-tacna');
        const fallback = document.getElementById('mapa-offline-fallback');

        if (typeof L === 'undefined') {
            cont.classList.add('d-none');
            fallback.classList.remove('d-none');
            return;
        }

        mapaZonas = L.map('mapa-zonas-tacna', { scrollWheelZoom: false }).setView([-17.65, -70.18], 9);

        const tileLayer = L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
            attribution: '&copy; OpenStreetMap',
            maxZoom: 18
        });

        let tileErrors = 0;
        tileLayer.on('tileerror', () => {
            tileErrors++;
            if (tileErrors >= 4) {
                document.getElementById('mapa-estado-texto').textContent = 'Mapa sin conexión a tiles externos • El asistente sigue operativo';
            }
        });
        tileLayer.addTo(mapaZonas);

        // Marcador de referencia: Tacna Ciudad (Punto de partida de la agencia)
        const iconoTacna = L.divIcon({
            className: 'custom-tacna-pin',
            html: '<div style="background:#1d4ed8;color:#fff;border:2px solid #fff;border-radius:50%;width:16px;height:16px;box-shadow:0 2px 6px rgba(0,0,0,0.4);"></div>',
            iconSize: [16, 16],
            iconAnchor: [8, 8]
        });
        L.marker(TACNA_PLAZA, { icon: iconoTacna })
            .addTo(mapaZonas)
            .bindPopup('<strong>Ciudad de Tacna</strong><br><small>Punto de partida — Agencia 18 Experience</small>');

        // Dibujar todas las zonas turísticas geolocalizadas
        DESTINOS_GEO.forEach(d => {
            const lat = parseFloat(d.latitud);
            const lng = parseFloat(d.longitud);
            if (isNaN(lat) || isNaN(lng)) return;

            const estilo = colorPorAltitud(d.altitud_msnm);
            const radio = parseInt(d.radio_zona_m, 10) || 1500;

            const circle = L.circle([lat, lng], {
                radius: radio,
                color: estilo.color,
                fillColor: estilo.fill,
                fillOpacity: 0.22,
                weight: 2
            }).addTo(mapaZonas);

            const markerIcon = L.divIcon({
                className: 'custom-dest-pin',
                html: `<div style="background:${estilo.color};color:#fff;border:2px solid #fff;border-radius:50%;width:22px;height:22px;display:flex;align-items:center;justify-content:center;font-size:11px;font-weight:700;box-shadow:0 2px 6px rgba(0,0,0,0.35);"><i class="bi bi-geo-alt-fill"></i></div>`,
                iconSize: [22, 22],
                iconAnchor: [11, 11]
            });

            const popupHtml = `
                <div style="min-width: 210px; font-family: inherit;">
                    <div class="fw-bold text-dark mb-1" style="font-size: 0.88rem;">${escaparHtml(d.nombre)}</div>
                    <div class="text-muted mb-1" style="font-size: 0.75rem;">
                        <i class="bi bi-geo-alt text-danger"></i> ${escaparHtml(d.ubicacion || 'Tacna')}
                    </div>
                    <div class="mb-2 d-flex gap-1 flex-wrap">
                        <span class="badge" style="background:${estilo.color}; font-size:0.68rem;">${Math.round(d.altitud_msnm || 0)} msnm • ${estilo.etiqueta}</span>
                    </div>
                    ${d.recomendaciones ? `<div class="text-secondary mb-2" style="font-size: 0.72rem;">💡 ${escaparHtml(d.recomendaciones).substring(0, 120)}${d.recomendaciones.length > 120 ? '...' : ''}</div>` : ''}
                    <div class="d-flex gap-1">
                        <button type="button" class="btn btn-sm btn-success py-1 px-2 flex-grow-1" style="font-size:0.72rem; background:#0f766e; border-color:#0f766e;" onclick="preguntarSobreDestino('${escaparHtml(d.nombre).replace(/'/g, "\\'")}')">
                            <i class="bi bi-chat-dots me-1"></i> Preguntar a Inti
                        </button>
                        <a href="https://www.google.com/maps?q=${lat},${lng}" target="_blank" rel="noopener" class="btn btn-sm btn-outline-secondary py-1 px-2" style="font-size:0.72rem;" title="Abrir en Google Maps">
                            <i class="bi bi-box-arrow-up-right"></i>
                        </a>
                    </div>
                </div>
            `;

            const marker = L.marker([lat, lng], { icon: markerIcon }).addTo(mapaZonas).bindPopup(popupHtml);
            circle.bindPopup(popupHtml);

            capasDestinos[d.id_destino] = { marker, circle, data: d, estilo };
        });

        verTodasLasZonas();
    }

    function limpiarRutasYResaltados() {
        lineasRuta.forEach(l => mapaZonas && mapaZonas.removeLayer(l));
        lineasRuta = [];

        Object.values(capasDestinos).forEach(item => {
            item.circle.setStyle({
                color: item.estilo.color,
                fillColor: item.estilo.fill,
                fillOpacity: 0.22,
                weight: 2,
                dashArray: null
            });
        });

        document.querySelectorAll('.destino-chip').forEach(el => el.classList.remove('destino-resaltado'));
    }

    function verTodasLasZonas() {
        if (!mapaZonas) return;
        limpiarRutasYResaltados();
        const puntos = Object.values(capasDestinos).map(i => [parseFloat(i.data.latitud), parseFloat(i.data.longitud)]);
        puntos.push(TACNA_PLAZA);
        if (puntos.length > 1) {
            mapaZonas.fitBounds(puntos, { padding: [28, 28], maxZoom: 11 });
        }
        document.getElementById('mapa-estado-texto').textContent =
            `${DESTINOS_GEO.length} zonas geolocalizadas • Se sincroniza automáticamente con Inti`;
    }

    function enfocarDestinoEnMapa(idDestino) {
        const body = document.getElementById('contenedor-mapa-body');
        if (body.classList.contains('d-none')) {
            alternarVisibilidadMapa();
        }
        resaltarZonasRecomendadas([idDestino], true);
    }

    function resaltarZonasRecomendadas(idsDestinos = [], abrirPopupUnico = true) {
        if (!mapaZonas || !Array.isArray(idsDestinos) || idsDestinos.length === 0) return;

        // Asegurar que el mapa esté visible
        const body = document.getElementById('contenedor-mapa-body');
        if (body.classList.contains('d-none')) {
            alternarVisibilidadMapa();
        }

        limpiarRutasYResaltados();

        const validos = idsDestinos.map(Number).filter(id => capasDestinos[id]);
        if (validos.length === 0) return;

        const puntosEnfoque = [];
        const nombres = [];

        validos.forEach(id => {
            const item = capasDestinos[id];
            const lat = parseFloat(item.data.latitud);
            const lng = parseFloat(item.data.longitud);
            puntosEnfoque.push([lat, lng]);
            nombres.push(item.data.nombre);

            // Resaltar círculo de zona
            item.circle.setStyle({
                color: '#0f766e',
                fillColor: '#14b8a6',
                fillOpacity: 0.38,
                weight: 3.5,
                dashArray: '6, 4'
            });
            item.circle.bringToFront();

            // Trazar línea referencial desde Tacna ciudad
            const linea = L.polyline([TACNA_PLAZA, [lat, lng]], {
                color: '#0d9488',
                weight: 2.5,
                opacity: 0.75,
                dashArray: '6, 6'
            }).addTo(mapaZonas);
            lineasRuta.push(linea);

            // Resaltar chip en la barra lateral
            const chip = document.getElementById(`chip-destino-${id}`);
            if (chip) chip.classList.add('destino-resaltado');
        });

        if (validos.length === 1) {
            const item = capasDestinos[validos[0]];
            mapaZonas.setView([parseFloat(item.data.latitud), parseFloat(item.data.longitud)], 12, { animate: true });
            if (abrirPopupUnico) {
                item.marker.openPopup();
            }
        } else {
            puntosEnfoque.push(TACNA_PLAZA);
            mapaZonas.fitBounds(puntosEnfoque, { padding: [35, 35], maxZoom: 11 });
        }

        document.getElementById('mapa-estado-texto').textContent =
            `Zona(s) resaltada(s): ${nombres.join(' • ')}`;
    }

    function preguntarSobreDestino(nombreDestino) {
        inputMensaje.value = `Cuéntame sobre ${nombreDestino}, qué tours lo visitan, precios y recomendaciones.`;
        inputMensaje.focus();
        document.getElementById('form-chat').dispatchEvent(new Event('submit'));
    }

    function alternarTamanoMapa() {
        const el = document.getElementById('mapa-zonas-tacna');
        const btn = document.getElementById('btn-expandir-mapa');
        const expandido = el.classList.toggle('mapa-expandido');
        btn.innerHTML = expandido
            ? '<i class="bi bi-arrows-angle-contract"></i>'
            : '<i class="bi bi-arrows-angle-expand"></i>';
        setTimeout(() => mapaZonas && mapaZonas.invalidateSize(), 260);
    }

    function alternarVisibilidadMapa() {
        const body = document.getElementById('contenedor-mapa-body');
        const icon = document.getElementById('icon-toggle-mapa');
        const oculto = body.classList.toggle('d-none');
        icon.className = oculto ? 'bi bi-chevron-down' : 'bi bi-chevron-up';
        if (!oculto && mapaZonas) {
            setTimeout(() => mapaZonas.invalidateSize(), 150);
        }
    }

    function usarPreguntaSugerida(btn) {
        const texto = btn.querySelector('span').innerText.trim();
        inputMensaje.value = texto;
        inputMensaje.focus();
        document.getElementById('form-chat').dispatchEvent(new Event('submit'));
    }

    function scrollAlFondo() {
        chatContainer.scrollTop = chatContainer.scrollHeight;
    }

    function formatearTextoMarkdown(texto) {
        if (!texto) return '';
        let html = texto
            .replace(/&/g, "&amp;").replace(/</g, "&lt;").replace(/>/g, "&gt;")
            .replace(/\*\*(.*?)\*\*/g, '<strong>$1</strong>')
            .replace(/\*(.*?)\*/g, '<em>$1</em>')
            .replace(/\n\n/g, '<br><br>')
            .replace(/\n/g, '<br>');
        return html;
    }

    async function enviarMensaje(e) {
        e.preventDefault();
        const texto = inputMensaje.value.trim();
        if (!texto) return;

        agregarBurbujaUsuario(texto);
        inputMensaje.value = '';
        inputMensaje.disabled = true;
        btnEnviar.disabled = true;
        btnIcon.classList.add('d-none');
        btnSpinner.classList.remove('d-none');

        const indicadorId = agregarIndicadorEscribiendo();
        scrollAlFondo();

        try {
            const response = await fetch("{{ route('asistente.consultar') }}", {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'X-CSRF-TOKEN': csrfToken,
                    'Accept': 'application/json'
                },
                body: JSON.stringify({
                    mensaje: texto,
                    historial: historialChat
                })
            });

            const data = await response.json();
            removerIndicadorEscribiendo(indicadorId);

            if (data.exito) {
                const destinosIds = data.destinos_ids || [];
                agregarBurbujaBot(data.respuesta, data.tours || [], data.motor, destinosIds);
                historialChat.push({ role: 'user', content: texto });
                historialChat.push({ role: 'assistant', content: data.respuesta });

                if (destinosIds.length > 0) {
                    resaltarZonasRecomendadas(destinosIds, true);
                }
            } else {
                agregarBurbujaBot(data.respuesta || 'Ocurrió un inconveniente al procesar tu consulta. Intenta nuevamente.');
            }
        } catch (error) {
            console.error('Error al consultar Asistente IA:', error);
            removerIndicadorEscribiendo(indicadorId);
            agregarBurbujaBot('⚠️ No fue posible conectar con el servicio de IA en este momento. Por favor verifica tu conexión.');
        } finally {
            inputMensaje.disabled = false;
            btnEnviar.disabled = false;
            btnIcon.classList.remove('d-none');
            btnSpinner.classList.add('d-none');
            inputMensaje.focus();
            scrollAlFondo();
        }
    }

    function agregarBurbujaUsuario(texto) {
        const div = document.createElement('div');
        div.className = 'd-flex justify-content-end mb-3';
        div.innerHTML = `
            <div class="p-3 rounded-4 shadow-sm text-white" style="max-width: 80%; background: linear-gradient(135deg, #0d9488 0%, #0f766e 100%);">
                <div class="fw-semibold small">${formatearTextoMarkdown(texto)}</div>
            </div>
        `;
        chatContainer.appendChild(div);
    }

    function agregarBurbujaBot(texto, tours = [], motor = '', destinosIds = []) {
        const div = document.createElement('div');
        div.className = 'd-flex gap-2 mb-3';

        let botonMapaHtml = '';
        if (Array.isArray(destinosIds) && destinosIds.length > 0) {
            const idsJson = JSON.stringify(destinosIds);
            botonMapaHtml = `
                <div class="mt-2">
                    <button type="button" class="btn btn-sm btn-outline-success rounded-pill px-3 py-1" style="font-size: 0.74rem;" onclick='resaltarZonasRecomendadas(${idsJson}, true); document.getElementById("card-mapa-zonas").scrollIntoView({behavior: "smooth"});'>
                        <i class="bi bi-pin-map-fill me-1"></i> Ver zona(s) recomendadas en el mapa
                    </button>
                </div>
            `;
        }

        let toursHtml = '';
        if (tours.length > 0) {
            toursHtml = `
                <div class="mt-3 pt-2 border-top">
                    <div class="fw-bold text-dark small mb-2"><i class="bi bi-compass-fill text-teal me-1" style="color: #0d9488;"></i> Tours recomendados para esta experiencia:</div>
                    <div class="row g-2">
                        ${tours.map(t => `
                            <div class="col-sm-6">
                                <div class="card h-100 border rounded-3 p-2 bg-light bg-opacity-50">
                                    <div class="d-flex justify-content-between align-items-start">
                                        <span class="badge bg-secondary" style="font-size: 0.65rem;">${t.codigo || 'TOUR'}</span>
                                        <span class="fw-bold text-success" style="font-size: 0.85rem;">S/ ${parseFloat(t.precio_base).toFixed(2)}</span>
                                    </div>
                                    <div class="fw-bold text-dark small mt-1">${t.nombre}</div>
                                    <div class="text-muted" style="font-size: 0.72rem;">Duración: ${t.duracion_dias} día(s)</div>
                                    <div class="mt-2">
                                        <a href="{{ route('cotizaciones.create') }}?tour_id=${t.id_producto}" class="btn btn-sm btn-outline-teal w-100 rounded-pill py-1 text-center" style="font-size: 0.72rem; color: #0f766e; border-color: #0f766e;">
                                            <i class="bi bi-calculator me-1"></i> Cotizar este Tour
                                        </a>
                                    </div>
                                </div>
                            </div>
                        `).join('')}
                    </div>
                </div>
            `;
        }

        let motorBadge = '';
        if (motor) {
            motorBadge = `<span class="badge bg-light text-muted border float-end" style="font-size: 0.65rem;">${motor}</span>`;
        }

        div.innerHTML = `
            <div class="rounded-circle d-flex align-items-center justify-content-center text-white flex-shrink-0" style="width: 38px; height: 38px; background: #0f766e;">
                <i class="bi bi-robot"></i>
            </div>
            <div class="p-3 rounded-4 shadow-sm bg-white border" style="max-width: 85%;">
                <div class="d-flex justify-content-between align-items-center mb-1">
                    <span class="fw-bold text-dark small">Inti • Asistente</span>
                    ${motorBadge}
                </div>
                <div class="text-secondary small" style="line-height: 1.6;">
                    ${formatearTextoMarkdown(texto)}
                </div>
                ${botonMapaHtml}
                ${toursHtml}
            </div>
        `;
        chatContainer.appendChild(div);
        scrollAlFondo();
    }

    function agregarIndicadorEscribiendo() {
        const id = 'writing-indicator-' + Date.now();
        const div = document.createElement('div');
        div.id = id;
        div.className = 'd-flex gap-2 mb-3';
        div.innerHTML = `
            <div class="rounded-circle d-flex align-items-center justify-content-center text-white flex-shrink-0" style="width: 38px; height: 38px; background: #0f766e;">
                <i class="bi bi-robot"></i>
            </div>
            <div class="p-3 rounded-4 shadow-sm bg-white border d-flex align-items-center gap-2" style="max-width: 85%;">
                <span class="spinner-grow spinner-grow-sm text-teal" style="color: #0d9488;" role="status"></span>
                <span class="text-muted small">Inti está buscando las mejores opciones y zonas en Tacna...</span>
            </div>
        `;
        chatContainer.appendChild(div);
        return id;
    }

    function removerIndicadorEscribiendo(id) {
        const el = document.getElementById(id);
        if (el) el.remove();
    }

    function limpiarChat() {
        if (!confirm('¿Deseas reiniciar la conversación?')) return;
        historialChat = [];
        verTodasLasZonas();
        chatContainer.innerHTML = `
            <div class="d-flex gap-2 mb-3">
                <div class="rounded-circle d-flex align-items-center justify-content-center text-white flex-shrink-0" style="width: 38px; height: 38px; background: #0f766e;">
                    <i class="bi bi-robot"></i>
                </div>
                <div class="p-3 rounded-4 shadow-sm bg-white border" style="max-width: 85%;">
                    <div class="fw-bold text-dark small mb-1">Inti • 18 Experience</div>
                    <div class="text-secondary small" style="line-height: 1.6;">
                        ¡Conversación reiniciada! ¿En qué más puedo ayudarte a planificar en Tacna?
                    </div>
                </div>
            </div>
        `;
        scrollAlFondo();
    }

    document.addEventListener('DOMContentLoaded', inicializarMapaZonas);
</script>
@endsection
