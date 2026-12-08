<?php
// acciones/resolver_ticket.php - Guarda diagnóstico, solución y estado en transacción ACID (sin dependencias IA)
require_once __DIR__ . '/../includes/seguridad.php';
registrarManejadoresGlobales();
iniciarSesionSegura();
exigirSesion();
exigirPost('La actualización de atención del ticket solo acepta solicitudes seguras (POST).');

if (!validarCsrf()) {
    $_SESSION['panel_error'] = 'Por seguridad, tu sesión de formulario expiró. Recarga la página e intenta nuevamente.';
    header('Location: ../panel.php#modulo-tecnico');
    exit;
}

$roles = obtenerRolesSesion();
if (!$roles['es_admin'] && !$roles['es_supervisor'] && !$roles['es_tecnico']) {
    $_SESSION['panel_error'] = 'Acceso denegado. No tienes permisos para atender tickets.';
    header('Location: ../panel.php');
    exit;
}

$idTicket    = (int)($_POST['ticket_id'] ?? 0);
$diagnostico = trim((string)($_POST['diagnostico'] ?? ''));
$comentario  = trim((string)($_POST['comentario'] ?? ''));
$solucion    = trim((string)($_POST['solucion_aplicada'] ?? ''));
$idEstado    = (int)($_POST['id_estado'] ?? 3);
$idUsuario   = (int)$_SESSION['usuario_id'];

if ($idTicket <= 0 || $diagnostico === '' || $solucion === '') {
    $_SESSION['panel_error'] = 'Completa el diagnóstico técnico y la solución aplicada antes de guardar.';
    header('Location: ../panel.php#modulo-tecnico');
    exit;
}

require_once __DIR__ . '/../config/conexion.php';
$pdo = obtenerConexion();

try {
    $chkEst = $pdo->prepare("SELECT 1 FROM Estados WHERE id = :id LIMIT 1");
    $chkEst->execute([':id' => $idEstado]);
    if (!$chkEst->fetchColumn()) {
        throw new InvalidArgumentException('El estado seleccionado no es válido.');
    }

    $pdo->beginTransaction();

    $stmtActual = $pdo->prepare("SELECT id, id_estado, id_tecnico_asignado FROM Tickets WHERE id = :id LIMIT 1");
    $stmtActual->execute([':id' => $idTicket]);
    $actual = $stmtActual->fetch(PDO::FETCH_ASSOC);
    if (!$actual) {
        throw new InvalidArgumentException('El ticket solicitado no existe.');
    }

    // Técnico solo puede actualizar tickets asignados a su propia cuenta
    if ($roles['es_tecnico'] && !$roles['es_admin'] && !$roles['es_supervisor']) {
        if ((int)$actual['id_tecnico_asignado'] !== $idUsuario) {
            throw new InvalidArgumentException('Solo puedes actualizar tickets asignados a tu usuario.');
        }
    }

    $estadoAnterior = (int)$actual['id_estado'];

    // Validar transiciones legales de estado
    if ($estadoAnterior === 4) {
        throw new InvalidArgumentException('El ticket ya está Cerrado y no permite modificaciones de estado.');
    }
    if ($idEstado === 4) {
        if (!$roles['es_admin'] && !$roles['es_supervisor']) {
            throw new InvalidArgumentException('Solo el Supervisor o Administrador puede pasar un ticket a estado Cerrado.');
        }
        if ($estadoAnterior !== 3) {
            throw new InvalidArgumentException('Un ticket debe pasar primero por estado Resuelto antes de poder cerrarse.');
        }
    } elseif ($idEstado === 1 && $estadoAnterior !== 1) {
        throw new InvalidArgumentException('No está permitido devolver el ticket al estado Registrado.');
    } elseif ($estadoAnterior === 3 && !in_array($idEstado, [3, 4], true)) {
        throw new InvalidArgumentException('Un ticket Resuelto solo puede cerrarse definitivamente.');
    }

    // 1. Insertar o actualizar en DiagnosticoSoluciones
    $stmtDiag = $pdo->prepare(
        "INSERT INTO DiagnosticoSoluciones (id_ticket, id_tecnico, diagnostico_tecnico, solucionAplicada)
         VALUES (:id_ticket, :id_tecnico, :diagnostico, :solucion)
         ON DUPLICATE KEY UPDATE
             id_tecnico = VALUES(id_tecnico),
             diagnostico_tecnico = VALUES(diagnostico_tecnico),
             solucionAplicada = VALUES(solucionAplicada)"
    );
    $stmtDiag->execute([
        ':id_ticket'   => $idTicket,
        ':id_tecnico'  => $idUsuario,
        ':diagnostico' => $diagnostico,
        ':solucion'    => $solucion,
    ]);

    // 2. Actualizar estado en Tickets (y fechaCierre si pasa a Resuelto/Cerrado)
    $marcarCierre = in_array($idEstado, [3, 4], true);
    $sqlUpd = $marcarCierre
        ? "UPDATE Tickets SET id_estado = :id_estado, horaModificar = CURRENT_TIMESTAMP, fechaCierre = NOW() WHERE id = :id_ticket"
        : "UPDATE Tickets SET id_estado = :id_estado, horaModificar = CURRENT_TIMESTAMP WHERE id = :id_ticket";
    $updTck = $pdo->prepare($sqlUpd);
    $updTck->execute([':id_estado' => $idEstado, ':id_ticket' => $idTicket]);

    // 3. Registrar evento en HistorialEstados
    $detalleHistorial = 'Diagnóstico: ' . $diagnostico . ($comentario !== '' ? ' | Nota: ' . $comentario : '');
    $insHist = $pdo->prepare(
        "INSERT INTO HistorialEstados (id_ticket, id_usuario_accion, id_estado_anterior, id_estado_nuevo, comentario_cambio)
         VALUES (:ticket, :usuario, :ant, :nue, :comentario)"
    );
    $insHist->execute([
        ':ticket'     => $idTicket,
        ':usuario'    => $idUsuario,
        ':ant'        => $estadoAnterior,
        ':nue'        => $idEstado,
        ':comentario' => $detalleHistorial,
    ]);

    $pdo->commit();
    $_SESSION['panel_exito'] = 'Atención y diagnóstico del ticket guardados correctamente.';
} catch (InvalidArgumentException $e) {
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }
    $_SESSION['panel_error'] = $e->getMessage();
} catch (PDOException $e) {
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }
    if (esErrorConexionBd($e)) {
        throw $e;
    }
    registrarError('acciones/resolver_ticket', $e);
    $_SESSION['panel_error'] = mensajeErrorPdo(
        $e,
        'No se pudo guardar la atención del ticket.',
        'Ya existe un registro duplicado para el diagnóstico de este ticket.',
        'El estado o ticket seleccionado ya no es válido.'
    );
} catch (Throwable $e) {
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }
    if (esErrorConexionBd($e)) {
        throw $e;
    }
    registrarError('acciones/resolver_ticket', $e);
    $_SESSION['panel_error'] = 'No se pudo guardar la atención del ticket.';
}

header('Location: ../panel.php#modulo-tecnico');
exit;
