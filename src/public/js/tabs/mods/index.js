import { html, render } from "../../lib/preact.js";
import { App } from "./App.js";
import { inicializarMods } from "./contexto.js";

let contenedorActual = null;

export function init(servidor) {
  const contenedor = document.getElementById("mods-app");
  if (!contenedor) return;

  inicializarMods(servidor);

  contenedorActual = contenedor;
  render(html`<${App} />`, contenedor);
}

export function destroy() {
  if (contenedorActual) {
    render(null, contenedorActual);
    contenedorActual = null;
  }
}
