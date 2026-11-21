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

    // Devuelve los juegos activos junto con sus variaciones (egg_id) para poblar el modal de "Crear servidor".
    public function obtenerJuegosConVariaciones(): array {
        try {
            $query = "SELECT j.id_juego,
                             j.nombre AS nombre_juego,
                             j.descripcion AS descripcion_juego,
                             j.imagen,
                             j.versiones,
                             v.id_variacion,
                             v.nombre_variacion,
                             v.descripcion_variacion,
                             v.egg_id,
                             v.version_env_variable
                      FROM JUEGO j
                      LEFT JOIN VARIACION_JUEGO v ON v.id_juego = j.id_juego
                      WHERE j.estado = 'ACTIVO'
                      ORDER BY j.nombre ASC, v.nombre_variacion ASC";
            $stmt = $this->conexion->prepare($query);
            $stmt->execute();

            $filas = $stmt->fetchAll(PDO::FETCH_ASSOC);
            $juegos = [];

            foreach ($filas as $fila) {
                $idJuego = (int) $fila['id_juego'];

                if (!isset($juegos[$idJuego])) {
                    $juegos[$idJuego] = [
                        'id_juego' => $idJuego,
                        'nombre' => $fila['nombre_juego'],
                        'descripcion' => $fila['descripcion_juego'],
                        'imagen' => $fila['imagen'],
                        'versiones' => json_decode((string) ($fila['versiones'] ?? ''), true) ?: [],
                        'variaciones' => [],
                    ];
                }

                if ($fila['id_variacion'] !== null) {
                    $juegos[$idJuego]['variaciones'][] = [
                        'id_variacion' => (int) $fila['id_variacion'],
                        'nombre_variacion' => $fila['nombre_variacion'],
                        'descripcion_variacion' => $fila['descripcion_variacion'],
                        'egg_id' => (int) $fila['egg_id'],
                        'version_env_variable' => $fila['version_env_variable'],
                    ];
                }
            }

            return array_values($juegos);
        } catch (PDOException $exception) {
            error_log($exception->getMessage());
            throw $exception;
        }
    }
}