<?php
// error.php - Página reutilizable de errores HTTP con mascota TOTO (400, 401, 403, 404, 405, 500, 503)

require_once __DIR__ . '/includes/toto_error.php';

if (empty($renderizadoDesdeHandler)) {
    require_once __DIR__ . '/includes/seguridad.php';
    registrarManejadoresGlobales();
    iniciarSesionSegura();

    $codigosPermitidos = [400, 401, 403, 404, 405, 500, 503];
    $codigoDetectado   = isset($_GET['codigo'])
        ? (int)$_GET['codigo']
        : (isset($_SERVER['REDIRECT_STATUS']) ? (int)$_SERVER['REDIRECT_STATUS'] : 404);
    $codigoHttp = in_array($codigoDetectado, $codigosPermitidos, true) ? $codigoDetectado : 404;

    $catalogo = [
        400 => [
            'validacion',
            'Error HTTP 400 · Validación',
            'Solicitud no válida o sesión de formulario expirada',
            'Los datos enviados no son válidos o tu sesión de formulario expiró. Recarga la página e intenta nuevamente.',
        ],
        401 => [
            'auth',
            'Error HTTP 401 · Autenticación',
            'Sesión expirada o no autenticada',
            'Tu sesión expiró o debes iniciar sesión para continuar.',
        ],
        403 => [
            '403',
            'Error HTTP 403 · Permisos',
            'Acceso restringido: no tienes permisos para este recurso',
            'Tu cuenta no cuenta con los permisos necesarios para acceder a este recurso.',
        ],
        404 => [
            'http',
            'Error HTTP 404',
            'No encontramos la página o recurso solicitado',
            'La página o el recurso que buscas no existe o ya no se encuentra disponible.',
        ],
        405 => [
            'http',
            'Error HTTP 405',
            'Método HTTP no permitido',
            'Esta acción solo puede ejecutarse mediante el formulario seguro correspondiente (POST).',
        ],
        500 => [
            'servidor',
            'Error HTTP 500',
            'Ocurrió un error interno en el servidor',
            'Ocurrió un inconveniente al procesar tu solicitud. Intenta nuevamente en unos minutos.',
        ],
        503 => [
            'bd',
            'Error 503 · Base de Datos',
            'Sin conexión con la base de datos MySQL',
            'No se pudo conectar con la base de datos en este momento. Intenta nuevamente en unos minutos.',
        ],
    ];

    [$tipoToto, $etiquetaError, $tituloError, $mensajeError] = $catalogo[$codigoHttp];
    $baseRelativa = rutaBaseApp();

    if (!headers_sent()) {
        http_response_code($codigoHttp);
    }
}

$codigoHttp    = isset($codigoHttp) ? (int)$codigoHttp : 500;
$tipoToto      = isset($tipoToto) ? (string)$tipoToto : (function_exists('mapearTipoErrorHttp') ? mapearTipoErrorHttp($codigoHttp) : 'servidor');
$tituloError   = $tituloError ?? 'Ocurrió un error interno en el servidor';
$mensajeError  = $mensajeError ?? 'No pudimos completar tu solicitud en este momento. Intenta nuevamente en unos instantes.';
$etiquetaError = $etiquetaError ?? ('Error HTTP ' . $codigoHttp);
$baseRelativa  = $baseRelativa ?? (function_exists('rutaBaseApp') ? rutaBaseApp() : '');
$baseEsc       = htmlspecialchars($baseRelativa, ENT_QUOTES, 'UTF-8');

$haySesion     = !empty($_SESSION['usuario_id']);
$rutaAccion    = $haySesion ? $baseRelativa . 'panel.php' : $baseRelativa . 'index.php';
$textoAccion   = $haySesion ? 'Volver al panel' : 'Volver al inicio';
$rutaAccionEsc = htmlspecialchars($rutaAccion, ENT_QUOTES, 'UTF-8');
$textoAccionEsc = htmlspecialchars($textoAccion, ENT_QUOTES, 'UTF-8');

$accionesHtml = '<a href="' . $rutaAccionEsc . '" class="btn-google">' . $textoAccionEsc . '</a>'
    . '<button type="button" class="btn-blanco-secundario" onclick="window.location.reload();">Reintentar</button>';

