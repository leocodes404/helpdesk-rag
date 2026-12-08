<?php
// acciones/crear_estado.php - Registra un nuevo estado de ticket (Solo Admin, POST + CSRF)
require_once __DIR__ . '/../includes/seguridad.php';
registrarManejadoresGlobales();
iniciarSesionSegura();
exigirSesion();
exigirPost('La administración de catálogos solo acepta solicitudes seguras (POST) desde el panel.');

$roles = obtenerRolesSesion();
if (!$roles['es_admin']) {
    $_SESSION['panel_error'] = 'Acceso denegado. Solo el Administrador puede modificar catálogos.';
    header('Location: ../panel.php');
    exit;
}

if (!validarCsrf()) {
    $_SESSION['panel_error'] = 'Por seguridad, tu sesión de formulario expiró. Recarga la página e intenta nuevamente.';
    header('Location: ../panel.php#modulo-catalogos');
    exit;
}

$nombre = trim((string)($_POST['nombre_estado'] ?? ''));
if ($nombre === '' || mb_strlen($nombre) > 50) {
    $_SESSION['panel_error'] = 'El nombre del estado es obligatorio (máximo 50 caracteres).';
    header('Location: ../panel.php#modulo-catalogos');
    exit;
}

require_once __DIR__ . '/../config/conexion.php';

try {
    $pdo = obtenerConexion();
    $stmt = $pdo->prepare("INSERT INTO Estados (nombre) VALUES (:nombre)");
    $stmt->execute([':nombre' => $nombre]);
    $_SESSION['panel_exito'] = 'Estado de ticket registrado correctamente.';
} catch (PDOException $e) {
    if (esErrorConexionBd($e)) {
        throw $e;
    }
    registrarError('acciones/crear_estado', $e);
    $_SESSION['panel_error'] = mensajeErrorPdo(
        $e,
        'No se pudo registrar el estado. Intenta nuevamente.',
        'Ya existe un estado registrado con ese nombre.'
    );
} catch (Throwable $e) {
    if (esErrorConexionBd($e)) {
        throw $e;
    }
    registrarError('acciones/crear_estado', $e);
    $_SESSION['panel_error'] = 'No se pudo registrar el estado. Intenta nuevamente.';
}

header('Location: ../panel.php#modulo-catalogos');
exit;
