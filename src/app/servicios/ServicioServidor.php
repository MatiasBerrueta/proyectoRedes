<?php

class ServicioServidor {
    private pterodactylClientApi $pterodactylCliente;
    private pterodactylAppApi $pterodactylApp;
    private RepositorioServidor $repositorioServidor;
    private RepositorioUsuario $repositorioUsuario;
    private RepositorioPlan $repositorioPlan;
    private RepositorioJuego $repositorioJuego;

    public function __construct(
        pterodactylClientApi $pterodactylCliente,
        pterodactylAppApi $pterodactylApp,
        RepositorioServidor $repositorioServidor,
        RepositorioUsuario $repositorioUsuario,
        RepositorioPlan $repositorioPlan,
        RepositorioJuego $repositorioJuego
    ) {
        $this->pterodactylCliente = $pterodactylCliente;
        $this->pterodactylApp = $pterodactylApp;
        $this->repositorioServidor = $repositorioServidor;
        $this->repositorioUsuario = $repositorioUsuario;
        $this->repositorioPlan = $repositorioPlan;
        $this->repositorioJuego = $repositorioJuego;
    }

    public function obtenerPlanActivoUsuario(int $idUsuario) {
        return $this->repositorioPlan->obtenerPlanUsuario($idUsuario);
    }

    public function obtenerJuegosDisponibles(): array {
        return $this->repositorioJuego->obtenerJuegosConVariaciones();
    }

    // Orquesta la creacion completa de un servidor:
    // 1) valida datos y que el usuario tenga plan y cuenta de Pterodactyl
    // 2) busca la variacion de juego (egg/nest) elegida y una allocation libre
    // 3) crea el servidor en Pterodactyl
    // 4) guarda el registro en nuestra base de datos
    public function crearServidor(int $idUsuario, array $datos): array {
        $logger = ServicioLogger::obtenerLogger();

        $nombre = trim((string) ($datos['nombre'] ?? ''));
        $idVariacion = (int) ($datos['variacion'] ?? 0);
        $versionJuego = trim((string) ($datos['version'] ?? ''));
        $descripcion = trim((string) ($datos['descripcion'] ?? ''));

        if ($nombre === '' || $idVariacion <= 0) {
            return ['success' => false, 'error' => 'El nombre y el juego son obligatorios'];
        }

        $idUsuarioPterodactyl = $this->repositorioUsuario->obtenerIdUsuarioPterodactyl($idUsuario);

        if (!$idUsuarioPterodactyl) {
            $logger->error('Usuario sin cuenta de Pterodactyl vinculada', ['user_id' => $idUsuario]);
            return ['success' => false, 'error' => 'Tu usuario no está vinculado a Pterodactyl'];
        }


        // Validacion de plan desactivado mientras no se implementa sistema de planes
        // $plan = $this->repositorioPlan->obtenerPlanUsuario($idUsuario);

        // if (!$plan) {
        //     return ['success' => false, 'error' => 'No tenés un plan contratado activo'];
        // }

        $variacion = $this->repositorioServidor->obtenerVariacion($idVariacion);

        if (!$variacion) {
            return ['success' => false, 'error' => 'El juego seleccionado no está disponible'];
        }

        $versiones = json_decode((string) ($variacion['versiones'] ?? ''), true);
        $versiones = is_array($versiones) ? $versiones : [];
        $versionEnvVariable = trim((string) ($variacion['version_env_variable'] ?? ''));

        if ($versionEnvVariable !== '' && $versiones !== []) {
            if ($versionJuego === '' || !in_array($versionJuego, $versiones, true)) {
                return ['success' => false, 'error' => 'La versión seleccionada no es válida para este juego'];
            }
        } else {
            $versionJuego = '';
        }

        $metadataEgg = $this->resolverMetadataEgg($variacion);

        if (!$metadataEgg) {
            $logger->error('No se pudo obtener la metadata del egg', [
                'user_id' => $idUsuario,
                'id_variacion' => $idVariacion,
            ]);
            return ['success' => false, 'error' => 'No se pudo obtener la configuración del juego'];
        }

        if ($versionEnvVariable !== '' && $versionJuego !== '') {
            $metadataEgg['environment'][$versionEnvVariable] = $versionJuego;
        }

        $allocation = $this->pterodactylApp->obtenerAllocacionLibre();

        if (!$allocation) {
            $logger->error('No hay allocations libres para crear el servidor', ['user_id' => $idUsuario]);
            return ['success' => false, 'error' => 'No hay recursos disponibles en este momento, intentá más tarde'];
        }

        // Limites fijos de recursos (valores bajos para pruebas).
        // Pterodactyl espera RAM y disco en MB y la cpu en porcentaje de core.
        $limites = [
            'ram' => 2 * 1024,     // 2 GB
            'disco' => 20 * 1024,  // 20 GB
            'cpu' => 100,          // 1 core
            'io' => 500,
        ];

        $logger->info('Creando servidor en Pterodactyl', [
            'user_id' => $idUsuario,
            'nombre' => $nombre,
            'id_variacion' => $idVariacion,
        ]);

        $respuesta = $this->pterodactylApp->crearServidor(
            $nombre,
            $idUsuarioPterodactyl,
            (int) $variacion['egg_id'],
            $metadataEgg['docker_image'],
            $metadataEgg['startup'],
            $metadataEgg['environment'],
            $limites,
            (int) $allocation['id']
        );

        if (!isset($respuesta['attributes']['identifier'], $respuesta['attributes']['id'])) {
            $logger->error('Error creando servidor en Pterodactyl', ['response' => $respuesta]);
            return ['success' => false, 'error' => 'No se pudo crear el servidor en Pterodactyl'];
        }

        $identifierPterodactyl = (string) $respuesta['attributes']['identifier'];
        $idPterodactyl = (int) $respuesta['attributes']['id'];

        try {
            $idServidor = $this->repositorioServidor->insertarServidor([
                'nombre' => $nombre,
                'descripcion' => $descripcion !== '' ? mb_substr($descripcion, 0, 200) : null,
                'version_juego' => $versionJuego !== '' ? mb_substr($versionJuego, 0, 50) : null,
                'dominio' => $allocation['ip'],
                'puerto' => (int) $allocation['puerto'],
                'estado' => 'REINICIANDO', // arranca instalándose en Pterodactyl
                'identifier_pterodactyl' => $identifierPterodactyl,
                'id_pterodactyl' => $idPterodactyl,
                'id_variacion' => (int) $variacion['id_variacion'],
                'id_usuario' => $idUsuario,
            ]);
        } catch (Throwable $exception) {
            $logger->error('Servidor creado en Pterodactyl pero no se pudo guardar en la BD', [
                'user_id' => $idUsuario,
                'identifier_pterodactyl' => $identifierPterodactyl,
                'id_pterodactyl' => $idPterodactyl,
                'error' => $exception->getMessage(),
            ]);
            return ['success' => false, 'error' => 'El servidor se creó pero hubo un error al guardarlo'];
        }

        $logger->info('Servidor creado correctamente', [
            'user_id' => $idUsuario,
            'server_id' => $idServidor,
            'identifier_pterodactyl' => $identifierPterodactyl,
            'id_pterodactyl' => $idPterodactyl,
        ]);

        return [
            'success' => true,
            'servidor' => [
                'id' => $idServidor,
                'identifier' => $identifierPterodactyl,
                'nombre' => $nombre,
            ],
        ];
    }

