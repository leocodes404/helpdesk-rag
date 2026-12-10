<?php
// acciones/crear_usuario.php - Alta de usuarios y roles por el Administrador (POST + CSRF)
require_once __DIR__ . '/../includes/seguridad.php';
registrarManejadoresGlobales();
iniciarSesionSegura();
exigirSesion();
exigirPost('La gestión de usuarios solo acepta solicitudes seguras (POST) desde el panel.');

$roles = obtenerRolesSesion();
if (!$roles['es_admin']) {
    guardarFlashError(
        'Acceso denegado. Solo el Administrador puede gestionar usuarios.',
        '403',
        'Acceso restringido',
        'Error 403 · Permisos'
    );
    header('Location: ../panel.php');
    exit;
}

if (!validarCsrf()) {
    guardarFlashError(
        'Por seguridad, tu sesión de formulario expiró. Recarga la página e intenta nuevamente.',
        'validacion',
        'Sesión de formulario expirada',
        'Validación'
    );
    header('Location: ../panel.php#modulo-usuarios');
    exit;
}

$nombreCompleto = trim((string)($_POST['nombre_completo'] ?? ''));
$correo         = strtolower(trim((string)($_POST['correo'] ?? '')));
$password       = (string)($_POST['password'] ?? '');
$idRol          = (int)($_POST['id_rol'] ?? 0);

if ($nombreCompleto === '' || $correo === '' || $password === '') {
    guardarFlashError('Completa nombre, correo y contraseña para registrar al usuario.', 'validacion', 'Campos incompletos', 'Validación');
    header('Location: ../panel.php#modulo-usuarios');
    exit;
}
if (!filter_var($correo, FILTER_VALIDATE_EMAIL)) {
    guardarFlashError('El correo electrónico ingresado no tiene un formato válido.', 'validacion', 'Correo no válido', 'Validación');
    header('Location: ../panel.php#modulo-usuarios');
    exit;
}
if (strlen($password) < 8) {
    guardarFlashError('La contraseña debe tener al menos 8 caracteres.', 'validacion', 'Contraseña muy corta', 'Validación');
    header('Location: ../panel.php#modulo-usuarios');
    exit;
}
if ($idRol <= 0) {
    guardarFlashError('Selecciona un rol válido para el usuario.', 'validacion', 'Rol no válido', 'Validación');
    header('Location: ../panel.php#modulo-usuarios');
    exit;
}

require_once __DIR__ . '/../config/conexion.php';

try {
    $pdo = obtenerConexion();

    $chkRol = $pdo->prepare("SELECT 1 FROM Roles WHERE id = :id LIMIT 1");
    $chkRol->execute([':id' => $idRol]);
    if (!$chkRol->fetchColumn()) {
        guardarFlashError('El rol seleccionado no existe en el sistema.', 'validacion', 'Rol no encontrado', 'Validación');
        header('Location: ../panel.php#modulo-usuarios');
        exit;
    }

    $chkEmail = $pdo->prepare("SELECT COUNT(*) FROM Usuarios WHERE email = :correo");
    $chkEmail->execute([':correo' => $correo]);
    if ((int)$chkEmail->fetchColumn() > 0) {
        guardarFlashError('El correo ya se encuentra registrado en el sistema.', 'validacion', 'Correo duplicado', 'Validación');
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
    registrarError('acciones/crear_usuario', $e);
    if (esErrorConexionBd($e)) {
        guardarFlashError(
            'No se pudo conectar con la base de datos en este momento. Intenta nuevamente en unos minutos.',
            'bd',
            'Sin conexión con la base de datos MySQL',
            'Error 503 · Base de Datos'
        );
    } else {
        guardarFlashError(
            mensajeErrorPdo(
                $e,
                'No se pudo registrar el usuario. Intenta nuevamente.',
                'Ya existe un usuario registrado con ese correo electrónico.',
                'El rol seleccionado ya no es válido en el sistema.'
            ),
            'validacion',
            'No se pudo registrar el usuario',
            'Validación'
        );
    }
} catch (Throwable $e) {
    registrarError('acciones/crear_usuario', $e);
    if (esErrorConexionBd($e)) {
        guardarFlashError(
            'No se pudo conectar con la base de datos en este momento. Intenta nuevamente en unos minutos.',
            'bd',
            'Sin conexión con la base de datos MySQL',
            'Error 503 · Base de Datos'
        );
    } else {
        guardarFlashError(
            'Ocurrió un error interno al registrar el usuario. Intenta nuevamente en unos minutos.',
            'servidor',
            'Ocurrió un error interno en el servidor',
            'Error HTTP 500'
        );
    }
}

header('Location: ../panel.php#modulo-usuarios');
exit;
