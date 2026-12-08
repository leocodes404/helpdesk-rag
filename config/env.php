<?php
// config/env.php - Cargador ligero de variables de entorno (.env) en PHP puro (APP_ENV y MySQL)

if (!function_exists('cargarEnv')) {
    function cargarEnv(string $rutaArchivo): void {
        static $cargado = false;
        if ($cargado || !is_file($rutaArchivo)) {
            return;
        }

        $lineas = @file($rutaArchivo, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
        if ($lineas === false) {
            return;
        }
        $cargado = true;

        $clavesPermitidas = ['APP_ENV', 'DB_HOST', 'DB_PORT', 'DB_NAME', 'DB_USER', 'DB_PASS'];

        foreach ($lineas as $idx => $linea) {
            if ($idx === 0 && str_starts_with($linea, "\xEF\xBB\xBF")) {
                $linea = substr($linea, 3);
            }
            $linea = trim($linea);
            if ($linea === '' || str_starts_with($linea, '#')) {
                continue;
            }

            $pos = strpos($linea, '=');
            if ($pos === false) {
                continue;
            }

            $clave = trim(substr($linea, 0, $pos));
            $valor = trim(substr($linea, $pos + 1));

            if ($clave === '' || !in_array($clave, $clavesPermitidas, true)) {
                continue;
            }

            $len = strlen($valor);
            if ($len >= 2) {
                $primero = $valor[0];
                $ultimo  = $valor[$len - 1];
                if (($primero === '"' && $ultimo === '"') || ($primero === "'" && $ultimo === "'")) {
                    $valor = substr($valor, 1, -1);
                }
            }

            if (!array_key_exists($clave, $_ENV)) {
                $_ENV[$clave] = $valor;
            }
            if (getenv($clave) === false) {
                @putenv("{$clave}={$valor}");
            }
        }
    }
}

if (!function_exists('envValue')) {
    function envValue(string $clave, string $default = ''): string {
        if (array_key_exists($clave, $_ENV)) {
            return (string)$_ENV[$clave];
        }
        $val = getenv($clave);
        return ($val !== false) ? (string)$val : $default;
    }
}

cargarEnv(dirname(__DIR__) . DIRECTORY_SEPARATOR . '.env');
