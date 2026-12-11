<?php
// includes/seguridad.php - Helpers compartidos de seguridad OWASP, sesiones, CSRF y manejo global de errores

declare(strict_types=1);

const CSRF_SESSION_KEY = '_csrf_token';

$GLOBALS['_helpdesk_respuesta_error_enviada'] = false;

/**
 * Calcula el prefijo relativo hacia la raíz del proyecto ("" en raíz, "../" en acciones/ o api/).
 */
function rutaRaizRelativa(): string {
    $script = str_replace('\\', '/', (string)($_SERVER['SCRIPT_NAME'] ?? ''));
    if (preg_match('#/(acciones|api)/[^/]+$#i', $script)) {
        return '../';
    }
    return '';
}

/**
 * Calcula la ruta base URL de la aplicación ("/helpdesk-rag/" en Laragon o "/" en raíz de subdominio).
 * Permite cargar assets y enlaces incluso cuando Apache sirve error.php desde una URL inexistente profunda.
 */
function rutaBaseApp(): string {
    $script = str_replace('\\', '/', (string)($_SERVER['SCRIPT_NAME'] ?? ''));
    if ($script === '' || $script[0] !== '/') {
        return rutaRaizRelativa();
    }
    $dir = rtrim(dirname($script), '/');
    $dir = preg_replace('#/(acciones|api)$#i', '', $dir) ?? $dir;
    return ($dir === '' || $dir === '.') ? '/' : $dir . '/';
}

/**
 * Mapea un código HTTP al modo visual de TOTO correspondiente.
 */
function mapearTipoErrorHttp(int $codigoHttp): string {
    return match ($codigoHttp) {
        400 => 'validacion',
        401 => 'auth',
        403 => '403',
        404, 405 => 'http',
        503 => 'bd',
        default => 'servidor',
    };
}

/**
 * Devuelve un título amigable por defecto según el tipo de error de TOTO.
 */
function tituloPorDefectoTipoToto(string $tipo): string {
    return match (strtolower(trim($tipo))) {
        'auth'       => 'No se pudo iniciar sesión',
        '403'        => 'Acceso restringido',
        'validacion' => 'Revisa los datos ingresados',
        'bd'         => 'Sin conexión con la base de datos MySQL',
        'http'       => 'Recurso no disponible',
        default      => 'Ocurrió un error interno en el servidor',
    };
}

/**
 * Guarda un mensaje de error en sesión para renderizarlo en modal con TOTO tras una redirección.
 */
function guardarFlashError(
    string $mensaje,
    string $tipo = 'validacion',
    ?string $titulo = null,
    ?string $badge = null
): void {
    $tipoNorm = strtolower(trim($tipo));
    $permitidos = ['http', '403', 'auth', 'validacion', 'bd', 'servidor'];
    if (!in_array($tipoNorm, $permitidos, true)) {
        $tipoNorm = 'servidor';
    }

    $_SESSION['flash_error']        = $mensaje;
    $_SESSION['flash_error_tipo']   = $tipoNorm;
    $_SESSION['flash_error_titulo'] = ($titulo !== null && trim($titulo) !== '')
        ? trim($titulo)
        : tituloPorDefectoTipoToto($tipoNorm);

    if ($badge !== null && trim($badge) !== '') {
        $_SESSION['flash_error_badge'] = trim($badge);
    } else {
        unset($_SESSION['flash_error_badge']);
    }
}

/**
 * Consume y limpia el mensaje de error flash almacenado en sesión.
 *
 * @return array{mensaje:string,titulo:string,tipo:string,badge:?string}|null
 */
