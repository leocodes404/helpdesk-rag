<?php
// app/models/ConocimientoModel.php - Consultas preparadas PDO para la tabla BaseConocimiento

class ConocimientoModel {
    private PDO $pdo;

    public function __construct(PDO $pdo) {
        $this->pdo = $pdo;
    }

    /**
     * Lista todos los artículos de la Base de Conocimiento (activos e inactivos) para Admin y Supervisor.
     */
    public function listarTodos(): array {
        $sql = "SELECT bc.id,
                       bc.id_categoria,
                       bc.id_usuario_creador,
                       bc.titulo,
                       bc.tipo_recurso,
                       bc.contenido,
                       bc.palabras_clave,
                       bc.ruta_archivo,
                       bc.estado,
                       bc.horaCreacion,
                       bc.horaModificar,
                       COALESCE(bc.horaModificar, bc.horaCreacion) AS fecha_actualizacion,
                       c.nombre AS categoria_nombre,
                       s.nombre AS servicio_nombre,
                       CONCAT(u.nombre, ' ', u.apellido) AS creador_nombre
                FROM BaseConocimiento bc
                INNER JOIN Categorias c ON bc.id_categoria = c.id
                INNER JOIN Servicios s ON c.id_servicios = s.id
                LEFT JOIN Usuarios u ON bc.id_usuario_creador = u.id
                ORDER BY COALESCE(bc.horaModificar, bc.horaCreacion) DESC, bc.id DESC";

        return $this->pdo->query($sql)->fetchAll(PDO::FETCH_ASSOC);
    }

    /**
     * Lista únicamente los artículos activos (estado = 1) para consulta del Técnico y el pipeline RAG.
     */
    public function listarActivos(): array {
        $sql = "SELECT bc.id,
                       bc.id_categoria,
                       bc.id_usuario_creador,
                       bc.titulo,
                       bc.tipo_recurso,
                       bc.contenido,
                       bc.palabras_clave,
                       bc.ruta_archivo,
                       bc.estado,
                       bc.horaCreacion,
                       bc.horaModificar,
                       COALESCE(bc.horaModificar, bc.horaCreacion) AS fecha_actualizacion,
                       c.nombre AS categoria_nombre,
                       s.nombre AS servicio_nombre,
                       CONCAT(u.nombre, ' ', u.apellido) AS creador_nombre
                FROM BaseConocimiento bc
                INNER JOIN Categorias c ON bc.id_categoria = c.id
                INNER JOIN Servicios s ON c.id_servicios = s.id
                LEFT JOIN Usuarios u ON bc.id_usuario_creador = u.id
                WHERE bc.estado = 1
                ORDER BY COALESCE(bc.horaModificar, bc.horaCreacion) DESC, bc.id DESC";

        return $this->pdo->query($sql)->fetchAll(PDO::FETCH_ASSOC);
    }

    /**
     * Obtiene un artículo específico por su ID o null si no existe.
     */
    public function obtenerPorId(int $id): ?array {
        $sql = "SELECT bc.id,
                       bc.id_categoria,
                       bc.id_usuario_creador,
                       bc.titulo,
                       bc.tipo_recurso,
                       bc.contenido,
                       bc.palabras_clave,
                       bc.ruta_archivo,
                       bc.estado,
                       bc.horaCreacion,
                       bc.horaModificar,
                       COALESCE(bc.horaModificar, bc.horaCreacion) AS fecha_actualizacion,
                       c.nombre AS categoria_nombre,
                       s.nombre AS servicio_nombre,
                       CONCAT(u.nombre, ' ', u.apellido) AS creador_nombre
                FROM BaseConocimiento bc
                INNER JOIN Categorias c ON bc.id_categoria = c.id
                INNER JOIN Servicios s ON c.id_servicios = s.id
                LEFT JOIN Usuarios u ON bc.id_usuario_creador = u.id
                WHERE bc.id = :id
                LIMIT 1";

        $stmt = $this->pdo->prepare($sql);
        $stmt->execute([':id' => $id]);
        $fila = $stmt->fetch(PDO::FETCH_ASSOC);
        return $fila ?: null;
    }

