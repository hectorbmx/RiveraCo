<script>
document.addEventListener('DOMContentLoaded', () => {
    const comentarios = document.getElementById('ocComentarios');
    const borrador = document.getElementById('ocComentariosBorrador');
    if (comentarios && borrador) {
        const clave = 'sirico:oc:comentarios:' + location.pathname + ':' + @js(auth()->id());
        const guardado = @js((string) $oc->comentarios);
        const comparable = (texto) => texto.replace(/\r\n/g, '\n').trim();

        try {
            const almacen = window.localStorage;
            const copia = almacen.getItem(clave);
            if (copia !== null && comparable(copia) === comparable(guardado)) almacen.removeItem(clave);
            borrador.hidden = copia === null || comparable(copia) === comparable(guardado) || copia === comentarios.value;

            comentarios.addEventListener('input', () => {
                try {
                    if (comparable(comentarios.value) === comparable(guardado)) {
                        almacen.removeItem(clave);
                    } else {
                        almacen.setItem(clave, comentarios.value);
                    }
                    borrador.hidden = true;
                } catch {
                    // El navegador pudo restringir el almacenamiento.
                }
            });
            document.getElementById('ocComentariosRecuperar').addEventListener('click', () => {
                comentarios.value = copia;
                borrador.hidden = true;
                comentarios.focus();
            });
            document.getElementById('ocComentariosDescartar').addEventListener('click', () => {
                try {
                    almacen.removeItem(clave);
                    borrador.hidden = true;
                } catch {
                    // El navegador pudo restringir el almacenamiento.
                }
            });
        } catch {
            // El guardado del encabezado sigue disponible.
        }
    }

    const form = document.getElementById('formAgregarPartida');
    if (!form) return;

    const lista = document.getElementById('ocPartidas');
    const estado = document.getElementById('ocPartidaEstado');
    const agregar = document.getElementById('ocAgregarPartida');
    const fuente = document.getElementById('fuente_material');
    const material = document.getElementById('descProducto');
    let pendiente = false;
    let revisar = false;

    function mostrarEstado(texto, error = false) {
        estado.textContent = texto;
        estado.classList.remove('hidden');
        estado.classList.toggle('text-red-700', error);
        estado.classList.toggle('text-slate-600', !error);
    }

    form.addEventListener('submit', async (event) => {
        if (event.defaultPrevented) return;
        event.preventDefault();
        if (pendiente || revisar) return;

        const datos = new FormData(form);
        const origen = fuente?.value;
        pendiente = true;
        agregar.disabled = true;
        form.inert = true;
        mostrarEstado('Agregando partida…');

        try {
            const respuesta = await fetch(form.action, {
                method: 'POST',
                headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
                body: datos,
            });
            const resultado = await respuesta.json().catch(() => null);
            if (respuesta.status >= 400 && respuesta.status < 500) {
                mostrarEstado(
                    Object.values(resultado?.errors ?? {}).flat().join(' ') || resultado?.message
                        || 'No se pudo agregar la partida. Revisa los datos e inténtalo de nuevo.',
                    true,
                );
                return;
            }
            if (respuesta.status !== 201 || !resultado?.id || !resultado?.fila) {
                throw new Error('No se confirmó el registro.');
            }

            lista.insertAdjacentHTML('beforeend', resultado.fila);
            const fila = lista.querySelector('[data-oc-partida="' + Number(resultado.id) + '"]');
            if (!fila) throw new Error('No se pudo mostrar la partida.');
            document.dispatchEvent(new CustomEvent('oc:partida-agregada', { detail: fila }));
            form.reset();
            if (fuente) {
                fuente.value = origen;
                fuente.dispatchEvent(new Event('change'));
            }
            material.dispatchEvent(new Event('input'));
            mostrarEstado('Partida agregada.');
        } catch {
            revisar = true;
            mostrarEstado('No se pudo confirmar el resultado. Recarga la orden y revisa la lista antes de volver a agregar la partida.', true);
        } finally {
            pendiente = false;
            form.inert = false;
            agregar.disabled = revisar;
            if (!revisar && !estado.classList.contains('text-red-700')) material.focus();
        }
    });
});
</script>
