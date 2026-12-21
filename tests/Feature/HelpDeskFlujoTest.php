<?php

namespace Tests\Feature;

use App\Models\Categoria;
use App\Models\DiagnosticoSolucion;
use App\Models\Estado;
use App\Models\HistorialEstado;
use App\Models\Prioridad;
use App\Models\Rol;
use App\Models\Servicio;
use App\Models\Ticket;
use App\Models\Usuario;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\RateLimiter;
use Tests\TestCase;

class HelpDeskFlujoTest extends TestCase
{
    use DatabaseTransactions;

    public function test_paginas_publicas_y_login_cargan_con_http_200(): void
    {
        $this->get('/')->assertStatus(200);
        $this->get('/ticket')->assertStatus(200);
        $this->get('/seguimiento')->assertStatus(200);
        $this->get('/login')->assertStatus(200);
    }

    public function test_panel_sin_sesion_redirige_a_login(): void
    {
        $this->get('/panel')->assertRedirect(route('login'));
    }

    public function test_registro_publico_ticket_crea_tck_0015_historial_y_consulta_api(): void
    {
        $correo = 'nuevo.estudiante.prueba@institucion.edu.pe';

        $response = $this->post('/ticket', [
            'nombre' => 'Luciano Herrera',
            'correo' => $correo,
            'servicio' => 3,
            'id_categoria' => 5,
            'descripcion' => 'No logro conectarme a la red eduroam desde el aula 202.',
        ]);

        $response->assertRedirect(route('ticket.confirmacion'));
        $response->assertSessionHas('ticket_confirmacion.codigo_ticket', 'TCK-0015');

        $ticket = Ticket::where('codigo_ticket', 'TCK-0015')->first();
        $this->assertNotNull($ticket);
        $this->assertSame(Estado::REGISTRADO, (int) $ticket->id_estado);

        $historialInicial = HistorialEstado::where('id_ticket', $ticket->id)->first();
        $this->assertNotNull($historialInicial);
        $this->assertNull($historialInicial->id_estado_anterior);
        $this->assertSame(Estado::REGISTRADO, (int) $historialInicial->id_estado_nuevo);

        // Consulta API con correo correcto
        $this->getJson('/api/tickets/consultar?codigo_ticket=TCK-0015&correo=' . urlencode($correo))
            ->assertStatus(200)
            ->assertJson([
                'ok' => true,
                'exito' => true,
                'ticket' => [
                    'codigo_ticket' => 'TCK-0015',
                    'estado' => 'Registrado',
                    'tecnico_asignado' => null,
                ],
            ])
            ->assertJsonCount(1, 'ticket.historial');

        // Consulta API con correo incorrecto -> 404
        $this->getJson('/api/tickets/consultar?codigo_ticket=TCK-0015&correo=otro@institucion.edu.pe')
            ->assertStatus(404)
            ->assertJson([
                'ok' => false,
                'exito' => false,
            ]);
    }

    public function test_bloqueo_rbac_solicitante_y_tecnico_en_rutas_administrativas(): void
    {
        $solicitante = Usuario::where('email', 'carlos.mendoza@institucion.edu.pe')->firstOrFail();
        $tecnico = Usuario::where('email', 'tecnico@institucion.edu.pe')->firstOrFail();

        // Solicitante bloqueado en rutas de administración y supervisión
        $this->actingAs($solicitante)->post('/panel/usuarios', [
            'nombre_completo' => 'Intento No Autorizado',
            'correo' => 'noauth@institucion.edu.pe',
            'password' => 'password123',
            'id_rol' => Rol::ADMINISTRADOR,
        ])->assertStatus(403);

        $this->actingAs($solicitante)->post('/panel/catalogos/servicios', [
            'nombre_servicio' => 'Servicio Indebido',
        ])->assertStatus(403);

        $this->actingAs($solicitante)->post('/panel/tickets/asignar', [
            'ticket_id' => 1,
            'id_tecnico' => 4,
            'id_prioridad' => 2,
        ])->assertStatus(403);

        // Técnico bloqueado en rutas exclusivas de Admin y Supervisor
        $this->actingAs($tecnico)->post('/panel/usuarios', [
            'nombre_completo' => 'Intento Tecnico',
            'correo' => 'noauth2@institucion.edu.pe',
            'password' => 'password123',
            'id_rol' => Rol::TECNICO,
        ])->assertStatus(403);

        $this->actingAs($tecnico)->post('/panel/catalogos/servicios', [
            'nombre_servicio' => 'Servicio Desde Tecnico',
        ])->assertStatus(403);

        $this->actingAs($tecnico)->post('/panel/catalogos/categorias', [
            'id_servicio' => 1,
            'nombre_categoria' => 'Categoria Desde Tecnico',
        ])->assertStatus(403);

        $this->actingAs($tecnico)->post('/panel/tickets/cerrar', [
            'ticket_id' => 8,
            'accion' => 'cerrar',
        ])->assertStatus(403);
    }

