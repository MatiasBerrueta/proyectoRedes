<?php
if (!isset($plan)) return;

$badges = [
    'MAS_VENDIDO' => 'Más Vendido',
];
$planActual = $planActual ?? null;
$tagActual = $plan->obtenerTag()?->value ?? 'NINGUNO';
$conBadge = isset($badges[$tagActual]);
$destacado = $tagActual === 'MAS_VENDIDO';
$esPlanActual = $planActual && $planActual->obtenerIdPlan() === $plan->obtenerIdPlan();
?>

<div class="plan<?= $conBadge ? ' plan--badge' : '' ?>">

    <?php if ($conBadge): ?>
        <span class="plan-badge"><?= htmlspecialchars($badges[$tagActual]) ?></span>
    <?php endif; ?>

    <div class="flex-align-items flex--space-between">
        <div>
          <span class="plan-titulo"><?= htmlspecialchars($plan->obtenerNombre()) ?></span>
          <?php if ($plan->obtenerDescripcion() !== ''): ?>
              <p class="plan-descripcion">
                  <?= htmlspecialchars($plan->obtenerDescripcion()) ?>
              </p>
          <?php endif; ?>
        </div>
        <?php
            $iconoPath = PUBLIC_ROOT . 'assets/iconos/plan' . $plan->obtenerIdPlan() . '.svg';
            if (file_exists($iconoPath)) {
                include $iconoPath;
            }
        ?>
    </div>
    <span class="plan-precio texto-g" data-precio-mensual="<?= $plan->obtenerCosto() ?>">
        <b>$<span class="texto-3xl texto-principal plan-precio__valor"><?= number_format($plan->obtenerCosto(), 2) ?></span></b>
        <span class="plan-precio__periodo">usd / mes</span>
    </span>
    <div class="separador"></div>
    <ul>
        <!-- Memoria RAM -->
        <li>
            <svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="icon icon-tabler icon-tabler-check"><path stroke="none" d="M0 0h24v24H0z" fill="none"/><path d="M5 12l5 5l10 -10" /></svg>
            <p>
              <b><?= $plan->obtenerRamGb() ?> GB</b> RAM dedicada
            </p>
        </li>

        <!-- Máximo de Jugadores -->
        <li>
            <svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="icon icon-tabler icon-tabler-check"><path stroke="none" d="M0 0h24v24H0z" fill="none"/><path d="M5 12l5 5l10 -10" /></svg>
            <p>
              Hasta <b><?= $plan->obtenerMaxJugadores() ?></b> jugadores
            </p>
        </li>

        <!-- Prioridad de Recursos -->
        <?php if ($plan->obtenerPrioridad() !== null): ?>
            <li>
                <svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="icon icon-tabler icon-tabler-check"><path stroke="none" d="M0 0h24v24H0z" fill="none"/><path d="M5 12l5 5l10 -10" /></svg>
                <p>
                  Prioridad de CPU: <b><?= ucfirst(strtolower($plan->obtenerPrioridad()->value)) ?></b>
                </p>
            </li>
        <?php endif; ?>

        <!-- Soporte 24/7 -->
        <?php if ($plan->obtenerSoporte247()): ?>
            <li>
              <svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="icon icon-tabler icon-tabler-check"><path stroke="none" d="M0 0h24v24H0z" fill="none"/><path d="M5 12l5 5l10 -10" /></svg>
              <p>
                Soporte técnico 24/7
              </p>
            </li>
        <?php endif; ?>
    </ul>

    <?php if ($esPlanActual): ?>
        <button type="button" class="boton<?= $destacado ? ' boton--primario' : '' ?>" disabled>Plan actual</button>
    <?php else: ?>
        <button
            type="button"
            class="boton boton-comprar-plan<?= $destacado ? ' boton--primario' : '' ?>"
            data-id-plan="<?= $plan->obtenerIdPlan() ?>"
            data-nombre-plan="<?= htmlspecialchars($plan->obtenerNombre(), ENT_QUOTES, 'UTF-8') ?>"
        >Elegir plan</button>
    <?php endif; ?>
</div>
