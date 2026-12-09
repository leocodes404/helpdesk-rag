<?php
// acciones/crear_categoria.php - Registra una categoría asociada a un servicio (Solo Admin, POST + CSRF)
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

$nombre      = trim((string)($_POST['nombre_categoria'] ?? ''));
$descripcion = trim((string)($_POST['descripcion_categoria'] ?? ''));
$idServicio  = (int)($_POST['id_servicio'] ?? 0);

if ($nombre === '' || mb_strlen($nombre) > 100) {
    guardarFlashError('El nombre de la categoría es obligatorio (máximo 100 caracteres).', 'validacion', 'Nombre de categoría inválido', 'Validación');
    header('Location: ../panel.php#modulo-catalogos');
    exit;
}
if ($idServicio <= 0) {
    guardarFlashError('Selecciona un servicio válido para asociar la categoría.', 'validacion', 'Servicio requerido', 'Validación');
    header('Location: ../panel.php#modulo-catalogos');
    exit;
}

require_once __DIR__ . '/../config/conexion.php';

try {
    $pdo = obtenerConexion();

    $chkSrv = $pdo->prepare("SELECT 1 FROM Servicios WHERE id = :id LIMIT 1");
    $chkSrv->execute([':id' => $idServicio]);
    if (!$chkSrv->fetchColumn()) {
        guardarFlashError('El servicio seleccionado no existe en el catálogo.', 'validacion', 'Servicio no encontrado', 'Validación');
        header('Location: ../panel.php#modulo-catalogos');
        exit;
    }

    $stmt = $pdo->prepare("INSERT INTO Categorias (id_servicios, nombre, descripcion) VALUES (:id_servicio, :nombre, :descripcion)");
    $stmt->execute([
        ':id_servicio' => $idServicio,
        ':nombre'      => $nombre,
        ':descripcion' => $descripcion !== '' ? $descripcion : null,
    ]);
    $_SESSION['panel_exito'] = 'Categoría registrada correctamente.';
} catch (PDOException $e) {
    registrarError('acciones/crear_categoria', $e);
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
                'No se pudo registrar la categoría. Verifica los datos e intenta nuevamente.',
                'Ya existe una categoría registrada con esos datos.',
                'El servicio asociado a la categoría ya no es válido.'
            ),
            'validacion',
            'No se pudo registrar la categoría',
            'Validación'
        );
    }
} catch (Throwable $e) {
    registrarError('acciones/crear_categoria', $e);
    if (esErrorConexionBd($e)) {
        guardarFlashError(
            'No se pudo conectar con la base de datos en este momento. Intenta nuevamente en unos minutos.',
            'bd',
            'Sin conexión con la base de datos MySQL',
            'Error 503 · Base de Datos'
        );
    } else {
        guardarFlashError(
            'Ocurrió un error interno al registrar la categoría. Intenta nuevamente.',
            'servidor',
            'Ocurrió un error interno en el servidor',
            'Error HTTP 500'
        );
    }
}

header('Location: ../panel.php#modulo-catalogos');
exit;
