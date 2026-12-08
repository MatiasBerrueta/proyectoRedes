const seccionesDesplegables = document.querySelectorAll(".seccion-desplegable");
const botonesAbrir = document.querySelectorAll("[data-abrir-seccion]");
const botonesCerrar = document.querySelectorAll("[data-cerrar-seccion]");

function actualizarBoton(id, abierta) {
  document.querySelectorAll(`[data-abrir-seccion="${id}"]`).forEach((boton) => {
    boton.setAttribute("aria-expanded", abierta ? "true" : "false");
    boton.classList.toggle("selector-planes__opcion--activa", abierta);
  });
}

function abrirSeccion(id) {
  const seccion = document.getElementById(id);
  if (!seccion) return;

  seccionesDesplegables.forEach((otra) => {
    if (otra === seccion) return;
    otra.hidden = true;
    actualizarBoton(otra.id, false);
  });

  seccion.hidden = false;
  actualizarBoton(id, true);
  seccion.scrollIntoView({ behavior: "smooth", block: "start" });
}

function cerrarSeccion(id) {
  const seccion = document.getElementById(id);
  if (!seccion) return;

  seccion.hidden = true;
  actualizarBoton(id, false);
}

botonesAbrir.forEach((boton) => {
  boton.addEventListener("click", () => {
    const id = boton.dataset.abrirSeccion;
    const seccion = document.getElementById(id);

    if (seccion && !seccion.hidden) {
      cerrarSeccion(id);
      return;
    }

    abrirSeccion(id);
  });
});

botonesCerrar.forEach((boton) => {
  boton.addEventListener("click", () => {
    cerrarSeccion(boton.dataset.cerrarSeccion);
  });
});

const botonesPeriodo = document.querySelectorAll("[data-periodo]");
const preciosPlanes = document.querySelectorAll(".plan-precio[data-precio-mensual]");
const preciosTabla = document.querySelectorAll(".tabla-comparativa [data-precio-mensual]");
const etiquetaPrecioTabla = document.querySelector("[data-etiqueta-precio]");
const descuentoAnual = 0.2;

function calcularPrecio(mensual, periodo) {
  if (periodo === "anual") {
    return mensual * 12 * (1 - descuentoAnual);
  }

  return mensual;
}

function actualizarPrecios(periodo) {
  preciosPlanes.forEach((precioPlan) => {
    const mensual = Number(precioPlan.dataset.precioMensual);

    precioPlan.querySelector(".plan-precio__valor").textContent = calcularPrecio(mensual, periodo).toFixed(2);
    precioPlan.querySelector(".plan-precio__periodo").textContent = periodo === "anual" ? "usd / año" : "usd / mes";
  });

  preciosTabla.forEach((celda) => {
    const mensual = Number(celda.dataset.precioMensual);

    celda.textContent = "$" + calcularPrecio(mensual, periodo).toFixed(2);
  });

  if (etiquetaPrecioTabla) {
    etiquetaPrecioTabla.textContent = periodo === "anual" ? "Precio Anual" : "Precio Mensual";
  }
}

botonesPeriodo.forEach((boton) => {
  boton.addEventListener("click", () => {
    botonesPeriodo.forEach((otro) => {
      otro.classList.toggle("segmento__item--activo", otro === boton);
    });

    actualizarPrecios(boton.dataset.periodo);
  });
});
