<?php
// app/controllers/IaController.php - Endpoints JSON protegidos para consulta RAG real y veredicto humano

require_once __DIR__ . '/../../config/conexion.php';
require_once __DIR__ . '/../models/TicketModel.php';
require_once __DIR__ . '/../models/EvaluacionIaModel.php';
require_once __DIR__ . '/../services/RagService.php';
require_once __DIR__ . '/../services/SecurityHelper.php';

class IaController {
    /**
     * Emite una respuesta JSON controlada con código HTTP y finaliza la ejecución.
     */
    private static function responderJson(int $status, array $payload): void {
        http_response_code($status);
        header('Content-Type: application/json; charset=utf-8');
        $esOk = ($status >= 200 && $status < 300);
        if (!array_key_exists('ok', $payload)) {
            $payload['ok'] = $esOk;
        }
        if (!array_key_exists('codigo', $payload)) {
            $payload['codigo'] = $status;
        }
        echo json_encode($payload, JSON_UNESCAPED_UNICODE);
        exit;
    }

    /**
     * Lee el cuerpo de la petición (soporta JSON o POST tradicional).
     */
    private static function obtenerPayload(): array {
        $contentType = strtolower((string)($_SERVER['CONTENT_TYPE'] ?? ''));
        if (str_contains($contentType, 'application/json')) {
            $raw = file_get_contents('php://input');
            $decoded = is_string($raw) ? json_decode($raw, true) : null;
            return is_array($decoded) ? $decoded : [];
        }
        return $_POST;
    }

    /**
     * Valida POST, sesión activa, rol autorizado (Supervisor 2, Técnico 3, Admin 4) y token CSRF.
     */
    private static function exigirPermisoYCsrf(array $payload): array {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            self::responderJson(405, [
                'exito'   => false,
                'mensaje' => 'Método HTTP no permitido. Usa POST.'
            ]);
        }

        if (empty($_SESSION['usuario_id'])) {
            self::responderJson(401, [
                'exito'   => false,
                'mensaje' => 'Tu sesión ha expirado. Inicia sesión nuevamente.'
            ]);
        }

        $rolId   = (int)($_SESSION['usuario_rol_id'] ?? 0);
        $rolNorm = strtolower(trim($_SESSION['usuario_rol_nombre'] ?? ''));

        $esAdmin      = ($rolId === 4) || in_array($rolNorm, ['administrador', 'admin'], true);
        $esSupervisor = ($rolId === 2) || in_array($rolNorm, ['supervisor', 'supervisor de soporte'], true);
        $esTecnico    = ($rolId === 3) || in_array($rolNorm, ['tecnico', 'técnico', 'tecnico ti', 'técnico ti'], true);

        if (!$esAdmin && !$esSupervisor && !$esTecnico) {
            self::responderJson(403, [
                'exito'   => false,
                'mensaje' => 'No tienes permisos para utilizar el Asistente IA.'
            ]);
        }

        $tokenRecibido = $_SERVER['HTTP_X_CSRF_TOKEN'] ?? ($payload['csrf_token'] ?? null);
        if (!SecurityHelper::validarCsrf(is_string($tokenRecibido) ? $tokenRecibido : null)) {
            self::responderJson(403, [
                'exito'   => false,
                'mensaje' => 'Por seguridad, tu sesión de formulario expiró. Recarga la página e intenta nuevamente.'
            ]);
        }

