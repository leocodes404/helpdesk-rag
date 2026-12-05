<?php
// app/models/EvaluacionIaModel.php - Consultas preparadas PDO para la tabla EvaluacionesIA

class EvaluacionIaModel {
    private PDO $pdo;

    public function __construct(PDO $pdo) {
        $this->pdo = $pdo;
    }

    /**
     * Registra una traza de inferencia IA/RAG en EvaluacionesIA y devuelve su ID.
     */
    public function registrar(array $datos): int {
        $sql = "INSERT INTO EvaluacionesIA (
                    id_ticket,
                    id_usuario_tecnico,
                    modo_evaluacion,
                    consulta_anonimizada,
                    fuentes_recuperadas_json,
                    respuesta_generada,
                    categoria_sugerida,
                    prioridad_sugerida,
                    modelo_ia,
                    latencia_ms,
                    decision_tecnico
                ) VALUES (
                    :id_ticket,
                    :id_usuario_tecnico,
                    :modo_evaluacion,
                    :consulta_anonimizada,
                    :fuentes_recuperadas_json,
                    :respuesta_generada,
                    :categoria_sugerida,
                    :prioridad_sugerida,
                    :modelo_ia,
                    :latencia_ms,
                    :decision_tecnico
                )";

        $stmt = $this->pdo->prepare($sql);
        $stmt->execute([
            ':id_ticket'                => (int)$datos['id_ticket'],
            ':id_usuario_tecnico'       => (int)$datos['id_usuario_tecnico'],
            ':modo_evaluacion'          => (string)($datos['modo_evaluacion'] ?? 'con_rag'),
            ':consulta_anonimizada'     => (string)$datos['consulta_anonimizada'],
            ':fuentes_recuperadas_json' => $datos['fuentes_recuperadas_json'] ?? null,
            ':respuesta_generada'       => (string)$datos['respuesta_generada'],
            ':categoria_sugerida'       => ($datos['categoria_sugerida'] ?? '') !== '' ? mb_substr((string)$datos['categoria_sugerida'], 0, 100) : null,
            ':prioridad_sugerida'       => ($datos['prioridad_sugerida'] ?? '') !== '' ? mb_substr((string)$datos['prioridad_sugerida'], 0, 50) : null,
            ':modelo_ia'                => mb_substr((string)$datos['modelo_ia'], 0, 80),
            ':latencia_ms'              => max(0, (int)$datos['latencia_ms']),
            ':decision_tecnico'         => (string)($datos['decision_tecnico'] ?? 'pendiente'),
        ]);

