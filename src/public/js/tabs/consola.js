import {
  enviarComando,
  iniciarServidor,
  detenerServidor,
  reiniciarServidor,
  suscribir,
} from "/js/servidor/servidorWebsocket.js";
import { formatBytes, formatearMilisegundos } from "/js/lib/utilidades.js";

const ansi_up = new AnsiUp();
ansi_up.use_classes = true;

const estadosMap = {
  running: "Activo",
  starting: "Iniciando",
  stopping: "Deteniendo",
  offline: "Inactivo",
  installing: "Instalando",
};

let limpiadores = [];

export function init() {
  const formComando = document.getElementById("form-comando");
  const inputComando = document.getElementById("comando-input");
  const logsContenedor = document.getElementById("logs-contenedor");
  const textoEstado = document.querySelector("[data-estado]");
  const textoCPU = document.querySelector("[data-cpu]");
  const textoRAM = document.querySelector("[data-ram]");
  const textoUptime = document.querySelector("[data-uptime]");

  if (logsContenedor) {
    logsContenedor.scrollTop = logsContenedor.scrollHeight;
  }

  document.querySelectorAll("[data-action]").forEach((boton) => {
    const accion = boton.dataset.action;
    const handler = () => {
      if (accion === "iniciar") iniciarServidor();
      if (accion === "detener") detenerServidor();
      if (accion === "reiniciar") reiniciarServidor();
    };
    boton.addEventListener("click", handler);
    limpiadores.push(() => boton.removeEventListener("click", handler));
  });

  const onComandoSubmit = (e) => {
    e.preventDefault();
    const comando = inputComando.value.trim();
    if (!comando) return;

    enviarComando(comando);
    inputComando.value = "";
  };

  formComando?.addEventListener("submit", onComandoSubmit);
  limpiadores.push(() => formComando?.removeEventListener("submit", onComandoSubmit));

  limpiadores.push(
    suscribir("console output", (raw) => {
      if (!logsContenedor) return;

      const html = ansi_up.ansi_to_html(raw);
      const div = document.createElement("div");
      div.className = "line";
      div.innerHTML = html.replace(/\n/g, "<br>");

      logsContenedor.appendChild(div);
      logsContenedor.scrollTop = logsContenedor.scrollHeight;
    }),
    suscribir("status", (estado) => {
      const estadoFormateado = estadosMap[estado] || "Desconocido";
      textoEstado.innerText = estadoFormateado;
      textoEstado.parentElement.classList = `texto-estado texto-estado--${estadoFormateado.toLowerCase()}`;
    }),
    suscribir("stats", (raw) => {
      const stats = JSON.parse(raw);

      textoCPU.innerText = stats.cpu_absolute;
      textoRAM.innerText = formatBytes(stats.memory_bytes);
      textoUptime.innerText = formatearMilisegundos(stats.uptime);
    }),
  );
}

export function destroy() {
  limpiadores.forEach((limpiar) => limpiar());
  limpiadores = [];
}