    public function test_flujo_completo_de_estados_y_validaciones_de_negocio(): void
    {
        $supervisor = Usuario::where('email', 'diego.salazar@institucion.edu.pe')->firstOrFail();
        $tecnicoJuan = Usuario::where('email', 'tecnico@institucion.edu.pe')->firstOrFail();
        $tecnicoRodrigo = Usuario::where('email', 'rodrigo.benitez@institucion.edu.pe')->firstOrFail();

        $ticket = Ticket::where('codigo_ticket', 'TCK-0001')->firstOrFail();
        $this->assertSame(Estado::REGISTRADO, (int) $ticket->id_estado);

        // 1. Bloquear cierre si el ticket aún no está en Resuelto
        $this->actingAs($supervisor)->post('/panel/tickets/cerrar', [
            'ticket_id' => $ticket->id,
            'accion' => 'cerrar',
        ])->assertRedirect(route('panel') . '#modulo-supervisor')
          ->assertSessionHas('flash_error');

        $ticket->refresh();
        $this->assertSame(Estado::REGISTRADO, (int) $ticket->id_estado);

        // 2. Asignar técnico activo: Registrado -> En Atención
        $this->actingAs($supervisor)->post('/panel/tickets/asignar', [
            'ticket_id' => $ticket->id,
            'id_tecnico' => $tecnicoJuan->id,
            'id_prioridad' => 3,
        ])->assertRedirect(route('panel') . '#modulo-supervisor')
          ->assertSessionHas('panel_exito');

        $ticket->refresh();
        $this->assertSame(Estado::EN_ATENCION, (int) $ticket->id_estado);
        $this->assertSame((int) $tecnicoJuan->id, (int) $ticket->id_tecnico_asignado);

        // 3. Bloquear resolución por otro técnico no asignado (403)
        $this->actingAs($tecnicoRodrigo)->post('/panel/tickets/resolver', [
            'ticket_id' => $ticket->id,
            'diagnostico' => 'Diagnóstico de técnico no asignado',
            'solucion_aplicada' => 'Solución de técnico no asignado',
            'id_estado' => Estado::RESUELTO,
        ])->assertStatus(403);

        // 4. Bloquear resolución sin diagnóstico ni solución
        $this->actingAs($tecnicoJuan)->post('/panel/tickets/resolver', [
            'ticket_id' => $ticket->id,
            'diagnostico' => '',
            'solucion_aplicada' => '',
            'id_estado' => Estado::RESUELTO,
        ])->assertRedirect(route('panel') . '#modulo-tecnico')
          ->assertSessionHas('flash_error');

        $ticket->refresh();
        $this->assertSame(Estado::EN_ATENCION, (int) $ticket->id_estado);

        // 5. Resolver con diagnóstico y solución: En Atención -> Resuelto
        $this->actingAs($tecnicoJuan)->post('/panel/tickets/resolver', [
            'ticket_id' => $ticket->id,
            'diagnostico' => 'Usuario no pertenecía al grupo GRP-ACTAS-ESCRITURA en LDAP.',
            'solucion_aplicada' => 'Se agregó la cuenta al grupo autorizado y se validó el acceso.',
            'comentario' => 'Acceso verificado con el solicitante.',
            'id_estado' => Estado::RESUELTO,
        ])->assertRedirect(route('panel') . '#modulo-tecnico')
          ->assertSessionHas('panel_exito');

        $ticket->refresh();
        $this->assertSame(Estado::RESUELTO, (int) $ticket->id_estado);
        $this->assertTrue(DiagnosticoSolucion::where('id_ticket', $ticket->id)->exists());

        // 6. Bloquear devolución Resuelto -> En Atención sin comentario obligatorio
        $this->actingAs($supervisor)->post('/panel/tickets/cerrar', [
            'ticket_id' => $ticket->id,
            'accion' => 'devolver',
            'comentario' => '',
        ])->assertRedirect(route('panel') . '#modulo-supervisor')
          ->assertSessionHas('flash_error');

        $ticket->refresh();
        $this->assertSame(Estado::RESUELTO, (int) $ticket->id_estado);

        // 7. Cerrar definitivamente: Resuelto -> Cerrado con fechaCierre
        $this->actingAs($supervisor)->post('/panel/tickets/cerrar', [
            'ticket_id' => $ticket->id,
            'accion' => 'cerrar',
        ])->assertRedirect(route('panel') . '#modulo-supervisor')
          ->assertSessionHas('panel_exito');

        $ticket->refresh();
        $this->assertSame(Estado::CERRADO, (int) $ticket->id_estado);
        $this->assertNotNull($ticket->fechaCierre);
    }

