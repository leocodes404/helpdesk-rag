<?php
// app/controllers/UsuarioController.php - Gestión de usuarios y roles por el Administrador

require_once __DIR__ . '/../../config/conexion.php';
require_once __DIR__ . '/../models/UsuarioModel.php';
require_once __DIR__ . '/../services/SecurityHelper.php';

class UsuarioController {
    private static function exigirAdminYCsrf(): void {
        if (empty($_SESSION['usuario_id'])) {
            $_SESSION['auth_error'] = 'Tu sesión expiró o debes iniciar sesión para continuar.';
            header('Location: index.php?ruta=login');
            exit;
        }

        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            SecurityHelper::responderError(
                405,
                'La gestión de usuarios solo acepta solicitudes seguras (POST) desde el panel.'
            );
        }

        $rolId   = (int)($_SESSION['usuario_rol_id'] ?? 0);
        $rolNorm = strtolower(trim($_SESSION['usuario_rol_nombre'] ?? ''));

        if ($rolId !== 4 && !in_array($rolNorm, ['administrador', 'admin'], true)) {
            $_SESSION['panel_error'] = "Acceso denegado. Solo el Administrador puede gestionar usuarios.";
            header('Location: index.php?ruta=panel');
            exit;
        }

        if (!SecurityHelper::validarCsrf()) {
            $_SESSION['panel_error'] = "Por seguridad, tu sesión de formulario expiró. Recarga la página e intenta nuevamente.";
            header('Location: index.php?ruta=panel#modulo-usuarios');
            exit;
        }
    }

    /**
     * Registra un usuario desde el módulo Usuarios y Roles del panel (POST).
     */
    public static function crear(): void {
        self::exigirAdminYCsrf();

        $nombreCompleto = trim($_POST['nombre_completo'] ?? '');
        $correo         = strtolower(trim($_POST['correo'] ?? ''));
        $password       = $_POST['password'] ?? '';
        $idRol          = (int)($_POST['id_rol'] ?? 0);

        if ($nombreCompleto === '' || $correo === '' || $password === '') {
            $_SESSION['panel_error'] = "Completa nombre, correo y contraseña para registrar al usuario.";
            header('Location: index.php?ruta=panel#modulo-usuarios');
            exit;
        }

        if (!filter_var($correo, FILTER_VALIDATE_EMAIL)) {
            $_SESSION['panel_error'] = "El correo electrónico ingresado no tiene un formato válido.";
            header('Location: index.php?ruta=panel#modulo-usuarios');
            exit;
        }

        // Política unificada: mínimo 8 caracteres
        if (strlen($password) < 8) {
            $_SESSION['panel_error'] = "La contraseña debe tener al menos 8 caracteres.";
            header('Location: index.php?ruta=panel#modulo-usuarios');
            exit;
        }

        if ($idRol <= 0) {
            $_SESSION['panel_error'] = "Selecciona un rol válido para el usuario.";
            header('Location: index.php?ruta=panel#modulo-usuarios');
            exit;
        }

        try {
            $pdo = Conexion::getConexion();
            $usuarioModel = new UsuarioModel($pdo);

            if (!$usuarioModel->rolExiste($idRol)) {
                $_SESSION['panel_error'] = "El rol seleccionado no existe en el sistema.";
                header('Location: index.php?ruta=panel#modulo-usuarios');
                exit;
            }

            if ($usuarioModel->existeCorreo($correo)) {
                $_SESSION['panel_error'] = "El correo ya se encuentra registrado en el sistema.";
                header('Location: index.php?ruta=panel#modulo-usuarios');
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
        } catch (PDOException $e) {
            if (SecurityHelper::esErrorConexionBd($e)) {
                throw $e;
            }
            SecurityHelper::registrarError('UsuarioController::crear', $e);
            $_SESSION['panel_error'] = SecurityHelper::mensajeErrorPdo(
                $e,
                'No se pudo registrar el usuario. Intenta nuevamente.',
                'Ya existe un usuario registrado con ese correo electrónico.',
                'El rol seleccionado ya no es válido en el sistema.'
            );
        } catch (Throwable $e) {
            if (SecurityHelper::esErrorConexionBd($e)) {
                throw $e;
            }
            SecurityHelper::registrarError('UsuarioController::crear', $e);
            $_SESSION['panel_error'] = "No se pudo registrar el usuario. Intenta nuevamente.";
        }

        header('Location: index.php?ruta=panel#modulo-usuarios');
        exit;
    }

    /**
     * Activa o desactiva un usuario existente (POST).
     */
    public static function cambiarEstado(): void {
        self::exigirAdminYCsrf();

        $idUsuario = (int)($_POST['id_usuario'] ?? 0);

        if ($idUsuario <= 0) {
            $_SESSION['panel_error'] = "Identificador de usuario no válido.";
            header('Location: index.php?ruta=panel#modulo-usuarios');
            exit;
        }

        if ($idUsuario === (int)$_SESSION['usuario_id']) {
            $_SESSION['panel_error'] = "No puedes desactivar tu propia cuenta en sesión.";
            header('Location: index.php?ruta=panel#modulo-usuarios');
            exit;
        }

        try {
            $pdo = Conexion::getConexion();
            $usuarioModel = new UsuarioModel($pdo);
            $usuarioModel->alternarEstado($idUsuario);

            $_SESSION['panel_exito'] = "Estado del usuario actualizado.";
        } catch (Throwable $e) {
            if (SecurityHelper::esErrorConexionBd($e)) {
                throw $e;
            }
            SecurityHelper::registrarError('UsuarioController::cambiarEstado', $e);
            $_SESSION['panel_error'] = "No se pudo actualizar el estado del usuario.";
        }

        header('Location: index.php?ruta=panel#modulo-usuarios');
        exit;
    }
}
