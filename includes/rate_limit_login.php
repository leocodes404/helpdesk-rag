<?php
// includes/rate_limit_login.php - Control de intentos de inicio de sesión con bloqueo temporal progresivo
// Almacenamiento persistente en archivos JSON temporales con clave SHA-256 anonimizada y bloqueo LOCK_EX (sin BD)

declare(strict_types=1);

const LOGIN_MAX_INTENTOS       = 5;
const LOGIN_VENTANA_EXPIRACION = 1800; // 30 minutos de inactividad reinician el historial

/**
 * Obtiene la IP del cliente desde REMOTE_ADDR de forma segura.
 */
function login_obtener_ip_cliente(): string {
    $ip = trim((string)($_SERVER['REMOTE_ADDR'] ?? ''));
    return $ip !== '' ? $ip : '0.0.0.0';
}

/**
 * Calcula la ruta absoluta del archivo JSON correspondiente a (IP + correo normalizado) usando SHA-256.
 */
function login_ruta_archivo_limite(string $correo, string $ip): string {
    $dir = rtrim(sys_get_temp_dir(), DIRECTORY_SEPARATOR) . DIRECTORY_SEPARATOR . 'helpdesk_login_limits';
    if (!is_dir($dir)) {
        @mkdir($dir, 0700, true);
    }

    $clave = hash('sha256', trim($ip) . '|' . strtolower(trim($correo)));
    return $dir . DIRECTORY_SEPARATOR . $clave . '.json';
}

/**
 * Devuelve la duración del bloqueo (en segundos) según el nivel progresivo alcanzado.
 */
function login_segundos_por_nivel(int $nivel): int {
    if ($nivel <= 1) {
        return 30;
    }
    if ($nivel === 2) {
        return 120;
    }
    return 300;
}

/**
 * Lee y decodifica el estado crudo desde un descriptor de archivo ya bloqueado.
 *
 * @param resource $fp
 * @return array{intentos:int,nivel_bloqueo:int,bloqueado_hasta:int,ultimo_intento:int}
 */
function login_leer_registro_bloqueado($fp): array {
    $defecto = [
        'intentos'        => 0,
        'nivel_bloqueo'   => 0,
        'bloqueado_hasta' => 0,
        'ultimo_intento'  => 0,
    ];

    rewind($fp);
    $contenido = stream_get_contents($fp);
    if (!is_string($contenido) || trim($contenido) === '') {
        return $defecto;
    }

    $datos = json_decode($contenido, true);
    if (!is_array($datos)) {
        return $defecto;
    }

    return [
        'intentos'        => max(0, (int)($datos['intentos'] ?? 0)),
        'nivel_bloqueo'   => max(0, (int)($datos['nivel_bloqueo'] ?? 0)),
        'bloqueado_hasta' => max(0, (int)($datos['bloqueado_hasta'] ?? 0)),
        'ultimo_intento'  => max(0, (int)($datos['ultimo_intento'] ?? 0)),
    ];
}

/**
 * Escribe de forma segura el estado JSON en un descriptor de archivo ya bloqueado con LOCK_EX.
 *
 * @param resource $fp
 * @param array{intentos:int,nivel_bloqueo:int,bloqueado_hasta:int,ultimo_intento:int} $registro
 */
function login_escribir_registro_bloqueado($fp, array $registro): void {
    $json = json_encode($registro, JSON_UNESCAPED_UNICODE);
    if (!is_string($json)) {
        return;
    }
    rewind($fp);
    ftruncate($fp, 0);
    fwrite($fp, $json);
    fflush($fp);
}

/**
 * Convierte un registro interno al formato de respuesta estándar.
 *
 * @param array{intentos:int,nivel_bloqueo:int,bloqueado_hasta:int,ultimo_intento:int} $registro
 * @return array{bloqueado:bool,segundos_restantes:int,intentos:int,intentos_restantes:int,nivel_bloqueo:int}
 */
function login_formatear_estado(array $registro, int $ahora): array {
    $bloqueadoHasta = (int)$registro['bloqueado_hasta'];
    $nivelBloqueo   = (int)$registro['nivel_bloqueo'];

    if ($bloqueadoHasta > $ahora) {
        return [
            'bloqueado'          => true,
            'segundos_restantes' => $bloqueadoHasta - $ahora,
            'intentos'           => LOGIN_MAX_INTENTOS,
            'intentos_restantes' => 0,
            'nivel_bloqueo'      => $nivelBloqueo,
        ];
    }

    $intentos = min(LOGIN_MAX_INTENTOS, max(0, (int)$registro['intentos']));
    return [
        'bloqueado'          => false,
        'segundos_restantes' => 0,
        'intentos'           => $intentos,
        'intentos_restantes' => max(0, LOGIN_MAX_INTENTOS - $intentos),
        'nivel_bloqueo'      => $nivelBloqueo,
    ];
}

