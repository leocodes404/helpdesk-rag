<?php
// app/controllers/ConocimientoController.php - Controlador CRUD de Base de Conocimiento (Supervisor / Admin)

require_once __DIR__ . '/../../config/conexion.php';
require_once __DIR__ . '/../models/ConocimientoModel.php';
require_once __DIR__ . '/../models/CatalogoModel.php';
require_once __DIR__ . '/../services/SecurityHelper.php';

class ConocimientoController {
    private const REDIRECT_URL = 'index.php?ruta=panel#modulo-conocimiento';

    /**
     * Valida sesión activa, método POST, permiso RBAC (Supervisor o Admin) y token CSRF.
     */
    private static function exigirGestorYCsrf(): void {
        if (empty($_SESSION['usuario_id'])) {
            $_SESSION['auth_error'] = 'Tu sesión expiró o debes iniciar sesión para continuar.';
            header('Location: index.php?ruta=login');
            exit;
        }

        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            SecurityHelper::responderError(
                405,
                'La gestión de la Base de Conocimiento solo acepta solicitudes seguras (POST) desde el panel.'
            );
        }

        $rolId   = (int)($_SESSION['usuario_rol_id'] ?? 0);
        $rolNorm = strtolower(trim($_SESSION['usuario_rol_nombre'] ?? ''));

        $autorizado = in_array($rolId, [2, 4], true)
            || in_array($rolNorm, ['supervisor', 'supervisor de soporte', 'administrador', 'admin'], true);

        if (!$autorizado) {
            $_SESSION['panel_error'] = 'Acceso denegado. Solo el Supervisor o Administrador puede gestionar la Base de Conocimiento.';
            header('Location: ' . self::REDIRECT_URL);
            exit;
        }

