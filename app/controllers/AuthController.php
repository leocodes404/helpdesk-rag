<?php
// app/controllers/AuthController.php - Controlador seguro de autenticación y registro público (Solicitante)

require_once __DIR__ . '/../../config/conexion.php';
require_once __DIR__ . '/../models/UsuarioModel.php';
require_once __DIR__ . '/../services/SecurityHelper.php';

class AuthController {
    /**
     * Muestra la pantalla de acceso / registro público.
     */
    public static function mostrarLogin(): void {
        if (!empty($_SESSION['usuario_id'])) {
            header('Location: index.php?ruta=panel');
            exit;
        }

        // Asegurar generación de token CSRF antes de renderizar los formularios
        SecurityHelper::obtenerTokenCsrf();

        // Mensajes flash
        $authError = $_SESSION['auth_error'] ?? null;
        $authExito = $_SESSION['auth_exito'] ?? null;
        $authTab   = $_SESSION['auth_tab'] ?? 'login';
        $authEmail = $_SESSION['auth_email'] ?? '';

        unset($_SESSION['auth_error'], $_SESSION['auth_exito'], $_SESSION['auth_tab'], $_SESSION['auth_email']);

        require __DIR__ . '/../../views/erp/login.php';
    }

    /**
     * Procesa la autenticación de usuarios (POST) usando únicamente password_verify().
     */
    public static function autenticar(): void {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            SecurityHelper::responderError(
                405,
                'El inicio de sesión solo acepta solicitudes enviadas desde el formulario de acceso (POST).'
            );
        }

        if (!SecurityHelper::validarCsrf()) {
            $_SESSION['auth_error'] = "Por seguridad, tu sesión de formulario expiró. Recarga la página e intenta nuevamente.";
            $_SESSION['auth_tab']   = 'login';
            header('Location: index.php?ruta=login');
            exit;
        }

        $correo = strtolower(trim($_POST['correo'] ?? ''));
        $clave  = $_POST['clave'] ?? '';

        if ($correo === '' || $clave === '') {
            $_SESSION['auth_error'] = "Por favor ingresa tu correo electrónico y contraseña.";
            $_SESSION['auth_tab']   = 'login';
            $_SESSION['auth_email'] = $correo;
            header('Location: index.php?ruta=login');
            exit;
        }

        if (!filter_var($correo, FILTER_VALIDATE_EMAIL)) {
            $_SESSION['auth_error'] = "Ingresa un correo electrónico con formato válido.";
            $_SESSION['auth_tab']   = 'login';
            $_SESSION['auth_email'] = $correo;
            header('Location: index.php?ruta=login');
            exit;
        }

