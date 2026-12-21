<?php

namespace App\Http\Controllers;

use App\Exceptions\RagServiceException;
use App\Models\Usuario;
use App\Services\Ia\GeminiRagService;
use App\Services\Ia\RecuperadorConocimientoService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\Validator;
use Throwable;

class TotoChatController extends Controller
{
    private const MAX_MENSAJES_POR_MINUTO = 10;

    public function chat(
        Request $request,
        GeminiRagService $ragService,
        RecuperadorConocimientoService $recuperador
    ): JsonResponse {
        /** @var Usuario|null $usuario */
        $usuario = $request->user();

        // Rate limit estricto: máximo 10 mensajes por minuto por usuario autenticado o IP
        $rateKey = $usuario
            ? 'toto-chat:user:' . $usuario->id
            : 'toto-chat:ip:' . $request->ip();

        if (RateLimiter::tooManyAttempts($rateKey, self::MAX_MENSAJES_POR_MINUTO)) {
            $segundos = max(1, RateLimiter::availableIn($rateKey));

            return response()->json([
                'ok' => false,
                'exito' => false,
                'codigo' => 429,
                'error_tipo' => 'validacion',
                'segundos_restantes' => $segundos,
                'mensaje' => "Has enviado demasiadas consultas seguidas a TOTO. Espera {$segundos} segundos para continuar.",
            ], 429);
        }

        $validator = Validator::make($request->all(), [
            'mensaje' => ['required', 'string', 'min:2', 'max:400'],
            'vista' => ['nullable', 'string', 'max:60'],
            'historial' => ['nullable', 'array', 'max:6'],
            'historial.*.emisor' => ['sometimes', 'string', 'in:usuario,toto'],
            'historial.*.texto' => ['sometimes', 'string', 'max:500'],
        ], [
            'mensaje.required' => 'Escribe una pregunta para que TOTO pueda orientarte.',
            'mensaje.min' => 'Escribe al menos 2 caracteres en tu consulta.',
            'mensaje.max' => 'Tu consulta no debe superar los 400 caracteres.',
            'historial.max' => 'El historial enviado excede el límite permitido.',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'ok' => false,
                'exito' => false,
                'codigo' => 422,
                'error_tipo' => 'validacion',
                'mensaje' => $validator->errors()->first(),
            ], 422);
        }

        RateLimiter::hit($rateKey, 60);

        $datos = $validator->validated();
        $mensaje = trim((string) $datos['mensaje']);
        $vista = trim((string) ($datos['vista'] ?? 'inicio'));
        $historial = is_array($datos['historial'] ?? null) ? $datos['historial'] : [];

        // Determinar rol real exclusivamente en servidor (nunca confiar en el cliente)
        $rol = $this->resolverRolReal($usuario);

        // Solo roles internos pueden recibir apoyo opcional de hasta 2 artículos vigentes de BaseConocimiento
        $articulosKb = [];
        if (in_array($rol, ['Tecnico', 'Supervisor', 'Administrador'], true)) {
            $articulosKb = $recuperador->recuperar($mensaje, null, 2);
        }

        try {
            $resultado = $ragService->responderGuiaWeb(
                $mensaje,
                $rol,
                $vista,
                $historial,
                $articulosKb
            );

            $accion = $this->resolverAccionPermitida(
                $resultado['ruta_sugerida'],
                $resultado['etiqueta_boton'],
                $rol
            );

            return response()->json([
                'ok' => true,
                'exito' => true,
                'codigo' => 200,
                'respuesta' => $resultado['respuesta'],
                'accion' => $accion,
                'fuentes_citadas' => $resultado['fuentes_citadas'],
                'modelo_ia' => $resultado['modelo_ia'],
                'latencia_ms' => $resultado['latencia_ms'],
            ], 200);
        } catch (RagServiceException $e) {
            return response()->json([
                'ok' => false,
                'exito' => false,
                'codigo' => $e->getHttpStatus(),
                'error_tipo' => $e->getErrorTipo(),
                'mensaje' => $e->getMessage(),
            ], $e->getHttpStatus());
        } catch (Throwable $e) {
            Log::error('[HelpDesk RAG][TotoChatController::chat] ' . $e->getMessage(), ['exception' => $e]);

            return response()->json([
                'ok' => false,
                'exito' => false,
                'codigo' => 502,
                'error_tipo' => 'servidor',
                'mensaje' => 'TOTO no pudo conectarse con el servicio de IA en este momento. Intenta nuevamente en unos segundos.',
            ], 502);
        }
    }

    private function resolverRolReal(?Usuario $usuario): string
    {
        if (! $usuario || $usuario->estado !== 'Activo') {
            return 'Invitado';
        }

        if ($usuario->esAdmin()) {
            return 'Administrador';
        }
        if ($usuario->esSupervisor()) {
            return 'Supervisor';
        }
        if ($usuario->esTecnico()) {
            return 'Tecnico';
        }

        return 'Solicitante';
    }

    /**
     * Convierte la clave de ruta sugerida por Gemini en una URL real respetando estrictamente RBAC.
     *
     * @return array{url:string,texto:string,modulo:?string}|null
     */
    private function resolverAccionPermitida(?string $rutaSugerida, ?string $etiquetaPersonalizada, string $rol): ?array
    {
        if ($rutaSugerida === null) {
            return null;
        }

        $mapa = [
            'inicio' => [
                'url' => route('inicio'),
                'texto' => 'Ir al inicio',
                'modulo' => null,
                'roles' => ['Invitado', 'Solicitante', 'Tecnico', 'Supervisor', 'Administrador'],
            ],
            'ticket' => [
                'url' => route('ticket.create'),
                'texto' => 'Registrar Ticket',
                'modulo' => null,
                'roles' => ['Invitado', 'Solicitante', 'Tecnico', 'Supervisor', 'Administrador'],
            ],
            'seguimiento' => [
                'url' => route('ticket.seguimiento'),
                'texto' => 'Consultar Ticket',
                'modulo' => null,
                'roles' => ['Invitado', 'Solicitante', 'Tecnico', 'Supervisor', 'Administrador'],
            ],
            'login' => [
                'url' => route('login'),
                'texto' => 'Iniciar Sesión',
                'modulo' => null,
                'roles' => ['Invitado'],
            ],
            'panel_atencion' => [
                'url' => route('panel') . '#modulo-tecnico',
                'texto' => 'Ir a Atención de Tickets',
                'modulo' => 'modulo-tecnico',
                'roles' => ['Tecnico', 'Administrador'],
            ],
            'panel_bandeja' => [
                'url' => route('panel') . '#modulo-supervisor',
                'texto' => 'Ir a Bandeja de Tickets',
                'modulo' => 'modulo-supervisor',
                'roles' => ['Supervisor', 'Administrador'],
            ],
            'panel_conocimiento' => [
                'url' => route('panel') . '#modulo-conocimiento',
                'texto' => 'Abrir Base de Conocimiento',
                'modulo' => 'modulo-conocimiento',
                'roles' => ['Tecnico', 'Supervisor', 'Administrador'],
            ],
            'panel_experimento' => [
                'url' => route('panel') . '#modulo-experimento',
                'texto' => 'Ir al Módulo Experimento',
                'modulo' => 'modulo-experimento',
                'roles' => ['Supervisor', 'Administrador'],
            ],
        ];

        $destino = $mapa[$rutaSugerida] ?? null;
        if (! $destino || ! in_array($rol, $destino['roles'], true)) {
            return null;
        }

        return [
            'url' => $destino['url'],
            'texto' => $etiquetaPersonalizada ?: $destino['texto'],
            'modulo' => $destino['modulo'],
        ];
    }
}
