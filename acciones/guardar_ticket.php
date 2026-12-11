<?php
// acciones/guardar_ticket.php - Registro transaccional ACID de ticket público + evidencia
require_once __DIR__ . '/../includes/seguridad.php';
registrarManejadoresGlobales();
iniciarSesionSegura();
exigirPost('El registro de tickets solo acepta solicitudes enviadas desde el formulario correspondiente (POST).');

$redirigirError = static function (
    string $mensaje,
    string $tipo = 'validacion',
    string $titulo = 'No se pudo registrar tu ticket',
    ?string $badge = 'Validación'
): never {
    guardarFlashError($mensaje, $tipo, $titulo, $badge);
    header('Location: ../ticket.php');
    exit;
};

if (empty($_POST) && empty($_FILES) && (int)($_SERVER['CONTENT_LENGTH'] ?? 0) > 0) {
    $redirigirError(
        'El archivo adjunto excede el tamaño máximo permitido por el servidor (5 MB). Reduce su peso e intenta nuevamente.',
        'validacion',
        'Archivo demasiado grande'
    );
}

if (!validarCsrf()) {
    $redirigirError(
        'Por seguridad, tu sesión de formulario expiró. Recarga la página e intenta nuevamente.',
        'validacion',
        'Sesión de formulario expirada'
    );
}

$nombre         = trim((string)($_POST['nombre'] ?? ''));
$correo         = strtolower(trim((string)($_POST['correo'] ?? '')));
$servicioInput  = trim((string)($_POST['servicio'] ?? ''));
$categoriaInput = trim((string)($_POST['categoria'] ?? ''));
$descripcion    = trim((string)($_POST['descripcion'] ?? ''));
$fileData       = $_FILES['archivo'] ?? ($_FILES['evidencia'] ?? null);

if ($nombre === '' || $correo === '' || $descripcion === '') {
    $redirigirError('Todos los campos obligatorios (nombre, correo y descripción) deben completarse.', 'validacion', 'Campos incompletos');
}

if (!filter_var($correo, FILTER_VALIDATE_EMAIL)) {
    $redirigirError('El formato del correo electrónico institucional no es válido.', 'validacion', 'Correo no válido');
}

require_once __DIR__ . '/../config/conexion.php';

$rutaDestino = null;

