<?php
// acciones/registrar_usuario.php - Registro público forzado a Rol Solicitante (id_Rol = 1)
require_once __DIR__ . '/../includes/seguridad.php';
registrarManejadoresGlobales();
iniciarSesionSegura();
exigirPost('El registro de cuentas solo acepta solicitudes enviadas desde el formulario correspondiente (POST).');

if (!validarCsrf()) {
    $_SESSION['auth_error'] = 'Por seguridad, tu sesión de formulario expiró. Recarga la página e intenta nuevamente.';
    $_SESSION['auth_tab']   = 'registro';
    header('Location: ../login.php');
    exit;
}

$nombre          = trim((string)($_POST['nombre'] ?? ''));
$apellido        = trim((string)($_POST['apellido'] ?? ''));
$email           = strtolower(trim((string)($_POST['email'] ?? '')));
$telefono        = trim((string)($_POST['telefono'] ?? ''));
$password        = (string)($_POST['password'] ?? '');
$passwordConfirm = (string)($_POST['password_confirm'] ?? '');

// Seguridad RBAC: el registro público SIEMPRE fuerza rol Solicitante (1)
$idRolSolicitante = 1;

if ($nombre === '' || $apellido === '' || $email === '' || $password === '') {
    $_SESSION['auth_error'] = 'Todos los campos obligatorios deben completarse.';
    $_SESSION['auth_tab']   = 'registro';
    $_SESSION['auth_email'] = $email;
    header('Location: ../login.php');
    exit;
}

if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
    $_SESSION['auth_error'] = 'El formato del correo electrónico institucional no es válido.';
    $_SESSION['auth_tab']   = 'registro';
    $_SESSION['auth_email'] = $email;
    header('Location: ../login.php');
    exit;
}

if (strlen($password) < 8) {
    $_SESSION['auth_error'] = 'La contraseña debe tener una longitud mínima de 8 caracteres.';
    $_SESSION['auth_tab']   = 'registro';
    $_SESSION['auth_email'] = $email;
    header('Location: ../login.php');
    exit;
}

if ($password !== $passwordConfirm) {
    $_SESSION['auth_error'] = 'Las contraseñas ingresadas no coinciden. Verifícalas e intenta nuevamente.';
    $_SESSION['auth_tab']   = 'registro';
    $_SESSION['auth_email'] = $email;
    header('Location: ../login.php');
    exit;
}

require_once __DIR__ . '/../config/conexion.php';

try {
    $pdo = obtenerConexion();

    $chk = $pdo->prepare("SELECT COUNT(*) FROM Usuarios WHERE email = :correo");
    $chk->execute([':correo' => $email]);
    if ((int)$chk->fetchColumn() > 0) {
        $_SESSION['auth_error'] = 'No se pudo completar el registro porque el correo ya está asociado a una cuenta.';
        $_SESSION['auth_tab']   = 'login';
        $_SESSION['auth_email'] = $email;
        header('Location: ../login.php');
        exit;
    }

    $ins = $pdo->prepare(
        "INSERT INTO Usuarios (id_Rol, nombre, apellido, email, password_hash, telefono, estado)
         VALUES (:id_rol, :nombre, :apellido, :email, :password_hash, :telefono, 'Activo')"
    );
    $ins->execute([
        ':id_rol'        => $idRolSolicitante,
        ':nombre'        => $nombre,
        ':apellido'      => $apellido,
        ':email'         => $email,
        ':password_hash' => password_hash($password, PASSWORD_DEFAULT),
        ':telefono'      => $telefono !== '' ? $telefono : null,
    ]);

    $_SESSION['auth_exito'] = '¡Cuenta de Solicitante creada exitosamente! Ya puedes iniciar sesión.';
    $_SESSION['auth_tab']   = 'login';
    $_SESSION['auth_email'] = $email;
    header('Location: ../login.php');
    exit;
} catch (PDOException $e) {
    if (esErrorConexionBd($e)) {
        throw $e;
    }
    registrarError('acciones/registrar_usuario', $e);
    $_SESSION['auth_error'] = mensajeErrorPdo(
        $e,
        'No fue posible crear la cuenta en este momento. Intenta nuevamente.',
        'Ya existe una cuenta registrada con ese correo electrónico.',
        'El rol configurado para el registro no se encuentra disponible.'
    );
    $_SESSION['auth_tab']   = 'registro';
    $_SESSION['auth_email'] = $email;
    header('Location: ../login.php');
    exit;
} catch (Throwable $e) {
    if (esErrorConexionBd($e)) {
        throw $e;
    }
    registrarError('acciones/registrar_usuario', $e);
    $_SESSION['auth_error'] = 'No fue posible crear la cuenta en este momento. Intenta nuevamente.';
    $_SESSION['auth_tab']   = 'registro';
    $_SESSION['auth_email'] = $email;
    header('Location: ../login.php');
    exit;
}
