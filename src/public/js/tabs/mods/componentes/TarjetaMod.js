import { html } from "../../../lib/preact.js";
import { formatNum } from "../../../lib/utilidades.js";
import { IconoDescargar, IconoCorazon } from "../../../iconos.js";

export function TarjetaMod({ mod, onInstalar, instalado = false, instalando = false }) {
  return html`
    <div class="card">
      ${mod.icon_url
        ? html`<img
            class="mod-icon"
            src=${mod.icon_url}
            alt=""
            onError=${(e) => {
              e.currentTarget.style.display = "none";
            }}
          />`
        : html`<div class="mod-icon-placeholder">🧩</div>`}
      <div class="mod-info">
        <div class="mod-name" title=${mod.title}>
          ${mod.title}<span class="mod-author"> por ${mod.author}</span>
        </div>
        <div class="mod-desc">${mod.description}</div>
        <div class="categories">
          ${mod.categories.slice(0, 3).map(
            (categoria) =>
              html`<span key=${categoria} class=${`badge-mod badge-mod--${categoria}`}>${categoria}</span>`,
          )}
        </div>
      </div>
      <div class="card-footer">
        <button
          class="boton boton--s install-btn"
          disabled=${instalado || instalando}
          onClick=${() => onInstalar(mod)}
        >
          ${instalado ? "Instalado" : instalando ? "Instalando..." : "Instalar"}
        </button>
        <div class="stats">
          <span class="stat">
            <${IconoDescargar} />
            ${formatNum(mod.downloads)}
          </span>
          <span class="stat">
            <${IconoCorazon} />
            ${formatNum(mod.follows)}
          </span>
        </div>
      </div>
    </div>
  `;
}
