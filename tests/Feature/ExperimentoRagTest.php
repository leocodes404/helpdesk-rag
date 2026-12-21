<?php

namespace Tests\Feature;

use App\Models\CasoExperimento;
use App\Models\EvaluacionIa;
use App\Models\Usuario;
use App\Services\Ia\ExperimentoRagService;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class ExperimentoRagTest extends TestCase
{
    use DatabaseTransactions;

    protected function setUp(): void
    {
        parent::setUp();
        config([
            'services.gemini.api_key' => 'AIzaSyFakeTestingKeyParaExperimento001',
            'services.gemini.model' => 'gemini-3.5-flash-lite',
        ]);
    }

    private function fakeGeminiRespuesta(
        string $categoria,
        string $prioridad,
        string $causa,
        array $pasos,
        array $fuentes = []
    ): array {
        $jsonTexto = json_encode([
            'categoria_sugerida' => $categoria,
            'prioridad_sugerida' => $prioridad,
            'posible_causa' => $causa,
            'pasos_solucion' => $pasos,
            'fuentes_citadas' => $fuentes,
        ], JSON_UNESCAPED_UNICODE);

        return [
            'candidates' => [
                [
                    'content' => [
                        'parts' => [
                            ['text' => $jsonTexto],
                        ],
                    ],
                ],
            ],
        ];
    }

    public function test_rbac_bloquea_tecnico_y_solicitante_y_permite_supervisor_y_admin(): void
    {
        $caso = CasoExperimento::where('codigo_caso', 'EXP-001')->firstOrFail();
        $solicitante = Usuario::where('email', 'carlos.mendoza@institucion.edu.pe')->firstOrFail();
        $tecnico = Usuario::where('email', 'tecnico@institucion.edu.pe')->firstOrFail();
        $supervisor = Usuario::where('email', 'diego.salazar@institucion.edu.pe')->firstOrFail();
        $admin = Usuario::where('email', 'lucia.paredes@institucion.edu.pe')->firstOrFail();

        // Bloqueo 403 a Solicitante y Técnico
        $this->actingAs($solicitante)->postJson("/panel/experimento/casos/{$caso->id}/ejecutar")->assertStatus(403);
        $this->actingAs($solicitante)->get('/panel/experimento/exportar-csv')->assertStatus(403);

        $this->actingAs($tecnico)->postJson("/panel/experimento/casos/{$caso->id}/ejecutar")->assertStatus(403);
        $this->actingAs($tecnico)->get('/panel/experimento/exportar-csv')->assertStatus(403);

        // Acceso permitido a Supervisor y Admin
        $this->actingAs($supervisor)->get('/panel/experimento/exportar-csv')->assertStatus(200);
        $this->actingAs($admin)->get('/panel/experimento/exportar-csv')->assertStatus(200);
    }

    public function test_ejecutar_caso_persiste_sin_rag_y_con_rag_y_calcula_clasificacion_correcta(): void
    {
        $caso = CasoExperimento::with(['categoriaEsperada', 'prioridadEsperada'])
            ->where('codigo_caso', 'EXP-001')
            ->firstOrFail();

        Http::fake([
            'generativelanguage.googleapis.com/*' => Http::sequence()
                // 1.ª llamada: sin_rag (acierta categoría pero falla prioridad -> clasificacion_correcta = false)
                ->push($this->fakeGeminiRespuesta(
                    $caso->categoriaEsperada->nombre,
                    'Baja',
                    'Bloqueo genérico de cuenta',
                    ['Esperar desbloqueo'],
                    []
                ), 200)
                // 2.ª llamada: con_rag (acierta categoría y prioridad -> clasificacion_correcta = true)
                ->push($this->fakeGeminiRespuesta(
                    $caso->categoriaEsperada->nombre,
                    $caso->prioridadEsperada->nivel,
                    'Bloqueo lockoutTime tras 5 intentos fallidos en LDAP.',
                    ['Validar identidad', 'Liberar lockoutTime en consola LDAP'],
                    ['KB-01']
                ), 200),
        ]);

        $supervisor = Usuario::where('email', 'diego.salazar@institucion.edu.pe')->firstOrFail();

        $resp = $this->actingAs($supervisor)
            ->postJson("/panel/experimento/casos/{$caso->id}/ejecutar", ['modo' => 'ambos']);

        $resp->assertStatus(200)
            ->assertJson([
                'ok' => true,
                'codigo_caso' => 'EXP-001',
                'evaluaciones' => [
                    'sin_rag' => [
                        'modo_evaluacion' => 'sin_rag',
                        'clasificacion_correcta' => false,
                    ],
                    'con_rag' => [
                        'modo_evaluacion' => 'con_rag',
                        'clasificacion_correcta' => true,
                    ],
                ],
            ]);

        $evSin = EvaluacionIa::where('id_caso_experimento', $caso->id)->where('modo_evaluacion', 'sin_rag')->latest('id')->first();
        $evCon = EvaluacionIa::where('id_caso_experimento', $caso->id)->where('modo_evaluacion', 'con_rag')->latest('id')->first();

        $this->assertNotNull($evSin);
        $this->assertNotNull($evCon);
        $this->assertNull($evSin->id_ticket);
        $this->assertNull($evCon->id_ticket);
        $this->assertFalse($evSin->clasificacion_correcta);
        $this->assertTrue($evCon->clasificacion_correcta);
    }

    public function test_calificar_evaluacion_calcula_es_fiel_estrictamente_con_los_tres_criterios(): void
    {
        $caso = CasoExperimento::where('codigo_caso', 'EXP-001')->firstOrFail();
        $admin = Usuario::where('email', 'lucia.paredes@institucion.edu.pe')->firstOrFail();

        $ev = EvaluacionIa::create([
            'id_ticket' => null,
            'id_caso_experimento' => $caso->id,
            'id_usuario_tecnico' => $admin->id,
            'modo_evaluacion' => 'con_rag',
            'consulta_anonimizada' => 'Caso prueba fidelidad',
            'fuentes_recuperadas_json' => [['id' => 1, 'codigo' => 'KB-01']],
            'respuesta_generada' => '{"posible_causa":"LDAP","pasos_solucion":["Paso 1"],"fuentes_citadas":["KB-01"]}',
            'categoria_sugerida' => 'Restablecimiento de contraseña',
            'prioridad_sugerida' => 'Alta',
            'modelo_ia' => 'gemini-3.5-flash-lite',
            'latencia_ms' => 500,
            'decision_tecnico' => 'pendiente',
        ]);

        // Caso A: los 3 criterios verdaderos -> es_fiel = true
        $this->actingAs($admin)
            ->postJson("/panel/experimento/evaluaciones/{$ev->id}/calificar", [
                'cumple_manual' => true,
                'sin_alucinacion' => true,
                'resuelve_caso' => true,
                'decision_tecnico' => 'aceptada',
                'comentario_evaluador' => 'Alineado 100 % al manual KB-01.',
            ])
            ->assertStatus(200)
            ->assertJson([
                'ok' => true,
                'evaluacion' => [
                    'es_fiel' => true,
                    'decision_tecnico' => 'aceptada',
                ],
            ]);

        $ev->refresh();
        $this->assertTrue($ev->es_fiel);

        // Caso B: falla al menos 1 criterio -> es_fiel = false
        $this->actingAs($admin)
            ->postJson("/panel/experimento/evaluaciones/{$ev->id}/calificar", [
                'cumple_manual' => true,
                'sin_alucinacion' => false,
                'resuelve_caso' => true,
                'decision_tecnico' => 'modificada',
                'comentario_evaluador' => 'Inventó un comando fuera del manual.',
            ])
            ->assertStatus(200)
            ->assertJson([
                'ok' => true,
                'evaluacion' => [
                    'es_fiel' => false,
                    'decision_tecnico' => 'modificada',
                ],
            ]);

        $ev->refresh();
        $this->assertFalse($ev->es_fiel);
    }

    public function test_comando_artisan_ejecuta_exp_001_y_solo_pendientes_no_duplica(): void
    {
        $caso = CasoExperimento::with(['categoriaEsperada', 'prioridadEsperada'])
            ->where('codigo_caso', 'EXP-001')
            ->firstOrFail();

        Http::fake([
            'generativelanguage.googleapis.com/*' => Http::response(
                $this->fakeGeminiRespuesta(
                    $caso->categoriaEsperada->nombre,
                    $caso->prioridadEsperada->nivel,
                    'Diagnóstico de prueba CLI',
                    ['Paso 1', 'Paso 2'],
                    ['KB-01']
                ),
                200
            ),
        ]);

        // Primera ejecución: crea 2 filas (sin_rag + con_rag)
        $this->artisan('experimento:ejecutar', [
            '--caso' => 'EXP-001',
            '--modo' => 'ambos',
            '--pausa' => 0,
        ])->assertSuccessful();

        $conteo1 = EvaluacionIa::where('id_caso_experimento', $caso->id)->count();
        $this->assertSame(2, $conteo1);

        // Segunda ejecución con --solo-pendientes: omite ambas, no duplica filas
        $this->artisan('experimento:ejecutar', [
            '--caso' => 'EXP-001',
            '--modo' => 'ambos',
            '--pausa' => 0,
            '--solo-pendientes' => true,
        ])->assertSuccessful();

        $conteo2 = EvaluacionIa::where('id_caso_experimento', $caso->id)->count();
        $this->assertSame(2, $conteo2);
    }

    public function test_exportar_csv_devuelve_http_200_text_csv_y_cabeceras_esperadas(): void
    {
        $caso = CasoExperimento::where('codigo_caso', 'EXP-001')->firstOrFail();
        $supervisor = Usuario::where('email', 'diego.salazar@institucion.edu.pe')->firstOrFail();

        EvaluacionIa::create([
            'id_ticket' => null,
            'id_caso_experimento' => $caso->id,
            'id_usuario_tecnico' => $supervisor->id,
            'modo_evaluacion' => 'con_rag',
            'consulta_anonimizada' => 'Consulta prueba CSV',
            'fuentes_recuperadas_json' => [['id' => 1, 'codigo' => 'KB-01']],
            'respuesta_generada' => '{"posible_causa":"LDAP","pasos_solucion":["Paso 1"],"fuentes_citadas":["KB-01"]}',
            'categoria_sugerida' => 'Restablecimiento de contraseña',
            'prioridad_sugerida' => 'Alta',
            'modelo_ia' => 'gemini-3.5-flash-lite',
            'latencia_ms' => 750,
            'decision_tecnico' => 'aceptada',
            'clasificacion_correcta' => true,
            'cumple_manual' => true,
            'sin_alucinacion' => true,
            'resuelve_caso' => true,
            'es_fiel' => true,
        ]);

        $response = $this->actingAs($supervisor)->get('/panel/experimento/exportar-csv');
        $response->assertStatus(200);
        $this->assertStringContainsString('text/csv', (string) $response->headers->get('Content-Type'));

        $contenido = $response->streamedContent();
        $this->assertStringStartsWith("\xEF\xBB\xBF", $contenido);
        $this->assertStringContainsString('codigo_caso,servicio_esperado,categoria_esperada,prioridad_esperada,articulo_esperado,modo_evaluacion', $contenido);
        $this->assertStringContainsString('EXP-001', $contenido);
        $this->assertStringContainsString('KB-01', $contenido);
    }

    public function test_calcular_metricas_comparativas_devuelve_porcentajes_y_latencias_exactas(): void
    {
        $caso1 = CasoExperimento::with(['categoriaEsperada', 'prioridadEsperada'])->where('codigo_caso', 'EXP-001')->firstOrFail();
        $caso2 = CasoExperimento::with(['categoriaEsperada', 'prioridadEsperada'])->where('codigo_caso', 'EXP-016')->firstOrFail();

        // Corrida antigua que NO debe contarse doble al haber una más reciente
        EvaluacionIa::create([
            'id_caso_experimento' => $caso1->id,
            'modo_evaluacion' => 'con_rag',
            'consulta_anonimizada' => 'Corrida obsoleta',
            'respuesta_generada' => '{}',
            'categoria_sugerida' => 'Equivocada',
            'prioridad_sugerida' => 'Baja',
            'modelo_ia' => 'gemini-3.5-flash-lite',
            'latencia_ms' => 9999,
            'decision_tecnico' => 'descartada',
            'clasificacion_correcta' => false,
            'es_fiel' => false,
        ]);

        // Últimas corridas válidas para sin_rag (1/2 exacta = 50%, 1/2 fiel = 50%, latencias 400 y 600 -> prom 500)
        EvaluacionIa::create([
            'id_caso_experimento' => $caso1->id,
            'modo_evaluacion' => 'sin_rag',
            'consulta_anonimizada' => 'c1',
            'respuesta_generada' => '{}',
            'categoria_sugerida' => $caso1->categoriaEsperada->nombre,
            'prioridad_sugerida' => $caso1->prioridadEsperada->nivel,
            'modelo_ia' => 'gemini-3.5-flash-lite',
            'latencia_ms' => 400,
            'decision_tecnico' => 'aceptada',
            'clasificacion_correcta' => true,
            'cumple_manual' => true,
            'sin_alucinacion' => true,
            'resuelve_caso' => true,
            'es_fiel' => true,
        ]);
        EvaluacionIa::create([
            'id_caso_experimento' => $caso2->id,
            'modo_evaluacion' => 'sin_rag',
            'consulta_anonimizada' => 'c2',
            'respuesta_generada' => '{}',
            'categoria_sugerida' => 'Incorrecta',
            'prioridad_sugerida' => 'Baja',
            'modelo_ia' => 'gemini-3.5-flash-lite',
            'latencia_ms' => 600,
            'decision_tecnico' => 'descartada',
            'clasificacion_correcta' => false,
            'cumple_manual' => false,
            'sin_alucinacion' => false,
            'resuelve_caso' => false,
            'es_fiel' => false,
        ]);

        // Últimas corridas válidas para con_rag (2/2 exacta = 100%, 2/2 fiel = 100%, latencias 800 y 1000 -> prom 900)
        EvaluacionIa::create([
            'id_caso_experimento' => $caso1->id,
            'modo_evaluacion' => 'con_rag',
            'consulta_anonimizada' => 'c1',
            'respuesta_generada' => '{}',
            'categoria_sugerida' => $caso1->categoriaEsperada->nombre,
            'prioridad_sugerida' => $caso1->prioridadEsperada->nivel,
            'modelo_ia' => 'gemini-3.5-flash-lite',
            'latencia_ms' => 800,
            'decision_tecnico' => 'aceptada',
            'clasificacion_correcta' => true,
            'cumple_manual' => true,
            'sin_alucinacion' => true,
            'resuelve_caso' => true,
            'es_fiel' => true,
        ]);
        EvaluacionIa::create([
            'id_caso_experimento' => $caso2->id,
            'modo_evaluacion' => 'con_rag',
            'consulta_anonimizada' => 'c2',
            'respuesta_generada' => '{}',
            'categoria_sugerida' => $caso2->categoriaEsperada->nombre,
            'prioridad_sugerida' => $caso2->prioridadEsperada->nivel,
            'modelo_ia' => 'gemini-3.5-flash-lite',
            'latencia_ms' => 1000,
            'decision_tecnico' => 'modificada',
            'clasificacion_correcta' => true,
            'cumple_manual' => true,
            'sin_alucinacion' => true,
            'resuelve_caso' => true,
            'es_fiel' => true,
        ]);

        $servicio = app(ExperimentoRagService::class);
        $m = $servicio->calcularMetricasComparativas();

        $this->assertSame(50, $m['total_casos']);
        $this->assertSame(2, $m['casos_ambos_ejecutados']);
        $this->assertSame(2, $m['casos_ambos_calificados']);

        $this->assertSame(50.0, $m['sin_rag']['exactitud_global_pct']);
        $this->assertSame(50.0, $m['sin_rag']['fidelidad_pct']);
        $this->assertSame(50.0, $m['sin_rag']['alucinacion_pct']);
        $this->assertSame(50.0, $m['sin_rag']['tasa_aceptacion_pct']);
        $this->assertSame(500, $m['sin_rag']['latencia']['promedio']);
        $this->assertSame(400, $m['sin_rag']['latencia']['min']);
        $this->assertSame(600, $m['sin_rag']['latencia']['max']);

        $this->assertSame(100.0, $m['con_rag']['exactitud_global_pct']);
        $this->assertSame(100.0, $m['con_rag']['fidelidad_pct']);
        $this->assertSame(0.0, $m['con_rag']['alucinacion_pct']);
        $this->assertSame(100.0, $m['con_rag']['tasa_aceptacion_pct']);
        $this->assertSame(900, $m['con_rag']['latencia']['promedio']);
        $this->assertSame(800, $m['con_rag']['latencia']['min']);
        $this->assertSame(1000, $m['con_rag']['latencia']['max']);
    }
}
