<?php
// acciones/registrar_usuario.php - Registro público forzado a Rol Solicitante (id_Rol = 1)
require_once __DIR__ . '/../includes/seguridad.php';
registrarManejadoresGlobales();
iniciarSesionSegura();
exigirPost('El registro de cuentas solo acepta solicitudes enviadas desde el formulario correspondiente (POST).');

$redirigirRegistro = static function (
    string $mensaje,
    string $tipo = 'validacion',
    string $titulo = 'Revisa los datos ingresados',
    ?string $badge = 'Validación',
    string $tab = 'registro',
    string $email = ''
): never {
    guardarFlashError($mensaje, $tipo, $titulo, $badge);
    $_SESSION['auth_tab']   = $tab;
    $_SESSION['auth_email'] = $email;
    header('Location: ../login.php');
    exit;
};

if (!validarCsrf()) {
    $redirigirRegistro(
        'Por seguridad, tu sesión de formulario expiró. Recarga la página e intenta nuevamente.',
        'validacion',
        'Sesión de formulario expirada'
    );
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
    $redirigirRegistro('Todos los campos obligatorios deben completarse.', 'validacion', 'Campos incompletos', 'Validación', 'registro', $email);
}

if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
    $redirigirRegistro('El formato del correo electrónico institucional no es válido.', 'validacion', 'Correo no válido', 'Validación', 'registro', $email);
}

if (strlen($password) < 8) {
    $redirigirRegistro('La contraseña debe tener una longitud mínima de 8 caracteres.', 'validacion', 'Contraseña muy corta', 'Validación', 'registro', $email);
}

if ($password !== $passwordConfirm) {
    $redirigirRegistro('Las contraseñas ingresadas no coinciden. Verifícalas e intenta nuevamente.', 'validacion', 'Contraseñas distintas', 'Validación', 'registro', $email);
}

require_once __DIR__ . '/../config/conexion.php';

try {
    $pdo = obtenerConexion();

    $chk = $pdo->prepare("SELECT COUNT(*) FROM Usuarios WHERE email = :correo");
    $chk->execute([':correo' => $email]);
    if ((int)$chk->fetchColumn() > 0) {
        $redirigirRegistro(
            'No se pudo completar el registro porque el correo ya está asociado a una cuenta.',
            'validacion',
            'Correo ya registrado',
            'Validación',
            'login',
            $email
        );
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
    registrarError('acciones/registrar_usuario', $e);
    if (esErrorConexionBd($e)) {
        $redirigirRegistro(
            'No se pudo conectar con la base de datos en este momento. Intenta nuevamente en unos minutos.',
            'bd',
            'Sin conexión con la base de datos MySQL',
            'Error 503 · Base de Datos',
            'registro',
            $email
        );
    }
    $redirigirRegistro(
        mensajeErrorPdo(
            $e,
            'No fue posible crear la cuenta en este momento. Intenta nuevamente.',
            'Ya existe una cuenta registrada con ese correo electrónico.',
            'El rol configurado para el registro no se encuentra disponible.'
        ),
        'validacion',
        'No se pudo completar el registro',
        'Validación',
        'registro',
        $email
    );
} catch (Throwable $e) {
    registrarError('acciones/registrar_usuario', $e);
    if (esErrorConexionBd($e)) {
        $redirigirRegistro(
            'No se pudo conectar con la base de datos en este momento. Intenta nuevamente en unos minutos.',
            'bd',
            'Sin conexión con la base de datos MySQL',
            'Error 503 · Base de Datos',
            'registro',
            $email
        );
    }
    $redirigirRegistro(
        'Ocurrió un error interno al crear la cuenta. Intenta nuevamente en unos minutos.',
        'servidor',
        'Ocurrió un error interno en el servidor',
        'Error HTTP 500',
        'registro',
        $email
    );
}
