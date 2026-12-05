<?php
// app/services/TicketService.php - Lógica de negocio y transacciones ACID para tickets

require_once __DIR__ . '/../models/TicketModel.php';
require_once __DIR__ . '/../models/UsuarioModel.php';
require_once __DIR__ . '/../models/HistorialModel.php';
require_once __DIR__ . '/../models/CatalogoModel.php';
require_once __DIR__ . '/../models/EvaluacionIaModel.php';

class TicketService {
    private PDO $pdo;
    private TicketModel $ticketModel;
    private UsuarioModel $usuarioModel;
    private HistorialModel $historialModel;
    private CatalogoModel $catalogoModel;
    private EvaluacionIaModel $evaluacionIaModel;

    public function __construct(PDO $pdo) {
        $this->pdo = $pdo;
        $this->ticketModel = new TicketModel($pdo);
        $this->usuarioModel = new UsuarioModel($pdo);
        $this->historialModel = new HistorialModel($pdo);
        $this->catalogoModel = new CatalogoModel($pdo);
        $this->evaluacionIaModel = new EvaluacionIaModel($pdo);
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

        if ($nombre === '' || $correo === '' || $descripcion === '') {
            throw new InvalidArgumentException("Todos los campos obligatorios (nombre, correo y descripción) deben completarse.");
        }

        if (!filter_var($correo, FILTER_VALIDATE_EMAIL)) {
            throw new InvalidArgumentException("El formato del correo electrónico institucional no es válido.");
        }

        $rutaDestino = null;

        try {
            $this->pdo->beginTransaction();

            // 1. Buscar o registrar al usuario solicitante
            $usuario = $this->usuarioModel->buscarPorCorreo($correo);
            if ($usuario) {
                $idSolicitante = (int)$usuario['id'];
            } else {
                $partesNombre = explode(' ', $nombre, 2);
                $primerNombre = $partesNombre[0];
                $apellido = $partesNombre[1] ?? 'General';
                $idSolicitante = $this->usuarioModel->crearSolicitante($primerNombre, $apellido, $correo);
            }

            // 2. Validar servicio y resolver categoría válida vía CatalogoModel
            $idServicio = (ctype_digit($servicioInput) && (int)$servicioInput > 0)
                ? (int)$servicioInput
                : 1;

            if (!$this->catalogoModel->servicioActivoExiste($idServicio)) {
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
            if ($fileData && isset($fileData['error']) && (int)$fileData['error'] !== UPLOAD_ERR_NO_FILE) {
                $codigoError = (int)$fileData['error'];
                if ($codigoError !== UPLOAD_ERR_OK) {
                    throw new InvalidArgumentException($this->mensajeErrorSubida($codigoError));
                }

                $maxBytes = 5 * 1024 * 1024; // 5 MB
                $permitidos = [
                    'image/jpeg'      => 'jpg',
                    'image/png'       => 'png',
                    'image/webp'      => 'webp',
                    'application/pdf' => 'pdf'
                ];

                if (($fileData['size'] ?? 0) <= 0) {
                    throw new InvalidArgumentException("El archivo de evidencia está vacío o dañado.");
                }

                if ($fileData['size'] > $maxBytes) {
                    throw new InvalidArgumentException("El archivo de evidencia excede el límite permitido de 5 MB.");
                }

                if (empty($fileData['tmp_name']) || !is_uploaded_file($fileData['tmp_name'])) {
                    throw new InvalidArgumentException("No se pudo verificar el archivo cargado. Intenta adjuntarlo nuevamente.");
                }

                $finfo = new finfo(FILEINFO_MIME_TYPE);
                $mimeReal = $finfo->file($fileData['tmp_name']);

                if (!isset($permitidos[$mimeReal])) {
                    throw new InvalidArgumentException("Formato de evidencia no permitido. Usa únicamente imágenes JPG, PNG, WEBP o documentos PDF.");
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
            if ($e instanceof InvalidArgumentException || $e instanceof PDOException) {
                throw $e;
            }
            throw new RuntimeException("Error al procesar la persistencia del ticket.", 0, $e);
        }
    }

    /**
     * Asigna un técnico activo y prioridad a un ticket dentro de una transacción ACID.
     */
    public function asignarTecnico(int $idTicket, int $idTecnico, int $idPrioridad, int $idUsuarioAccion): void {
        if ($idTicket <= 0 || $idTecnico <= 0 || $idPrioridad <= 0) {
            throw new InvalidArgumentException("Selecciona un ticket, técnico y prioridad válidos.");
        }

        if (!$this->usuarioModel->esTecnicoActivo($idTecnico)) {
            throw new InvalidArgumentException("El usuario seleccionado no es un técnico activo.");
        }

        if (!$this->catalogoModel->prioridadExiste($idPrioridad)) {
            throw new InvalidArgumentException("El nivel de prioridad seleccionado no existe.");
        }

        try {
            $this->pdo->beginTransaction();

            $actual = $this->ticketModel->obtenerPorId($idTicket);
            if (!$actual) {
                throw new InvalidArgumentException("El ticket solicitado no existe.");
            }

            $estadoAnterior = (int)$actual['id_estado'];
            if (in_array($estadoAnterior, [3, 4], true)) {
                throw new InvalidArgumentException("No se puede reasignar un ticket que ya está Resuelto o Cerrado.");
            }

            $estadoNuevo = ($estadoAnterior === 1) ? 2 : $estadoAnterior;

            $this->ticketModel->asignarTecnico($idTicket, $idTecnico, $idPrioridad, $estadoNuevo);
            $this->historialModel->registrarCambio(
                $idTicket,
                $idUsuarioAccion,
                $estadoAnterior,
                $estadoNuevo,
                "Ticket asignado al técnico ID #{$idTecnico} con prioridad ID #{$idPrioridad}"
            );

            $this->pdo->commit();
        } catch (Throwable $e) {
            if ($this->pdo->inTransaction()) {
                $this->pdo->rollBack();
            }
            if ($e instanceof InvalidArgumentException || $e instanceof PDOException) {
                throw $e;
            }
            throw new RuntimeException("Error al asignar ticket.", 0, $e);
        }
    }

    /**
     * Registra diagnóstico/solución en DiagnosticoSoluciones, valida transiciones y actualiza estado en transacción ACID.
     */
    public function resolverTicket(
        int $idTicket,
        int $idUsuarioAccion,
        int $rolId,
        string $rolNorm,
        string $diagnostico,
        string $solucion,
        string $comentario,
        int $idEstadoNuevo,
        ?int $idEvaluacionIa = null,
        string $decisionIa = ''
    ): void {
        if ($idTicket <= 0 || trim($diagnostico) === '' || trim($solucion) === '') {
            throw new InvalidArgumentException("Completa el diagnóstico técnico y la solución aplicada antes de guardar.");
        }

        if (!$this->catalogoModel->estadoExiste($idEstadoNuevo)) {
            throw new InvalidArgumentException("El estado seleccionado no es válido.");
        }

        $esAdmin      = ($rolId === 4) || in_array($rolNorm, ['administrador', 'admin'], true);
        $esSupervisor = ($rolId === 2) || in_array($rolNorm, ['supervisor', 'supervisor de soporte'], true);
        $esTecnico    = ($rolId === 3) || in_array($rolNorm, ['tecnico', 'técnico', 'tecnico ti', 'técnico ti'], true);

        if (!$esAdmin && !$esSupervisor && !$esTecnico) {
            throw new InvalidArgumentException("No tienes permisos para actualizar la atención de tickets.");
        }

        try {
            $this->pdo->beginTransaction();

            $actual = $this->ticketModel->obtenerPorId($idTicket);
            if (!$actual) {
                throw new InvalidArgumentException("El ticket solicitado no existe.");
            }

            // Si es Técnico (ni Admin ni Supervisor), solo puede modificar tickets asignados a él
            if ($esTecnico && !$esAdmin && !$esSupervisor) {
                if ((int)$actual['id_tecnico_asignado'] !== $idUsuarioAccion) {
                    throw new InvalidArgumentException("Solo puedes actualizar tickets asignados a tu usuario.");
                }
            }

            $estadoAnterior = (int)$actual['id_estado'];

            // Validar transiciones legales de estado
            $this->validarTransicionEstado($estadoAnterior, $idEstadoNuevo, $esAdmin, $esSupervisor);

            // Guardar diagnóstico y solución en DiagnosticoSoluciones
            $this->ticketModel->guardarDiagnosticoSolucion(
                $idTicket,
                $idUsuarioAccion,
                trim($diagnostico),
                trim($solucion)
            );

            // Actualizar estado y fechaCierre si pasa a Resuelto (3) o Cerrado (4)
            $marcarCierre = in_array($idEstadoNuevo, [3, 4], true);
            $this->ticketModel->actualizarEstado($idTicket, $idEstadoNuevo, $marcarCierre);

            // Actualizar decisión humana sobre la recomendación IA dentro de la misma transacción
            $decisionNorm = strtolower(trim($decisionIa));
            if ($idEvaluacionIa !== null && $idEvaluacionIa > 0 && in_array($decisionNorm, ['aceptada', 'modificada', 'descartada'], true)) {
                $this->evaluacionIaModel->actualizarDecision($idEvaluacionIa, $idTicket, $decisionNorm);
            }

            $detalleHistorial = "Diagnóstico: " . trim($diagnostico)
                . (trim($comentario) !== '' ? " | Nota: " . trim($comentario) : '')
                . (in_array($decisionNorm, ['aceptada', 'modificada', 'descartada'], true) ? " | Decisión IA: {$decisionNorm}" : '');

            $this->historialModel->registrarCambio(
                $idTicket,
                $idUsuarioAccion,
                $estadoAnterior,
                $idEstadoNuevo,
                $detalleHistorial
            );

            $this->pdo->commit();
        } catch (Throwable $e) {
            if ($this->pdo->inTransaction()) {
                $this->pdo->rollBack();
            }
            if ($e instanceof InvalidArgumentException || $e instanceof PDOException) {
                throw $e;
            }
            throw new RuntimeException("Error al guardar atención del ticket.", 0, $e);
        }
    }

    /**
     * Cierra un ticket que se encuentra en estado Resuelto (exclusivo Supervisor o Administrador).
     */
    public function cerrarTicket(int $idTicket, int $idUsuarioAccion, int $rolId, string $rolNorm, string $comentario = ''): void {
        $esAdmin      = ($rolId === 4) || in_array($rolNorm, ['administrador', 'admin'], true);
        $esSupervisor = ($rolId === 2) || in_array($rolNorm, ['supervisor', 'supervisor de soporte'], true);

        if (!$esAdmin && !$esSupervisor) {
            throw new InvalidArgumentException("Solo el Supervisor o Administrador puede cerrar definitivamente un ticket.");
        }

        if ($idTicket <= 0) {
            throw new InvalidArgumentException("Identificador de ticket no válido.");
        }

        try {
            $this->pdo->beginTransaction();

            $actual = $this->ticketModel->obtenerPorId($idTicket);
            if (!$actual) {
                throw new InvalidArgumentException("El ticket solicitado no existe.");
            }

            $estadoAnterior = (int)$actual['id_estado'];
            if ($estadoAnterior === 4) {
                throw new InvalidArgumentException("El ticket ya se encuentra cerrado.");
            }
            if ($estadoAnterior !== 3) {
                throw new InvalidArgumentException("Solo se pueden cerrar tickets que se encuentren en estado Resuelto.");
            }

            $this->ticketModel->actualizarEstado($idTicket, 4, true);

            $nota = trim($comentario) !== ''
                ? trim($comentario)
                : 'Cierre definitivo del ticket validado por supervisión';

            $this->historialModel->registrarCambio(
                $idTicket,
                $idUsuarioAccion,
                $estadoAnterior,
                4,
                $nota
            );

            $this->pdo->commit();
        } catch (Throwable $e) {
            if ($this->pdo->inTransaction()) {
                $this->pdo->rollBack();
            }
            if ($e instanceof InvalidArgumentException || $e instanceof PDOException) {
                throw $e;
            }
            throw new RuntimeException("Error al cerrar ticket.", 0, $e);
        }
    }

    /**
     * Valida transiciones legales del ciclo de vida del ticket.
     */
    private function validarTransicionEstado(int $estadoAnterior, int $estadoNuevo, bool $esAdmin, bool $esSupervisor): void {
        if ($estadoAnterior === 4) {
            throw new InvalidArgumentException("El ticket ya está Cerrado y no permite modificaciones de estado.");
        }

        // Pasar a Cerrado (4) requiere que el ticket esté Resuelto (3) y rol Supervisor o Admin
        if ($estadoNuevo === 4) {
            if (!$esAdmin && !$esSupervisor) {
                throw new InvalidArgumentException("Solo el Supervisor o Administrador puede pasar un ticket a estado Cerrado.");
            }
            if ($estadoAnterior !== 3) {
                throw new InvalidArgumentException("Un ticket debe pasar primero por estado Resuelto antes de poder cerrarse.");
            }
            return;
        }

        // No permitir retroceder a Registrado (1) desde En Atención o Resuelto
        if ($estadoNuevo === 1 && $estadoAnterior !== 1) {
            throw new InvalidArgumentException("No está permitido devolver el ticket al estado Registrado.");
        }

        // Desde Resuelto (3) solo se permite mantener Resuelto (actualización de nota) o pasar a Cerrado (4)
        if ($estadoAnterior === 3 && !in_array($estadoNuevo, [3, 4], true)) {
            throw new InvalidArgumentException("Un ticket Resuelto solo puede cerrarse definitivamente.");
        }
    }

    /**
     * Valida una categoría enviada o asigna automáticamente la primera categoría del servicio vía CatalogoModel.
     */
    private function resolverCategoriaPorServicio(int $idServicio, string $categoriaInput): int {
        if ($categoriaInput !== '' && ctype_digit($categoriaInput)) {
            $idCategoria = (int)$categoriaInput;

            if (!$this->catalogoModel->categoriaPerteneceAServicio($idCategoria, $idServicio)) {
                throw new InvalidArgumentException("La categoría seleccionada no pertenece al servicio elegido.");
            }

            return $idCategoria;
        }

        $categoriaDefecto = $this->catalogoModel->obtenerPrimeraCategoriaDeServicio($idServicio);
        if ($categoriaDefecto === null) {
            throw new RuntimeException("No existe una categoría configurada para el servicio seleccionado.");
        }

        return $categoriaDefecto;
    }

    /**
     * Traduce códigos nativos de $_FILES['...']['error'] a mensajes claros para el usuario.
     */
    private function mensajeErrorSubida(int $codigoError): string {
        return match ($codigoError) {
            UPLOAD_ERR_INI_SIZE, UPLOAD_ERR_FORM_SIZE =>
                'El archivo adjunto excede el tamaño máximo permitido (5 MB).',
            UPLOAD_ERR_PARTIAL =>
                'La carga del archivo se interrumpió antes de completarse. Intenta subirlo nuevamente.',
            UPLOAD_ERR_NO_TMP_DIR, UPLOAD_ERR_CANT_WRITE, UPLOAD_ERR_EXTENSION =>
                'El servidor no pudo recibir temporalmente el archivo adjunto. Intenta nuevamente más tarde.',
            default =>
                'No fue posible procesar el archivo adjunto. Verifica el archivo e intenta nuevamente.',
        };
    }
}
