<?php
// acciones/crear_prioridad.php - Registra un nivel de prioridad (Solo Admin, POST + CSRF)
require_once __DIR__ . '/../includes/seguridad.php';
registrarManejadoresGlobales();
iniciarSesionSegura();
exigirSesion();
exigirPost('La administración de catálogos solo acepta solicitudes seguras (POST) desde el panel.');

$roles = obtenerRolesSesion();
if (!$roles['es_admin']) {
    guardarFlashError(
        'Acceso denegado. Solo el Administrador puede modificar catálogos.',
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
    header('Location: ../panel.php#modulo-catalogos');
    exit;
}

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
} catch (PDOException $e) {
    registrarError('acciones/crear_prioridad', $e);
    if (esErrorConexionBd($e)) {
        guardarFlashError(
            'No se pudo conectar con la base de datos en este momento. Intenta nuevamente en unos minutos.',
            'bd',
            'Sin conexión con la base de datos MySQL',
            'Error 503 · Base de Datos'
        );
    } else {
        guardarFlashError(
            mensajeErrorPdo(
                $e,
                'No se pudo registrar la prioridad. Intenta nuevamente.',
                'Ya existe una prioridad registrada con ese nivel.'
            ),
            'validacion',
            'No se pudo registrar la prioridad',
            'Validación'
        );
    }
} catch (Throwable $e) {
    registrarError('acciones/crear_prioridad', $e);
    if (esErrorConexionBd($e)) {
        guardarFlashError(
            'No se pudo conectar con la base de datos en este momento. Intenta nuevamente en unos minutos.',
            'bd',
            'Sin conexión con la base de datos MySQL',
            'Error 503 · Base de Datos'
        );
    } else {
        guardarFlashError(
            'Ocurrió un error interno al registrar la prioridad. Intenta nuevamente.',
            'servidor',
            'Ocurrió un error interno en el servidor',
            'Error HTTP 500'
        );
    }
}

header('Location: ../panel.php#modulo-catalogos');
exit;
