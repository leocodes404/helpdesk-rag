<?php

namespace App\Services\Ia;

use App\Exceptions\RagServiceException;
use App\Models\Categoria;
use App\Models\EvaluacionIa;
use App\Models\Ticket;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class GeminiRagService
{
    private const PLACEHOLDERS_INVALIDOS = [
        'PEGA_AQUI_TU_API_KEY',
        'TU_API_KEY',
        'YOUR_API_KEY',
        'CHANGEME',
        'EXAMPLE',
    ];

    public function __construct(
        private readonly AnonimizadorPiiService $anonimizador,
        private readonly RecuperadorConocimientoService $recuperador
    ) {}

    /**
     * Ejecuta el pipeline RAG (o línea base sin_rag) sobre un Ticket real del panel.
     *
     * @return array<string, mixed>
     */
    public function evaluarTicket(
        Ticket $ticket,
        ?int $idUsuarioTecnico = null,
        string $modo = 'con_rag',
        string $consultaAdicional = ''
    ): array {
        $ticket->loadMissing(['solicitante', 'servicio', 'categoria']);

        $categoriasCatalogo = Categoria::where('estado', 'Activo')
            ->orderBy('id')
            ->pluck('nombre')
            ->all();

        return $this->evaluar([
            'titulo' => (string) $ticket->titulo,
            'descripcion' => (string) $ticket->descripcion,
            'servicio' => $ticket->servicio?->nombre,
            'categoria' => $ticket->categoria?->nombre,
            'id_categoria' => (int) $ticket->id_categoria,
            'nombre_solicitante' => $ticket->solicitante?->nombre_completo,
            'consulta_adicional' => $consultaAdicional,
            'modo' => $modo,
            'id_ticket' => (int) $ticket->id,
            'id_caso_experimento' => null,
            'id_usuario_tecnico' => $idUsuarioTecnico,
            'categorias_catalogo' => $categoriasCatalogo,
        ]);
    }

    /**
     * Pipeline reutilizable para tickets en vivo y corridas experimentales (con_rag / sin_rag).
     *
     * @param array<string, mixed> $entrada
     * @return array<string, mixed>
     */
    public function evaluar(array $entrada): array
    {
        $apiKey = $this->obtenerApiKeyValidada();
        $modelo = $this->obtenerModeloConfigurado();
        $modo = ($entrada['modo'] ?? 'con_rag') === 'sin_rag' ? 'sin_rag' : 'con_rag';

        $nombreSolicitante = isset($entrada['nombre_solicitante']) ? (string) $entrada['nombre_solicitante'] : null;
        $tituloAnon = $this->anonimizador->anonimizar((string) ($entrada['titulo'] ?? ''), $nombreSolicitante);
        $descAnon = $this->anonimizador->anonimizar((string) ($entrada['descripcion'] ?? ''), $nombreSolicitante);
        $extraAnon = $this->anonimizador->anonimizar((string) ($entrada['consulta_adicional'] ?? ''), $nombreSolicitante);

        $partesConsulta = array_filter([
            $tituloAnon !== '' ? "Asunto: {$tituloAnon}" : null,
            $descAnon !== '' ? "Descripción: {$descAnon}" : null,
            $extraAnon !== '' ? "Consulta adicional del técnico: {$extraAnon}" : null,
        ]);
        $consultaAnonimizada = implode("\n", $partesConsulta);

        $idCategoria = isset($entrada['id_categoria']) && (int) $entrada['id_categoria'] > 0
            ? (int) $entrada['id_categoria']
            : null;

        $fuentesRecuperadas = [];
        if ($modo === 'con_rag') {
            $textoBusqueda = trim($tituloAnon . ' ' . $descAnon . ' ' . $extraAnon);
            $fuentesRecuperadas = $this->recuperador->recuperar($textoBusqueda, $idCategoria, 3);
        }

        $categoriasCatalogo = is_array($entrada['categorias_catalogo'] ?? null)
            ? $entrada['categorias_catalogo']
            : Categoria::where('estado', 'Activo')->orderBy('id')->pluck('nombre')->all();

        $prompt = $this->construirPrompt(
            $consultaAnonimizada,
            isset($entrada['servicio']) ? (string) $entrada['servicio'] : null,
            isset($entrada['categoria']) ? (string) $entrada['categoria'] : null,
            $categoriasCatalogo,
            $modo,
            $fuentesRecuperadas
        );

        $inicioNs = hrtime(true);
        $textoCrudo = $this->llamarGeminiApi($apiKey, $modelo, $prompt);
        $latenciaMs = max(1, (int) round((hrtime(true) - $inicioNs) / 1_000_000));

        $parseada = $this->parsearRespuestaJson($textoCrudo, $modo, $fuentesRecuperadas);

        $fuentesResumen = array_map(static fn (array $f): array => [
            'id' => $f['id'],
            'codigo' => $f['codigo'],
            'titulo' => $f['titulo'],
            'tipo_recurso' => $f['tipo_recurso'],
            'version' => $f['version'],
            'nivel_recuperacion' => $f['nivel_recuperacion'],
        ], $fuentesRecuperadas);

        $evaluacion = EvaluacionIa::create([
            'id_ticket' => isset($entrada['id_ticket']) ? (int) $entrada['id_ticket'] : null,
            'id_caso_experimento' => isset($entrada['id_caso_experimento']) ? (int) $entrada['id_caso_experimento'] : null,
            'id_usuario_tecnico' => isset($entrada['id_usuario_tecnico']) ? (int) $entrada['id_usuario_tecnico'] : null,
            'modo_evaluacion' => $modo,
            'consulta_anonimizada' => $consultaAnonimizada,
            'fuentes_recuperadas_json' => $modo === 'con_rag' ? $fuentesResumen : [],
            'respuesta_generada' => json_encode($parseada, JSON_UNESCAPED_UNICODE),
            'categoria_sugerida' => mb_substr($parseada['categoria_sugerida'], 0, 120),
            'prioridad_sugerida' => mb_substr($parseada['prioridad_sugerida'], 0, 40),
            'modelo_ia' => mb_substr($modelo, 0, 80),
            'latencia_ms' => $latenciaMs,
            'decision_tecnico' => 'pendiente',
        ]);

        return [
            'evaluacion_id' => (int) $evaluacion->id,
            'modo_evaluacion' => $modo,
            'categoria_sugerida' => $parseada['categoria_sugerida'],
            'prioridad_sugerida' => $parseada['prioridad_sugerida'],
            'posible_causa' => $parseada['posible_causa'],
            'pasos_solucion' => $parseada['pasos_solucion'],
            'fuentes_citadas' => $parseada['fuentes_citadas'],
            'fuentes_recuperadas' => $fuentesResumen,
            'modelo_ia' => $modelo,
            'latencia_ms' => $latenciaMs,
            'decision_tecnico' => 'pendiente',
        ];
    }

    private function obtenerApiKeyValidada(): string
    {
        $key = trim((string) config('services.gemini.api_key', ''));
        if ($key === '' || mb_strlen($key) < 15 || in_array(strtoupper($key), self::PLACEHOLDERS_INVALIDOS, true)) {
            throw new RagServiceException(
                'La clave GEMINI_API_KEY no está configurada o es inválida. Configúrala en el archivo .env para habilitar el Asistente RAG.',
                422,
                'validacion'
            );
        }

        return $key;
    }

    private function obtenerModeloConfigurado(): string
    {
        $modelo = trim((string) config('services.gemini.model', 'gemini-3.5-flash-lite'));
        return $modelo !== '' ? $modelo : 'gemini-3.5-flash-lite';
    }

    /**
     * @param array<int, string> $categoriasCatalogo
     * @param array<int, array<string, mixed>> $fuentes
     */
    private function construirPrompt(
        string $consultaAnonimizada,
        ?string $servicio,
        ?string $categoria,
        array $categoriasCatalogo,
        string $modo,
        array $fuentes
    ): string {
        $listaCategorias = ! empty($categoriasCatalogo)
            ? implode(', ', $categoriasCatalogo)
            : 'Restablecimiento de contraseña, Alta o baja de permisos, Cuota de correo llena, Configuración en cliente o móvil, Sin acceso a Wi-Fi / eduroam, Lentitud o intermitencia de red, Acceso VPN y red de laboratorios, Error en Aula Virtual o Matrícula, Consulta funcional de Intranet, Impresoras en red y cola de impresión, Software académico y licencias, Falla de hardware o proyector en aula';

        $contextoMeta = "Servicio reportado: " . ($servicio ?: 'No especificado')
            . "\nCategoría actual: " . ($categoria ?: 'No especificada')
            . "\nCategorías institucionales válidas: {$listaCategorias}";

        $esquemaJson = <<<'JSON'
{
  "categoria_sugerida": "Nombre exacto de una categoría institucional válida",
  "prioridad_sugerida": "Baja | Media | Alta | Crítica",
  "posible_causa": "Diagnóstico técnico conciso y fundamentado",
  "pasos_solucion": ["Paso 1 concreto", "Paso 2 concreto", "Paso 3 concreto"],
  "fuentes_citadas": ["KB-05"]
}
JSON;

        if ($modo === 'con_rag') {
            if (! empty($fuentes)) {
                $bloqueDocs = [];
                foreach ($fuentes as $f) {
                    $bloqueDocs[] = "[{$f['codigo']}] {$f['titulo']} (Tipo: {$f['tipo_recurso']}, v{$f['version']})\n{$f['contenido']}";
                }
                $contextoDocs = implode("\n\n---\n\n", $bloqueDocs);
            } else {
                $contextoDocs = 'NO SE ENCONTRARON DOCUMENTOS EN LA BASE DE CONOCIMIENTO INSTITUCIONAL.';
            }

            return "Eres TOTO, el asistente técnico de soporte TI de una institución universitaria (HelpDesk RAG).\n"
                . "REGLAS ESTRICTAS (MODO CON RAG):\n"
                . "1. Responde EXCLUSIVAMENTE en español y en JSON válido con la estructura solicitada.\n"
                . "2. Fundamenta tu diagnóstico y pasos ESTRICTAMENTE en los documentos institucionales recuperados abajo.\n"
                . "3. NO inventes políticas, puertos, direcciones IP, contraseñas ni procedimientos que no aparezcan en las fuentes.\n"
                . "4. Cita en `fuentes_citadas` los códigos exactos (ej. \"KB-05\") de los documentos usados. Si ningún documento cubre el caso, indícalo con honestidad en `posible_causa` y deja `fuentes_citadas` vacío [].\n"
                . "5. La decisión final corresponde siempre al técnico humano.\n\n"
                . "DATOS DEL TICKET (ANONIMIZADOS):\n{$contextoMeta}\n{$consultaAnonimizada}\n\n"
                . "DOCUMENTOS RECUPERADOS DE LA BASE DE CONOCIMIENTO:\n{$contextoDocs}\n\n"
                . "FORMATO JSON OBLIGATORIO:\n{$esquemaJson}";
        }

        return "Eres un asistente técnico de soporte TI universitario evaluado en modo línea base (SIN RAG).\n"
            . "REGLAS:\n"
            . "1. Responde EXCLUSIVAMENTE en español y en JSON válido con la estructura solicitada.\n"
            . "2. No tienes documentos institucionales adjuntos; responde con conocimiento técnico general.\n"
            . "3. El campo `fuentes_citadas` debe ser obligatoriamente un arreglo vacío [].\n\n"
            . "DATOS DEL TICKET (ANONIMIZADOS):\n{$contextoMeta}\n{$consultaAnonimizada}\n\n"
            . "FORMATO JSON OBLIGATORIO:\n{$esquemaJson}";
    }

    private function detectarCertificadoCa(): bool|string
    {
        $candidatos = [
            (string) ini_get('curl.cainfo'),
            (string) ini_get('openssl.cafile'),
            'C:/laragon/etc/ssl/cacert.pem',
            'C:\\laragon\\etc\\ssl\\cacert.pem',
        ];

        foreach ($candidatos as $ruta) {
            $ruta = trim($ruta);
            if ($ruta !== '' && is_file($ruta)) {
                return $ruta;
            }
        }

        return true;
    }

    private function llamarGeminiApi(string $apiKey, string $modelo, string $prompt): string
    {
        $endpoint = sprintf(
            'https://generativelanguage.googleapis.com/v1beta/models/%s:generateContent',
            rawurlencode($modelo)
        );

        $payload = [
            'contents' => [
                [
                    'role' => 'user',
                    'parts' => [
                        ['text' => $prompt],
                    ],
                ],
            ],
            'generationConfig' => [
                'temperature' => 0.2,
                'maxOutputTokens' => 1024,
                'responseMimeType' => 'application/json',
            ],
        ];

        $curlOptions = [];
        if (defined('CURLOPT_IPRESOLVE') && defined('CURL_IPRESOLVE_V4')) {
            $curlOptions[CURLOPT_IPRESOLVE] = CURL_IPRESOLVE_V4;
        }

        try {
            $response = Http::withHeaders([
                'x-goog-api-key' => $apiKey,
                'Content-Type' => 'application/json',
                'Accept' => 'application/json',
            ])
                ->withOptions([
                    'verify' => $this->detectarCertificadoCa(),
                    'curl' => $curlOptions,
                ])
                ->connectTimeout(10)
                ->timeout(25)
                ->post($endpoint, $payload);
        } catch (ConnectionException $e) {
            $msg = strtolower($e->getMessage());
            Log::error('[HelpDesk RAG][Gemini ConnectionException] ' . $e->getMessage());

            if (str_contains($msg, 'timed out') || str_contains($msg, 'timeout') || str_contains($msg, 'curl error 28')) {
                throw new RagServiceException(
                    'La consulta a Gemini API superó el tiempo máximo de espera (25 s). Intenta nuevamente.',
                    504,
                    'servidor',
                    $e
                );
            }

            if (str_contains($msg, 'ssl') || str_contains($msg, 'certificate') || str_contains($msg, 'curl error 60')) {
                throw new RagServiceException(
                    'Error de verificación SSL local al conectar con Gemini API. Configura curl.cainfo / openssl.cafile hacia cacert.pem en tu php.ini.',
                    502,
                    'servidor',
                    $e
                );
            }

            throw new RagServiceException(
                'No se pudo establecer conexión de red con Gemini API. Verifica tu conexión a Internet.',
                502,
                'servidor',
                $e
            );
        }

        $status = $response->status();
        if ($status !== 200) {
            $cuerpoLog = mb_substr($response->body(), 0, 500);
            Log::error("[HelpDesk RAG][Gemini HTTP {$status}] model={$modelo} body={$cuerpoLog}");

            if ($status === 400) {
                throw new RagServiceException(
                    'La solicitud enviada a Gemini API fue rechazada por formato inválido (HTTP 400).',
                    400,
                    'validacion'
                );
            }
            if ($status === 429) {
                throw new RagServiceException(
                    'La API de Gemini reportó límite de cuota o demasiadas solicitudes (HTTP 429). Espera unos segundos e intenta nuevamente.',
                    429,
                    'servidor'
                );
            }
            if ($status === 401 || $status === 403) {
                throw new RagServiceException(
                    "Gemini API rechazó la clave configurada (HTTP {$status}). Verifica GEMINI_API_KEY en tu archivo .env.",
                    502,
                    'auth'
                );
            }
            if ($status === 404) {
                throw new RagServiceException(
                    "El modelo configurado ({$modelo}) no fue encontrado en Gemini API (HTTP 404). Revisa GEMINI_MODEL en .env.",
                    502,
                    'http'
                );
            }
            if ($status >= 500) {
                throw new RagServiceException(
                    "El servicio externo de Gemini API no está disponible temporalmente (HTTP {$status}). Intenta nuevamente en unos momentos.",
                    503,
                    'servidor'
                );
            }

            throw new RagServiceException(
                "Gemini API devolvió un error inesperado (HTTP {$status}).",
                502,
                'servidor'
            );
        }

        $json = $response->json();
        if (! is_array($json)) {
            Log::error('[HelpDesk RAG][Gemini] Respuesta HTTP 200 sin JSON válido.');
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
            $razon = (string) ($json['candidates'][0]['finishReason'] ?? 'SIN_CONTENIDO');
            Log::error("[HelpDesk RAG][Gemini] Respuesta vacía. finishReason={$razon}");
            throw new RagServiceException('Gemini API no devolvió contenido utilizable para esta consulta.', 502);
        }

        return $texto;
    }

    /**
     * Limpia posibles bloques markdown y valida/normaliza el esquema JSON de salida.
     *
     * @param array<int, array<string, mixed>> $fuentesRecuperadas
     * @return array{categoria_sugerida:string,prioridad_sugerida:string,posible_causa:string,pasos_solucion:array<int,string>,fuentes_citadas:array<int,string>}
     */
    private function parsearRespuestaJson(string $textoCrudo, string $modo, array $fuentesRecuperadas): array
    {
        $limpio = trim($textoCrudo);
        if (preg_match('/```(?:json)?\s*(\{.*\})\s*```/is', $limpio, $m)) {
            $limpio = trim($m[1]);
        }

        $decodificado = json_decode($limpio, true);
        if (! is_array($decodificado)) {
            Log::error('[HelpDesk RAG][Gemini] JSON de contenido inválido: ' . mb_substr($limpio, 0, 300));
            throw new RagServiceException(
                'La respuesta generada por Gemini API no cumplió el formato JSON esperado. Intenta consultar nuevamente.',
                502
            );
        }

        $categoriaSugerida = trim((string) ($decodificado['categoria_sugerida'] ?? ''));
        $prioridadSugerida = $this->normalizarPrioridad((string) ($decodificado['prioridad_sugerida'] ?? 'Media'));
        $posibleCausa = trim((string) ($decodificado['posible_causa'] ?? ''));

        $pasos = [];
        if (is_array($decodificado['pasos_solucion'] ?? null)) {
            foreach ($decodificado['pasos_solucion'] as $paso) {
                $p = trim((string) $paso);
                if ($p !== '') {
                    $pasos[] = $p;
                }
            }
        }

        if ($posibleCausa === '' && empty($pasos)) {
            throw new RagServiceException(
                'Gemini API devolvió un JSON incompleto sin diagnóstico ni pasos de solución.',
                502
            );
        }

        $fuentesCitadas = [];
        if ($modo === 'con_rag' && is_array($decodificado['fuentes_citadas'] ?? null)) {
            $codigosValidos = array_column($fuentesRecuperadas, 'codigo');
            foreach ($decodificado['fuentes_citadas'] as $fuente) {
                $txt = trim((string) $fuente);
                if ($txt === '') {
                    continue;
                }
                if (preg_match('/\b(KB-\d+)\b/i', $txt, $mf)) {
                    $codNorm = strtoupper($mf[1]);
                    if (empty($codigosValidos) || in_array($codNorm, $codigosValidos, true)) {
                        $fuentesCitadas[] = $codNorm;
                    }
                } else {
                    $fuentesCitadas[] = $txt;
                }
            }
            $fuentesCitadas = array_values(array_unique($fuentesCitadas));
        }

        return [
            'categoria_sugerida' => $categoriaSugerida !== '' ? $categoriaSugerida : 'Sin clasificar',
            'prioridad_sugerida' => $prioridadSugerida,
            'posible_causa' => $posibleCausa,
            'pasos_solucion' => $pasos,
            'fuentes_citadas' => $modo === 'con_rag' ? $fuentesCitadas : [],
        ];
    }

    private function normalizarPrioridad(string $raw): string
    {
        $norm = mb_strtolower(trim($raw));
        if (str_contains($norm, 'crít') || str_contains($norm, 'crit')) {
            return 'Crítica';
        }
        if (str_contains($norm, 'alta')) {
            return 'Alta';
        }
        if (str_contains($norm, 'baja')) {
            return 'Baja';
        }

        return 'Media';
    }
}
