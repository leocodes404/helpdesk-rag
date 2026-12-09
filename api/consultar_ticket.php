<?php
// api/consultar_ticket.php - Endpoint JSON directo para seguimiento público de tickets
require_once __DIR__ . '/../includes/seguridad.php';
registrarManejadoresGlobales();
iniciarSesionSegura();

header('Content-Type: application/json; charset=utf-8');

$codigo = strtoupper(trim((string)($_GET['codigo_ticket'] ?? '')));
$correo = strtolower(trim((string)($_GET['correo'] ?? '')));

if ($codigo === '' || $correo === '') {
    responderError(
        400,
        'Por favor ingrese el código de ticket y el correo institucional.',
        'Campos incompletos',
        'validacion'
    );
}

if (!filter_var($correo, FILTER_VALIDATE_EMAIL)) {
    responderError(
        400,
        'El formato del correo electrónico ingresado no es válido.',
        'Correo no válido',
        'validacion'
    );
}

require_once __DIR__ . '/../config/conexion.php';

try {
    $pdo = obtenerConexion();
    $stmt = $pdo->prepare(
        "SELECT t.codigo_ticket,
                CONCAT(u.nombre, ' ', u.apellido) AS nombre_solicitante,
                CASE WHEN ut.id IS NOT NULL THEN CONCAT(ut.nombre, ' ', ut.apellido) ELSE NULL END AS tecnico_asignado,
                s.nombre AS servicio_afectado,
                e.nombre AS estado,
                p.nivel AS prioridad,
                t.titulo,
                t.descripcion,
                t.horaCreacion AS created_at,
                ds.diagnostico_tecnico,
                ds.solucionAplicada AS solucion_aplicada
         FROM Tickets t
         INNER JOIN Usuarios u ON t.id_Solicitante = u.id
         LEFT JOIN Usuarios ut ON ut.id = t.id_tecnico_asignado
         INNER JOIN Servicios s ON t.id_servicio = s.id
         INNER JOIN Estados e ON t.id_estado = e.id
         INNER JOIN Prioridades p ON t.id_prioridad = p.id
         LEFT JOIN DiagnosticoSoluciones ds ON ds.id_ticket = t.id
         WHERE t.codigo_ticket = :codigo AND u.email = :correo
         LIMIT 1"
    );
    $stmt->execute([
        ':codigo' => $codigo,
        ':correo' => $correo,
    ]);
    $ticket = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$ticket) {
        responderError(
            404,
            'No se encontró ningún ticket con ese código y correo institucional.',
            'Ticket no encontrado',
            'http'
        );
    }

    echo json_encode([
        'ok'     => true,
        'exito'  => true,
        'codigo' => 200,
        'ticket' => $ticket,
    ], JSON_UNESCAPED_UNICODE);
    exit;
} catch (Throwable $e) {
    if (esErrorConexionBd($e)) {
        responderError(
            503,
            'No se pudo conectar con la base de datos en este momento. Intenta nuevamente en unos minutos.',
            'Sin conexión con la base de datos MySQL',
            'bd'
        );
    }
    registrarError('api/consultar_ticket', $e);
    responderError(
        500,
        'Ocurrió un error al consultar el ticket. Intenta nuevamente más tarde.',
        'Ocurrió un error interno en el servidor',
        'servidor'
    );
}
