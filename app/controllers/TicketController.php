<?php
// app/controllers/TicketController.php - Controlador MVC puro para tickets y evidencias

require_once __DIR__ . '/../../config/conexion.php';
require_once __DIR__ . '/../services/TicketService.php';
require_once __DIR__ . '/../services/SecurityHelper.php';
require_once __DIR__ . '/../models/TicketModel.php';
require_once __DIR__ . '/../models/CatalogoModel.php';

class TicketController {
    /**
     * Carga el formulario público de registro de ticket con los servicios activos desde CatalogoModel.
     */
    public static function formulario(): void {
        $servicios = [];
        try {
            $pdo = Conexion::getConexion();
            $catalogoModel = new CatalogoModel($pdo);
            $servicios = $catalogoModel->listarServiciosActivos();
        } catch (Throwable $e) {
            if (SecurityHelper::esErrorConexionBd($e)) {
                throw $e;
            }
            SecurityHelper::registrarError('TicketController::formulario', $e);
        }

        require __DIR__ . '/../../views/publico/ticket.php';
    }

    /**
     * Procesa la creación de un nuevo ticket y renderiza la vista de confirmación.
     */
    public static function guardar(): void {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            SecurityHelper::responderError(
                405,
                'El registro de tickets solo acepta solicitudes enviadas desde el formulario correspondiente (POST).'
            );
        }

        if (empty($_POST) && empty($_FILES) && (int)($_SERVER['CONTENT_LENGTH'] ?? 0) > 0) {
            $exito = false;
            $errorMensaje = 'El archivo adjunto excede el tamaño máximo permitido por el servidor (5 MB). Reduce su peso e intenta nuevamente.';
            require __DIR__ . '/../../views/publico/confirmacion.php';
            return;
        }

        if (!SecurityHelper::validarCsrf()) {
            $exito = false;
            $errorMensaje = 'Por seguridad, tu sesión de formulario expiró. Recarga la página e intenta nuevamente.';
            require __DIR__ . '/../../views/publico/confirmacion.php';
            return;
        }

