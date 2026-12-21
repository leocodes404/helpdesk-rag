<?php

namespace App\Http\Controllers;

use App\Exceptions\RagServiceException;
use App\Models\CasoExperimento;
use App\Models\EvaluacionIa;
use App\Services\Ia\ExperimentoRagService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Validator;
use Symfony\Component\HttpFoundation\StreamedResponse;
use Throwable;

class ExperimentoController extends Controller
{
    public function ejecutar(
        Request $request,
        CasoExperimento $caso,
        ExperimentoRagService $experimento
    ): JsonResponse {
        $modo = strtolower(trim((string) $request->input('modo', 'ambos')));
        if (! in_array($modo, ['ambos', 'sin_rag', 'con_rag'], true)) {
            return response()->json([
                'ok' => false,
                'exito' => false,
                'codigo' => 422,
                'error_tipo' => 'validacion',
                'mensaje' => 'Modo de ejecución inválido. Usa: ambos, sin_rag o con_rag.',
            ], 422);
        }

        $modos = $modo === 'ambos' ? ['sin_rag', 'con_rag'] : [$modo];
        $evaluacionesResp = [];
        $actorId = (int) $request->user()->id;

        try {
            foreach ($modos as $m) {
                $ev = $experimento->ejecutarCaso($caso, $m, $actorId);
                $evaluacionesResp[$m] = self::formatearEvaluacion($ev);
            }

            return response()->json([
                'ok' => true,
                'exito' => true,
                'codigo' => 200,
                'caso_id' => (int) $caso->id,
                'codigo_caso' => (string) $caso->codigo_caso,
                'evaluaciones' => $evaluacionesResp,
                'metricas' => $experimento->calcularMetricasComparativas(),
            ], 200);
        } catch (RagServiceException $e) {
            return response()->json([
                'ok' => false,
                'exito' => false,
                'codigo' => $e->getHttpStatus(),
                'error_tipo' => $e->getErrorTipo(),
                'mensaje' => $e->getMessage(),
                'evaluaciones_parciales' => $evaluacionesResp,
            ], $e->getHttpStatus());
        } catch (Throwable $e) {
            Log::error('[HelpDesk RAG][ExperimentoController::ejecutar] ' . $e->getMessage(), ['exception' => $e]);

            return response()->json([
                'ok' => false,
                'exito' => false,
                'codigo' => 502,
                'error_tipo' => 'servidor',
                'mensaje' => 'Ocurrió un error interno al ejecutar el caso experimental.',
            ], 502);
        }
    }

