<?php
/** @var array $datosTab */
$configuracionesTab = is_array($datosTab ?? null) ? $datosTab : [];
?>

<?php require_once APP_ROOT . "vistas/componentes/formulario.php"; ?>

<link rel="stylesheet" href="/css/paginas/servidor/tabs/configuracion.css">
<link rel="stylesheet" href="/css/componentes.css">
<div class="config-container">
    <h2 class="texto-g">Configuración del Servidor</h2>

    <?php if (!empty($configuracionesTab)): ?>
        <section class="contenedor-configuraciones">
            <?php
            $agrupados = agruparPorSeccion($configuracionesTab);

            foreach($agrupados as $seccion => $configuraciones) {
                echo "<section class='config-seccion'>";
                echo "<h3>" . htmlspecialchars(ucfirst($seccion)) . "</h3>";
                echo "<div class='configuraciones'>";

                foreach($configuraciones as $configuracion) {
                    renderizarInput($configuracion);
                }

                echo "</div>";
                echo "</section>";
            }
            ?>
        </section>
        <section class="acciones-config">
            <button class="boton boton--primario">Guardar cambios</button>
            <button class="boton boton--peligro">Restablecer</button>
        </section>
    <?php endif; ?>

    <section class="zona-peligro">
        <h3>Zona de peligro</h3>
        <div class="zona-peligro__contenido">
            <div>
                <strong>Eliminar servidor</strong>
                <p class="texto-secundario texto-s">
                    Se borrarán el servidor, sus archivos, backups y configuraciones. Esta acción no se puede deshacer.
                </p>
            </div>
            <button type="button" class="boton boton--peligro" data-abrir-eliminar>
                Eliminar servidor
            </button>
        </div>
    </section>
</div>

<dialog id="eliminarServidorModal" class="modal-eliminar">
    <div class="modal-eliminar__caja">
        <div class="modal-eliminar__cabecera">
            <h3>Eliminar servidor</h3>
            <button type="button" class="boton-cerrar" data-cancelar-eliminar aria-label="Cerrar">
                <?php include PUBLIC_ROOT . 'assets/iconos/x.svg'; ?>
            </button>
        </div>
        <div class="modal-eliminar__cuerpo">
            <div class="modal-eliminar__icono">
                <?php include PUBLIC_ROOT . 'assets/iconos/warning.svg'; ?>
            </div>
            <p>¿Seguro que querés eliminar <strong data-nombre-servidor></strong>?</p>
            <p class="texto-secundario texto-s">
                Se borrarán el servidor, sus archivos, backups y configuraciones de forma permanente.
            </p>
            <p class="modal-eliminar__error" data-error-eliminar role="alert" hidden></p>
        </div>
        <div class="modal-eliminar__pie">
            <button type="button" class="boton boton--secundario" data-cancelar-eliminar>Cancelar</button>
            <button type="button" class="boton boton--peligro" data-confirmar-eliminar>Eliminar servidor</button>
        </div>
    </div>
</dialog>
