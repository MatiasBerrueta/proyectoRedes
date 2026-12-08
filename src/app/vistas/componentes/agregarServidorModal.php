<?php
$plan = $plan ?? null;
$juegos = $juegos ?? [];

$juegoInicial = $juegos[0] ?? null;
$variacionesIniciales = $juegoInicial['variaciones'] ?? [];
$versionesIniciales = $juegoInicial['versiones'] ?? [];
$versionInicialSoportada = !empty($variacionesIniciales[0]['version_env_variable'] ?? null);
$variacionesPorJuego = [];
$versionesPorJuego = [];

foreach ($juegos as $juego) {
    $idJuego = (string) $juego['id_juego'];
    $variacionesPorJuego[$idJuego] = array_map(
        static fn(array $variacion): array => [
            'id_variacion' => (int) $variacion['id_variacion'],
            'nombre_variacion' => $variacion['nombre_variacion'],
            'version_env_variable' => $variacion['version_env_variable'] ?? null,
        ],
        $juego['variaciones']
    );
    $versionesPorJuego[$idJuego] = $juego['versiones'] ?? [];
}
?>


 <dialog id="crearServidorModal">
    <form action="/servidores/crear" method="POST">
        <div class="form-header">
            <h2 class="texto-xl">Crear servidor</h2>
            <button type="button" class="boton-cerrar" commandfor="crearServidorModal" command="close" aria-label="Cerrar">
                <?php include PUBLIC_ROOT . 'assets/iconos/x.svg'; ?>
            </button>
        </div>
        <div class="form-contenido">
            <div>
                <h3>General</h3>
                <div class="form-seccion">
                    <?php
                    renderizarInput([
                        'clave' => 'nombre',
                        'etiqueta' => 'Nombre',
                        'tipo' => 'text',
                        'default' => '',
                    ]);
                    ?>

                    <div class="input-misma-linea">
                        <div class="form-group">
                            <label for="juego">Juego</label>
                            <select name="juego" id="juego" class="form-control">
                                <?php if (empty($juegos)): ?>
                                    <option value="">Sin juegos disponibles</option>
                                <?php else: ?>
                                    <?php foreach ($juegos as $indice => $juego): ?>
                                        <option value="<?= (int) $juego['id_juego'] ?>" <?= $indice === 0 ? 'selected' : '' ?>>
                                            <?= htmlspecialchars($juego['nombre']) ?>
                                        </option>
                                    <?php endforeach; ?>
                                <?php endif; ?>
                            </select>
                        </div>
                        <div class="form-group">
                            <label for="variacion">Variante</label>
                            <select name="variacion" id="variacion" class="form-control">
                                <?php if (empty($variacionesIniciales)): ?>
                                    <option value="">Sin variantes disponibles</option>
                                <?php else: ?>
                                    <?php foreach ($variacionesIniciales as $indice => $variacion): ?>
                                        <option value="<?= (int) $variacion['id_variacion'] ?>" <?= $indice === 0 ? 'selected' : '' ?>>
                                            <?= htmlspecialchars($variacion['nombre_variacion']) ?>
                                        </option>
                                    <?php endforeach; ?>
                                <?php endif; ?>
                            </select>
                        </div>
                        <div class="form-group" id="version-group" <?= (!$versionInicialSoportada || empty($versionesIniciales)) ? 'hidden' : '' ?>>
                            <label for="version">Versiones</label>
                            <select name="version" id="version" class="form-control" <?= (!$versionInicialSoportada || empty($versionesIniciales)) ? 'disabled' : '' ?>>
                                <?php foreach ($versionesIniciales as $version): ?>
                                    <option value="<?= htmlspecialchars($version) ?>"><?= htmlspecialchars($version) ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                    </div>
                    <?php
                    renderizarInput([
                        'clave' => 'descripcion',
                        'etiqueta' => 'Descripcion',
                        'tipo' => 'text',
                        'default' => '',
                    ]);
                    ?>
                </div>
                <h3>Plan y rendimiento</h3>
                <div class="form-seccion">
                    <div class="plan-actual">
                        <p>Plan activo: <b><?= htmlspecialchars($plan?->obtenerNombre() ?? 'Sin plan') ?></b></p>
                        <div class="caracteristicas-plan">
                            <div class="caracteristica">
                                <div></div>
                                <span><?= $plan?->obtenerRamGb() ?? 0 ?>GB RAM</span>
                            </div>
                            <div class="caracteristica">
                                <div></div>
                                <span><?= ($plan?->obtenerRamGb() ?? 0) * 10 ?>GB disco</span>
                            </div>
                        </div>
                    </div>
                    <?php if (!$plan): ?>
                        <p class="descripcion">Necesitás <a href="/planes">contratar un plan</a> antes de crear un servidor.</p>
                    <?php endif; ?>
                    <div>
                        <span>Cantidad de jugadores</span>
                        <div class="seccion-rendimiento">
                            <div class="input-number-group">
                                <div class="input-contenedor">
                                    <button type="button" class="boton-menos">
                                        <?php include PUBLIC_ROOT . 'assets/iconos/minus.svg'; ?>
                                    </button>
                                    <input type="text" name="jugadores" id="jugadores" inputmode="numeric" maxlength="3" value="<?= $plan?->obtenerMaxJugadores() ?? 20 ?>" size="2">
                                    <button type="button" class="boton-mas">
                                        <?php include PUBLIC_ROOT . 'assets/iconos/plus.svg'; ?>
                                    </button>
                                </div>
                                <span>jugadores</span>
                            </div>
                            <div class="indicador-rendimiento">
                                <div class="barra-rendimiento">
                                    <div class="relleno-barra"></div>
                                </div>
                                <small>Rendimiento optimo</small>
                            </div>
                        </div>
                        <p class="tooltip-rendimiento">Dentro del rango recomendado para tu plan.</p>
                    </div>
                </div>
            </div>
            <div>
                <div class="seccion-regiones">
                    <h3>Regiones disponibles</h3>
                    <input id="region_local" class="region-radio" type="radio" name="region" value="local" checked>
                    <label for="region_local" class="contenedor-region">
                        <div>
                            <span class="region">Local <span class="tag-recomendado">óptimo</span></span>
                            <span class="localidad-servidor">Montevideo, Uruguay</span>
                        </div>
                        <span class="medidor-ping bajo">12 ms</span>
                    </label>

                    <input id="region_buenos_aires" class="region-radio" type="radio" name="region" value="buenos_aires">
                    <label for="region_buenos_aires" class="contenedor-region">
                        <div>
                            <span class="region">Sudamerica</span>
                            <span class="localidad-servidor">Buenos Aires, Argentina</span>
                        </div>
                        <span class="medidor-ping bajo">24 ms</span>
                    </label>

                    <input id="region_sao_paulo" class="region-radio" type="radio" name="region" value="sao_paulo">
                    <label for="region_sao_paulo" class="contenedor-region">
                        <div>
                            <span class="region">Sudamerica</span>
                            <span class="localidad-servidor">Sao Paulo, Brasil</span>
                        </div>
                        <span class="medidor-ping bajo">32 ms</span>
                    </label>

                    <input id="region_miami" class="region-radio" type="radio" name="region" value="miami">
                    <label for="region_miami" class="contenedor-region">
                        <div>
                            <span class="region">Norteamérica</span>
                            <span class="localidad-servidor">Miami, Estados Unidos</span>
                        </div>
                        <span class="medidor-ping medio">78 ms</span>
                    </label>

                    <input id="region_madrid" class="region-radio" type="radio" name="region" value="madrid">
                    <label for="region_madrid" class="contenedor-region">
                        <div>
                            <span class="region">Europa</span>
                            <span class="localidad-servidor">Madrid, España</span>
                        </div>
                        <span class="medidor-ping alto">145 ms</span>
                    </label>
                </div>
            </div>
        </div>
        <div class="form-footer">
            <div>
                <p>Rellena los datos para crear el servidor</p>
                <p class="form-error" style="display:none; color:var(--color-rojo-500);"></p>
            </div>
            <div>
                <button type="button" class="boton boton--secundario" onclick="crearServidorModal.close()">Cancelar</button>
                <button type="submit" class="boton boton--primario" disabled>Crear</button>
            </div>
        </div>
    </form>
    <script type="application/json" id="variacionesJuego"><?= json_encode((object) $variacionesPorJuego, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) ?></script>
    <script type="application/json" id="versionesJuego"><?= json_encode((object) $versionesPorJuego, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) ?></script>
</dialog>