function consumirFlashError(): ?array {
    if (!empty($_SESSION['flash_error']) && is_string($_SESSION['flash_error'])) {
        $tipo = (string)($_SESSION['flash_error_tipo'] ?? 'validacion');
        $datos = [
            'mensaje' => $_SESSION['flash_error'],
            'titulo'  => (string)($_SESSION['flash_error_titulo'] ?? tituloPorDefectoTipoToto($tipo)),
            'tipo'    => $tipo,
            'badge'   => isset($_SESSION['flash_error_badge']) ? (string)$_SESSION['flash_error_badge'] : null,
        ];
        unset(
            $_SESSION['flash_error'],
            $_SESSION['flash_error_tipo'],
            $_SESSION['flash_error_titulo'],
            $_SESSION['flash_error_badge'],
            $_SESSION['auth_error'],
            $_SESSION['panel_error']
        );
        return $datos;
    }

    // Compatibilidad con claves heredadas
    if (!empty($_SESSION['auth_error']) && is_string($_SESSION['auth_error'])) {
        $mensaje = $_SESSION['auth_error'];
        unset($_SESSION['auth_error']);
        return [
            'mensaje' => $mensaje,
            'titulo'  => tituloPorDefectoTipoToto('auth'),
            'tipo'    => 'auth',
            'badge'   => 'Autenticación',
        ];
    }

    if (!empty($_SESSION['panel_error']) && is_string($_SESSION['panel_error'])) {
        $mensaje = $_SESSION['panel_error'];
        unset($_SESSION['panel_error']);
        return [
            'mensaje' => $mensaje,
            'titulo'  => tituloPorDefectoTipoToto('validacion'),
            'tipo'    => 'validacion',
            'badge'   => 'Validación',
        ];
    }

    return null;
}

/**
 * Registra manejadores globales de errores, excepciones y fallos fatales (display_errors = 0).
 */
function registrarManejadoresGlobales(): void {
    @ini_set('display_errors', '0');
    @ini_set('display_startup_errors', '0');
    @ini_set('log_errors', '1');
    error_reporting(E_ALL);

    set_error_handler(static function (int $severidad, string $mensaje, string $archivo, int $linea): bool {
        if (!(error_reporting() & $severidad)) {
            return false;
        }
        error_log(sprintf('[HelpDesk CS][PHP Error %d] %s (%s:%d)', $severidad, $mensaje, $archivo, $linea));
        throw new ErrorException($mensaje, 0, $severidad, $archivo, $linea);
    });

    set_exception_handler(static function (Throwable $e): void {
        registrarError('ExcepcionNoControlada', $e);

        if (esErrorConexionBd($e)) {
            responderError(
                503,
                'No se pudo conectar con la base de datos en este momento. Intenta nuevamente en unos minutos.'
            );
        }

        responderError(
            500,
            'Ocurrió un error interno inesperado. Intenta nuevamente en unos minutos.'
        );
    });

    register_shutdown_function(static function (): void {
        $ultimo = error_get_last();
        if ($ultimo === null || !empty($GLOBALS['_helpdesk_respuesta_error_enviada'])) {
            return;
        }
        $fatales = [E_ERROR, E_PARSE, E_CORE_ERROR, E_COMPILE_ERROR, E_USER_ERROR];
        if (in_array($ultimo['type'], $fatales, true)) {
            error_log(sprintf(
                '[HelpDesk CS][Fatal %d] %s (%s:%d)',
                $ultimo['type'],
                $ultimo['message'],
                $ultimo['file'],
                $ultimo['line']
            ));
            responderError(
                500,
                'El sistema encontró un problema inesperado al procesar tu solicitud. Intenta nuevamente.'
            );
        }
    });
}

/**
 * Detecta si la petición espera JSON (scripts en /api/, Accept: application/json o AJAX).
 */