/**
 * Consulta el estado actual de intentos/bloqueo para una combinación (correo + IP).
 * Reinicia automáticamente el historial si transcurrieron más de 30 minutos de inactividad.
 *
 * @return array{bloqueado:bool,segundos_restantes:int,intentos:int,intentos_restantes:int,nivel_bloqueo:int}
 */
function login_obtener_estado(string $correo, string $ip): array {
    $limpio = [
        'bloqueado'          => false,
        'segundos_restantes' => 0,
        'intentos'           => 0,
        'intentos_restantes' => LOGIN_MAX_INTENTOS,
        'nivel_bloqueo'      => 0,
    ];

    $ruta = login_ruta_archivo_limite($correo, $ip);
    if (!is_file($ruta)) {
        return $limpio;
    }

    $fp = @fopen($ruta, 'c+');
    if ($fp === false) {
        return $limpio;
    }

    $expirado = false;
    $estado   = $limpio;

    try {
        if (flock($fp, LOCK_EX)) {
            $ahora    = time();
            $registro = login_leer_registro_bloqueado($fp);

            $inactivo = $registro['ultimo_intento'] > 0
                && ($ahora - $registro['ultimo_intento']) > LOGIN_VENTANA_EXPIRACION
                && $registro['bloqueado_hasta'] <= $ahora;

            if ($inactivo) {
                $expirado = true;
            } else {
                $estado = login_formatear_estado($registro, $ahora);
            }

            flock($fp, LOCK_UN);
        }
    } finally {
        fclose($fp);
    }

    if ($expirado) {
        @unlink($ruta);
    }

    return $estado;
}

/**
 * Registra un intento fallido de inicio de sesión, aplicando bloqueo temporal progresivo al llegar a 5.
 *
 * @return array{bloqueado:bool,segundos_restantes:int,intentos:int,intentos_restantes:int,nivel_bloqueo:int}
 */
function login_registrar_fallo(string $correo, string $ip): array {
    $ruta  = login_ruta_archivo_limite($correo, $ip);
    $ahora = time();

    $fp = @fopen($ruta, 'c+');
    if ($fp === false) {
        return [
            'bloqueado'          => false,
            'segundos_restantes' => 0,
            'intentos'           => 1,
            'intentos_restantes' => LOGIN_MAX_INTENTOS - 1,
            'nivel_bloqueo'      => 0,
        ];
    }

    $estado = [
        'bloqueado'          => false,
        'segundos_restantes' => 0,
        'intentos'           => 1,
        'intentos_restantes' => LOGIN_MAX_INTENTOS - 1,
        'nivel_bloqueo'      => 0,
    ];

    try {
        if (flock($fp, LOCK_EX)) {
            $registro = login_leer_registro_bloqueado($fp);

            // Reinicio automático tras 30 minutos sin intentos fallidos
            if ($registro['ultimo_intento'] > 0
                && ($ahora - $registro['ultimo_intento']) > LOGIN_VENTANA_EXPIRACION
                && $registro['bloqueado_hasta'] <= $ahora
            ) {
                $registro = [
                    'intentos'        => 0,
                    'nivel_bloqueo'   => 0,
                    'bloqueado_hasta' => 0,
                    'ultimo_intento'  => 0,
                ];
            }

            // Si ya sigue bloqueado, mantener el bloqueo activo sin sobrescribirlo
            if ($registro['bloqueado_hasta'] > $ahora) {
                $estado = login_formatear_estado($registro, $ahora);
            } else {
                $registro['intentos']       = $registro['intentos'] + 1;
                $registro['ultimo_intento'] = $ahora;

                if ($registro['intentos'] >= LOGIN_MAX_INTENTOS) {
                    $registro['nivel_bloqueo']   = $registro['nivel_bloqueo'] + 1;
                    $duracion                    = login_segundos_por_nivel($registro['nivel_bloqueo']);
                    $registro['bloqueado_hasta'] = $ahora + $duracion;
                    // Reiniciar contador del ciclo para que al expirar tenga 5 nuevos intentos antes del siguiente nivel
                    $registro['intentos']        = 0;
                }

                login_escribir_registro_bloqueado($fp, $registro);
                $estado = login_formatear_estado($registro, $ahora);
            }

            flock($fp, LOCK_UN);
        }
    } finally {
        fclose($fp);
    }

    return $estado;
}

/**
 * Elimina el registro de intentos fallidos tras un inicio de sesión exitoso.
 */
function login_limpiar_intentos(string $correo, string $ip): void {
    $ruta = login_ruta_archivo_limite($correo, $ip);
    if (is_file($ruta)) {
        @unlink($ruta);
    }
}
