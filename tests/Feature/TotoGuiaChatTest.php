<?php

namespace Tests\Feature;

use App\Models\EvaluacionIa;
use App\Models\Usuario;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\Request as HttpClientRequest;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\RateLimiter;
use Tests\TestCase;

class TotoGuiaChatTest extends TestCase
{
    use DatabaseTransactions;

    protected function setUp(): void
    {
        parent::setUp();
        config([
            'services.gemini.api_key' => 'AIzaSyFakeTestingKeyParaTotoGuiaChat99',
            'services.gemini.model' => 'gemini-3.5-flash-lite',
        ]);

        RateLimiter::clear('toto-chat:ip:127.0.0.1');
    }

    public function test_visitante_invitado_recibe_guia_sin_filtrar_kb_ni_escribir_en_evaluaciones_ia(): void
    {
        $conteoInicialEval = EvaluacionIa::count();

        // Incluso si Gemini intentara citar KB-05 o sugerir una ruta interna, el servidor debe bloquearlos para Invitado
        $fakeRespuesta = json_encode([
            'respuesta' => 'Pulsa Registrar Ticket, completa tus datos en 2 pasos y guarda el código TCK-XXXX generado.',
            'ruta_sugerida' => 'ticket',
            'etiqueta_boton' => 'Ir a Registrar Ticket',
            'fuentes_citadas' => ['KB-05'],
        ], JSON_UNESCAPED_UNICODE);

        Http::fake([
            'generativelanguage.googleapis.com/*' => Http::response([
                'candidates' => [[
                    'content' => ['parts' => [['text' => $fakeRespuesta]]],
                ]],
            ], 200),
        ]);

        $resp = $this->postJson('/api/toto/chat', [
            'mensaje' => '¿Cómo registro un ticket si soy alumno con correo alumno.demo@institucion.edu.pe?',
            'vista' => 'inicio',
            'rol' => 'Administrador', // Intento de spoofing desde cliente debe ignorarse
        ]);

        $resp->assertStatus(200)
            ->assertJson([
                'ok' => true,
                'codigo' => 200,
                'respuesta' => 'Pulsa Registrar Ticket, completa tus datos en 2 pasos y guarda el código TCK-XXXX generado.',
                'accion' => [
                    'url' => route('ticket.create'),
                    'texto' => 'Ir a Registrar Ticket',
                    'modulo' => null,
                ],
                'fuentes_citadas' => [],
                'modelo_ia' => 'gemini-3.5-flash-lite',
            ]);

        // Verifica que el prompt enviado a Gemini anonimizó PII, usó rol Invitado y NO inyectó manuales internos
        Http::assertSent(function (HttpClientRequest $req): bool {
            $prompt = (string) ($req->data()['contents'][0]['parts'][0]['text'] ?? '');

            return str_contains($prompt, 'Rol real verificado en servidor: Invitado')
                && str_contains($prompt, '[CORREO_OCULTO]')
                && ! str_contains($prompt, 'alumno.demo@institucion.edu.pe')
                && ! str_contains($prompt, 'MANUALES DE APOYO (BASE DE CONOCIMIENTO INSTITUCIONAL');
        });

        // Verifica que EvaluacionesIA no se contaminó
        $this->assertSame($conteoInicialEval, EvaluacionIa::count());
    }

