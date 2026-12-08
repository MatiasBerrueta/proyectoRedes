<?php

class ServicioUsuario {
    private RepositorioUsuario $repositorioUsuario;
    private RepositorioPlan $repositorioPlan;
    private pterodactylAppApi $pterodactyl;

    public function __construct(RepositorioUsuario $repositorioUsuario, pterodactylAppApi $pterodactyl, RepositorioPlan $repositorioPlan) {
        $this->repositorioUsuario = $repositorioUsuario;
        $this->pterodactyl = $pterodactyl;
        $this->repositorioPlan = $repositorioPlan;
    }

    public function crearUsuario(?string $nombre, string $email, string $contrasena, ?string $pais, RolUsuario $rol = RolUsuario::CLIENTE) {
        $logger = ServicioLogger::obtenerLogger();
        $usuarioExistente = $this->repositorioUsuario->obtenerUsuarioPorEmail($email);
        if($usuarioExistente) {
            $logger->error("Error al crear usuario, el usuario email ya existe");
            return null;
        }

        $contrasenaHash = password_hash($contrasena, PASSWORD_BCRYPT);
        $nuevoUsuario = new ModeloUsuario($email, $contrasenaHash);
        if(!is_null($nombre)) $nuevoUsuario->establecerNombre($nombre);
        if(!is_null($pais)) $nuevoUsuario->establecerPais($pais);
        $nuevoUsuario->establecerRol($rol);

        $this->repositorioUsuario->iniciarTransaccion();
        try {
            $this->repositorioUsuario->insertarUsuario($nuevoUsuario);

            $datosPterodactyl = $this->pterodactyl->crearUsuario($email, $contrasena);
            if (empty($datosPterodactyl['client_key']) || empty($datosPterodactyl['id_usuario_pterodactyl'])) {
                throw new RuntimeException('Pterodactyl no devolvió credenciales');
            }

            $nuevoUsuario->establecerClientKey($datosPterodactyl['client_key']);
            $nuevoUsuario->establecerIdUsuarioPterodactyl($datosPterodactyl['id_usuario_pterodactyl']);
            $this->repositorioUsuario->actualizarUsuario($nuevoUsuario);

            $this->repositorioUsuario->confirmarTransaccion();
            return $nuevoUsuario;
        } catch (Throwable $e) {
            $this->repositorioUsuario->revertirTransaccion();
            $logger->error("Error creando usuario, se revirtió el alta", [
                'email' => $email,
                'error' => $e->getMessage(),
            ]);
            return null;
        }
    }

    public function modificarUsuario(int $idUsuario, string $nombre, string $pais) {
        $datosUsuario = $this->repositorioUsuario->obtenerUsuarioPorId($idUsuario);

        if(!$datosUsuario) {
            $logger = ServicioLogger::obtenerLogger();
            $logger->error('No se encontro el usuario a modificar');

            return false;
        }

        $usuario = ModeloUsuario::desdeArrayDB($datosUsuario);

        $usuario->establecerNombre($nombre);
        // El email es unico para los usuarios cambiarlo asi nomas puede causar errores
        // $usuario->establecerEmail($email);
        $usuario->establecerPais($pais);

        $resultado = $this->repositorioUsuario->actualizarUsuario($usuario);

        return $resultado;
    }

    public function obtenerUsuario(string $idUsuario) {
        $usuario = $this->repositorioUsuario->obtenerUsuarioPorId($idUsuario);

        $logger = ServicioLogger::obtenerLogger();
        $logger->info("Datos usuario: ", $usuario);

        return $usuario;
    }

    public function autenticarUsuario(string $email, string $contrasena) {
        $datosUsuario = $this->repositorioUsuario->obtenerUsuarioPorEmail($email);

        if(!$datosUsuario || !Validar::contrasenaHash($contrasena, $datosUsuario['contrasena'])) {
            return null;
        }

        return $datosUsuario;
    }

    // devuelve true siempre para testear mientras no hay sistema de pagos
    public function tieneSaldo(): bool {
        return true;
    }

    public function asignarPlan(int $idUsuario, int $idPlan, string $periodo = 'mensual'): array {
        $logger = ServicioLogger::obtenerLogger();
        $plan = $this->repositorioPlan->obtenerPlanPorId($idPlan);

        if (!$plan) {
            return ['success' => false, 'error' => 'El plan seleccionado no existe.'];
        }

        $planActual = $this->repositorioPlan->obtenerPlanUsuario($idUsuario);

        if ($planActual && $planActual->obtenerIdPlan() === $plan->obtenerIdPlan()) {
            return ['success' => false, 'error' => 'Ya tenés contratado ese plan. Elegí otro para continuar.'];
        }

        if (!$this->tieneSaldo()) {
            return ['success' => false, 'error' => 'No tenés saldo suficiente para contratar el plan.'];
        }

        if ($periodo === 'anual') {
            $plan->establecerCosto($plan->obtenerCosto() * 12 * 0.8);
            $plan->establecerDuracion($plan->obtenerDuracion() * 12);
        }

        $this->repositorioPlan->iniciarTransaccion();
        try {
            $this->repositorioPlan->asignarPlanUsuario($idUsuario, $plan);
            $this->repositorioPlan->registrarPagoPlan($idUsuario, $plan);
            $this->repositorioPlan->confirmarTransaccion();

            $logger->info('Plan contratado', [
                'user_id' => $idUsuario,
                'plan_id' => $idPlan,
            ]);

            return [
                'success' => true,
                'plan' => [
                    'id_plan' => $plan->obtenerIdPlan(),
                    'nombre' => $plan->obtenerNombre(),
                ],
            ];
        } catch (Throwable $exception) {
            $this->repositorioPlan->revertirTransaccion();
            $logger->error('Error al contratar plan', [
                'user_id' => $idUsuario,
                'plan_id' => $idPlan,
                'error' => $exception->getMessage(),
            ]);

            return ['success' => false, 'error' => 'No se pudo contratar el plan.'];
        }
    }

    public function cancelarPlan(int $idUsuario): array {
        $logger = ServicioLogger::obtenerLogger();
        $plan = $this->repositorioPlan->obtenerPlanUsuario($idUsuario);

        if (!$plan) {
            return ['success' => false, 'error' => 'No tenés un plan contratado.'];
        }

        try {
            $this->repositorioPlan->cancelarPlanUsuario($idUsuario);

            $logger->info('Plan cancelado', [
                'user_id' => $idUsuario,
                'plan_id' => $plan->obtenerIdPlan(),
            ]);

            return ['success' => true];
        } catch (Throwable $exception) {
            $logger->error('Error al cancelar plan', [
                'user_id' => $idUsuario,
                'plan_id' => $plan->obtenerIdPlan(),
                'error' => $exception->getMessage(),
            ]);

            return ['success' => false, 'error' => 'No se pudo cancelar el plan.'];
        }
    }

    public function obtenerPlanActivo(int $idUsuario): ?ModeloPlan {
        return $this->repositorioPlan->obtenerPlanUsuario($idUsuario);
    }

    public function obtenerPagosUsuario(int $idUsuario): array {
        return $this->repositorioUsuario->obtenerPagosUsuario($idUsuario);
    }

    public function obtenerPlanes(): array {
        return $this->repositorioPlan->obtenerPlanes();
    }
}
