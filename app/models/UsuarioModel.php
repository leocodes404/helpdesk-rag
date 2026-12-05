<?php
// app/models/UsuarioModel.php - Consultas preparadas para la tabla Usuarios y Roles

class UsuarioModel {
    private PDO $pdo;

    public function __construct(PDO $pdo) {
        $this->pdo = $pdo;
    }

    /**
     * Busca un usuario por su correo electrónico incluyendo el nombre del rol asignado.
     */
    public function buscarPorCorreo(string $email): ?array {
        $sql = "SELECT 
                    u.id, 
                    u.id_Rol, 
                    u.nombre, 
                    u.apellido, 
                    u.email, 
                    u.password_hash, 
                    u.telefono, 
                    u.estado, 
                    COALESCE(r.nombre, 'Solicitante') AS rol_nombre
                FROM Usuarios u
                LEFT JOIN Roles r ON u.id_Rol = r.id
                WHERE u.email = :correo
                LIMIT 1";

        $stmt = $this->pdo->prepare($sql);
        $stmt->execute([':correo' => strtolower(trim($email))]);
        $usuario = $stmt->fetch(PDO::FETCH_ASSOC);
        return $usuario ?: null;
    }

    /**
     * Verifica si un correo electrónico ya está registrado en el sistema.
     */
    public function existeCorreo(string $email): bool {
        $stmt = $this->pdo->prepare("SELECT COUNT(*) AS total FROM Usuarios WHERE email = :correo");
        $stmt->execute([':correo' => strtolower(trim($email))]);
        $res = $stmt->fetch(PDO::FETCH_ASSOC);
        return ((int)($res['total'] ?? 0)) > 0;
    }

    /**
     * Verifica si un rol existe en la tabla Roles.
     */
    public function rolExiste(int $idRol): bool {
        $stmt = $this->pdo->prepare("SELECT 1 FROM Roles WHERE id = :id LIMIT 1");
        $stmt->execute([':id' => $idRol]);
        return (bool)$stmt->fetchColumn();
    }

    /**
     * Obtiene el catálogo de roles registrados en la base de datos.
     */
    public function obtenerRoles(): array {
        try {
            $stmt = $this->pdo->query("SELECT id, nombre, descripcion FROM Roles ORDER BY id ASC");
            $roles = $stmt->fetchAll(PDO::FETCH_ASSOC);
            if (!empty($roles)) {
                return $roles;
            }
        } catch (PDOException $e) {
            error_log('[HelpDesk RAG][UsuarioModel] Error al consultar Roles: ' . $e->getMessage());
        }

        return [
            ['id' => 1, 'nombre' => 'Solicitante', 'descripcion' => 'Consulta los tickets que ha registrado'],
            ['id' => 2, 'nombre' => 'Supervisor', 'descripcion' => 'Revisa incidencias y asigna técnicos'],
            ['id' => 3, 'nombre' => 'Tecnico', 'descripcion' => 'Atiende los tickets asignados'],
            ['id' => 4, 'nombre' => 'Administrador', 'descripcion' => 'Gestión integral del sistema y usuarios']
        ];
    }

    /**
     * Inserta un nuevo usuario completo en la tabla Usuarios.
     */
    public function crearUsuario(array $datos): int {
        $sql = "INSERT INTO Usuarios (id_Rol, nombre, apellido, email, password_hash, telefono, estado) 
                VALUES (:id_rol, :nombre, :apellido, :email, :password_hash, :telefono, :estado)";
        
        $stmt = $this->pdo->prepare($sql);
        $stmt->execute([
            ':id_rol'        => (int)$datos['id_rol'],
            ':nombre'        => trim($datos['nombre']),
            ':apellido'      => trim($datos['apellido']),
            ':email'         => strtolower(trim($datos['email'])),
            ':password_hash' => $datos['password_hash'],
            ':telefono'      => $datos['telefono'] ?? null,
            ':estado'        => $datos['estado'] ?? 'Activo'
        ]);
        return (int)$this->pdo->lastInsertId();
    }

    /**
     * Registra un nuevo solicitante (rol 1) desde el portal público con hash aleatorio no utilizable.
     */
    public function crearSolicitante(string $nombre, string $apellido, string $email): int {
        $hashAleatorio = password_hash(bin2hex(random_bytes(16)), PASSWORD_DEFAULT);

        $stmt = $this->pdo->prepare(
            "INSERT INTO Usuarios (id_Rol, nombre, apellido, email, password_hash, estado) 
             VALUES (1, :nombre, :apellido, :email, :password_hash, 'Activo')"
        );
        $stmt->execute([
            ':nombre'        => trim($nombre),
            ':apellido'      => trim($apellido),
            ':email'         => strtolower(trim($email)),
            ':password_hash' => $hashAleatorio
        ]);
        return (int)$this->pdo->lastInsertId();
    }

    /**
     * Lista todos los usuarios junto con el nombre de su rol para el módulo de administración.
     */
    public function listarTodos(): array {
        $sql = "SELECT u.id, u.id_Rol, u.nombre, u.apellido, u.email, u.telefono, u.estado,
                       COALESCE(r.nombre, 'Sin rol') AS rol
                FROM Usuarios u
                LEFT JOIN Roles r ON u.id_Rol = r.id
                ORDER BY u.id ASC";
        return $this->pdo->query($sql)->fetchAll(PDO::FETCH_ASSOC);
    }

    /**
     * Lista técnicos activos para que el supervisor asigne tickets.
     */
    public function listarTecnicosActivos(): array {
        $sql = "SELECT u.id, u.nombre, u.apellido, u.email
                FROM Usuarios u
                LEFT JOIN Roles r ON u.id_Rol = r.id
                WHERE u.estado = 'Activo'
                  AND (u.id_Rol = 3 OR LOWER(TRIM(r.nombre)) IN ('tecnico', 'técnico', 'tecnico ti', 'técnico ti'))
                ORDER BY u.nombre ASC, u.apellido ASC";
        return $this->pdo->query($sql)->fetchAll(PDO::FETCH_ASSOC);
    }

    /**
     * Valida que el usuario indicado exista, esté activo y tenga rol Técnico.
     */
    public function esTecnicoActivo(int $idTecnico): bool {
        $sql = "SELECT 1
                FROM Usuarios u
                LEFT JOIN Roles r ON u.id_Rol = r.id
                WHERE u.id = :id
                  AND u.estado = 'Activo'
                  AND (u.id_Rol = 3 OR LOWER(TRIM(r.nombre)) IN ('tecnico', 'técnico', 'tecnico ti', 'técnico ti'))
                LIMIT 1";
        $stmt = $this->pdo->prepare($sql);
        $stmt->execute([':id' => $idTecnico]);
        return (bool)$stmt->fetchColumn();
    }

    /**
     * Alterna el estado entre Activo e Inactivo para un usuario.
     */
    public function alternarEstado(int $idUsuario): bool {
        $stmt = $this->pdo->prepare(
            "UPDATE Usuarios
             SET estado = IF(estado = 'Activo', 'Inactivo', 'Activo')
             WHERE id = :id"
        );
        return $stmt->execute([':id' => $idUsuario]);
    }
}
