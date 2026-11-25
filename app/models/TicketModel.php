<?php
// app/models/TicketModel.php

class TicketModel {
    private PDO $pdo;

    public function __construct(PDO $pdo) {
        $this->pdo = $pdo;
    }

    /**
     * Obtiene y avanza de forma segura el correlativo TCK-XXXX dentro de una transacción activa
     */
    public function obtenerSiguienteCodigo(): string {
        $stmt = $this->pdo->prepare("SELECT ultimo_numero FROM SecuenciaTickets WHERE id = 1 FOR UPDATE");
        $stmt->execute();
        $fila = $stmt->fetch();

        if (!$fila) {
            throw new RuntimeException("No está inicializada la secuencia de tickets en SecuenciaTickets (id = 1).");
        }

        $siguiente = (int)$fila['ultimo_numero'] + 1;

        $upd = $this->pdo->prepare("UPDATE SecuenciaTickets SET ultimo_numero = :num WHERE id = 1");
        $upd->execute([':num' => $siguiente]);

        return sprintf("TCK-%04d", $siguiente);
    }

    /**
     * Cuenta el total de tickets registrados
     */
    public function contarTotal(): int {
        $stmt = $this->pdo->query("SELECT COUNT(*) AS total FROM Tickets");
        $res = $stmt->fetch();
        return (int)($res['total'] ?? 0);
    }

    /**
     * Inserta un nuevo ticket en la base de datos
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
     * Inserta un registro de evidencia adjunta
     */
    public function registrarEvidencia(int $idTicket, string $nombreArchivo, string $tipoArchivo, int $pesoKb): bool {
        $stmt = $this->pdo->prepare("INSERT INTO EvidenciasTickets (id_ticket, ruta_archivo, tipo_archivo, peso_kb) 
                                     VALUES (:ticket, :ruta, :tipo, :peso)");
        return $stmt->execute([
            ':ticket' => $idTicket,
            ':ruta'   => $nombreArchivo,
            ':tipo'   => $tipoArchivo,
            ':peso'   => $pesoKb
        ]);
    }

    /**
     * Consulta pública del estado de un ticket por código y correo del solicitante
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
        $ticket = $stmt->fetch();
        return $ticket ?: null;
    }
    public function listarPorSolicitante(int $idSolicitante): array {
    $sql = "SELECT t.id, t.codigo_ticket, t.titulo, t.horaCreacion,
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

    public function listarPorTecnicoAsignado(int $idTecnico): array {
        $sql = "SELECT t.id, t.codigo_ticket, t.titulo, t.descripcion, t.horaCreacion,
                    u.email AS email_solicitante, s.nombre AS servicio,
                    c.nombre AS categoria, p.nivel AS prioridad, e.nombre AS estado
                FROM Tickets t
                INNER JOIN Usuarios u ON t.id_Solicitante = u.id
                INNER JOIN Servicios s ON t.id_servicio = s.id
                INNER JOIN Categorias c ON t.id_categoria = c.id
                INNER JOIN Prioridades p ON t.id_prioridad = p.id
                INNER JOIN Estados e ON t.id_estado = e.id
                WHERE t.id_tecnico_asignado = :id_tecnico
                ORDER BY t.horaCreacion DESC";
        $stmt = $this->pdo->prepare($sql);
        $stmt->execute([':id_tecnico' => $idTecnico]);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    public function listarTodosParaGestion(): array {
        $sql = "SELECT t.id, t.codigo_ticket, t.titulo, t.descripcion, t.horaCreacion,
                    u.email AS email_solicitante, s.nombre AS servicio,
                    c.nombre AS categoria, p.nivel AS prioridad, e.nombre AS estado
                FROM Tickets t
                INNER JOIN Usuarios u ON t.id_Solicitante = u.id
                INNER JOIN Servicios s ON t.id_servicio = s.id
                INNER JOIN Categorias c ON t.id_categoria = c.id
                INNER JOIN Prioridades p ON t.id_prioridad = p.id
                INNER JOIN Estados e ON t.id_estado = e.id
                ORDER BY t.horaCreacion DESC";
        return $this->pdo->query($sql)->fetchAll(PDO::FETCH_ASSOC);
    }

    public function asignarTecnico(int $idTicket, int $idTecnico, int $idPrioridad): bool {
        $stmt = $this->pdo->prepare(
            "UPDATE Tickets
            SET id_tecnico_asignado = :id_tecnico,
                id_prioridad = :id_prioridad,
                id_estado = IF(id_estado = 1, 2, id_estado)
            WHERE id = :id_ticket"
        );
        return $stmt->execute([
            ':id_tecnico'  => $idTecnico,
            ':id_prioridad' => $idPrioridad,
            ':id_ticket'   => $idTicket
        ]);
    }
}