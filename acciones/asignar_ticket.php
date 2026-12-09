<?php
// acciones/asignar_ticket.php - Asigna técnico activo y prioridad en transacción ACID (Supervisor / Admin)
require_once __DIR__ . '/../includes/seguridad.php';
registrarManejadoresGlobales();
iniciarSesionSegura();
exigirSesion();
exigirPost('La asignación de tickets solo acepta solicitudes seguras (POST) desde el panel.');

if (!validarCsrf()) {
    guardarFlashError(
        'Por seguridad, tu sesión de formulario expiró. Recarga la página e intenta nuevamente.',
        'validacion',
        'Sesión de formulario expirada',
        'Validación'
    );
    header('Location: ../panel.php#modulo-supervisor');
    exit;
}

$roles = obtenerRolesSesion();
if (!$roles['es_admin'] && !$roles['es_supervisor']) {
    guardarFlashError(
        'Acceso denegado. No tienes permisos para asignar tickets.',
        '403',
        'Acceso restringido',
        'Error 403 · Permisos'
    );
    header('Location: ../panel.php');
    exit;
}

$idTicket    = (int)($_POST['ticket_id'] ?? 0);
$idTecnico   = (int)($_POST['id_tecnico'] ?? 0);
$idPrioridad = (int)($_POST['id_prioridad'] ?? 0);

if ($idTicket <= 0 || $idTecnico <= 0 || $idPrioridad <= 0) {
    guardarFlashError(
        'Selecciona un ticket, técnico y prioridad válidos.',
        'validacion',
        'Datos incompletos',
        'Validación'
    );
    header('Location: ../panel.php#modulo-supervisor');
    exit;
}

require_once __DIR__ . '/../config/conexion.php';
$pdo = null;

try {
    $pdo = obtenerConexion();

    $chkTec = $pdo->prepare(
        "SELECT 1 FROM Usuarios u LEFT JOIN Roles r ON u.id_Rol = r.id
         WHERE u.id = :id AND u.estado = 'Activo'
           AND (u.id_Rol = 3 OR LOWER(TRIM(r.nombre)) IN ('tecnico', 'técnico', 'tecnico ti', 'técnico ti'))
         LIMIT 1"
    );
    $chkTec->execute([':id' => $idTecnico]);
    if (!$chkTec->fetchColumn()) {
        throw new InvalidArgumentException('El usuario seleccionado no es un técnico activo.');
    }

    $chkPrio = $pdo->prepare("SELECT 1 FROM Prioridades WHERE id = :id LIMIT 1");
    $chkPrio->execute([':id' => $idPrioridad]);
    if (!$chkPrio->fetchColumn()) {
        throw new InvalidArgumentException('El nivel de prioridad seleccionado no existe.');
    }

    $pdo->beginTransaction();

    $stmtActual = $pdo->prepare("SELECT id, id_estado FROM Tickets WHERE id = :id LIMIT 1");
    $stmtActual->execute([':id' => $idTicket]);
    $actual = $stmtActual->fetch(PDO::FETCH_ASSOC);
    if (!$actual) {
        throw new InvalidArgumentException('El ticket solicitado no existe.');
    }

    $estadoAnterior = (int)$actual['id_estado'];
    if (in_array($estadoAnterior, [3, 4], true)) {
        throw new InvalidArgumentException('No se puede reasignar un ticket que ya está Resuelto o Cerrado.');
    }

    $estadoNuevo = ($estadoAnterior === 1) ? 2 : $estadoAnterior;

    $upd = $pdo->prepare(
        "UPDATE Tickets
         SET id_tecnico_asignado = :id_tecnico, id_prioridad = :id_prioridad, id_estado = :id_estado
         WHERE id = :id_ticket"
    );
    $upd->execute([
        ':id_tecnico'   => $idTecnico,
        ':id_prioridad' => $idPrioridad,
        ':id_estado'    => $estadoNuevo,
        ':id_ticket'    => $idTicket,
    ]);

    $insHist = $pdo->prepare(
        "INSERT INTO HistorialEstados (id_ticket, id_usuario_accion, id_estado_anterior, id_estado_nuevo, comentario_cambio)
         VALUES (:ticket, :usuario, :ant, :nue, :comentario)"
    );
    $insHist->execute([
        ':ticket'     => $idTicket,
        ':usuario'    => (int)$_SESSION['usuario_id'],
        ':ant'        => $estadoAnterior,
        ':nue'        => $estadoNuevo,
        ':comentario' => "Ticket asignado al técnico ID #{$idTecnico} con prioridad ID #{$idPrioridad}",
    ]);

    $pdo->commit();
    $_SESSION['panel_exito'] = 'Ticket asignado correctamente.';
} catch (InvalidArgumentException $e) {
    if ($pdo instanceof PDO && $pdo->inTransaction()) {
        $pdo->rollBack();
    }
    guardarFlashError($e->getMessage(), 'validacion', 'No se pudo asignar el ticket', 'Validación');
} catch (PDOException $e) {
    if ($pdo instanceof PDO && $pdo->inTransaction()) {
        $pdo->rollBack();
    }
    registrarError('acciones/asignar_ticket', $e);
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
                'No se pudo completar la asignación del ticket.',
                'Ya existe un conflicto al asignar el ticket.',
                'El técnico o nivel de prioridad seleccionado ya no es válido.'
            ),
            'validacion',
            'No se pudo asignar el ticket',
            'Validación'
        );
    }
} catch (Throwable $e) {
    if ($pdo instanceof PDO && $pdo->inTransaction()) {
        $pdo->rollBack();
    }
    registrarError('acciones/asignar_ticket', $e);
    if (esErrorConexionBd($e)) {
        guardarFlashError(
            'No se pudo conectar con la base de datos en este momento. Intenta nuevamente en unos minutos.',
            'bd',
            'Sin conexión con la base de datos MySQL',
            'Error 503 · Base de Datos'
        );
    } else {
        guardarFlashError(
            'Ocurrió un error interno al asignar el ticket. Intenta nuevamente en unos minutos.',
            'servidor',
            'Ocurrió un error interno en el servidor',
            'Error HTTP 500'
        );
    }
}

header('Location: ../panel.php#modulo-supervisor');
exit;
