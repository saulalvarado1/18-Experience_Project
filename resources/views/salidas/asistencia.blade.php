@extends('layouts.app')

@section('title', 'Manifiesto y asistencia')
@section('page_title', 'Manifiesto y asistencia')

@section('content')
@php($horario = $cierre ? \Carbon\Carbon::parse($cierre->horario) : $salida->fecha->copy()->setTimeFromTimeString($salida->hora))
<div class="d-flex flex-wrap justify-content-between gap-3 mb-4">
    <div>
        <a class="d-inline-block mb-2" href="{{ route('salidas.index') }}">Volver a Salidas</a>
        <h2 class="h4 mb-1">{{ $salida->producto->nombre }}</h2>
        <p class="text-muted mb-0">Salida del {{ $horario->format('d/m/Y') }} a las {{ $horario->format('H:i') }}</p>
    </div>
    @if($editable)
        <form method="POST" action="{{ route('asistencia.cerrar', $salida) }}" class="align-self-start">
            @csrf
            <button type="submit" class="btn btn-primary" @disabled($totales['total'] === 0 || $totales['pendientes'] > 0)
                data-confirm="Se guardará el resumen final de asistencia de esta salida."
                data-confirm-title="¿Cerrar abordaje?" data-confirm-ok="Cerrar abordaje">
                Cerrar abordaje
            </button>
        </form>
    @endif
</div>

<section class="card border-0 shadow-sm mb-4" aria-labelledby="tituloResumenAsistencia">
    <div class="card-body">
        <h3 class="h5 mb-3" id="tituloResumenAsistencia">{{ $cierre ? 'Resumen del abordaje cerrado' : 'Resumen de asistencia' }}</h3>
        @if($cierre)
            <p class="text-muted">Cerrado el {{ \Carbon\Carbon::parse($cierre->cerrado_en)->format('d/m/Y H:i') }} por {{ $cierre->nombre_usuario }}.</p>
        @elseif($editable && $totales['pendientes'] > 0)
            <p class="text-muted">Marca a todos los pasajeros para habilitar el cierre.</p>
        @endif
        <dl class="row g-3 mb-0">
            @foreach(['total' => 'Pasajeros', 'presentes' => 'Presentes', 'ausentes' => 'Ausentes', 'pendientes' => 'Pendientes'] as $clave => $etiqueta)
                <div class="col-6 col-lg-3">
                    <dt class="small text-muted">{{ $etiqueta }}</dt>
                    <dd class="fs-4 fw-bold mb-0">{{ $totales[$clave] }}</dd>
                </div>
            @endforeach
        </dl>
        @if($cierre)
            <div class="border-top mt-3 pt-3">
                <h4 class="h6">Quiénes faltaron</h4>
                @forelse($pasajeros->where('estado', 'AUSENTE') as $ausente)
                    @if($loop->first)<ul class="mb-0">@endif
                    <li>{{ $ausente['nombre'] }} <span class="text-muted">· {{ $ausente['codigo_reserva'] }}</span></li>
                    @if($loop->last)</ul>@endif
                @empty
                    <p class="text-muted mb-0">Todos los pasajeros se presentaron.</p>
                @endforelse
            </div>
        @endif
    </div>
</section>

<div class="card border-0 shadow-sm">
    <div class="table-responsive">
        <table class="table align-middle mb-0">
            <thead class="table-light">
                <tr>
                    <th scope="col">Pasajero</th>
                    <th scope="col">Reserva</th>
                    <th scope="col">Asistencia</th>
                    @if($editable)<th scope="col" class="text-end">Acciones</th>@endif
                </tr>
            </thead>
            <tbody>
                @forelse($pasajeros as $pasajero)
                    <tr id="pasajero-{{ $pasajero['id_detalle_reserva'] }}-{{ $pasajero['id_persona'] }}">
                        <td class="fw-semibold">{{ $pasajero['nombre'] }}</td>
                        <td>{{ $pasajero['codigo_reserva'] }}</td>
                        <td>
                            @switch($pasajero['estado'])
                                @case('PRESENTE')
                                    <span class="badge text-bg-success">Presente</span>
                                    @break
                                @case('AUSENTE')
                                    <span class="badge text-bg-danger">Ausente</span>
                                    @break
                                @default
                                    <span class="badge text-bg-secondary">Pendiente</span>
                            @endswitch
                        </td>
                        @if($editable)
                            <td class="text-end">
                                <form class="d-flex flex-wrap justify-content-end gap-2" method="POST" action="{{ route('asistencia.marcar', [
                                    'salida' => $salida,
                                    'detalle' => $pasajero['id_detalle_reserva'],
                                    'persona' => $pasajero['id_persona'],
                                ]) }}">
                                    @csrf
                                    <button type="submit" name="estado" value="PRESENTE" class="btn btn-sm btn-outline-success"
                                        aria-label="Marcar presente a {{ $pasajero['nombre'] }}" @disabled($pasajero['estado'] === 'PRESENTE')>Presente</button>
                                    <button type="submit" name="estado" value="AUSENTE" class="btn btn-sm btn-outline-danger"
                                        aria-label="Marcar ausente a {{ $pasajero['nombre'] }}" @disabled($pasajero['estado'] === 'AUSENTE')>Ausente</button>
                                    @if($pasajero['estado'] !== 'PENDIENTE')
                                        <button type="submit" name="estado" value="PENDIENTE" class="btn btn-sm btn-outline-secondary"
                                            aria-label="Dejar pendiente a {{ $pasajero['nombre'] }}">Dejar pendiente</button>
                                    @endif
                                </form>
                            </td>
                        @endif
                    </tr>
                @empty
                    <tr><td colspan="{{ $editable ? 4 : 3 }}" class="text-center text-muted py-4">Esta salida no tiene pasajeros de reservas confirmadas.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>
@endsection
