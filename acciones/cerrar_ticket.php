<?php
// acciones/cerrar_ticket.php - Cierra definitivamente un ticket Resuelto (Supervisor / Admin)
require_once __DIR__ . '/../includes/seguridad.php';
registrarManejadoresGlobales();
iniciarSesionSegura();
exigirSesion();
exigirPost('El cierre definitivo de tickets solo acepta solicitudes seguras (POST).');

if (!validarCsrf()) {
    $_SESSION['panel_error'] = 'Por seguridad, tu sesión de formulario expiró. Recarga la página e intenta nuevamente.';
    header('Location: ../panel.php#modulo-supervisor');
    exit;
}

$roles = obtenerRolesSesion();
if (!$roles['es_admin'] && !$roles['es_supervisor']) {
    $_SESSION['panel_error'] = 'Solo el Supervisor o Administrador puede cerrar definitivamente un ticket.';
    header('Location: ../panel.php');
    exit;
}

$idTicket   = (int)($_POST['ticket_id'] ?? 0);
$comentario = trim((string)($_POST['comentario_cierre'] ?? ''));

if ($idTicket <= 0) {
    $_SESSION['panel_error'] = 'Identificador de ticket no válido.';
    header('Location: ../panel.php#modulo-supervisor');
    exit;
}

require_once __DIR__ . '/../config/conexion.php';
$pdo = obtenerConexion();

try {
    $pdo->beginTransaction();

    $stmtActual = $pdo->prepare("SELECT id, id_estado FROM Tickets WHERE id = :id LIMIT 1");
    $stmtActual->execute([':id' => $idTicket]);
    $actual = $stmtActual->fetch(PDO::FETCH_ASSOC);
    if (!$actual) {
        throw new InvalidArgumentException('El ticket solicitado no existe.');
    }

    $estadoAnterior = (int)$actual['id_estado'];
    if ($estadoAnterior === 4) {
        throw new InvalidArgumentException('El ticket ya se encuentra cerrado.');
    }
    if ($estadoAnterior !== 3) {
        throw new InvalidArgumentException('Solo se pueden cerrar tickets que se encuentren en estado Resuelto.');
    }

    $upd = $pdo->prepare("UPDATE Tickets SET id_estado = 4, horaModificar = CURRENT_TIMESTAMP, fechaCierre = NOW() WHERE id = :id");
    $upd->execute([':id' => $idTicket]);

    $nota = $comentario !== '' ? $comentario : 'Cierre definitivo del ticket validado por supervisión';
    $insHist = $pdo->prepare(
        "INSERT INTO HistorialEstados (id_ticket, id_usuario_accion, id_estado_anterior, id_estado_nuevo, comentario_cambio)
         VALUES (:ticket, :usuario, :ant, 4, :comentario)"
    );
    $insHist->execute([
        ':ticket'     => $idTicket,
        ':usuario'    => (int)$_SESSION['usuario_id'],
        ':ant'        => $estadoAnterior,
        ':comentario' => $nota,
    ]);

    $pdo->commit();
    $_SESSION['panel_exito'] = 'Ticket cerrado definitivamente.';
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
    registrarError('acciones/cerrar_ticket', $e);
    $_SESSION['panel_error'] = mensajeErrorPdo($e, 'No se pudo cerrar el ticket.');
} catch (Throwable $e) {
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }
    if (esErrorConexionBd($e)) {
        throw $e;
    }
    registrarError('acciones/cerrar_ticket', $e);
    $_SESSION['panel_error'] = 'No se pudo cerrar el ticket.';
}

header('Location: ../panel.php#modulo-supervisor');
exit;
