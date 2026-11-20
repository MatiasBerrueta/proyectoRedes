import { html, useEffect, useState } from "../../../lib/preact.js";
import { actualizarMod, desinstalarMod } from "../../../api.js";
import {
  modsGuardados,
  servidorMods,
  cargandoMods,
  errorMods,
  proyectosInstalados,
  cargandoInstalados,
  errorInstalados,
  proyectosListos,
  actualizaciones,
  buscandoActualizaciones,
  errorActualizaciones,
  asegurarProyectosInstalados,
  buscarActualizaciones,
  quitarInstalado,
  actualizarInstalado,
  recargarMods,
  idServidorTab,
} from "../contexto.js";
import { FilaMod } from "./FilaMod.js";
import {
  IconoActualizar,
  IconoCargando,
  IconoDesinstalar,
} from "../../../iconos.js";

export function ModsInstalados() {
  const [desinstalando, setDesinstalando] = useState(null);
  const [actualizando, setActualizando] = useState(null);
  const [actualizandoTodos, setActualizandoTodos] = useState(false);
  const [progreso, setProgreso] = useState(null);

  const cargando = cargandoMods.value;
  const guardados = modsGuardados.value;
  const idsKey = guardados.map((mod) => mod.mod_id).join(",");

  useEffect(() => {
    if (cargando) return;

    asegurarProyectosInstalados();
    buscarActualizaciones();
  }, [cargando, idsKey]);

  const ocupado = !!desinstalando || !!actualizando || actualizandoTodos;

  const tituloDe = (guardado) => {
    const proyecto = proyectosInstalados.value.find(
      (item) => item.id === guardado.mod_id,
    );

    return proyecto?.title ?? guardado.mod_id;
  };

  const obtenerVersionParaActualizar = (guardado) => {
    const info = actualizaciones.value[guardado.mod_id];
    const version = info?.version;
    const archivo =
      version?.files?.find((file) => file.primary) ?? version?.files?.[0];

    return { version, archivo };
  };

  const aplicarActualizacion = async (guardado) => {
    const { version, archivo } = obtenerVersionParaActualizar(guardado);

    if (!version || !archivo) {
      throw new Error("No hay una versión compatible para actualizar.");
    }

    const resultado = await actualizarMod(
      {
        mod_id: guardado.mod_id,
        mod_url: archivo.url,
        filename: archivo.filename,
        version_id: version.id,
        version_numero: version.version_number,
        tipo: guardado.tipo ?? servidorMods.value?.tipo ?? "MOD",
      },
      idServidorTab(),
    );

    if (!resultado?.success) {
      throw new Error(resultado?.error || "No se pudo actualizar el mod.");
    }

    actualizarInstalado({
      mod_id: guardado.mod_id,
      nombre_archivo: archivo.filename,
      version_id: version.id,
      version_numero: version.version_number,
      tipo: guardado.tipo,
    });

    return resultado;
  };

  const desinstalar = async (guardado, titulo) => {
    if (ocupado) return;

    const confirmado = confirm(
      `¿Desinstalar ${titulo}? Se va a eliminar el archivo del servidor.`,
    );

    if (!confirmado) return;

    setDesinstalando(guardado.mod_id);

    try {
      const resultado = await desinstalarMod(guardado.mod_id, idServidorTab());

      if (!resultado?.success) {
        throw new Error(resultado?.error || "No se pudo desinstalar el mod.");
      }

      quitarInstalado(guardado.mod_id);
    } catch (e) {
      console.error(e);
      alert(e.message || "No se pudo desinstalar el mod.");
    } finally {
      setDesinstalando(null);
    }
  };

  const actualizar = async (guardado, titulo) => {
    if (ocupado) return;

    const { version, archivo } = obtenerVersionParaActualizar(guardado);

    if (!version || !archivo) {
      alert(`No hay una versión compatible para actualizar ${titulo}.`);
      return;
    }

    setActualizando(guardado.mod_id);

    try {
      const resultado = await aplicarActualizacion(guardado);

      if (resultado.warning) {
        alert(resultado.warning);
      }
    } catch (e) {
      console.error(e);
      alert(e.message || "No se pudo actualizar el mod.");
    } finally {
      setActualizando(null);
    }
  };

  const actualizarTodos = async () => {
    if (ocupado || buscandoActualizaciones.value) return;

    const pendientes = modsGuardados.value.filter((guardado) => {
      const info = actualizaciones.value[guardado.mod_id];
      return !!info?.hayActualizacion && !!info.version;
    });

    if (pendientes.length === 0) return;

    const confirmado = confirm(
      `¿Actualizar ${pendientes.length} ${
        pendientes.length === 1 ? "mod" : "mods"
      }? Se va a reemplazar el archivo de cada uno en el servidor.`,
    );

    if (!confirmado) return;

    setActualizandoTodos(true);
    setProgreso({ hechos: 0, total: pendientes.length });

    const fallidos = [];
    const avisos = [];

    for (const guardado of pendientes) {
      const titulo = tituloDe(guardado);

      setActualizando(guardado.mod_id);

      try {
        const resultado = await aplicarActualizacion(guardado);

        if (resultado.warning) {
          avisos.push(`${titulo}: ${resultado.warning}`);
        }
      } catch (e) {
        console.error(e);
        fallidos.push(
          `${titulo}: ${e.message || "No se pudo actualizar el mod."}`,
        );
      } finally {
        setActualizando(null);
        setProgreso((actual) =>
          actual ? { ...actual, hechos: actual.hechos + 1 } : actual,
        );
      }
    }

    setActualizandoTodos(false);
    setProgreso(null);

    const actualizados = pendientes.length - fallidos.length;

    if (fallidos.length > 0) {
      alert(
        `Se actualizaron ${actualizados} de ${pendientes.length} mods.\n\nFallaron:\n${fallidos.join("\n")}`,
      );
    } else if (avisos.length > 0) {
      alert(`Se actualizaron ${actualizados} mods.\n\n${avisos.join("\n")}`);
    }
  };

  if (cargando && guardados.length === 0) {
    return html`
      <div class="mods-instalados">
        <div class="loading">Cargando mods instalados...</div>
      </div>
    `;
  }

  if (errorMods.value) {
    return html`
      <div class="mods-instalados">
        <div class="error">
          <span>${errorMods.value}</span>
          <button class="boton boton--s" onClick=${recargarMods}>Reintentar</button>
        </div>
      </div>
    `;
  }

  if (guardados.length === 0) {
    return html`
      <div class="mods-instalados">
        <div class="mods-vacio">
          <strong>No hay mods instalados</strong>
          <span>Los mods que instales desde Descubrir van a aparecer acá.</span>
        </div>
      </div>
    `;
  }

  if (cargandoInstalados.value || (!proyectosListos.value && !errorInstalados.value)) {
    return html`
      <div class="mods-instalados">
        <div class="loading">Cargando mods instalados...</div>
      </div>
    `;
  }

  const proyectosPorId = new Map(
    proyectosInstalados.value.map((proyecto) => [proyecto.id, proyecto]),
  );

  const pendientes = guardados.filter((guardado) => {
    const info = actualizaciones.value[guardado.mod_id];
    return !!info?.hayActualizacion && !!info.version;
  });

  return html`
    <div class="mods-instalados">
      <div class="mods-instalados__cabecera">
        <div class="mods-instalados__titulo">
          <h3>Mods instalados</h3>
          <span class="mods-instalados__cantidad">
            ${guardados.length} ${guardados.length === 1 ? "mod" : "mods"}
          </span>
        </div>
        <div class="mods-instalados__acciones">
          ${pendientes.length > 0 || actualizandoTodos
            ? html`
                <button
                  class="boton boton--s boton--exito"
                  disabled=${ocupado || buscandoActualizaciones.value}
                  onClick=${actualizarTodos}
                >
                  <${IconoActualizar}
                    class=${actualizandoTodos ? "icono-girando" : ""}
                  />
                  ${actualizandoTodos && progreso
                    ? `Actualizando ${progreso.hechos}/${progreso.total}...`
                    : "Actualizar todos"}
                </button>
              `
            : null}
          <button
            class="boton boton--s"
            disabled=${buscandoActualizaciones.value || ocupado}
            onClick=${() => buscarActualizaciones({ forzar: true })}
          >
            ${buscandoActualizaciones.value
              ? "Buscando actualizaciones..."
              : "Buscar actualizaciones"}
          </button>
        </div>
      </div>

      ${errorInstalados.value
        ? html`<div class="mods-instalados__aviso">${errorInstalados.value}</div>`
        : null}

      ${errorActualizaciones.value
        ? html`<div class="mods-instalados__aviso">${errorActualizaciones.value}</div>`
        : null}

      <div class="mods-instalados__lista">
        ${guardados.map((guardado) => {
          const proyecto = proyectosPorId.get(guardado.mod_id) ?? {};
          const titulo = proyecto.title ?? guardado.mod_id;
          const info = actualizaciones.value[guardado.mod_id];
          const hayActualizacion = !!info?.hayActualizacion && !!info.version;
          const versionActual = guardado.version_numero ?? "desconocida";
          const bloqueado =
            ocupado ||
            actualizandoTodos ||
            desinstalando === guardado.mod_id ||
            actualizando === guardado.mod_id;

          return html`
            <${FilaMod}
              key=${guardado.mod_id}
              mod=${{
                title: titulo,
                author: proyecto.author,
                icon_url: proyecto.icon_url,
              }}
              version=${versionActual}
              archivo=${guardado.nombre_archivo}
              acciones=${html`
                ${hayActualizacion
                  ? html`
                      <button
                        class="boton boton--icono boton--exito"
                        title="Actualizar"
                        aria-label="Actualizar"
                        disabled=${bloqueado}
                        onClick=${() => actualizar(guardado, titulo)}
                      >
                        ${actualizando === guardado.mod_id
                          ? html`<${IconoCargando} class="icono-girando" />`
                          : html`<${IconoActualizar} />`}
                      </button>
                    `
                  : null}
                <button
                  class="boton boton--icono boton--peligro"
                  title="Desinstalar"
                  aria-label="Desinstalar"
                  disabled=${bloqueado}
                  onClick=${() => desinstalar(guardado, titulo)}
                >
                  ${desinstalando === guardado.mod_id
                    ? html`<${IconoCargando} class="icono-girando" />`
                    : html`<${IconoDesinstalar} />`}
                </button>
              `}
            />
          `;
        })}
      </div>
    </div>
  `;
}
