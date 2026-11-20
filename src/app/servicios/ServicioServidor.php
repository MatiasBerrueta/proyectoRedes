<?php

class ServicioServidor {
    private pterodactylClientApi $pterodactylCliente;
    private RepositorioServidor $repositorioServidor;
    private RepositorioUsuario $repositorioUsuario;

    public function __construct(pterodactylClientApi $pterodactylCliente,  RepositorioServidor $repositorioServidor, RepositorioUsuario $repositorioUsuario) {
        $this->pterodactylCliente = $pterodactylCliente;
        $this->repositorioServidor = $repositorioServidor;
        $this->repositorioUsuario = $repositorioUsuario;
    }

    public function obtenerServidoresPterodactyl(int $idUsuario) {
        $clientKey = $this->repositorioUsuario->obtenerClientKey($idUsuario);
        $servidoresPterodactyl = $this->pterodactylCliente->obtenerServidores($clientKey);
        $juegos = $this->repositorioServidor->obtenerJuegosServidores($idUsuario);

        $bdPorIdentifier = array_column($juegos, null, 'identifier');

        return array_map(function($servidor) use ($bdPorIdentifier) {
            $juegos = $bdPorIdentifier[$servidor['identifier']] ?? [];
            return array_merge($servidor, $juegos);
        }, $servidoresPterodactyl);
    }

    public function obtenerServidorPterodactyl(string $idServidor, int $idUsuario) {
        $clientKey = $this->repositorioUsuario->obtenerClientKey($idUsuario);
        $servidor = $this->pterodactylCliente->obtenerServidor($idServidor, $clientKey);
        $juego = $this->repositorioServidor->obtenerJuegoServidor($idUsuario, $servidor['identifier']);

        return array_merge($servidor, $juego ?? []);
    }

    public function obtenerRecursosServidorPterodactyl(int $id, int $idUsuario) {
        $clientKey = $this->repositorioUsuario->obtenerClientKey($idUsuario);
        return $this->pterodactylCliente->obtenerRecursosServidor($id, $clientKey);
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
