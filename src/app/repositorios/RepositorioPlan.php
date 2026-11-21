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

    // Devuelve el plan mas reciente contratado por el usuario, o null si no tiene.
    public function obtenerPlanUsuario(int $idUsuario): ?array {
        try {
            $query = "SELECT P.id_plan, P.nombre, P.costo, P.max_jugadores, P.duracion, P.ram_gb
                    FROM ASIGNA A
                    JOIN PLAN P ON A.id_plan = P.id_plan
                    WHERE A.id_usuario = :id_usuario
                    ORDER BY A.fecha_contratacion DESC
                    LIMIT 1";
            $stmt = $this->conexion->prepare($query);

            $stmt->bindParam(':id_usuario', $idUsuario, PDO::PARAM_INT);
            $stmt->execute();

            $plan = $stmt->fetch(PDO::FETCH_ASSOC);

            return $plan ?: null;
        } catch (PDOException $exception) {
            error_log($exception->getMessage());
            throw $exception;
        }
    }
}