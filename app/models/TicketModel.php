<?php
// app/models/TicketModel.php - Consultas preparadas para Tickets, Evidencias y Diagnósticos

class TicketModel {
    private PDO $pdo;

    public function __construct(PDO $pdo) {
        $this->pdo = $pdo;
    }

    /**
     * Obtiene y avanza de forma segura el correlativo TCK-XXXX dentro de una transacción activa.
     */
    public function obtenerSiguienteCodigo(): string {
        $stmt = $this->pdo->prepare("SELECT ultimo_numero FROM SecuenciaTickets WHERE id = 1 FOR UPDATE");
        $stmt->execute();
        $fila = $stmt->fetch(PDO::FETCH_ASSOC);

        if (!$fila) {
            throw new RuntimeException("No está inicializada la secuencia de tickets en SecuenciaTickets (id = 1).");
        }

        $siguiente = (int)$fila['ultimo_numero'] + 1;

        $upd = $this->pdo->prepare("UPDATE SecuenciaTickets SET ultimo_numero = :num WHERE id = 1");
        $upd->execute([':num' => $siguiente]);

        return sprintf("TCK-%04d", $siguiente);
    }

    /**
     * Obtiene un ticket por su ID (para validaciones de estado, propiedad y asignación).
     */
    public function obtenerPorId(int $idTicket): ?array {
        $stmt = $this->pdo->prepare(
            "SELECT id, codigo_ticket, id_Solicitante, id_tecnico_asignado,
                    id_servicio, id_categoria, id_prioridad, id_estado, fechaCierre
             FROM Tickets
             WHERE id = :id
             LIMIT 1"
        );
        $stmt->execute([':id' => $idTicket]);
        $fila = $stmt->fetch(PDO::FETCH_ASSOC);
        return $fila ?: null;
    }

    /**
     * Obtiene el detalle completo de un ticket con catálogos y datos del solicitante para anonimización y RAG.
     */
    public function obtenerDetalleParaRag(int $idTicket): ?array {
        $sql = "SELECT t.id, t.codigo_ticket, t.id_Solicitante, t.id_tecnico_asignado,
                       t.id_servicio, t.id_categoria, t.id_prioridad, t.id_estado,
                       t.titulo, t.descripcion,
                       u.nombre AS solicitante_nombre, u.apellido AS solicitante_apellido,
                       u.email AS solicitante_email, u.telefono AS solicitante_telefono,
                       s.nombre AS servicio_nombre, c.nombre AS categoria_nombre,
                       p.nivel AS prioridad_nivel, e.nombre AS estado_nombre
                FROM Tickets t
                INNER JOIN Usuarios u ON t.id_Solicitante = u.id
                INNER JOIN Servicios s ON t.id_servicio = s.id
                INNER JOIN Categorias c ON t.id_categoria = c.id
                INNER JOIN Prioridades p ON t.id_prioridad = p.id
                INNER JOIN Estados e ON t.id_estado = e.id
                WHERE t.id = :id
                LIMIT 1";
        $stmt = $this->pdo->prepare($sql);
        $stmt->execute([':id' => $idTicket]);
        $fila = $stmt->fetch(PDO::FETCH_ASSOC);
        return $fila ?: null;
    }

    /**
     * Inserta un nuevo ticket en la base de datos.
     */
    public function crear(array $datos): int {
        $sql = "INSERT INTO Tickets (
                    codigo_ticket,
                    id_Solicitante,
                    id_servicio,
                    id_categoria,
                    id_prioridad,
                    id_estado,
                    titulo,
                    descripcion
                ) VALUES (
                    :codigo_ticket,
                    :id_Solicitante,
                    :id_servicio,
                    :id_categoria,
                    :id_prioridad,
                    :id_estado,
                    :titulo,
                    :descripcion
                )";

        $stmt = $this->pdo->prepare($sql);
        $stmt->execute([
            ':codigo_ticket'  => $datos['codigo_ticket'],
            ':id_Solicitante' => $datos['id_Solicitante'],
            ':id_servicio'    => $datos['id_servicio'],
            ':id_categoria'   => $datos['id_categoria'],
            ':id_prioridad'   => $datos['id_prioridad'],
            ':id_estado'      => $datos['id_estado'],
            ':titulo'         => $datos['titulo'],
            ':descripcion'    => $datos['descripcion']
        ]);

