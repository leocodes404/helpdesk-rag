<?php
// app/services/RagService.php - Pipeline RAG real, anonimización PII y cliente HTTP cURL para Gemini API

require_once __DIR__ . '/../../config/env.php';
require_once __DIR__ . '/../models/TicketModel.php';
require_once __DIR__ . '/../models/ConocimientoModel.php';
require_once __DIR__ . '/../models/EvaluacionIaModel.php';

class RagServiceException extends RuntimeException {
    private int $httpStatus;

    public function __construct(string $message, int $httpStatus = 502, ?Throwable $previous = null) {
        parent::__construct($message, 0, $previous);
        $this->httpStatus = $httpStatus;
    }

    public function getHttpStatus(): int {
        return $this->httpStatus;
    }
}

class RagService {
    private PDO $pdo;
    private TicketModel $ticketModel;
    private ConocimientoModel $conocimientoModel;
    private EvaluacionIaModel $evaluacionIaModel;

    public function __construct(PDO $pdo) {
        $this->pdo = $pdo;
        $this->ticketModel = new TicketModel($pdo);
        $this->conocimientoModel = new ConocimientoModel($pdo);
        $this->evaluacionIaModel = new EvaluacionIaModel($pdo);
    }

    /**
     * Redacta datos personales (PII) antes de enviar cualquier texto a la API externa de IA.
     */
    public function anonimizarTexto(string $texto, array $datosSolicitante = []): string {
        $limpio = trim($texto);
        if ($limpio === '') {
            return '';
        }

        // 1. Correo explícito del solicitante y cualquier correo electrónico genérico
        $emailSol = trim((string)($datosSolicitante['email'] ?? ''));
        if ($emailSol !== '') {
            $limpio = str_ireplace($emailSol, '[CORREO_OCULTO]', $limpio);
        }
        $limpio = preg_replace('/[A-Z0-9._%+\-]+@[A-Z0-9.\-]+\.[A-Z]{2,}/i', '[CORREO_OCULTO]', $limpio) ?? $limpio;

        // 2. Teléfono explícito del solicitante y patrones telefónicos
        $telSol = trim((string)($datosSolicitante['telefono'] ?? ''));
        if ($telSol !== '' && strlen($telSol) >= 6) {
            $limpio = str_ireplace($telSol, '[TELEFONO_OCULTO]', $limpio);
        }
        $limpio = preg_replace(
            '/(?<!\d)(?:\+\d{1,3}[\s.\-]?)?(?:\(\d{2,3}\)[\s.\-]?)?(?:9\d{2}[\s.\-]?\d{3}[\s.\-]?\d{3}|\d{3}[\s.\-]\d{3}[\s.\-]\d{3,4})(?!\d)/',
            '[TELEFONO_OCULTO]',
            $limpio
        ) ?? $limpio;

        // 3. Códigos universitarios / DNI de 8 a 10 dígitos
        $limpio = preg_replace('/\b\d{8,10}\b/', '[ID_OCULTO]', $limpio) ?? $limpio;

        // 4. Nombre y apellido del solicitante (primero nombre completo, luego partes >= 3 letras)
        $nombre   = trim((string)($datosSolicitante['nombre'] ?? ''));
        $apellido = trim((string)($datosSolicitante['apellido'] ?? ''));
        $completo = trim($nombre . ' ' . $apellido);

        $terminosNombre = [];
        if (mb_strlen($completo) >= 3) {
            $terminosNombre[] = $completo;
        }
        foreach (preg_split('/\s+/u', $completo, -1, PREG_SPLIT_NO_EMPTY) ?: [] as $parte) {
            if (mb_strlen($parte) >= 3) {
                $terminosNombre[] = $parte;
            }
        }

        foreach (array_unique($terminosNombre) as $termino) {
            $patron = '/(?<!\p{L})' . preg_quote($termino, '/') . '(?!\p{L})/iu';
            $limpio = preg_replace($patron, '[SOLICITANTE]', $limpio) ?? $limpio;
        }

        return $limpio;
    }

