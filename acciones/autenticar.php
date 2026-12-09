<?php
// acciones/autenticar.php - Procesa inicio de sesión (POST + CSRF + rate limit progresivo + password_verify)
require_once __DIR__ . '/../includes/seguridad.php';
require_once __DIR__ . '/../includes/rate_limit_login.php';
registrarManejadoresGlobales();
iniciarSesionSegura();
exigirPost('El inicio de sesión solo acepta solicitudes enviadas desde el formulario de acceso (POST).');

$redirigirLogin = static function (string $mensaje, string $tipo, string $titulo, ?string $badge = null, string $correo = ''): never {
    guardarFlashError($mensaje, $tipo, $titulo, $badge);
    $_SESSION['auth_tab']   = 'login';
    $_SESSION['auth_email'] = $correo;
    header('Location: ../login.php');
    exit;
};

$redirigirBloqueado = static function (int $segundosRestantes, string $correo): never {
    guardarFlashError(
        'Demasiados intentos fallidos. Por seguridad, espera antes de volver a intentar.',
        'auth',
        'Acceso bloqueado temporalmente',
        'Bloqueo temporal'
    );
    $_SESSION['flash_bloqueo_segundos'] = max(1, $segundosRestantes);
    $_SESSION['flash_bloqueo_correo']   = $correo;
    $_SESSION['login_correo_bloqueo']   = $correo;
    $_SESSION['auth_tab']               = 'login';
    $_SESSION['auth_email']             = $correo;
    header('Location: ../login.php');
    exit;
};

if (!validarCsrf()) {
    $redirigirLogin(
        'Por seguridad, tu sesión de formulario expiró. Recarga la página e intenta nuevamente.',
        'validacion',
        'Sesión de formulario expirada',
        'Validación'
    );
}

$correo = strtolower(trim((string)($_POST['correo'] ?? '')));
$clave  = (string)($_POST['clave'] ?? '');

if ($correo === '' || $clave === '') {
    $redirigirLogin(
        'Por favor ingresa tu correo electrónico y contraseña.',
        'validacion',
        'Campos incompletos',
        'Validación',
        $correo
    );
}

if (!filter_var($correo, FILTER_VALIDATE_EMAIL)) {
    $redirigirLogin(
        'Ingresa un correo electrónico con formato válido.',
        'validacion',
        'Correo no válido',
        'Validación',
        $correo
    );
}

// Verificar bloqueo temporal progresivo ANTES de consultar MySQL / password_verify()
$ipCliente    = login_obtener_ip_cliente();
$estadoLimite = login_obtener_estado($correo, $ipCliente);
if ($estadoLimite['bloqueado']) {
    $redirigirBloqueado((int)$estadoLimite['segundos_restantes'], $correo);
}

require_once __DIR__ . '/../config/conexion.php';

try {
    $pdo = obtenerConexion();
    $stmt = $pdo->prepare(
        "SELECT u.id, u.id_Rol, u.nombre, u.apellido, u.email, u.password_hash, u.estado,
                COALESCE(r.nombre, 'Solicitante') AS rol_nombre
         FROM Usuarios u
         LEFT JOIN Roles r ON u.id_Rol = r.id
         WHERE u.email = :correo
         LIMIT 1"
    );
    $stmt->execute([':correo' => $correo]);
    $usuario = $stmt->fetch(PDO::FETCH_ASSOC) ?: null;

    $claveValida = ($usuario !== null)
        && is_string($usuario['password_hash'] ?? null)
        && password_verify($clave, $usuario['password_hash']);

    if (!$claveValida) {
        $nuevoEstado = login_registrar_fallo($correo, $ipCliente);
        if ($nuevoEstado['bloqueado']) {
            $redirigirBloqueado((int)$nuevoEstado['segundos_restantes'], $correo);
        }

        $intentos          = (int)$nuevoEstado['intentos'];
        $intentosRestantes = (int)$nuevoEstado['intentos_restantes'];
        if ($intentos >= 3 && $intentosRestantes > 0) {
            $aviso = $intentosRestantes === 1
                ? 'Te queda 1 intento antes del bloqueo temporal.'
                : "Te quedan {$intentosRestantes} intentos antes del bloqueo temporal.";
            $mensajeFallo = 'Correo o contraseña incorrectos. ' . $aviso;
        } else {
            $mensajeFallo = 'Correo o contraseña incorrectos. Vuelve a intentar.';
        }

        $redirigirLogin(
            $mensajeFallo,
            'auth',
            'Credenciales incorrectas',
            'Autenticación',
            $correo
        );
    }

    if (($usuario['estado'] ?? '') !== 'Activo') {
        $redirigirLogin(
            'Tu cuenta se encuentra inactiva. Comunícate con un administrador de soporte TI.',
            'auth',
            'Cuenta inactiva',
            'Autenticación',
            $correo
        );
    }

    // Acceso exitoso: limpiar historial de intentos fallidos y regenerar sesión
    login_limpiar_intentos($correo, $ipCliente);
    unset(
        $_SESSION['flash_bloqueo_segundos'],
        $_SESSION['flash_bloqueo_correo'],
        $_SESSION['login_correo_bloqueo']
    );

    session_regenerate_id(true);
    $_SESSION['usuario_id']         = (int)$usuario['id'];
    $_SESSION['usuario_nombre']     = trim($usuario['nombre'] . ' ' . $usuario['apellido']);
    $_SESSION['usuario_correo']     = $usuario['email'];
    $_SESSION['usuario_rol_id']     = (int)$usuario['id_Rol'];
    $_SESSION['usuario_rol_nombre'] = $usuario['rol_nombre'] ?? 'Solicitante';

    header('Location: ../panel.php');
    exit;
} catch (Throwable $e) {
    registrarError('acciones/autenticar', $e);
    if (esErrorConexionBd($e)) {
        $redirigirLogin(
            'No se pudo conectar con la base de datos en este momento. Intenta nuevamente en unos minutos.',
            'bd',
            'Sin conexión con la base de datos MySQL',
            'Error 503 · Base de Datos',
            $correo
        );
    }
    $redirigirLogin(
        'No fue posible procesar el inicio de sesión por un error interno. Intenta nuevamente.',
        'servidor',
        'Ocurrió un error interno en el servidor',
        'Error HTTP 500',
        $correo
    );
}