try {
    $pdo = obtenerConexion();
    $pdo->beginTransaction();

    // 1. Buscar o registrar solicitante (Rol 1 con hash aleatorio no utilizable)
    $stmtUsr = $pdo->prepare("SELECT id FROM Usuarios WHERE email = :correo LIMIT 1");
    $stmtUsr->execute([':correo' => $correo]);
    $usuarioExistente = $stmtUsr->fetch(PDO::FETCH_ASSOC);

    if ($usuarioExistente) {
        $idSolicitante = (int)$usuarioExistente['id'];
    } else {
        $partes       = explode(' ', $nombre, 2);
        $primerNombre = mb_substr($partes[0], 0, 100);
        $apellido     = mb_substr($partes[1] ?? 'General', 0, 100);
        $hashSeguro   = password_hash(bin2hex(random_bytes(16)), PASSWORD_DEFAULT);

        $insUsr = $pdo->prepare(
            "INSERT INTO Usuarios (id_Rol, nombre, apellido, email, password_hash, estado)
             VALUES (1, :nombre, :apellido, :email, :password_hash, 'Activo')"
        );
        $insUsr->execute([
            ':nombre'        => $primerNombre,
            ':apellido'      => $apellido,
            ':email'         => $correo,
            ':password_hash' => $hashSeguro,
        ]);
        $idSolicitante = (int)$pdo->lastInsertId();
    }

    // 2. Validar servicio activo y resolver categoría válida para la FK compuesta
    $idServicio = (ctype_digit($servicioInput) && (int)$servicioInput > 0) ? (int)$servicioInput : 1;
    $chkSrv = $pdo->prepare("SELECT 1 FROM Servicios WHERE id = :id AND estado = 'Activo' LIMIT 1");
    $chkSrv->execute([':id' => $idServicio]);
    if (!$chkSrv->fetchColumn()) {
        throw new InvalidArgumentException('El servicio seleccionado no existe o no se encuentra activo.');
    }

    if ($categoriaInput !== '' && ctype_digit($categoriaInput)) {
        $idCategoria = (int)$categoriaInput;
        $chkCat = $pdo->prepare("SELECT 1 FROM Categorias WHERE id = :cat AND id_servicios = :srv LIMIT 1");
        $chkCat->execute([':cat' => $idCategoria, ':srv' => $idServicio]);
        if (!$chkCat->fetchColumn()) {
            throw new InvalidArgumentException('La categoría seleccionada no pertenece al servicio elegido.');
        }
    } else {
        $stmtCat = $pdo->prepare("SELECT id FROM Categorias WHERE id_servicios = :srv ORDER BY id ASC LIMIT 1");
        $stmtCat->execute([':srv' => $idServicio]);
        $catFila = $stmtCat->fetch(PDO::FETCH_ASSOC);
        if (!$catFila) {
            throw new InvalidArgumentException('No existe una categoría configurada para el servicio seleccionado.');
        }
        $idCategoria = (int)$catFila['id'];
    }

    // 3. Correlativo TCK-XXXX con bloqueo pesimista FOR UPDATE y auto-sincronización si está vacía o desfasada
    $stmtSeq = $pdo->prepare("SELECT ultimo_numero FROM SecuenciaTickets WHERE id = 1 FOR UPDATE");
    $stmtSeq->execute();
    $seqFila = $stmtSeq->fetch(PDO::FETCH_ASSOC);

    $stmtMax = $pdo->query(
        "SELECT COALESCE(MAX(CAST(SUBSTRING(codigo_ticket, 5) AS UNSIGNED)), 0)
         FROM Tickets
         WHERE codigo_ticket REGEXP '^TCK-[0-9]+$'"
    );
    $maxActualTickets = (int)$stmtMax->fetchColumn();

    if (!$seqFila) {
        $siguiente = $maxActualTickets + 1;
        $insSeq = $pdo->prepare(
            "INSERT INTO SecuenciaTickets (id, ultimo_numero) VALUES (1, :num)
             ON DUPLICATE KEY UPDATE ultimo_numero = GREATEST(ultimo_numero, VALUES(ultimo_numero))"
        );
        $insSeq->execute([':num' => $siguiente]);
    } else {
        $baseNumero = max((int)$seqFila['ultimo_numero'], $maxActualTickets);
        $siguiente  = $baseNumero + 1;
        $updSeq = $pdo->prepare("UPDATE SecuenciaTickets SET ultimo_numero = :num WHERE id = 1");
        $updSeq->execute([':num' => $siguiente]);
    }
    $codigoTicket = sprintf('TCK-%04d', $siguiente);

    // 4. Insertar ticket principal (Prioridad Media = 2, Estado Registrado = 1)
    $idPrioridad = 2;
    $idEstado    = 1;
    $titulo      = mb_substr($descripcion, 0, 50) . (mb_strlen($descripcion) > 50 ? '...' : '');

    $insTck = $pdo->prepare(
        "INSERT INTO Tickets (codigo_ticket, id_Solicitante, id_servicio, id_categoria, id_prioridad, id_estado, titulo, descripcion)
         VALUES (:codigo, :solicitante, :servicio, :categoria, :prioridad, :estado, :titulo, :descripcion)"
    );
    $insTck->execute([
        ':codigo'      => $codigoTicket,
        ':solicitante' => $idSolicitante,
        ':servicio'    => $idServicio,
        ':categoria'   => $idCategoria,
        ':prioridad'   => $idPrioridad,
        ':estado'      => $idEstado,
        ':titulo'      => $titulo,
        ':descripcion' => $descripcion,
    ]);
    $idTicket = (int)$pdo->lastInsertId();

    // 5. Validar y guardar evidencia adjunta (opcional, máx. 5 MB, MIME real)
    if (is_array($fileData) && isset($fileData['error']) && (int)$fileData['error'] !== UPLOAD_ERR_NO_FILE) {
        $codigoError = (int)$fileData['error'];
        if ($codigoError !== UPLOAD_ERR_OK) {
            throw new InvalidArgumentException(mensajeErrorSubida($codigoError));
        }

        $maxBytes = 5 * 1024 * 1024;
        $permitidos = [
            'image/jpeg'      => 'jpg',
            'image/png'       => 'png',
            'image/webp'      => 'webp',
            'application/pdf' => 'pdf',
        ];

        if (($fileData['size'] ?? 0) <= 0) {
            throw new InvalidArgumentException('El archivo de evidencia está vacío o dañado.');
        }
        if ($fileData['size'] > $maxBytes) {
            throw new InvalidArgumentException('El archivo de evidencia excede el límite permitido de 5 MB.');
        }
        if (empty($fileData['tmp_name']) || !is_uploaded_file($fileData['tmp_name'])) {
            throw new InvalidArgumentException('No se pudo verificar el archivo cargado. Intenta adjuntarlo nuevamente.');
        }

        $finfo    = new finfo(FILEINFO_MIME_TYPE);
        $mimeReal = $finfo->file($fileData['tmp_name']);
        if (!isset($permitidos[$mimeReal])) {
            throw new InvalidArgumentException('Formato de evidencia no permitido. Usa únicamente JPG, PNG, WEBP o PDF.');
        }

        $carpetaUploads = dirname(__DIR__) . DIRECTORY_SEPARATOR . 'uploads' . DIRECTORY_SEPARATOR;
        if (!is_dir($carpetaUploads) && !mkdir($carpetaUploads, 0755, true)) {
            throw new RuntimeException('No se pudo crear el directorio de evidencias.');
        }

        $nombreArchivo = bin2hex(random_bytes(8)) . '_' . time() . '.' . $permitidos[$mimeReal];
        $rutaDestino   = $carpetaUploads . $nombreArchivo;
        $pesoKb        = (int)ceil($fileData['size'] / 1024);

        if (!move_uploaded_file($fileData['tmp_name'], $rutaDestino)) {
            throw new RuntimeException('No se pudo guardar el archivo de evidencia en el servidor.');
        }

        $insEv = $pdo->prepare(
            "INSERT INTO EvidenciasTickets (id_ticket, ruta_archivo, tipo_archivo, peso_kb)
             VALUES (:ticket, :ruta, :tipo, :peso)"
        );
        $insEv->execute([
            ':ticket' => $idTicket,
            ':ruta'   => $nombreArchivo,
            ':tipo'   => $mimeReal,
            ':peso'   => $pesoKb,
        ]);
    }

    // 6. Registrar evento inicial en HistorialEstados
    $insHist = $pdo->prepare(
        "INSERT INTO HistorialEstados (id_ticket, id_usuario_accion, id_estado_anterior, id_estado_nuevo, comentario_cambio)
         VALUES (:ticket, :usuario, :ant, :nue, :comentario)"
    );
    $insHist->execute([
        ':ticket'     => $idTicket,
        ':usuario'    => $idSolicitante,
        ':ant'        => $idEstado,
        ':nue'        => $idEstado,
        ':comentario' => 'Registro inicial de la incidencia desde el portal web',
    ]);

    $pdo->commit();

    $_SESSION['ticket_confirmacion'] = [
        'exito'         => true,
        'codigo_ticket' => $codigoTicket,
        'nombre'        => $nombre,
        'correo'        => $correo,
        'estado'        => 'Registrado',
    ];
    header('Location: ../confirmacion.php');
    exit;
} catch (InvalidArgumentException $e) {
    if (isset($pdo) && $pdo instanceof PDO && $pdo->inTransaction()) {
        $pdo->rollBack();
    }
    if ($rutaDestino && is_file($rutaDestino)) {
        @unlink($rutaDestino);
    }
    $redirigirError($e->getMessage(), 'validacion', 'Revisa los datos del ticket', 'Validación');
} catch (PDOException $e) {
    if (isset($pdo) && $pdo instanceof PDO && $pdo->inTransaction()) {
        $pdo->rollBack();
    }
    if ($rutaDestino && is_file($rutaDestino)) {
        @unlink($rutaDestino);
    }
    registrarError('acciones/guardar_ticket', $e);
    if (esErrorConexionBd($e)) {
        $redirigirError(
            'No se pudo conectar con la base de datos en este momento. Intenta nuevamente en unos minutos.',
            'bd',
            'Sin conexión con la base de datos MySQL',
            'Error 503 · Base de Datos'
        );
    }
    $sqlState   = (string)$e->getCode();
    $driverCode = (int)($e->errorInfo[1] ?? 0);
    if ($sqlState === '23000' || in_array($driverCode, [1062, 1451, 1452], true)) {
        $redirigirError(
            mensajeErrorPdo(
                $e,
                'No fue posible registrar tu incidencia en este momento. Intenta nuevamente en unos minutos.',
                'Ya existe un registro duplicado para esta solicitud. Intenta nuevamente.',
                'El servicio o la categoría seleccionada ya no es válida. Recarga el formulario e intenta nuevamente.'
            ),
            'validacion',
            'No se pudo registrar tu ticket',
            'Validación'
        );
    }
    $redirigirError(
        'Ocurrió un error interno al registrar tu incidencia. Intenta nuevamente en unos minutos.',
        'servidor',
        'Ocurrió un error interno en el servidor',
        'Error HTTP 500'
    );
} catch (Throwable $e) {
    if (isset($pdo) && $pdo instanceof PDO && $pdo->inTransaction()) {
        $pdo->rollBack();
    }
    if ($rutaDestino && is_file($rutaDestino)) {
        @unlink($rutaDestino);
    }
    registrarError('acciones/guardar_ticket', $e);
    if (esErrorConexionBd($e)) {
        $redirigirError(
            'No se pudo conectar con la base de datos en este momento. Intenta nuevamente en unos minutos.',
            'bd',
            'Sin conexión con la base de datos MySQL',
            'Error 503 · Base de Datos'
        );
    }
    $redirigirError(
        'Ocurrió un error interno al registrar tu incidencia. Intenta nuevamente en unos minutos.',
        'servidor',
        'Ocurrió un error interno en el servidor',
        'Error HTTP 500'
    );
}
