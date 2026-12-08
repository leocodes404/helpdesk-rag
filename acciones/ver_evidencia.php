<?php
// acciones/ver_evidencia.php - Entrega autenticada y segura de evidencias adjuntas desde uploads/
require_once __DIR__ . '/../includes/seguridad.php';
registrarManejadoresGlobales();
iniciarSesionSegura();
exigirSesion('Tu sesión expiró o debes iniciar sesión para visualizar esta evidencia.');

$idEvidencia = (int)($_GET['id'] ?? 0);
if ($idEvidencia <= 0) {
    responderError(400, 'El identificador de evidencia proporcionado no es válido.');
}

require_once __DIR__ . '/../config/conexion.php';

try {
    $pdo = obtenerConexion();
    $stmt = $pdo->prepare(
        "SELECT ev.id, ev.id_ticket, ev.ruta_archivo, ev.tipo_archivo, ev.peso_kb,
                t.codigo_ticket, t.id_Solicitante, t.id_tecnico_asignado
         FROM EvidenciasTickets ev
         INNER JOIN Tickets t ON ev.id_ticket = t.id
         WHERE ev.id = :id
         LIMIT 1"
    );
    $stmt->execute([':id' => $idEvidencia]);
    $evidencia = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$evidencia) {
        responderError(404, 'La evidencia solicitada no existe o fue retirada.');
    }

    $idUsuario = (int)$_SESSION['usuario_id'];
    $roles     = obtenerRolesSesion();
    $esTecAsig = ((int)$evidencia['id_tecnico_asignado'] === $idUsuario);
    $esDueno   = ((int)$evidencia['id_Solicitante'] === $idUsuario);

    if (!$roles['es_admin'] && !$roles['es_supervisor'] && !$esTecAsig && !$esDueno) {
        responderError(403, 'No tienes permisos para acceder a esta evidencia.');
    }

    $carpetaUploads = realpath(dirname(__DIR__) . DIRECTORY_SEPARATOR . 'uploads');
    $nombreSeguro   = basename((string)$evidencia['ruta_archivo']);
    $rutaArchivo    = $carpetaUploads ? realpath($carpetaUploads . DIRECTORY_SEPARATOR . $nombreSeguro) : false;

    if (!$carpetaUploads || !$rutaArchivo || !str_starts_with($rutaArchivo, $carpetaUploads) || !is_file($rutaArchivo)) {
        responderError(404, 'El archivo físico de la evidencia ya no se encuentra disponible en el servidor.');
    }

    $finfo        = new finfo(FILEINFO_MIME_TYPE);
    $mime         = $finfo->file($rutaArchivo) ?: 'application/octet-stream';
    $mimesSeguros = ['image/jpeg', 'image/png', 'image/webp', 'application/pdf'];
    $disposicion  = in_array($mime, $mimesSeguros, true) ? 'inline' : 'attachment';

    header('X-Content-Type-Options: nosniff');
    header('Content-Type: ' . $mime);
    header('Content-Length: ' . filesize($rutaArchivo));
    header('Content-Disposition: ' . $disposicion . '; filename="' . preg_replace('/[^a-zA-Z0-9._-]/', '_', $nombreSeguro) . '"');
    readfile($rutaArchivo);
    exit;
} catch (Throwable $e) {
    if (esErrorConexionBd($e)) {
        throw $e;
    }
    registrarError('acciones/ver_evidencia', $e);
    responderError(500, 'No fue posible recuperar la evidencia solicitada en este momento.');
}
