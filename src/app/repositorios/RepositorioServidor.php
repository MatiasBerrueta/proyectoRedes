<?php

require_once APP_ROOT . 'repositorios/Repositorio.php';

class RepositorioServidor extends Repositorio {
    public function obtenerServidores() {
        $query = "SELECT nombre, dominio, puerto, estado, id_videojuego FROM USUARIO";
        $stmt = $this->conexion->prepare($query);

        $stmt->execute();

        $datosUsuario = $stmt->fetchAll(PDO::FETCH_ASSOC);

        if($datosUsuario) {
            return $datosUsuario;
        } else {
            return null;
        }
    }

    public function obtenerJuegosServidores(int $idUsuario) {
        try {
            $query = "SELECT 
                        s.identifier_pterodactyl AS identifier, 
                        j.nombre AS nombre_juego,
                        v.nombre_variacion AS nombre_variacion,
                        j.descripcion AS descripcion_juego, 
                        v.egg_id, 
                        j.nest_id, 
                        j.imagen
                    FROM SERVIDOR s 
                    JOIN VARIACION_JUEGO v ON s.id_variacion = v.id_variacion 
                    JOIN JUEGO j ON v.id_juego = j.id_juego
                    WHERE s.id_usuario = :id_usuario;";
            $stmt = $this->conexion->prepare($query);

            $stmt->bindParam(':id_usuario', $idUsuario, PDO::PARAM_INT);

            $stmt->execute();

            return $stmt->fetchAll(PDO::FETCH_ASSOC);
        } catch (PDOException $exception) {
            error_log($exception->getMessage());
            return null;
        }
    }

    public function obtenerJuegoServidor(int $idUsuario, string $identifierPterodactyl) {
        try {
            $query = "SELECT s.identifier_pterodactyl AS identifier,
                            s.id_pterodactyl,
                            j.nombre AS nombre_juego, 
                            vj.nombre_variacion AS nombre_variacion,
                            j.descripcion AS descripcion_juego, 
                            s.version_juego,
                            vj.egg_id, 
                            j.nest_id, 
                            j.imagen
                        FROM SERVIDOR s 
                        JOIN VARIACION_JUEGO vj ON s.id_variacion = vj.id_variacion 
                        JOIN JUEGO j ON vj.id_juego = j.id_juego
                        WHERE s.id_usuario = :id_usuario 
                        AND s.identifier_pterodactyl = :identifier_pterodactyl;";
            $stmt = $this->conexion->prepare($query);

            $stmt->bindParam(':id_usuario', $idUsuario, PDO::PARAM_INT);
            $stmt->bindParam(':identifier_pterodactyl', $identifierPterodactyl, PDO::PARAM_STR);

            $stmt->execute();
            
            if ($stmt->rowCount() === 0) {
                error_log("No se encontró el juego");
            }

            $juego = $stmt->fetch(PDO::FETCH_ASSOC);

            if ($juego) {
                $mods = $this->obtenerComplementosServidor($identifierPterodactyl, $idUsuario);
                $juego['mods'] = $mods;
                $juego['mods_ids'] = array_column($mods, 'mod_id');
            }

            return $juego;
        } catch (PDOException $exception) {
            error_log($exception->getMessage());
            throw $exception;
        }
    }

