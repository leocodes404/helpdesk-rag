<?php

namespace App\Services\Ia;

use App\Models\CasoExperimento;
use App\Models\EvaluacionIa;
use Illuminate\Support\Collection;

class ExperimentoRagService
{
    public function __construct(
        private readonly GeminiRagService $ragService
    ) {}

    /**
     * Ejecuta un caso sintético en modo `sin_rag` o `con_rag` reutilizando GeminiRagService
     * y evalúa automáticamente la exactitud de clasificación (categoría + prioridad).
     */
    public function ejecutarCaso(
        CasoExperimento $caso,
        string $modo,
        ?int $idUsuarioEvaluador = null
    ): EvaluacionIa {
        $caso->loadMissing(['servicioEsperado', 'categoriaEsperada', 'prioridadEsperada', 'articuloEsperado']);
        $modoSeguro = $modo === 'sin_rag' ? 'sin_rag' : 'con_rag';

        $resultado = $this->ragService->evaluar([
            'titulo' => (string) $caso->titulo,
            'descripcion' => (string) $caso->descripcion,
            'servicio' => $caso->servicioEsperado?->nombre,
            'categoria' => null,
            'id_categoria' => (int) $caso->id_categoria_esperada,
            'nombre_solicitante' => null,
            'consulta_adicional' => '',
            'modo' => $modoSeguro,
            'id_ticket' => null,
            'id_caso_experimento' => (int) $caso->id,
            'id_usuario_tecnico' => $idUsuarioEvaluador,
        ]);

        $evaluacion = EvaluacionIa::findOrFail((int) $resultado['evaluacion_id']);

        $aciertoCat = $this->coincideTexto(
            (string) $evaluacion->categoria_sugerida,
            (string) ($caso->categoriaEsperada?->nombre ?? '')
        );
        $aciertoPrio = $this->coincideTexto(
            (string) $evaluacion->prioridad_sugerida,
            (string) ($caso->prioridadEsperada?->nivel ?? '')
        );

        $evaluacion->clasificacion_correcta = ($aciertoCat && $aciertoPrio);
        $evaluacion->save();

        return $evaluacion->fresh(['casoExperimento.servicioEsperado', 'casoExperimento.categoriaEsperada', 'casoExperimento.prioridadEsperada', 'casoExperimento.articuloEsperado']);
    }

    /**
     * Devuelve la última evaluación registrada por cada par (id_caso_experimento, modo_evaluacion)
     * para evitar doble conteo si un caso se re-ejecuta.
     *
     * @return Collection<string, EvaluacionIa>
     */
    public function ultimasEvaluacionesPorCaso(): Collection
    {
        $todas = EvaluacionIa::query()
            ->whereNotNull('id_caso_experimento')
            ->orderByDesc('id')
            ->get();

        $mapa = collect();
        foreach ($todas as $ev) {
            $clave = $ev->id_caso_experimento . '|' . $ev->modo_evaluacion;
            if (! $mapa->has($clave)) {
                $mapa->put($clave, $ev);
            }
        }

        return $mapa;
    }

    /**
     * Calcula métricas comparativas completas entre `sin_rag` y `con_rag`
     * incluyendo desglose por servicio.
     *
     * @return array<string, mixed>
     */
    public function calcularMetricasComparativas(): array
    {
        $casos = CasoExperimento::query()
            ->with(['servicioEsperado', 'categoriaEsperada', 'prioridadEsperada'])
            ->activos()
            ->orderBy('codigo_caso')
            ->get()
            ->keyBy('id');

        $totalCasos = $casos->count();
        $ultimas = $this->ultimasEvaluacionesPorCaso();

        $resumenModos = [
            'sin_rag' => $this->calcularResumenModo($ultimas->where('modo_evaluacion', 'sin_rag'), $casos, $totalCasos),
            'con_rag' => $this->calcularResumenModo($ultimas->where('modo_evaluacion', 'con_rag'), $casos, $totalCasos),
        ];

        // Desglose comparativo por servicio
        $porServicio = [];
        $gruposServicio = $casos->groupBy('id_servicio_esperado');

        foreach ($gruposServicio as $idServicio => $casosServicio) {
            $primerCaso = $casosServicio->first();
            $idsGrupo = $casosServicio->pluck('id')->all();

            $evSin = $ultimas->filter(fn (EvaluacionIa $e) => $e->modo_evaluacion === 'sin_rag' && in_array((int) $e->id_caso_experimento, $idsGrupo, true));
            $evCon = $ultimas->filter(fn (EvaluacionIa $e) => $e->modo_evaluacion === 'con_rag' && in_array((int) $e->id_caso_experimento, $idsGrupo, true));

            $mSin = $this->calcularResumenModo($evSin, $casos, $casosServicio->count());
            $mCon = $this->calcularResumenModo($evCon, $casos, $casosServicio->count());

            $porServicio[] = [
                'id_servicio' => (int) $idServicio,
                'servicio' => (string) ($primerCaso?->servicioEsperado?->nombre ?? 'Sin servicio'),
                'total_casos' => $casosServicio->count(),
                'sin_rag' => $mSin,
                'con_rag' => $mCon,
            ];
        }

        // Progreso general (cuántos casos ya tienen ambos modos ejecutados y calificados)
        $casosAmbosEjecutados = 0;
        $casosAmbosCalificados = 0;
        foreach ($casos as $caso) {
            $evS = $ultimas->get($caso->id . '|sin_rag');
            $evC = $ultimas->get($caso->id . '|con_rag');
            if ($evS && $evC) {
                $casosAmbosEjecutados++;
                if ($evS->es_fiel !== null && $evC->es_fiel !== null) {
                    $casosAmbosCalificados++;
                }
            }
        }

        return [
            'total_casos' => $totalCasos,
            'casos_ambos_ejecutados' => $casosAmbosEjecutados,
            'casos_ambos_calificados' => $casosAmbosCalificados,
            'sin_rag' => $resumenModos['sin_rag'],
            'con_rag' => $resumenModos['con_rag'],
            'por_servicio' => $porServicio,
        ];
    }