        return (int)$this->pdo->lastInsertId();
    }

    /**
     * Inserta un registro de evidencia adjunta.
     */
    public function registrarEvidencia(int $idTicket, string $nombreArchivo, string $tipoArchivo, int $pesoKb): bool {
        $stmt = $this->pdo->prepare(
            "INSERT INTO EvidenciasTickets (id_ticket, ruta_archivo, tipo_archivo, peso_kb) 
             VALUES (:ticket, :ruta, :tipo, :peso)"
        );
        return $stmt->execute([
            ':ticket' => $idTicket,
            ':ruta'   => $nombreArchivo,
            ':tipo'   => $tipoArchivo,
            ':peso'   => $pesoKb
        ]);
    }

    /**
     * Obtiene una evidencia por su ID junto con datos del ticket para control de autorización.
     */
    public function obtenerEvidenciaPorId(int $idEvidencia): ?array {
        $sql = "SELECT ev.id, ev.id_ticket, ev.ruta_archivo, ev.tipo_archivo, ev.peso_kb,
                       t.codigo_ticket, t.id_Solicitante, t.id_tecnico_asignado
                FROM EvidenciasTickets ev
                INNER JOIN Tickets t ON ev.id_ticket = t.id
                WHERE ev.id = :id
                LIMIT 1";
        $stmt = $this->pdo->prepare($sql);
        $stmt->execute([':id' => $idEvidencia]);
        $fila = $stmt->fetch(PDO::FETCH_ASSOC);
        return $fila ?: null;
    }

    /**
     * Agrupa evidencias por id_ticket para una lista de IDs de tickets (evita consultas N+1).
     */
    public function listarEvidenciasPorTickets(array $idsTickets): array {
        $idsLimpios = array_values(array_unique(array_filter(array_map('intval', $idsTickets), static fn($v) => $v > 0)));
        if (empty($idsLimpios)) {
            return [];
        }

        $placeholders = implode(',', array_fill(0, count($idsLimpios), '?'));
        $sql = "SELECT id, id_ticket, ruta_archivo, tipo_archivo, peso_kb
                FROM EvidenciasTickets
                WHERE id_ticket IN ({$placeholders})
                ORDER BY id ASC";
        $stmt = $this->pdo->prepare($sql);
        $stmt->execute($idsLimpios);

        $mapa = [];
        foreach ($stmt->fetchAll(PDO::FETCH_ASSOC) as $ev) {
            $tid = (int)$ev['id_ticket'];
            $mapa[$tid][] = $ev;
        }
        return $mapa;
    }

    /**
     * Consulta pública del estado de un ticket por código y correo del solicitante.
     */
    public function consultarPublico(string $codigo, string $correo): ?array {
        $sql = "SELECT 
                    t.codigo_ticket,
                    CONCAT(u.nombre, ' ', u.apellido) AS nombre_solicitante,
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
                INNER JOIN Servicios s ON t.id_servicio = s.id
                INNER JOIN Estados e ON t.id_estado = e.id
                INNER JOIN Prioridades p ON t.id_prioridad = p.id
                LEFT JOIN DiagnosticoSoluciones ds ON ds.id_ticket = t.id
                WHERE t.codigo_ticket = :codigo AND u.email = :correo
                LIMIT 1";

        $stmt = $this->pdo->prepare($sql);
        $stmt->execute([
            ':codigo' => $codigo,
            ':correo' => $correo
        ]);
        $ticket = $stmt->fetch(PDO::FETCH_ASSOC);
        return $ticket ?: null;
    }

    /**
     * Lista tickets registrados por un solicitante específico.
     */
    public function listarPorSolicitante(int $idSolicitante): array {
        $sql = "SELECT t.id, t.codigo_ticket, t.titulo, t.horaCreacion, t.id_estado,
                       s.nombre AS servicio, c.nombre AS categoria, e.nombre AS estado
                FROM Tickets t
                INNER JOIN Servicios s ON t.id_servicio = s.id
                INNER JOIN Categorias c ON t.id_categoria = c.id
                INNER JOIN Estados e ON t.id_estado = e.id
                WHERE t.id_Solicitante = :id_solicitante
                ORDER BY t.horaCreacion DESC";
        $stmt = $this->pdo->prepare($sql);
        $stmt->execute([':id_solicitante' => $idSolicitante]);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    /**
     * Lista tickets asignados a un técnico específico, incluyendo diagnóstico previo si existe.
     */
    public function listarPorTecnicoAsignado(int $idTecnico): array {
        $sql = "SELECT t.id, t.codigo_ticket, t.titulo, t.descripcion, t.horaCreacion,
                       t.id_estado, t.id_prioridad, t.id_tecnico_asignado,
                       u.email AS email_solicitante, s.nombre AS servicio,
                       c.nombre AS categoria, p.nivel AS prioridad, e.nombre AS estado,
                       ds.diagnostico_tecnico, ds.solucionAplicada AS solucion_aplicada
                FROM Tickets t
                INNER JOIN Usuarios u ON t.id_Solicitante = u.id
                INNER JOIN Servicios s ON t.id_servicio = s.id
                INNER JOIN Categorias c ON t.id_categoria = c.id
                INNER JOIN Prioridades p ON t.id_prioridad = p.id
                INNER JOIN Estados e ON t.id_estado = e.id
                LEFT JOIN DiagnosticoSoluciones ds ON ds.id_ticket = t.id
                WHERE t.id_tecnico_asignado = :id_tecnico
                ORDER BY t.horaCreacion DESC";
        $stmt = $this->pdo->prepare($sql);
        $stmt->execute([':id_tecnico' => $idTecnico]);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    /**
     * Lista todos los tickets para gestión de Supervisor y Administrador.
     */
    public function listarTodosParaGestion(): array {
        $sql = "SELECT t.id, t.codigo_ticket, t.titulo, t.descripcion, t.horaCreacion,
                       t.id_estado, t.id_prioridad, t.id_tecnico_asignado,
                       u.email AS email_solicitante, s.nombre AS servicio,
                       c.nombre AS categoria, p.nivel AS prioridad, e.nombre AS estado,
                       ds.diagnostico_tecnico, ds.solucionAplicada AS solucion_aplicada
                FROM Tickets t
                INNER JOIN Usuarios u ON t.id_Solicitante = u.id
                INNER JOIN Servicios s ON t.id_servicio = s.id
                INNER JOIN Categorias c ON t.id_categoria = c.id
                INNER JOIN Prioridades p ON t.id_prioridad = p.id
                INNER JOIN Estados e ON t.id_estado = e.id
                LEFT JOIN DiagnosticoSoluciones ds ON ds.id_ticket = t.id
                ORDER BY t.horaCreacion DESC";
        return $this->pdo->query($sql)->fetchAll(PDO::FETCH_ASSOC);
    }

    /**
     * Asigna técnico responsable, prioridad y estado actualizado al ticket.
     */
    public function asignarTecnico(int $idTicket, int $idTecnico, int $idPrioridad, int $idEstadoNuevo): bool {
        $stmt = $this->pdo->prepare(
            "UPDATE Tickets
             SET id_tecnico_asignado = :id_tecnico,
                 id_prioridad = :id_prioridad,
                 id_estado = :id_estado
             WHERE id = :id_ticket"
        );
        return $stmt->execute([
            ':id_tecnico'   => $idTecnico,
            ':id_prioridad' => $idPrioridad,
            ':id_estado'    => $idEstadoNuevo,
            ':id_ticket'    => $idTicket
        ]);
    }

    /**
     * Actualiza el estado del ticket, horaModificar y registra fechaCierre cuando pasa a Resuelto o Cerrado.
     */
    public function actualizarEstado(int $idTicket, int $idEstado, bool $marcarFechaCierre): bool {
        if ($marcarFechaCierre) {
            $sql = "UPDATE Tickets
                    SET id_estado = :id_estado,
                        horaModificar = CURRENT_TIMESTAMP,
                        fechaCierre = NOW()
                    WHERE id = :id_ticket";
        } else {
            $sql = "UPDATE Tickets
                    SET id_estado = :id_estado,
                        horaModificar = CURRENT_TIMESTAMP
                    WHERE id = :id_ticket";
        }

        $stmt = $this->pdo->prepare($sql);
        return $stmt->execute([
            ':id_estado' => $idEstado,
            ':id_ticket' => $idTicket
        ]);
    }

    /**
     * Registra o actualiza el diagnóstico técnico y la solución aplicada en DiagnosticoSoluciones.
     */
    public function guardarDiagnosticoSolucion(int $idTicket, int $idTecnico, string $diagnostico, string $solucion): bool {
        $sql = "INSERT INTO DiagnosticoSoluciones (id_ticket, id_tecnico, diagnostico_tecnico, solucionAplicada)
                VALUES (:id_ticket, :id_tecnico, :diagnostico, :solucion)
                ON DUPLICATE KEY UPDATE
                    id_tecnico = VALUES(id_tecnico),
                    diagnostico_tecnico = VALUES(diagnostico_tecnico),
                    solucionAplicada = VALUES(solucionAplicada)";
        $stmt = $this->pdo->prepare($sql);
        return $stmt->execute([
            ':id_ticket'   => $idTicket,
            ':id_tecnico'  => $idTecnico,
            ':diagnostico' => $diagnostico,
            ':solucion'    => $solucion
        ]);
    }
}
