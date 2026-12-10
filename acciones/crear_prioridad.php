<?php
// acciones/crear_prioridad.php - Registra un nivel de prioridad (Solo Admin, POST + CSRF)
require_once __DIR__ . '/../includes/seguridad.php';
registrarManejadoresGlobales();
iniciarSesionSegura();
exigirSesion();
exigirPost('La administración de catálogos solo acepta solicitudes seguras (POST) desde el panel.');
exigirRolAdminORedirigir('Acceso denegado. Solo el Administrador puede modificar catálogos.');
exigirCsrfORedirigir('../panel.php#modulo-catalogos');

$nivel    = trim((string)($_POST['nombre_prioridad'] ?? ''));
$horasSla = (int)($_POST['horas_sla'] ?? 0);
$color    = strtoupper(trim((string)($_POST['color_prioridad'] ?? '#2563EB')));

if ($nivel === '' || mb_strlen($nivel) > 30 || $horasSla <= 0 || $horasSla > 720) {
    guardarFlashError('Ingresa un nombre de prioridad válido y un SLA entre 1 y 720 horas.', 'validacion', 'Datos de prioridad inválidos', 'Validación');
    header('Location: ../panel.php#modulo-catalogos');
    exit;
}

if (!preg_match('/^#[0-9A-F]{6}$/', $color)) {
    $color = '#2563EB';
}

require_once __DIR__ . '/../config/conexion.php';

try {
    $pdo = obtenerConexion();
    $stmt = $pdo->prepare("INSERT INTO Prioridades (nivel, tiempoResolucionHoras, color) VALUES (:nivel, :horas, :color)");
    $stmt->execute([
        ':nivel' => $nivel,
        ':horas' => $horasSla,
        ':color' => $color,
    ]);
    $_SESSION['panel_exito'] = 'Nivel de prioridad registrado correctamente.';
} catch (Throwable $e) {
    registrarYGuardarErrorAccion(
        $e,
        'acciones/crear_prioridad',
        'Ocurrió un error interno al registrar la prioridad. Intenta nuevamente.',
        'No se pudo registrar la prioridad',
        'Ya existe una prioridad registrada con ese nivel.'
    );
}

header('Location: ../panel.php#modulo-catalogos');
exit;