    // Usa la metadata guardada en VARIACION_JUEGO. Si todavia no se sincronizo,
    // la pide a Pterodactyl para no bloquear la creacion.
    private function resolverMetadataEgg(array $variacion): ?array {
        $dockerImage = trim((string) ($variacion['docker_image'] ?? ''));
        $startup = trim((string) ($variacion['startup'] ?? ''));
        $environment = json_decode((string) ($variacion['environment'] ?? ''), true);
        $environment = is_array($environment) ? $environment : [];

        if ($dockerImage !== '' && $startup !== '') {
            return [
                'docker_image' => $dockerImage,
                'startup' => $startup,
                'environment' => $environment,
            ];
        }

        return $this->pterodactylApp->obtenerMetadataEgg(
            (int) $variacion['nest_id'],
            (int) $variacion['egg_id']
        );
    }

    public function obtenerServidoresPterodactyl(int $idUsuario) {
        $clientKey = $this->repositorioUsuario->obtenerClientKey($idUsuario);
        $servidoresPterodactyl = $this->pterodactylCliente->obtenerServidores($clientKey);
        $juegos = $this->repositorioServidor->obtenerJuegosServidores($idUsuario);

        $bdPorIdentifier = array_column($juegos, null, 'identifier');

        return array_map(function($servidor) use ($bdPorIdentifier) {
            $juegos = $bdPorIdentifier[$servidor['identifier']] ?? [];
            $datos = array_merge($servidor, $juegos);

            // El estado de instalacion solo lo conoce Pterodactyl (is_installing),
            // la columna SERVIDOR.estado no se modifica.
            if (!empty($datos['instalando'])) {
                $datos['estado'] = 'INSTALANDO';
            }

            return $datos;
        }, $servidoresPterodactyl);
    }

