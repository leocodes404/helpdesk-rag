<?php
// acciones/crear_estado.php - Registra un nuevo estado de ticket (Solo Admin, POST + CSRF)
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
} catch (PDOException $e) {
    registrarError('acciones/crear_estado', $e);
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
                'No se pudo registrar el estado. Intenta nuevamente.',
                'Ya existe un estado registrado con ese nombre.'
            ),
            'validacion',
            'No se pudo registrar el estado',
            'Validación'
        );
    }
} catch (Throwable $e) {
    registrarError('acciones/crear_estado', $e);
    if (esErrorConexionBd($e)) {
        guardarFlashError(
            'No se pudo conectar con la base de datos en este momento. Intenta nuevamente en unos minutos.',
            'bd',
            'Sin conexión con la base de datos MySQL',
            'Error 503 · Base de Datos'
        );
    } else {
        guardarFlashError(
            'Ocurrió un error interno al registrar el estado. Intenta nuevamente.',
            'servidor',
            'Ocurrió un error interno en el servidor',
            'Error HTTP 500'
        );
    }
}

header('Location: ../panel.php#modulo-catalogos');
exit;