function esPeticionJson(): bool {
    $script = strtolower(str_replace('\\', '/', (string)($_SERVER['SCRIPT_NAME'] ?? '')));
    if (str_contains($script, '/api/')) {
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
 * Emite una respuesta controlada de error (JSON estructurado o página error.php) y finaliza.
 */
function responderError(
    int $codigoHttp,
    ?string $mensaje = null,
    ?string $titulo = null,
    ?string $errorTipo = null
): never {
    $GLOBALS['_helpdesk_respuesta_error_enviada'] = true;

    $catalogo = [
        400 => [
            'tipo'     => 'validacion',
            'etiqueta' => 'Error HTTP 400 · Validación',
            'titulo'   => 'Solicitud no válida o sesión de formulario expirada',
            'mensaje'  => 'Los datos enviados no son válidos o tu sesión de formulario expiró. Recarga la página e intenta nuevamente.',
        ],
        401 => [
            'tipo'     => 'auth',
            'etiqueta' => 'Error HTTP 401 · Autenticación',
            'titulo'   => 'Sesión expirada o no autenticada',
            'mensaje'  => 'Tu sesión expiró o debes iniciar sesión para continuar.',
        ],
        403 => [
            'tipo'     => '403',
            'etiqueta' => 'Error HTTP 403 · Permisos',
            'titulo'   => 'Acceso restringido: no tienes permisos para este recurso',
            'mensaje'  => 'Tu cuenta no cuenta con los permisos necesarios para acceder a este recurso.',
        ],
        404 => [
            'tipo'     => 'http',
            'etiqueta' => 'Error HTTP 404',
            'titulo'   => 'No encontramos la página o recurso solicitado',
            'mensaje'  => 'La página o el recurso que buscas no existe o ya no se encuentra disponible.',
        ],
        405 => [
            'tipo'     => 'http',
            'etiqueta' => 'Error HTTP 405',
            'titulo'   => 'Método HTTP no permitido',
            'mensaje'  => 'Esta acción solo puede ejecutarse mediante el formulario o método seguro correspondiente.',
        ],
        500 => [
            'tipo'     => 'servidor',
            'etiqueta' => 'Error HTTP 500',
            'titulo'   => 'Ocurrió un error interno en el servidor',
            'mensaje'  => 'Ocurrió un inconveniente inesperado al procesar tu solicitud. Intenta nuevamente en unos minutos.',
        ],
        503 => [
            'tipo'     => 'bd',
            'etiqueta' => 'Error 503 · Base de Datos',
            'titulo'   => 'Sin conexión con la base de datos MySQL',
            'mensaje'  => 'No se pudo conectar con la base de datos en este momento. Intenta nuevamente en unos minutos.',
        ],
    ];

    $meta          = $catalogo[$codigoHttp] ?? $catalogo[500];
    $tipoToto      = $errorTipo ?? ($meta['tipo'] ?? mapearTipoErrorHttp($codigoHttp));
    $etiquetaError = $meta['etiqueta'];
    $tituloError   = $titulo ?? $meta['titulo'];
    $mensajeError  = $mensaje ?? $meta['mensaje'];
    $baseRelativa  = rutaBaseApp();

    while (ob_get_level() > 0) {
        @ob_end_clean();
    }

    if (!headers_sent()) {
        http_response_code($codigoHttp);
    }

    if (esPeticionJson()) {
        if (!headers_sent()) {
            header('Content-Type: application/json; charset=utf-8');
        }
        echo json_encode([
            'ok'         => false,
            'exito'      => false,
            'codigo'     => $codigoHttp,
            'error_tipo' => $tipoToto,
            'titulo'     => $tituloError,
            'mensaje'    => $mensajeError,
        ], JSON_UNESCAPED_UNICODE);
        exit;
    }

    if (!headers_sent()) {
        header('Content-Type: text/html; charset=utf-8');
    }

    $vistaError = dirname(__DIR__) . DIRECTORY_SEPARATOR . 'error.php';
    if (is_file($vistaError)) {
        $renderizadoDesdeHandler = true;
        require $vistaError;
    } else {
        echo '<h1>Error ' . (int)$codigoHttp . '</h1><p>' . e($mensajeError) . '</p>';
    }
    exit;
}

/**
 * Determina si una excepción corresponde a un fallo de conexión o disponibilidad de MySQL.
 */
function esErrorConexionBd(Throwable $e): bool {
    if (class_exists('DatabaseConnectionException') && $e instanceof DatabaseConnectionException) {
        return true;
    }
    if ($e instanceof PDOException) {
        $sqlState   = (string)$e->getCode();
        $driverCode = (int)($e->errorInfo[1] ?? 0);
        if (in_array($sqlState, ['HY000', '08004', '08S01', '28000', '42000'], true)
            && in_array($driverCode, [1044, 1045, 1049, 2002, 2003, 2006, 2013], true)
        ) {
            return true;
        }
    }
    return $e->getPrevious() instanceof Throwable && esErrorConexionBd($e->getPrevious());
}

/**
 * Traduce errores PDO comunes (1062 duplicado, 1451/1452 FK) a mensajes amigables sin filtrar SQL.
 */
function mensajeErrorPdo(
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
 * Inicia sesión aplicando parámetros seguros de cookies compatibles con Laragon HTTP y Linux HTTPS.
 */
function iniciarSesionSegura(): void {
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
 * Obtiene el token CSRF de la sesión actual (generándolo con 256 bits si no existe).
 */
function obtenerTokenCsrf(): string {
    if (empty($_SESSION[CSRF_SESSION_KEY]) || !is_string($_SESSION[CSRF_SESSION_KEY])) {
        $_SESSION[CSRF_SESSION_KEY] = bin2hex(random_bytes(32));
    }
    return $_SESSION[CSRF_SESSION_KEY];
}

/**
 * Genera el campo oculto HTML con el token CSRF de la sesión.
 */
function campoCsrf(): string {
    return '<input type="hidden" name="csrf_token" value="' . e(obtenerTokenCsrf()) . '">';
}

/**
 * Valida el token CSRF recibido vía POST o cabecera X-CSRF-Token usando hash_equals().
 */
function validarCsrf(?string $tokenRecibido = null): bool {
    $tokenSesion = $_SESSION[CSRF_SESSION_KEY] ?? '';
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
function e(?string $valor): string {
    return htmlspecialchars((string)$valor, ENT_QUOTES, 'UTF-8');
}

/**
 * Registra un error interno en el log del servidor sin exponer trazas técnicas al navegador.
 */
function registrarError(string $contexto, Throwable $e): void {
    error_log(sprintf(
        '[HelpDesk CS][%s] %s (%s:%d)',
        $contexto,
        $e->getMessage(),
        $e->getFile(),
        $e->getLine()
    ));
}

/**
 * Devuelve banderas de rol normalizadas para el usuario autenticado actual.
 */
function obtenerRolesSesion(): array {
    $rolId     = (int)($_SESSION['usuario_rol_id'] ?? 1);
    $rolNombre = (string)($_SESSION['usuario_rol_nombre'] ?? 'Solicitante');
    $rolNorm   = strtolower(trim($rolNombre));

    $esAdmin       = ($rolId === 4) || in_array($rolNorm, ['administrador', 'admin'], true);
    $esSupervisor  = ($rolId === 2) || in_array($rolNorm, ['supervisor', 'supervisor de soporte'], true);
    $esTecnico     = ($rolId === 3) || in_array($rolNorm, ['tecnico', 'técnico', 'tecnico ti', 'técnico ti'], true);
    $esSolicitante = ($rolId === 1) || in_array($rolNorm, ['solicitante'], true);

    if (!$esAdmin && !$esSupervisor && !$esTecnico && !$esSolicitante) {
        $esSolicitante = true;
    }

    return [
        'rol_id'         => $rolId,
        'rol_nombre'     => $rolNombre,
        'rol_norm'       => $rolNorm,
        'es_admin'       => $esAdmin,
        'es_supervisor'  => $esSupervisor,
        'es_tecnico'     => $esTecnico,
        'es_solicitante' => $esSolicitante,
    ];
}

/**
 * Exige una sesión activa; si no existe redirige al login con mensaje flash claro.
 */
function exigirSesion(string $mensaje = 'Tu sesión expiró o debes iniciar sesión para continuar.'): void {
    if (empty($_SESSION['usuario_id'])) {
        guardarFlashError($mensaje, 'auth', 'Sesión requerida', 'Autenticación');
        header('Location: ' . rutaRaizRelativa() . 'login.php');
        exit;
    }
}

/**
 * Exige método HTTP POST; de lo contrario devuelve HTTP 405 controlado.
 */
function exigirPost(string $mensaje = 'Esta acción solo acepta solicitudes seguras enviadas desde el formulario (POST).'): void {
    if (($_SERVER['REQUEST_METHOD'] ?? 'GET') !== 'POST') {
        responderError(405, $mensaje);
    }
}

/**
 * Valida CSRF en una acción POST; si falla guarda alerta flash y redirige a la URL indicada.
 */
function exigirCsrfORedirigir(
    string $urlDestino,
    string $mensaje = 'Por seguridad, tu sesión de formulario expiró. Recarga la página e intenta nuevamente.'
): void {
    if (!validarCsrf()) {
        guardarFlashError($mensaje, 'validacion', 'Sesión de formulario expirada', 'Validación');
        header('Location: ' . $urlDestino);
        exit;
    }
}

/**
 * Exige rol Administrador; de lo contrario guarda error 403 en sesión y redirige al panel.
 */
function exigirRolAdminORedirigir(
    string $mensaje = 'Acceso denegado. Solo el Administrador puede realizar esta acción.',
    string $urlDestino = '../panel.php'
): void {
    $roles = obtenerRolesSesion();
    if (!$roles['es_admin']) {
        guardarFlashError($mensaje, '403', 'Acceso restringido', 'Error 403 · Permisos');
        header('Location: ' . $urlDestino);
        exit;
    }
}

/**
 * Registra una excepción en error_log y guarda el flash de TOTO adecuado (bd, validacion PDO o servidor).
 */
function registrarYGuardarErrorAccion(
    Throwable $e,
    string $contexto,
    string $mensajeFallback,
    string $tituloValidacion = 'No se pudo completar la acción',
    string $mensajeDuplicado = 'Ya existe un registro con esos datos.',
    string $mensajeReferencia = 'La referencia seleccionada ya no es válida o está en uso.'
): void {
    registrarError($contexto, $e);

    if (esErrorConexionBd($e)) {
        guardarFlashError(
            'No se pudo conectar con la base de datos en este momento. Intenta nuevamente en unos minutos.',
            'bd',
            'Sin conexión con la base de datos MySQL',
            'Error 503 · Base de Datos'
        );
        return;
    }

    if ($e instanceof PDOException) {
        $sqlState   = (string)$e->getCode();
        $driverCode = (int)($e->errorInfo[1] ?? 0);
        $esRestriccion = ($sqlState === '23000') || in_array($driverCode, [1062, 1451, 1452], true);

        if ($esRestriccion) {
            guardarFlashError(
                mensajeErrorPdo($e, $mensajeFallback, $mensajeDuplicado, $mensajeReferencia),
                'validacion',
                $tituloValidacion,
                'Validación'
            );
            return;
        }

        guardarFlashError(
            $mensajeFallback,
            'servidor',
            'Ocurrió un error interno en el servidor',
            'Error HTTP 500'
        );
        return;
    }

    guardarFlashError(
        $mensajeFallback,
        'servidor',
        'Ocurrió un error interno en el servidor',
        'Error HTTP 500'
    );
}

/**
 * Añade cache-busting automático (?v=<filemtime>) a un asset local si existe en disco.
 */
function asset_url(string $ruta): string {
    $limpia       = ltrim(str_replace('\\', '/', $ruta), '/');
    $rutaSinQuery = explode('?', $limpia, 2)[0];
    $rutaCompleta = __DIR__ . '/../' . $rutaSinQuery;

    if ($rutaSinQuery !== '' && is_file($rutaCompleta)) {
        $mtime = @filemtime($rutaCompleta);
        if ($mtime !== false) {
            return $rutaSinQuery . '?v=' . $mtime;
        }
    }

    return $ruta;
}

/**
 * Traduce códigos nativos de $_FILES['...']['error'] a mensajes claros para el usuario.
 */
function mensajeErrorSubida(int $codigoError): string {
    return match ($codigoError) {
        UPLOAD_ERR_INI_SIZE, UPLOAD_ERR_FORM_SIZE =>
            'El archivo adjunto excede el tamaño máximo permitido (5 MB).',
        UPLOAD_ERR_PARTIAL =>
            'La carga del archivo se interrumpió antes de completarse. Intenta subirlo nuevamente.',
        UPLOAD_ERR_NO_TMP_DIR, UPLOAD_ERR_CANT_WRITE, UPLOAD_ERR_EXTENSION =>
            'El servidor no pudo recibir temporalmente el archivo adjunto. Intenta nuevamente más tarde.',
        default =>
            'No fue posible procesar el archivo adjunto. Verifica el archivo e intenta nuevamente.',
    };
}