    public function obtenerServidorPterodactyl(string $idServidor, int $idUsuario) {
        $clientKey = $this->repositorioUsuario->obtenerClientKey($idUsuario);
        $servidor = $this->pterodactylCliente->obtenerServidor($idServidor, $clientKey);
        $juego = $this->repositorioServidor->obtenerJuegoServidor($idUsuario, $servidor['identifier']);
        $datos = array_merge($servidor, $juego ?? []);

        if (!empty($datos['instalando'])) {
            $datos['estado'] = 'INSTALANDO';
        }

        return $datos;
    }

    public function obtenerRecursosServidorPterodactyl(int $id, int $idUsuario) {
        $clientKey = $this->repositorioUsuario->obtenerClientKey($idUsuario);
        return $this->pterodactylCliente->obtenerRecursosServidor($id, $clientKey);
    }

    public function eliminarServidor(int $idUsuario, string $identifierPterodactyl): array {
        $logger = ServicioLogger::obtenerLogger();

        $registro = $this->repositorioServidor->obtenerJuegoServidor($idUsuario, $identifierPterodactyl);

        if (!$registro) {
            return ['success' => false, 'error' => 'Servidor no encontrado'];
        }

        $idPterodactyl = (int) ($registro['id_pterodactyl'] ?? 0);

        if ($idPterodactyl <= 0) {
            $logger->error('El servidor no tiene id numérico de Pterodactyl guardado', [
                'user_id' => $idUsuario,
                'identifier_pterodactyl' => $identifierPterodactyl,
            ]);
            return ['success' => false, 'error' => 'No se encontró el servidor en Pterodactyl'];
        }

        // Primero Pterodactyl: si falla, no se toca la base de datos.
        if (!$this->pterodactylApp->eliminarServidor($idPterodactyl)) {
            $logger->error('Error al eliminar el servidor en Pterodactyl', [
                'user_id' => $idUsuario,
                'identifier_pterodactyl' => $identifierPterodactyl,
                'id_pterodactyl' => $idPterodactyl,
                'http_code' => $this->pterodactylApp->obtenerUltimoCodigoHttp(),
            ]);
            return ['success' => false, 'error' => 'No se pudo eliminar el servidor en Pterodactyl'];
        }

        try {
            $this->repositorioServidor->borrarServidor($identifierPterodactyl, $idUsuario);
        } catch (Throwable $exception) {
            $logger->critical('Servidor eliminado en Pterodactyl pero no en la base de datos', [
                'user_id' => $idUsuario,
                'identifier_pterodactyl' => $identifierPterodactyl,
                'id_pterodactyl' => $idPterodactyl,
                'error' => $exception->getMessage(),
            ]);
            return [
                'success' => false,
                'error' => 'El servidor se eliminó de Pterodactyl pero no de la base de datos.',
            ];
        }

        $logger->info('Servidor eliminado', [
            'user_id' => $idUsuario,
            'identifier_pterodactyl' => $identifierPterodactyl,
            'id_pterodactyl' => $idPterodactyl,
        ]);

        return ['success' => true];
    }

    public function obtenerDirectorios(string $servidorId, string $path, string $clientKey): array {
        $content = $this->pterodactylCliente->obtenerDirectorios($servidorId, $path, $clientKey);

        return $content;
    }

    public function servidorTieneArchivo(string $idServidorPterodactyl, string $idUsuario, string $ruta, string $nombre) {
        $clientKey = $this->repositorioUsuario->obtenerClientKey($idUsuario);
        $archivos = $this->obtenerDirectorios($idServidorPterodactyl, $ruta, $clientKey);

        foreach($archivos['data'] as $archivo) {
            if($archivo['attributes']['is_file'] && $archivo['attributes']['name'] === $nombre) return true;
        }

        return false;
    }

