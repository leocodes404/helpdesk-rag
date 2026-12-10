<?php
// acciones/crear_estado.php - Registra un nuevo estado de ticket (Solo Admin, POST + CSRF)
require_once __DIR__ . '/../includes/seguridad.php';
registrarManejadoresGlobales();
iniciarSesionSegura();
exigirSesion();
exigirPost('La administración de catálogos solo acepta solicitudes seguras (POST) desde el panel.');
exigirRolAdminORedirigir('Acceso denegado. Solo el Administrador puede modificar catálogos.');
exigirCsrfORedirigir('../panel.php#modulo-catalogos');

$nombre = trim((string)($_POST['nombre_estado'] ?? ''));
if ($nombre === '' || mb_strlen($nombre) > 50) {
    guardarFlashError('El nombre del estado es obligatorio (máximo 50 caracteres).', 'validacion', 'Nombre de estado inválido', 'Validación');
    header('Location: ../panel.php#modulo-catalogos');
    exit;
}

require_once __DIR__ . '/../config/conexion.php';

try {
    $pdo = obtenerConexion();
    $stmt = $pdo->prepare("INSERT INTO Estados (nombre) VALUES (:nombre)");
    $stmt->execute([':nombre' => $nombre]);
    $_SESSION['panel_exito'] = 'Estado de ticket registrado correctamente.';
} catch (Throwable $e) {
    registrarYGuardarErrorAccion(
        $e,
        'acciones/crear_estado',
        'Ocurrió un error interno al registrar el estado. Intenta nuevamente.',
        'No se pudo registrar el estado',
        'Ya existe un estado registrado con ese nombre.'
    );
}

header('Location: ../panel.php#modulo-catalogos');
exit;
