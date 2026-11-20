<?php

require_once APP_ROOT . 'repositorios/Repositorio.php';

class RepositorioPlan extends Repositorio {
    public function obtenerPlanes() {
        try {
            $query = "SELECT * FROM PLAN";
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