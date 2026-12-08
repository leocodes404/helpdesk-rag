<?php
// config/conexion.php - Conexión centralizada a MySQL (PDO) para Arquitectura Cliente-Servidor

require_once __DIR__ . '/env.php';

if (!class_exists('DatabaseConnectionException')) {
    class DatabaseConnectionException extends RuntimeException {}
}

$host     = envValue('DB_HOST', '127.0.0.1');
$port     = envValue('DB_PORT', '3306');
$dbname   = envValue('DB_NAME', 'helpdesk_rag');
$usuario  = envValue('DB_USER', 'root');
$password = envValue('DB_PASS', '');

$errorConexionBD = null;

try {
    $dsn = "mysql:host={$host};port={$port};dbname={$dbname};charset=utf8mb4";
    $pdo = new PDO($dsn, $usuario, $password, [
        PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES   => false,
        PDO::ATTR_TIMEOUT            => 5,
    ]);
} catch (PDOException $e) {
    error_log('[HelpDesk CS][DB] Error de conexión MySQL: ' . $e->getMessage());
    $errorConexionBD = 'No se pudo conectar con la base de datos en este momento. Intenta nuevamente en unos minutos.';
    $pdo = null;
}

if (!function_exists('obtenerConexion')) {
    function obtenerConexion(): PDO {
        global $pdo, $errorConexionBD;
        if ($pdo === null) {
            throw new DatabaseConnectionException(
                $errorConexionBD ?? 'No se pudo conectar con la base de datos en este momento. Intenta nuevamente en unos minutos.'
            );
        }
        return $pdo;
    }
}

return $pdo;
