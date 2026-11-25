<?php
// app/controllers/UsuarioController.php - Gestión de usuarios y roles por el Administrador

require_once __DIR__ . '/../../config/conexion.php';
require_once __DIR__ . '/../models/UsuarioModel.php';

class UsuarioController {
    private static function exigirAdmin(): void {
        if (empty($_SESSION['usuario_id'])) {
            header('Location: index.php?ruta=login');
            exit;
        }

        $rolId   = (int)($_SESSION['usuario_rol_id'] ?? 0);
        $rolNorm = strtolower(trim($_SESSION['usuario_rol_nombre'] ?? ''));

        if ($rolId !== 4 && !in_array($rolNorm, ['administrador', 'admin'], true)) {
            $_SESSION['panel_error'] = "Acceso denegado. Solo el Administrador puede gestionar usuarios.";
            header('Location: index.php?ruta=panel');
            exit;
        }
    }

    /**
     * Registra un usuario desde el módulo Usuarios y Roles del panel (POST)
     */
    public static function crear(): void {
        self::exigirAdmin();

        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            header('Location: index.php?ruta=panel');
            exit;
        }

        $nombreCompleto = trim($_POST['nombre_completo'] ?? '');
        $correo         = strtolower(trim($_POST['correo'] ?? ''));
        $password       = $_POST['password'] ?? '';
        $idRol          = (int)($_POST['id_rol'] ?? 1);

        if ($nombreCompleto === '' || $correo === '' || $password === '') {
            $_SESSION['panel_error'] = "Completa nombre, correo y contraseña para registrar al usuario.";
            header('Location: index.php?ruta=panel');
            exit;
        }

        if (!filter_var($correo, FILTER_VALIDATE_EMAIL)) {
            $_SESSION['panel_error'] = "El correo electrónico ingresado no tiene un formato válido.";
            header('Location: index.php?ruta=panel');
            exit;
        }

        if (strlen($password) < 6) {
            $_SESSION['panel_error'] = "La contraseña debe tener al menos 6 caracteres.";
            header('Location: index.php?ruta=panel');
            exit;
        }

        try {
            $pdo = Conexion::getConexion();
            $usuarioModel = new UsuarioModel($pdo);

            if ($usuarioModel->existeCorreo($correo)) {
                $_SESSION['panel_error'] = "El correo ya se encuentra registrado en el sistema.";
                header('Location: index.php?ruta=panel');
                exit;
            }

            $partes   = explode(' ', $nombreCompleto, 2);
            $nombre   = $partes[0];
            $apellido = $partes[1] ?? 'Sistema';

            $usuarioModel->crearUsuario([
                'id_rol'        => $idRol,
                'nombre'        => $nombre,
                'apellido'      => $apellido,
                'email'         => $correo,
                'password_hash' => password_hash($password, PASSWORD_DEFAULT),
                'estado'        => 'Activo'
            ]);

            $_SESSION['panel_exito'] = "Usuario registrado correctamente.";
        } catch (Throwable $e) {
            $_SESSION['panel_error'] = "Error al registrar usuario: " . $e->getMessage();
        }

        header('Location: index.php?ruta=panel');
        exit;
    }

    /**
     * Activa o desactiva un usuario existente (POST)
     */
    public static function cambiarEstado(): void {
        self::exigirAdmin();

        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            header('Location: index.php?ruta=panel');
            exit;
        }

        $idUsuario = (int)($_POST['id_usuario'] ?? 0);

        if ($idUsuario <= 0) {
            $_SESSION['panel_error'] = "Identificador de usuario no válido.";
            header('Location: index.php?ruta=panel');
            exit;
        }

        if ($idUsuario === (int)$_SESSION['usuario_id']) {
            $_SESSION['panel_error'] = "No puedes desactivar tu propia cuenta en sesión.";
            header('Location: index.php?ruta=panel');
            exit;
        }

        try {
            $pdo = Conexion::getConexion();
            $usuarioModel = new UsuarioModel($pdo);
            $usuarioModel->alternarEstado($idUsuario);

            $_SESSION['panel_exito'] = "Estado del usuario actualizado.";
        } catch (Throwable $e) {
            $_SESSION['panel_error'] = "Error al actualizar estado: " . $e->getMessage();
        }

        header('Location: index.php?ruta=panel');
        exit;
    }
}