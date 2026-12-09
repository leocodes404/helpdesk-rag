<?php
// acciones/crear_servicio.php - Registra un nuevo servicio TI (Solo Admin, POST + CSRF)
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
} catch (PDOException $e) {
    registrarError('acciones/crear_servicio', $e);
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
                'No se pudo registrar el servicio. Intenta nuevamente.',
                'Ya existe un servicio registrado con ese nombre.'
            ),
            'validacion',
            'No se pudo registrar el servicio',
            'Validación'
        );
    }
} catch (Throwable $e) {
    registrarError('acciones/crear_servicio', $e);
    if (esErrorConexionBd($e)) {
        guardarFlashError(
            'No se pudo conectar con la base de datos en este momento. Intenta nuevamente en unos minutos.',
            'bd',
            'Sin conexión con la base de datos MySQL',
            'Error 503 · Base de Datos'
        );
    } else {
        guardarFlashError(
            'Ocurrió un error interno al registrar el servicio. Intenta nuevamente.',
            'servidor',
            'Ocurrió un error interno en el servidor',
            'Error HTTP 500'
        );
    }
}

header('Location: ../panel.php#modulo-catalogos');
exit;
