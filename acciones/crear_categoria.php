<?php
// acciones/crear_categoria.php - Registra una categoría asociada a un servicio (Solo Admin, POST + CSRF)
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

$nombre      = trim((string)($_POST['nombre_categoria'] ?? ''));
$descripcion = trim((string)($_POST['descripcion_categoria'] ?? ''));
$idServicio  = (int)($_POST['id_servicio'] ?? 0);

if ($nombre === '' || mb_strlen($nombre) > 100) {
    $_SESSION['panel_error'] = 'El nombre de la categoría es obligatorio (máximo 100 caracteres).';
    header('Location: ../panel.php#modulo-catalogos');
    exit;
}
if ($idServicio <= 0) {
    $_SESSION['panel_error'] = 'Selecciona un servicio válido para asociar la categoría.';
    header('Location: ../panel.php#modulo-catalogos');
    exit;
}

require_once __DIR__ . '/../config/conexion.php';

try {
    $pdo = obtenerConexion();

    $chkSrv = $pdo->prepare("SELECT 1 FROM Servicios WHERE id = :id LIMIT 1");
    $chkSrv->execute([':id' => $idServicio]);
    if (!$chkSrv->fetchColumn()) {
        $_SESSION['panel_error'] = 'El servicio seleccionado no existe en el catálogo.';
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
    if (esErrorConexionBd($e)) {
        throw $e;
    }
    registrarError('acciones/crear_categoria', $e);
    $_SESSION['panel_error'] = mensajeErrorPdo(
        $e,
        'No se pudo registrar la categoría. Verifica los datos e intenta nuevamente.',
        'Ya existe una categoría registrada con esos datos.',
        'El servicio asociado a la categoría ya no es válido.'
    );
} catch (Throwable $e) {
    if (esErrorConexionBd($e)) {
        throw $e;
    }
    registrarError('acciones/crear_categoria', $e);
    $_SESSION['panel_error'] = 'No se pudo registrar la categoría. Verifica los datos e intenta nuevamente.';
}

header('Location: ../panel.php#modulo-catalogos');
exit;
