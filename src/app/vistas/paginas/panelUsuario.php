<?php require_once APP_ROOT . "vistas/componentes/formulario.php"; ?>

<?php
// Si hay servidores instalandose, el panel se refresca solo para que la
// tarjeta pase a activa apenas Pterodactyl termine.
$hayServidoresInstalando = false;
if (isset($servidores)) {
    foreach ($servidores as $servidorPanel) {
        if (!empty($servidorPanel['instalando'])) {
            $hayServidoresInstalando = true;
            break;
        }
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <script>
    (function() {
        const temaGuardado = localStorage.getItem('tema');
        if (temaGuardado === 'oscuro') document.documentElement.classList.add('tema-oscuro');
    })();
    </script>
    <link rel="stylesheet" href="/css/main.css">
    <link rel="stylesheet" href="/css/layout.css">
    <link rel="stylesheet" href="/css/componentes.css">
    <link rel="stylesheet" href="/css/paginas/panel.css">
    <script src="/js/controladorTemas.js" defer></script>
    <script src="/js/crearServidor.js" defer></script>
    <title>Usuario</title>
</head>
<body class="layout-panel">
    <?php include_once APP_ROOT . 'vistas/componentes/header.php'; ?>
    <main>
        <aside id="sidemenu">
            <nav>
                <ul>
                    <li class="activo">
                        <a href="/servidores">
                            <?php include PUBLIC_ROOT . 'assets/iconos/server.svg' ?>
                            Mis servidores
                        </a>
                    </li>
                    <li>
                        <a href="/servidores">
                            <?php include PUBLIC_ROOT . 'assets/iconos/ruler.svg' ?>
                            Prefabricados
                        </a>
                    </li>
                    <li>
                        <a href="/servidores">
                            <?php include PUBLIC_ROOT . 'assets/iconos/users-group.svg' ?>
                            Comunitarios
                        </a>
                    </li>
                </ul>
            </nav>
        </aside>
        <section class="seccion-servidores">
            <div class="contenedor-acciones">
                <h2 class="texto-xl">Mis servidores</h2>
                <button class="boton boton--primario" commandfor="crearServidorModal" command="show-modal">
                    <?php include PUBLIC_ROOT . 'assets/iconos/plus.svg'; ?>
                    Crear servidor
                </button>
                <?php require_once APP_ROOT . 'vistas/componentes/agregarServidorModal.php'; ?>
            </div>
            <div class="contenedor-servidores">
                <?php if (empty($servidores)): ?>
                    <div class="estado-vacio estado-vacio--servidores">
                        <?php include PUBLIC_ROOT . 'assets/iconos/server.svg'; ?>
                        <h4>Todavía no tienes servidores</h4>
                        <p>Creá tu primer servidor y empezá a jugar con tus amigos.</p>
                        <button class="boton boton--primario" commandfor="crearServidorModal" command="show-modal">
                            <?php include PUBLIC_ROOT . 'assets/iconos/plus.svg'; ?>
                            Crear servidor
                        </button>
                    </div>
                <?php else: ?>
                    <?php foreach ($servidores as $servidor) {
                        include APP_ROOT . 'vistas/componentes/componenteServidor.php';
                    } ?>
                <?php endif; ?>
            </div>
        </section>
        <script>
            function inicializarServidor(servidor) {
                const jugadores = parseFloat(servidor.dataset.jugadores);
                const maxJugadores = parseFloat(servidor.dataset.maxJugadores);
                const cpu = parseFloat(servidor.dataset.cpu);
                const maxCpu = parseFloat(servidor.dataset.maxCpu);
                const ram = parseFloat(servidor.dataset.ram);
                const maxRam = parseFloat(servidor.dataset.maxRam);

                const calcularPorcentaje = (valor, maximo) => (valor / maximo) * 100 + '%';

                servidor.querySelector('.barra-jugadores').style.width = calcularPorcentaje(jugadores, maxJugadores);
                servidor.querySelector('.barra-cpu').style.width = calcularPorcentaje(cpu, maxCpu);
                servidor.querySelector('.barra-ram').style.width = calcularPorcentaje(ram, maxRam);
            }

            document.querySelectorAll('.servidor').forEach(inicializarServidor);

            const contenedorServidores = document.querySelector('.seccion-servidores');

            <?php if ($hayServidoresInstalando): ?>
            // Recarga cada 5 s mientras haya servidores instalandose.
            // Se pospone si el modal de crear servidor esta abierto.
            const intervaloRecargaInstalacion = 5000;

            function recargarMientrasInstala() {
                if (document.querySelector('#crearServidorModal[open]')) {
                    setTimeout(recargarMientrasInstala, intervaloRecargaInstalacion);
                    return;
                }

                window.location.reload();
            }

            setTimeout(recargarMientrasInstala, intervaloRecargaInstalacion);
            <?php endif; ?>
        </script>
    </main>
</body>
</html>