    /**
     * Ejecuta el pipeline RAG completo (anonimización -> recuperación -> Gemini cURL -> persistencia).
     */
    public function generarRecomendacion(
        int $idTicket,
        int $idUsuarioTecnico,
        string $modoEvaluacion = 'con_rag',
        string $consultaAdicional = ''
    ): array {
        $modo = ($modoEvaluacion === 'sin_rag') ? 'sin_rag' : 'con_rag';

        $ticket = $this->ticketModel->obtenerDetalleParaRag($idTicket);
        if (!$ticket) {
            throw new RagServiceException('El ticket solicitado no existe en la base de datos.', 404);
        }

        $datosPii = [
            'nombre'   => $ticket['solicitante_nombre'] ?? '',
            'apellido' => $ticket['solicitante_apellido'] ?? '',
            'email'    => $ticket['solicitante_email'] ?? '',
            'telefono' => $ticket['solicitante_telefono'] ?? '',
        ];

        // 1. Anonimización estricta de PII
        $tituloAnon      = $this->anonimizarTexto((string)($ticket['titulo'] ?? ''), $datosPii);
        $descripcionAnon = $this->anonimizarTexto((string)($ticket['descripcion'] ?? ''), $datosPii);
        $consultaAnon    = $this->anonimizarTexto($consultaAdicional, $datosPii);

        $consultaCombinada = "Servicio: {$ticket['servicio_nombre']}\n"
            . "Categoría actual: {$ticket['categoria_nombre']}\n"
            . "Título: {$tituloAnon}\n"
            . "Descripción: {$descripcionAnon}"
            . ($consultaAnon !== '' ? "\nConsulta adicional del técnico: {$consultaAnon}" : '');

        // 2. Recuperación documental desde MySQL (solo en modo con_rag)
        $articulosRecuperados = [];
        $fuentesMetadatos = [];
        if ($modo === 'con_rag') {
            $textoBusqueda = trim($tituloAnon . ' ' . $descripcionAnon . ' ' . $consultaAnon);
            $idCategoria   = isset($ticket['id_categoria']) ? (int)$ticket['id_categoria'] : null;
            $articulosRecuperados = $this->conocimientoModel->buscarRelevantes($textoBusqueda, $idCategoria, 3);

            foreach ($articulosRecuperados as $art) {
                $codigoKb = 'KB-' . str_pad((string)$art['id'], 3, '0', STR_PAD_LEFT);
                $fuentesMetadatos[] = [
                    'id'               => (int)$art['id'],
                    'codigo'           => $codigoKb,
                    'titulo'           => (string)$art['titulo'],
                    'tipo_recurso'     => (string)$art['tipo_recurso'],
                    'categoria_nombre' => (string)$art['categoria_nombre'],
                ];
            }
        }

        // 3. Construcción del prompt y llamada real a Gemini API vía cURL
        $apiKey = trim(envValue('GEMINI_API_KEY', ''));
        $modelo = trim(envValue('GEMINI_MODEL', 'gemini-3.5-flash-lite'));
        if ($modelo === '') {
            $modelo = 'gemini-3.5-flash-lite';
        }

        $placeholders = ['', 'PEGA_AQUI_TU_API_KEY', 'TU_API_KEY', 'YOUR_API_KEY'];
        if (in_array(strtoupper($apiKey), $placeholders, true) || strlen($apiKey) < 15) {
            throw new RagServiceException(
                'No hay una GEMINI_API_KEY válida configurada en el archivo .env del servidor.',
                422
            );
        }

        if (!function_exists('curl_init')) {
            throw new RagServiceException(
                'La extensión PHP cURL no está habilitada en el servidor.',
                500
            );
        }

        $prompt = $this->construirPrompt($modo, $consultaCombinada, $articulosRecuperados);

        $inicioNs = hrtime(true);
        $textoRespuesta = $this->llamarGeminiApi($apiKey, $modelo, $prompt);
        $latenciaMs = (int)round((hrtime(true) - $inicioNs) / 1_000_000);

        // 4. Parseo y validación de la salida JSON estructurada
        $recomendacion = $this->parsearRespuestaJson($textoRespuesta, $modo, $fuentesMetadatos);

        // 5. Persistencia obligatoria en EvaluacionesIA (sin API key ni PII)
        $idEvaluacion = $this->evaluacionIaModel->registrar([
            'id_ticket'                => $idTicket,
            'id_usuario_tecnico'       => $idUsuarioTecnico,
            'modo_evaluacion'          => $modo,
            'consulta_anonimizada'     => $consultaCombinada,
            'fuentes_recuperadas_json' => json_encode($fuentesMetadatos, JSON_UNESCAPED_UNICODE),
            'respuesta_generada'       => json_encode($recomendacion, JSON_UNESCAPED_UNICODE),
            'categoria_sugerida'       => $recomendacion['categoria_sugerida'],
            'prioridad_sugerida'       => $recomendacion['prioridad_sugerida'],
            'modelo_ia'                => $modelo,
            'latencia_ms'              => $latenciaMs,
            'decision_tecnico'         => 'pendiente',
        ]);

        return [
            'evaluacion_id'      => $idEvaluacion,
            'ticket_id'          => $idTicket,
            'codigo_ticket'      => $ticket['codigo_ticket'],
            'modo_evaluacion'    => $modo,
            'modelo_ia'          => $modelo,
            'latencia_ms'        => $latenciaMs,
            'fuentes_recuperadas'=> $fuentesMetadatos,
            'recomendacion'      => $recomendacion,
        ];
    }

