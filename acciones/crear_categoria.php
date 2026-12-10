<?php
// acciones/crear_categoria.php - Registra una categoría asociada a un servicio (Solo Admin, POST + CSRF)
require_once __DIR__ . '/../includes/seguridad.php';
registrarManejadoresGlobales();
iniciarSesionSegura();
exigirSesion();
exigirPost('La administración de catálogos solo acepta solicitudes seguras (POST) desde el panel.');
exigirRolAdminORedirigir('Acceso denegado. Solo el Administrador puede modificar catálogos.');
exigirCsrfORedirigir('../panel.php#modulo-catalogos');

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
} catch (Throwable $e) {
    registrarYGuardarErrorAccion(
        $e,
        'acciones/crear_categoria',
        'Ocurrió un error interno al registrar la categoría. Intenta nuevamente.',
        'No se pudo registrar la categoría',
        'Ya existe una categoría registrada con esos datos.',
        'El servicio asociado a la categoría ya no es válido.'
    );
}

header('Location: ../panel.php#modulo-catalogos');
exit;
