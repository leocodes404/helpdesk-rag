<?php
// acciones/crear_servicio.php - Registra un nuevo servicio TI (Solo Admin, POST + CSRF)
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

$nombre      = trim((string)($_POST['nombre_servicio'] ?? ''));
$descripcion = trim((string)($_POST['descripcion_servicio'] ?? ''));

if ($nombre === '' || mb_strlen($nombre) > 100) {
    $_SESSION['panel_error'] = 'El nombre del servicio es obligatorio (máximo 100 caracteres).';
    header('Location: ../panel.php#modulo-catalogos');
    exit;
}

require_once __DIR__ . '/../config/conexion.php';

try {
    $pdo = obtenerConexion();
    $stmt = $pdo->prepare("INSERT INTO Servicios (nombre, descripcion, estado) VALUES (:nombre, :descripcion, 'Activo')");
    $stmt->execute([
        ':nombre'      => $nombre,
        ':descripcion' => $descripcion !== '' ? $descripcion : null,
    ]);
    $_SESSION['panel_exito'] = 'Servicio TI registrado correctamente.';
} catch (PDOException $e) {
    if (esErrorConexionBd($e)) {
        throw $e;
    }
    registrarError('acciones/crear_servicio', $e);
    $_SESSION['panel_error'] = mensajeErrorPdo(
        $e,
        'No se pudo registrar el servicio. Intenta nuevamente.',
        'Ya existe un servicio registrado con ese nombre.'
    );
} catch (Throwable $e) {
    if (esErrorConexionBd($e)) {
        throw $e;
    }
    registrarError('acciones/crear_servicio', $e);
    $_SESSION['panel_error'] = 'No se pudo registrar el servicio. Intenta nuevamente.';
}

header('Location: ../panel.php#modulo-catalogos');
exit;