    /**
     * Inserta un nuevo artículo en BaseConocimiento.
     */
    public function crear(array $datos): int {
        $sql = "INSERT INTO BaseConocimiento
                    (id_categoria, id_usuario_creador, titulo, tipo_recurso, contenido, palabras_clave, ruta_archivo, estado)
                VALUES
                    (:id_categoria, :id_usuario_creador, :titulo, :tipo_recurso, :contenido, :palabras_clave, :ruta_archivo, :estado)";

        $stmt = $this->pdo->prepare($sql);
        $stmt->execute([
            ':id_categoria'       => (int)$datos['id_categoria'],
            ':id_usuario_creador' => (int)$datos['id_usuario_creador'],
            ':titulo'             => trim((string)$datos['titulo']),
            ':tipo_recurso'       => (string)$datos['tipo_recurso'],
            ':contenido'          => trim((string)$datos['contenido']),
            ':palabras_clave'     => ($datos['palabras_clave'] ?? '') !== '' ? trim((string)$datos['palabras_clave']) : null,
            ':ruta_archivo'       => ($datos['ruta_archivo'] ?? null) ?: null,
            ':estado'             => isset($datos['estado']) ? (int)$datos['estado'] : 1,
        ]);

        return (int)$this->pdo->lastInsertId();
    }

    /**
     * Actualiza los campos editables de un artículo existente y marca horaModificar = NOW().
     */
    public function actualizar(int $id, array $datos): bool {
        $sql = "UPDATE BaseConocimiento
                SET id_categoria   = :id_categoria,
                    titulo         = :titulo,
                    tipo_recurso   = :tipo_recurso,
                    contenido      = :contenido,
                    palabras_clave = :palabras_clave,
                    horaModificar  = NOW()
                WHERE id = :id";

        $stmt = $this->pdo->prepare($sql);
        return $stmt->execute([
            ':id_categoria'   => (int)$datos['id_categoria'],
            ':titulo'         => trim((string)$datos['titulo']),
            ':tipo_recurso'   => (string)$datos['tipo_recurso'],
            ':contenido'      => trim((string)$datos['contenido']),
            ':palabras_clave' => ($datos['palabras_clave'] ?? '') !== '' ? trim((string)$datos['palabras_clave']) : null,
            ':id'             => $id,
        ]);
    }

    /**
     * Desactiva (0) o reactiva (1) lógicamente un artículo para preservar trazabilidad.
     */
    public function cambiarEstado(int $id, int $estado): bool {
        $estadoNorm = ($estado === 1) ? 1 : 0;
        $stmt = $this->pdo->prepare(
            "UPDATE BaseConocimiento
             SET estado = :estado,
                 horaModificar = NOW()
             WHERE id = :id"
        );
        return $stmt->execute([
            ':estado' => $estadoNorm,
            ':id'     => $id,
        ]);
    }

    /**
     * Recupera artículos activos más relevantes usando FULLTEXT (NATURAL LANGUAGE MODE)
     * con respaldo automático por LIKE cuando la consulta es corta o no retorna coincidencias.
     */
    public function buscarRelevantes(string $textoConsulta, ?int $idCategoria = null, int $limite = 3): array {
        $consulta = trim($textoConsulta);
        $limite   = max(1, min($limite, 10));

        // 1. Intento principal con índice FULLTEXT
        if (mb_strlen($consulta) >= 3) {
            try {
                $resultados = $this->buscarFulltext($consulta, $idCategoria, $limite);
                if (!empty($resultados)) {
                    return $resultados;
                }

                // Si con filtro de categoría no hubo match exacto, intentar búsqueda global en artículos activos
                if ($idCategoria !== null) {
                    $resultados = $this->buscarFulltext($consulta, null, $limite);
                    if (!empty($resultados)) {
                        return $resultados;
                    }
                }
            } catch (PDOException $e) {
                error_log('[HelpDesk RAG][ConocimientoModel::buscarRelevantes] Fallback LIKE tras error FULLTEXT: ' . $e->getMessage());
            }
        }

        // 2. Respaldo automático con LIKE sobre palabras clave / términos
        if ($consulta !== '') {
            $resultadosLike = $this->buscarLike($consulta, $idCategoria, $limite);
            if (!empty($resultadosLike)) {
                return $resultadosLike;
            }
        }

        // 3. Último respaldo: artículos activos de la categoría indicada
        if ($idCategoria !== null && $idCategoria > 0) {
            $sqlCat = "SELECT bc.id, bc.id_categoria, bc.titulo, bc.tipo_recurso,
                              bc.contenido, bc.palabras_clave,
                              c.nombre AS categoria_nombre, s.nombre AS servicio_nombre
                       FROM BaseConocimiento bc
                       INNER JOIN Categorias c ON bc.id_categoria = c.id
                       INNER JOIN Servicios s ON c.id_servicios = s.id
                       WHERE bc.estado = 1 AND bc.id_categoria = :id_cat
                       ORDER BY COALESCE(bc.horaModificar, bc.horaCreacion) DESC
                       LIMIT :limite";
            $stmtCat = $this->pdo->prepare($sqlCat);
            $stmtCat->bindValue(':id_cat', $idCategoria, PDO::PARAM_INT);
            $stmtCat->bindValue(':limite', $limite, PDO::PARAM_INT);
            $stmtCat->execute();
            return $stmtCat->fetchAll(PDO::FETCH_ASSOC);
        }

        return [];
    }

