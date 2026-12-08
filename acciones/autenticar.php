<?php
// acciones/autenticar.php - Procesa inicio de sesión (POST + CSRF + password_verify)
require_once __DIR__ . '/../includes/seguridad.php';
registrarManejadoresGlobales();
iniciarSesionSegura();
exigirPost('El inicio de sesión solo acepta solicitudes enviadas desde el formulario de acceso (POST).');

if (!validarCsrf()) {
    $_SESSION['auth_error'] = 'Por seguridad, tu sesión de formulario expiró. Recarga la página e intenta nuevamente.';
    $_SESSION['auth_tab']   = 'login';
    header('Location: ../login.php');
    exit;
}

$correo = strtolower(trim((string)($_POST['correo'] ?? '')));
$clave  = (string)($_POST['clave'] ?? '');

if ($correo === '' || $clave === '') {
    $_SESSION['auth_error'] = 'Por favor ingresa tu correo electrónico y contraseña.';
    $_SESSION['auth_tab']   = 'login';
    $_SESSION['auth_email'] = $correo;
    header('Location: ../login.php');
    exit;
}

if (!filter_var($correo, FILTER_VALIDATE_EMAIL)) {
    $_SESSION['auth_error'] = 'Ingresa un correo electrónico con formato válido.';
    $_SESSION['auth_tab']   = 'login';
    $_SESSION['auth_email'] = $correo;
    header('Location: ../login.php');
    exit;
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

    $hashValido = ($usuario !== null)
        && (($usuario['estado'] ?? '') === 'Activo')
        && is_string($usuario['password_hash'] ?? null)
        && password_verify($clave, $usuario['password_hash']);

    if (!$hashValido) {
        $_SESSION['auth_error'] = 'Credenciales inválidas o cuenta inactiva. Verifica tu correo y contraseña.';
        $_SESSION['auth_tab']   = 'login';
        $_SESSION['auth_email'] = $correo;
        header('Location: ../login.php');
        exit;
    }

    session_regenerate_id(true);
    $_SESSION['usuario_id']         = (int)$usuario['id'];
    $_SESSION['usuario_nombre']     = trim($usuario['nombre'] . ' ' . $usuario['apellido']);
    $_SESSION['usuario_correo']     = $usuario['email'];
    $_SESSION['usuario_rol_id']     = (int)$usuario['id_Rol'];
    $_SESSION['usuario_rol_nombre'] = $usuario['rol_nombre'] ?? 'Solicitante';

    header('Location: ../panel.php');
    exit;
} catch (Throwable $e) {
    if (esErrorConexionBd($e)) {
        throw $e;
    }
    registrarError('acciones/autenticar', $e);
    $_SESSION['auth_error'] = 'No fue posible procesar el inicio de sesión. Intenta nuevamente.';
    $_SESSION['auth_tab']   = 'login';
    $_SESSION['auth_email'] = $correo;
    header('Location: ../login.php');
    exit;
}