    public function subirMod(
        string $idServidor,
        int $idUsuario,
        string $modUrl,
        string $modId,
        string $nombreArchivo,
        string $versionId,
        ?string $versionNumero = null,
        string $tipo = 'MOD'
    ) {
        $logger = ServicioLogger::obtenerLogger();

        $logger->info('Subir mod iniciado', [
            'server_id' => $idServidor,
            'user_id' => $idUsuario,
            'mod_url' => $modUrl,
            'mod_id' => $modId,
            'version_id' => $versionId
        ]);

        $clientKey = $this->repositorioUsuario->obtenerClientKey($idUsuario);
        $resultado = $this->pterodactylCliente->subirArchivoDesdeUrl(
            $idServidor,
            $modUrl,
            '/mods',
            $clientKey,
            $nombreArchivo
        );

        if ($resultado['success'] ?? false) {
            try {
                $this->repositorioServidor->guardarComplemento(
                    $idServidor,
                    $idUsuario,
                    $modId,
                    $nombreArchivo,
                    $versionId,
                    $versionNumero,
                    $tipo
                );
            } catch (Throwable $exception) {
                $logger->error('Mod subido pero no se pudo registrar en la base', [
                    'server_id' => $idServidor,
                    'user_id' => $idUsuario,
                    'mod_id' => $modId,
                    'error' => $exception->getMessage()
                ]);

                $resultado['warning'] = 'El mod se subió pero no se pudo registrar en la base de datos.';
            }

            $logger->info('Mod subido correctamente', [
                'server_id' => $idServidor,
                'user_id' => $idUsuario,
                'mod_id' => $modId
            ]);
        } else {
            $logger->error('Error al subir mod', [
                'server_id' => $idServidor,
                'user_id' => $idUsuario,
                'error' => $resultado['error'] ?? 'Error desconocido'
            ]);
        }

        return $resultado;
    }

    public function obtenerDatosMods(string $idServidor, int $idUsuario): array {
        $juego = $this->repositorioServidor->obtenerJuegoServidor($idUsuario, $idServidor);

        if (!$juego) {
            throw new Exception('Servidor no encontrado o no autorizado.', 404);
        }

        [$loader, $tipo] = $this->detectarLoader((string) ($juego['nombre_variacion'] ?? ''));

        $mods = array_map(function (array $mod): array {
            return [
                'mod_id' => (string) $mod['mod_id'],
                'nombre_archivo' => (string) ($mod['nombre_archivo'] ?? ''),
                'version_id' => (string) $mod['version_id'],
                'version_numero' => $mod['version_numero'] !== null
                    ? (string) $mod['version_numero']
                    : null,
                'tipo' => $mod['tipo'] === 'PLUGIN' ? 'PLUGIN' : 'MOD',
            ];
        }, $juego['mods'] ?? []);

        return [
            'servidor' => [
                'nombre_variacion' => $juego['nombre_variacion'] ?? null,
                'version_juego' => $juego['version_juego'] ?? null,
                'loader' => $loader,
                'tipo' => $tipo,
            ],
            'mods' => array_values($mods),
        ];
    }

    public function desinstalarMod(string $idServidor, int $idUsuario, string $modId): array {
        $logger = ServicioLogger::obtenerLogger();

        $complemento = $this->repositorioServidor->obtenerComplemento($idServidor, $idUsuario, $modId);

        if (!$complemento) {
            throw new Exception('El mod no está instalado en este servidor.', 404);
        }

        $nombreArchivo = (string) ($complemento['nombre_archivo'] ?? '');

        if ($nombreArchivo !== '' && !$this->eliminarArchivoMod($idServidor, $idUsuario, $nombreArchivo)) {
            throw new Exception('No se pudo eliminar el archivo del mod en el servidor.', 400);
        }

        $this->repositorioServidor->eliminarComplemento($idServidor, $idUsuario, $modId);

        $logger->info('Mod desinstalado', [
            'server_id' => $idServidor,
            'user_id' => $idUsuario,
            'mod_id' => $modId,
            'archivo' => $nombreArchivo
        ]);

        return [
            'success' => true,
            'message' => 'Mod desinstalado correctamente.'
        ];
    }

