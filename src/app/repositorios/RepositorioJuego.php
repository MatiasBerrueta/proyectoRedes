<?php

require_once APP_ROOT . 'repositorios/Repositorio.php';

class RepositorioJuego extends Repositorio {
    public function obtenerJuegos() {
        try {
            $query = "SELECT * FROM JUEGO";
            $stmt = $this->conexion->prepare($query);
            $stmt->execute();
    
            $datosPlanes = $stmt->fetchAll(PDO::FETCH_ASSOC);

            return $datosPlanes;
        } catch (PDOException $exception) {
            error_log($exception->getMessage());
            throw $exception;
        }
    }
}