        try {
            $pdo = Conexion::getConexion();
            $usuarioModel = new UsuarioModel($pdo);
            $usuario = $usuarioModel->buscarPorCorreo($correo);

            // Verificación estricta solo con password_verify (sin respaldo en texto plano)
            $hashValido = ($usuario !== null)
                && (($usuario['estado'] ?? '') === 'Activo')
                && is_string($usuario['password_hash'] ?? null)
                && password_verify($clave, $usuario['password_hash']);

            if (!$hashValido) {
                // Mensaje unificado para impedir enumeración de usuarios
                $_SESSION['auth_error'] = "Credenciales inválidas. Verifica tu correo y contraseña.";
                $_SESSION['auth_tab']   = 'login';
                $_SESSION['auth_email'] = $correo;
                header('Location: index.php?ruta=login');
                exit;
            }

            // Inicio de sesión exitoso con regeneración de ID
            session_regenerate_id(true);
            $_SESSION['usuario_id']         = (int)$usuario['id'];
            $_SESSION['usuario_nombre']     = trim($usuario['nombre'] . ' ' . $usuario['apellido']);
            $_SESSION['usuario_correo']     = $usuario['email'];
            $_SESSION['usuario_rol_id']     = (int)$usuario['id_Rol'];
            $_SESSION['usuario_rol_nombre'] = $usuario['rol_nombre'] ?? 'Solicitante';

            header('Location: index.php?ruta=panel');
            exit;

        } catch (Throwable $e) {
            if (SecurityHelper::esErrorConexionBd($e)) {
                throw $e;
            }
            SecurityHelper::registrarError('AuthController::autenticar', $e);
            $_SESSION['auth_error'] = "No fue posible procesar el inicio de sesión. Intenta nuevamente.";
            $_SESSION['auth_tab']   = 'login';
            $_SESSION['auth_email'] = $correo;
            header('Location: index.php?ruta=login');
            exit;
        }
    }

    /**
     * Procesa el registro público de cuentas forzando siempre el rol Solicitante (id_Rol = 1).
     */
    public static function registrar(): void {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            SecurityHelper::responderError(
                405,
                'El registro de cuentas solo acepta solicitudes enviadas desde el formulario correspondiente (POST).'
            );
        }

        if (!SecurityHelper::validarCsrf()) {
            $_SESSION['auth_error'] = "Por seguridad, tu sesión de formulario expiró. Recarga la página e intenta nuevamente.";
            $_SESSION['auth_tab']   = 'registro';
            header('Location: index.php?ruta=login');
            exit;
        }

        $nombre          = trim($_POST['nombre'] ?? '');
        $apellido        = trim($_POST['apellido'] ?? '');
        $email           = strtolower(trim($_POST['email'] ?? ''));
        $telefono        = trim($_POST['telefono'] ?? '');
        $password        = $_POST['password'] ?? '';
        $passwordConfirm = $_POST['password_confirm'] ?? '';

        // Seguridad RBAC: el registro público SIEMPRE asigna rol Solicitante (1)
        $idRolSolicitante = 1;

        if ($nombre === '' || $apellido === '' || $email === '' || $password === '') {
            $_SESSION['auth_error'] = "Todos los campos obligatorios deben completarse.";
            $_SESSION['auth_tab']   = 'registro';
            $_SESSION['auth_email'] = $email;
            header('Location: index.php?ruta=login');
            exit;
        }

        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $_SESSION['auth_error'] = "El formato del correo electrónico institucional no es válido.";
            $_SESSION['auth_tab']   = 'registro';
            $_SESSION['auth_email'] = $email;
            header('Location: index.php?ruta=login');
            exit;
        }

        if (strlen($password) < 8) {
            $_SESSION['auth_error'] = "La contraseña debe tener una longitud mínima de 8 caracteres.";
            $_SESSION['auth_tab']   = 'registro';
            $_SESSION['auth_email'] = $email;
            header('Location: index.php?ruta=login');
            exit;
        }

        if ($password !== $passwordConfirm) {
            $_SESSION['auth_error'] = "Las contraseñas ingresadas no coinciden. Verifíquelas e intente nuevamente.";
            $_SESSION['auth_tab']   = 'registro';
            $_SESSION['auth_email'] = $email;
            header('Location: index.php?ruta=login');
            exit;
        }

        try {
            $pdo = Conexion::getConexion();
            $usuarioModel = new UsuarioModel($pdo);

            if ($usuarioModel->existeCorreo($email)) {
                $_SESSION['auth_error'] = "No se pudo completar el registro porque el correo ya está asociado a una cuenta.";
                $_SESSION['auth_tab']   = 'login';
                $_SESSION['auth_email'] = $email;
                header('Location: index.php?ruta=login');
                exit;
            }

            $passwordHash = password_hash($password, PASSWORD_DEFAULT);

            $usuarioModel->crearUsuario([
                'id_rol'        => $idRolSolicitante,
                'nombre'        => $nombre,
                'apellido'      => $apellido,
                'email'         => $email,
                'password_hash' => $passwordHash,
                'telefono'      => $telefono !== '' ? $telefono : null,
                'estado'        => 'Activo'
            ]);

            $_SESSION['auth_exito'] = "¡Cuenta de Solicitante creada exitosamente! Ya puedes iniciar sesión.";
            $_SESSION['auth_tab']   = 'login';
            $_SESSION['auth_email'] = $email;
            header('Location: index.php?ruta=login');
            exit;

        } catch (PDOException $e) {
            if (SecurityHelper::esErrorConexionBd($e)) {
                throw $e;
            }
            SecurityHelper::registrarError('AuthController::registrar', $e);
            $_SESSION['auth_error'] = SecurityHelper::mensajeErrorPdo(
                $e,
                'No fue posible crear la cuenta en este momento. Intenta nuevamente.',
                'Ya existe una cuenta registrada con ese correo electrónico.',
                'El rol configurado para el registro no se encuentra disponible.'
            );
            $_SESSION['auth_tab']   = 'registro';
            $_SESSION['auth_email'] = $email;
            header('Location: index.php?ruta=login');
            exit;
        } catch (Throwable $e) {
            if (SecurityHelper::esErrorConexionBd($e)) {
                throw $e;
            }
            SecurityHelper::registrarError('AuthController::registrar', $e);
            $_SESSION['auth_error'] = "No fue posible crear la cuenta en este momento. Intenta nuevamente.";
            $_SESSION['auth_tab']   = 'registro';
            $_SESSION['auth_email'] = $email;
            header('Location: index.php?ruta=login');
            exit;
        }
    }

    /**
     * Cierra la sesión activa del usuario únicamente vía POST con validación CSRF.
     */
    public static function logout(): void {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            SecurityHelper::responderError(
                405,
                'El cierre de sesión debe ejecutarse de forma segura desde el botón Cerrar sesión del panel.'
            );
        }

        if (!SecurityHelper::validarCsrf()) {
            $_SESSION['panel_error'] = "Por seguridad, tu sesión de formulario expiró. Recarga la página e intenta cerrar sesión nuevamente.";
            header('Location: index.php?ruta=panel');
            exit;
        }

        $_SESSION = [];

        if (ini_get("session.use_cookies")) {
            $params = session_get_cookie_params();
            setcookie(
                session_name(),
                '',
                time() - 42000,
                $params["path"],
                $params["domain"],
                $params["secure"],
                $params["httponly"]
            );
        }

        session_destroy();
        header('Location: index.php?ruta=login');
        exit;
    }
}