    public function actualizarMod(
        string $idServidor,
        int $idUsuario,
        string $modId,
        string $modUrl,
        string $nombreArchivo,
        string $versionId,
        ?string $versionNumero = null,
        string $tipo = 'MOD'
    ): array {
        $logger = ServicioLogger::obtenerLogger();

        $complemento = $this->repositorioServidor->obtenerComplemento($idServidor, $idUsuario, $modId);

        if (!$complemento) {
            throw new Exception('El mod no está instalado en este servidor.', 404);
        }

        $nombreArchivo = basename(str_replace('\\', '/', $nombreArchivo));

        if ($nombreArchivo === '') {
            throw new Exception('El nombre del archivo del mod no es válido.', 400);
        }

        $nombreViejo = (string) ($complemento['nombre_archivo'] ?? '');
        $clientKey = $this->repositorioUsuario->obtenerClientKey($idUsuario);
        $nombreTemporal = $nombreArchivo . '.nuevo-' . bin2hex(random_bytes(4));

        $subida = $this->subirArchivoMod($idServidor, $clientKey, $modUrl, $nombreTemporal);

        if (!($subida['success'] ?? false)) {
            throw new Exception($this->mensajeErrorSubida($subida), 400);
        }

        if ($nombreViejo !== '' && !$this->eliminarArchivoMod($idServidor, $idUsuario, $nombreViejo)) {
            $this->eliminarArchivoModSilencioso($idServidor, $clientKey, $nombreTemporal);

            throw new Exception('No se pudo reemplazar el archivo anterior del mod.', 400);
        }

        try {
            $this->pterodactylCliente->renombrarArcihvo(
                $idServidor,
                $clientKey,
                '/mods',
                $nombreTemporal,
                $nombreArchivo
            );
        } catch (Throwable $exception) {
            $this->eliminarArchivoModSilencioso($idServidor, $clientKey, $nombreTemporal);

            throw new Exception(
                'No se pudo renombrar el archivo nuevo del mod: ' . $exception->getMessage(),
                400
            );
        }

        try {
            $this->repositorioServidor->guardarComplemento(
                $idServidor,
                $idUsuario,
                $modId,
                $nombreArchivo,
                $versionId,
                $versionNumero,
                $tipo
            );
        } catch (Throwable $exception) {
            $logger->error('Mod actualizado en disco pero no en la base', [
                'server_id' => $idServidor,
                'user_id' => $idUsuario,
                'mod_id' => $modId,
                'error' => $exception->getMessage()
            ]);

            throw new Exception('El mod se actualizó en el servidor pero no se pudo registrar en la base de datos.');
        }

        $logger->info('Mod actualizado', [
            'server_id' => $idServidor,
            'user_id' => $idUsuario,
            'mod_id' => $modId,
            'version_id' => $versionId,
            'archivo_anterior' => $nombreViejo,
            'archivo_nuevo' => $nombreArchivo
        ]);

        return [
            'success' => true,
            'message' => 'Mod actualizado correctamente.'
        ];
    }

    private function detectarLoader(string $nombreVariacion): array {
        $nombre = strtolower(trim($nombreVariacion));

        if ($nombre === '') {
            return [null, null];
        }

        if (str_contains($nombre, 'fabric')) {
            return ['fabric', 'MOD'];
        }

        if (str_contains($nombre, 'neoforge')) {
            return ['neoforge', 'MOD'];
        }

        if (str_contains($nombre, 'forge')) {
            return ['forge', 'MOD'];
        }

        if (str_contains($nombre, 'quilt')) {
            return ['quilt', 'MOD'];
        }

        foreach (['paper', 'purpur', 'spigot', 'bukkit', 'bungeecord', 'velocity', 'sponge'] as $loader) {
            if (str_contains($nombre, $loader)) {
                return [$loader, 'PLUGIN'];
            }
        }

        return [null, null];
    }

    private function existeArchivoMod(string $idServidor, int $idUsuario, string $nombreArchivo): bool {
        $clientKey = $this->repositorioUsuario->obtenerClientKey($idUsuario);
        $listado = $this->pterodactylCliente->obtenerDirectorios($idServidor, '/mods', $clientKey);

        if (!is_array($listado) || !isset($listado['data']) || !is_array($listado['data'])) {
            if (is_array($listado) && isset($listado['errors'])) {
                return false;
            }

            throw new Exception('No se pudo consultar la carpeta de mods del servidor.');
        }

        foreach ($listado['data'] as $archivo) {
            $atributos = $archivo['attributes'] ?? [];

            if (($atributos['is_file'] ?? false) && ($atributos['name'] ?? null) === $nombreArchivo) {
                return true;
            }
        }

        return false;
    }

    private function eliminarArchivoMod(string $idServidor, int $idUsuario, string $nombreArchivo): bool {
        if ($nombreArchivo === '') {
            return true;
        }

        if (!$this->existeArchivoMod($idServidor, $idUsuario, $nombreArchivo)) {
            return true;
        }

        $clientKey = $this->repositorioUsuario->obtenerClientKey($idUsuario);
        $this->pterodactylCliente->eliminarArchivos($idServidor, $clientKey, '/mods', [$nombreArchivo]);

        return !$this->existeArchivoMod($idServidor, $idUsuario, $nombreArchivo);
    }

