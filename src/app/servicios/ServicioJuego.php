<?php

class ServicioJuego {
    private RepositorioUsuario $repositorio;
    private PterodactylClientApi $pterodactyl;
    private ServicioServidor $servicioServidor;

    public function __construct(RepositorioUsuario $repositorio, ServicioServidor $servicioServidor, PterodactylClientApi $pterodactyl) {
        $this->repositorio = $repositorio;
        $this->servicioServidor = $servicioServidor;
        $this->pterodactyl = $pterodactyl;
    }

    public function obtenerWebSocket(string $idServidor, int $idUsuario): array {
        $clientKey = $this->repositorio->obtenerClientKey($_SESSION['usuario']['id']);
        $websocket = $this->pterodactyl->obtenerWebSocket($idServidor, $clientKey);

        return $websocket;
    }

    public function obtenerConfiguracionJuego($game) {
        $path = APP_ROOT . "/juegos/$game.json";

        if (!file_exists($path)) {
            try {
                $path = APP_ROOT . "/juegos/default.json";
            } catch (\Exception $e) {
                throw new Exception("Configuracion de juego no encontrada.");
            }
        }

        $json = file_get_contents($path);
        return json_decode($json, true);
    }

    public function getTabs($game) {
        $config = $this->obtenerConfiguracionJuego($game);

        return $config['ui']['tabs'] ?? [];
    }

    public function obtenerDirectorios(string $servidorId, string $path, string $clientKey): array {
        $content = $this->pterodactyl->obtenerDirectorios($servidorId, $path, $clientKey);

        return $content;
    }

    public function obtenerArchivoContenido(string $servidorId, string $path, string $clientKey) {
        $contenido = $this->pterodactyl->leerArchivo($servidorId, $path, $clientKey);

        return $contenido;
    }

    public function obtenerArchivos(string $idServidorPterodactyl, string $path, int $idUsuario) {
        $clientKey = $this->repositorio->obtenerClientKey($idUsuario);
        $pathSeparado = $path !== '' ? explode('/', $path) : [];

        $basename = basename($path);
        $extension = pathinfo($path, PATHINFO_EXTENSION);

        // Un path está vacío o es la raíz '/'
        $esRaiz = empty($path) || $path === '/';

        // Consideramos archivo si tiene una extensión (ej: .txt, .js)
        // O si es un archivo oculto sin extensión clásica pero que sabemos que es archivo (ej: .env)
        $esArchivo = !empty($extension) || ($basename === '.env');

        if (!$esRaiz && $esArchivo) {
            try {
                $datos = $this->obtenerArchivoContenido($idServidorPterodactyl, $path, $clientKey);
            } catch (\Exception $e) {
                return "No se pudo leer el contenido de este archivo.";
            }
        } else {
            $datos = $this->obtenerDirectorios($idServidorPterodactyl, $path, $clientKey);
        }

        $archivos = [];
        $contenido = '';

        if (!$esArchivo) {
            $archivosRaw = $datos['data'];

            foreach ($archivosRaw as $item) {
                $attr = $item['attributes'] ?? [];

                $itemEsArchivo = !empty($attr['is_file']);
                $nombre = $attr['name'] ?? '';
                $itemPath = $path !== '' ? $path . '/' . $nombre : $nombre;
                $modificado = $attr['modified_at'] ?? null;
                $tamano = $itemEsArchivo ? (int) ($attr['size'] ?? 0) : null;

                $archivos[] = [
                    'nombre'          => $nombre,
                    'esArchivo'       => $itemEsArchivo,
                    'path'            => $itemPath,
                    'tamano'          => $tamano,
                    'tamanoTexto'     => $tamano !== null ? Formatear::formatBytes($tamano) : '-',
                    'modificado'      => $modificado,
                    'modificadoTexto' => $modificado ? Formatear::formatearFechaIso($modificado) : '',
                ];
            }
        } else {
            $contenido = is_string($datos) ? $datos : '';
        }

        $datos = [
            'path'         => $path,
            'pathSeparado' => $pathSeparado,
            'esDirectorio' => !$esArchivo,
            'archivos'     => $archivos,
            'contenido'    => $contenido,
        ];

        return $datos;
    }

    public function eliminarArchivos(string $idServidorPterodactyl, int $idUsuario, string $ruta, array $archivos) {
        $clientKey = $this->repositorio->obtenerClientKey($idUsuario);

        $this->pterodactyl->eliminarArchivos($idServidorPterodactyl, $clientKey, $ruta, $archivos);
    }

    public function crearDirectorio(string $idServidorPterodactyl, int $idUsuario, string $ruta, string $nombre) {
        $clientKey = $this->repositorio->obtenerClientKey($idUsuario);

        $this->pterodactyl->crearDirectorio($idServidorPterodactyl, $clientKey, $ruta, $nombre);
    }

    public function servidorTieneArchivo(string $idServidorPterodactyl, string $clientKey, string $ruta, string $nombre) {
        $archivos = $this->obtenerDirectorios($idServidorPterodactyl, $ruta, $clientKey);

        foreach($archivos as $archivo) {
            if($archivo['is_file'] && $archivo['name'] === $nombre) return true;
        }

        return false;
    }

