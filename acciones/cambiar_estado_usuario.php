<?php
// acciones/cambiar_estado_usuario.php - Activa/Desactiva usuario (Solo Admin, POST + CSRF)
require_once __DIR__ . '/../includes/seguridad.php';
registrarManejadoresGlobales();
iniciarSesionSegura();
exigirSesion();
exigirPost('La gestión de usuarios solo acepta solicitudes seguras (POST) desde el panel.');

$roles = obtenerRolesSesion();
if (!$roles['es_admin']) {
    guardarFlashError(
        'Acceso denegado. Solo el Administrador puede gestionar usuarios.',
        '403',
        'Acceso restringido',
        'Error 403 · Permisos'
    );
    header('Location: ../panel.php');
    exit;
}

if (!validarCsrf()) {
    guardarFlashError(
        'Por seguridad, tu sesión de formulario expiró. Recarga la página e intenta nuevamente.',
        'validacion',
        'Sesión de formulario expirada',
        'Validación'
    );
    header('Location: ../panel.php#modulo-usuarios');
    exit;
}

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
    registrarError('acciones/cambiar_estado_usuario', $e);
    if (esErrorConexionBd($e)) {
        guardarFlashError(
            'No se pudo conectar con la base de datos en este momento. Intenta nuevamente en unos minutos.',
            'bd',
            'Sin conexión con la base de datos MySQL',
            'Error 503 · Base de Datos'
        );
    } else {
        guardarFlashError(
            'Ocurrió un error interno al actualizar el estado del usuario. Intenta nuevamente.',
            'servidor',
            'Ocurrió un error interno en el servidor',
            'Error HTTP 500'
        );
    }
}

header('Location: ../panel.php#modulo-usuarios');
exit;
