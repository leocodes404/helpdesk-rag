<?php
// acciones/cambiar_estado_usuario.php - Activa/Desactiva usuario (Solo Admin, POST + CSRF)
require_once __DIR__ . '/../includes/seguridad.php';
registrarManejadoresGlobales();
iniciarSesionSegura();
exigirSesion();
exigirPost('La gestión de usuarios solo acepta solicitudes seguras (POST) desde el panel.');
exigirRolAdminORedirigir('Acceso denegado. Solo el Administrador puede gestionar usuarios.');
exigirCsrfORedirigir('../panel.php#modulo-usuarios');

$idUsuario = (int)($_POST['id_usuario'] ?? 0);
if ($idUsuario <= 0) {
    guardarFlashError('Identificador de usuario no válido.', 'validacion', 'Usuario no válido', 'Validación');
    header('Location: ../panel.php#modulo-usuarios');
    exit;
}

if ($idUsuario === (int)$_SESSION['usuario_id']) {
    guardarFlashError('No puedes desactivar tu propia cuenta en sesión.', 'validacion', 'Acción no permitida', 'Validación');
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
    registrarYGuardarErrorAccion(
        $e,
        'acciones/cambiar_estado_usuario',
        'Ocurrió un error interno al actualizar el estado del usuario. Intenta nuevamente.',
        'No se pudo actualizar el usuario'
    );
}

header('Location: ../panel.php#modulo-usuarios');
exit;
