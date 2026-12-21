<?php

namespace App\Services\Ia;

use App\Exceptions\RagServiceException;
use App\Models\Categoria;
use App\Models\EvaluacionIa;
use App\Models\Servicio;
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

        $serviciosCatalogo = Servicio::where('estado', 'Activo')
            ->orderBy('id')
            ->pluck('nombre')
            ->all();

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
            'servicios_catalogo' => $serviciosCatalogo,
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

        $serviciosCatalogo = is_array($entrada['servicios_catalogo'] ?? null)
            ? $entrada['servicios_catalogo']
            : Servicio::where('estado', 'Activo')->orderBy('id')->pluck('nombre')->all();

        $categoriasCatalogo = is_array($entrada['categorias_catalogo'] ?? null)
            ? $entrada['categorias_catalogo']
            : Categoria::where('estado', 'Activo')->orderBy('id')->pluck('nombre')->all();

        $servicioActual = isset($entrada['servicio']) ? (string) $entrada['servicio'] : null;

        $prompt = $this->construirPrompt(
            $consultaAnonimizada,
            $servicioActual,
            isset($entrada['categoria']) ? (string) $entrada['categoria'] : null,
            $serviciosCatalogo,
            $categoriasCatalogo,
            $modo,
            $fuentesRecuperadas
        );

        $inicioNs = hrtime(true);
        $textoCrudo = $this->llamarGeminiApi($apiKey, $modelo, $prompt);
        $latenciaMs = max(1, (int) round((hrtime(true) - $inicioNs) / 1_000_000));

        $parseada = $this->parsearRespuestaJson($textoCrudo, $modo, $fuentesRecuperadas, $servicioActual);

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
            'servicio_sugerido' => $parseada['servicio_sugerido'],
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
     * @param array<int, string> $serviciosCatalogo
     * @param array<int, string> $categoriasCatalogo
     * @param array<int, array<string, mixed>> $fuentes
     */
    private function construirPrompt(
        string $consultaAnonimizada,
        ?string $servicio,
        ?string $categoria,
        array $serviciosCatalogo,
        array $categoriasCatalogo,
        string $modo,
        array $fuentes
    ): string {
        $listaServicios = ! empty($serviciosCatalogo)
            ? implode(', ', $serviciosCatalogo)
            : 'Cuentas y Accesos, Correo Institucional, Redes y Conectividad, Plataformas Académicas, Equipos e Impresoras';

        $listaCategorias = ! empty($categoriasCatalogo)
            ? implode(', ', $categoriasCatalogo)
            : 'Restablecimiento de contraseña, Alta o baja de permisos, Cuota de correo llena, Configuración en cliente o móvil, Sin acceso a Wi-Fi / eduroam, Lentitud o intermitencia de red, Acceso VPN y red de laboratorios, Error en Aula Virtual o Matrícula, Consulta funcional de Intranet, Impresoras en red y cola de impresión, Software académico y licencias, Falla de hardware o proyector en aula';

        $contextoMeta = "Servicio reportado: " . ($servicio ?: 'No especificado')
            . "\nCategoría actual: " . ($categoria ?: 'No especificada')
            . "\nServicios institucionales válidos: {$listaServicios}"
            . "\nCategorías institucionales válidas: {$listaCategorias}";

        $esquemaJson = <<<'JSON'
{
  "servicio_sugerido": "Nombre exacto de un servicio institucional válido",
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

    /**
     * Responde dudas de uso de la plataforma HelpDesk RAG en el mini-chat guía de TOTO.
     * IMPORTANTE: NO persiste en EvaluacionesIA para no alterar métricas del dashboard ni del experimento.
     *
     * @param array<int, array{emisor?:string,texto?:string}> $historial
     * @param array<int, array<string, mixed>> $articulosKb
     * @return array{respuesta:string,ruta_sugerida:?string,etiqueta_boton:?string,fuentes_citadas:array<int,string>,modelo_ia:string,latencia_ms:int}
     */
    public function responderGuiaWeb(
        string $mensaje,
        string $rol,
        string $vistaActual,
        array $historial = [],
        array $articulosKb = []
    ): array {
        $apiKey = $this->obtenerApiKeyValidada();
        $modelo = $this->obtenerModeloConfigurado();

        $rolesValidos = ['Invitado', 'Solicitante', 'Tecnico', 'Supervisor', 'Administrador'];
        $rolSeguro = in_array($rol, $rolesValidos, true) ? $rol : 'Invitado';
        $esInterno = in_array($rolSeguro, ['Tecnico', 'Supervisor', 'Administrador'], true);

        $mensajeAnon = $this->anonimizador->anonimizar(trim($mensaje));
        $vistaLimpia = trim($vistaActual) !== '' ? trim($vistaActual) : 'inicio';

        $turnosRecientes = array_slice($historial, -4);
        $lineasHistorial = [];
        foreach ($turnosRecientes as $turno) {
            if (! is_array($turno)) {
                continue;
            }
            $emisor = strtolower(trim((string) ($turno['emisor'] ?? 'usuario'))) === 'toto' ? 'TOTO' : 'Usuario';
            $textoTurno = $this->anonimizador->anonimizar(trim((string) ($turno['texto'] ?? '')));
            if ($textoTurno !== '') {
                $lineasHistorial[] = "{$emisor}: " . mb_substr($textoTurno, 0, 280);
            }
        }
        $bloqueHistorial = ! empty($lineasHistorial)
            ? implode("\n", $lineasHistorial)
            : 'Sin mensajes previos.';

        // Seguridad estricta por rol: nunca exponer artículos internos ni funciones administrativas a Invitado/Solicitante
        $kbPermitida = $esInterno ? array_slice($articulosKb, 0, 2) : [];

        $prompt = $this->construirPromptGuiaWeb(
            $mensajeAnon,
            $rolSeguro,
            $vistaLimpia,
            $bloqueHistorial,
            $kbPermitida
        );

        $inicioNs = hrtime(true);
        $textoCrudo = $this->llamarGeminiApi($apiKey, $modelo, $prompt, 0.3, 450);
        $latenciaMs = max(1, (int) round((hrtime(true) - $inicioNs) / 1_000_000));

        $parseada = $this->parsearRespuestaGuiaWeb($textoCrudo, $esInterno, $kbPermitida);

        return [
            'respuesta' => $parseada['respuesta'],
            'ruta_sugerida' => $parseada['ruta_sugerida'],
            'etiqueta_boton' => $parseada['etiqueta_boton'],
            'fuentes_citadas' => $parseada['fuentes_citadas'],
            'modelo_ia' => $modelo,
            'latencia_ms' => $latenciaMs,
        ];
    }

    /**
     * @param array<int, array<string, mixed>> $kbPermitida
     */
    private function construirPromptGuiaWeb(
        string $mensajeAnon,
        string $rol,
        string $vistaActual,
        string $bloqueHistorial,
        array $kbPermitida
    ): string {
        $guiaPublica = <<<'TXT'
- Registrar un ticket: pulsar "Registrar Ticket" (2 pasos: Paso 1 nombre completo, correo institucional, servicio afectado y categoría; Paso 2 descripción del problema y evidencia opcional JPG/PNG/WEBP/PDF hasta 5 MB). Al enviar se genera un código único TCK-XXXX en pantalla de confirmación que conviene guardar.
- Consultar ticket: pulsar "Consultar Ticket", ingresar el código TCK-XXXX y el mismo correo institucional usado al registrar para ver estado actual, técnico asignado, solución aplicada e historial cronológico.
- Crear cuenta / Acceso: pulsar "Acceder" y elegir la pestaña "Crear Cuenta" (2 pasos; crea una cuenta con rol Solicitante para ver sus propios tickets en el panel).
- Bloqueo temporal de login: tras 5 intentos fallidos de contraseña el acceso se bloquea temporalmente con cuenta regresiva progresiva (30 s, 2 min o 5 min); solo debe esperar a que termine el contador o verificar sus credenciales.
TXT;

        $guiaRol = $guiaPublica;
        $rutasPermitidas = '"inicio", "ticket", "seguimiento", "login"';

        if ($rol === 'Solicitante') {
            $rutasPermitidas = '"inicio", "ticket", "seguimiento"';
        } elseif ($rol === 'Tecnico') {
            $guiaRol .= "\n- Panel Técnico (Atención y Resolución): solo ves los tickets asignados a tu cuenta. Haz clic en 'Atender →' en un ticket para ver su detalle, evidencias y bitácora.\n"
                . "- Comentarios de seguimiento: dentro del detalle del ticket puedes usar 'Agregar comentario de seguimiento (sin cerrar el ticket)' para registrar avances en el historial manteniendo el estado actual.\n"
                . "- Asistente RAG (TOTO) del ticket: en el panel derecho de Atención pulsa 'Consultar Asistente RAG (TOTO)' (opcionalmente con una consulta adicional). Luego registra tu veredicto humano inmutable ('Aceptar', 'Modificar' o 'Descartar') y usa 'Copiar a diagnóstico y solución' si deseas prellenar el formulario.\n"
                . "- Resolver ticket: pulsa 'Modificar / Registrar Solución', completa Diagnóstico Técnico y Solución Aplicada, cambia el estado a 'Resuelto' y guarda.\n"
                . "- Base de Conocimiento: disponible en el menú lateral en modo solo lectura para consultar manuales institucionales.";
            $rutasPermitidas = '"inicio", "ticket", "seguimiento", "panel_atencion", "panel_conocimiento"';
        } elseif ($rol === 'Supervisor') {
            $guiaRol .= "\n- Resumen y Bandeja de Tickets: en 'Resumen' ves los KPIs en vivo; en 'Bandeja' filtras tickets por estado/búsqueda.\n"
                . "- Triaje y Asignación: pulsa 'Asignar →' o 'Reasignar →' en un ticket; en tickets 'Registrado' puedes pulsar 'Sugerir con IA' para obtener sugerencia de servicio, categoría y prioridad antes de confirmar la asignación a un técnico activo.\n"
                . "- Cierre o Devolución: en tickets 'Resuelto' puedes pulsar 'Cerrar Ticket' (cierre definitivo con fecha de cierre) o 'Devolver' (regresa a 'En Atención' con observación obligatoria).\n"
                . "- Base de Conocimiento: puedes crear ('+ Nuevo Artículo'), editar (incrementa versión automáticamente) y activar/desactivar manuales.\n"
                . "- Auditoría y Experimento: en 'Auditoría' revisas historial de estados y trazas IA; en 'Experimento' ejecutas casos comparativos sin_rag vs. con_rag, calificas la rúbrica de fidelidad y exportas CSV.";
            $rutasPermitidas = '"inicio", "ticket", "seguimiento", "panel_bandeja", "panel_conocimiento", "panel_experimento"';
        } elseif ($rol === 'Administrador') {
            $guiaRol .= "\n- Supervisión y Atención completa: tienes acceso a Resumen, Bandeja (triaje IA, asignación, cierre y devolución), Atención Técnica (comentarios, Asistente RAG TOTO, veredicto inmutable y resolución), Base de Conocimiento (CRUD versionado), Auditoría y Experimento (50 casos + CSV).\n"
                . "- Usuarios y Roles: en el menú 'Usuarios' puedes crear cuentas ('+ Nuevo Usuario'), editar datos/rol ('Editar') y activar o desactivar cuentas sin borrado físico.\n"
                . "- Catálogos: en el menú 'Catálogos' puedes crear, editar y activar/desactivar Servicios TI, Categorías, Prioridades (con SLA y color) y Estados.";
            $rutasPermitidas = '"inicio", "ticket", "seguimiento", "panel_atencion", "panel_bandeja", "panel_conocimiento", "panel_experimento"';
        }

        $bloqueKb = '';
        if (! empty($kbPermitida)) {
            $docs = [];
            foreach ($kbPermitida as $art) {
                $resumen = mb_substr((string) ($art['contenido'] ?? ''), 0, 550);
                $docs[] = "[{$art['codigo']}] {$art['titulo']}\n{$resumen}";
            }
            $bloqueKb = "\n\nMANUALES DE APOYO (BASE DE CONOCIMIENTO INSTITUCIONAL, USO OPCIONAL PARA DUDAS TÉCNICAS):\n"
                . implode("\n---\n", $docs);
        }

        $reglaPrivacidad = in_array($rol, ['Invitado', 'Solicitante'], true)
            ? 'NUNCA reveles funciones internas de Supervisor, Técnico, Administrador, Experimento ni artículos internos de Base de Conocimiento. Deja `fuentes_citadas` siempre vacío [].'
            : 'Si utilizas información de los manuales de apoyo para responder una duda técnica, cita su código exacto (ej. "KB-05") en `fuentes_citadas`; si no los usaste, deja `fuentes_citadas` vacío [].';

        return "Eres TOTO, el mini-chat guía oficial de la plataforma universitaria HelpDesk RAG.\n"
            . "CONTEXTO DEL USUARIO ACTUAL:\n"
            . "- Rol real verificado en servidor: {$rol}\n"
            . "- Vista actual: {$vistaActual}\n\n"
            . "GUÍA REAL DE LA PLATAFORMA PARA ESTE ROL:\n{$guiaRol}{$bloqueKb}\n\n"
            . "REGLAS ESTRICTAS:\n"
            . "1. Responde EXCLUSIVAMENTE en español claro, cercano y conciso (máximo 4 a 5 líneas o una lista corta de pasos).\n"
            . "2. Usa únicamente nombres reales de botones y secciones mencionados arriba; NO inventes botones, pantallas ni permisos que no existan.\n"
            . "3. {$reglaPrivacidad}\n"
            . "4. Si el usuario pregunta algo completamente ajeno a HelpDesk RAG o al soporte TI universitario, redirígelo amablemente explicando cómo puedes orientarlo dentro de la plataforma.\n"
            . "5. Devuelve EXCLUSIVAMENTE JSON válido con este formato exacto:\n"
            . "{\n"
            . "  \"respuesta\": \"Texto claro y breve para el usuario\",\n"
            . "  \"ruta_sugerida\": null | {$rutasPermitidas},\n"
            . "  \"etiqueta_boton\": null | \"Texto corto del botón de acción (ej. Ir a Registrar Ticket)\",\n"
            . "  \"fuentes_citadas\": []\n"
            . "}\n\n"
            . "HISTORIAL RECIENTE:\n{$bloqueHistorial}\n\n"
            . "MENSAJE DEL USUARIO:\n{$mensajeAnon}";
    }

    /**
     * @param array<int, array<string, mixed>> $kbPermitida
     * @return array{respuesta:string,ruta_sugerida:?string,etiqueta_boton:?string,fuentes_citadas:array<int,string>}
     */
    private function parsearRespuestaGuiaWeb(string $textoCrudo, bool $esInterno, array $kbPermitida): array
    {
        $limpio = trim($textoCrudo);
        if (preg_match('/```(?:json)?\s*(\{.*\})\s*```/is', $limpio, $m)) {
            $limpio = trim($m[1]);
        }

        $decodificado = json_decode($limpio, true);
        if (! is_array($decodificado)) {
            Log::error('[HelpDesk RAG][TotoChat] JSON de respuesta inválido: ' . mb_substr($limpio, 0, 300));
            throw new RagServiceException(
                'TOTO recibió una respuesta con formato inesperado desde Gemini API. Intenta nuevamente.',
                502,
                'servidor'
            );
        }

        $respuesta = trim((string) ($decodificado['respuesta'] ?? ''));
        if ($respuesta === '') {
            throw new RagServiceException(
                'Gemini API devolvió una respuesta vacía para esta consulta. Intenta reformular tu pregunta.',
                502,
                'servidor'
            );
        }

        $rutasValidas = [
            'inicio',
            'ticket',
            'seguimiento',
            'login',
            'panel_atencion',
            'panel_bandeja',
            'panel_conocimiento',
            'panel_experimento',
        ];
        $rutaRaw = is_string($decodificado['ruta_sugerida'] ?? null)
            ? trim($decodificado['ruta_sugerida'])
            : '';
        $rutaSugerida = in_array($rutaRaw, $rutasValidas, true) ? $rutaRaw : null;

        $etiquetaRaw = is_string($decodificado['etiqueta_boton'] ?? null)
            ? trim($decodificado['etiqueta_boton'])
            : '';
        $etiquetaBoton = ($rutaSugerida !== null && $etiquetaRaw !== '')
            ? mb_substr($etiquetaRaw, 0, 60)
            : null;

        $fuentesCitadas = [];
        if ($esInterno && ! empty($kbPermitida) && is_array($decodificado['fuentes_citadas'] ?? null)) {
            $codigosValidos = array_column($kbPermitida, 'codigo');
            foreach ($decodificado['fuentes_citadas'] as $f) {
                if (preg_match('/\b(KB-\d+)\b/i', trim((string) $f), $mf)) {
                    $cod = strtoupper($mf[1]);
                    if (in_array($cod, $codigosValidos, true)) {
                        $fuentesCitadas[] = $cod;
                    }
                }
            }
            $fuentesCitadas = array_values(array_unique($fuentesCitadas));
        }

        return [
            'respuesta' => $respuesta,
            'ruta_sugerida' => $rutaSugerida,
            'etiqueta_boton' => $etiquetaBoton,
            'fuentes_citadas' => $fuentesCitadas,
        ];
    }

    private function llamarGeminiApi(
        string $apiKey,
        string $modelo,
        string $prompt,
        float $temperature = 0.2,
        int $maxOutputTokens = 1024
    ): string {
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
                'temperature' => $temperature,
                'maxOutputTokens' => $maxOutputTokens,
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
     * @return array{servicio_sugerido:string,categoria_sugerida:string,prioridad_sugerida:string,posible_causa:string,pasos_solucion:array<int,string>,fuentes_citadas:array<int,string>}
     */
    private function parsearRespuestaJson(
        string $textoCrudo,
        string $modo,
        array $fuentesRecuperadas,
        ?string $servicioFallback = null
    ): array {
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

        $servicioSugerido = trim((string) ($decodificado['servicio_sugerido'] ?? ''));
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

        $servicioFinal = $servicioSugerido !== ''
            ? $servicioSugerido
            : (trim((string) $servicioFallback) !== '' ? trim((string) $servicioFallback) : 'Sin clasificar');

        return [
            'servicio_sugerido' => $servicioFinal,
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