    public function test_tecnico_autenticado_recibe_apoyo_kb_y_accion_valida_segun_rol(): void
    {
        $tecnico = Usuario::where('email', 'tecnico@institucion.edu.pe')->firstOrFail();
        RateLimiter::clear('toto-chat:user:' . $tecnico->id);
        $conteoInicialEval = EvaluacionIa::count();

        $fakeRespuesta = json_encode([
            'respuesta' => 'Abre Atención y Resolución, selecciona tu ticket y revisa el manual KB-05 sobre eduroam antes de documentar la solución.',
            'ruta_sugerida' => 'panel_atencion',
            'etiqueta_boton' => 'Ir a Atención de Tickets',
            'fuentes_citadas' => ['KB-05'],
        ], JSON_UNESCAPED_UNICODE);

        $fakeRutaProhibida = json_encode([
            'respuesta' => 'Puedes revisar tus tickets asignados en el panel.',
            'ruta_sugerida' => 'panel_experimento',
            'etiqueta_boton' => 'Ir al Experimento',
            'fuentes_citadas' => [],
        ], JSON_UNESCAPED_UNICODE);

        Http::fake([
            'generativelanguage.googleapis.com/*' => Http::sequence()
                ->push([
                    'candidates' => [[
                        'content' => ['parts' => [['text' => $fakeRespuesta]]],
                    ]],
                ], 200)
                ->push([
                    'candidates' => [[
                        'content' => ['parts' => [['text' => $fakeRutaProhibida]]],
                    ]],
                ], 200),
        ]);

        $resp = $this->actingAs($tecnico)->postJson('/api/toto/chat', [
            'mensaje' => '¿Cómo resuelvo una incidencia de Wi-Fi eduroam 169.254 en Atención?',
            'vista' => 'panel:modulo-principal',
            'historial' => [
                ['emisor' => 'usuario', 'texto' => 'Hola TOTO'],
                ['emisor' => 'toto', 'texto' => '¡Hola! ¿En qué te ayudo?'],
            ],
        ]);

        $resp->assertStatus(200)
            ->assertJson([
                'ok' => true,
                'codigo' => 200,
                'accion' => [
                    'url' => route('panel') . '#modulo-tecnico',
                    'texto' => 'Ir a Atención de Tickets',
                    'modulo' => 'modulo-tecnico',
                ],
                'fuentes_citadas' => ['KB-05'],
            ]);

        Http::assertSent(function (HttpClientRequest $req): bool {
            $prompt = (string) ($req->data()['contents'][0]['parts'][0]['text'] ?? '');

            return str_contains($prompt, 'Rol real verificado en servidor: Tecnico')
                && str_contains($prompt, 'MANUALES DE APOYO')
                && str_contains($prompt, '[KB-05]');
        });

        // Verifica que una ruta no permitida para Técnico (panel_experimento) se filtre a null
        $this->actingAs($tecnico)->postJson('/api/toto/chat', [
            'mensaje' => '¿Dónde veo el experimento?',
            'vista' => 'panel',
        ])->assertStatus(200)
          ->assertJson([
              'ok' => true,
              'accion' => null,
          ]);

        $this->assertSame($conteoInicialEval, EvaluacionIa::count());
        RateLimiter::clear('toto-chat:user:' . $tecnico->id);
    }

    public function test_validacion_422_ante_mensaje_vacio_o_mayor_a_400_caracteres(): void
    {
        $this->postJson('/api/toto/chat', [
            'mensaje' => '',
            'vista' => 'inicio',
        ])->assertStatus(422)
          ->assertJson([
              'ok' => false,
              'codigo' => 422,
          ]);

        $this->postJson('/api/toto/chat', [
            'mensaje' => str_repeat('a', 401),
            'vista' => 'inicio',
        ])->assertStatus(422)
          ->assertJson([
              'ok' => false,
              'codigo' => 422,
          ]);
    }

    public function test_rate_limit_devuelve_429_al_exceder_diez_consultas_por_minuto(): void
    {
        $fakeRespuesta = json_encode([
            'respuesta' => 'Puedes consultar tu ticket ingresando tu código TCK-XXXX y correo institucional.',
            'ruta_sugerida' => 'seguimiento',
            'etiqueta_boton' => 'Consultar Ticket',
            'fuentes_citadas' => [],
        ], JSON_UNESCAPED_UNICODE);

        Http::fake([
            'generativelanguage.googleapis.com/*' => Http::response([
                'candidates' => [[
                    'content' => ['parts' => [['text' => $fakeRespuesta]]],
                ]],
            ], 200),
        ]);

        try {
            for ($i = 1; $i <= 10; $i++) {
                $this->postJson('/api/toto/chat', [
                    'mensaje' => "Consulta número {$i} sobre seguimiento",
                    'vista' => 'seguimiento',
                ])->assertStatus(200);
            }

            $this->postJson('/api/toto/chat', [
                'mensaje' => 'Consulta número 11 que debe ser bloqueada',
                'vista' => 'seguimiento',
            ])->assertStatus(429)
              ->assertJson([
                  'ok' => false,
                  'codigo' => 429,
              ])
              ->assertJsonStructure(['segundos_restantes', 'mensaje']);
        } finally {
            RateLimiter::clear('toto-chat:ip:127.0.0.1');
        }
    }

    public function test_fallo_real_de_gemini_503_y_red_devuelve_error_controlado_sin_inventar_respuesta(): void
    {
        // Caso 1: Servicio externo Gemini devuelve HTTP 503
        Http::fake([
            'generativelanguage.googleapis.com/*' => Http::response(['error' => ['message' => 'Service unavailable']], 503),
        ]);

        $this->postJson('/api/toto/chat', [
            'mensaje' => '¿Cómo registro un ticket?',
            'vista' => 'ticket',
        ])->assertStatus(503)
          ->assertJson([
              'ok' => false,
              'codigo' => 503,
          ])
          ->assertJsonMissingPath('respuesta');

        // Caso 2: Error de red / conexión caída (ConnectionException)
        Http::fake(function () {
            throw new ConnectionException('cURL error 6: Could not resolve host');
        });

        $this->postJson('/api/toto/chat', [
            'mensaje' => '¿Cómo consultar mi ticket?',
            'vista' => 'seguimiento',
        ])->assertStatus(502)
          ->assertJson([
              'ok' => false,
              'codigo' => 502,
          ])
          ->assertJsonMissingPath('respuesta');

        RateLimiter::clear('toto-chat:ip:127.0.0.1');
    }
}
