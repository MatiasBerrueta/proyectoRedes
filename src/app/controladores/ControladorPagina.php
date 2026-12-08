<?php
require_once APP_ROOT . 'controladores/Controlador.php';

class ControladorPagina extends Controlador {
    private RepositorioPlan $repositorioPlan;
    private RepositorioJuego $repositorioJuego;

    public function __construct(RepositorioPlan $repositorioPlan, RepositorioJuego $repositorioJuego) {
        $this->repositorioPlan = $repositorioPlan;
        $this->repositorioJuego = $repositorioJuego;
    }

    public function mostrarPrincipal() {
        $planes = $this->repositorioPlan->obtenerPlanes();
        $planActual = $this->obtenerPlanActual();

        $this->renderizar('paginas/principal', [
            'planes' => $planes,
            'planActual' => $planActual
        ]);
        // $this->renderizar('paginas/principal');
    }

    public function mostrarPlanes() {
        $planes = $this->repositorioPlan->obtenerPlanes();
        $planActual = $this->obtenerPlanActual();

        $this->renderizar('paginas/planes', [
            'planes' => $planes,
            'planActual' => $planActual
        ]);
    }

    private function obtenerPlanActual(): ?ModeloPlan {
        if (!isset($_SESSION['usuario']['id'])) {
            return null;
        }

        return $this->repositorioPlan->obtenerPlanUsuario($_SESSION['usuario']['id']);
    }

    public function mostrarJuegos() {
        $juegos = $this->repositorioJuego->obtenerJuegos();

        $this->renderizar('paginas/juegos', ['juegos' => $juegos]);
    }
}
