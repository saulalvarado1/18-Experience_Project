@extends('layouts.app')

@section('title', 'Lista de espera')
@section('page_title', 'Lista de espera')

@section('content')
<div class="d-flex flex-wrap gap-3 justify-content-between align-items-start mb-4">
    <div>
        <a class="d-inline-block mb-2" href="{{ route('salidas.index') }}">Volver a Salidas</a>
        <h2 class="h4 mb-1">{{ $salida ? $salida->producto->nombre : 'Lista de espera de salidas' }}</h2>
        @if($salida)
            <p class="text-muted mb-0">Salida del {{ $salida->fecha->format('d/m/Y') }} a las {{ substr($salida->hora, 0, 5) }} · {{ $cuposLibres }} cupos libres</p>
        @endif
    </div>
    <div class="d-flex flex-wrap gap-2">
        <a class="btn btn-outline-secondary" href="{{ route('lista-espera.index') }}">Todas las solicitudes</a>
        <a class="btn btn-outline-primary" href="{{ route('lista-espera.index', ['disponibles' => 1]) }}">Grupos con cupo</a>
    </div>
</div>

@if($clientes->isNotEmpty())
<div class="card border-0 shadow-sm mb-4">
    <div class="card-body">
        <h3 class="h5">Inscribir grupo</h3>
        <p class="text-muted">Inscriba al grupo cuando los cupos libres sean insuficientes para atenderlo completo.</p>
        <form class="row g-3 align-items-start" action="{{ route('lista-espera.store', $salida) }}" method="POST">
            @csrf
            <div class="col-12 col-lg-6">
                <label for="esperaCliente" class="form-label">Cliente</label>
                <select id="esperaCliente" name="id_cliente" class="form-select @error('id_cliente') is-invalid @enderror" required>
                    <option value="">Seleccione un cliente</option>
                    @foreach($clientes as $cliente)
                        <option value="{{ $cliente->id_cliente }}" @selected(old('id_cliente') == $cliente->id_cliente)>
                            {{ $cliente->persona->numero_documento }} · {{ $cliente->persona->nombreCompleto() }}
                        </option>
                    @endforeach
                </select>
                @error('id_cliente')<div class="invalid-feedback">{{ $message }}</div>@enderror
            </div>
            <div class="col-12 col-sm-5 col-lg-3">
                <label for="esperaPasajeros" class="form-label">Pasajeros</label>
                <input id="esperaPasajeros" type="number" name="pasajeros" class="form-control @error('pasajeros') is-invalid @enderror"
                    min="{{ max($salida->producto->minimo_pasajeros, $cuposLibres + 1) }}" max="{{ $salida->capacidad }}"
                    value="{{ old('pasajeros', max($salida->producto->minimo_pasajeros, $cuposLibres + 1)) }}" required>
                @error('pasajeros')<div class="invalid-feedback">{{ $message }}</div>@enderror
            </div>
            <div class="col-12 col-sm-7 col-lg-3 align-self-end">
                <button type="submit" class="btn btn-primary w-100">Inscribir grupo</button>
            </div>
        </form>
    </div>
</div>
@endif

<div class="card border-0 shadow-sm">
    <div class="table-responsive">
        <table class="table align-middle mb-0">
            <thead class="table-light">
                <tr>
                    <th scope="col">Salida</th>
                    <th scope="col">Cliente</th>
                    <th scope="col">Pasajeros</th>
                    <th scope="col">Inscripción</th>
                    <th scope="col">Estado</th>
                    <th scope="col" class="text-end">Acciones</th>
                </tr>
            </thead>
            <tbody>
                @forelse($entradas as $entrada)
                    <tr>
                        <td>
                            <a href="{{ route('lista-espera.index', ['salida' => $entrada->id_salida]) }}">
                                {{ $entrada->salida->producto->nombre }}
                            </a>
                            <small class="d-block text-muted">{{ $entrada->salida->fecha->format('d/m/Y') }} {{ substr($entrada->salida->hora, 0, 5) }}</small>
                        </td>
                        <td>{{ $entrada->cliente->persona->nombreCompleto() }}</td>
                        <td>{{ $entrada->pasajeros }}</td>
                        <td>{{ $entrada->inscrito_en->format('d/m/Y H:i') }}</td>
                        <td>
                            @if($entrada->cotizacion)
                                Cotizada
                            @elseif($entrada->retirado_en)
                                Retirada
                            @elseif($avisos->contains($entrada->id_espera))
                                <span class="badge text-bg-success">Cupos disponibles</span>
                            @else
                                En espera
                            @endif
                        </td>
                        <td class="text-end">
                            @if($entrada->cotizacion)
                                <a class="btn btn-sm btn-outline-primary" href="{{ route('cotizaciones.show', $entrada->cotizacion) }}">
                                    Ver cotización {{ $entrada->cotizacion->codigo }}
                                </a>
                            @elseif(!$entrada->retirado_en)
                                <div class="d-flex flex-wrap justify-content-end gap-2">
                                    @if($avisos->contains($entrada->id_espera))
                                        <form method="POST" action="{{ route('lista-espera.cotizar', $entrada) }}">
                                            @csrf
                                            <button class="btn btn-sm btn-primary" type="submit"
                                                data-confirm="Se creará una cotización para este grupo. Los cupos se confirman al generar la reserva."
                                                data-confirm-title="¿Crear cotización?" data-confirm-ok="Crear cotización">Cotizar</button>
                                        </form>
                                    @endif
                                    <form method="POST" action="{{ route('lista-espera.retirar', $entrada) }}">
                                        @csrf
                                        <button class="btn btn-sm btn-outline-secondary" type="submit"
                                            data-confirm="Se retirará al grupo de la lista de espera."
                                            data-confirm-title="¿Retirar grupo?" data-confirm-ok="Retirar">Retirar</button>
                                    </form>
                                </div>
                            @endif
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="6" class="text-center text-muted py-4">
                        {{ request()->boolean('disponibles') ? 'Por ahora no hay grupos con cupos disponibles.' : 'No hay solicitudes en esta lista. Para inscribir un grupo, abre su salida.' }}
                    </td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    @if($entradas->hasPages())
        <div class="card-footer bg-white">{{ $entradas->links() }}</div>
    @endif
</div>
@endsection