    public function obtenerComplementosServidor(string $identifierPterodactyl, int $idUsuario): array {
        $query = "SELECT c.mod_id,
                         c.nombre_archivo,
                         c.version_id,
                         c.version_numero,
                         c.tipo
                    FROM COMPLEMENTO c
                    JOIN SERVIDOR s ON c.id_servidor = s.id_servidor
                    WHERE s.identifier_pterodactyl = :identifier_pterodactyl
                    AND s.id_usuario = :id_usuario
                    ORDER BY c.mod_id;";
        $stmt = $this->conexion->prepare($query);

        $stmt->bindParam(':identifier_pterodactyl', $identifierPterodactyl, PDO::PARAM_STR);
        $stmt->bindParam(':id_usuario', $idUsuario, PDO::PARAM_INT);
        $stmt->execute();

        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    public function obtenerComplemento(string $identifierPterodactyl, int $idUsuario, string $modId): ?array {
        $query = "SELECT c.mod_id,
                         c.nombre_archivo,
                         c.version_id,
                         c.version_numero,
                         c.tipo
                    FROM COMPLEMENTO c
                    JOIN SERVIDOR s ON c.id_servidor = s.id_servidor
                    WHERE s.identifier_pterodactyl = :identifier_pterodactyl
                    AND s.id_usuario = :id_usuario
                    AND c.mod_id = :mod_id
                    LIMIT 1;";
        $stmt = $this->conexion->prepare($query);

        $stmt->bindParam(':identifier_pterodactyl', $identifierPterodactyl, PDO::PARAM_STR);
        $stmt->bindParam(':id_usuario', $idUsuario, PDO::PARAM_INT);
        $stmt->bindParam(':mod_id', $modId, PDO::PARAM_STR);
        $stmt->execute();

        $complemento = $stmt->fetch(PDO::FETCH_ASSOC);

        return $complemento ?: null;
    }

    public function guardarComplemento(
        string $identifierPterodactyl,
        int $idUsuario,
        string $modId,
        string $nombreArchivo,
        string $versionId,
        ?string $versionNumero,
        string $tipo = 'MOD'
    ): void {
        $query = "INSERT INTO COMPLEMENTO (id_servidor, mod_id, nombre_archivo, version_id, version_numero, tipo)
                  SELECT id_servidor, :mod_id, :nombre_archivo, :version_id, :version_numero, :tipo
                  FROM SERVIDOR
                  WHERE identifier_pterodactyl = :identifier_pterodactyl
                  AND id_usuario = :id_usuario
                  ON DUPLICATE KEY UPDATE
                    nombre_archivo = VALUES(nombre_archivo),
                    version_id = VALUES(version_id),
                    version_numero = VALUES(version_numero),
                    tipo = VALUES(tipo);";
        $stmt = $this->conexion->prepare($query);

        $stmt->bindParam(':mod_id', $modId, PDO::PARAM_STR);
        $stmt->bindParam(':nombre_archivo', $nombreArchivo, PDO::PARAM_STR);
        $stmt->bindParam(':version_id', $versionId, PDO::PARAM_STR);
        $stmt->bindParam(':version_numero', $versionNumero, PDO::PARAM_STR);
        $stmt->bindParam(':tipo', $tipo, PDO::PARAM_STR);
        $stmt->bindParam(':identifier_pterodactyl', $identifierPterodactyl, PDO::PARAM_STR);
        $stmt->bindParam(':id_usuario', $idUsuario, PDO::PARAM_INT);
        $stmt->execute();
    }

    public function eliminarComplemento(string $identifierPterodactyl, int $idUsuario, string $modId): void {
        $query = "DELETE c
                    FROM COMPLEMENTO c
                    JOIN SERVIDOR s ON c.id_servidor = s.id_servidor
                    WHERE s.identifier_pterodactyl = :identifier_pterodactyl
                    AND s.id_usuario = :id_usuario
                    AND c.mod_id = :mod_id;";
        $stmt = $this->conexion->prepare($query);

        $stmt->bindParam(':identifier_pterodactyl', $identifierPterodactyl, PDO::PARAM_STR);
        $stmt->bindParam(':id_usuario', $idUsuario, PDO::PARAM_INT);
        $stmt->bindParam(':mod_id', $modId, PDO::PARAM_STR);
        $stmt->execute();
    }

    public function insertarServidor(array $datos) {
        try {
            $query = "INSERT INTO SERVIDOR
                        (nombre, descripcion, version_juego, dominio, puerto, estado, identifier_pterodactyl, id_pterodactyl, id_variacion, id_usuario)
                      VALUES
                        (:nombre, :descripcion, :version_juego, :dominio, :puerto, :estado, :identifier_pterodactyl, :id_pterodactyl, :id_variacion, :id_usuario)";
            $stmt = $this->conexion->prepare($query);

            $stmt->bindParam(':nombre', $datos['nombre'], PDO::PARAM_STR);
            $stmt->bindParam(':descripcion', $datos['descripcion'], PDO::PARAM_STR);
            $stmt->bindParam(':version_juego', $datos['version_juego'], PDO::PARAM_STR);
            $stmt->bindParam(':dominio', $datos['dominio'], PDO::PARAM_STR);
            $stmt->bindParam(':puerto', $datos['puerto'], PDO::PARAM_INT);
            $stmt->bindParam(':estado', $datos['estado'], PDO::PARAM_STR);
            $stmt->bindParam(':identifier_pterodactyl', $datos['identifier_pterodactyl'], PDO::PARAM_STR);
            $stmt->bindParam(':id_pterodactyl', $datos['id_pterodactyl'], PDO::PARAM_INT);
            $stmt->bindParam(':id_variacion', $datos['id_variacion'], PDO::PARAM_INT);
            $stmt->bindParam(':id_usuario', $datos['id_usuario'], PDO::PARAM_INT);

            $stmt->execute();

            return (int) $this->conexion->lastInsertId();
        } catch (PDOException $exception) {
            error_log($exception->getMessage());
            throw $exception;
        }
    }

    // Busca una variacion de juego (egg) junto al nest del juego al que pertenece.
    public function obtenerVariacion(int $idVariacion): ?array {
        try {
            $query = "SELECT v.id_variacion,
                             v.egg_id,
                             v.nombre_variacion,
                             v.version_env_variable,
                             v.docker_image,
                             v.startup,
                             v.environment,
                             j.nest_id,
                             j.nombre AS nombre_juego,
                             j.versiones
                      FROM VARIACION_JUEGO v
                      JOIN JUEGO j ON v.id_juego = j.id_juego
                      WHERE v.id_variacion = :id_variacion
                      AND j.estado = 'ACTIVO'
                      LIMIT 1";
            $stmt = $this->conexion->prepare($query);

            $stmt->bindParam(':id_variacion', $idVariacion, PDO::PARAM_INT);
            $stmt->execute();

            $variacion = $stmt->fetch(PDO::FETCH_ASSOC);

            return $variacion ?: null;
        } catch (PDOException $exception) {
            error_log($exception->getMessage());
            return null;
        }
    }

    public static function obtenerServidor($idServidor) {
        return [];
    }

    public function modificarServidor() {
        return;
    }

    // Elimina el servidor y sus datos asociados. LOG y REGLA_AUTOMATICA no
    // tienen ON DELETE CASCADE, por eso se borran primero dentro de la
    // misma transaccion. COMPLEMENTO si cae en cascada.
    public function borrarServidor(string $identifierPterodactyl, int $idUsuario): bool {
        try {
            $this->conexion->beginTransaction();

            $queryLogs = "DELETE l FROM LOG l
                          JOIN SERVIDOR s ON l.id_servidor = s.id_servidor
                          WHERE s.identifier_pterodactyl = :identifier_pterodactyl
                          AND s.id_usuario = :id_usuario";
            $stmtLogs = $this->conexion->prepare($queryLogs);
            $stmtLogs->bindParam(':identifier_pterodactyl', $identifierPterodactyl, PDO::PARAM_STR);
            $stmtLogs->bindParam(':id_usuario', $idUsuario, PDO::PARAM_INT);
            $stmtLogs->execute();

            $queryReglas = "DELETE r FROM REGLA_AUTOMATICA r
                            JOIN SERVIDOR s ON r.id_servidor = s.id_servidor
                            WHERE s.identifier_pterodactyl = :identifier_pterodactyl
                            AND s.id_usuario = :id_usuario";
            $stmtReglas = $this->conexion->prepare($queryReglas);
            $stmtReglas->bindParam(':identifier_pterodactyl', $identifierPterodactyl, PDO::PARAM_STR);
            $stmtReglas->bindParam(':id_usuario', $idUsuario, PDO::PARAM_INT);
            $stmtReglas->execute();

            $queryServidor = "DELETE FROM SERVIDOR
                              WHERE identifier_pterodactyl = :identifier_pterodactyl
                              AND id_usuario = :id_usuario";
            $stmtServidor = $this->conexion->prepare($queryServidor);
            $stmtServidor->bindParam(':identifier_pterodactyl', $identifierPterodactyl, PDO::PARAM_STR);
            $stmtServidor->bindParam(':id_usuario', $idUsuario, PDO::PARAM_INT);
            $stmtServidor->execute();

            $this->conexion->commit();

            return true;
        } catch (Throwable $exception) {
            if ($this->conexion->inTransaction()) {
                $this->conexion->rollBack();
            }

            error_log($exception->getMessage());
            throw $exception;
        }
    }
}
