<?php
// app/services/SecurityHelper.php - Utilidades centralizadas de seguridad, CSRF, manejo global de errores y logs

class SecurityHelper {
    private const CSRF_SESSION_KEY = '_csrf_token';
    private static bool $respuestaErrorEnviada = false;

    /**
     * Registra manejadores globales de errores, excepciones y apagado fatal (display_errors = 0).
     */
    public static function registrarManejadoresGlobales(): void {
        @ini_set('display_errors', '0');
        @ini_set('display_startup_errors', '0');
        @ini_set('log_errors', '1');
        error_reporting(E_ALL);

        set_error_handler(static function (int $severidad, string $mensaje, string $archivo, int $linea): bool {
            // Respetar operador de supresión @
            if (!(error_reporting() & $severidad)) {
                return false;
            }
            error_log(sprintf('[HelpDesk RAG][PHP Error %d] %s (%s:%d)', $severidad, $mensaje, $archivo, $linea));
            throw new ErrorException($mensaje, 0, $severidad, $archivo, $linea);
        });

        set_exception_handler(static function (Throwable $e): void {
            self::registrarError('ExcepcionNoControlada', $e);

            if (self::esErrorConexionBd($e)) {
                self::responderError(
                    503,
                    'No se pudo conectar con la base de datos en este momento. Intenta nuevamente en unos minutos.'
                );
            }

            self::responderError(
                500,
                'Ocurrió un error interno inesperado. Nuestro equipo técnico ha sido notificado; intenta nuevamente en unos minutos.'
            );
        });

        register_shutdown_function(static function (): void {
            $ultimo = error_get_last();
            if ($ultimo === null || self::$respuestaErrorEnviada) {
                return;
            }
            $fatales = [E_ERROR, E_PARSE, E_CORE_ERROR, E_COMPILE_ERROR, E_USER_ERROR];
            if (in_array($ultimo['type'], $fatales, true)) {
                error_log(sprintf(
                    '[HelpDesk RAG][Fatal %d] %s (%s:%d)',
                    $ultimo['type'],
                    $ultimo['message'],
                    $ultimo['file'],
                    $ultimo['line']
                ));
                self::responderError(
                    500,
                    'El sistema encontró un problema inesperado al procesar tu solicitud. Intenta nuevamente.'
                );
            }
        });
    }

    /**
     * Detecta si la petición actual espera una respuesta JSON (rutas api-*, AJAX o cabecera Accept JSON).
     */
    public static function esPeticionJson(): bool {
        $ruta = strtolower(trim((string)($_GET['ruta'] ?? '')));
        if (str_starts_with($ruta, 'api-') || $ruta === 'consultar-ticket') {
            return true;
        }

        $accept = strtolower((string)($_SERVER['HTTP_ACCEPT'] ?? ''));
        if (str_contains($accept, 'application/json')) {
            return true;
        }

        $xhr = strtolower((string)($_SERVER['HTTP_X_REQUESTED_WITH'] ?? ''));
        if ($xhr === 'xmlhttprequest') {
            return true;
        }

        $contentType = strtolower((string)($_SERVER['CONTENT_TYPE'] ?? ''));
        return str_contains($contentType, 'application/json');
    }

    /**
     * Emite una respuesta de error controlada (JSON estructurado o vista HTML reutilizable) y finaliza.
     */
    public static function responderError(int $codigoHttp, ?string $mensaje = null, ?string $titulo = null): never {
        self::$respuestaErrorEnviada = true;

        $catalogo = [
            400 => [
                'etiqueta' => 'Solicitud inválida',
                'titulo'   => 'Solicitud inválida',
                'mensaje'  => 'Los datos enviados no son válidos o están incompletos. Verifica la información e intenta nuevamente.',
            ],
            401 => [
                'etiqueta' => 'Sesión requerida',
                'titulo'   => 'Sesión expirada o no autenticada',
                'mensaje'  => 'Tu sesión expiró o debes iniciar sesión para continuar.',
            ],
            403 => [
                'etiqueta' => 'Acceso denegado',
                'titulo'   => 'No tienes permisos para esta acción',
                'mensaje'  => 'Tu cuenta no cuenta con los permisos necesarios para acceder a este recurso.',
            ],
            404 => [
                'etiqueta' => 'Recurso no encontrado',
                'titulo'   => 'Página o recurso no encontrado',
                'mensaje'  => 'La ruta o el recurso que buscas no existe o ya no se encuentra disponible.',
            ],
            405 => [
                'etiqueta' => 'Método no permitido',
                'titulo'   => 'Método HTTP no permitido',
                'mensaje'  => 'Esta acción solo puede ejecutarse mediante el formulario o método seguro correspondiente.',
            ],
            500 => [
                'etiqueta' => 'Error interno',
                'titulo'   => 'Error interno del servidor',
                'mensaje'  => 'Ocurrió un inconveniente al procesar tu solicitud. Intenta nuevamente en unos minutos.',
            ],
            503 => [
                'etiqueta' => 'Servicio no disponible',
                'titulo'   => 'Servicio temporalmente no disponible',
                'mensaje'  => 'No se pudo conectar con la base de datos en este momento. Intenta nuevamente en unos minutos.',
            ],
        ];

        $meta         = $catalogo[$codigoHttp] ?? $catalogo[500];
        $etiquetaError = $meta['etiqueta'];
        $tituloError  = $titulo ?? $meta['titulo'];
        $mensajeError = $mensaje ?? $meta['mensaje'];

        // Limpiar buffers previos para no mezclar HTML parcial con la respuesta de error
        while (ob_get_level() > 0) {
            @ob_end_clean();
        }

        if (!headers_sent()) {
            http_response_code($codigoHttp);
        }

        if (self::esPeticionJson()) {
            if (!headers_sent()) {
                header('Content-Type: application/json; charset=utf-8');
            }
            echo json_encode([
                'ok'      => false,
                'exito'   => false,
                'codigo'  => $codigoHttp,
                'mensaje' => $mensajeError,
            ], JSON_UNESCAPED_UNICODE);
            exit;
        }

        if (!headers_sent()) {
            header('Content-Type: text/html; charset=utf-8');
        }

        $vistaError = dirname(__DIR__, 2) . DIRECTORY_SEPARATOR . 'views' . DIRECTORY_SEPARATOR . 'publico' . DIRECTORY_SEPARATOR . 'error.php';
        if (is_file($vistaError)) {
            require $vistaError;
        } else {
            echo '<h1>Error ' . (int)$codigoHttp . '</h1><p>' . self::e($mensajeError) . '</p>';
        }
        exit;
    }

