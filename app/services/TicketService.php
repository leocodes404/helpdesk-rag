<?php
// app/services/TicketService.php - Lógica de negocio y transacciones ACID para tickets

require_once __DIR__ . '/../models/TicketModel.php';
require_once __DIR__ . '/../models/UsuarioModel.php';
require_once __DIR__ . '/../models/HistorialModel.php';

class TicketService {
    private PDO $pdo;
    private TicketModel $ticketModel;
    private UsuarioModel $usuarioModel;
    private HistorialModel $historialModel;

    public function __construct(PDO $pdo) {
        $this->pdo = $pdo;
        $this->ticketModel = new TicketModel($pdo);
        $this->usuarioModel = new UsuarioModel($pdo);
        $this->historialModel = new HistorialModel($pdo);
    }

    /**
     * Registra un ticket de soporte dentro de una transacción ACID.
     */
    public function crearTicket(array $postData, ?array $fileData = null): array {
        $nombre = trim($postData['nombre'] ?? '');
        $correo = strtolower(trim($postData['correo'] ?? ''));
        $servicioInput = trim($postData['servicio'] ?? '1');
        $categoriaInput = trim($postData['categoria'] ?? '');
        $descripcion = trim($postData['descripcion'] ?? '');

        if (empty($nombre) || empty($correo) || empty($descripcion)) {
            throw new InvalidArgumentException("Todos los campos obligatorios (nombre, correo y descripción) deben completarse.");
        }

        if (!filter_var($correo, FILTER_VALIDATE_EMAIL)) {
            throw new InvalidArgumentException("El formato del correo electrónico institucional no es válido.");
        }

        $rutaDestino = null;

        try {
            $this->pdo->beginTransaction();

            // 1. Buscar o registrar al usuario solicitante
            $usuario = $this->usuarioModel->buscarPorEmail($correo);
            if ($usuario) {
                $idSolicitante = (int)$usuario['id'];
            } else {
                $partesNombre = explode(' ', $nombre, 2);
                $primerNombre = $partesNombre[0];
                $apellido = $partesNombre[1] ?? 'General';
                $idSolicitante = $this->usuarioModel->crearSolicitante($primerNombre, $apellido, $correo);
            }

            // 2. Validar servicio y resolver categoría válida según el servicio
            $idServicio = (ctype_digit($servicioInput) && (int)$servicioInput > 0)
                ? (int)$servicioInput
                : 1;

            $stmtServ = $this->pdo->prepare(
                "SELECT id FROM Servicios WHERE id = :id_servicio AND estado = 'Activo' LIMIT 1"
            );
            $stmtServ->execute([':id_servicio' => $idServicio]);
            if (!$stmtServ->fetch()) {
                throw new InvalidArgumentException("El servicio seleccionado no existe o no se encuentra activo.");
            }

            $idCategoria = $this->resolverCategoriaPorServicio($idServicio, $categoriaInput);

            // 3. Parámetros por defecto y correlativo seguro
            $idPrioridad = 2; // Prioridad Media
            $idEstado = 1;    // Estado inicial: Registrado

            $codigoTicket = $this->ticketModel->obtenerSiguienteCodigo();
            $titulo = mb_substr($descripcion, 0, 50) . (mb_strlen($descripcion) > 50 ? '...' : '');

            // 4. Insertar ticket principal
            $idTicket = $this->ticketModel->crear([
                'codigo_ticket'  => $codigoTicket,
                'id_Solicitante' => $idSolicitante,
                'id_servicio'    => $idServicio,
                'id_categoria'   => $idCategoria,
                'id_prioridad'   => $idPrioridad,
                'id_estado'      => $idEstado,
                'titulo'         => $titulo,
                'descripcion'    => $descripcion
            ]);

            // 5. Validar y guardar archivo de evidencia si fue enviado
            if ($fileData && isset($fileData['error']) && $fileData['error'] === UPLOAD_ERR_OK) {
                $maxBytes = 5 * 1024 * 1024; // 5 MB
                $permitidos = [
                    'image/jpeg'      => 'jpg',
                    'image/png'       => 'png',
                    'image/webp'      => 'webp',
                    'application/pdf' => 'pdf'
                ];

                if ($fileData['size'] > $maxBytes) {
                    throw new InvalidArgumentException("El archivo excede el límite permitido de 5 MB.");
                }

                $finfo = new finfo(FILEINFO_MIME_TYPE);
                $mimeReal = $finfo->file($fileData['tmp_name']);

                if (!isset($permitidos[$mimeReal])) {
                    throw new InvalidArgumentException("Tipo de archivo de evidencia no permitido.");
                }

                $carpetaUploads = dirname(__DIR__, 2) . DIRECTORY_SEPARATOR . 'uploads' . DIRECTORY_SEPARATOR;
                if (!is_dir($carpetaUploads) && !mkdir($carpetaUploads, 0755, true)) {
                    throw new RuntimeException("No se pudo crear el directorio de evidencias.");
                }

                $ext = $permitidos[$mimeReal];
                $nombreArchivo = bin2hex(random_bytes(8)) . '_' . time() . '.' . $ext;
                $rutaDestino = $carpetaUploads . $nombreArchivo;
                $pesoKb = (int)ceil($fileData['size'] / 1024);

                if (!move_uploaded_file($fileData['tmp_name'], $rutaDestino)) {
                    throw new RuntimeException("No se pudo guardar el archivo de evidencia en el servidor.");
                }

                $this->ticketModel->registrarEvidencia($idTicket, $nombreArchivo, $mimeReal, $pesoKb);
            }

            // 6. Registrar auditoría inicial en HistorialEstados
            $this->historialModel->registrarCambio(
                $idTicket,
                $idSolicitante,
                $idEstado,
                $idEstado,
                'Registro inicial de la incidencia desde el portal web'
            );

            $this->pdo->commit();

            return [
                'id'            => $idTicket,
                'codigo_ticket' => $codigoTicket,
                'nombre'        => $nombre,
                'correo'        => $correo,
                'titulo'        => $titulo,
                'descripcion'   => $descripcion,
                'servicio'      => $idServicio,
                'categoria'     => $idCategoria,
                'estado'        => 'Registrado'
            ];
        } catch (Throwable $e) {
            if ($this->pdo->inTransaction()) {
                $this->pdo->rollBack();
            }
            if ($rutaDestino && is_file($rutaDestino)) {
                @unlink($rutaDestino);
            }
            throw new RuntimeException("Error al procesar la persistencia del ticket: " . $e->getMessage(), 0, $e);
        }
    }

    /**
     * Valida una categoría enviada o asigna automáticamente la primera categoría del servicio.
     */
    private function resolverCategoriaPorServicio(int $idServicio, string $categoriaInput): int {
        if ($categoriaInput !== '' && ctype_digit($categoriaInput)) {
            $idCategoria = (int)$categoriaInput;

            $stmt = $this->pdo->prepare(
                "SELECT id FROM Categorias WHERE id = :id_cat AND id_servicios = :id_serv LIMIT 1"
            );
            $stmt->execute([
                ':id_cat'  => $idCategoria,
                ':id_serv' => $idServicio
            ]);

            if (!$stmt->fetch()) {
                throw new InvalidArgumentException("La categoría seleccionada no pertenece al servicio elegido.");
            }

            return $idCategoria;
        }

        $stmtDef = $this->pdo->prepare(
            "SELECT id FROM Categorias WHERE id_servicios = :id_serv ORDER BY id ASC LIMIT 1"
        );
        $stmtDef->execute([':id_serv' => $idServicio]);
        $categoriaDefecto = $stmtDef->fetch();

        if (!$categoriaDefecto) {
            throw new RuntimeException("No existe una categoría configurada para el servicio seleccionado.");
        }

        return (int)$categoriaDefecto['id'];
    }
}