<?php

namespace Tests\Feature;

use App\Models\BaseConocimiento;
use App\Models\EvaluacionIa;
use App\Models\Ticket;
use App\Models\Usuario;
use App\Services\Ia\AnonimizadorPiiService;
use App\Services\Ia\RecuperadorConocimientoService;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class IaRagTest extends TestCase
{
    use DatabaseTransactions;

    protected function setUp(): void
    {
        parent::setUp();
        config([
            'services.gemini.api_key' => 'AIzaSyFakeTestingKeyParaPruebasLocales99',
            'services.gemini.model' => 'gemini-2.5-flash',
        ]);
    }

    public function test_anonimizador_pii_oculta_correo_telefono_dni_y_nombre(): void
    {
        $anon = app(AnonimizadorPiiService::class);
        $entrada = 'Soy Carlos Mendoza, DNI 74859612, correo carlos.mendoza@institucion.edu.pe y celular 943111222.';

        $salida = $anon->anonimizar($entrada, 'Carlos Mendoza');

        $this->assertStringContainsString('[SOLICITANTE]', $salida);
        $this->assertStringContainsString('[ID_OCULTO]', $salida);
        $this->assertStringContainsString('[CORREO_OCULTO]', $salida);
        $this->assertStringContainsString('[TELEFONO_OCULTO]', $salida);
        $this->assertStringNotContainsString('carlos.mendoza@institucion.edu.pe', $salida);
        $this->assertStringNotContainsString('74859612', $salida);
        $this->assertStringNotContainsString('943111222', $salida);
        $this->assertStringNotContainsString('Carlos Mendoza', $salida);
    }

    public function test_recuperador_conocimiento_fulltext_y_respaldos_like_y_categoria(): void
    {
        $recuperador = app(RecuperadorConocimientoService::class);

        // 1. Nivel FULLTEXT
        $ft = $recuperador->recuperar('Sin acceso Wi-Fi eduroam 169.254 DHCP laboratorio', 5, 3);
        $this->assertNotEmpty($ft);
        $this->assertSame('KB-05', $ft[0]['codigo']);
        $this->assertSame('fulltext', $ft[0]['nivel_recuperacion']);

        // 2. Nivel respaldo LIKE (término técnico corto o subcadena no indexada por FULLTEXT)
        $like = $recuperador->recuperar('spool', 10, 3);
        $this->assertNotEmpty($like);
        $this->assertContains($like[0]['nivel_recuperacion'], ['fulltext', 'like']);

        // 3. Nivel último respaldo por categoría (texto sin coincidencias léxicas)
        $catFallback = $recuperador->recuperar('zxqwvbnm', 12, 3);
        $this->assertNotEmpty($catFallback);
        $this->assertSame('categoria', $catFallback[0]['nivel_recuperacion']);
        $this->assertSame(12, $catFallback[0]['id_categoria']);
    }

    public function test_conocimiento_crud_versionado_y_control_rbac(): void
    {
        $supervisor = Usuario::where('email', 'diego.salazar@institucion.edu.pe')->firstOrFail();
        $tecnico = Usuario::where('email', 'tecnico@institucion.edu.pe')->firstOrFail();
        $solicitante = Usuario::where('email', 'carlos.mendoza@institucion.edu.pe')->firstOrFail();

        // Bloqueo RBAC para Solicitante y Técnico
        $payload = [
            'titulo' => 'Guía de respaldo de correo institucional',
            'id_categoria' => 3,
            'tipo_recurso' => 'procedimiento',
            'palabras_clave' => 'respaldo, correo, pst',
            'contenido' => 'Paso 1: Abrir webmail institucional. Paso 2: Exportar carpetas locales.',
        ];

        $this->actingAs($solicitante)->post('/panel/conocimiento', $payload)->assertStatus(403);
        $this->actingAs($tecnico)->post('/panel/conocimiento', $payload)->assertStatus(403);

        // Creación por Supervisor -> version = 1
        $this->actingAs($supervisor)
            ->post('/panel/conocimiento', $payload)
            ->assertRedirect(route('panel') . '#modulo-conocimiento')
            ->assertSessionHas('panel_exito');

        $articulo = BaseConocimiento::where('titulo', $payload['titulo'])->firstOrFail();
        $this->assertSame(1, (int) $articulo->version);
        $this->assertSame(1, (int) $articulo->estado);

        // Edición por Supervisor -> incrementa version automáticamente (1 -> 2)
        $this->actingAs($supervisor)
            ->put('/panel/conocimiento/' . $articulo->id, array_merge($payload, [
                'titulo' => 'Guía actualizada de respaldo de correo institucional',
            ]))
            ->assertRedirect(route('panel') . '#modulo-conocimiento')
            ->assertSessionHas('panel_exito');

        $articulo->refresh();
        $this->assertSame(2, (int) $articulo->version);
        $this->assertSame('Guía actualizada de respaldo de correo institucional', $articulo->titulo);

        // Toggle lógico sin borrado físico
        $this->actingAs($supervisor)
            ->post('/panel/conocimiento/' . $articulo->id . '/estado')
            ->assertRedirect(route('panel') . '#modulo-conocimiento');

        $articulo->refresh();
        $this->assertSame(0, (int) $articulo->estado);
    }

    public function test_ia_recomendar_guarda_traza_y_bloquea_ticket_no_asignado_a_tecnico(): void
    {
        $fakePayloadJson = json_encode([
            'servicio_sugerido' => 'Redes y Conectividad',
            'categoria_sugerida' => 'Sin acceso a Wi-Fi / eduroam',
            'prioridad_sugerida' => 'Alta',
            'posible_causa' => 'Agotamiento temporal del pool DHCP o perfil eduroam desactualizado.',
            'pasos_solucion' => [
                'Olvidar la red eduroam y reconectar con PEAP/MSCHAPv2.',
                'Ejecutar ipconfig /release e ipconfig /renew.',
            ],
            'fuentes_citadas' => ['KB-05'],
        ], JSON_UNESCAPED_UNICODE);

        Http::fake([
            'generativelanguage.googleapis.com/*' => Http::response([
                'candidates' => [
                    [
                        'content' => [
                            'parts' => [
                                ['text' => $fakePayloadJson],
                            ],
                        ],
                    ],
                ],
            ], 200),
        ]);

        $tecnicoJuan = Usuario::where('email', 'tecnico@institucion.edu.pe')->firstOrFail();
        $tecnicoRodrigo = Usuario::where('email', 'rodrigo.benitez@institucion.edu.pe')->firstOrFail();
        $ticketJuan = Ticket::where('codigo_ticket', 'TCK-0005')->firstOrFail(); // Asignado a Juan (id 4)

        // Técnico distinto (Rodrigo) recibe 403 al consultar ticket asignado a Juan
        $this->actingAs($tecnicoRodrigo)
            ->postJson('/panel/ia/recomendar', ['ticket_id' => $ticketJuan->id])
            ->assertStatus(403);

        // Técnico dueño del ticket ejecuta RAG correctamente
        $resp = $this->actingAs($tecnicoJuan)
            ->postJson('/panel/ia/recomendar', [
                'ticket_id' => $ticketJuan->id,
                'consulta_adicional' => 'Reportado por carlos.mendoza@institucion.edu.pe',
            ]);

        $resp->assertStatus(200)
            ->assertJson([
                'ok' => true,
                'data' => [
                    'modo_evaluacion' => 'con_rag',
                    'servicio_sugerido' => 'Redes y Conectividad',
                    'categoria_sugerida' => 'Sin acceso a Wi-Fi / eduroam',
                    'prioridad_sugerida' => 'Alta',
                    'modelo_ia' => 'gemini-2.5-flash',
                    'decision_tecnico' => 'pendiente',
                ],
            ]);

        $evalId = (int) $resp->json('data.evaluacion_id');
        $eval = EvaluacionIa::find($evalId);
        $this->assertNotNull($eval);
        $this->assertSame('pendiente', $eval->decision_tecnico);
        $this->assertGreaterThan(0, (int) $eval->latencia_ms);
        $this->assertIsArray($eval->fuentes_recuperadas_json);
        $this->assertNotEmpty($eval->fuentes_recuperadas_json);
        $this->assertStringContainsString('[CORREO_OCULTO]', $eval->consulta_anonimizada);
        $this->assertStringNotContainsString('carlos.mendoza@institucion.edu.pe', $eval->consulta_anonimizada);
    }

    public function test_veredicto_humano_es_inmutable_y_rechaza_segundo_cambio_con_409(): void
    {
        $tecnicoJuan = Usuario::where('email', 'tecnico@institucion.edu.pe')->firstOrFail();
        $ticketJuan = Ticket::where('codigo_ticket', 'TCK-0005')->firstOrFail();

        $eval = EvaluacionIa::create([
            'id_ticket' => $ticketJuan->id,
            'id_usuario_tecnico' => $tecnicoJuan->id,
            'modo_evaluacion' => 'con_rag',
            'consulta_anonimizada' => 'Asunto: Sin Wi-Fi eduroam',
            'fuentes_recuperadas_json' => [['id' => 5, 'codigo' => 'KB-05', 'titulo' => 'eduroam']],
            'respuesta_generada' => '{"posible_causa":"Fallo DHCP","pasos_solucion":["Renovar IP"],"fuentes_citadas":["KB-05"]}',
            'categoria_sugerida' => 'Sin acceso a Wi-Fi / eduroam',
            'prioridad_sugerida' => 'Alta',
            'modelo_ia' => 'gemini-2.5-flash',
            'latencia_ms' => 420,
            'decision_tecnico' => 'pendiente',
        ]);

        // Primer veredicto -> 200 OK
        $this->actingAs($tecnicoJuan)
            ->postJson('/panel/ia/evaluaciones/' . $eval->id . '/decision', ['decision' => 'aceptada'])
            ->assertStatus(200)
            ->assertJson([
                'ok' => true,
                'decision' => 'aceptada',
            ]);

        $eval->refresh();
        $this->assertSame('aceptada', $eval->decision_tecnico);

        // Segundo intento -> 409 Conflict (inmutable)
        $this->actingAs($tecnicoJuan)
            ->postJson('/panel/ia/evaluaciones/' . $eval->id . '/decision', ['decision' => 'descartada'])
            ->assertStatus(409)
            ->assertJson([
                'ok' => false,
                'codigo' => 409,
            ]);

        $eval->refresh();
        $this->assertSame('aceptada', $eval->decision_tecnico);
    }

    public function test_ia_clasificar_en_triaje_funciona_para_supervisor_y_bloquea_tecnico_y_solicitante(): void
    {
        $fakePayloadJson = json_encode([
            'servicio_sugerido' => 'Plataformas Académicas',
            'categoria_sugerida' => 'Error en Aula Virtual o Matrícula',
            'prioridad_sugerida' => 'Crítica',
            'posible_causa' => 'Conflicto de sesión SSO o archivo PDF superior a 20 MB.',
            'pasos_solucion' => ['Limpiar cookies del dominio del Aula Virtual.'],
            'fuentes_citadas' => ['KB-09'],
        ], JSON_UNESCAPED_UNICODE);

        Http::fake([
            'generativelanguage.googleapis.com/*' => Http::response([
                'candidates' => [[
                    'content' => ['parts' => [['text' => $fakePayloadJson]]],
                ]],
            ], 200),
        ]);

        $supervisor = Usuario::where('email', 'diego.salazar@institucion.edu.pe')->firstOrFail();
        $tecnico = Usuario::where('email', 'tecnico@institucion.edu.pe')->firstOrFail();
        $solicitante = Usuario::where('email', 'carlos.mendoza@institucion.edu.pe')->firstOrFail();
        $ticketRegistrado = Ticket::where('codigo_ticket', 'TCK-0003')->firstOrFail(); // Estado 1 (Registrado)

        $this->actingAs($tecnico)
            ->postJson('/panel/ia/clasificar', ['ticket_id' => $ticketRegistrado->id])
            ->assertStatus(403);

        $this->actingAs($solicitante)
            ->postJson('/panel/ia/clasificar', ['ticket_id' => $ticketRegistrado->id])
            ->assertStatus(403);

        $this->actingAs($supervisor)
            ->postJson('/panel/ia/clasificar', ['ticket_id' => $ticketRegistrado->id])
            ->assertStatus(200)
            ->assertJson([
                'ok' => true,
                'data' => [
                    'servicio_sugerido' => 'Plataformas Académicas',
                    'categoria_sugerida' => 'Error en Aula Virtual o Matrícula',
                    'prioridad_sugerida' => 'Crítica',
                    'id_servicio_sugerido' => 4,
                    'id_prioridad_sugerida' => 4,
                ],
            ]);
    }

    public function test_manejo_errores_reales_de_gemini_429_y_conexion_sin_simular_respuestas(): void
    {
        $tecnicoJuan = Usuario::where('email', 'tecnico@institucion.edu.pe')->firstOrFail();
        $ticketJuan = Ticket::where('codigo_ticket', 'TCK-0005')->firstOrFail();
        $conteoInicial = EvaluacionIa::count();

        // Caso 1: Cuota excedida HTTP 429
        Http::fake([
            'generativelanguage.googleapis.com/*' => Http::response(['error' => ['message' => 'Resource exhausted']], 429),
        ]);

        $this->actingAs($tecnicoJuan)
            ->postJson('/panel/ia/recomendar', ['ticket_id' => $ticketJuan->id])
            ->assertStatus(429)
            ->assertJson([
                'ok' => false,
                'codigo' => 429,
            ]);

        $this->assertSame($conteoInicial, EvaluacionIa::count());

        // Caso 2: Error de conexión / red caída (ConnectionException)
        Http::fake(function () {
            throw new ConnectionException('cURL error 6: Could not resolve host');
        });

        $this->actingAs($tecnicoJuan)
            ->postJson('/panel/ia/recomendar', ['ticket_id' => $ticketJuan->id])
            ->assertStatus(502)
            ->assertJson([
                'ok' => false,
                'codigo' => 502,
            ]);

        $this->assertSame($conteoInicial, EvaluacionIa::count());
    }
}
