<div id="{{ $id }}" role="status" aria-atomic="true" data-aviso-operativo
    data-url="{{ $endpoint }}" data-campo="{{ $campo }}"
    data-uno="{{ $uno }}" data-varios="{{ $varios }}">
    <div class="alert alert-warning d-flex flex-wrap gap-2 align-items-center justify-content-between d-none">
        <span data-mensaje></span>
        <a class="alert-link" href="{{ $destino }}">{{ $enlace }}</a>
    </div>
</div>