    public function handleLog() {
        return [];
    }

    public function handlePterodactyl() {
        return [];
    }

    private function parseProperties($contenido) {
        $lineas = explode("\n", $contenido);
        $resultado = [];

        foreach ($lineas as $linea) {
            $linea = trim($linea);

            if ($linea === '' || str_starts_with($linea, '#')) {
                continue;
            }

            [$key, $value] = array_map('trim', explode('=', $linea, 2));
            $resultado[$key] = $value;
        }

        return $resultado;
    }

    private function mapSettings($settingsJson, $properties) {
        foreach ($settingsJson as &$setting) {
            $fileKey = $setting['fileKey'];

            $valor = $properties[$fileKey] ?? $setting['default'];

            switch ($setting['tipo']) {
                case 'checkbox':
                    $valor = filter_var($valor, FILTER_VALIDATE_BOOLEAN);
                    break;

                case 'slider':
                    $valor = (int) $valor;
                    break;

                default:
                    $valor = (string) $valor;
                    break;
            }

            $setting['valor'] = $valor;
        }

        return $settingsJson;
    }

    public function obtenerConfiguracion(string $servidorId, int $idUsuario, string $juego) {
        $gameConfig = $this->obtenerConfiguracionJuego(strtolower($juego));

        $settings = $gameConfig['ui']['settings'] ?? [];

        // Los juegos sin archivo de configuracion propio igual tienen el tab
        // "Configuracion", pero solo con los ajustes generales (nombre).
        $rutaArchivo = $gameConfig['config']['file'] ?? null;

        if (empty($rutaArchivo)) {
            return [];
        }

        $configuraciones = $this->obtenerArchivoContenido($servidorId, $rutaArchivo, $idUsuario);

        $parsed = $this->parseProperties($configuraciones);

        $result = $this->mapSettings($settings, $parsed);

        return $result;
    }

    public function obtenerDatosConsola(string $idServidorPterodactyl, int $idUsuario): array {
        $servidor = $this->servicioServidor->obtenerServidorPterodactyl($idServidorPterodactyl, $idUsuario);

        $logger = ServicioLogger::obtenerLogger();
        $logger->info("Servidor datos", $servidor);

        if (!$servidor) {
            return [];
        }

        $estadosMap = [
            "undefined" => "-",
            "running"   => "Activo",
            "starting"  => "Iniciando",
            "stopping"  => "Deteniendo",
            "offline"   => "Inactivo",
            "installing"=> "Instalando"
        ];
        $estado = $servidor['estado'] ?? 'undefined';

        $logsProcesados = [];
        if (!empty($servidor['ultimoLog'])) {
            $lineas = explode("\n", $servidor['ultimoLog']);
            foreach ($lineas as $line) {
                $line = trim($line);
                if ($line !== '') {
                    $logsProcesados[] = $this->limpiarLineaLog($line);
                }
            }
        }

        return [
            'nombre'           => $servidor['nombre'] ?? 'Servidor sin nombre',
            'juego'            => $servidor['nombre_juego'] ?? 'Juego sin nombre',
            'descripcion'      => $servidor['descripcion_juego'] ?? 'Sin descripcion',
            'nombreVariacion'  => $servidor['nombre_variacion'] ?? 'Juego sin nombre',
            'version'          => $servidor['version_juego'] ?? 'No se pudo encontrar version',
            'location'         => $servidor['ip'] ?? 'N/A',
            'estado'           => $estado,
            'estadoFormateado' => $estadosMap[$estado] ?? 'Desconocido',
            'ip'               => $servidor['ip'] ?? '0.0.0.0',
            'puerto'           => $servidor['puerto'] ?? '25565',
            'jugadores'        => $servidor['cantidadJugadores'] ?? '0',
            'maxJugadores'     => $servidor['maximoNumeroJugadores'] ?? '0',
            'uptime'           => $this->formatearMilisegundos($servidor['upTime'] ?? 0),
            'usoCpu'           => $servidor['usoCpu'] ?? 0,
            'maximoUsoCpu'     => $servidor['maximoUsoCpu'] ?? 0,
            'usoRam'           => $servidor['usoRam'] ?? 0,
            'maximoUsoRam'     => $servidor['maximoUsoRam'] ?? 0,
            'logsConsola'      => $logsProcesados,
            'actividadReciente'=> []
        ];
    }

    private function limpiarLineaLog(string $line): string {
        if (preg_match('/\[(.*?)\] \[(.*?)\/(.*?)\]: (.*)/', $line, $matches)) {
            return "[{$matches[1]} {$matches[3]}]: {$matches[4]}";
        }
        return $line;
    }

    private function formatearMilisegundos(float $milisegundos): string {
        $segundos = floor($milisegundos / 1000);
        $dias     = floor($segundos / 86400);
        $horas    = floor(($segundos % 86400) / 3600);
        $minutos  = floor(($segundos % 3600) / 60);
        $segundos = $segundos % 60;

        if ($dias > 0) return "{$dias}d {$horas}h {$minutos}m";
        if ($horas > 0) return "{$horas}h {$minutos}m";
        if ($minutos > 0) return "{$minutos}m {$segundos}s";
        return "{$segundos}s";
    }
}
