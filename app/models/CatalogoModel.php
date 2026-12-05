<?php
// app/models/CatalogoModel.php - Consultas preparadas para Servicios, Categorias, Prioridades y Estados

class CatalogoModel {
    private PDO $pdo;

    public function __construct(PDO $pdo) {
        $this->pdo = $pdo;
    }

    /**
     * Lista servicios activos (para formularios públicos y de gestión).
     */
    public function listarServiciosActivos(): array {
        $stmt = $this->pdo->query(
            "SELECT id, nombre, descripcion FROM Servicios WHERE estado = 'Activo' ORDER BY id ASC"
        );
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    /**
     * Lista todos los servicios.
     */
    public function listarServicios(): array {
        $stmt = $this->pdo->query(
            "SELECT id, nombre, descripcion, estado FROM Servicios ORDER BY id ASC"
        );
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    /**
     * Verifica si un servicio existe y se encuentra activo.
     */
    public function servicioActivoExiste(int $idServicio): bool {
        $stmt = $this->pdo->prepare(
            "SELECT 1 FROM Servicios WHERE id = :id_servicio AND estado = 'Activo' LIMIT 1"
        );
        $stmt->execute([':id_servicio' => $idServicio]);
        return (bool)$stmt->fetchColumn();
    }

    /**
     * Verifica si un servicio existe (sin importar estado).
     */
    public function servicioExiste(int $idServicio): bool {
        $stmt = $this->pdo->prepare("SELECT 1 FROM Servicios WHERE id = :id LIMIT 1");
        $stmt->execute([':id' => $idServicio]);
        return (bool)$stmt->fetchColumn();
    }

    /**
     * Crea un nuevo servicio TI.
     */
    public function crearServicio(string $nombre, ?string $descripcion = null): int {
        $stmt = $this->pdo->prepare(
            "INSERT INTO Servicios (nombre, descripcion, estado) VALUES (:nombre, :descripcion, 'Activo')"
        );
        $stmt->execute([
            ':nombre'      => trim($nombre),
            ':descripcion' => ($descripcion !== null && trim($descripcion) !== '') ? trim($descripcion) : null,
        ]);
        return (int)$this->pdo->lastInsertId();
    }

    /**
     * Lista todas las categorías con el nombre del servicio asociado.
     */
    public function listarCategorias(): array {
        $stmt = $this->pdo->query(
            "SELECT c.id, c.id_servicios, c.nombre, c.descripcion, s.nombre AS servicio_nombre
             FROM Categorias c
             INNER JOIN Servicios s ON c.id_servicios = s.id
             ORDER BY c.id ASC"
        );
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    /**
     * Verifica si una categoría existe.
     */
    public function categoriaExiste(int $idCategoria): bool {
        $stmt = $this->pdo->prepare("SELECT 1 FROM Categorias WHERE id = :id LIMIT 1");
        $stmt->execute([':id' => $idCategoria]);
        return (bool)$stmt->fetchColumn();
    }

    /**
     * Verifica si una categoría pertenece a un servicio específico.
     */
    public function categoriaPerteneceAServicio(int $idCategoria, int $idServicio): bool {
        $stmt = $this->pdo->prepare(
            "SELECT 1 FROM Categorias WHERE id = :id_cat AND id_servicios = :id_serv LIMIT 1"
        );
        $stmt->execute([
            ':id_cat'  => $idCategoria,
            ':id_serv' => $idServicio,
        ]);
        return (bool)$stmt->fetchColumn();
    }

    /**
     * Obtiene la primera categoría asociada a un servicio.
     */
    public function obtenerPrimeraCategoriaDeServicio(int $idServicio): ?int {
        $stmt = $this->pdo->prepare(
            "SELECT id FROM Categorias WHERE id_servicios = :id_serv ORDER BY id ASC LIMIT 1"
        );
        $stmt->execute([':id_serv' => $idServicio]);
        $fila = $stmt->fetch(PDO::FETCH_ASSOC);
        return $fila ? (int)$fila['id'] : null;
    }

    /**
     * Crea una nueva categoría asociada a un servicio.
     */
    public function crearCategoria(int $idServicio, string $nombre, ?string $descripcion = null): int {
        $stmt = $this->pdo->prepare(
            "INSERT INTO Categorias (id_servicios, nombre, descripcion) VALUES (:id_servicio, :nombre, :descripcion)"
        );
        $stmt->execute([
            ':id_servicio' => $idServicio,
            ':nombre'      => trim($nombre),
            ':descripcion' => ($descripcion !== null && trim($descripcion) !== '') ? trim($descripcion) : null,
        ]);
        return (int)$this->pdo->lastInsertId();
    }

    /**
     * Lista todos los niveles de prioridad.
     */
    public function listarPrioridades(): array {
        $stmt = $this->pdo->query(
            "SELECT id, nivel, tiempoResolucionHoras, color FROM Prioridades ORDER BY id ASC"
        );
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    /**
     * Verifica si una prioridad existe.
     */
    public function prioridadExiste(int $idPrioridad): bool {
        $stmt = $this->pdo->prepare("SELECT 1 FROM Prioridades WHERE id = :id LIMIT 1");
        $stmt->execute([':id' => $idPrioridad]);
        return (bool)$stmt->fetchColumn();
    }

    /**
     * Crea una nueva prioridad usando las columnas reales (tiempoResolucionHoras, color).
     */
    public function crearPrioridad(string $nivel, int $tiempoResolucionHoras, string $color): int {
        $stmt = $this->pdo->prepare(
            "INSERT INTO Prioridades (nivel, tiempoResolucionHoras, color)
             VALUES (:nivel, :horas, :color)"
        );
        $stmt->execute([
            ':nivel' => trim($nivel),
            ':horas' => $tiempoResolucionHoras,
            ':color' => strtoupper(trim($color)),
        ]);
        return (int)$this->pdo->lastInsertId();
    }

    /**
     * Lista todos los estados de ticket.
     */
    public function listarEstados(): array {
        $stmt = $this->pdo->query("SELECT id, nombre FROM Estados ORDER BY id ASC");
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    /**
     * Verifica si un estado existe.
     */
    public function estadoExiste(int $idEstado): bool {
        $stmt = $this->pdo->prepare("SELECT 1 FROM Estados WHERE id = :id LIMIT 1");
        $stmt->execute([':id' => $idEstado]);
        return (bool)$stmt->fetchColumn();
    }

    /**
     * Crea un nuevo estado de ticket.
     */
    public function crearEstado(string $nombre): int {
        $stmt = $this->pdo->prepare("INSERT INTO Estados (nombre) VALUES (:nombre)");
        $stmt->execute([':nombre' => trim($nombre)]);
        return (int)$this->pdo->lastInsertId();
    }
}
