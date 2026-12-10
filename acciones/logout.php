<?php
// acciones/logout.php - Cierre de sesión seguro vía POST + CSRF
require_once __DIR__ . '/../includes/seguridad.php';
registrarManejadoresGlobales();
iniciarSesionSegura();
exigirPost('El cierre de sesión debe ejecutarse de forma segura desde el botón Cerrar sesión del panel.');

if (!validarCsrf()) {
    guardarFlashError(
        'Por seguridad, tu sesión de formulario expiró. Recarga la página e intenta cerrar sesión nuevamente.',
        'validacion',
        'Sesión de formulario expirada',
        'Validación'
    );
    header('Location: ../panel.php');
    exit;
}

$_SESSION = [];

if (ini_get('session.use_cookies')) {
    $params = session_get_cookie_params();
    setcookie(
        session_name(),
        '',
        time() - 42000,
        $params['path'],
        $params['domain'],
        $params['secure'],
        $params['httponly']
    );
}

session_destroy();
header('Location: ../login.php');
exit;
