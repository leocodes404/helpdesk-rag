<?php
// acciones/crear_usuario.php - Alta de usuarios y roles por el Administrador (POST + CSRF)
require_once __DIR__ . '/../includes/seguridad.php';
registrarManejadoresGlobales();
iniciarSesionSegura();
exigirSesion();
exigirPost('La gestión de usuarios solo acepta solicitudes seguras (POST) desde el panel.');

$roles = obtenerRolesSesion();
if (!$roles['es_admin']) {
    $_SESSION['panel_error'] = 'Acceso denegado. Solo el Administrador puede gestionar usuarios.';
    header('Location: ../panel.php');
    exit;
}

if (!validarCsrf()) {
    $_SESSION['panel_error'] = 'Por seguridad, tu sesión de formulario expiró. Recarga la página e intenta nuevamente.';
    header('Location: ../panel.php#modulo-usuarios');
    exit;
}

$nombreCompleto = trim((string)($_POST['nombre_completo'] ?? ''));
$correo         = strtolower(trim((string)($_POST['correo'] ?? '')));
$password       = (string)($_POST['password'] ?? '');
$idRol          = (int)($_POST['id_rol'] ?? 0);

if ($nombreCompleto === '' || $correo === '' || $password === '') {
    $_SESSION['panel_error'] = 'Completa nombre, correo y contraseña para registrar al usuario.';
    header('Location: ../panel.php#modulo-usuarios');
    exit;
}
if (!filter_var($correo, FILTER_VALIDATE_EMAIL)) {
    $_SESSION['panel_error'] = 'El correo electrónico ingresado no tiene un formato válido.';
    header('Location: ../panel.php#modulo-usuarios');
    exit;
}
if (strlen($password) < 8) {
    $_SESSION['panel_error'] = 'La contraseña debe tener al menos 8 caracteres.';
    header('Location: ../panel.php#modulo-usuarios');
    exit;
}
if ($idRol <= 0) {
    $_SESSION['panel_error'] = 'Selecciona un rol válido para el usuario.';
    header('Location: ../panel.php#modulo-usuarios');
    exit;
}

require_once __DIR__ . '/../config/conexion.php';

try {
    $pdo = obtenerConexion();

    $chkRol = $pdo->prepare("SELECT 1 FROM Roles WHERE id = :id LIMIT 1");
    $chkRol->execute([':id' => $idRol]);
    if (!$chkRol->fetchColumn()) {
        $_SESSION['panel_error'] = 'El rol seleccionado no existe en el sistema.';
        header('Location: ../panel.php#modulo-usuarios');
        exit;
    }

    $chkEmail = $pdo->prepare("SELECT COUNT(*) FROM Usuarios WHERE email = :correo");
    $chkEmail->execute([':correo' => $correo]);
    if ((int)$chkEmail->fetchColumn() > 0) {
        $_SESSION['panel_error'] = 'El correo ya se encuentra registrado en el sistema.';
        header('Location: ../panel.php#modulo-usuarios');
        exit;
    }

    $partes   = explode(' ', $nombreCompleto, 2);
    $nombre   = $partes[0];
    $apellido = $partes[1] ?? 'Sistema';

    $ins = $pdo->prepare(
        "INSERT INTO Usuarios (id_Rol, nombre, apellido, email, password_hash, estado)
         VALUES (:id_rol, :nombre, :apellido, :email, :password_hash, 'Activo')"
    );
    $ins->execute([
        ':id_rol'        => $idRol,
        ':nombre'        => $nombre,
        ':apellido'      => $apellido,
        ':email'         => $correo,
        ':password_hash' => password_hash($password, PASSWORD_DEFAULT),
    ]);

    $_SESSION['panel_exito'] = 'Usuario registrado correctamente.';
} catch (PDOException $e) {
    if (esErrorConexionBd($e)) {
        throw $e;
    }
    registrarError('acciones/crear_usuario', $e);
    $_SESSION['panel_error'] = mensajeErrorPdo(
        $e,
        'No se pudo registrar el usuario. Intenta nuevamente.',
        'Ya existe un usuario registrado con ese correo electrónico.',
        'El rol seleccionado ya no es válido en el sistema.'
    );
} catch (Throwable $e) {
    if (esErrorConexionBd($e)) {
        throw $e;
    }
    registrarError('acciones/crear_usuario', $e);
    $_SESSION['panel_error'] = 'No se pudo registrar el usuario. Intenta nuevamente.';
}

header('Location: ../panel.php#modulo-usuarios');
exit;
