<script>
(() => {
    document.querySelectorAll('[data-aviso-operativo]').forEach(aviso => {
        const contenido = aviso.firstElementChild;
        const mensaje = aviso.querySelector('[data-mensaje]');
        const {url, campo, uno, varios} = aviso.dataset;
        let cantidad = 0;
        let consultando = false;

        async function actualizarAviso() {
            if (document.hidden || consultando) return;
            consultando = true;

            try {
                const respuesta = await fetch(url, {headers: {'Accept': 'application/json'}, cache: 'no-store'});
                if (!respuesta.ok) return;
                const datos = await respuesta.json();
                const total = datos[campo];
                if (!Number.isInteger(total) || total < 0 || total === cantidad) return;

                cantidad = total;
                contenido.classList.toggle('d-none', cantidad === 0);
                mensaje.textContent = cantidad === 0 ? '' : (cantidad === 1 ? uno : varios.replace(':cantidad', cantidad));
            } catch {
                // La próxima consulta conserva el aviso anterior hasta que haya respuesta.
            } finally {
                consultando = false;
            }
        }

        actualizarAviso();
        setInterval(actualizarAviso, 30000);
        document.addEventListener('visibilitychange', actualizarAviso);
    });
})();
</script>
