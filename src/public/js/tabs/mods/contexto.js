import { signal, computed } from "../../lib/preact.js";
import { obtenerDatosMods } from "../../api.js";
import { obtenerIdServidor } from "../../servidor/contexto.js";
import { loadersCompatibles } from "./utilidades.js";

// Datos del servidor: { nombre_variacion, version_juego, loader, tipo }
export const servidorMods = signal(null);

// Filas persistidas en COMPLEMENTO: { mod_id, version_id, version_numero, tipo }
export const modsGuardados = signal([]);

// Proyectos de Modrinth resueltos en bulk para los mods instalados.
export const proyectosInstalados = signal([]);
export const cargandoInstalados = signal(false);
export const errorInstalados = signal(null);
export const proyectosListos = signal(false);

export const cargandoMods = signal(false);
export const errorMods = signal(null);

// Actualizaciones: { [mod_id]: { version, hayActualizacion } }
export const actualizaciones = signal({});
export const buscandoActualizaciones = signal(false);
export const errorActualizaciones = signal(null);

export const idsInstalados = computed(
  () => new Set(modsGuardados.value.map((mod) => mod.mod_id)),
);

let cargaIniciada = false;
let idsConsultados = null;
let consultaActual = 0;
let actualizacionesListas = false;
const autoresPorEquipo = new Map();

// Servidor que le pasa cambiarTabs.js al montar el tab.
let servidorTab = null;

export function idServidorTab() {
  return servidorTab?.identifier ?? obtenerIdServidor();
}

function normalizarServidor(servidor) {
  if (!servidor) return null;

  let tipo = null;

  if (servidor.tipo === "PLUGIN") {
    tipo = "PLUGIN";
  } else if (servidor.tipo === "MOD") {
    tipo = "MOD";
  }

  return {
    nombre_variacion: servidor.nombre_variacion
      ? String(servidor.nombre_variacion)
      : null,
    version_juego: servidor.version_juego ? String(servidor.version_juego) : null,
    loader: servidor.loader ? String(servidor.loader) : null,
    tipo,
  };
}

function normalizarMod(mod) {
  if (!mod || !mod.mod_id) return null;

  return {
    mod_id: String(mod.mod_id),
    nombre_archivo: mod.nombre_archivo ? String(mod.nombre_archivo) : "",
    version_id: mod.version_id ? String(mod.version_id) : "",
    version_numero: mod.version_numero ? String(mod.version_numero) : null,
    tipo: mod.tipo === "PLUGIN" ? "PLUGIN" : "MOD",
  };
}

function normalizarMods(mods) {
  if (!Array.isArray(mods)) return [];

  return mods.map(normalizarMod).filter(Boolean);
}

async function cargarMods() {
  if (cargandoMods.value) return;

  cargandoMods.value = true;
  errorMods.value = null;

  try {
    const datos = await obtenerDatosMods(idServidorTab());

    if (!datos || typeof datos !== "object" || !datos.servidor) {
      throw new Error("Respuesta inválida del servidor.");
    }

    servidorMods.value = normalizarServidor(datos.servidor);
    modsGuardados.value = normalizarMods(datos.mods);

    idsConsultados = null;
    proyectosListos.value = false;
    actualizaciones.value = {};
    actualizacionesListas = false;
  } catch (e) {
    errorMods.value =
      e.message || "No se pudieron cargar los mods del servidor.";
  } finally {
    cargandoMods.value = false;
  }
}

export function inicializarMods(servidor) {
  servidorTab = servidor ?? null;

  if (cargaIniciada) return;

  cargaIniciada = true;
  cargarMods();
}

export function recargarMods() {
  cargaIniciada = true;
  cargarMods();
}

export function estaInstalado(modId) {
  return !!modId && idsInstalados.value.has(String(modId));
}

export function marcarInstalado(mod) {
  const nuevo = normalizarMod(mod);
  if (!nuevo) return;

  modsGuardados.value = [
    ...modsGuardados.value.filter((item) => item.mod_id !== nuevo.mod_id),
    nuevo,
  ];
  idsConsultados = null;
  proyectosListos.value = false;
  invalidarActualizaciones();
}

export function quitarInstalado(modId) {
  const id = String(modId);

  modsGuardados.value = modsGuardados.value.filter(
    (mod) => mod.mod_id !== id,
  );
  proyectosInstalados.value = proyectosInstalados.value.filter(
    (proyecto) => proyecto.id !== id,
  );
  quitarActualizacion(id);
}

export function actualizarInstalado(mod) {
  if (!mod || !mod.mod_id) return;

  const id = String(mod.mod_id);
  const existente = modsGuardados.value.find((item) => item.mod_id === id);

  if (!existente) return;

  const nuevo = normalizarMod({ ...existente, ...mod });

  modsGuardados.value = modsGuardados.value.map((item) =>
    item.mod_id === id ? nuevo : item,
  );
  quitarActualizacion(id);
}

function quitarActualizacion(modId) {
  const copia = { ...actualizaciones.value };

  if (Object.prototype.hasOwnProperty.call(copia, modId)) {
    delete copia[modId];
    actualizaciones.value = copia;
  }
}

function invalidarActualizaciones() {
  actualizaciones.value = {};
  actualizacionesListas = false;
  errorActualizaciones.value = null;
}

