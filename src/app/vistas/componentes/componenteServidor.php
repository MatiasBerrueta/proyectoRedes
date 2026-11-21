<?php
if (!isset($servidor) || !is_array($servidor)) {
    return;
}

// Mientras Pterodactyl instala el servidor la tarjeta queda inactiva.
$instalando = !empty($servidor['instalando']);
$etiqueta = $instalando ? 'div' : 'a';
$estado = $instalando ? 'INSTALANDO' : $servidor['estado'];
$claseEstado = $instalando ? 'instalando' : strtolower($estado);
$textoEstado = $instalando ? 'Instalando' : $estado;

// Durante la instalacion Pterodactyl puede no devolver metricas todavia.
$numeroJugadores = (int) ($servidor['numeroJugadores'] ?? 0);
$maximoJugadores = (int) ($servidor['maximoNumeroJugadores'] ?? 0);
$usoCpu = (float) ($servidor['usoCpu'] ?? 0);
$maximoUsoCpu = (float) ($servidor['maximoUsoCpu'] ?? 0);
$usoRam = (int) ($servidor['usoRam'] ?? 0);
$maximoUsoRam = (int) ($servidor['maximoUsoRam'] ?? 0);

$atributos = $instalando
    ? 'class="servidor servidor--instalando" aria-disabled="true"'
    : 'class="servidor" href="/servidores/' . $servidor['identifier'] . '"';
?>

<<?= $etiqueta ?> <?= $atributos ?>
    data-jugadores="<?= $numeroJugadores ?>"
    data-max-jugadores="<?= $maximoJugadores ?>"
    data-cpu="<?= $usoCpu ?>"
    data-max-cpu="<?= $maximoUsoCpu ?>"
    data-ram="<?= $usoRam / 1024 / 1024 ?>"
    data-max-ram="<?= $maximoUsoRam ?>">
    <div class="informacion-juego" style="--banner:url('/assets/banners/<?= $servidor['imagen'] ?? '' ?>')">
        <div class="misma-linea">
            <h3 class='texto-xl'><?= $servidor['nombre'] ?></h3>
            <span class='ip-servidor'><?= $servidor['ip'] ?>:<?= $servidor['puerto'] ?></span>
        </div>
        <span class="estado <?= $claseEstado ?>">
            <div></div>
            <?= $textoEstado ?>
        </span>
    </div>
    <div class="informacion-servidor flex-align-items">
        <div class='contenedor-metrica'>
            <div class='metricas'>
                <p><?php include PUBLIC_ROOT . 'assets/iconos/users.svg'; ?>Jugadores</p>
                <div>
                    <span class='jugadores-actuales'><?= $numeroJugadores ?></span> / <span class="jugadores-maximos"><?= $maximoJugadores ?></span>
                </div>
            </div>
            <div class='barra'>
                <div class='barra-relleno barra-jugadores'></div>
            </div>
        </div>
        <div class='contenedor-metrica'>
            <div class='metricas'>
                <p><?php include PUBLIC_ROOT . 'assets/iconos/cpu.svg'; ?>CPU</p>
                 <div>
                   <span class='cpu-actual'><?= $usoCpu ?>%</span> / <span class="limite-cpu"><?= $maximoUsoCpu ?>%</span>
                </div>
            </div>
            <div class='barra'>
                <div class='barra-relleno barra-cpu'></div>
            </div>
        </div>
        <div class='contenedor-metrica'>
            <div class='metricas'>
                <p><?php include PUBLIC_ROOT . 'assets/iconos/device-floppy.svg'; ?>RAM</p>
                <div>
                    <span class='ram-actual'><?= Formatear::formatBytes($usoRam) ?></span> / <span class="limite-ram"><?= Formatear::formatBytes($maximoUsoRam * 1024 * 1024) ?></span>
                </div>
            </div>
            <div class='barra'>
                <div class='barra-relleno barra-ram'></div>
            </div>
        </div>
    </div>
</<?= $etiqueta ?>>