if ($haySesion) {
    $accionesHtml .= '<a href="' . $baseEsc . 'index.php" class="btn-blanco-secundario">Ir al inicio</a>';
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Error <?= $codigoHttp ?> - HelpDesk</title>
    <link rel="icon" type="image/png" href="<?= htmlspecialchars($baseRelativa . asset_url('assets/img/LogoHelpDesk.png'), ENT_QUOTES, 'UTF-8') ?>">

    <script>
        (function() {
            const saved = localStorage.getItem('helpdesk-theme');
            const theme = saved || (window.matchMedia('(prefers-color-scheme: dark)').matches ? 'dark' : 'light');
            document.documentElement.setAttribute('data-theme', theme);
        })();
    </script>

    <link rel="stylesheet" href="<?= htmlspecialchars($baseRelativa . asset_url('assets/css/theme.css'), ENT_QUOTES, 'UTF-8') ?>">
    <link rel="stylesheet" href="<?= htmlspecialchars($baseRelativa . asset_url('assets/css/estilos.css'), ENT_QUOTES, 'UTF-8') ?>">
    <link rel="stylesheet" href="<?= htmlspecialchars($baseRelativa . asset_url('assets/css/toto-errores.css'), ENT_QUOTES, 'UTF-8') ?>">
</head>
<body class="pagina-publica">
    <svg class="public-bg-curves" viewBox="0 0 1440 900" preserveAspectRatio="none" aria-hidden="true">
        <path d="M-40 160 C 160 220, 220 420, 40 620 C -20 690, 80 820, 220 880" fill="none" stroke="#2456B8" stroke-opacity="0.16" stroke-width="2" />
        <path d="M1480 140 C 1280 220, 1240 430, 1410 610 C 1470 680, 1360 820, 1220 880" fill="none" stroke="#2456B8" stroke-opacity="0.16" stroke-width="2" />
    </svg>

    <header class="seguimiento-topbar">
        <div class="seguimiento-topbar-inner">
            <a href="<?= $baseEsc ?>index.php" class="topbar-brand topbar-brand-lg" title="HelpDesk">
                <img src="<?= htmlspecialchars($baseRelativa . asset_url('assets/img/LogoTitulo.png'), ENT_QUOTES, 'UTF-8') ?>" alt="HelpDesk" class="logo-light">
                <img src="<?= htmlspecialchars($baseRelativa . asset_url('assets/img/LogoTitulo-dark.png'), ENT_QUOTES, 'UTF-8') ?>" alt="HelpDesk" class="logo-dark">
            </a>

            <button type="button" class="theme-toggle-btn theme-pill-switch" aria-label="Cambiar tema claro u oscuro" aria-pressed="false" title="Cambiar tema">
                <span class="theme-switch-thumb" aria-hidden="true">
                    <svg class="theme-icon-sun" width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round">
                        <circle cx="12" cy="12" r="5"></circle>
                        <line x1="12" y1="1" x2="12" y2="3"></line>
                        <line x1="12" y1="21" x2="12" y2="23"></line>
                        <line x1="4.22" y1="4.22" x2="5.64" y2="5.64"></line>
                        <line x1="18.36" y1="18.36" x2="19.78" y2="19.78"></line>
                        <line x1="1" y1="12" x2="3" y2="12"></line>
                        <line x1="21" y1="12" x2="23" y2="12"></line>
                        <line x1="4.22" y1="19.78" x2="5.64" y2="18.36"></line>
                        <line x1="18.36" y1="5.64" x2="19.78" y2="4.22"></line>
                    </svg>
                    <svg class="theme-icon-moon" width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round">
                        <path d="M21 12.79A9 9 0 1 1 11.21 3 7 7 0 0 0 21 12.79z"></path>
                    </svg>
                </span>
                <span class="theme-switch-text">Light Mode</span>
            </button>
        </div>
    </header>

    <main class="contenedor-publico contenedor-seguimiento">
        <?= render_toto_error($tipoToto, $tituloError, $mensajeError, $etiquetaError, 'hero', $accionesHtml) ?>
    </main>

    <script src="<?= htmlspecialchars($baseRelativa . asset_url('assets/js/theme.js'), ENT_QUOTES, 'UTF-8') ?>"></script>
</body>
</html>
