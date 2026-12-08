<dialog class="facturacion-modal" id="facturacion-modal-plan" aria-labelledby="facturacion-modal-plan-titulo" closedby="any">
    <div class="facturacion-modal__cabecera">
        <div>
            <h3 id="facturacion-modal-plan-titulo">Cambiar de plan</h3>
            <p class="facturacion-modal__subtitulo">Elegí el plan que mejor se ajuste a tu servidor.</p>
        </div>
        <button type="button" class="boton-cerrar" title="Cerrar" aria-label="Cerrar" commandfor="facturacion-modal-plan" command="close">
            <?php include PUBLIC_ROOT . 'assets/iconos/x.svg'; ?>
        </button>
    </div>

    <form class="facturacion-modal__cuerpo" id="facturacion-form-plan" method="dialog">
        <div role="radiogroup" aria-label="Planes disponibles" class="facturacion-opciones">
            <?php if (empty($planes)): ?>
                <p class="descripcion">No hay planes disponibles por el momento.</p>
            <?php else: ?>
                <?php foreach ($planes as $plan): ?>
                    <?php $esActual = $suscripcion && $suscripcion->obtenerIdPlan() === $plan->obtenerIdPlan(); ?>
                    <label class="facturacion-opcion">
                        <input
                            type="radio"
                            name="plan"
                            value="<?= $plan->obtenerIdPlan() ?>"
                            <?= $esActual ? 'checked' : '' ?>
                        >
                        <span class="facturacion-opcion__punto" aria-hidden="true"></span>
                        <span class="facturacion-opcion__contenido">
                            <span class="facturacion-opcion__nombre">
                                <?= htmlspecialchars($plan->obtenerNombre(), ENT_QUOTES, 'UTF-8') ?>
                                <?php if ($esActual): ?>
                                    <span class="facturacion-badge facturacion-badge--mute">Plan actual</span>
                                <?php endif; ?>
                            </span>
                            <span class="facturacion-opcion__desc">
                                <?= htmlspecialchars($plan->obtenerDescripcion(), ENT_QUOTES, 'UTF-8') ?>
                            </span>
                        </span>
                        <span class="facturacion-opcion__precio">
                            US$ <?= number_format($plan->obtenerCosto(), 2) ?>
                            <span class="facturacion-plan__periodo">/ mes</span>
                        </span>
                    </label>
                <?php endforeach; ?>
            <?php endif; ?>
        </div>

        <p class="facturacion-modal__nota">
            El nuevo precio se aplica desde la próxima renovación
            (<?= $suscripcion->obtenerFechaFinalizacion() !== null ? date('d/m/Y', strtotime($suscripcion->obtenerFechaFinalizacion())) : 'la fecha de vencimiento' ?>).
        </p>

        <div class="facturacion-modal__pie">
            <button type="button" class="boton boton--secundario" commandfor="facturacion-modal-plan" command="close">Cancelar</button>
            <button type="submit" class="boton boton--primario">Confirmar cambio</button>
        </div>
    </form>
</dialog>
