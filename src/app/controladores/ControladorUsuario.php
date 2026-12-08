<?php

require_once APP_ROOT . 'controladores/Controlador.php';
require_once APP_ROOT . 'utils/Validar.php';

class ControladorUsuario extends Controlador {
    private ServicioUsuario $servicioUsuario;

    public function __construct(ServicioUsuario $servicioUsuario) {
        $this->servicioUsuario = $servicioUsuario;
    }

    public function mostrarLogin($datos = []) {
        $this->renderizar('paginas/inicioSesion', $datos);
    }

    public function mostrarRegristro() {
        $this->renderizar('paginas/registroUsuario');
    }

    public function mostrarServidor(int $idServidor) {
        $this->requiereLogin();

        $this->renderizar('/paginas/servidor', [
            'id_servidor' => $idServidor
        ]);
    }

    public function registrarUsuario() {
        $logger = ServicioLogger::obtenerLogger();

        $email = $_POST['email'];
        $contrasena = $_POST['contrasena'];
        $confirmarContrasena = $_POST['confirmarContrasena'];
        $pais = $_POST['pais'];

        // se usa parte del email como nombre para agilizar registro
        $nombre = trim($_POST['nombre'] ?? '');
        if ($nombre === '') {
            $nombre = explode('@', $email)[0];
        }

        if (!Validar::mail($email) || !Validar::contrasena($contrasena)) {
            $this->mostrarRegristro();
            $logger->error("Controlador: Datos invalidos");
            return;
        }

        if ($contrasena !== $confirmarContrasena) {
            $this->mostrarRegristro();
            $logger->error("Controlador: Las contrasenas no coinciden");
            return;
        }

        $usuario = $this->servicioUsuario->crearUsuario(
            $nombre,
            $email,
            $contrasena,
            $pais
        );

        if (!$usuario) {
            $this->mostrarRegristro();
            $logger->error("Controlador: hubo un error al crear el usuario");
            return;
        }

        $_SESSION['usuario'] = [
            'id' => $usuario->obtenerId(),
            'nombre' => $usuario->obtenerNombre(),
            'email' => $usuario->obtenerEmail(),
            'rol' => $usuario->obtenerRol()->value
        ];

        $this->redirigir('/servidores');
    }

    public function iniciarSesion() {
        $logger = ServicioLogger::obtenerLogger();

        $email = $_POST['email'];
        $contrasena = $_POST['contrasena'];

        if (!Validar::mail($email) || !Validar::contrasena($contrasena)) {
            $this->mostrarLogin([
                'error' => 'Datos inválidos'
            ]);
            return;
        }

        $datosUsuario = $this->servicioUsuario->autenticarUsuario(
            $email,
            $contrasena
        );

        if (is_null($datosUsuario)) {
            $this->mostrarLogin([
                'error' => 'No se pudo autenticar'
            ]);
            $logger->error("No se encontro el usuario en bd.");
            return;
        }

        $_SESSION['usuario'] = [
            'id' => $datosUsuario['id_usuario'],
            'nombre' => $datosUsuario['nombre'],
            'email' => $datosUsuario['email'],
            'rol' => $datosUsuario['rol']
        ];

        unset($_POST);

        $this->redirigir('/servidores');
    }

    public function cerrarSesion() {
        $this->requiereLogin();

        session_unset();
        session_destroy();

        $this->redirigir('/');
    }

    public function mostrarCuenta(string $tabActual, $datos = []) {
        $this->requiereLogin();

        $tabsValidos = ['perfil', 'facturacion', 'tickets'];
        $tabActual = in_array($tabActual, $tabsValidos, true) ? $tabActual : 'perfil';

        $idUsuario = $_SESSION['usuario']['id'];

        $usuario = $this->servicioUsuario->obtenerUsuario($idUsuario);

        if (!$usuario) {
            $datos['error'] = 'No se pudo obtener la información del usuario.';
        }

        $datos['usuario'] = $usuario;

        $suscripcion = null;
        $facturas = [];
        $planes = [];

        if ($tabActual === 'facturacion') {
            $suscripcion = $this->servicioUsuario->obtenerPlanActivo($idUsuario);
            $facturas = $this->servicioUsuario->obtenerPagosUsuario($idUsuario);
            $planes = $this->servicioUsuario->obtenerPlanes();
        }

        $this->renderizar('paginas/cuenta/cuenta', [
          'tabActual' => $tabActual,
          'datos' => $datos,
          'suscripcion' => $suscripcion,
          'facturas' => $facturas,
          'planes' => $planes
        ]);
    }

    public function comprarPlan(): void {
        header('Content-Type: application/json');

        if (!isset($_SESSION['usuario'])) {
            http_response_code(401);
            echo json_encode([
                'success' => false,
                'error' => 'Iniciá sesión para contratar un plan.'
            ], JSON_UNESCAPED_UNICODE);
            return;
        }

        $idPlan = $_POST['id_plan'] ?? 0;

        if ($idPlan <= 0) {
            http_response_code(400);
            echo json_encode([
                'success' => false,
                'error' => 'El plan seleccionado no es válido.'
            ], JSON_UNESCAPED_UNICODE);
            return;
        }

        $periodo = $_POST['periodo'] ?? 'mensual';

        $resultado = $this->servicioUsuario->asignarPlan(
            $_SESSION['usuario']['id'],
            $idPlan,
            $periodo
        );

        http_response_code(($resultado['success'] ?? false) ? 200 : 400);
        echo json_encode($resultado, JSON_UNESCAPED_UNICODE);
    }

    public function cancelarPlan(): void {
        header('Content-Type: application/json');

        if (!isset($_SESSION['usuario'])) {
            http_response_code(401);
            echo json_encode([
                'success' => false,
                'error' => 'Iniciá sesión para cancelar el plan.'
            ], JSON_UNESCAPED_UNICODE);
            return;
        }

        $resultado = $this->servicioUsuario->cancelarPlan((int) $_SESSION['usuario']['id']);

        http_response_code(($resultado['success'] ?? false) ? 200 : 400);
        echo json_encode($resultado, JSON_UNESCAPED_UNICODE);
    }

    public function actualizarPerfil() {
        $this->requiereLogin();

        $idUsuario = $_SESSION['usuario']['id'];

        $nombre = trim($_POST['nombre'] ?? '');
        $email = trim($_POST['email'] ?? '');
        $pais = trim($_POST['pais'] ?? '');

        if (
            empty($nombre) ||

            empty($pais)
        ) {
            $_SESSION['mensaje'] = "Completa los campos correctamente.";
            $this->redirigir('/cuenta/perfil');
            return;
        }

        $resultado = $this->servicioUsuario->modificarUsuario($idUsuario, $nombre, $pais);

        if (is_null($resultado) || !$resultado) {
            $_SESSION['mensaje'] = "No se pudo actualizar el perfil.";
            $this->redirigir('/cuenta/perfil');
            return;
        }

        $_SESSION['usuario']['nombre'] = $nombre;
        // $_SESSION['usuario']['email'] = $email;

        $_SESSION['mensaje'] = "Perfil actualizado correctamente.";
        $this->redirigir('/cuenta/perfil');
    }

    public function recuperarContrasena() {
        return true;
    }
}
?>
