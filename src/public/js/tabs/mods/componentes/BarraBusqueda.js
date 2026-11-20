import { html } from "../../../lib/preact.js";
import { nombreLoader } from "../utilidades.js";

export function BarraBusqueda({
  query,
  loader,
  versionJuego,
  esPlugin = false,
  onQuery,
  onBuscar,
}) {
  return html`
    <div class="barra-busqueda">
      <input
        type="text"
        id="query"
        placeholder=${esPlugin ? "Buscar plugins..." : "Buscar mods..."}
        value=${query}
        onInput=${(e) => onQuery(e.target.value)}
        onKeyDown=${(e) => {
          if (e.key === "Enter") onBuscar();
        }}
      />
      <span
        class="barra-busqueda__servidor"
        title="Loader y versión detectados en el servidor"
      >
        <span class="barra-busqueda__loader">${nombreLoader(loader)}</span>
        <span class="barra-busqueda__separador">·</span>
        <span class="barra-busqueda__version">${versionJuego}</span>
      </span>
      <button class="boton boton--s" onClick=${onBuscar}>Buscar</button>
    </div>
  `;
}
