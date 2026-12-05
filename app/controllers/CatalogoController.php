<?php
// app/controllers/CatalogoController.php - Alta de catálogos base delegada a CatalogoModel

require_once __DIR__ . '/../../config/conexion.php';
require_once __DIR__ . '/../models/CatalogoModel.php';
require_once __DIR__ . '/../services/SecurityHelper.php';

class CatalogoController {
    private static function exigirAdminYCsrf(): void {
        if (empty($_SESSION['usuario_id'])) {
            $_SESSION['auth_error'] = 'Tu sesión expiró o debes iniciar sesión para continuar.';
            header('Location: index.php?ruta=login');
            exit;
        }

        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            SecurityHelper::responderError(
                405,
                'La administración de catálogos solo acepta solicitudes seguras (POST) desde el panel.'
            );
        }

        $rolId   = (int)($_SESSION['usuario_rol_id'] ?? 0);
        $rolNorm = strtolower(trim($_SESSION['usuario_rol_nombre'] ?? ''));

        if ($rolId !== 4 && !in_array($rolNorm, ['administrador', 'admin'], true)) {
            $_SESSION['panel_error'] = "Acceso denegado. Solo el Administrador puede modificar catálogos.";
            header('Location: index.php?ruta=panel');
            exit;
        }

        if (!SecurityHelper::validarCsrf()) {
            $_SESSION['panel_error'] = "Por seguridad, tu sesión de formulario expiró. Recarga la página e intenta nuevamente.";
            header('Location: index.php?ruta=panel#modulo-catalogos');
            exit;
        }
    }

    public static function crearServicio(): void {
        self::exigirAdminYCsrf();

        $nombre      = trim($_POST['nombre_servicio'] ?? '');
        $descripcion = trim($_POST['descripcion_servicio'] ?? '');

        if ($nombre === '' || mb_strlen($nombre) > 100) {
            $_SESSION['panel_error'] = "El nombre del servicio es obligatorio (máximo 100 caracteres).";
            header('Location: index.php?ruta=panel#modulo-catalogos');
            exit;
        }

        try {
            $pdo = Conexion::getConexion();
            $catalogoModel = new CatalogoModel($pdo);
            $catalogoModel->crearServicio($nombre, $descripcion);
            $_SESSION['panel_exito'] = "Servicio TI registrado correctamente.";
        } catch (PDOException $e) {
            if (SecurityHelper::esErrorConexionBd($e)) {
                throw $e;
            }
            SecurityHelper::registrarError('CatalogoController::crearServicio', $e);
            $_SESSION['panel_error'] = SecurityHelper::mensajeErrorPdo(
                $e,
                'No se pudo registrar el servicio. Intenta nuevamente.',
                'Ya existe un servicio registrado con ese nombre.'
            );
        } catch (Throwable $e) {
            if (SecurityHelper::esErrorConexionBd($e)) {
                throw $e;
            }
            SecurityHelper::registrarError('CatalogoController::crearServicio', $e);
            $_SESSION['panel_error'] = "No se pudo registrar el servicio. Intenta nuevamente.";
        }

        header('Location: index.php?ruta=panel#modulo-catalogos');
        exit;
    }

    public static function crearCategoria(): void {
        self::exigirAdminYCsrf();

        $nombre      = trim($_POST['nombre_categoria'] ?? '');
        $descripcion = trim($_POST['descripcion_categoria'] ?? '');
        $idServicio  = (int)($_POST['id_servicio'] ?? 0);

        if ($nombre === '' || mb_strlen($nombre) > 100) {
            $_SESSION['panel_error'] = "El nombre de la categoría es obligatorio (máximo 100 caracteres).";
            header('Location: index.php?ruta=panel#modulo-catalogos');
            exit;
        }

        if ($idServicio <= 0) {
            $_SESSION['panel_error'] = "Selecciona un servicio válido para asociar la categoría.";
            header('Location: index.php?ruta=panel#modulo-catalogos');
            exit;
        }

        try {
            $pdo = Conexion::getConexion();
            $catalogoModel = new CatalogoModel($pdo);

            if (!$catalogoModel->servicioExiste($idServicio)) {
                $_SESSION['panel_error'] = "El servicio seleccionado no existe en el catálogo.";
                header('Location: index.php?ruta=panel#modulo-catalogos');
                exit;
            }

            $catalogoModel->crearCategoria($idServicio, $nombre, $descripcion);
            $_SESSION['panel_exito'] = "Categoría registrada correctamente.";
        } catch (PDOException $e) {
            if (SecurityHelper::esErrorConexionBd($e)) {
                throw $e;
            }
            SecurityHelper::registrarError('CatalogoController::crearCategoria', $e);
            $_SESSION['panel_error'] = SecurityHelper::mensajeErrorPdo(
                $e,
                'No se pudo registrar la categoría. Verifica los datos e intenta nuevamente.',
                'Ya existe una categoría registrada con esos datos.',
                'El servicio asociado a la categoría ya no es válido.'
            );
        } catch (Throwable $e) {
            if (SecurityHelper::esErrorConexionBd($e)) {
                throw $e;
            }
            SecurityHelper::registrarError('CatalogoController::crearCategoria', $e);
            $_SESSION['panel_error'] = "No se pudo registrar la categoría. Verifica los datos e intenta nuevamente.";
        }

        header('Location: index.php?ruta=panel#modulo-catalogos');
        exit;
    }

    public static function crearPrioridad(): void {
        self::exigirAdminYCsrf();

        $nivel    = trim($_POST['nombre_prioridad'] ?? '');
        $horasSla = (int)($_POST['horas_sla'] ?? 0);
        $color    = strtoupper(trim($_POST['color_prioridad'] ?? '#2563EB'));

        if ($nivel === '' || mb_strlen($nivel) > 30 || $horasSla <= 0 || $horasSla > 720) {
            $_SESSION['panel_error'] = "Ingresa un nombre de prioridad válido y un SLA entre 1 y 720 horas.";
            header('Location: index.php?ruta=panel#modulo-catalogos');
            exit;
        }

        if (!preg_match('/^#[0-9A-F]{6}$/', $color)) {
            $color = '#2563EB';
        }

        try {
            $pdo = Conexion::getConexion();
            $catalogoModel = new CatalogoModel($pdo);
            $catalogoModel->crearPrioridad($nivel, $horasSla, $color);
            $_SESSION['panel_exito'] = "Nivel de prioridad registrado correctamente.";
        } catch (PDOException $e) {
            if (SecurityHelper::esErrorConexionBd($e)) {
                throw $e;
            }
            SecurityHelper::registrarError('CatalogoController::crearPrioridad', $e);
            $_SESSION['panel_error'] = SecurityHelper::mensajeErrorPdo(
                $e,
                'No se pudo registrar la prioridad. Intenta nuevamente.',
                'Ya existe una prioridad registrada con ese nivel.'
            );
        } catch (Throwable $e) {
            if (SecurityHelper::esErrorConexionBd($e)) {
                throw $e;
            }
            SecurityHelper::registrarError('CatalogoController::crearPrioridad', $e);
            $_SESSION['panel_error'] = "No se pudo registrar la prioridad. Intenta nuevamente.";
        }

        header('Location: index.php?ruta=panel#modulo-catalogos');
        exit;
    }

    public static function crearEstado(): void {
        self::exigirAdminYCsrf();

        $nombre = trim($_POST['nombre_estado'] ?? '');

        if ($nombre === '' || mb_strlen($nombre) > 50) {
            $_SESSION['panel_error'] = "El nombre del estado es obligatorio (máximo 50 caracteres).";
            header('Location: index.php?ruta=panel#modulo-catalogos');
            exit;
        }

        try {
            $pdo = Conexion::getConexion();
            $catalogoModel = new CatalogoModel($pdo);
            $catalogoModel->crearEstado($nombre);
            $_SESSION['panel_exito'] = "Estado de ticket registrado correctamente.";
        } catch (PDOException $e) {
            if (SecurityHelper::esErrorConexionBd($e)) {
                throw $e;
            }
            SecurityHelper::registrarError('CatalogoController::crearEstado', $e);
            $_SESSION['panel_error'] = SecurityHelper::mensajeErrorPdo(
                $e,
                'No se pudo registrar el estado. Intenta nuevamente.',
                'Ya existe un estado registrado con ese nombre.'
            );
        } catch (Throwable $e) {
            if (SecurityHelper::esErrorConexionBd($e)) {
                throw $e;
            }
            SecurityHelper::registrarError('CatalogoController::crearEstado', $e);
            $_SESSION['panel_error'] = "No se pudo registrar el estado. Intenta nuevamente.";
        }

        header('Location: index.php?ruta=panel#modulo-catalogos');
        exit;
    }
}
