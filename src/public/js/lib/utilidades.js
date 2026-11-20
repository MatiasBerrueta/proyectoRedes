// Convierte todo en minusculas y sin tildes.
export function normalizar(texto) {
  return String(texto ?? "")
    .toLowerCase()
    .normalize("NFD")
    .replace(/[\u0300-\u036f]/g, "");
}

export const rutaAbsoluta = (ruta) => "/" + String(ruta ?? "").replace(/^\/+|\/+$/g, "");

export function formatNum(n) {
  if (n >= 1000000) return (n / 1000000).toFixed(1) + "M";
  if (n >= 1000) return Math.round(n / 1000) + "K";
  return n;
}

export function formatBytes(bytes, decimals = 2) {
  if (!+bytes) return "0 Bytes";

  const k = 1024;
  const dm = decimals < 0 ? 0 : decimals;
  const sizes = ["Bytes", "KiB", "MiB", "GiB", "TiB", "PiB", "EiB", "ZiB", "YiB"];

  const i = Math.floor(Math.log(bytes) / Math.log(k));

  return `${parseFloat((bytes / Math.pow(k, i)).toFixed(dm))} ${sizes[i]}`;
}

export function formatearMilisegundos(milisegundos) {
  let segundos = Math.floor(milisegundos / 1000);
  const dias = Math.floor(segundos / 86400);
  const horas = Math.floor((segundos % 86400) / 3600);
  const minutos = Math.floor((segundos % 3600) / 60);
  segundos = segundos % 60;

  if (dias > 0) {
    return `${dias}d ${horas}h ${minutos}m`;
  } else if (horas > 0) {
    return `${horas}h ${minutos}m`;
  } else if (minutos > 0) {
    return `${minutos}m ${segundos}s`;
  } else {
    return `${segundos}s`;
  }
}

function compararPorNombre(a, b) {
  return a.nombre.localeCompare(b.nombre, "es", { sensitivity: "base", numeric: true });
}

// Ordena mostrando siempre las carpetas primero y luego segun la columna elegida.
export function compararArchivos(a, b, orden) {
  const porTipo = Number(a.esArchivo) - Number(b.esArchivo);
  if (porTipo !== 0) return porTipo;

  const factor = orden.direccion === "asc" ? 1 : -1;

  if (orden.campo === "tamano") {
    const aTamano = a.tamano ?? -1;
    const bTamano = b.tamano ?? -1;
    if (aTamano !== bTamano) return (aTamano - bTamano) * factor;
  } else if (orden.campo === "modificado") {
    const aModificado = a.modificado ? new Date(a.modificado).getTime() : 0;
    const bModificado = b.modificado ? new Date(b.modificado).getTime() : 0;
    if (aModificado !== bModificado) return (aModificado - bModificado) * factor;
  }

  return compararPorNombre(a, b) * factor;
}
