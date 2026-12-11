<?php
// config/conexion.php - Conexión centralizada a MySQL (PDO) para Arquitectura Cliente-Servidor

require_once __DIR__ . '/env.php';

if (!class_exists('DatabaseConnectionException')) {
    class DatabaseConnectionException extends RuntimeException {}
}

if (!function_exists('obtenerConexion')) {
    /**
     * Devuelve una instancia única (singleton estático) de PDO conectada a MySQL.
     * Inmune a sobrescrituras de variables globales como $pdo = null en scripts llamadores.
     */
    function obtenerConexion(): PDO {
        static $conexion = null;

        if ($conexion instanceof PDO) {
            return $conexion;
        }

        $host     = envValue('DB_HOST', '127.0.0.1');
        $port     = envValue('DB_PORT', '3306');
        $dbname   = envValue('DB_NAME', 'helpdesk_rag');
        $usuario  = envValue('DB_USER', 'root');
        $password = envValue('DB_PASS', '');

        try {
            $dsn = "mysql:host={$host};port={$port};dbname={$dbname};charset=utf8mb4";
            $conexion = new PDO($dsn, $usuario, $password, [
                PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                PDO::ATTR_EMULATE_PREPARES   => false,
                PDO::ATTR_TIMEOUT            => 5,
            ]);
            return $conexion;
        } catch (PDOException $e) {
            error_log('[HelpDesk CS][DB] Error de conexión MySQL: ' . $e->getMessage());
            throw new DatabaseConnectionException(
                'No se pudo conectar con la base de datos en este momento. Intenta nuevamente en unos minutos.',
                0,
                $e
            );
        }
    }
}
