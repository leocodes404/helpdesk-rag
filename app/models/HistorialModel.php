<?php
// app/models/HistorialModel.php

class HistorialModel {
    private PDO $pdo;

    public function __construct(PDO $pdo) {
        $this->pdo = $pdo;
    }

    public function registrarCambio(
        int $idTicket,
        int $idUsuarioAccion,
        int $idEstadoAnterior,
        int $idEstadoNuevo,
        ?string $comentario = null
    ): bool {
        $stmt = $this->pdo->prepare(
            "INSERT INTO HistorialEstados
                (id_ticket, id_usuario_accion, id_estado_anterior, id_estado_nuevo, comentario_cambio)
             VALUES
                (:ticket, :usuario, :est_ant, :est_nue, :comentario)"
        );

        return $stmt->execute([
            ':ticket'     => $idTicket,
            ':usuario'    => $idUsuarioAccion,
            ':est_ant'    => $idEstadoAnterior,
            ':est_nue'    => $idEstadoNuevo,
            ':comentario' => $comentario
        ]);
    }

    public function listarRecientes(int $limite = 50): array {
        $sql = "SELECT h.hora_creacion, h.comentario_cambio, t.codigo_ticket,
                       CONCAT(u.nombre, ' ', u.apellido) AS usuario_nombre,
                       ea.nombre AS estado_anterior, en.nombre AS estado_nuevo
                FROM HistorialEstados h
                INNER JOIN Tickets t ON h.id_ticket = t.id
                INNER JOIN Usuarios u ON h.id_usuario_accion = u.id
                INNER JOIN Estados ea ON h.id_estado_anterior = ea.id
                INNER JOIN Estados en ON h.id_estado_nuevo = en.id
                ORDER BY h.hora_creacion DESC
                LIMIT :limite";
        $stmt = $this->pdo->prepare($sql);
        $stmt->bindValue(':limite', $limite, PDO::PARAM_INT);
        $stmt->execute();
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }
}