    /**
     * Construye el prompt estructurado para modo con_rag o sin_rag (línea base).
     */
    private function construirPrompt(string $modo, string $contextoTicketAnon, array $articulos): string {
        $esquema = <<<'JSON'
{
  "categoria_sugerida": "string",
  "prioridad_sugerida": "Baja | Media | Alta | Crítica",
  "posible_causa": "string conciso",
  "pasos_solucion": ["Paso 1...", "Paso 2...", "Paso 3..."],
  "fuentes_citadas": ["KB-001: Título exacto..."]
}
JSON;

        if ($modo === 'sin_rag') {
            return "Eres un asistente de soporte técnico TI universitario en modo LÍNEA BASE (sin acceso a manuales institucionales).\n"
                . "Analiza la siguiente incidencia anonimizada y responde EXCLUSIVAMENTE con un objeto JSON válido siguiendo esta estructura exacta:\n"
                . $esquema . "\n\n"
                . "Reglas obligatorias:\n"
                . "- Responde en español técnico claro.\n"
                . "- El campo \"fuentes_citadas\" DEBE ser un arreglo vacío [].\n"
                . "- No incluyas texto fuera del JSON.\n\n"
                . "INCIDENCIA:\n" . $contextoTicketAnon;
        }

        $bloqueDocs = '';
        if (empty($articulos)) {
            $bloqueDocs = "(No se encontraron artículos activos relevantes en la Base de Conocimiento institucional.)";
        } else {
            foreach ($articulos as $art) {
                $codigoKb = 'KB-' . str_pad((string)$art['id'], 3, '0', STR_PAD_LEFT);
                $bloqueDocs .= "=== DOCUMENTO [{$codigoKb}] ===\n"
                    . "Título: {$art['titulo']}\n"
                    . "Categoría: {$art['categoria_nombre']} | Tipo: {$art['tipo_recurso']}\n"
                    . "Contenido oficial:\n{$art['contenido']}\n\n";
            }
        }

        return "Eres el Asistente RAG oficial de HelpDesk TI universitario.\n"
            . "Responde ESTRICTAMENTE con base en los DOCUMENTOS OFICIALES RECUPERADOS abajo, sin inventar procedimientos ni políticas externas.\n"
            . "Devuelve EXCLUSIVAMENTE un objeto JSON válido con esta estructura exacta:\n"
            . $esquema . "\n\n"
            . "Reglas obligatorias:\n"
            . "- Responde en español técnico claro y accionable para el técnico de soporte.\n"
            . "- En \"fuentes_citadas\" incluye ÚNICAMENTE los códigos y títulos exactos de los documentos recuperados que respaldan tu respuesta (ejemplo: \"KB-001: Título\").\n"
            . "- Si los documentos recuperados NO cubren la incidencia o no hay documentos disponibles, indícalo explícitamente en \"posible_causa\" y en \"pasos_solucion\" recomienda escalar/documentar el caso, dejando \"fuentes_citadas\" vacío [].\n"
            . "- No incluyas texto ni explicaciones fuera del JSON.\n\n"
            . "DOCUMENTOS OFICIALES RECUPERADOS:\n" . $bloqueDocs . "\n"
            . "INCIDENCIA ANONIMIZADA:\n" . $contextoTicketAnon;
    }