        if (!SecurityHelper::validarCsrf()) {
            $_SESSION['panel_error'] = 'Por seguridad, tu sesión de formulario expiró. Recarga la página e intenta nuevamente.';
            header('Location: ' . self::REDIRECT_URL);
            exit;
        }
    }

    /**
     * Normaliza el tipo de recurso a los valores exactos del ENUM en BaseConocimiento.
     */
    private static function normalizarTipoRecurso(string $valor): ?string {
        $norm = mb_strtolower(trim($valor));
        $mapa = [
            'manual'          => 'manual',
            'manual técnico'  => 'manual',
            'manual tecnico'  => 'manual',
            'procedimiento'   => 'procedimiento',
            'faq'             => 'faq',
            'guía'            => 'solucion_previa',
            'guia'            => 'solucion_previa',
            'solucion_previa' => 'solucion_previa',
            'solución previa' => 'solucion_previa',
        ];
        return $mapa[$norm] ?? null;
    }

    /**
     * Valida y sanitiza los datos del formulario de artículo antes de persistir.
     */
    private static function validarDatosArticulo(array $post, CatalogoModel $catalogoModel): array {
        $titulo        = trim((string)($post['titulo'] ?? ''));
        $contenido     = trim((string)($post['contenido'] ?? ($post['contenido_texto'] ?? '')));
        $tipoRaw       = (string)($post['tipo_recurso'] ?? '');
        $tipoRecurso   = self::normalizarTipoRecurso($tipoRaw);
        $idCategoria   = (int)($post['id_categoria'] ?? 0);
        $palabrasClave = trim((string)($post['palabras_clave'] ?? ''));

        if ($titulo === '' || mb_strlen($titulo) < 5 || mb_strlen($titulo) > 200) {
            throw new InvalidArgumentException('El título es obligatorio y debe tener entre 5 y 200 caracteres.');
        }

        if ($contenido === '' || mb_strlen($contenido) < 20) {
            throw new InvalidArgumentException('El contenido del artículo es obligatorio y debe tener al menos 20 caracteres.');
        }

        if ($tipoRecurso === null) {
            throw new InvalidArgumentException('Selecciona un tipo de recurso válido (Manual, Procedimiento, FAQ o Guía).');
        }

        if ($idCategoria <= 0 || !$catalogoModel->categoriaExiste($idCategoria)) {
            throw new InvalidArgumentException('La categoría seleccionada no existe en el catálogo.');
        }

        if (mb_strlen($palabrasClave) > 255) {
            throw new InvalidArgumentException('Las palabras clave no deben exceder los 255 caracteres.');
        }

        return [
            'titulo'         => $titulo,
            'contenido'      => $contenido,
            'tipo_recurso'   => $tipoRecurso,
            'id_categoria'   => $idCategoria,
            'palabras_clave' => $palabrasClave,
        ];
    }

    /**
     * Crea un nuevo artículo en BaseConocimiento (POST).
     */
    public static function crear(): void {
        self::exigirGestorYCsrf();

        try {
            $pdo = Conexion::getConexion();
            $catalogoModel     = new CatalogoModel($pdo);
            $conocimientoModel = new ConocimientoModel($pdo);

            $datos = self::validarDatosArticulo($_POST, $catalogoModel);
            $datos['id_usuario_creador'] = (int)$_SESSION['usuario_id'];
            $datos['estado'] = 1;

            $conocimientoModel->crear($datos);
            $_SESSION['panel_exito'] = 'Artículo registrado correctamente en la Base de Conocimiento.';
        } catch (InvalidArgumentException $e) {
            $_SESSION['panel_error'] = $e->getMessage();
        } catch (PDOException $e) {
            if (SecurityHelper::esErrorConexionBd($e)) {
                throw $e;
            }
            SecurityHelper::registrarError('ConocimientoController::crear', $e);
            $_SESSION['panel_error'] = SecurityHelper::mensajeErrorPdo(
                $e,
                'No fue posible registrar el artículo en este momento.',
                'Ya existe un artículo con esos mismos datos.',
                'La categoría o usuario seleccionado ya no es válido.'
            );
        } catch (Throwable $e) {
            if (SecurityHelper::esErrorConexionBd($e)) {
                throw $e;
            }
            SecurityHelper::registrarError('ConocimientoController::crear', $e);
            $_SESSION['panel_error'] = 'No fue posible registrar el artículo en este momento.';
        }

        header('Location: ' . self::REDIRECT_URL);
        exit;
    }

    /**
     * Actualiza un artículo existente en BaseConocimiento (POST).
     */
    public static function actualizar(): void {
        self::exigirGestorYCsrf();

        $idArticulo = (int)($_POST['id_articulo'] ?? 0);
        if ($idArticulo <= 0) {
            $_SESSION['panel_error'] = 'Identificador de artículo no válido.';
            header('Location: ' . self::REDIRECT_URL);
            exit;
        }

        try {
            $pdo = Conexion::getConexion();
            $catalogoModel     = new CatalogoModel($pdo);
            $conocimientoModel = new ConocimientoModel($pdo);

            $existente = $conocimientoModel->obtenerPorId($idArticulo);
            if (!$existente) {
                $_SESSION['panel_error'] = 'El artículo que intentas editar no existe.';
                header('Location: ' . self::REDIRECT_URL);
                exit;
            }

            $datos = self::validarDatosArticulo($_POST, $catalogoModel);
            $conocimientoModel->actualizar($idArticulo, $datos);

            $_SESSION['panel_exito'] = 'Artículo actualizado correctamente en la Base de Conocimiento.';
        } catch (InvalidArgumentException $e) {
            $_SESSION['panel_error'] = $e->getMessage();
        } catch (PDOException $e) {
            if (SecurityHelper::esErrorConexionBd($e)) {
                throw $e;
            }
            SecurityHelper::registrarError('ConocimientoController::actualizar', $e);
            $_SESSION['panel_error'] = SecurityHelper::mensajeErrorPdo(
                $e,
                'No fue posible actualizar el artículo en este momento.',
                'Ya existe otro artículo con esos mismos datos.',
                'La categoría seleccionada ya no es válida.'
            );
        } catch (Throwable $e) {
            if (SecurityHelper::esErrorConexionBd($e)) {
                throw $e;
            }
            SecurityHelper::registrarError('ConocimientoController::actualizar', $e);
            $_SESSION['panel_error'] = 'No fue posible actualizar el artículo en este momento.';
        }

        header('Location: ' . self::REDIRECT_URL);
        exit;
    }

    /**
     * Activa o desactiva lógicamente un artículo (estado = 1 o 0) preservando trazabilidad (POST).
     */
    public static function cambiarEstado(): void {
        self::exigirGestorYCsrf();

        $idArticulo = (int)($_POST['id_articulo'] ?? 0);
        if ($idArticulo <= 0) {
            $_SESSION['panel_error'] = 'Identificador de artículo no válido.';
            header('Location: ' . self::REDIRECT_URL);
            exit;
        }

        try {
            $pdo = Conexion::getConexion();
            $conocimientoModel = new ConocimientoModel($pdo);

            $existente = $conocimientoModel->obtenerPorId($idArticulo);
            if (!$existente) {
                $_SESSION['panel_error'] = 'El artículo solicitado no existe.';
                header('Location: ' . self::REDIRECT_URL);
                exit;
            }

            $estadoActual = (int)$existente['estado'];
            $nuevoEstado  = isset($_POST['nuevo_estado'])
                ? ((int)$_POST['nuevo_estado'] === 1 ? 1 : 0)
                : ($estadoActual === 1 ? 0 : 1);

            $conocimientoModel->cambiarEstado($idArticulo, $nuevoEstado);
            $_SESSION['panel_exito'] = ($nuevoEstado === 1)
                ? 'Artículo reactivado y disponible para consultas RAG.'
                : 'Artículo desactivado correctamente (trazabilidad preservada).';
        } catch (Throwable $e) {
            if (SecurityHelper::esErrorConexionBd($e)) {
                throw $e;
            }
            SecurityHelper::registrarError('ConocimientoController::cambiarEstado', $e);
            $_SESSION['panel_error'] = 'No fue posible cambiar el estado del artículo.';
        }

        header('Location: ' . self::REDIRECT_URL);
        exit;
    }
}