    public function test_rate_limit_progresivo_tras_cinco_intentos_fallidos_de_login(): void
    {
        $correo = 'tecnico@institucion.edu.pe';
        $hash = hash('sha256', '127.0.0.1|' . $correo);
        RateLimiter::clear('login:attempts:' . $hash);
        RateLimiter::clear('login:lock:' . $hash);
        RateLimiter::clear('login:level:' . $hash);

        try {
            // Primeros 4 intentos fallidos: muestran error sin bloqueo
            for ($i = 1; $i <= 4; $i++) {
                $resp = $this->post('/login', [
                    'correo' => $correo,
                    'clave' => 'clave_incorrecta_' . $i,
                ]);
                $resp->assertRedirect(route('login'));
                $resp->assertSessionMissing('flash_bloqueo_segundos');
                $this->assertGuest();
            }

            // 5.º intento fallido: activa bloqueo nivel 1 (30 s)
            $quinto = $this->post('/login', [
                'correo' => $correo,
                'clave' => 'clave_incorrecta_5',
            ]);
            $quinto->assertRedirect(route('login'));
            $quinto->assertSessionHas('flash_bloqueo_segundos', 30);
            $quinto->assertSessionHas('flash_error_titulo', 'Acceso bloqueado temporalmente');

            // 6.º intento bloqueado incluso con la contraseña correcta
            $sexto = $this->post('/login', [
                'correo' => $correo,
                'clave' => 'password',
            ]);
            $sexto->assertRedirect(route('login'));
            $sexto->assertSessionHas('flash_error_titulo', 'Acceso bloqueado temporalmente');
            $this->assertGuest();
        } finally {
            RateLimiter::clear('login:attempts:' . $hash);
            RateLimiter::clear('login:lock:' . $hash);
            RateLimiter::clear('login:level:' . $hash);
        }
    }

    public function test_registro_publico_fuerza_rol_solicitante(): void
    {
        $email = 'solicitante.auto.test@institucion.edu.pe';

        $this->post('/registro', [
            'nombre' => 'Elena',
            'apellido' => 'Campos',
            'email' => $email,
            'password' => 'ClaveSegura123',
            'password_confirm' => 'ClaveSegura123',
            'id_Rol' => Rol::ADMINISTRADOR, // Intento de escalación ignorado
        ])->assertRedirect(route('panel'));

        $creado = Usuario::where('email', $email)->first();
        $this->assertNotNull($creado);
        $this->assertSame(Rol::SOLICITANTE, (int) $creado->id_Rol);
        $this->assertAuthenticatedAs($creado);
    }