        try {
            $pdo = Conexion::getConexion();
            $ticketService = new TicketService($pdo);
            $archivoAdjunto = $_FILES['archivo'] ?? ($_FILES['evidencia'] ?? null);
            $ticket = $ticketService->crearTicket($_POST, $archivoAdjunto);

            $exito = true;
            $codigoTicket = $ticket['codigo_ticket'];
            $nombre = $ticket['nombre'];
            $correo = $ticket['correo'];
            $estadoInicial = $ticket['estado'];

            require __DIR__ . '/../../views/publico/confirmacion.php';
        } catch (InvalidArgumentException $e) {
            $exito = false;
            $errorMensaje = $e->getMessage();
            require __DIR__ . '/../../views/publico/confirmacion.php';
        } catch (PDOException $e) {
            if (SecurityHelper::esErrorConexionBd($e)) {
                throw $e;
            }
            SecurityHelper::registrarError('TicketController::guardar', $e);
            $exito = false;
            $errorMensaje = SecurityHelper::mensajeErrorPdo(
                $e,
                'No fue posible registrar tu incidencia en este momento. Intenta nuevamente en unos minutos.',
                'Ya existe un registro duplicado para esta solicitud. Intenta nuevamente.',
                'El servicio o la categoría seleccionada ya no es válida. Recarga el formulario e intenta nuevamente.'
            );
            require __DIR__ . '/../../views/publico/confirmacion.php';
        } catch (Throwable $e) {
            if (SecurityHelper::esErrorConexionBd($e)) {
                throw $e;
            }
            SecurityHelper::registrarError('TicketController::guardar', $e);
            $exito = false;
            $errorMensaje = 'No fue posible registrar tu incidencia en este momento. Intenta nuevamente en unos minutos.';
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
                'ok'      => false,
                'exito'   => false,
                'codigo'  => 400,
                'mensaje' => 'Por favor ingrese el código y el correo institucional.'
            ], JSON_UNESCAPED_UNICODE);
            exit;
        }

        if (!filter_var($correo, FILTER_VALIDATE_EMAIL)) {
            http_response_code(400);
            echo json_encode([
                'ok'      => false,
                'exito'   => false,
                'codigo'  => 400,
                'mensaje' => 'El formato del correo electrónico ingresado no es válido.'
            ], JSON_UNESCAPED_UNICODE);
            exit;
        }

        try {
            $pdo = Conexion::getConexion();
            $ticketModel = new TicketModel($pdo);
            $ticket = $ticketModel->consultarPublico($codigo, $correo);

            if ($ticket) {
                echo json_encode([
                    'ok'     => true,
                    'exito'  => true,
                    'codigo' => 200,
                    'ticket' => $ticket
                ], JSON_UNESCAPED_UNICODE);
            } else {
                http_response_code(404);
                echo json_encode([
                    'ok'      => false,
                    'exito'   => false,
                    'codigo'  => 404,
                    'mensaje' => 'No se encontró ningún ticket con ese código y correo institucional.'
                ], JSON_UNESCAPED_UNICODE);
            }
        } catch (Throwable $e) {
            if (SecurityHelper::esErrorConexionBd($e)) {
                SecurityHelper::responderError(
                    503,
                    'No se pudo conectar con la base de datos en este momento. Intenta nuevamente en unos minutos.'
                );
            }
            SecurityHelper::registrarError('TicketController::consultarPublico', $e);
            SecurityHelper::responderError(
                500,
                'Ocurrió un error al consultar el ticket. Intenta nuevamente más tarde.'
            );
        }
        exit;
    }

    /**
     * Asigna técnico y prioridad delegando la transacción a TicketService (Supervisor o Administrador).
     */
    public static function asignarTecnico(): void {
        if (empty($_SESSION['usuario_id'])) {
            $_SESSION['auth_error'] = 'Tu sesión expiró o debes iniciar sesión para continuar.';
            header('Location: index.php?ruta=login');
            exit;
        }

        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            SecurityHelper::responderError(
                405,
                'La asignación de tickets solo acepta solicitudes seguras (POST) desde el panel.'
            );
        }

        if (!SecurityHelper::validarCsrf()) {
            $_SESSION['panel_error'] = "Por seguridad, tu sesión de formulario expiró. Recarga la página e intenta nuevamente.";
            header('Location: index.php?ruta=panel#modulo-supervisor');
            exit;
        }

        $rolId   = (int)($_SESSION['usuario_rol_id'] ?? 0);
        $rolNorm = strtolower(trim($_SESSION['usuario_rol_nombre'] ?? ''));

        if (!in_array($rolId, [2, 4], true) && !in_array($rolNorm, ['supervisor', 'supervisor de soporte', 'administrador', 'admin'], true)) {
            $_SESSION['panel_error'] = "Acceso denegado. No tienes permisos para asignar tickets.";
            header('Location: index.php?ruta=panel');
            exit;
        }

        $idTicket    = (int)($_POST['ticket_id'] ?? 0);
        $idTecnico   = (int)($_POST['id_tecnico'] ?? 0);
        $idPrioridad = (int)($_POST['id_prioridad'] ?? 0);

        try {
            $pdo = Conexion::getConexion();
            $ticketService = new TicketService($pdo);
            $ticketService->asignarTecnico($idTicket, $idTecnico, $idPrioridad, (int)$_SESSION['usuario_id']);
            $_SESSION['panel_exito'] = "Ticket asignado correctamente.";
        } catch (InvalidArgumentException $e) {
            $_SESSION['panel_error'] = $e->getMessage();
        } catch (PDOException $e) {
            if (SecurityHelper::esErrorConexionBd($e)) {
                throw $e;
            }
            SecurityHelper::registrarError('TicketController::asignarTecnico', $e);
            $_SESSION['panel_error'] = SecurityHelper::mensajeErrorPdo(
                $e,
                'No se pudo completar la asignación del ticket.',
                'Ya existe un registro conflictivo al asignar el ticket.',
                'El técnico o nivel de prioridad seleccionado ya no es válido.'
            );
        } catch (Throwable $e) {
            if (SecurityHelper::esErrorConexionBd($e)) {
                throw $e;
            }
            SecurityHelper::registrarError('TicketController::asignarTecnico', $e);
            $_SESSION['panel_error'] = "No se pudo completar la asignación del ticket.";
        }

        header('Location: index.php?ruta=panel#modulo-supervisor');
        exit;
    }

    /**
     * Registra diagnóstico, solución y cambio de estado delegando la transacción a TicketService.
     */
    public static function resolver(): void {
        if (empty($_SESSION['usuario_id'])) {
            $_SESSION['auth_error'] = 'Tu sesión expiró o debes iniciar sesión para continuar.';
            header('Location: index.php?ruta=login');
            exit;
        }

        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            SecurityHelper::responderError(
                405,
                'La actualización de atención del ticket solo acepta solicitudes seguras (POST).'
            );
        }

        if (!SecurityHelper::validarCsrf()) {
            $_SESSION['panel_error'] = "Por seguridad, tu sesión de formulario expiró. Recarga la página e intenta nuevamente.";
            header('Location: index.php?ruta=panel#modulo-tecnico');
            exit;
        }

        $rolId   = (int)($_SESSION['usuario_rol_id'] ?? 0);
        $rolNorm = strtolower(trim($_SESSION['usuario_rol_nombre'] ?? ''));

        if (!in_array($rolId, [2, 3, 4], true) && !in_array($rolNorm, ['supervisor', 'supervisor de soporte', 'tecnico', 'técnico', 'tecnico ti', 'técnico ti', 'administrador', 'admin'], true)) {
            $_SESSION['panel_error'] = "Acceso denegado. No tienes permisos para atender tickets.";
            header('Location: index.php?ruta=panel');
            exit;
        }

        $idTicket       = (int)($_POST['ticket_id'] ?? 0);
        $diagnostico    = trim($_POST['diagnostico'] ?? '');
        $comentario     = trim($_POST['comentario'] ?? '');
        $solucion       = trim($_POST['solucion_aplicada'] ?? '');
        $idEstado       = (int)($_POST['id_estado'] ?? 3);
        $idEvaluacionIa = (int)($_POST['evaluacion_id'] ?? 0);
        $decisionIa     = trim($_POST['decision_ia'] ?? '');

        try {
            $pdo = Conexion::getConexion();
            $ticketService = new TicketService($pdo);
            $ticketService->resolverTicket(
                $idTicket,
                (int)$_SESSION['usuario_id'],
                $rolId,
                $rolNorm,
                $diagnostico,
                $solucion,
                $comentario,
                $idEstado,
                $idEvaluacionIa > 0 ? $idEvaluacionIa : null,
                $decisionIa
            );
            $_SESSION['panel_exito'] = "Atención y diagnóstico del ticket guardados correctamente.";
        } catch (InvalidArgumentException $e) {
            $_SESSION['panel_error'] = $e->getMessage();
        } catch (PDOException $e) {
            if (SecurityHelper::esErrorConexionBd($e)) {
                throw $e;
            }
            SecurityHelper::registrarError('TicketController::resolver', $e);
            $_SESSION['panel_error'] = SecurityHelper::mensajeErrorPdo(
                $e,
                'No se pudo guardar la atención del ticket.',
                'Ya existe un registro duplicado para el diagnóstico de este ticket.',
                'El estado o ticket seleccionado ya no es válido.'
            );
        } catch (Throwable $e) {
            if (SecurityHelper::esErrorConexionBd($e)) {
                throw $e;
            }
            SecurityHelper::registrarError('TicketController::resolver', $e);
            $_SESSION['panel_error'] = "No se pudo guardar la atención del ticket.";
        }

        header('Location: index.php?ruta=panel#modulo-tecnico');
        exit;
    }

    /**
     * Cierra definitivamente un ticket Resuelto (exclusivo Supervisor o Administrador).
     */
    public static function cerrar(): void {
        if (empty($_SESSION['usuario_id'])) {
            $_SESSION['auth_error'] = 'Tu sesión expiró o debes iniciar sesión para continuar.';
            header('Location: index.php?ruta=login');
            exit;
        }

        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            SecurityHelper::responderError(
                405,
                'El cierre definitivo de tickets solo acepta solicitudes seguras (POST).'
            );
        }

        if (!SecurityHelper::validarCsrf()) {
            $_SESSION['panel_error'] = "Por seguridad, tu sesión de formulario expiró. Recarga la página e intenta nuevamente.";
            header('Location: index.php?ruta=panel#modulo-supervisor');
            exit;
        }

        $rolId      = (int)($_SESSION['usuario_rol_id'] ?? 0);
        $rolNorm    = strtolower(trim($_SESSION['usuario_rol_nombre'] ?? ''));
        $idTicket   = (int)($_POST['ticket_id'] ?? 0);
        $comentario = trim($_POST['comentario_cierre'] ?? '');

        try {
            $pdo = Conexion::getConexion();
            $ticketService = new TicketService($pdo);
            $ticketService->cerrarTicket($idTicket, (int)$_SESSION['usuario_id'], $rolId, $rolNorm, $comentario);
            $_SESSION['panel_exito'] = "Ticket cerrado definitivamente.";
        } catch (InvalidArgumentException $e) {
            $_SESSION['panel_error'] = $e->getMessage();
        } catch (PDOException $e) {
            if (SecurityHelper::esErrorConexionBd($e)) {
                throw $e;
            }
            SecurityHelper::registrarError('TicketController::cerrar', $e);
            $_SESSION['panel_error'] = SecurityHelper::mensajeErrorPdo(
                $e,
                'No se pudo cerrar el ticket.',
                'Conflicto al cerrar el ticket.',
                'El ticket o estado de cierre ya no es válido.'
            );
        } catch (Throwable $e) {
            if (SecurityHelper::esErrorConexionBd($e)) {
                throw $e;
            }
            SecurityHelper::registrarError('TicketController::cerrar', $e);
            $_SESSION['panel_error'] = "No se pudo cerrar el ticket.";
        }

        header('Location: index.php?ruta=panel#modulo-supervisor');
        exit;
    }

    /**
     * Entrega de forma autenticada y segura una evidencia adjunta desde uploads/.
     */
    public static function verEvidencia(): void {
        if (empty($_SESSION['usuario_id'])) {
            $_SESSION['auth_error'] = 'Tu sesión expiró o debes iniciar sesión para visualizar esta evidencia.';
            header('Location: index.php?ruta=login');
            exit;
        }

        $idEvidencia = (int)($_GET['id'] ?? 0);
        if ($idEvidencia <= 0) {
            SecurityHelper::responderError(400, 'El identificador de evidencia proporcionado no es válido.');
        }

        try {
            $pdo = Conexion::getConexion();
            $ticketModel = new TicketModel($pdo);
            $evidencia = $ticketModel->obtenerEvidenciaPorId($idEvidencia);

            if (!$evidencia) {
                SecurityHelper::responderError(404, 'La evidencia solicitada no existe o fue retirada.');
            }

            $idUsuario = (int)$_SESSION['usuario_id'];
            $rolId     = (int)($_SESSION['usuario_rol_id'] ?? 0);
            $rolNorm   = strtolower(trim($_SESSION['usuario_rol_nombre'] ?? ''));

            $esAdmin      = ($rolId === 4) || in_array($rolNorm, ['administrador', 'admin'], true);
            $esSupervisor = ($rolId === 2) || in_array($rolNorm, ['supervisor', 'supervisor de soporte'], true);
            $esTecnicoAsignado = ((int)$evidencia['id_tecnico_asignado'] === $idUsuario);
            $esSolicitanteDueno = ((int)$evidencia['id_Solicitante'] === $idUsuario);

            if (!$esAdmin && !$esSupervisor && !$esTecnicoAsignado && !$esSolicitanteDueno) {
                SecurityHelper::responderError(403, 'No tienes permisos para acceder a esta evidencia.');
            }

            $carpetaUploads = realpath(dirname(__DIR__, 2) . DIRECTORY_SEPARATOR . 'uploads');
            $nombreSeguro   = basename((string)$evidencia['ruta_archivo']);
            $rutaArchivo    = $carpetaUploads ? realpath($carpetaUploads . DIRECTORY_SEPARATOR . $nombreSeguro) : false;

            if (!$carpetaUploads || !$rutaArchivo || !str_starts_with($rutaArchivo, $carpetaUploads) || !is_file($rutaArchivo)) {
                SecurityHelper::responderError(404, 'El archivo físico de la evidencia ya no se encuentra disponible en el servidor.');
            }

            $finfo = new finfo(FILEINFO_MIME_TYPE);
            $mime = $finfo->file($rutaArchivo) ?: 'application/octet-stream';
            $mimesSeguros = ['image/jpeg', 'image/png', 'image/webp', 'application/pdf'];
            $disposicion = in_array($mime, $mimesSeguros, true) ? 'inline' : 'attachment';

            header('X-Content-Type-Options: nosniff');
            header('Content-Type: ' . $mime);
            header('Content-Length: ' . filesize($rutaArchivo));
            header('Content-Disposition: ' . $disposicion . '; filename="' . preg_replace('/[^a-zA-Z0-9._-]/', '_', $nombreSeguro) . '"');
            readfile($rutaArchivo);
            exit;
        } catch (Throwable $e) {
            if (SecurityHelper::esErrorConexionBd($e)) {
                throw $e;
            }
            SecurityHelper::registrarError('TicketController::verEvidencia', $e);
            SecurityHelper::responderError(500, 'No fue posible recuperar la evidencia solicitada en este momento.');
        }
    }
}
