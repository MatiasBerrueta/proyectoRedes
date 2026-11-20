import { html, useState, useEffect, useRef } from "../../lib/preact.js";
import { instalarMod } from "../../api.js";
import {
  estaInstalado,
  marcarInstalado,
  servidorMods,
  cargandoMods,
  errorMods,
  recargarMods,
  idServidorTab,
} from "./contexto.js";
import { loadersCompatibles, esPlugin } from "./utilidades.js";
import { BarraBusqueda } from "./componentes/BarraBusqueda.js";
import { ModsInstalados } from "./componentes/ModsInstalados.js";
import { TarjetaMod } from "./componentes/TarjetaMod.js";
import { IconoMods, IconoBuscar } from "../../iconos.js";

export function App() {
  const [vistaActiva, setVistaActiva] = useState("descubrir");
  const [query, setQuery] = useState("");
  const [resultados, setResultados] = useState([]);
  const [cargando, setCargando] = useState(false);
  const [error, setError] = useState(null);
  const [busquedaRealizada, setBusquedaRealizada] = useState(false);
  const [instalando, setInstalando] = useState(null);

  const servidor = servidorMods.value;
  const loader = servidor?.loader ?? null;
  const versionJuego = servidor?.version_juego ?? null;
  const plugin = esPlugin(servidor);
  const busquedaInicialHecha = useRef(false);

  const buscar = async (texto = query) => {
    if (!loader || !versionJuego) return;

    setCargando(true);
    setError(null);
    setBusquedaRealizada(true);

    try {
      const facets = JSON.stringify([
        [`project_type:${plugin ? "plugin" : "mod"}`],
        loadersCompatibles(loader).map((cargador) => `categories:${cargador}`),
        [`versions:${versionJuego}`],
      ]);
      const url = `https://api.modrinth.com/v2/search?query=${encodeURIComponent(texto)}&limit=12&facets=${encodeURIComponent(facets)}`;
      const res = await fetch(url);

      if (!res.ok) {
        throw new Error(`Modrinth respondió ${res.status}`);
      }

      const data = await res.json();

      setResultados(Array.isArray(data.hits) ? data.hits : []);
    } catch (e) {
      setError("Error al conectar con Modrinth.");
    } finally {
      setCargando(false);
    }
  };

  const instalar = async (mod) => {
    if (!loader || !versionJuego || estaInstalado(mod.project_id)) return;

    setInstalando(mod.project_id);

    try {
      const loaders = loadersCompatibles(loader);
      const url = `https://api.modrinth.com/v2/project/${encodeURIComponent(mod.project_id)}/version?loaders=${encodeURIComponent(JSON.stringify(loaders))}&game_versions=${encodeURIComponent(JSON.stringify([versionJuego]))}`;
      const respuesta = await fetch(url);

      if (!respuesta.ok) {
        throw new Error(`Modrinth respondió ${respuesta.status}`);
      }

      const versiones = await respuesta.json();
      const version = Array.isArray(versiones) ? versiones[0] : null;

      if (!version) {
        throw new Error("No hay una versión compatible con este servidor.");
      }

      const archivo =
        version.files?.find((file) => file.primary) ?? version.files?.[0];

      if (!archivo) {
        throw new Error("La versión seleccionada no tiene archivos.");
      }

      const tipo = plugin ? "PLUGIN" : "MOD";

      const resultado = await instalarMod(
        {
          mod_url: archivo.url,
          project_id: mod.project_id,
          filename: archivo.filename,
          version_id: version.id,
          version_numero: version.version_number,
          tipo,
        },
        idServidorTab(),
      );

      if (!resultado?.success) {
        throw new Error(resultado?.error || "Error al instalar el mod.");
      }

      marcarInstalado({
        mod_id: mod.project_id,
        nombre_archivo: archivo.filename,
        version_id: version.id,
        version_numero: version.version_number,
        tipo,
      });

      alert(resultado.warning ?? "Mod instalado");
    } catch (e) {
      console.error(e);
      alert(e.message || "Error al instalar mod");
    } finally {
      setInstalando(null);
    }
  };

  useEffect(() => {
    if (!loader || !versionJuego || busquedaInicialHecha.current) return;

    busquedaInicialHecha.current = true;
    buscar("");
  }, [loader, versionJuego]);

  const seleccionarVista = (vista) => (event) => {
    event.preventDefault();
    setVistaActiva(vista);
  };

  let contenido;

  if (cargandoMods.value && !servidor) {
    contenido = html`<div class="loading">Cargando mods...</div>`;
  } else if (errorMods.value && !servidor) {
    contenido = html`
      <div class="error">
        <span>${errorMods.value}</span>
        <button class="boton boton--s" onClick=${recargarMods}>Reintentar</button>
      </div>
    `;
  } else if (!servidor) {
    contenido = html`<div class="loading">Cargando mods...</div>`;
  } else if (vistaActiva === "instalados") {
    contenido = html`<${ModsInstalados} />`;
  } else if (!loader || !versionJuego) {
    contenido = html`
      <div class="mods-aviso">
        <strong>No se pudo detectar el loader de mods</strong>
        <span>
          El servidor usa
          ${servidor.nombre_variacion
            ? ` la variación "${servidor.nombre_variacion}"`
            : " una variación desconocida"}
          ${servidor.version_juego ? ` con versión ${servidor.version_juego}` : ""}.
          Los mods solo están disponibles para servidores con un loader
          compatible.
        </span>
      </div>
    `;
  } else {
    let tarjetas;

    if (cargando) {
      tarjetas = html`<div class="loading">Buscando mods...</div>`;
    } else if (error) {
      tarjetas = html`<div class="error">${error}</div>`;
    } else if (resultados.length === 0) {
      tarjetas = busquedaRealizada
        ? html`<div class="loading">No se encontraron mods.</div>`
        : null;
    } else {
      tarjetas = resultados.map(
        (mod) =>
          html`<${TarjetaMod}
            key=${mod.project_id ?? mod.slug}
            mod=${mod}
            instalado=${estaInstalado(mod.project_id)}
            instalando=${instalando === mod.project_id}
            onInstalar=${instalar}
          />`,
      );
    }

    contenido = html`
      <${BarraBusqueda}
        query=${query}
        loader=${loader}
        versionJuego=${versionJuego}
        esPlugin=${plugin}
        onQuery=${setQuery}
        onBuscar=${() => buscar()}
      />
      <div class="lista-mods" id="grid">${tarjetas}</div>
    `;
  }

  return html`
    <div class="mods-tab">
      <nav class="mods-nav">
        <ul>
          <li key="instalados">
            <a
              class=${vistaActiva === "instalados" ? "activo" : ""}
              href="#"
              onClick=${seleccionarVista("instalados")}
            >
              <${IconoMods} />
              Instalados
            </a>
          </li>
          <li key="descubrir">
            <a
              class=${vistaActiva === "descubrir" ? "activo" : ""}
              href="#"
              onClick=${seleccionarVista("descubrir")}
            >
              <${IconoBuscar} />
              Descubrir
            </a>
          </li>
        </ul>
      </nav>
      ${contenido}
    </div>
  `;
}
