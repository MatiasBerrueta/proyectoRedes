<?php
class Database {
    private string $HOST;
    private string $BASE_DATOS;
    private string $USUARIO;
    private string $CONTRASENA;
    private PDO $conexion;

    public function __construct() {
        $this->HOST = env('DB_HOST');
        $this->BASE_DATOS = env('DB_NAME');
        $this->USUARIO = env('DB_USER');
        $this->CONTRASENA = env('DB_PASSWORD');

        try {
            $this->conexion = new PDO("mysql:host={$this->HOST};dbname={$this->BASE_DATOS};charset=utf8mb4", $this->USUARIO, $this->CONTRASENA);
            $this->conexion->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
        } catch(PDOException $exception) {
            die("Conexión fallida: " . $exception->getMessage());
        }
    }

    public function getConexion(): PDO {
        return $this->conexion;
    }
}
