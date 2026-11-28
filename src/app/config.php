<?php
use Dotenv\Dotenv;

require_once dirname(__DIR__) . '/vendor/autoload.php';

$directorioApp = dirname(__DIR__); // src/
Dotenv::createImmutable($directorioApp)->safeLoad();

function env(string $clave): string {
    $valor = $_ENV[$clave] ?? $_SERVER[$clave] ?? getenv($clave);

    if ($valor === false || $valor === null || $valor === '') {
        throw new RuntimeException("Falta la variable de entorno {$clave} en el archivo .env.");
    }

    return (string) $valor;
}

define("APP_ROOT", $directorioApp . '/app/');
define("PUBLIC_ROOT", $directorioApp . '/public/');

error_reporting(E_ALL);
ini_set('display_errors', env('APP_DEBUG') === 'true' ? '1' : '0');

require_once APP_ROOT . 'servicios/ServicioLogger.php';

$ruta_logs = APP_ROOT . '../logs';
$logger = ServicioLogger::init($ruta_logs, env('APP_ENV') !== 'testing');
