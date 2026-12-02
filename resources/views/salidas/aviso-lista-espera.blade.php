<div id="avisoListaEspera" role="status" aria-atomic="true"
    data-url="{{ route('lista-espera.avisos') }}">
    <div class="alert alert-warning d-flex flex-wrap gap-2 align-items-center justify-content-between d-none">
        <span data-mensaje></span>
        <a class="alert-link" href="{{ route('lista-espera.index', ['disponibles' => 1]) }}">Ver grupos con cupo</a>
    </div>
</div>
<script>
(() => {
    const aviso = document.getElementById('avisoListaEspera');
    const contenido = aviso.firstElementChild;
    const mensaje = aviso.querySelector('[data-mensaje]');
    let cantidad = 0;
    let consultando = false;

    async function actualizarAviso() {
        if (document.hidden || consultando) return;
        consultando = true;

        try {
            const respuesta = await fetch(aviso.dataset.url, {headers: {'Accept': 'application/json'}, cache: 'no-store'});
            if (!respuesta.ok) return;
            const {salidas} = await respuesta.json();
            if (salidas === cantidad) return;

            cantidad = salidas;
            contenido.classList.toggle('d-none', cantidad === 0);
            mensaje.textContent = cantidad === 1
                ? 'Hay cupos para un grupo en lista de espera.'
                : (cantidad > 0 ? 'Hay cupos en ' + cantidad + ' salidas con lista de espera.' : '');
        } catch {
            // La próxima consulta vuelve a intentar sin borrar el último aviso.
        } finally {
            consultando = false;
        }
    }

    actualizarAviso();
    setInterval(actualizarAviso, 30000);
    document.addEventListener('visibilitychange', actualizarAviso);
})();
</script>