    /**
     * Ejecuta la petición HTTP POST real hacia la API REST de Google Gemini mediante cURL.
     */
    private function llamarGeminiApi(string $apiKey, string $modelo, string $prompt): string {
        $url = 'https://generativelanguage.googleapis.com/v1beta/models/' . rawurlencode($modelo) . ':generateContent';

        $payload = json_encode([
            'contents' => [
                [
                    'role'  => 'user',
                    'parts' => [
                        ['text' => $prompt],
                    ],
                ],
            ],
            'generationConfig' => [
                'temperature'      => 0.2,
                'maxOutputTokens'  => 1024,
                'responseMimeType' => 'application/json',
            ],
        ], JSON_UNESCAPED_UNICODE);

        if ($payload === false) {
            throw new RagServiceException('No se pudo serializar la solicitud para Gemini API.', 500);
        }

        $ch = curl_init($url);
        if ($ch === false) {
            throw new RagServiceException('No se pudo inicializar el cliente HTTP cURL.', 500);
        }

        $opciones = [
            CURLOPT_POST           => true,
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_HTTPHEADER     => [
                'Content-Type: application/json',
                'x-goog-api-key: ' . $apiKey,
            ],
            CURLOPT_POSTFIELDS     => $payload,
            CURLOPT_TIMEOUT        => 25,
            CURLOPT_CONNECTTIMEOUT => 10,
            CURLOPT_IPRESOLVE      => CURL_IPRESOLVE_V4,
            CURLOPT_SSL_VERIFYPEER => true,
            CURLOPT_SSL_VERIFYHOST => 2,
        ];

        // Usar bundle CA configurado en PHP o detectar el de Laragon sin desactivar verificación SSL
        $caInfo = $this->resolverBundleCa();
        if ($caInfo !== null) {
            $opciones[CURLOPT_CAINFO] = $caInfo;
        }

        curl_setopt_array($ch, $opciones);
        $respuestaCruda = curl_exec($ch);
        $curlErrno      = curl_errno($ch);
        $curlError      = curl_error($ch);
        $httpCode       = (int)curl_getinfo($ch, CURLINFO_HTTP_CODE);
        curl_close($ch);

        if ($respuestaCruda === false || $curlErrno !== 0) {
            error_log("[HelpDesk RAG][Gemini cURL] errno={$curlErrno} error={$curlError}");

            if (in_array($curlErrno, [58, 60, 77], true)) {
                throw new RagServiceException(
                    'Error de verificación SSL local al conectar con Gemini API. Configura curl.cainfo / openssl.cafile apuntando a cacert.pem en tu php.ini de Laragon.',
                    502
                );
            }

            if ($curlErrno === 28) {
                throw new RagServiceException(
                    'La consulta a Gemini API superó el tiempo máximo de espera (25 s). Intenta nuevamente.',
                    504
                );
            }

            throw new RagServiceException(
                'No se pudo establecer conexión de red con Gemini API. Verifica tu conexión a Internet.',
                502
            );
        }

        if ($httpCode !== 200) {
            $detalleLog = mb_substr($respuestaCruda, 0, 500);
            error_log("[HelpDesk RAG][Gemini HTTP {$httpCode}] model={$modelo} body={$detalleLog}");

            if ($httpCode === 400) {
                throw new RagServiceException(
                    'La solicitud enviada a Gemini API fue rechazada por formato inválido (HTTP 400). Revisa la consulta e intenta nuevamente.',
                    400
                );
            }
            if ($httpCode === 429) {
                throw new RagServiceException(
                    'La API de Gemini reportó límite de cuota o demasiadas solicitudes (HTTP 429). Espera unos segundos e intenta de nuevo.',
                    429
                );
            }
            if ($httpCode === 401 || $httpCode === 403) {
                throw new RagServiceException(
                    "Gemini API rechazó la clave configurada (HTTP {$httpCode}). Verifica GEMINI_API_KEY en tu archivo .env.",
                    502
                );
            }
            if ($httpCode === 404) {
                throw new RagServiceException(
                    "El modelo configurado ({$modelo}) no fue encontrado en Gemini API (HTTP 404). Revisa GEMINI_MODEL en .env.",
                    502
                );
            }
            if ($httpCode === 500 || $httpCode === 502 || $httpCode === 503 || $httpCode === 504) {
                throw new RagServiceException(
                    "El servicio externo de Gemini API no está disponible temporalmente (HTTP {$httpCode}). Intenta nuevamente en unos momentos.",
                    503
                );
            }

            throw new RagServiceException(
                "Gemini API devolvió un error inesperado (HTTP {$httpCode}). Intenta nuevamente en unos momentos.",
                502
            );
        }

        $json = json_decode($respuestaCruda, true);
        if (!is_array($json)) {
            error_log('[HelpDesk RAG][Gemini] Respuesta HTTP 200 no es JSON válido.');
            throw new RagServiceException('La respuesta recibida desde Gemini API no tiene un formato válido.', 502);
        }

        $partes = $json['candidates'][0]['content']['parts'] ?? [];
        $texto = '';
        if (is_array($partes)) {
            foreach ($partes as $parte) {
                if (isset($parte['text']) && is_string($parte['text'])) {
                    $texto .= $parte['text'];
                }
            }
        }

        if (trim($texto) === '') {
            $razon = $json['candidates'][0]['finishReason'] ?? 'SIN_CONTENIDO';
            error_log("[HelpDesk RAG][Gemini] Respuesta vacía. finishReason={$razon}");
            throw new RagServiceException('Gemini API no devolvió contenido utilizable para esta consulta.', 502);
        }

        return $texto;
    }

