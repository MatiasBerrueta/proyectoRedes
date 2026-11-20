import { html } from "../../../lib/preact.js";

export function FilaMod({
  mod = {},
  version = null,
  archivo = null,
  acciones = null,
}) {
  const titulo = mod.title ?? mod.nombre ?? "";

  return html`
    <div class="fila-mod">
      <div class="fila-mod__principal">
        ${mod.icon_url
          ? html`<img
              class="fila-mod__icono"
              src=${mod.icon_url}
              alt=""
              onError=${(e) => {
                e.currentTarget.style.display = "none";
              }}
            />`
          : html`<div class="fila-mod__icono fila-mod__icono--placeholder">🧩</div>`}
        <div class="fila-mod__info">
          <div class="fila-mod__nombre" title=${titulo}>${titulo}</div>
          ${mod.author
            ? html`<div class="fila-mod__autor">${mod.author}</div>`
            : null}
        </div>
      </div>
      <div class="fila-mod__meta">
        ${version
          ? html`<span class="fila-mod__version">${version}</span>`
          : null}
        ${archivo
          ? html`<span class="fila-mod__archivo">${archivo}</span>`
          : null}
      </div>
      ${acciones ? html`<div class="fila-mod__acciones">${acciones}</div>` : null}
    </div>
  `;
}