    public function test_panel_carga_para_los_cuatro_roles_y_error_404_usa_vista_toto(): void
    {
        $correos = [
            'carlos.mendoza@institucion.edu.pe', // Solicitante
            'diego.salazar@institucion.edu.pe',  // Supervisor
            'tecnico@institucion.edu.pe',        // Técnico
            'lucia.paredes@institucion.edu.pe',  // Administrador
        ];

        foreach ($correos as $correo) {
            $user = Usuario::where('email', $correo)->firstOrFail();
            $this->actingAs($user)
                ->get('/panel')
                ->assertStatus(200)
                ->assertSee('HelpDesk');
        }

        $this->get('/ruta-inexistente-prueba-404')
            ->assertStatus(404)
            ->assertSee('toto-error-hero');
    }

    public function test_comentarios_de_seguimiento_sin_cerrar_ticket_y_control_de_propiedad(): void
    {
        $tecnicoJuan = Usuario::where('email', 'tecnico@institucion.edu.pe')->firstOrFail();
        $tecnicoRodrigo = Usuario::where('email', 'rodrigo.benitez@institucion.edu.pe')->firstOrFail();
        $solicitante = Usuario::where('email', 'carlos.mendoza@institucion.edu.pe')->firstOrFail();

        $ticketEnAtencion = Ticket::where('codigo_ticket', 'TCK-0005')->firstOrFail(); // En Atención, asignado a Juan
        $ticketCerrado = Ticket::where('id_estado', Estado::CERRADO)->firstOrFail();

        // 1. Solicitante bloqueado (403)
        $this->actingAs($solicitante)->post('/panel/tickets/comentar', [
            'ticket_id' => $ticketEnAtencion->id,
            'comentario' => 'Comentario no autorizado desde solicitante.',
        ])->assertStatus(403);

        // 2. Técnico distinto al asignado bloqueado (403)
        $this->actingAs($tecnicoRodrigo)->post('/panel/tickets/comentar', [
            'ticket_id' => $ticketEnAtencion->id,
            'comentario' => 'Comentario de técnico no asignado.',
        ])->assertStatus(403);

        // 3. Técnico asignado comenta sin cambiar el estado (En Atención -> En Atención)
        $conteoAntes = HistorialEstado::where('id_ticket', $ticketEnAtencion->id)->count();
        $this->actingAs($tecnicoJuan)->post('/panel/tickets/comentar', [
            'ticket_id' => $ticketEnAtencion->id,
            'comentario' => 'Se coordinó prueba de conexión en el aula 204 a las 15:00.',
        ])->assertRedirect(route('panel') . '#modulo-tecnico')
          ->assertSessionHas('panel_exito');

        $ticketEnAtencion->refresh();
        $this->assertSame(Estado::EN_ATENCION, (int) $ticketEnAtencion->id_estado);
        $this->assertSame($conteoAntes + 1, HistorialEstado::where('id_ticket', $ticketEnAtencion->id)->count());

        $ultimoHist = HistorialEstado::where('id_ticket', $ticketEnAtencion->id)->orderByDesc('id')->firstOrFail();
        $this->assertSame(Estado::EN_ATENCION, (int) $ultimoHist->id_estado_anterior);
        $this->assertSame(Estado::EN_ATENCION, (int) $ultimoHist->id_estado_nuevo);
        $this->assertSame('Se coordinó prueba de conexión en el aula 204 a las 15:00.', $ultimoHist->comentario_cambio);

        // 4. Ticket Cerrado rechaza nuevos comentarios
        $admin = Usuario::where('email', 'lucia.paredes@institucion.edu.pe')->firstOrFail();
        $this->actingAs($admin)->post('/panel/tickets/comentar', [
            'ticket_id' => $ticketCerrado->id,
            'comentario' => 'Intento de comentar un ticket cerrado.',
        ])->assertRedirect(route('panel') . '#modulo-tecnico')
          ->assertSessionHas('flash_error');
    }

