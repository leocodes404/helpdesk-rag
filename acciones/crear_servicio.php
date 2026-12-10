<?php
// acciones/crear_servicio.php - Registra un nuevo servicio TI (Solo Admin, POST + CSRF)
require_once __DIR__ . '/../includes/seguridad.php';
registrarManejadoresGlobales();
iniciarSesionSegura();
exigirSesion();
exigirPost('La administración de catálogos solo acepta solicitudes seguras (POST) desde el panel.');
exigirRolAdminORedirigir('Acceso denegado. Solo el Administrador puede modificar catálogos.');
exigirCsrfORedirigir('../panel.php#modulo-catalogos');

$nombre      = trim((string)($_POST['nombre_servicio'] ?? ''));
$descripcion = trim((string)($_POST['descripcion_servicio'] ?? ''));

if ($nombre === '' || mb_strlen($nombre) > 100) {
    guardarFlashError('El nombre del servicio es obligatorio (máximo 100 caracteres).', 'validacion', 'Nombre de servicio inválido', 'Validación');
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
} catch (Throwable $e) {
    registrarYGuardarErrorAccion(
        $e,
        'acciones/crear_servicio',
        'Ocurrió un error interno al registrar el servicio. Intenta nuevamente.',
        'No se pudo registrar el servicio',
        'Ya existe un servicio registrado con ese nombre.'
    );
}

header('Location: ../panel.php#modulo-catalogos');
exit;