    private function eliminarArchivoModSilencioso(string $idServidor, string $clientKey, string $nombreArchivo): void {
        try {
            $this->pterodactylCliente->eliminarArchivos($idServidor, $clientKey, '/mods', [$nombreArchivo]);
        } catch (Throwable $exception) {
            ServicioLogger::obtenerLogger()->warning('No se pudo limpiar el archivo temporal del mod', [
                'server_id' => $idServidor,
                'archivo' => $nombreArchivo,
                'error' => $exception->getMessage()
            ]);
        }
    }

    private function subirArchivoMod(string $idServidor, string $clientKey, string $modUrl, string $nombreArchivo): array {
        $resultado = $this->pterodactylCliente->subirArchivoDesdeUrl(
            $idServidor,
            $modUrl,
            '/mods',
            $clientKey,
            $nombreArchivo
        );

        return is_array($resultado)
            ? $resultado
            : ['success' => false, 'error' => 'Respuesta inválida del servidor.'];
    }

    private function mensajeErrorSubida($resultado): string {
        if (is_array($resultado)) {
            $detalle = $resultado['errors'][0]['detail'] ?? null;

            if ($detalle) {
                return (string) $detalle;
            }

            if (!empty($resultado['error'])) {
                return (string) $resultado['error'];
            }
        }

        return 'No se pudo descargar el archivo del mod al servidor.';
    }

    public function modificarArchivo(string $idServidorPterodactyl, int $idUsuario, string $ruta, string $nombre, string $contenido = "") {
        $clientKey = $this->repositorioUsuario->obtenerClientKey($idUsuario);

        $rutaCompleta = $this->unirRuta($ruta, $nombre);

        $this->pterodactylCliente->escribirArchivo($idServidorPterodactyl, $clientKey, $rutaCompleta, $contenido);
    }

    public function descargarArchivo(string $idServidorPterodactyl, int $idUsuario, string $ruta, string $nombre, string $contenido = "") {
        $clientKey = $this->repositorioUsuario->obtenerClientKey($idUsuario);

        $rutaCompleta = $this->unirRuta($ruta, $nombre);

        return $this->pterodactylCliente->descargarArchivo($idServidorPterodactyl, $clientKey, $rutaCompleta);
    }

    public function subirArchivo(string $idServidorPterodactyl, int $idUsuario, string $ruta, string $rutaTemporal, string $nombreArchivo) {
        $clientKey = $this->repositorioUsuario->obtenerClientKey($idUsuario);

        $resultado = $this->pterodactylCliente->subirArchivo(
            $idServidorPterodactyl,
            $ruta,
            $rutaTemporal,
            $clientKey,
            $nombreArchivo
        );

        if (!($resultado['success'] ?? false)) {
            throw new Exception($resultado['error'] ?? 'Error desconocido al subir el archivo.');
        }

        return $resultado;
    }

    public function renombrarArchivo(string $idServidorPterodactyl, int $idUsuario, string $ruta, string $nombreViejo, string $nombreNuevo) {
        $clientKey = $this->repositorioUsuario->obtenerClientKey($idUsuario);

        $this->pterodactylCliente->renombrarArcihvo($idServidorPterodactyl, $clientKey, $ruta, $nombreViejo, $nombreNuevo);
    }

    public function moverArchivo(string $idServidorPterodactyl, int $idUsuario, string $ruta, string $nombre, string $destino) {
        $clientKey = $this->repositorioUsuario->obtenerClientKey($idUsuario);

        $directorioDestino = str_starts_with($destino, '/')
            ? $destino
            : $this->unirRuta($ruta, $destino);

        $rutaOrigen = $this->unirRuta($ruta, $nombre);
        $rutaDestino = $this->unirRuta($directorioDestino, $nombre);

        if ($rutaOrigen === $rutaDestino) {
            return;
        }

        $this->pterodactylCliente->renombrarArcihvo($idServidorPterodactyl, $clientKey, '/', $rutaOrigen, $rutaDestino);
    }

    private function unirRuta(string $directorio, string $nombre): string {
        $directorio = '/' . trim(str_replace('\\', '/', $directorio), '/');
        $nombre = ltrim(str_replace('\\', '/', $nombre), '/');

        if ($directorio === '/') {
            return '/' . $nombre;
        }

        return $directorio . '/' . $nombre;
    }
}
