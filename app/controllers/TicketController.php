<?php
// app/controllers/TicketController.php - Controlador para recepción y consulta de tickets

require_once __DIR__ . '/../../config/conexion.php';
require_once __DIR__ . '/../services/TicketService.php';
require_once __DIR__ . '/../models/TicketModel.php';

class TicketController {
    /**
     * Procesa la creación de un nuevo ticket y renderiza la vista de confirmación.
     */
    public static function guardar(): void {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            header('Location: index.php?ruta=ticket');
            exit;
        }

        try {
            $pdo = Conexion::getConexion();
            $ticketService = new TicketService($pdo);
            $ticket = $ticketService->crearTicket($_POST, $_FILES['archivo'] ?? null);

            $exito = true;
            $codigoTicket = $ticket['codigo_ticket'];
            $nombre = $ticket['nombre'];
            $correo = $ticket['correo'];
            $estadoInicial = $ticket['estado'];

            require __DIR__ . '/../../views/publico/confirmacion.php';
        } catch (Throwable $e) {
            $exito = false;
            $errorMensaje = $e->getMessage();
            require __DIR__ . '/../../views/publico/confirmacion.php';
        }
    }

    /**
     * Responde a peticiones AJAX/fetch con el estado de un ticket en formato JSON.
     */
    public static function consultarPublico(): void {
        header('Content-Type: application/json; charset=utf-8');

        $codigo = strtoupper(trim($_GET['codigo_ticket'] ?? ''));
        $correo = strtolower(trim($_GET['correo'] ?? ''));

        if ($codigo === '' || $correo === '') {
            http_response_code(400);
            echo json_encode([
                'exito'   => false,
                'mensaje' => 'Por favor ingrese el código y el correo institucional.'
            ], JSON_UNESCAPED_UNICODE);
            exit;
        }

        try {
            $pdo = Conexion::getConexion();
            $ticketModel = new TicketModel($pdo);
            $ticket = $ticketModel->consultarPublico($codigo, $correo);

            if ($ticket) {
                echo json_encode([
                    'exito'  => true,
                    'ticket' => $ticket
                ], JSON_UNESCAPED_UNICODE);
            } else {
                http_response_code(404);
                echo json_encode([
                    'exito'   => false,
                    'mensaje' => 'No se encontró ningún ticket con esos datos en la base de datos.'
                ], JSON_UNESCAPED_UNICODE);
            }
        } catch (Throwable $e) {
            http_response_code(500);
            echo json_encode([
                'exito'   => false,
                'mensaje' => 'Error en la consulta a base de datos: ' . $e->getMessage()
            ], JSON_UNESCAPED_UNICODE);
        }
        exit;
    }
    public static function formulario(): void {
    $pdo = Conexion::getConexion();
    $stmt = $pdo->query(
        "SELECT id, nombre FROM Servicios WHERE estado = 'Activo' ORDER BY id ASC"
    );
    $servicios = $stmt->fetchAll(PDO::FETCH_ASSOC);

    require __DIR__ . '/../../views/publico/ticket.php';
    }
    
    public static function asignarTecnico(): void {
        if (empty($_SESSION['usuario_id']) || $_SERVER['REQUEST_METHOD'] !== 'POST') {
            header('Location: index.php?ruta=login');
            exit;
        }

        $rolId   = (int)($_SESSION['usuario_rol_id'] ?? 0);
        $rolNorm = strtolower(trim($_SESSION['usuario_rol_nombre'] ?? ''));

        if (!in_array($rolId, [2, 4], true) && !in_array($rolNorm, ['supervisor', 'administrador', 'admin'], true)) {
            $_SESSION['panel_error'] = "No tienes permisos para asignar tickets.";
            header('Location: index.php?ruta=panel');
            exit;
        }

        $idTicket    = (int)($_POST['ticket_id'] ?? 0);
        $idTecnico   = (int)($_POST['id_tecnico'] ?? 0);
        $idPrioridad = (int)($_POST['id_prioridad'] ?? 2);

        if ($idTicket <= 0 || $idTecnico <= 0) {
            $_SESSION['panel_error'] = "Selecciona un ticket y un técnico válido.";
            header('Location: index.php?ruta=panel');
            exit;
        }

        try {
            $pdo = Conexion::getConexion();
            require_once __DIR__ . '/../models/HistorialModel.php';
            $historialModel = new HistorialModel($pdo);

            $pdo->beginTransaction();

            $stmtActual = $pdo->prepare("SELECT id_estado FROM Tickets WHERE id = :id LIMIT 1");
            $stmtActual->execute([':id' => $idTicket]);
            $actual = $stmtActual->fetch(PDO::FETCH_ASSOC);

            if (!$actual) {
                throw new RuntimeException("El ticket no existe.");
            }

            $estadoAnterior = (int)$actual['id_estado'];
            $estadoNuevo    = ($estadoAnterior === 1) ? 2 : $estadoAnterior;

            $stmtUpd = $pdo->prepare(
                "UPDATE Tickets
                 SET id_tecnico_asignado = :id_tecnico,
                     id_prioridad = :id_prioridad,
                     id_estado = :id_estado
                 WHERE id = :id_ticket"
            );
            $stmtUpd->execute([
                ':id_tecnico'   => $idTecnico,
                ':id_prioridad' => $idPrioridad,
                ':id_estado'    => $estadoNuevo,
                ':id_ticket'    => $idTicket
            ]);

            $historialModel->registrarCambio(
                $idTicket,
                (int)$_SESSION['usuario_id'],
                $estadoAnterior,
                $estadoNuevo,
                "Ticket asignado al técnico ID #{$idTecnico}"
            );

            $pdo->commit();
            $_SESSION['panel_exito'] = "Ticket asignado correctamente.";
        } catch (Throwable $e) {
            if (isset($pdo) && $pdo->inTransaction()) {
                $pdo->rollBack();
            }
            $_SESSION['panel_error'] = "Error al asignar ticket: " . $e->getMessage();
        }

        header('Location: index.php?ruta=panel');
        exit;
    }

    /**
     * Registra diagnóstico, solución y cambio de estado de un ticket asignado (Técnico o Administrador)
     */
    public static function resolver(): void {
        if (empty($_SESSION['usuario_id']) || $_SERVER['REQUEST_METHOD'] !== 'POST') {
            header('Location: index.php?ruta=login');
            exit;
        }

        $rolId   = (int)($_SESSION['usuario_rol_id'] ?? 0);
        $rolNorm = strtolower(trim($_SESSION['usuario_rol_nombre'] ?? ''));

        if (!in_array($rolId, [3, 4], true) && !in_array($rolNorm, ['tecnico', 'técnico', 'administrador', 'admin'], true)) {
            $_SESSION['panel_error'] = "No tienes permisos para atender tickets.";
            header('Location: index.php?ruta=panel');
            exit;
        }

        $idTicket    = (int)($_POST['ticket_id'] ?? 0);
        $diagnostico = trim($_POST['diagnostico'] ?? '');
        $comentario  = trim($_POST['comentario'] ?? '');
        $solucion    = trim($_POST['solucion_aplicada'] ?? '');
        $idEstado    = (int)($_POST['id_estado'] ?? 3);

        if ($idTicket <= 0 || $diagnostico === '' || $solucion === '') {
            $_SESSION['panel_error'] = "Completa diagnóstico y solución aplicada antes de guardar.";
            header('Location: index.php?ruta=panel');
            exit;
        }

        try {
            $pdo = Conexion::getConexion();
            require_once __DIR__ . '/../models/HistorialModel.php';
            $historialModel = new HistorialModel($pdo);

            $pdo->beginTransaction();

            $stmtActual = $pdo->prepare("SELECT id_estado, id_tecnico_asignado FROM Tickets WHERE id = :id LIMIT 1");
            $stmtActual->execute([':id' => $idTicket]);
            $actual = $stmtActual->fetch(PDO::FETCH_ASSOC);

            if (!$actual) {
                throw new RuntimeException("El ticket no existe.");
            }

            // Si es Técnico (no Admin), verificar que el ticket esté asignado a él
            $esAdmin = ($rolId === 4) || in_array($rolNorm, ['administrador', 'admin'], true);
            if (!$esAdmin && (int)$actual['id_tecnico_asignado'] !== (int)$_SESSION['usuario_id']) {
                throw new RuntimeException("Solo puedes actualizar tickets asignados a tu usuario.");
            }

            $estadoAnterior = (int)$actual['id_estado'];

            $stmtUpd = $pdo->prepare(
                "UPDATE Tickets
                 SET id_estado = :id_estado,
                     solucion_final = :solucion
                 WHERE id = :id_ticket"
            );
            $stmtUpd->execute([
                ':id_estado' => $idEstado,
                ':solucion'  => $solucion,
                ':id_ticket' => $idTicket
            ]);

            $detalleHistorial = "Diagnóstico: {$diagnostico}" . ($comentario !== '' ? " | Nota: {$comentario}" : '');
            $historialModel->registrarCambio(
                $idTicket,
                (int)$_SESSION['usuario_id'],
                $estadoAnterior,
                $idEstado,
                $detalleHistorial
            );

            $pdo->commit();
            $_SESSION['panel_exito'] = "Atención del ticket guardada correctamente.";
        } catch (Throwable $e) {
            if (isset($pdo) && $pdo->inTransaction()) {
                $pdo->rollBack();
            }
            $_SESSION['panel_error'] = "Error al guardar atención: " . $e->getMessage();
        }

        header('Location: index.php?ruta=panel');
        exit;
    }
}