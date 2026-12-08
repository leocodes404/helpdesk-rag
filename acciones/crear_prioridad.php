<?php
// acciones/crear_prioridad.php - Registra un nivel de prioridad (Solo Admin, POST + CSRF)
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

$nivel    = trim((string)($_POST['nombre_prioridad'] ?? ''));
$horasSla = (int)($_POST['horas_sla'] ?? 0);
$color    = strtoupper(trim((string)($_POST['color_prioridad'] ?? '#2563EB')));

if ($nivel === '' || mb_strlen($nivel) > 30 || $horasSla <= 0 || $horasSla > 720) {
    $_SESSION['panel_error'] = 'Ingresa un nombre de prioridad válido y un SLA entre 1 y 720 horas.';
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
} catch (PDOException $e) {
    if (esErrorConexionBd($e)) {
        throw $e;
    }
    registrarError('acciones/crear_prioridad', $e);
    $_SESSION['panel_error'] = mensajeErrorPdo(
        $e,
        'No se pudo registrar la prioridad. Intenta nuevamente.',
        'Ya existe una prioridad registrada con ese nivel.'
    );
} catch (Throwable $e) {
    if (esErrorConexionBd($e)) {
        throw $e;
    }
    registrarError('acciones/crear_prioridad', $e);
    $_SESSION['panel_error'] = 'No se pudo registrar la prioridad. Intenta nuevamente.';
}

header('Location: ../panel.php#modulo-catalogos');
exit;