        return [
            'usuario_id'    => (int)$_SESSION['usuario_id'],
            'es_admin'      => $esAdmin,
            'es_supervisor' => $esSupervisor,
            'es_tecnico'    => $esTecnico,
        ];
    }

    /**
     * POST index.php?ruta=api-consultar-rag
     * Ejecuta consulta real contra Gemini API (con_rag o sin_rag) y persiste traza + latencia en MySQL.
     */
    public static function consultarRag(): void {
        $payload = self::obtenerPayload();
        $ctx     = self::exigirPermisoYCsrf($payload);

        $idTicket          = (int)($payload['id_ticket'] ?? ($payload['ticket_id'] ?? 0));
        $modoEvaluacion    = trim((string)($payload['modo_evaluacion'] ?? 'con_rag'));
        $consultaAdicional = trim((string)($payload['consulta_adicional'] ?? ''));

        if ($idTicket <= 0) {
            self::responderJson(400, [
                'exito'   => false,
                'mensaje' => 'Selecciona un ticket válido antes de consultar al Asistente RAG.'
            ]);
        }

        if (!in_array($modoEvaluacion, ['con_rag', 'sin_rag'], true)) {
            self::responderJson(400, [
                'exito'   => false,
                'mensaje' => 'Modo de evaluación inválido. Usa "con_rag" o "sin_rag".'
            ]);
        }

        if (mb_strlen($consultaAdicional) > 500) {
            self::responderJson(400, [
                'exito'   => false,
                'mensaje' => 'La consulta adicional no debe superar los 500 caracteres.'
            ]);
        }

        try {
            $pdo         = Conexion::getConexion();
            $ticketModel = new TicketModel($pdo);
            $ticket      = $ticketModel->obtenerPorId($idTicket);

            if (!$ticket) {
                self::responderJson(404, [
                    'exito'   => false,
                    'mensaje' => 'El ticket indicado no existe.'
                ]);
            }

            // Si es Técnico (ni Admin ni Supervisor), solo puede consultar IA sobre tickets asignados a él
            if ($ctx['es_tecnico'] && !$ctx['es_admin'] && !$ctx['es_supervisor']) {
                if ((int)$ticket['id_tecnico_asignado'] !== $ctx['usuario_id']) {
                    self::responderJson(403, [
                        'exito'   => false,
                        'mensaje' => 'Solo puedes consultar el Asistente RAG para tickets asignados a tu cuenta.'
                    ]);
                }
            }

            $ragService = new RagService($pdo);
            $resultado  = $ragService->generarRecomendacion(
                $idTicket,
                $ctx['usuario_id'],
                $modoEvaluacion,
                $consultaAdicional
            );

            self::responderJson(200, [
                'exito' => true,
                'data'  => $resultado,
            ]);
        } catch (RagServiceException $e) {
            self::responderJson($e->getHttpStatus(), [
                'exito'   => false,
                'mensaje' => $e->getMessage(),
            ]);
        } catch (Throwable $e) {
            if (SecurityHelper::esErrorConexionBd($e)) {
                self::responderJson(503, [
                    'exito'   => false,
                    'mensaje' => 'No se pudo conectar con la base de datos en este momento. Intenta nuevamente en unos minutos.'
                ]);
            }
            SecurityHelper::registrarError('IaController::consultarRag', $e);
            self::responderJson(502, [
                'exito'   => false,
                'mensaje' => 'Ocurrió un error interno al procesar la consulta con el Asistente IA.'
            ]);
        }
    }

    /**
     * POST index.php?ruta=api-decision-ia
     * Registra la decisión humana del técnico (aceptada, modificada, descartada) en EvaluacionesIA.
     */
    public static function registrarDecision(): void {
        $payload = self::obtenerPayload();
        $ctx     = self::exigirPermisoYCsrf($payload);

        $evaluacionId = (int)($payload['evaluacion_id'] ?? 0);
        $idTicket     = (int)($payload['id_ticket'] ?? ($payload['ticket_id'] ?? 0));
        $decision     = strtolower(trim((string)($payload['decision'] ?? '')));

        if ($evaluacionId <= 0 || $idTicket <= 0) {
            self::responderJson(400, [
                'exito'   => false,
                'mensaje' => 'Debes generar primero una propuesta real del Asistente IA antes de calificarla.'
            ]);
        }

        if (!in_array($decision, ['aceptada', 'modificada', 'descartada'], true)) {
            self::responderJson(400, [
                'exito'   => false,
                'mensaje' => 'Decisión inválida. Valores permitidos: aceptada, modificada o descartada.'
            ]);
        }

        try {
            $pdo = Conexion::getConexion();
            $evalModel = new EvaluacionIaModel($pdo);
            $eval = $evalModel->obtenerPorId($evaluacionId);

            if (!$eval || (int)$eval['id_ticket'] !== $idTicket) {
                self::responderJson(404, [
                    'exito'   => false,
                    'mensaje' => 'La evaluación IA indicada no corresponde al ticket seleccionado.'
                ]);
            }

            if ($ctx['es_tecnico'] && !$ctx['es_admin'] && !$ctx['es_supervisor']) {
                $esDuenoEval   = ((int)$eval['id_usuario_tecnico'] === $ctx['usuario_id']);
                $esTecAsignado = ((int)$eval['id_tecnico_asignado'] === $ctx['usuario_id']);
                if (!$esDuenoEval && !$esTecAsignado) {
                    self::responderJson(403, [
                        'exito'   => false,
                        'mensaje' => 'No tienes permisos para calificar evaluaciones de otros técnicos.'
                    ]);
                }
            }

            $actualizado = $evalModel->actualizarDecision($evaluacionId, $idTicket, $decision);
            if (!$actualizado) {
                self::responderJson(422, [
                    'exito'   => false,
                    'mensaje' => 'No se pudo actualizar la decisión sobre la propuesta IA.'
                ]);
            }

            self::responderJson(200, [
                'exito'         => true,
                'evaluacion_id' => $evaluacionId,
                'decision'      => $decision,
                'mensaje'       => 'Decisión humana registrada en EvaluacionesIA.'
            ]);
        } catch (Throwable $e) {
            if (SecurityHelper::esErrorConexionBd($e)) {
                self::responderJson(503, [
                    'exito'   => false,
                    'mensaje' => 'No se pudo conectar con la base de datos en este momento. Intenta nuevamente en unos minutos.'
                ]);
            }
            SecurityHelper::registrarError('IaController::registrarDecision', $e);
            self::responderJson(500, [
                'exito'   => false,
                'mensaje' => 'No fue posible registrar la decisión en este momento.'
            ]);
        }
    }
}