function elegirAutor(miembros) {
  if (!Array.isArray(miembros)) return null;

  const validos = miembros.filter(
    (miembro) => miembro?.accepted !== false && miembro?.user?.username,
  );

  if (validos.length === 0) return null;

  const principal = validos.find((miembro) =>
    /lead|owner|creator|author/i.test(String(miembro.role ?? "")),
  );

  return (principal ?? validos[0]).user.username;
}

function obtenerAutorEquipo(teamId) {
  if (!teamId) return Promise.resolve(null);

  if (!autoresPorEquipo.has(teamId)) {
    const promesa = fetch(
      `https://api.modrinth.com/v2/team/${encodeURIComponent(teamId)}/members`,
    )
      .then((respuesta) => (respuesta.ok ? respuesta.json() : null))
      .then((miembros) => elegirAutor(miembros))
      .catch(() => null);

    autoresPorEquipo.set(teamId, promesa);
  }

  return autoresPorEquipo.get(teamId);
}

export async function asegurarProyectosInstalados() {
  const ids = [...idsInstalados.value];
  const clave = ids.slice().sort().join(",");

  if (clave === idsConsultados) return;

  if (ids.length === 0) {
    proyectosInstalados.value = [];
    errorInstalados.value = null;
    proyectosListos.value = true;
    idsConsultados = clave;
    return;
  }

  const consulta = ++consultaActual;
  cargandoInstalados.value = true;
  errorInstalados.value = null;

  try {
    const url = `https://api.modrinth.com/v2/projects?ids=${encodeURIComponent(JSON.stringify(ids))}`;
    const respuesta = await fetch(url);

    if (!respuesta.ok) {
      throw new Error(`Modrinth respondió ${respuesta.status}`);
    }

    const proyectos = await respuesta.json();
    if (consulta !== consultaActual) return;

    const lista = Array.isArray(proyectos) ? proyectos : [];
    const conAutor = new Array(lista.length);

    await ejecutarConLimite(
      lista.map((proyecto, indice) => ({ proyecto, indice })),
      3,
      async ({ proyecto, indice }) => {
        const autor = await obtenerAutorEquipo(proyecto.team);

        conAutor[indice] = {
          ...proyecto,
          author: autor ?? proyecto.author ?? null,
        };
      },
    );

    if (consulta !== consultaActual) return;

    proyectosInstalados.value = conAutor;
    proyectosListos.value = true;
    idsConsultados = clave;
  } catch (e) {
    if (consulta !== consultaActual) return;

    errorInstalados.value =
      "No se pudieron cargar los datos de los mods instalados.";
  } finally {
    if (consulta === consultaActual) {
      cargandoInstalados.value = false;
    }
  }
}

async function ejecutarConLimite(items, limite, tarea) {
  let indice = 0;
  const trabajadores = Math.min(limite, items.length);

  await Promise.all(
    Array.from({ length: trabajadores }, async () => {
      while (indice < items.length) {
        const item = items[indice];
        indice += 1;
        await tarea(item);
      }
    }),
  );
}

export async function buscarActualizaciones({ forzar = false } = {}) {
  const servidor = servidorMods.value;
  const mods = modsGuardados.value;

  if (buscandoActualizaciones.value) return;

  if (mods.length === 0) {
    actualizaciones.value = {};
    actualizacionesListas = true;
    errorActualizaciones.value = null;
    return;
  }

  if (!servidor?.loader || !servidor?.version_juego) {
    errorActualizaciones.value =
      "No se pudo detectar el loader o la versión del servidor para buscar actualizaciones.";
    return;
  }

  if (!forzar && actualizacionesListas) return;

  buscandoActualizaciones.value = true;
  errorActualizaciones.value = null;

  const loaders = loadersCompatibles(servidor.loader);
  const resultados = {};
  let fallos = 0;

  try {
    await ejecutarConLimite(mods, 3, async (mod) => {
      try {
        const url = `https://api.modrinth.com/v2/project/${encodeURIComponent(mod.mod_id)}/version?loaders=${encodeURIComponent(JSON.stringify(loaders))}&game_versions=${encodeURIComponent(JSON.stringify([servidor.version_juego]))}`;
        const respuesta = await fetch(url);

        if (!respuesta.ok) {
          fallos += 1;
          return;
        }

        const versiones = await respuesta.json();
        const ultima =
          Array.isArray(versiones) && versiones.length > 0
            ? versiones[0]
            : null;

        if (!ultima) return;

        resultados[mod.mod_id] = {
          version: ultima,
          hayActualizacion: ultima.id !== mod.version_id,
        };
      } catch (e) {
        fallos += 1;
      }
    });

    const modsActuales = new Map(
      modsGuardados.value.map((mod) => [mod.mod_id, mod]),
    );
    const vigentes = {};

    for (const [modId, info] of Object.entries(resultados)) {
      const actual = modsActuales.get(modId);

      if (!actual) continue;

      vigentes[modId] = {
        version: info.version,
        hayActualizacion: info.version.id !== actual.version_id,
      };
    }

    actualizaciones.value = vigentes;
    actualizacionesListas = true;

    if (fallos > 0 && Object.keys(vigentes).length === 0) {
      errorActualizaciones.value =
        "No se pudieron consultar las actualizaciones en Modrinth.";
    }
  } finally {
    buscandoActualizaciones.value = false;
  }
}