    /**
     * Determina si una excepción corresponde a un fallo de conexión o disponibilidad de MySQL.
     */
    public static function esErrorConexionBd(Throwable $e): bool {
        if (class_exists('DatabaseConnectionException') && $e instanceof DatabaseConnectionException) {
            return true;
        }
        if ($e instanceof PDOException) {
            $sqlState = (string)$e->getCode();
            $driverCode = (int)($e->errorInfo[1] ?? 0);
            if (in_array($sqlState, ['HY000', '08004', '08S01', '28000', '42000'], true)
                && in_array($driverCode, [1044, 1045, 1049, 2002, 2003, 2006, 2013], true)
            ) {
                return true;
            }
        }
        return $e->getPrevious() instanceof Throwable && self::esErrorConexionBd($e->getPrevious());
    }

    /**
     * Traduce errores PDO comunes (duplicados 1062 y FKs 1451/1452) a mensajes amigables sin filtrar SQL.
     */
    public static function mensajeErrorPdo(
        PDOException $e,
        string $fallback = 'No se pudo completar la operación en la base de datos. Intenta nuevamente.',
        string $mensajeDuplicado = 'Ya existe un registro con ese correo, nombre o identificador.',
        string $mensajeReferencia = 'La referencia seleccionada (categoría, servicio, rol o usuario) ya no es válida o está en uso.'
    ): string {
        $sqlState   = (string)$e->getCode();
        $driverCode = (int)($e->errorInfo[1] ?? 0);

        if ($driverCode === 1062) {
            return $mensajeDuplicado;
        }
        if (in_array($driverCode, [1451, 1452], true)) {
            return $mensajeReferencia;
        }
        if ($sqlState === '23000') {
            return $mensajeDuplicado;
        }
        return $fallback;
    }

    /**
     * Inicia sesión aplicando parámetros seguros de cookies compatibles con HTTP local y HTTPS producción.
     */
    public static function iniciarSesionSegura(): void {
        if (session_status() !== PHP_SESSION_NONE) {
            return;
        }

        $esHttps = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off')
            || (isset($_SERVER['SERVER_PORT']) && (int)$_SERVER['SERVER_PORT'] === 443)
            || (isset($_SERVER['HTTP_X_FORWARDED_PROTO']) && strtolower((string)$_SERVER['HTTP_X_FORWARDED_PROTO']) === 'https');

        @ini_set('session.use_strict_mode', '1');
        @ini_set('session.cookie_httponly', '1');

        @session_set_cookie_params([
            'lifetime' => 0,
            'path'     => '/',
            'domain'   => '',
            'secure'   => $esHttps,
            'httponly' => true,
            'samesite' => 'Lax',
        ]);

        @session_start();
    }

    /**
     * Obtiene el token CSRF de la sesión actual (generándolo si no existe).
     */
    public static function obtenerTokenCsrf(): string {
        if (empty($_SESSION[self::CSRF_SESSION_KEY]) || !is_string($_SESSION[self::CSRF_SESSION_KEY])) {
            $_SESSION[self::CSRF_SESSION_KEY] = bin2hex(random_bytes(32));
        }
        return $_SESSION[self::CSRF_SESSION_KEY];
    }

    /**
     * Genera el campo HTML oculto con el token CSRF actual.
     */
    public static function campoCsrf(): string {
        $token = self::obtenerTokenCsrf();
        return '<input type="hidden" name="csrf_token" value="' . self::e($token) . '">';
    }

    /**
     * Valida el token CSRF recibido en POST o cabecera X-CSRF-Token usando comparación en tiempo constante.
     */
    public static function validarCsrf(?string $tokenRecibido = null): bool {
        $tokenSesion = $_SESSION[self::CSRF_SESSION_KEY] ?? '';
        if (!is_string($tokenSesion) || $tokenSesion === '') {
            return false;
        }

        if ($tokenRecibido === null) {
            $tokenRecibido = $_POST['csrf_token'] ?? ($_SERVER['HTTP_X_CSRF_TOKEN'] ?? '');
        }

        if (!is_string($tokenRecibido) || $tokenRecibido === '') {
            return false;
        }

        return hash_equals($tokenSesion, $tokenRecibido);
    }

    /**
     * Escapa texto de forma segura para salida HTML (prevención XSS).
     */
    public static function e(?string $valor): string {
        return htmlspecialchars((string)$valor, ENT_QUOTES, 'UTF-8');
    }

    /**
     * Registra un error interno en el log del servidor sin exponer trazas ni detalles SQL al usuario.
     */
    public static function registrarError(string $contexto, Throwable $e): void {
        error_log(sprintf(
            '[HelpDesk RAG][%s] %s (%s:%d)',
            $contexto,
            $e->getMessage(),
            $e->getFile(),
            $e->getLine()
        ));
    }
}