    public function test_edicion_crud_usuarios_y_catalogos_con_rbac_y_proteccion_auto_rol(): void
    {
        $admin = Usuario::where('email', 'lucia.paredes@institucion.edu.pe')->firstOrFail();
        $supervisor = Usuario::where('email', 'diego.salazar@institucion.edu.pe')->firstOrFail();
        $solicitante = Usuario::where('email', 'carlos.mendoza@institucion.edu.pe')->firstOrFail();

        $servicio = Servicio::firstOrFail();
        $categoria = Categoria::firstOrFail();
        $prioridad = Prioridad::firstOrFail();

        // 1. Bloqueo RBAC (403) para Supervisor y Solicitante en rutas PUT de administración
        $this->actingAs($supervisor)->put('/panel/usuarios/' . $solicitante->id, [
            'nombre' => 'NoPermitido',
            'apellido' => 'Test',
            'id_rol' => Rol::SOLICITANTE,
        ])->assertStatus(403);

        $this->actingAs($supervisor)->put('/panel/catalogos/servicios/' . $servicio->id, [
            'nombre_servicio' => 'Servicio Editado Sin Permiso',
        ])->assertStatus(403);

        // 2. Admin no puede degradar su propio rol mientras está logueado
        $this->actingAs($admin)->put('/panel/usuarios/' . $admin->id, [
            'nombre' => $admin->nombre,
            'apellido' => $admin->apellido,
            'id_rol' => Rol::SOLICITANTE,
        ])->assertRedirect(route('panel') . '#modulo-usuarios')
          ->assertSessionHas('flash_error');

        $admin->refresh();
        $this->assertSame(Rol::ADMINISTRADOR, (int) $admin->id_Rol);

        // 3. Edición válida de Usuario
        $this->actingAs($admin)->put('/panel/usuarios/' . $solicitante->id, [
            'nombre' => 'Carlos Alberto',
            'apellido' => 'Mendoza Quispe',
            'telefono' => '943555666',
            'id_rol' => Rol::SOLICITANTE,
        ])->assertRedirect(route('panel') . '#modulo-usuarios')
          ->assertSessionHas('panel_exito');

        $solicitante->refresh();
        $this->assertSame('Carlos Alberto', $solicitante->nombre);
        $this->assertSame('943555666', $solicitante->telefono);

        // 4. Edición válida de Servicio
        $this->actingAs($admin)->put('/panel/catalogos/servicios/' . $servicio->id, [
            'nombre_servicio' => 'Cuentas y Accesos TI',
            'descripcion_servicio' => 'Gestión actualizada de cuentas institucionales y LDAP.',
        ])->assertRedirect(route('panel') . '#modulo-catalogos')
          ->assertSessionHas('panel_exito');

        $servicio->refresh();
        $this->assertSame('Cuentas y Accesos TI', $servicio->nombre);

        // 5. Edición válida de Categoría
        $this->actingAs($admin)->put('/panel/catalogos/categorias/' . $categoria->id, [
            'id_servicio' => $categoria->id_servicios,
            'nombre_categoria' => 'Restablecimiento de clave institucional',
            'descripcion_categoria' => 'Recuperación de acceso en directorio institucional.',
        ])->assertRedirect(route('panel') . '#modulo-catalogos')
          ->assertSessionHas('panel_exito');

        $categoria->refresh();
        $this->assertSame('Restablecimiento de clave institucional', $categoria->nombre);

        // 6. Edición válida de Prioridad
        $this->actingAs($admin)->put('/panel/catalogos/prioridades/' . $prioridad->id, [
            'nombre_prioridad' => $prioridad->nivel,
            'horas_sla' => 36,
            'color_prioridad' => '#16A34A',
        ])->assertRedirect(route('panel') . '#modulo-catalogos')
          ->assertSessionHas('panel_exito');

        $prioridad->refresh();
        $this->assertSame(36, (int) $prioridad->tiempoResolucionHoras);
        $this->assertSame('#16A34A', $prioridad->color);
    }
}