    /**
     * Limpia bloques markdown ```json y valida la estructura JSON devuelta por Gemini.
     */
    private function parsearRespuestaJson(string $textoCrudo, string $modo, array $fuentesRecuperadas): array {
        $limpio = trim($textoCrudo);

        if (preg_match('/^```(?:json)?\s*(.*?)\s*```$/is', $limpio, $m)) {
            $limpio = trim($m[1]);
        }

        $data = json_decode($limpio, true);
        if (!is_array($data)) {
            // Intentar extraer el primer objeto JSON delimitado si el modelo agregó prefijo/sufijo
            $inicio = strpos($limpio, '{');
            $fin    = strrpos($limpio, '}');
            if ($inicio !== false && $fin !== false && $fin > $inicio) {
                $data = json_decode(substr($limpio, $inicio, $fin - $inicio + 1), true);
            }
        }

        if (!is_array($data)) {
            error_log('[HelpDesk RAG][Gemini] JSON estructurado inválido: ' . mb_substr($limpio, 0, 400));
            throw new RagServiceException('No se pudo interpretar la respuesta estructurada de Gemini API.', 502);
        }

        $categoria = trim((string)($data['categoria_sugerida'] ?? ''));
        $prioridad = trim((string)($data['prioridad_sugerida'] ?? ''));
        $causa     = trim((string)($data['posible_causa'] ?? ''));
        $pasosRaw  = $data['pasos_solucion'] ?? [];

        $pasos = [];
        if (is_array($pasosRaw)) {
            foreach ($pasosRaw as $p) {
                $txt = trim((string)$p);
                if ($txt !== '') {
                    $pasos[] = $txt;
                }
            }
        } elseif (is_string($pasosRaw) && trim($pasosRaw) !== '') {
            $pasos = [trim($pasosRaw)];
        }

        if ($categoria === '' || $causa === '' || empty($pasos)) {
            error_log('[HelpDesk RAG][Gemini] Faltan claves obligatorias en JSON: ' . mb_substr($limpio, 0, 400));
            throw new RagServiceException('La respuesta de Gemini llegó incompleta. Intenta generar nuevamente.', 502);
        }

        $fuentesCitadas = [];
        if ($modo === 'con_rag' && !empty($fuentesRecuperadas)) {
            $citadasRaw = $data['fuentes_citadas'] ?? [];
            if (is_array($citadasRaw)) {
                foreach ($citadasRaw as $f) {
                    $txt = trim((string)$f);
                    if ($txt !== '') {
                        $fuentesCitadas[] = $txt;
                    }
                }
            }
        }

        return [
            'categoria_sugerida' => $categoria,
            'prioridad_sugerida' => $prioridad !== '' ? $prioridad : 'Media',
            'posible_causa'      => $causa,
            'pasos_solucion'     => $pasos,
            'fuentes_citadas'    => $fuentesCitadas,
        ];
    }

    /**
     * Detecta un bundle CA válido si PHP no tiene curl.cainfo configurado explícitamente (entornos Laragon).
     */
    private function resolverBundleCa(): ?string {
        $curlCa = trim((string)ini_get('curl.cainfo'));
        if ($curlCa !== '' && is_file($curlCa)) {
            return $curlCa;
        }

        $opensslCa = trim((string)ini_get('openssl.cafile'));
        if ($opensslCa !== '' && is_file($opensslCa)) {
            return $opensslCa;
        }

        $candidatos = [
            'C:/laragon/etc/ssl/cacert.pem',
            'C:/xampp/apache/bin/curl-ca-bundle.crt',
            '/etc/ssl/certs/ca-certificates.crt',
        ];
        foreach ($candidatos as $ruta) {
            if (is_file($ruta)) {
                return $ruta;
            }
        }

        return null;
    }
}
