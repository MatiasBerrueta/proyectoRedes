<?php

class pterodactylAppApi {
    private int $ultimoCodigoHttp = 0;

    public function __construct() {
    }

    private function request($endpoint, $data, $metodo) {
        $baseUrl = env('PTERODACTYL_APP_URL');
        $appApiKey  = env('PTERODACTYL_APP_API_KEY');

        if ($appApiKey === '') {
            throw new RuntimeException('Falta PTERODACTYL_APP_API_KEY en el .env');
        }

        $logger = ServicioLogger::obtenerLogger();

        $logger->info('App API Request', [
            'method' => $metodo,
            'endpoint' => $endpoint
        ]);

        $curl = curl_init("{$baseUrl}/api/application{$endpoint}");

        curl_setopt($curl, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($curl, CURLOPT_HTTPHEADER, [
            "Authorization: Bearer {$appApiKey}",
            "Accept: Application/vnd.pterodactyl.v1+json",
            'Content-Type: application/json'
        ]);

        if ($metodo === 'POST') {
            curl_setopt($curl, CURLOPT_POST, true);
            if (!empty($data)) {
                curl_setopt($curl, CURLOPT_POSTFIELDS, json_encode($data));
            }
        } elseif ($metodo === 'GET') {
            curl_setopt($curl, CURLOPT_HTTPGET, true);
        } elseif ($metodo === 'DELETE') {
            curl_setopt($curl, CURLOPT_CUSTOMREQUEST, 'DELETE');
        }

        $response = curl_exec($curl);
        $httpCode = curl_getinfo($curl, CURLINFO_HTTP_CODE);
        curl_close($curl);

        $this->ultimoCodigoHttp = (int) $httpCode;

        $logger->debug('App API Response', [
            'http_code' => $httpCode,
            'endpoint' => $endpoint
        ]);

        return json_decode($response, true);
    }

    // Obtiene la metadata estatica de un egg (imagen, comando de arranque y
    // variables por defecto). Se guarda en VARIACION_JUEGO para no consultarla
    // en cada creacion de servidor.
    public function obtenerMetadataEgg(int $nestId, int $eggId): ?array {
        $egg = $this->request("/nests/$nestId/eggs/$eggId?include=variables", [], 'GET');
        $attr = $egg['attributes'] ?? null;

        if (!$attr || !isset($attr['docker_image'], $attr['startup'])) {
            return null;
        }

        $environment = [];
        foreach ($attr['relationships']['variables']['data'] ?? [] as $var) {
            $variable = $var['attributes'] ?? [];

            if (!empty($variable['env_variable'])) {
                $environment[$variable['env_variable']] = $variable['default_value'] ?? '';
            }
        }

        return [
            'docker_image' => (string) $attr['docker_image'],
            'startup' => (string) $attr['startup'],
            'environment' => $environment,
        ];
    }

    public function crearServidor(
        string $nombre,
        int $idUsuarioPterodactyl,
        int $eggId,
        string $dockerImage,
        string $startup,
        array $environment,
        array $limites,
        int $allocationId
    ) {
        // name: Nombre del servidor (solo visual)
        // user: ID del usuario en Pterodactyl (propietario del servidor)
        // egg: Tipo de servidor (define instalación y comportamiento, en algunos casos es el juego, en otros el motor)

        // docker_image: Imagen Docker usada para ejecutar el servidor
        // startup: Comando de arranque del servidor
        // environment: Variables del entorno (VERSION, puertos, etc.)

        // memory: RAM máxima en MB
        // swap: Si la memoria RAM se llena, se usa memoria extra en disco (lenta). 0 = desactivado
        // disk: Espacio máximo en disco (MB)
        // io: Prioridad de I/O (lectura/escritura en disco). 500-1000 normal
        // cpu: Límite de CPU (0 = sin limites, 50 = medio core, 100 = 1 core, 200 = 2 cores, etc.)
        // oom_disabled: false = OOM activo (mata proceso si se queda sin RAM)

        // databases: Cantidad máxima de bases de datos
        // allocations: Cantidad de puertos/asignaciones adicionales
        // backups: Cantidad máxima de backups

        // default (allocation): Puerto/IP principal asignado al servidor
        $serverData = [
            'name' => $nombre,
            'user' => $idUsuarioPterodactyl,
            'egg' => $eggId,
            'docker_image' => $dockerImage,
            'startup' => $startup,
            'environment' => $environment,
            'limits' => [
                'memory' => $limites['ram'],
                'swap' => 0,
                'disk' => $limites['disco'],
                'io' => $limites['io'],
                'cpu' => $limites['cpu'],
                'oom_disabled' => false
            ],
            'feature_limits' => [
                'databases' => 0,
                'allocations' => 1,
                'backups' => 5
            ],
            'allocation' => [
                'default' => $allocationId
            ]
        ];

        return $this->request("/servers", $serverData, 'POST');
    }

    private function crearClientApiKey(int $idNumericoUsuario): ?string {
        $respuesta = $this->request("/users/$idNumericoUsuario/api-keys", [
            'description' => 'Generada automaticamente',
            'allowed_ips' => [],
        ], 'POST');

        $identifier = $respuesta['attributes']['identifier'] ?? null;
        $secretToken = $respuesta['meta']['secret_token'] ?? null;

        if (!$identifier || !$secretToken) {
            ServicioLogger::obtenerLogger()->error('No se pudo generar la client key en Pterodactyl', [
                'pterodactyl_user_id' => $idNumericoUsuario,
                'http_code' => $this->ultimoCodigoHttp,
            ]);
            return null;
        }

        // La key que usa el Client API es el identifier seguido del secret token.
        return $identifier . $secretToken;
    }

    // Genera una client key real para un usuario ya existente en Pterodactyl.
    public function crearClientKeyParaUsuario(int $idUsuarioPterodactyl): ?string {
        return $this->crearClientApiKey($idUsuarioPterodactyl);
    }

    // Esta funcion genera un username apartir de email, elimina y limpia simbolos basados en el regex propio de pterodactyl para usernames
    private function generarUsername(string $email): string {
        $base = mb_strtolower(explode('@', $email)[0]);
        $base = explode('+', $base)[0];
        $base = preg_replace('/[^a-z0-9_.-]/', '', $base);
        $base = trim($base, '._-');

        if (mb_strlen($base) < 3) {
            $base = 'u' . substr(hash('sha256', $email), 0, 6);
        }

        return $base;
    }

    public function crearUsuario(string $email, string $contrasena) {
        $logger = ServicioLogger::obtenerLogger();

        $userData = [
            'email' => $email,
            'username' => 'user' . substr(hash('sha256', $email), 0, 6),
            'first_name' => 'first_name',
            'last_name' => 'last_name',
            'password' => $contrasena,
        ];

        $usuarioPterodactyl = $this->request('/users', $userData, 'POST');

        if (!isset($usuarioPterodactyl['attributes'])) {
            $logger->error('Error creando usuario en Pterodactyl', [
                'email' => $email,
                'response' => $usuarioPterodactyl
            ]);
            return null;
        }

        $idUsuarioPterodactyl = (int) ($usuarioPterodactyl['attributes']['id'] ?? 0);

        if (!$idUsuarioPterodactyl) {
            $logger->error('Pterodactyl no devolvió el id numérico del usuario', [
                'email' => $email
            ]);
            return null;
        }

        $logger->info('Usuario creado correctamente', [
            'pterodactyl_user_id' => $idUsuarioPterodactyl
        ]);

        $clientKey = $this->crearClientApiKey($idUsuarioPterodactyl);

        if (!$clientKey) {
            // Sin key el usuario no puede operar: se elimina para no dejar cuentas huérfanas.
            $this->request("/users/$idUsuarioPterodactyl", [], 'DELETE');
            return null;
        }

        $logger->info('Client key generada para el usuario', [
            'pterodactyl_user_id' => $idUsuarioPterodactyl
        ]);

        return [
            'id_usuario_pterodactyl' => $idUsuarioPterodactyl,
            'client_key' => $clientKey,
        ];
    }

    public function listarServidores() {
        return $this->request('/servers', [], 'GET');
    }

    public function obtenerUltimoCodigoHttp(): int {
        return $this->ultimoCodigoHttp;
    }

    public function eliminarServidor(int $idServidor): bool {
        $this->request("/servers/$idServidor", [], 'DELETE');

        return in_array($this->ultimoCodigoHttp, [200, 204], true);
    }

    // Devuelve todos los nodos con sus atributos, recorriendo la paginacion.
    public function listarNodos(): array {
        return $this->listarPaginado('/nodes');
    }

    // Recorre un endpoint paginado de la Application API y devuelve solo los
    // atributos de cada recurso.
    private function listarPaginado(string $endpoint): array {
        $recursos = [];
        $pagina = 1;

        do {
            $separador = str_contains($endpoint, '?') ? '&' : '?';
            $respuesta = $this->request("{$endpoint}{$separador}per_page=100&page={$pagina}", [], 'GET');

            if (!is_array($respuesta)) {
                break;
            }

            foreach ($respuesta['data'] ?? [] as $recurso) {
                $recursos[] = $recurso['attributes'] ?? $recurso;
            }

            $paginacion = $respuesta['meta']['pagination'] ?? [];
            $paginaActual = $paginacion['current_page'] ?? $pagina;
            $totalPaginas = $paginacion['total_pages'] ?? 1;
            $pagina++;
        } while ($paginaActual < $totalPaginas);

        return $recursos;
    }

    // Recorre los nodos disponibles buscando una allocation (ip:puerto) libre
    // para asignarsela al servidor que se esta creando. Pide las allocations
    // pagina por pagina y corta en la primera libre.
    // Devuelve null si no hay recursos disponibles en ningun nodo.
    public function obtenerAllocacionLibre() {
        foreach ($this->listarNodos() as $nodo) {
            $nodeId = (int) ($nodo['id'] ?? 0);

            if ($nodeId <= 0) {
                continue;
            }

            $allocation = $this->obtenerPrimeraAllocacionLibre($nodeId);

            if ($allocation !== null) {
                return $allocation;
            }
        }

        return null;
    }

    private function obtenerPrimeraAllocacionLibre(int $nodeId): ?array {
        $pagina = 1;

        do {
            $respuesta = $this->request("/nodes/$nodeId/allocations?per_page=100&page=$pagina", [], 'GET');

            if (!is_array($respuesta)) {
                break;
            }

            foreach ($respuesta['data'] ?? [] as $recurso) {
                $attr = $recurso['attributes'] ?? $recurso;

                if (empty($attr['assigned'])) {
                    return [
                        'id' => $attr['id'],
                        'ip' => $attr['ip'],
                        'puerto' => $attr['port'],
                    ];
                }
            }

            $paginacion = $respuesta['meta']['pagination'] ?? [];
            $paginaActual = (int) ($paginacion['current_page'] ?? $pagina);
            $totalPaginas = (int) ($paginacion['total_pages'] ?? 1);
            $pagina++;
        } while ($paginaActual < $totalPaginas);

        return null;
    }

    public function listarNests() {
        return $this->request('/nests?include=eggs', [], 'GET');
    }

    public function listarEggs($nestId) {
        return $this->request("/nests/$nestId/eggs", [], 'GET');
    }
}
