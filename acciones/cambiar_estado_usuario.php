<?php
// acciones/cambiar_estado_usuario.php - Activa/Desactiva usuario (Solo Admin, POST + CSRF)
require_once __DIR__ . '/../includes/seguridad.php';
registrarManejadoresGlobales();
iniciarSesionSegura();
exigirSesion();
exigirPost('La gestión de usuarios solo acepta solicitudes seguras (POST) desde el panel.');

$roles = obtenerRolesSesion();
if (!$roles['es_admin']) {
    $_SESSION['panel_error'] = 'Acceso denegado. Solo el Administrador puede gestionar usuarios.';
    header('Location: ../panel.php');
    exit;
}

if (!validarCsrf()) {
    $_SESSION['panel_error'] = 'Por seguridad, tu sesión de formulario expiró. Recarga la página e intenta nuevamente.';
    header('Location: ../panel.php#modulo-usuarios');
    exit;
}

$idUsuario = (int)($_POST['id_usuario'] ?? 0);
if ($idUsuario <= 0) {
    $_SESSION['panel_error'] = 'Identificador de usuario no válido.';
    header('Location: ../panel.php#modulo-usuarios');
    exit;
}

if ($idUsuario === (int)$_SESSION['usuario_id']) {
    $_SESSION['panel_error'] = 'No puedes desactivar tu propia cuenta en sesión.';
    header('Location: ../panel.php#modulo-usuarios');
    exit;
}

require_once __DIR__ . '/../config/conexion.php';

try {
    $pdo = obtenerConexion();
    $stmt = $pdo->prepare("UPDATE Usuarios SET estado = IF(estado = 'Activo', 'Inactivo', 'Activo') WHERE id = :id");
    $stmt->execute([':id' => $idUsuario]);
    $_SESSION['panel_exito'] = 'Estado del usuario actualizado.';
} catch (Throwable $e) {
    if (esErrorConexionBd($e)) {
        throw $e;
    }
    registrarError('acciones/cambiar_estado_usuario', $e);
    $_SESSION['panel_error'] = 'No se pudo actualizar el estado del usuario.';
}

header('Location: ../panel.php#modulo-usuarios');
exit;
