<?php

namespace App\Http\Controllers;

use App\Exceptions\RagServiceException;
use App\Models\Categoria;
use App\Models\Estado;
use App\Models\EvaluacionIa;
use App\Models\Prioridad;
use App\Models\Servicio;
use App\Models\Ticket;
use App\Services\Ia\GeminiRagService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Validator;
use Throwable;

class IaController extends Controller
{
    public function recomendar(Request $request, GeminiRagService $ragService): JsonResponse
    {
        $validator = Validator::make($request->all(), [
            'ticket_id' => ['required', 'integer', 'exists:Tickets,id'],
            'consulta_adicional' => ['nullable', 'string', 'max:500'],
        ], [
            'ticket_id.required' => 'Selecciona un ticket válido antes de consultar al Asistente RAG.',
            'ticket_id.exists' => 'El ticket indicado no existe.',
            'consulta_adicional.max' => 'La consulta adicional no debe superar los 500 caracteres.',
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

        $actor = $request->user();
        $ticket = Ticket::find((int) $request->input('ticket_id'));

        if (! $ticket) {
            return response()->json([
                'ok' => false,
                'exito' => false,
                'codigo' => 404,
                'error_tipo' => 'http',
                'mensaje' => 'El ticket indicado no existe.',
            ], 404);
        }

        // Técnico solo puede consultar el Asistente RAG en tickets asignados a su cuenta
        if ($actor->esTecnico() && ! $actor->esAdmin()) {
            if ((int) $ticket->id_tecnico_asignado !== (int) $actor->id) {
                return response()->json([
                    'ok' => false,
                    'exito' => false,
                    'codigo' => 403,
                    'error_tipo' => '403',
                    'mensaje' => 'Solo puedes consultar el Asistente RAG para tickets asignados a tu cuenta.',
                ], 403);
            }
        }

        $consultaAdicional = trim((string) $request->input('consulta_adicional', ''));

        try {
            $resultado = $ragService->evaluarTicket($ticket, (int) $actor->id, 'con_rag', $consultaAdicional);

            return response()->json([
                'ok' => true,
                'exito' => true,
                'codigo' => 200,
                'data' => $resultado,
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
            Log::error('[HelpDesk RAG][IaController::recomendar] ' . $e->getMessage(), ['exception' => $e]);

            return response()->json([
                'ok' => false,
                'exito' => false,
                'codigo' => 502,
                'error_tipo' => 'servidor',
                'mensaje' => 'Ocurrió un error interno al procesar la consulta con el Asistente IA.',
            ], 502);
        }
    }

    public function registrarDecision(Request $request, EvaluacionIa $evaluacion): JsonResponse
    {
        $decision = strtolower(trim((string) $request->input('decision', '')));

        $validator = Validator::make(['decision' => $decision], [
            'decision' => ['required', 'in:aceptada,modificada,descartada'],
        ], [
            'decision.in' => 'Decisión inválida. Valores permitidos: aceptada, modificada o descartada.',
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

        $actor = $request->user();
        $ticket = $evaluacion->ticket;

        if ($actor->esTecnico() && ! $actor->esAdmin()) {
            $esAutor = (int) $evaluacion->id_usuario_tecnico === (int) $actor->id;
            $esAsignado = $ticket && ((int) $ticket->id_tecnico_asignado === (int) $actor->id);
            if (! $esAutor && ! $esAsignado) {
                return response()->json([
                    'ok' => false,
                    'exito' => false,
                    'codigo' => 403,
                    'error_tipo' => '403',
                    'mensaje' => 'No tienes permisos para registrar veredicto sobre evaluaciones de otros técnicos.',
                ], 403);
            }
        }

        // Inmutabilidad (CU-13): una vez emitida la decisión humana no puede sobreescribirse
        if ($evaluacion->decision_tecnico !== 'pendiente') {
            return response()->json([
                'ok' => false,
                'exito' => false,
                'codigo' => 409,
                'error_tipo' => 'validacion',
                'mensaje' => 'El veredicto humano sobre esta evaluación ya fue registrado y es inmutable.',
                'decision_actual' => $evaluacion->decision_tecnico,
            ], 409);
        }

        $evaluacion->decision_tecnico = $decision;
        $evaluacion->save();

        return response()->json([
            'ok' => true,
            'exito' => true,
            'codigo' => 200,
            'evaluacion_id' => (int) $evaluacion->id,
            'decision' => $decision,
            'mensaje' => 'Veredicto humano registrado de forma inmutable en EvaluacionesIA.',
        ], 200);
    }

    public function clasificar(Request $request, GeminiRagService $ragService): JsonResponse
    {
        $validator = Validator::make($request->all(), [
            'ticket_id' => ['required', 'integer', 'exists:Tickets,id'],
        ], [
            'ticket_id.required' => 'Selecciona un ticket válido para solicitar clasificación asistida.',
            'ticket_id.exists' => 'El ticket indicado no existe.',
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

        $ticket = Ticket::find((int) $request->input('ticket_id'));
        if (! $ticket) {
            return response()->json([
                'ok' => false,
                'exito' => false,
                'codigo' => 404,
                'error_tipo' => 'http',
                'mensaje' => 'El ticket indicado no existe.',
            ], 404);
        }

        if ((int) $ticket->id_estado !== Estado::REGISTRADO) {
            return response()->json([
                'ok' => false,
                'exito' => false,
                'codigo' => 422,
                'error_tipo' => 'validacion',
                'mensaje' => 'La clasificación asistida de triaje aplica únicamente a tickets en estado Registrado.',
            ], 422);
        }

        try {
            $resultado = $ragService->evaluarTicket(
                $ticket,
                (int) $request->user()->id,
                'con_rag',
                'Triaje inicial: sugiere el servicio TI, la categoría institucional, nivel de prioridad SLA y posible causa técnica.'
            );

            // Resolver IDs de catálogo sugeridos para preselección opcional por el supervisor
            $servicioMatch = Servicio::whereRaw('LOWER(nombre) = ?', [mb_strtolower((string) ($resultado['servicio_sugerido'] ?? ''))])
                ->value('id');
            $prioridadMatch = Prioridad::whereRaw('LOWER(nivel) = ?', [mb_strtolower($resultado['prioridad_sugerida'])])
                ->value('id');
            $categoriaMatch = Categoria::whereRaw('LOWER(nombre) = ?', [mb_strtolower($resultado['categoria_sugerida'])])
                ->value('id');

            $resultado['id_servicio_sugerido'] = $servicioMatch ? (int) $servicioMatch : null;
            $resultado['id_prioridad_sugerida'] = $prioridadMatch ? (int) $prioridadMatch : null;
            $resultado['id_categoria_sugerida'] = $categoriaMatch ? (int) $categoriaMatch : null;

            return response()->json([
                'ok' => true,
                'exito' => true,
                'codigo' => 200,
                'data' => $resultado,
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
            Log::error('[HelpDesk RAG][IaController::clasificar] ' . $e->getMessage(), ['exception' => $e]);

            return response()->json([
                'ok' => false,
                'exito' => false,
                'codigo' => 502,
                'error_tipo' => 'servidor',
                'mensaje' => 'Ocurrió un error interno al generar la sugerencia de triaje.',
            ], 502);
        }
    }
}
