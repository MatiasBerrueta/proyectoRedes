import { obtenerServidor } from "../servidor/contexto.js";

const handlers = [];

function registrar(elemento, evento, funcion) {
  if (!elemento) return;
  elemento.addEventListener(evento, funcion);
  handlers.push({ elemento, evento, funcion });
}

async function leerRespuesta(respuesta) {
  const texto = await respuesta.text();
  let resultado = null;

  if (texto) {
    try {
      resultado = JSON.parse(texto);
    } catch {
      resultado = texto;
    }
  }

  if (!respuesta.ok) {
    const mensaje =
      typeof resultado === "object" && resultado?.error
        ? resultado.error
        : resultado || `Error ${respuesta.status}`;

    throw new Error(mensaje);
  }

  return resultado;
}

function mostrarMensaje(elemento, texto, tipo = "") {
  if (!elemento) return;

  elemento.textContent = texto;
  elemento.dataset.tipo = tipo;
  elemento.hidden = texto === "";
}

export function init(servidor) {
  const servidorActual = servidor ?? obtenerServidor();
  const idServidor = servidorActual?.identifier;

  const styles = getComputedStyle(document.documentElement);
  const colorRelleno = styles.getPropertyValue("--azul-logo");
  const colorSuperficie = styles.getPropertyValue("--color-superficie-2");

  function updateFill(input) {
    const min = +input.min;
    const max = +input.max;
    const thumbW = 12;
    const padding = 4;
    const trackW = input.offsetWidth;
    const ratio = (input.value - min) / (max - min);
    const travelW = trackW - thumbW - padding * 2;
    const pxPos = 2 * padding + thumbW + ratio * travelW + 1;
    const pct = (pxPos / trackW) * 100;

    input.style.background = `linear-gradient(
            to right,
            ${colorRelleno} 0%,
            ${colorRelleno} ${pct}%,
            ${colorSuperficie} ${pct}%
        )`;
  }

  document.querySelectorAll(".range-group").forEach((group) => {
    const input = group.querySelector('input[type="range"]');
    const counter = group.querySelector("[data-range-value]");
    if (!input) return;

    updateFill(input);
    if (counter) counter.textContent = input.value;

    const onInput = () => {
      updateFill(input);
      if (counter) counter.textContent = input.value;
    };

    registrar(input, "input", onInput);
  });

  // ---------------------
  // Eliminar servidor
  // ---------------------
  const modal = document.getElementById("eliminarServidorModal");
  const botonAbrir = document.querySelector("[data-abrir-eliminar]");
  const nombreModal = modal?.querySelector("[data-nombre-servidor]");
  const errorModal = modal?.querySelector("[data-error-eliminar]");
  const botonConfirmar = modal?.querySelector("[data-confirmar-eliminar]");

  const abrirModal = () => {
    if (!modal) return;

    if (nombreModal) nombreModal.textContent = servidorActual?.nombre ?? "";
    mostrarMensaje(errorModal, "");

    if (botonConfirmar) {
      botonConfirmar.disabled = false;
      botonConfirmar.textContent = "Eliminar servidor";
    }

    modal.showModal();
  };

  const cerrarModal = () => {
    modal?.close();
  };

  const confirmarEliminacion = async () => {
    if (!idServidor) {
      mostrarMensaje(errorModal, "No se pudo determinar el servidor.", "error");
      return;
    }

    const textoOriginal = botonConfirmar?.textContent ?? "Eliminar servidor";

    if (botonConfirmar) {
      botonConfirmar.disabled = true;
      botonConfirmar.textContent = "Eliminando...";
    }

    mostrarMensaje(errorModal, "");

    try {
      const respuesta = await fetch(`/api/servidores/${idServidor}/eliminar`, {
        method: "POST",
      });

      await leerRespuesta(respuesta);

      window.location.href = "/servidores";
    } catch (error) {
      mostrarMensaje(errorModal, error.message, "error");

      if (botonConfirmar) {
        botonConfirmar.disabled = false;
        botonConfirmar.textContent = textoOriginal;
      }
    }
  };

  registrar(botonAbrir, "click", abrirModal);
  registrar(botonConfirmar, "click", confirmarEliminacion);

  modal?.querySelectorAll("[data-cancelar-eliminar]").forEach((boton) => {
    registrar(boton, "click", cerrarModal);
  });
}

export function destroy() {
  handlers.forEach(({ elemento, evento, funcion }) => {
    elemento.removeEventListener(evento, funcion);
  });
  handlers.length = 0;
}
