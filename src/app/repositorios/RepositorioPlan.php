<?php

require_once APP_ROOT . 'repositorios/Repositorio.php';
require_once APP_ROOT . 'modelos/ModeloPlan.php';

class RepositorioPlan extends Repositorio {
    public function obtenerPlanes(): array {
        try {
            $query = "SELECT * FROM PLAN";
            $stmt = $this->conexion->prepare($query);
            $stmt->execute();
    
            $datosPlanes = $stmt->fetchAll(PDO::FETCH_ASSOC);

            $planes = [];
            foreach ($datosPlanes as $datosPlan) {
                $planes[] = ModeloPlan::desdeArrayDB($datosPlan);
            }

            return $planes;
        } catch (PDOException $exception) {
            error_log($exception->getMessage());
            throw $exception;
        }
    }

    public function obtenerPlanPorId(int $idPlan): ?ModeloPlan {
        try {
            $query = "SELECT * FROM PLAN WHERE id_plan = :id_plan";
            $stmt = $this->conexion->prepare($query);

            $stmt->bindParam(':id_plan', $idPlan, PDO::PARAM_INT);
            $stmt->execute();

            $plan = $stmt->fetch(PDO::FETCH_ASSOC);

            return $plan ? ModeloPlan::desdeArrayDB($plan) : null;
        } catch (PDOException $exception) {
            error_log($exception->getMessage());
            throw $exception;
        }
    }

    public function asignarPlanUsuario(int $idUsuario, ModeloPlan $plan): bool {
        try {
            $fechaContratacion = date('Y-m-d');
            $fechaFinalizacion = date('Y-m-d', strtotime('+' . $plan->obtenerDuracion() . ' days'));

            $queryEliminar = "DELETE FROM ASIGNA WHERE id_usuario = :id_usuario";
            $stmtEliminar = $this->conexion->prepare($queryEliminar);
            $stmtEliminar->bindValue(':id_usuario', $idUsuario, PDO::PARAM_INT);
            $stmtEliminar->execute();

            $query = "INSERT INTO ASIGNA (id_usuario, id_plan, fecha_contratacion, fecha_finalizacion)
                    VALUES (:id_usuario, :id_plan, :fecha_contratacion, :fecha_finalizacion)";
            $stmt = $this->conexion->prepare($query);

            $stmt->bindValue(':id_usuario', $idUsuario, PDO::PARAM_INT);
            $stmt->bindValue(':id_plan', $plan->obtenerIdPlan(), PDO::PARAM_INT);
            $stmt->bindValue(':fecha_contratacion', $fechaContratacion, PDO::PARAM_STR);
            $stmt->bindValue(':fecha_finalizacion', $fechaFinalizacion, PDO::PARAM_STR);

            return $stmt->execute();
        } catch (PDOException $exception) {
            error_log($exception->getMessage());
            throw $exception;
        }
    }

    public function cancelarPlanUsuario(int $idUsuario): bool {
        try {
            $query = "DELETE FROM ASIGNA WHERE id_usuario = :id_usuario";
            $stmt = $this->conexion->prepare($query);

            $stmt->bindParam(':id_usuario', $idUsuario, PDO::PARAM_INT);

            return $stmt->execute();
        } catch (PDOException $exception) {
            error_log($exception->getMessage());
            throw $exception;
        }
    }

    public function registrarPagoPlan(int $idUsuario, ModeloPlan $plan): bool {
        try {
            $query = "INSERT INTO HISTORIAL_PAGO (metodo, monto, fecha_pago, estado, id_usuario)
                    VALUES ('SALDO', :monto, CURDATE(), 'CONFIRMADO', :id_usuario)";
            $stmt = $this->conexion->prepare($query);

            $stmt->bindValue(':monto', $plan->obtenerCosto(), PDO::PARAM_STR);
            $stmt->bindValue(':id_usuario', $idUsuario, PDO::PARAM_INT);

            return $stmt->execute();
        } catch (PDOException $exception) {
            error_log($exception->getMessage());
            throw $exception;
        }
    }

    // Devuelve el plan mas reciente contratado por el usuario, o null si no tiene.
    public function obtenerPlanUsuario(int $idUsuario): ?ModeloPlan {
        try {
            $query = "SELECT P.id_plan, P.id_contrato, P.nombre, P.descripcion, P.costo, P.max_jugadores,
                        P.duracion, P.ram_gb, P.prioridad, P.soporte_24_7, P.tag,
                        A.fecha_contratacion, A.fecha_finalizacion
                    FROM ASIGNA A
                    JOIN PLAN P ON A.id_plan = P.id_plan
                    WHERE A.id_usuario = :id_usuario
                    ORDER BY A.fecha_contratacion DESC
                    LIMIT 1";
            $stmt = $this->conexion->prepare($query);

            $stmt->bindParam(':id_usuario', $idUsuario, PDO::PARAM_INT);
            $stmt->execute();

            $plan = $stmt->fetch(PDO::FETCH_ASSOC);

            return $plan ? ModeloPlan::desdeArrayDB($plan) : null;
        } catch (PDOException $exception) {
            error_log($exception->getMessage());
            throw $exception;
        }
    }
}