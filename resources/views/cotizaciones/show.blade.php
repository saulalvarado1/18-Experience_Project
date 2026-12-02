@extends('layouts.app')

@section('title', 'Cotización ' . $cotizacion->codigo)
@section('page_title', 'Detalle de cotización')

@section('content')
<a href="{{ route('cotizaciones.index') }}" class="btn btn-outline-secondary mb-3">Volver a Cotizaciones</a>
<div class="card border-0 shadow-sm">
    <div class="card-body">
        <h2 class="h4">{{ $cotizacion->codigo }}</h2>
        <dl class="row">
            <dt class="col-sm-3">Cliente</dt>
            <dd class="col-sm-9">{{ $cotizacion->cliente->persona->nombreCompleto() }}</dd>
            <dt class="col-sm-3">Estado</dt>
            <dd class="col-sm-9">{{ str_replace('_', ' ', $cotizacion->estado) }}</dd>
            <dt class="col-sm-3">Emisión</dt>
            <dd class="col-sm-9">{{ $cotizacion->fecha_cotizacion->format('d/m/Y') }}</dd>
            <dt class="col-sm-3">Vigente hasta</dt>
            <dd class="col-sm-9">{{ $cotizacion->vigencia_hasta?->format('d/m/Y') ?? 'Sin fecha' }}</dd>
        </dl>
        @if($cotizacion->observacion)
            <p>{{ $cotizacion->observacion }}</p>
        @endif
        <div class="table-responsive">
            <table class="table align-middle">
                <thead><tr><th>Servicio</th><th>Salida</th><th>Pasajeros</th><th>Precio unitario</th><th>Adicional</th><th>Subtotal</th></tr></thead>
                <tbody>
                    @foreach($cotizacion->detalles as $detalle)
                        <tr>
                            <td>{{ $detalle->producto->nombre }}</td>
                            <td>{{ $detalle->salida ? $detalle->salida->fecha->format('d/m/Y') . ' ' . substr($detalle->salida->hora, 0, 5) : 'Por definir' }}</td>
                            <td>{{ $detalle->cantidad_pasajeros }}</td>
                            <td>{{ $cotizacion->moneda }} {{ number_format($detalle->precio_unitario, 2) }}</td>
                            <td>{{ $cotizacion->moneda }} {{ number_format($detalle->monto_adicional, 2) }}</td>
                            <td>{{ $cotizacion->moneda }} {{ number_format($detalle->subtotal, 2) }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
        <div class="d-flex flex-wrap gap-3 align-items-center justify-content-between">
            <strong>Total {{ $cotizacion->moneda }} {{ number_format($cotizacion->total, 2) }}</strong>
            <a href="{{ route('cotizaciones.pdf', $cotizacion) }}" class="btn btn-outline-primary">Descargar PDF</a>
        </div>
    </div>
</div>
@endsection