    public function calificar(
        Request $request,
        EvaluacionIa $evaluacion,
        ExperimentoRagService $experimento
    ): JsonResponse {
        if ($evaluacion->id_caso_experimento === null) {
            return response()->json([
                'ok' => false,
                'exito' => false,
                'codigo' => 422,
                'error_tipo' => 'validacion',
                'mensaje' => 'Solo se pueden calificar con rúbrica evaluaciones pertenecientes al módulo experimental.',
            ], 422);
        }

        $validator = Validator::make($request->all(), [
            'cumple_manual' => ['required', 'boolean'],
            'sin_alucinacion' => ['required', 'boolean'],
            'resuelve_caso' => ['required', 'boolean'],
            'decision_tecnico' => ['required', 'in:aceptada,modificada,descartada'],
            'comentario_evaluador' => ['nullable', 'string', 'max:1000'],
        ], [
            'decision_tecnico.in' => 'El veredicto debe ser aceptada, modificada o descartada.',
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

        $cumpleManual = $request->boolean('cumple_manual');
        $sinAlucinacion = $request->boolean('sin_alucinacion');
        $resuelveCaso = $request->boolean('resuelve_caso');
        $esFiel = $cumpleManual && $sinAlucinacion && $resuelveCaso;
        $comentario = trim((string) $request->input('comentario_evaluador', ''));

        $evaluacion->cumple_manual = $cumpleManual;
        $evaluacion->sin_alucinacion = $sinAlucinacion;
        $evaluacion->resuelve_caso = $resuelveCaso;
        $evaluacion->es_fiel = $esFiel;
        $evaluacion->decision_tecnico = (string) $request->input('decision_tecnico');
        $evaluacion->comentario_evaluador = $comentario !== '' ? $comentario : null;
        $evaluacion->save();

        return response()->json([
            'ok' => true,
            'exito' => true,
            'codigo' => 200,
            'evaluacion' => self::formatearEvaluacion($evaluacion),
            'metricas' => $experimento->calcularMetricasComparativas(),
            'mensaje' => 'Calificación de rúbrica guardada correctamente.',
        ], 200);
    }

    public function exportarCsv(ExperimentoRagService $experimento): StreamedResponse
    {
        $casos = CasoExperimento::query()
            ->with(['servicioEsperado', 'categoriaEsperada', 'prioridadEsperada', 'articuloEsperado'])
            ->activos()
            ->orderBy('codigo_caso')
            ->get();

        $ultimas = $experimento->ultimasEvaluacionesPorCaso();

        $headers = [
            'Content-Type' => 'text/csv; charset=UTF-8',
            'Content-Disposition' => 'attachment; filename="resultados_experimento_helpdesk_rag.csv"',
            'X-Content-Type-Options' => 'nosniff',
        ];

        return response()->stream(function () use ($casos, $ultimas): void {
            $out = fopen('php://output', 'w');
            if ($out === false) {
                return;
            }

            // BOM UTF-8 para compatibilidad directa con Microsoft Excel
            fwrite($out, "\xEF\xBB\xBF");

            fputcsv($out, [
                'codigo_caso',
                'servicio_esperado',
                'categoria_esperada',
                'prioridad_esperada',
                'articulo_esperado',
                'modo_evaluacion',
                'categoria_sugerida',
                'prioridad_sugerida',
                'clasificacion_correcta',
                'fuentes_citadas',
                'latencia_ms',
                'cumple_manual',
                'sin_alucinacion',
                'resuelve_caso',
                'es_fiel',
                'decision_tecnico',
                'modelo_ia',
                'fecha',
            ]);

            foreach ($casos as $caso) {
                $artEsperado = $caso->articuloEsperado
                    ? sprintf('KB-%02d', (int) $caso->articuloEsperado->id)
                    : '';

                foreach (['sin_rag', 'con_rag'] as $modo) {
                    /** @var EvaluacionIa|null $ev */
                    $ev = $ultimas->get($caso->id . '|' . $modo);
                    if (! $ev) {
                        continue;
                    }

                    $resp = json_decode((string) $ev->respuesta_generada, true);
                    $citadas = is_array($resp['fuentes_citadas'] ?? null)
                        ? implode('; ', $resp['fuentes_citadas'])
                        : '';

                    fputcsv($out, [
                        $caso->codigo_caso,
                        $caso->servicioEsperado?->nombre ?? '',
                        $caso->categoriaEsperada?->nombre ?? '',
                        $caso->prioridadEsperada?->nivel ?? '',
                        $artEsperado,
                        $ev->modo_evaluacion,
                        $ev->categoria_sugerida ?? '',
                        $ev->prioridad_sugerida ?? '',
                        $ev->clasificacion_correcta === null ? '' : ($ev->clasificacion_correcta ? '1' : '0'),
                        $citadas,
                        (int) $ev->latencia_ms,
                        $ev->cumple_manual === null ? '' : ($ev->cumple_manual ? '1' : '0'),
                        $ev->sin_alucinacion === null ? '' : ($ev->sin_alucinacion ? '1' : '0'),
                        $ev->resuelve_caso === null ? '' : ($ev->resuelve_caso ? '1' : '0'),
                        $ev->es_fiel === null ? '' : ($ev->es_fiel ? '1' : '0'),
                        $ev->decision_tecnico,
                        $ev->modelo_ia,
                        $ev->horaCreacion?->format('Y-m-d H:i:s') ?? '',
                    ]);
                }
            }

            fclose($out);
        }, 200, $headers);
    }

    /**
     * @return array<string, mixed>
     */
    public static function formatearEvaluacion(EvaluacionIa $ev): array
    {
        $resp = json_decode((string) $ev->respuesta_generada, true);

        return [
            'id' => (int) $ev->id,
            'id_caso_experimento' => (int) $ev->id_caso_experimento,
            'modo_evaluacion' => (string) $ev->modo_evaluacion,
            'servicio_sugerido' => is_array($resp) ? (string) ($resp['servicio_sugerido'] ?? '') : '',
            'categoria_sugerida' => (string) ($ev->categoria_sugerida ?? ''),
            'prioridad_sugerida' => (string) ($ev->prioridad_sugerida ?? ''),
            'clasificacion_correcta' => $ev->clasificacion_correcta,
            'posible_causa' => is_array($resp) ? (string) ($resp['posible_causa'] ?? '') : '',
            'pasos_solucion' => is_array($resp['pasos_solucion'] ?? null) ? $resp['pasos_solucion'] : [],
            'fuentes_citadas' => is_array($resp['fuentes_citadas'] ?? null) ? $resp['fuentes_citadas'] : [],
            'fuentes_recuperadas' => is_array($ev->fuentes_recuperadas_json) ? $ev->fuentes_recuperadas_json : [],
            'modelo_ia' => (string) $ev->modelo_ia,
            'latencia_ms' => (int) $ev->latencia_ms,
            'decision_tecnico' => (string) $ev->decision_tecnico,
            'cumple_manual' => $ev->cumple_manual,
            'sin_alucinacion' => $ev->sin_alucinacion,
            'resuelve_caso' => $ev->resuelve_caso,
            'es_fiel' => $ev->es_fiel,
            'comentario_evaluador' => (string) ($ev->comentario_evaluador ?? ''),
            'fecha' => $ev->horaCreacion?->format('Y-m-d H:i') ?? '',
        ];
    }
}
