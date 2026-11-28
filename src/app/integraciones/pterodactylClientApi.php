<?php

class pterodactylClientApi {
    private function request(string $endpoint, string $clientKey, string $method = 'GET', $data = null, array $headers = [], string $contentType = 'text/plain') {
        $baseUrl = env('PTERODACTYL_APP_URL');

        $logger = ServicioLogger::obtenerLogger();

        $logger->info('Request iniciado', [
            'method' => $method,
            'url' => "{$baseUrl}/api/client{$endpoint}",
            'content_type' => $contentType
        ]);

        $curl = curl_init("{$baseUrl}/api/client{$endpoint}");

        $defaultHeaders = [
            "Authorization: Bearer $clientKey",
            "Accept: Application/vnd.pterodactyl.v1+json",
            "Content-Type: $contentType"
        ];

        $finalHeaders = array_merge($defaultHeaders, $headers);

        curl_setopt($curl, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($curl, CURLOPT_HTTPHEADER, $finalHeaders);
        curl_setopt($curl, CURLOPT_TIMEOUT, 30);

        if ($method === 'POST') {
            curl_setopt($curl, CURLOPT_POST, true);
        } elseif ($method === 'PUT') {
            curl_setopt($curl, CURLOPT_CUSTOMREQUEST, 'PUT');
        }

        if ($data !== null && in_array($method, ['POST', 'PUT', 'PATCH'])) {
            curl_setopt($curl, CURLOPT_POSTFIELDS, $data);
        }

        $response = curl_exec($curl);
        $httpCode = curl_getinfo($curl, CURLINFO_HTTP_CODE);
        $error = curl_error($curl);
        curl_close($curl);

        $logger->debug('Response recibida', [
            'http_code' => $httpCode,
            'curl_error' => $error,
            'body_length' => strlen($response)
        ]);

        if ($httpCode >= 400) {
            $logger->error('Request falló', [
                'http_code' => $httpCode,
                'endpoint' => $endpoint,
                'response' => substr($response, 0, 500)
            ]);
        }

        return $response;
    }

    public function obtenerLogs(string $serverId, string $clientKey) {
        $pathArchivo = '/logs/latest.log';
        $url = "/servers/{$serverId}/files/contents?" . http_build_query(['file' => $pathArchivo]);
        return $this->request($url, $clientKey);
    }

    public function obtenerRecursosServidor(string $id, string $clientKey) {
        $respuesta = $this->request('/servers/' . $id . '/resources', $clientKey);
        $datos = json_decode($respuesta, true);

        // Mientras el servidor se esta instalando wings puede no devolver
        // recursos todavia. Se usan valores neutros para no romper la vista.
        if (!is_array($datos) || !isset($datos['attributes'])) {
            return [
                'attributes' => [
                    'current_state' => 'installing',
                    'resources' => [
                        'cpu_absolute' => 0,
                        'memory_bytes' => 0,
                        'disk_bytes' => 0,
                        'uptime' => 0,
                    ],
                ],
            ];
        }

        return $datos;
    }

    public function obtenerServidores(string $clientKey) {
        $respuesta = json_decode($this->request('/', $clientKey), true);

        return array_map(function($servidor) use ($clientKey) {
        $recursos = $this->obtenerRecursosServidor($servidor['attributes']['identifier'], $clientKey);
        $recursosAttr = $recursos['attributes'] ?? [];
        $resources = $recursosAttr['resources'] ?? [];
        $limites = $servidor['attributes']['limits'] ?? [];

        return [
            'identifier' => $servidor['attributes']['identifier'],
            'nombre' => $servidor['attributes']['name'],
            'ip' => $servidor['attributes']['relationships']['allocations']['data'][0]['attributes']['ip'],
            'puerto' => $servidor['attributes']['relationships']['allocations']['data'][0]['attributes']['port'],
            'estado' => $recursosAttr['current_state'] ?? 'offline',
            'instalando' => (bool) ($servidor['attributes']['is_installing'] ?? false),
            'numeroJugadores' => 0,
            'maximoNumeroJugadores' => 20,
            'usoCpu' => $resources['cpu_absolute'] ?? 0,
            'maximoUsoCpu' => $limites['cpu'] ?? 0,
            'usoRam' => $resources['memory_bytes'] ?? 0,
            'maximoUsoRam' => $limites['memory'] ?? 0,
            'usoDisco' => $resources['disk_bytes'] ?? 0,
            'maximoUsoDisco' => $limites['disk'] ?? 0,
        ];
    }, $respuesta['data']);
    }

    public function obtenerServidor(string $id, string $clientKey) {
        $servidor = json_decode($this->request('/servers/' . $id, $clientKey), true);
        $recursos = $this->obtenerRecursosServidor($id, $clientKey);
        $ultimoLog = $this->obtenerLogs($id, $clientKey);

        $recursosAttr = $recursos['attributes'] ?? [];
        $resources = $recursosAttr['resources'] ?? [];
        $limites = $servidor['attributes']['limits'] ?? [];

        return [
            'identifier' => $servidor['attributes']['identifier'],
            'nombre' => $servidor['attributes']['name'],
            'ip' => $servidor['attributes']['relationships']['allocations']['data'][0]['attributes']['ip'],
            'puerto' => $servidor['attributes']['relationships']['allocations']['data'][0]['attributes']['port'],
            'estado' => $recursosAttr['current_state'] ?? 'offline',
            'instalando' => (bool) ($servidor['attributes']['is_installing'] ?? false),
            'numeroJugadores' => 0,
            'maximoNumeroJugadores' => 20,
            'usoCpu' => $resources['cpu_absolute'] ?? 0,
            'maximoUsoCpu' => $limites['cpu'] ?? 0,
            'usoRam' => $resources['memory_bytes'] ?? 0,
            'maximoUsoRam' => $limites['memory'] ?? 0,
            'usoDisco' => $resources['disk_bytes'] ?? 0,
            'maximoUsoDisco' => $limites['disk'] ?? 0,
            'upTime' => $resources['uptime'] ?? 0,
            'ultimoLog' => $ultimoLog,
        ];
    }

    public function obtenerWebSocket(string $id, string $clientKey) {
        $resultado = $this->request('/servers/'. $id . '/websocket', $clientKey);

        return json_decode($resultado, true);
    }

    // Devuelve una lista de los archivos y directorios que hay en la ruta especificada
    public function obtenerDirectorios(string $idServidor, string $rutaDirectorio, string $clientKey) {
        $url = "/servers/{$idServidor}/files/list?" . http_build_query(['directory' => $rutaDirectorio]);

        $respuesta = $this->request($url, $clientKey);

        return json_decode($respuesta, true);
    }

    // Devuelve el contenido del archivo en la ruta especificada
    public function leerArchivo(string $idServidor, string $rutaArchivo, string $clientKey) {
        $url = "/servers/{$idServidor}/files/contents?" . http_build_query(['file' => $rutaArchivo]);

        return $this->request($url, $clientKey);
    }

    // @param string[] $archivos
    public function eliminarArchivos(string $idServidor, string $clientKey, string $path, array $archivos): void {
        $url = "/servers/{$idServidor}/files/delete";
        $datos = [
            "root" => $path,
            "files" => $archivos,
        ];

        $body = json_encode($datos);

        $this->request($url, $clientKey, 'POST', $body, [], 'application/json');
    }

    // Modifica un archivo existente o crea uno nuevo si no existe
    public function escribirArchivo(string $idServidor, string $clientKey, string $rutaArchivo, string $contenido = "") {
        $url = "/servers/{$idServidor}/files/write?" . http_build_query(['file' => $rutaArchivo]);

        $response = $this->request($url, $clientKey, 'POST', $contenido);
        return json_decode($response, true);
    }

    public function descargarArchivo(string $idServidor, string $clientKey, string $rutaArchivo) {
        $url = "/servers/{$idServidor}/files/download?" . http_build_query(['file' => $rutaArchivo]);

        $response = $this->request($url, $clientKey);
        $data = json_decode($response, true);
        return $data['attributes']['url'] ?? null;
    }

    public function crearDirectorio(string $idServidor, string $clientKey, string $ruta, string $nombre) {
        $url = "/servers/{$idServidor}/files/create-folder";
        $datos = [
            "root" => $ruta,
            "name" => $nombre,
        ];

        $body = json_encode($datos);

        $this->request($url, $clientKey, 'POST', $body, [], 'application/json');
    }

    public function subirArchivo(string $idServidor, string $rutaDirectorio, string $rutaArchivo, string $clientKey, ?string $nombreArchivo = null) {
        $url = "/servers/{$idServidor}/files/upload?" . http_build_query(['directory' => $rutaDirectorio]);

        $respuesta = json_decode($this->request($url, $clientKey), true);
        $urlFirmada = $respuesta['attributes']['url'] ?? null;

        if (!$urlFirmada) {
            return [
                'success' => false,
                'error' => 'No se pudo obtener la URL firmada para subir el archivo.',
            ];
        }

        $nombre = $nombreArchivo ?? basename($rutaArchivo);
        $tipoMime = function_exists('mime_content_type')
            ? (mime_content_type($rutaArchivo) ?: 'application/octet-stream')
            : 'application/octet-stream';

        $curl = curl_init($urlFirmada);
        curl_setopt($curl, CURLOPT_POST, true);
        curl_setopt($curl, CURLOPT_POSTFIELDS, [
            'files' => new CURLFile($rutaArchivo, $tipoMime, $nombre),
        ]);
        curl_setopt($curl, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($curl, CURLOPT_TIMEOUT, 60);

        $uploadResponse = curl_exec($curl);
        $httpCode = curl_getinfo($curl, CURLINFO_HTTP_CODE);
        $curlError = curl_error($curl);

        curl_close($curl);

        if ($uploadResponse === false) {
            return [
                'success' => false,
                'httpCode' => $httpCode,
                'error' => $curlError ?: 'Error de conexión al subir el archivo.',
            ];
        }

        $exito = $httpCode >= 200 && $httpCode < 300;

        return [
            'success' => $exito,
            'httpCode' => $httpCode,
            'error' => $exito ? null : 'El servidor rechazó la subida (HTTP ' . $httpCode . ').',
            'response' => json_decode($uploadResponse, true) ?? $uploadResponse,
        ];
    }

    public function subirArchivoDesdeUrl(string $idServidor, string $urlArchivo, string $rutaDirectorio, string $clientKey, ?string $nombreArchivo = null) {
        $logger = ServicioLogger::obtenerLogger();

        $endpoint = "/servers/{$idServidor}/files/pull";

        $payload = [
            'url' => $urlArchivo,
            'directory' => $rutaDirectorio,
        ];

        if ($nombreArchivo !== null) {
            $payload['filename'] = $nombreArchivo;
        }

        $response = $this->request($endpoint, $clientKey, 'POST', json_encode($payload), [], 'application/json');

        if (empty($response)) {
            $logger->info('Archivo subido correctamente', [
                'server_id' => $idServidor,
                'directory' => $rutaDirectorio
            ]);
            return ['success' => true, 'message' => 'Archivo descargado correctamente'];
        }

        $decoded = json_decode($response, true);

        if (json_last_error() !== JSON_ERROR_NONE) {
            $logger->error('Respuesta inválida al subir archivo', [
                'server_id' => $idServidor,
                'error' => json_last_error_msg()
            ]);
            return ['success' => false, 'error' => 'Respuesta inválida del servidor', 'raw' => $response];
        }

        return $decoded;
    }

    public function renombrarArcihvo(string $idServidor, string $clientKey, string $ruta, string $nombreViejo, string $nombreNuevo) {
      $url = "/servers/{$idServidor}/files/rename";

      $datos = [
        'root' => $ruta,
        'files' => [
            [
                'from' => $nombreViejo,
                'to' => $nombreNuevo,
            ]
        ]
      ];

      $body = json_encode($datos);

      $respuesta = $this->request($url, $clientKey, 'PUT', $body, [], 'application/json');
      $datosRespuesta = json_decode((string) $respuesta, true);

      if (isset($datosRespuesta['errors'])) {
        $detalle = $datosRespuesta['errors'][0]['detail'] ?? 'No se pudo renombrar o mover el archivo.';
        throw new Exception($detalle);
      }
    }
}