        return (int)$this->pdo->lastInsertId();
    }

    /**
     * Obtiene una evaluación específica junto con datos del ticket para validación de permisos.
     */
    public function obtenerPorId(int $idEvaluacion): ?array {
        $sql = "SELECT ev.id, ev.id_ticket, ev.id_usuario_tecnico, ev.decision_tecnico,
                       t.id_tecnico_asignado, t.codigo_ticket
                FROM EvaluacionesIA ev
                INNER JOIN Tickets t ON ev.id_ticket = t.id
                WHERE ev.id = :id
                LIMIT 1";
        $stmt = $this->pdo->prepare($sql);
        $stmt->execute([':id' => $idEvaluacion]);
        $fila = $stmt->fetch(PDO::FETCH_ASSOC);
        return $fila ?: null;
    }

    /**
     * Actualiza la decisión del técnico (aceptada, modificada, descartada) validando pertenencia al ticket.
     */
    public function actualizarDecision(int $idEvaluacion, int $idTicket, string $decision): bool {
        if (!in_array($decision, ['aceptada', 'modificada', 'descartada'], true)) {
            return false;
        }

        $stmt = $this->pdo->prepare(
            "UPDATE EvaluacionesIA
             SET decision_tecnico = :decision
             WHERE id = :id AND id_ticket = :id_ticket"
        );
        $stmt->execute([
            ':decision'  => $decision,
            ':id'        => $idEvaluacion,
            ':id_ticket' => $idTicket,
        ]);

        // Si ya tenía exactamente esa decisión, verificar existencia del par (id, id_ticket)
        if ($stmt->rowCount() > 0) {
            return true;
        }

        $check = $this->pdo->prepare(
            "SELECT 1 FROM EvaluacionesIA WHERE id = :id AND id_ticket = :id_ticket LIMIT 1"
        );
        $check->execute([':id' => $idEvaluacion, ':id_ticket' => $idTicket]);
        return (bool)$check->fetchColumn();
    }

    /**
     * Lista las trazas recientes de evaluaciones IA con JOIN a Tickets y Usuarios para Auditoría.
     */
    public function listarRecientes(int $limite = 20): array {
        $limite = max(1, min($limite, 100));
        $sql = "SELECT ev.id,
                       ev.id_ticket,
                       ev.id_usuario_tecnico,
                       ev.modo_evaluacion,
                       ev.consulta_anonimizada,
                       ev.fuentes_recuperadas_json,
                       ev.categoria_sugerida,
                       ev.prioridad_sugerida,
                       ev.modelo_ia,
                       ev.latencia_ms,
                       ev.decision_tecnico,
                       ev.horaCreacion,
                       t.codigo_ticket,
                       CONCAT(u.nombre, ' ', u.apellido) AS tecnico_nombre
                FROM EvaluacionesIA ev
                INNER JOIN Tickets t ON ev.id_ticket = t.id
                INNER JOIN Usuarios u ON ev.id_usuario_tecnico = u.id
                ORDER BY ev.horaCreacion DESC, ev.id DESC
                LIMIT :limite";

        $stmt = $this->pdo->prepare($sql);
        $stmt->bindValue(':limite', $limite, PDO::PARAM_INT);
        $stmt->execute();
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    /**
     * Calcula métricas reales de uso, adopción humana y latencia promedio (con_rag vs sin_rag).
     */
    public function obtenerMetricas(): array {
        $sql = "SELECT
                    COUNT(*) AS total,
                    SUM(CASE WHEN decision_tecnico = 'aceptada' THEN 1 ELSE 0 END) AS aceptada,
                    SUM(CASE WHEN decision_tecnico = 'modificada' THEN 1 ELSE 0 END) AS modificada,
                    SUM(CASE WHEN decision_tecnico = 'descartada' THEN 1 ELSE 0 END) AS descartada,
                    SUM(CASE WHEN decision_tecnico = 'pendiente' THEN 1 ELSE 0 END) AS pendiente,
                    ROUND(AVG(latencia_ms)) AS latencia_promedio_ms,
                    SUM(CASE WHEN modo_evaluacion = 'con_rag' THEN 1 ELSE 0 END) AS total_con_rag,
                    SUM(CASE WHEN modo_evaluacion = 'sin_rag' THEN 1 ELSE 0 END) AS total_sin_rag,
                    ROUND(AVG(CASE WHEN modo_evaluacion = 'con_rag' THEN latencia_ms END)) AS latencia_con_rag_ms,
                    ROUND(AVG(CASE WHEN modo_evaluacion = 'sin_rag' THEN latencia_ms END)) AS latencia_sin_rag_ms
                FROM EvaluacionesIA";

        $fila = $this->pdo->query($sql)->fetch(PDO::FETCH_ASSOC) ?: [];

        $total      = (int)($fila['total'] ?? 0);
        $aceptada   = (int)($fila['aceptada'] ?? 0);
        $modificada = (int)($fila['modificada'] ?? 0);
        $descartada = (int)($fila['descartada'] ?? 0);
        $pendiente  = (int)($fila['pendiente'] ?? 0);
        $evaluadas  = $aceptada + $modificada + $descartada;

        $tasaDirecta = $evaluadas > 0 ? round(($aceptada / $evaluadas) * 100, 1) : null;
        $tasaTotal   = $evaluadas > 0 ? round((($aceptada + $modificada) / $evaluadas) * 100, 1) : null;

        return [
            'total'                  => $total,
            'evaluadas'              => $evaluadas,
            'aceptada'               => $aceptada,
            'modificada'             => $modificada,
            'descartada'             => $descartada,
            'pendiente'              => $pendiente,
            'tasa_aceptacion'        => $tasaDirecta,
            'tasa_adopcion_total'    => $tasaTotal,
            'latencia_promedio_ms'   => $fila['latencia_promedio_ms'] !== null ? (int)$fila['latencia_promedio_ms'] : null,
            'total_con_rag'          => (int)($fila['total_con_rag'] ?? 0),
            'total_sin_rag'          => (int)($fila['total_sin_rag'] ?? 0),
            'latencia_con_rag_ms'    => $fila['latencia_con_rag_ms'] !== null ? (int)$fila['latencia_con_rag_ms'] : null,
            'latencia_sin_rag_ms'    => $fila['latencia_sin_rag_ms'] !== null ? (int)$fila['latencia_sin_rag_ms'] : null,
        ];
    }
}