    /**
     * Consulta FULLTEXT en modo lenguaje natural (parámetros diferenciados compatibles con EMULATE_PREPARES=false).
     */
    private function buscarFulltext(string $consulta, ?int $idCategoria, int $limite): array {
        $filtroCat = ($idCategoria !== null && $idCategoria > 0) ? " AND bc.id_categoria = :id_cat " : "";

        $sql = "SELECT bc.id,
                       bc.id_categoria,
                       bc.titulo,
                       bc.tipo_recurso,
                       bc.contenido,
                       bc.palabras_clave,
                       c.nombre AS categoria_nombre,
                       s.nombre AS servicio_nombre,
                       MATCH(bc.titulo, bc.contenido, bc.palabras_clave) AGAINST(:q_score IN NATURAL LANGUAGE MODE) AS relevancia
                FROM BaseConocimiento bc
                INNER JOIN Categorias c ON bc.id_categoria = c.id
                INNER JOIN Servicios s ON c.id_servicios = s.id
                WHERE bc.estado = 1
                  {$filtroCat}
                  AND MATCH(bc.titulo, bc.contenido, bc.palabras_clave) AGAINST(:q_where IN NATURAL LANGUAGE MODE)
                ORDER BY relevancia DESC, bc.id DESC
                LIMIT :limite";

        $stmt = $this->pdo->prepare($sql);
        $stmt->bindValue(':q_score', $consulta, PDO::PARAM_STR);
        $stmt->bindValue(':q_where', $consulta, PDO::PARAM_STR);
        if ($idCategoria !== null && $idCategoria > 0) {
            $stmt->bindValue(':id_cat', $idCategoria, PDO::PARAM_INT);
        }
        $stmt->bindValue(':limite', $limite, PDO::PARAM_INT);
        $stmt->execute();

        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    /**
     * Búsqueda de respaldo por LIKE sobre palabras relevantes.
     */
    private function buscarLike(string $consulta, ?int $idCategoria, int $limite): array {
        $tokens = preg_split('/[\s,.;:!?¿¡()\/\-]+/u', mb_strtolower($consulta), -1, PREG_SPLIT_NO_EMPTY) ?: [];
        $palabras = array_values(array_unique(array_filter($tokens, static fn($w) => mb_strlen($w) >= 3)));
        $palabras = array_slice($palabras, 0, 5);

        if (empty($palabras)) {
            $palabras = [$consulta];
        }

        $condiciones = [];
        $params = [];
        foreach ($palabras as $palabra) {
            $like = '%' . $palabra . '%';
            $condiciones[] = "(bc.titulo LIKE ? OR bc.contenido LIKE ? OR COALESCE(bc.palabras_clave, '') LIKE ?)";
            $params[] = $like;
            $params[] = $like;
            $params[] = $like;
        }

        $whereLike = implode(' OR ', $condiciones);
        $orderCat  = '';
        if ($idCategoria !== null && $idCategoria > 0) {
            $orderCat = "(bc.id_categoria = ?) DESC, ";
            $params[] = $idCategoria;
        }
        $params[] = $limite;

        $sql = "SELECT bc.id,
                       bc.id_categoria,
                       bc.titulo,
                       bc.tipo_recurso,
                       bc.contenido,
                       bc.palabras_clave,
                       c.nombre AS categoria_nombre,
                       s.nombre AS servicio_nombre
                FROM BaseConocimiento bc
                INNER JOIN Categorias c ON bc.id_categoria = c.id
                INNER JOIN Servicios s ON c.id_servicios = s.id
                WHERE bc.estado = 1
                  AND ({$whereLike})
                ORDER BY {$orderCat} COALESCE(bc.horaModificar, bc.horaCreacion) DESC
                LIMIT ?";

        $stmt = $this->pdo->prepare($sql);
        $idx = 1;
        foreach ($params as $val) {
            $tipo = is_int($val) ? PDO::PARAM_INT : PDO::PARAM_STR;
            $stmt->bindValue($idx++, $val, $tipo);
        }
        $stmt->execute();

        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }
}
