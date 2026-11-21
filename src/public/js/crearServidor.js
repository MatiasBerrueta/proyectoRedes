document.addEventListener('DOMContentLoaded', () => {
    const modal = document.querySelector('#crearServidorModal');

    if (!modal) return;

    const formulario = modal.querySelector('form');
    const botonCrear = modal.querySelector('button[type="submit"]');
    const campoNombre = modal.querySelector('[name="nombre"]');
    const campoJuego = modal.querySelector('[name="juego"]');
    const campoVariacion = modal.querySelector('[name="variacion"]');
    const grupoVersion = modal.querySelector('#version-group');
    const campoVersion = modal.querySelector('[name="version"]');
    const mensajeError = modal.querySelector('.form-error');
    const datosVariaciones = JSON.parse(modal.querySelector('#variacionesJuego')?.textContent || '{}');
    const datosVersiones = JSON.parse(modal.querySelector('#versionesJuego')?.textContent || '{}');

    function ocultarError() {
        if (!mensajeError) return;
        mensajeError.style.display = 'none';
        mensajeError.textContent = '';
    }

    function mostrarError(texto) {
        if (!mensajeError) {
            alert(texto);
            return;
        }
        mensajeError.textContent = texto;
        mensajeError.style.display = 'block';
    }

    function actualizarBotonCrear() {
        const nombreCompleto = (campoNombre?.value ?? '').trim() !== '';
        const juegoElegido = (campoJuego?.value ?? '').trim() !== '';
        const variacionElegida = (campoVariacion?.value ?? '').trim() !== '';
        botonCrear.disabled = !(nombreCompleto && juegoElegido && variacionElegida);
    }

    function actualizarVariaciones() {
        const variaciones = datosVariaciones[campoJuego?.value] || [];

        campoVariacion.innerHTML = '';

        if (variaciones.length === 0) {
            const opcion = document.createElement('option');
            opcion.value = '';
            opcion.textContent = 'Sin variantes disponibles';
            campoVariacion.appendChild(opcion);
            actualizarVersiones();
            return;
        }

        variaciones.forEach((variacion) => {
            const opcion = document.createElement('option');
            opcion.value = variacion.id_variacion;
            opcion.textContent = variacion.nombre_variacion;
            campoVariacion.appendChild(opcion);
        });

        actualizarVersiones();
    }

    function obtenerVariacionSeleccionada() {
        const variaciones = datosVariaciones[campoJuego?.value] || [];

        return variaciones.find(
            (variacion) => String(variacion.id_variacion) === String(campoVariacion?.value)
        ) || null;
    }

    function actualizarVersiones() {
        const versiones = datosVersiones[campoJuego?.value] || [];
        const variacion = obtenerVariacionSeleccionada();
        const soportaVersion = Boolean(variacion?.version_env_variable) && versiones.length > 0;

        if (!soportaVersion) {
            if (grupoVersion) grupoVersion.hidden = true;
            if (campoVersion) {
                campoVersion.innerHTML = '';
                campoVersion.disabled = true;
            }
            actualizarBotonCrear();
            return;
        }

        if (grupoVersion) grupoVersion.hidden = false;

        if (campoVersion) {
            campoVersion.disabled = false;
            campoVersion.innerHTML = '';

            versiones.forEach((version) => {
                const opcion = document.createElement('option');
                opcion.value = version;
                opcion.textContent = version;
                campoVersion.appendChild(opcion);
            });
        }

        actualizarBotonCrear();
    }

    campoNombre?.addEventListener('input', actualizarBotonCrear);
    campoJuego?.addEventListener('change', actualizarVariaciones);
    campoVariacion?.addEventListener('change', actualizarVersiones);
    actualizarVersiones();

    formulario.addEventListener('submit', async (evento) => {
        evento.preventDefault();
        ocultarError();

        const textoOriginal = botonCrear.textContent;
        botonCrear.disabled = true;
        botonCrear.textContent = 'Creando...';

        try {
            const datosFormulario = new FormData(formulario);

            const respuesta = await fetch(formulario.action, {
                method: 'POST',
                body: datosFormulario,
            });

            const resultado = await respuesta.json();

            if (!respuesta.ok || !resultado.success) {
                throw new Error(resultado.error || 'No se pudo crear el servidor');
            }

            modal.close();
            window.location.reload();
        } catch (error) {
            mostrarError(error.message);
        } finally {
            botonCrear.textContent = textoOriginal;
            actualizarBotonCrear();
        }
    });
});