    /**
     * @param Collection<int|string, EvaluacionIa> $evaluaciones
     * @param Collection<int, CasoExperimento> $casosMapa
     * @return array<string, mixed>
     */
    private function calcularResumenModo(Collection $evaluaciones, Collection $casosMapa, int $totalCasos): array
    {
        $ejecutados = $evaluaciones->count();
        $calificados = 0;
        $fieles = 0;
        $aciertosGlobal = 0;
        $aciertosCategoria = 0;
        $aciertosPrioridad = 0;

        $decisiones = [
            'aceptada' => 0,
            'modificada' => 0,
            'descartada' => 0,
            'pendiente' => 0,
        ];

        $latencias = [];

        foreach ($evaluaciones as $ev) {
            $caso = $casosMapa->get((int) $ev->id_caso_experimento);
            $catOk = $caso && $this->coincideTexto(
                (string) $ev->categoria_sugerida,
                (string) ($caso->categoriaEsperada?->nombre ?? '')
            );
            $prioOk = $caso && $this->coincideTexto(
                (string) $ev->prioridad_sugerida,
                (string) ($caso->prioridadEsperada?->nivel ?? '')
            );

            if ($catOk) {
                $aciertosCategoria++;
            }
            if ($prioOk) {
                $aciertosPrioridad++;
            }
            if ($ev->clasificacion_correcta === true || ($ev->clasificacion_correcta === null && $catOk && $prioOk)) {
                $aciertosGlobal++;
            }

            if ($ev->es_fiel !== null) {
                $calificados++;
                if ($ev->es_fiel) {
                    $fieles++;
                }
            }

            $dec = (string) $ev->decision_tecnico;
            if (array_key_exists($dec, $decisiones)) {
                $decisiones[$dec]++;
            }

            $latencias[] = (int) $ev->latencia_ms;
        }

        $exactitudGlobal = $ejecutados > 0 ? round(($aciertosGlobal / $ejecutados) * 100, 1) : null;
        $exactitudCat = $ejecutados > 0 ? round(($aciertosCategoria / $ejecutados) * 100, 1) : null;
        $exactitudPrio = $ejecutados > 0 ? round(($aciertosPrioridad / $ejecutados) * 100, 1) : null;

        $fidelidadPct = $calificados > 0 ? round(($fieles / $calificados) * 100, 1) : null;
        $alucinacionPct = $fidelidadPct !== null ? round(100 - $fidelidadPct, 1) : null;

        $decididas = $decisiones['aceptada'] + $decisiones['modificada'] + $decisiones['descartada'];
        $tasaAceptacion = $decididas > 0
            ? round((($decisiones['aceptada'] + $decisiones['modificada']) / $decididas) * 100, 1)
            : null;

        return [
            'total_casos' => $totalCasos,
            'ejecutados' => $ejecutados,
            'calificados' => $calificados,
            'exactitud_global_pct' => $exactitudGlobal,
            'exactitud_categoria_pct' => $exactitudCat,
            'exactitud_prioridad_pct' => $exactitudPrio,
            'fidelidad_pct' => $fidelidadPct,
            'alucinacion_pct' => $alucinacionPct,
            'tasa_aceptacion_pct' => $tasaAceptacion,
            'decisiones' => $decisiones,
            'latencia' => $this->calcularEstadisticasLatencia($latencias),
        ];
    }

    /**
     * @param array<int, int> $latencias
     * @return array{promedio:int,mediana:int,min:int,max:int}
     */
    private function calcularEstadisticasLatencia(array $latencias): array
    {
        if (empty($latencias)) {
            return ['promedio' => 0, 'mediana' => 0, 'min' => 0, 'max' => 0];
        }

        sort($latencias);
        $n = count($latencias);
        $mitad = intdiv($n, 2);
        $mediana = ($n % 2 === 1)
            ? $latencias[$mitad]
            : (int) round(($latencias[$mitad - 1] + $latencias[$mitad]) / 2);

        return [
            'promedio' => (int) round(array_sum($latencias) / $n),
            'mediana' => $mediana,
            'min' => $latencias[0],
            'max' => $latencias[$n - 1],
        ];
    }

    public function coincideTexto(string $a, string $b): bool
    {
        $na = $this->normalizar($a);
        $nb = $this->normalizar($b);

        return $na !== '' && $na === $nb;
    }

    private function normalizar(string $texto): string
    {
        $limpio = mb_strtolower(trim($texto));
        $limpio = str_replace(
            ['á', 'é', 'í', 'ó', 'ú', 'ü', 'ñ'],
            ['a', 'e', 'i', 'o', 'u', 'u', 'n'],
            $limpio
        );

        return trim((string) preg_replace('/\s+/u', ' ', $limpio));
    }
}
