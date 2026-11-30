@extends('layouts.app')

@section('title', 'Reprogramaciones')
@section('page_title', 'Reprogramaciones de salidas')

@section('content')
<div class="d-flex flex-wrap gap-3 justify-content-between align-items-start mb-4">
    <div>
        <a class="d-inline-block mb-2" href="{{ route('salidas.index') }}">Volver a Salidas</a>
        <h2 class="h4 mb-1">{{ $salida ? $salida->producto->nombre : 'Reprogramaciones de salidas' }}</h2>
        @if($salida)
            <p class="text-muted mb-0">Salida del {{ $salida->fecha->format('d/m/Y') }} a las {{ substr($salida->hora, 0, 5) }}</p>
        @endif
    </div>
    @php($filtroSalida = $salida ? ['salida' => $salida->id_salida] : [])
    <nav class="d-flex flex-wrap gap-2" aria-label="Filtrar reprogramaciones">
        <a class="btn {{ $soloPendientes ? 'btn-primary' : 'btn-outline-primary' }}"
            href="{{ route('reprogramaciones.index', $filtroSalida + ['pendientes' => 1]) }}"
            @if($soloPendientes) aria-current="page" @endif>Pendientes de confirmación</a>
        <a class="btn {{ $soloPendientes ? 'btn-outline-secondary' : 'btn-secondary' }}"
            href="{{ route('reprogramaciones.index', $filtroSalida) }}"
            @unless($soloPendientes) aria-current="page" @endunless>Historial de cambios</a>
    </nav>
</div>

<div class="card border-0 shadow-sm">
    <div class="table-responsive">
        <table class="table align-middle mb-0">
            <thead class="table-light">
                <tr>
                    <th scope="col">Tour o paquete</th>
                    <th scope="col">Horario anterior</th>
                    <th scope="col">Nuevo horario</th>
                    <th scope="col">Reservas confirmadas</th>
                    <th scope="col" class="text-end">Acciones</th>
                </tr>
            </thead>
            <tbody>
                @forelse($cambios as $cambio)
                    <tr>
                        <td>{{ $cambio->salida->producto->nombre }}</td>
                        <td>{{ $cambio->horario_anterior->format('d/m/Y H:i') }}</td>
                        <td>{{ $cambio->horario_nuevo->format('d/m/Y H:i') }}</td>
                        <td>{{ $cambio->confirmados_count }} de {{ $cambio->avisos_count }} afectadas</td>
                        <td class="text-end">
                            <a class="btn btn-sm btn-outline-primary" href="{{ route('reprogramaciones.show', $cambio) }}">
                                Ver reservas
                            </a>
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="5" class="text-center text-muted py-4">
                        {{ $soloPendientes ? 'No hay reservas pendientes de confirmar una reprogramación.' : 'No se han registrado cambios de fecha u hora.' }}
                    </td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    @if($cambios->hasPages())
        <div class="card-footer bg-white">{{ $cambios->links() }}</div>
    @endif
</div>
@endsection
