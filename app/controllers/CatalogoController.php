<?php
// app/controllers/CatalogoController.php - Alta de catálogos base (Servicios, Categorías, Prioridades, Estados)

require_once __DIR__ . '/../../config/conexion.php';

class CatalogoController {
    private static function exigirAdmin(): void {
        if (empty($_SESSION['usuario_id'])) {
            header('Location: index.php?ruta=login');
            exit;
        }

        $rolId   = (int)($_SESSION['usuario_rol_id'] ?? 0);
        $rolNorm = strtolower(trim($_SESSION['usuario_rol_nombre'] ?? ''));

        if ($rolId !== 4 && !in_array($rolNorm, ['administrador', 'admin'], true)) {
            $_SESSION['panel_error'] = "Acceso denegado. Solo el Administrador puede modificar catálogos.";
            header('Location: index.php?ruta=panel');
            exit;
        }
    }

    public static function crearServicio(): void {
        self::exigirAdmin();
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            header('Location: index.php?ruta=panel');
            exit;
        }

        $nombre      = trim($_POST['nombre_servicio'] ?? '');
        $descripcion = trim($_POST['descripcion_servicio'] ?? '');

        if ($nombre === '') {
            $_SESSION['panel_error'] = "El nombre del servicio es obligatorio.";
            header('Location: index.php?ruta=panel');
            exit;
        }

        try {
            $pdo = Conexion::getConexion();
            $stmt = $pdo->prepare("INSERT INTO Servicios (nombre, descripcion, estado) VALUES (:nombre, :descripcion, 'Activo')");
            $stmt->execute([
                ':nombre'      => $nombre,
                ':descripcion' => $descripcion !== '' ? $descripcion : null
            ]);
            $_SESSION['panel_exito'] = "Servicio registrado correctamente.";
        } catch (Throwable $e) {
            $_SESSION['panel_error'] = "Error al registrar servicio: " . $e->getMessage();
        }

        header('Location: index.php?ruta=panel');
        exit;
    }

    public static function crearCategoria(): void {
        self::exigirAdmin();
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            header('Location: index.php?ruta=panel');
            exit;
        }

        $nombre     = trim($_POST['nombre_categoria'] ?? '');
        $idServicio = (int)($_POST['id_servicio'] ?? 1);

        if ($nombre === '') {
            $_SESSION['panel_error'] = "El nombre de la categoría es obligatorio.";
            header('Location: index.php?ruta=panel');
            exit;
        }

        try {
            $pdo = Conexion::getConexion();
            $stmt = $pdo->prepare("INSERT INTO Categorias (id_servicios, nombre) VALUES (:id_servicio, :nombre)");
            $stmt->execute([
                ':id_servicio' => $idServicio > 0 ? $idServicio : 1,
                ':nombre'      => $nombre
            ]);
            $_SESSION['panel_exito'] = "Categoría registrada correctamente.";
        } catch (Throwable $e) {
            $_SESSION['panel_error'] = "Error al registrar categoría: " . $e->getMessage();
        }

        header('Location: index.php?ruta=panel');
        exit;
    }

    public static function crearPrioridad(): void {
        self::exigirAdmin();
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            header('Location: index.php?ruta=panel');
            exit;
        }

        $nivel    = trim($_POST['nombre_prioridad'] ?? '');
        $horasSla = (int)($_POST['horas_sla'] ?? 0);

        if ($nivel === '' || $horasSla <= 0) {
            $_SESSION['panel_error'] = "Ingresa un nombre de prioridad y un SLA válido en horas.";
            header('Location: index.php?ruta=panel');
            exit;
        }

        try {
            $pdo = Conexion::getConexion();
            $stmt = $pdo->prepare("INSERT INTO Prioridades (nivel, tiempo_resolucion_horas) VALUES (:nivel, :horas)");
            $stmt->execute([
                ':nivel' => $nivel,
                ':horas' => $horasSla
            ]);
            $_SESSION['panel_exito'] = "Prioridad registrada correctamente.";
        } catch (Throwable $e) {
            $_SESSION['panel_error'] = "Error al registrar prioridad: " . $e->getMessage();
        }

        header('Location: index.php?ruta=panel');
        exit;
    }

    public static function crearEstado(): void {
        self::exigirAdmin();
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            header('Location: index.php?ruta=panel');
            exit;
        }

        $nombre = trim($_POST['nombre_estado'] ?? '');

        if ($nombre === '') {
            $_SESSION['panel_error'] = "El nombre del estado es obligatorio.";
            header('Location: index.php?ruta=panel');
            exit;
        }

        try {
            $pdo = Conexion::getConexion();
            $stmt = $pdo->prepare("INSERT INTO Estados (nombre) VALUES (:nombre)");
            $stmt->execute([':nombre' => $nombre]);
            $_SESSION['panel_exito'] = "Estado registrado correctamente.";
        } catch (Throwable $e) {
            $_SESSION['panel_error'] = "Error al registrar estado: " . $e->getMessage();
        }

        header('Location: index.php?ruta=panel');
        exit;
    }
}