@include('partials.aviso-operativo', [
    'id' => 'avisoListaEspera',
    'endpoint' => route('lista-espera.avisos'),
    'campo' => 'salidas',
    'uno' => 'Hay cupos para un grupo en lista de espera.',
    'varios' => 'Hay cupos en :cantidad salidas con lista de espera.',
    'destino' => route('lista-espera.index', ['disponibles' => 1]),
    'enlace' => 'Ver grupos con cupo',
])
