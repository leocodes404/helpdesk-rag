<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

class DatosBaseSeeder extends Seeder
{
    public function run(): void
    {
        $passwordHash = Hash::make('password');
        $ahora = Carbon::now();

        // 1. Roles (4 registros con IDs fijos para RBAC)
        DB::table('Roles')->insert([
            ['id' => 1, 'nombre' => 'Solicitante',   'descripcion' => 'Registra incidencias y consulta el estado únicamente de sus propios tickets'],
            ['id' => 2, 'nombre' => 'Supervisor',    'descripcion' => 'Realiza triaje, asigna técnicos, supervisa la atención y cierra tickets'],
            ['id' => 3, 'nombre' => 'Tecnico',       'descripcion' => 'Atiende los tickets asignados y documenta diagnósticos y soluciones'],
            ['id' => 4, 'nombre' => 'Administrador', 'descripcion' => 'Administración integral de usuarios, roles, catálogos y auditoría'],
        ]);

        // 2. Usuarios sintéticos (13 registros - contraseña común de pruebas: password)
        DB::table('Usuarios')->insert([
            // Solicitantes (Rol 1)
            ['id' => 1,  'id_Rol' => 1, 'nombre' => 'Carlos',    'apellido' => 'Mendoza',   'email' => 'carlos.mendoza@institucion.edu.pe',   'password_hash' => $passwordHash, 'telefono' => '943111222', 'estado' => 'Activo',   'horaCreacion' => $ahora],
            ['id' => 2,  'id_Rol' => 1, 'nombre' => 'Valeria',   'apellido' => 'Quispe',    'email' => 'valeria.quispe@institucion.edu.pe',   'password_hash' => $passwordHash, 'telefono' => '943222333', 'estado' => 'Activo',   'horaCreacion' => $ahora],
            ['id' => 10, 'id_Rol' => 1, 'nombre' => 'Mateo',     'apellido' => 'Vargas',    'email' => 'mateo.vargas@institucion.edu.pe',     'password_hash' => $passwordHash, 'telefono' => '943666111', 'estado' => 'Activo',   'horaCreacion' => $ahora],
            ['id' => 11, 'id_Rol' => 1, 'nombre' => 'Camila',    'apellido' => 'Rojas',     'email' => 'camila.rojas@institucion.edu.pe',     'password_hash' => $passwordHash, 'telefono' => '943666222', 'estado' => 'Activo',   'horaCreacion' => $ahora],
            ['id' => 12, 'id_Rol' => 1, 'nombre' => 'Sebastián', 'apellido' => 'Flores',    'email' => 'sebastian.flores@institucion.edu.pe', 'password_hash' => $passwordHash, 'telefono' => '943666333', 'estado' => 'Activo',   'horaCreacion' => $ahora],
            ['id' => 13, 'id_Rol' => 1, 'nombre' => 'Gabriela',  'apellido' => 'Navarro',   'email' => 'gabriela.navarro@institucion.edu.pe', 'password_hash' => $passwordHash, 'telefono' => '943666444', 'estado' => 'Activo',   'horaCreacion' => $ahora],
            // Supervisores (Rol 2)
            ['id' => 3,  'id_Rol' => 2, 'nombre' => 'Diego',     'apellido' => 'Salazar',   'email' => 'diego.salazar@institucion.edu.pe',    'password_hash' => $passwordHash, 'telefono' => '943555666', 'estado' => 'Activo',   'horaCreacion' => $ahora],
            ['id' => 6,  'id_Rol' => 2, 'nombre' => 'Andrea',    'apellido' => 'Morales',   'email' => 'andrea.morales@institucion.edu.pe',   'password_hash' => $passwordHash, 'telefono' => '943555777', 'estado' => 'Activo',   'horaCreacion' => $ahora],
            // Técnicos TI (Rol 3: 3 activos + 1 inactivo)
            ['id' => 4,  'id_Rol' => 3, 'nombre' => 'Juan',      'apellido' => 'Alvarez',   'email' => 'tecnico@institucion.edu.pe',          'password_hash' => $passwordHash, 'telefono' => '943333444', 'estado' => 'Activo',   'horaCreacion' => $ahora],
            ['id' => 7,  'id_Rol' => 3, 'nombre' => 'Rodrigo',   'apellido' => 'Benitez',   'email' => 'rodrigo.benitez@institucion.edu.pe',  'password_hash' => $passwordHash, 'telefono' => '943444555', 'estado' => 'Activo',   'horaCreacion' => $ahora],
            ['id' => 8,  'id_Rol' => 3, 'nombre' => 'Sofía',     'apellido' => 'Herrera',   'email' => 'sofia.herrera@institucion.edu.pe',    'password_hash' => $passwordHash, 'telefono' => '943444666', 'estado' => 'Activo',   'horaCreacion' => $ahora],
            ['id' => 9,  'id_Rol' => 3, 'nombre' => 'Marco',     'apellido' => 'Gutierrez', 'email' => 'marco.gutierrez@institucion.edu.pe',  'password_hash' => $passwordHash, 'telefono' => '943444777', 'estado' => 'Inactivo', 'horaCreacion' => $ahora],
            // Administrador (Rol 4)
            ['id' => 5,  'id_Rol' => 4, 'nombre' => 'Lucía',     'apellido' => 'Paredes',   'email' => 'lucia.paredes@institucion.edu.pe',    'password_hash' => $passwordHash, 'telefono' => '943777888', 'estado' => 'Activo',   'horaCreacion' => $ahora],
        ]);

        // 3. Servicios TI (6 registros: 5 activos + 1 legado inactivo)
        DB::table('Servicios')->insert([
            ['id' => 1, 'nombre' => 'Cuentas y Accesos',      'descripcion' => 'Gestión de credenciales institucionales, LDAP, contraseñas y permisos',        'estado' => 'Activo'],
            ['id' => 2, 'nombre' => 'Correo Institucional',   'descripcion' => 'Soporte a buzones institucionales, cuotas, filtros y clientes IMAP/SMTP',     'estado' => 'Activo'],
            ['id' => 3, 'nombre' => 'Redes y Conectividad',   'descripcion' => 'Acceso Wi-Fi eduroam, red cableada de pabellones, DHCP y acceso VPN',         'estado' => 'Activo'],
            ['id' => 4, 'nombre' => 'Plataformas Académicas', 'descripcion' => 'Incidencias en Aula Virtual, intranet académica, actas y matrícula web',      'estado' => 'Activo'],
            ['id' => 5, 'nombre' => 'Equipos e Impresoras',   'descripcion' => 'Soporte a PCs de laboratorio, proyectores multimedia, software e impresoras', 'estado' => 'Activo'],
            ['id' => 6, 'nombre' => 'Telefonía IP Heredada',  'descripcion' => 'Central telefónica analógica/VoIP en retiro programado',                      'estado' => 'Inactivo'],
        ]);

        // 4. Categorías (12 registros distribuidos entre los 5 servicios activos)
        DB::table('Categorias')->insert([
            ['id' => 1,  'id_servicios' => 1, 'nombre' => 'Restablecimiento de contraseña',        'descripcion' => 'Bloqueo de cuenta LDAP o vencimiento de clave institucional',          'estado' => 'Activo'],
            ['id' => 2,  'id_servicios' => 1, 'nombre' => 'Alta o baja de permisos',               'descripcion' => 'Solicitud o revocación de accesos a módulos y repositorios',           'estado' => 'Activo'],
            ['id' => 3,  'id_servicios' => 2, 'nombre' => 'Cuota de correo llena',                 'descripcion' => 'Rechazo de correos entrantes o salientes por límite de espacio',       'estado' => 'Activo'],
            ['id' => 4,  'id_servicios' => 2, 'nombre' => 'Configuración en cliente o móvil',      'descripcion' => 'Sincronización del buzón en teléfonos Android/iOS o Outlook',          'estado' => 'Activo'],
            ['id' => 5,  'id_servicios' => 3, 'nombre' => 'Sin acceso a Wi-Fi / eduroam',          'descripcion' => 'Falla de conexión inalámbrica, autenticación 802.1X o DHCP',           'estado' => 'Activo'],
            ['id' => 6,  'id_servicios' => 3, 'nombre' => 'Lentitud o intermitencia de red',       'descripcion' => 'Cortes temporales, alta latencia o pérdida de paquetes',               'estado' => 'Activo'],
            ['id' => 7,  'id_servicios' => 3, 'nombre' => 'Acceso VPN y red de laboratorios',      'descripcion' => 'Configuración y autenticación de túnel VPN institucional',             'estado' => 'Activo'],
            ['id' => 8,  'id_servicios' => 4, 'nombre' => 'Error en Aula Virtual o Matrícula',     'descripcion' => 'Errores HTTP 500, fallos de envío de evaluaciones o matrícula',        'estado' => 'Activo'],
            ['id' => 9,  'id_servicios' => 4, 'nombre' => 'Consulta funcional de Intranet',        'descripcion' => 'Dudas operativas sobre constancias, reportes y navegación',            'estado' => 'Activo'],
            ['id' => 10, 'id_servicios' => 5, 'nombre' => 'Impresoras en red y cola de impresión', 'descripcion' => 'Impresoras sin conexión, atascos o servicio Spooler detenido',         'estado' => 'Activo'],
            ['id' => 11, 'id_servicios' => 5, 'nombre' => 'Software académico y licencias',        'descripcion' => 'Instalación de IDEs, conflictos de puertos o licencias flotantes',     'estado' => 'Activo'],
            ['id' => 12, 'id_servicios' => 5, 'nombre' => 'Falla de hardware o proyector en aula', 'descripcion' => 'Equipos sin arranque, fallas de señal HDMI o periféricos',             'estado' => 'Activo'],
        ]);

        // 5. Prioridades (4 niveles con SLA y colores)
        DB::table('Prioridades')->insert([
            ['id' => 1, 'nivel' => 'Baja',    'tiempoResolucionHoras' => 48, 'color' => '#22C55E', 'estado' => 'Activo'],
            ['id' => 2, 'nivel' => 'Media',   'tiempoResolucionHoras' => 24, 'color' => '#EAB308', 'estado' => 'Activo'],
            ['id' => 3, 'nivel' => 'Alta',    'tiempoResolucionHoras' => 8,  'color' => '#F97316', 'estado' => 'Activo'],
            ['id' => 4, 'nivel' => 'Crítica', 'tiempoResolucionHoras' => 4,  'color' => '#EF4444', 'estado' => 'Activo'],
        ]);

        // 6. Estados (4 estados del ciclo de vida del ticket)
        DB::table('Estados')->insert([
            ['id' => 1, 'nombre' => 'Registrado'],
            ['id' => 2, 'nombre' => 'En Atención'],
            ['id' => 3, 'nombre' => 'Resuelto'],
            ['id' => 4, 'nombre' => 'Cerrado'],
        ]);

        // 7. Tickets sintéticos (14 registros: TCK-0001 a TCK-0014)
        DB::table('Tickets')->insert([
            [
                'id' => 1, 'codigo_ticket' => 'TCK-0001', 'id_Solicitante' => 10, 'id_tecnico_asignado' => null,
                'id_servicio' => 1, 'id_categoria' => 2, 'id_prioridad' => 2, 'id_estado' => 1,
                'titulo' => 'Solicitud de acceso al repositorio de actas de facultad',
                'descripcion' => 'Requiero habilitación de permisos de lectura y carga en el repositorio compartido de actas académicas para el ciclo vigente. Mi correo es mateo.vargas@institucion.edu.pe.',
                'posibleCausa' => 'Falta de membresía en el grupo de seguridad del directorio compartido',
                'horaCreacion' => $ahora->copy()->subHours(4), 'horaModificar' => null, 'fechaCierre' => null,
            ],
            [
                'id' => 2, 'codigo_ticket' => 'TCK-0002', 'id_Solicitante' => 11, 'id_tecnico_asignado' => null,
                'id_servicio' => 5, 'id_categoria' => 12, 'id_prioridad' => 3, 'id_estado' => 1,
                'titulo' => 'Proyector del aula 304 no detecta señal HDMI',
                'descripcion' => 'Al conectar la laptop docente al cable HDMI instalado en el aula 304, el proyector muestra mensaje Sin señal incluso cambiando de fuente de entrada.',
                'posibleCausa' => 'Cable HDMI deteriorado o puerto de entrada deshabilitado en el proyector',
                'horaCreacion' => $ahora->copy()->subHours(2), 'horaModificar' => null, 'fechaCierre' => null,
            ],
            [
                'id' => 3, 'codigo_ticket' => 'TCK-0003', 'id_Solicitante' => 12, 'id_tecnico_asignado' => null,
                'id_servicio' => 4, 'id_categoria' => 8, 'id_prioridad' => 4, 'id_estado' => 1,
                'titulo' => 'Error 500 al subir entrega de examen en Aula Virtual',
                'descripcion' => 'Al intentar adjuntar el archivo PDF de la evaluación parcial en el Aula Virtual aparece error interno 500 y se reinicia la sesión del navegador.',
                'posibleCausa' => 'Conflicto de sesión SSO o límite de carga en el servidor web académico',
                'horaCreacion' => $ahora->copy()->subMinutes(45), 'horaModificar' => null, 'fechaCierre' => null,
            ],
            [
                'id' => 4, 'codigo_ticket' => 'TCK-0004', 'id_Solicitante' => 1, 'id_tecnico_asignado' => 4,
                'id_servicio' => 1, 'id_categoria' => 1, 'id_prioridad' => 3, 'id_estado' => 2,
                'titulo' => 'No puedo ingresar al portal institucional por cuenta bloqueada',
                'descripcion' => 'Desde esta mañana el portal institucional rechaza mi clave indicando credenciales inválidas. Soy Carlos Mendoza, código 0202419999, correo carlos.mendoza@institucion.edu.pe y teléfono 943111222.',
                'posibleCausa' => 'Bloqueo temporal en LDAP tras múltiples intentos fallidos o expiración semestral',
                'horaCreacion' => $ahora->copy()->subHours(48), 'horaModificar' => $ahora->copy()->subHours(47), 'fechaCierre' => null,
            ],
            [
                'id' => 5, 'codigo_ticket' => 'TCK-0005', 'id_Solicitante' => 2, 'id_tecnico_asignado' => 4,
                'id_servicio' => 3, 'id_categoria' => 5, 'id_prioridad' => 3, 'id_estado' => 2,
                'titulo' => 'Sin conexión Wi-Fi eduroam en el Laboratorio 2',
                'descripcion' => 'Las estaciones y laptops del Laboratorio 2 detectan la red Wi-Fi eduroam, pero quedan en estado Sin acceso a Internet y obtienen dirección IP 169.254.x.x.',
                'posibleCausa' => 'Saturación del Access Point o agotamiento temporal del pool DHCP en la VLAN de laboratorios',
                'horaCreacion' => $ahora->copy()->subHours(42), 'horaModificar' => $ahora->copy()->subHours(41), 'fechaCierre' => null,
            ],
            [
                'id' => 6, 'codigo_ticket' => 'TCK-0006', 'id_Solicitante' => 13, 'id_tecnico_asignado' => 4,
                'id_servicio' => 5, 'id_categoria' => 10, 'id_prioridad' => 2, 'id_estado' => 2,
                'titulo' => 'Impresora de Secretaría Académica figura sin conexión y retiene cola',
                'descripcion' => 'Los documentos enviados a la impresora compartida de Secretaría Académica quedan atascados en la cola de impresión y el equipo figura Sin conexión en tres PCs.',
                'posibleCausa' => 'Servicio Cola de impresión (Spooler) bloqueado o trabajo corrupto en la cola',
                'horaCreacion' => $ahora->copy()->subHours(29), 'horaModificar' => $ahora->copy()->subHours(28), 'fechaCierre' => null,
            ],
            [
                'id' => 7, 'codigo_ticket' => 'TCK-0007', 'id_Solicitante' => 10, 'id_tecnico_asignado' => 7,
                'id_servicio' => 3, 'id_categoria' => 7, 'id_prioridad' => 3, 'id_estado' => 2,
                'titulo' => 'Falla de autenticación VPN para acceso remoto al servidor de pruebas',
                'descripcion' => 'Al iniciar sesión en el cliente VPN institucional desde domicilio para acceder al servidor de prácticas, la conexión se corta con error de certificado o credenciales.',
                'posibleCausa' => 'Perfil VPN desactualizado o cuenta sin permiso de grupo VPN remoto',
                'horaCreacion' => $ahora->copy()->subHours(26), 'horaModificar' => $ahora->copy()->subHours(25), 'fechaCierre' => null,
            ],
            [
                'id' => 8, 'codigo_ticket' => 'TCK-0008', 'id_Solicitante' => 1, 'id_tecnico_asignado' => 4,
                'id_servicio' => 2, 'id_categoria' => 3, 'id_prioridad' => 2, 'id_estado' => 3,
                'titulo' => 'Bandeja de correo institucional al 99% y rechazo de mensajes',
                'descripcion' => 'Desde ayer por la tarde no recibo correos entrantes y los remitentes reciben rebote indicando buzón lleno por cuota excedida.',
                'posibleCausa' => 'Acumulación de correos con adjuntos mayores a 10 MB y papelera sin vaciar',
                'horaCreacion' => $ahora->copy()->subHours(96), 'horaModificar' => $ahora->copy()->subHours(90), 'fechaCierre' => $ahora->copy()->subHours(90),
            ],
            [
                'id' => 9, 'codigo_ticket' => 'TCK-0009', 'id_Solicitante' => 11, 'id_tecnico_asignado' => 8,
                'id_servicio' => 5, 'id_categoria' => 11, 'id_prioridad' => 2, 'id_estado' => 3,
                'titulo' => 'Conflicto de puerto 3306 en MySQL de Laragon en Laboratorio 4',
                'descripcion' => 'Al encender servicios en Laragon en las PCs 08 y 09 del Laboratorio 4, Apache inicia normal pero MySQL falla indicando que el puerto 3306 ya está en uso.',
                'posibleCausa' => 'Instancia previa de MySQL registrada como servicio de Windows en segundo plano',
                'horaCreacion' => $ahora->copy()->subHours(92), 'horaModificar' => $ahora->copy()->subHours(80), 'fechaCierre' => $ahora->copy()->subHours(80),
            ],
            [
                'id' => 10, 'codigo_ticket' => 'TCK-0010', 'id_Solicitante' => 12, 'id_tecnico_asignado' => 7,
                'id_servicio' => 3, 'id_categoria' => 6, 'id_prioridad' => 3, 'id_estado' => 3,
                'titulo' => 'Caídas intermitentes de red cableada en Pabellón de Sistemas',
                'descripcion' => 'Durante las clases prácticas se registran microcortes de 20 a 30 segundos en la red cableada del segundo piso del Pabellón de Sistemas.',
                'posibleCausa' => 'Bucle de capa 2 o interfaz con negociación dúplex inconsistente en el switch de piso',
                'horaCreacion' => $ahora->copy()->subHours(78), 'horaModificar' => $ahora->copy()->subHours(70), 'fechaCierre' => $ahora->copy()->subHours(70),
            ],
            [
                'id' => 11, 'codigo_ticket' => 'TCK-0011', 'id_Solicitante' => 1, 'id_tecnico_asignado' => 4,
                'id_servicio' => 2, 'id_categoria' => 4, 'id_prioridad' => 1, 'id_estado' => 4,
                'titulo' => 'Sincronización IMAP del correo institucional en teléfono Android',
                'descripcion' => 'Necesito configurar mi correo institucional en la aplicación de correo de mi teléfono Android; al ingresar los datos me arroja error de servidor entrante.',
                'posibleCausa' => 'Puertos IMAP/SMTP configurados sin cifrado SSL/TLS obligatorio',
                'horaCreacion' => $ahora->copy()->subHours(216), 'horaModificar' => $ahora->copy()->subHours(204), 'fechaCierre' => $ahora->copy()->subHours(204),
            ],
            [
                'id' => 12, 'codigo_ticket' => 'TCK-0012', 'id_Solicitante' => 2, 'id_tecnico_asignado' => 8,
                'id_servicio' => 4, 'id_categoria' => 9, 'id_prioridad' => 1, 'id_estado' => 4,
                'titulo' => 'Descarga de constancia de matrícula bloqueada por ventana emergente',
                'descripcion' => 'Al presionar el botón Generar Constancia PDF en la Intranet Académica la página no descarga ningún documento.',
                'posibleCausa' => 'Bloqueador de ventanas emergentes del navegador impidiendo la apertura del PDF',
                'horaCreacion' => $ahora->copy()->subHours(192), 'horaModificar' => $ahora->copy()->subHours(184), 'fechaCierre' => $ahora->copy()->subHours(184),
            ],
            [
                'id' => 13, 'codigo_ticket' => 'TCK-0013', 'id_Solicitante' => 13, 'id_tecnico_asignado' => 4,
                'id_servicio' => 1, 'id_categoria' => 1, 'id_prioridad' => 2, 'id_estado' => 4,
                'titulo' => 'Contraseña institucional vencida al iniciar semestre académico',
                'descripcion' => 'Al intentar entrar al sistema de registro de notas aparece aviso de contraseña caducada y el enlace de cambio no me permite reutilizar la clave anterior.',
                'posibleCausa' => 'Política semestral de expiración y restricción de historial de contraseñas en LDAP',
                'horaCreacion' => $ahora->copy()->subHours(144), 'horaModificar' => $ahora->copy()->subHours(140), 'fechaCierre' => $ahora->copy()->subHours(140),
            ],
            [
                'id' => 14, 'codigo_ticket' => 'TCK-0014', 'id_Solicitante' => 10, 'id_tecnico_asignado' => 7,
                'id_servicio' => 5, 'id_categoria' => 12, 'id_prioridad' => 4, 'id_estado' => 4,
                'titulo' => 'Estación de trabajo docente sin arranque tras corte eléctrico',
                'descripcion' => 'Luego de una breve interrupción de energía en el pabellón, la PC del escritorio docente en el aula 201 no enciende ni muestra LED de energía.',
                'posibleCausa' => 'Fuente de poder protegida en modo bloqueo térmico o supresor de picos disparado',
                'horaCreacion' => $ahora->copy()->subHours(120), 'horaModificar' => $ahora->copy()->subHours(117), 'fechaCierre' => $ahora->copy()->subHours(117),
            ],
        ]);

        // 8. HistorialEstados (36 eventos usando NULL -> Registrado en el alta inicial)
        DB::table('HistorialEstados')->insert([
            ['id' => 1,  'id_ticket' => 1,  'id_usuario_accion' => 10, 'id_estado_anterior' => null, 'id_estado_nuevo' => 1, 'comentario_cambio' => 'Registro inicial de la incidencia desde el portal web', 'hora_creacion' => $ahora->copy()->subHours(4)],
            ['id' => 2,  'id_ticket' => 2,  'id_usuario_accion' => 11, 'id_estado_anterior' => null, 'id_estado_nuevo' => 1, 'comentario_cambio' => 'Registro inicial de la incidencia desde el portal web', 'hora_creacion' => $ahora->copy()->subHours(2)],
            ['id' => 3,  'id_ticket' => 3,  'id_usuario_accion' => 12, 'id_estado_anterior' => null, 'id_estado_nuevo' => 1, 'comentario_cambio' => 'Registro inicial de la incidencia desde el portal web', 'hora_creacion' => $ahora->copy()->subMinutes(45)],

            ['id' => 4,  'id_ticket' => 4,  'id_usuario_accion' => 1,  'id_estado_anterior' => null, 'id_estado_nuevo' => 1, 'comentario_cambio' => 'Registro inicial de la incidencia desde el portal web', 'hora_creacion' => $ahora->copy()->subHours(48)],
            ['id' => 5,  'id_ticket' => 4,  'id_usuario_accion' => 3,  'id_estado_anterior' => 1,    'id_estado_nuevo' => 2, 'comentario_cambio' => 'Ticket asignado al técnico Juan Alvarez (ID #4) con prioridad Alta', 'hora_creacion' => $ahora->copy()->subHours(47)],

            ['id' => 6,  'id_ticket' => 5,  'id_usuario_accion' => 2,  'id_estado_anterior' => null, 'id_estado_nuevo' => 1, 'comentario_cambio' => 'Registro inicial de la incidencia desde el portal web', 'hora_creacion' => $ahora->copy()->subHours(42)],
            ['id' => 7,  'id_ticket' => 5,  'id_usuario_accion' => 3,  'id_estado_anterior' => 1,    'id_estado_nuevo' => 2, 'comentario_cambio' => 'Ticket asignado al técnico Juan Alvarez (ID #4) con prioridad Alta', 'hora_creacion' => $ahora->copy()->subHours(41)],

            ['id' => 8,  'id_ticket' => 6,  'id_usuario_accion' => 13, 'id_estado_anterior' => null, 'id_estado_nuevo' => 1, 'comentario_cambio' => 'Registro inicial de la incidencia desde el portal web', 'hora_creacion' => $ahora->copy()->subHours(29)],
            ['id' => 9,  'id_ticket' => 6,  'id_usuario_accion' => 6,  'id_estado_anterior' => 1,    'id_estado_nuevo' => 2, 'comentario_cambio' => 'Ticket asignado al técnico Juan Alvarez (ID #4) con prioridad Media', 'hora_creacion' => $ahora->copy()->subHours(28)],

            ['id' => 10, 'id_ticket' => 7,  'id_usuario_accion' => 10, 'id_estado_anterior' => null, 'id_estado_nuevo' => 1, 'comentario_cambio' => 'Registro inicial de la incidencia desde el portal web', 'hora_creacion' => $ahora->copy()->subHours(26)],
            ['id' => 11, 'id_ticket' => 7,  'id_usuario_accion' => 6,  'id_estado_anterior' => 1,    'id_estado_nuevo' => 2, 'comentario_cambio' => 'Ticket asignado al técnico Rodrigo Benitez (ID #7) con prioridad Alta', 'hora_creacion' => $ahora->copy()->subHours(25)],

            ['id' => 12, 'id_ticket' => 8,  'id_usuario_accion' => 1,  'id_estado_anterior' => null, 'id_estado_nuevo' => 1, 'comentario_cambio' => 'Registro inicial de la incidencia desde el portal web', 'hora_creacion' => $ahora->copy()->subHours(96)],
            ['id' => 13, 'id_ticket' => 8,  'id_usuario_accion' => 3,  'id_estado_anterior' => 1,    'id_estado_nuevo' => 2, 'comentario_cambio' => 'Ticket asignado al técnico Juan Alvarez (ID #4) con prioridad Media', 'hora_creacion' => $ahora->copy()->subHours(95)],
            ['id' => 14, 'id_ticket' => 8,  'id_usuario_accion' => 4,  'id_estado_anterior' => 2,    'id_estado_nuevo' => 3, 'comentario_cambio' => 'Diagnóstico: Buzón al 99% de cuota | Nota: Se archivaron adjuntos >10 MB y se vació papelera', 'hora_creacion' => $ahora->copy()->subHours(90)],

            ['id' => 15, 'id_ticket' => 9,  'id_usuario_accion' => 11, 'id_estado_anterior' => null, 'id_estado_nuevo' => 1, 'comentario_cambio' => 'Registro inicial de la incidencia desde el portal web', 'hora_creacion' => $ahora->copy()->subHours(92)],
            ['id' => 16, 'id_ticket' => 9,  'id_usuario_accion' => 6,  'id_estado_anterior' => 1,    'id_estado_nuevo' => 2, 'comentario_cambio' => 'Ticket asignado a la técnica Sofía Herrera (ID #8) con prioridad Media', 'hora_creacion' => $ahora->copy()->subHours(90)],
            ['id' => 17, 'id_ticket' => 9,  'id_usuario_accion' => 8,  'id_estado_anterior' => 2,    'id_estado_nuevo' => 3, 'comentario_cambio' => 'Diagnóstico: Servicio MySQL80 previo ocupando puerto 3306 | Nota: Servicio detenido y Laragon validado', 'hora_creacion' => $ahora->copy()->subHours(80)],

            ['id' => 18, 'id_ticket' => 10, 'id_usuario_accion' => 12, 'id_estado_anterior' => null, 'id_estado_nuevo' => 1, 'comentario_cambio' => 'Registro inicial de la incidencia desde el portal web', 'hora_creacion' => $ahora->copy()->subHours(78)],
            ['id' => 19, 'id_ticket' => 10, 'id_usuario_accion' => 3,  'id_estado_anterior' => 1,    'id_estado_nuevo' => 2, 'comentario_cambio' => 'Ticket asignado al técnico Rodrigo Benitez (ID #7) con prioridad Alta', 'hora_creacion' => $ahora->copy()->subHours(77)],
            ['id' => 20, 'id_ticket' => 10, 'id_usuario_accion' => 7,  'id_estado_anterior' => 2,    'id_estado_nuevo' => 3, 'comentario_cambio' => 'Diagnóstico: Puerto uplink con errores CRC en switch piso 2 | Nota: Patch cord reemplazado y enlace estable', 'hora_creacion' => $ahora->copy()->subHours(70)],

            ['id' => 21, 'id_ticket' => 11, 'id_usuario_accion' => 1,  'id_estado_anterior' => null, 'id_estado_nuevo' => 1, 'comentario_cambio' => 'Registro inicial de la incidencia desde el portal web', 'hora_creacion' => $ahora->copy()->subHours(216)],
            ['id' => 22, 'id_ticket' => 11, 'id_usuario_accion' => 3,  'id_estado_anterior' => 1,    'id_estado_nuevo' => 2, 'comentario_cambio' => 'Ticket asignado al técnico Juan Alvarez (ID #4) con prioridad Baja', 'hora_creacion' => $ahora->copy()->subHours(214)],
            ['id' => 23, 'id_ticket' => 11, 'id_usuario_accion' => 4,  'id_estado_anterior' => 2,    'id_estado_nuevo' => 3, 'comentario_cambio' => 'Diagnóstico: Parámetros IMAP/SMTP sin TLS | Nota: Configurados puertos 993 SSL y 587 STARTTLS', 'hora_creacion' => $ahora->copy()->subHours(206)],
            ['id' => 24, 'id_ticket' => 11, 'id_usuario_accion' => 3,  'id_estado_anterior' => 3,    'id_estado_nuevo' => 4, 'comentario_cambio' => 'Cierre definitivo validado por supervisión tras conformidad del solicitante', 'hora_creacion' => $ahora->copy()->subHours(204)],

            ['id' => 25, 'id_ticket' => 12, 'id_usuario_accion' => 2,  'id_estado_anterior' => null, 'id_estado_nuevo' => 1, 'comentario_cambio' => 'Registro inicial de la incidencia desde el portal web', 'hora_creacion' => $ahora->copy()->subHours(192)],
            ['id' => 26, 'id_ticket' => 12, 'id_usuario_accion' => 6,  'id_estado_anterior' => 1,    'id_estado_nuevo' => 2, 'comentario_cambio' => 'Ticket asignado a la técnica Sofía Herrera (ID #8) con prioridad Baja', 'hora_creacion' => $ahora->copy()->subHours(190)],
            ['id' => 27, 'id_ticket' => 12, 'id_usuario_accion' => 8,  'id_estado_anterior' => 2,    'id_estado_nuevo' => 3, 'comentario_cambio' => 'Diagnóstico: Bloqueo de pop-ups en Chrome | Nota: Se habilitó excepción para dominio institucional', 'hora_creacion' => $ahora->copy()->subHours(186)],
            ['id' => 28, 'id_ticket' => 12, 'id_usuario_accion' => 6,  'id_estado_anterior' => 3,    'id_estado_nuevo' => 4, 'comentario_cambio' => 'Cierre definitivo validado por supervisión; constancia descargada correctamente', 'hora_creacion' => $ahora->copy()->subHours(184)],

            ['id' => 29, 'id_ticket' => 13, 'id_usuario_accion' => 13, 'id_estado_anterior' => null, 'id_estado_nuevo' => 1, 'comentario_cambio' => 'Registro inicial de la incidencia desde el portal web', 'hora_creacion' => $ahora->copy()->subHours(144)],
            ['id' => 30, 'id_ticket' => 13, 'id_usuario_accion' => 3,  'id_estado_anterior' => 1,    'id_estado_nuevo' => 2, 'comentario_cambio' => 'Ticket asignado al técnico Juan Alvarez (ID #4) con prioridad Media', 'hora_creacion' => $ahora->copy()->subHours(143)],
            ['id' => 31, 'id_ticket' => 13, 'id_usuario_accion' => 4,  'id_estado_anterior' => 2,    'id_estado_nuevo' => 3, 'comentario_cambio' => 'Diagnóstico: Política semestral de contraseña vencida en LDAP | Nota: Clave temporal generada y renovada', 'hora_creacion' => $ahora->copy()->subHours(141)],
            ['id' => 32, 'id_ticket' => 13, 'id_usuario_accion' => 3,  'id_estado_anterior' => 3,    'id_estado_nuevo' => 4, 'comentario_cambio' => 'Cierre definitivo validado por supervisión; acceso confirmado', 'hora_creacion' => $ahora->copy()->subHours(140)],

            ['id' => 33, 'id_ticket' => 14, 'id_usuario_accion' => 10, 'id_estado_anterior' => null, 'id_estado_nuevo' => 1, 'comentario_cambio' => 'Registro inicial de la incidencia desde el portal web', 'hora_creacion' => $ahora->copy()->subHours(120)],
            ['id' => 34, 'id_ticket' => 14, 'id_usuario_accion' => 6,  'id_estado_anterior' => 1,    'id_estado_nuevo' => 2, 'comentario_cambio' => 'Ticket asignado al técnico Rodrigo Benitez (ID #7) con prioridad Crítica', 'hora_creacion' => $ahora->copy()->subHours(119)],
            ['id' => 35, 'id_ticket' => 14, 'id_usuario_accion' => 7,  'id_estado_anterior' => 2,    'id_estado_nuevo' => 3, 'comentario_cambio' => 'Diagnóstico: Regleta con disyuntor térmico activado tras corte eléctrico | Nota: Estabilizador restablecido y POST verificado', 'hora_creacion' => $ahora->copy()->subHours(118)],
            ['id' => 36, 'id_ticket' => 14, 'id_usuario_accion' => 6,  'id_estado_anterior' => 3,    'id_estado_nuevo' => 4, 'comentario_cambio' => 'Cierre definitivo validado por supervisión; aula operativa para clases', 'hora_creacion' => $ahora->copy()->subHours(117)],
        ]);

        // 9. DiagnosticoSoluciones (7 registros para tickets Resuelto y Cerrado)
        DB::table('DiagnosticoSoluciones')->insert([
            [
                'id' => 1, 'id_ticket' => 8, 'id_tecnico' => 4,
                'diagnostico_tecnico' => 'El buzón institucional alcanzó el 99 % de su cuota asignada por acumulación de mensajes con adjuntos mayores a 10 MB y carpeta de elementos eliminados sin depurar.',
                'solucionAplicada' => 'Se filtraron los mensajes con adjuntos pesados (has:attachment larger:10M), se respaldaron en Drive institucional, se vaciaron Papelera y Spam, y se validó recepción con uso reducido al 62 %.',
                'horaCreacion' => $ahora->copy()->subHours(90),
            ],
            [
                'id' => 2, 'id_ticket' => 9, 'id_tecnico' => 8,
                'diagnostico_tecnico' => 'Se detectó mediante netstat -ano que el servicio Windows MySQL80 de una instalación previa ocupaba el puerto TCP 3306, impidiendo el arranque de MySQL en Laragon.',
                'solucionAplicada' => 'Se detuvo y configuró en inicio manual el servicio MySQL80 en services.msc, se reinició Laragon y se verificó la conexión PDO local en puerto 3306 en ambas estaciones.',
                'horaCreacion' => $ahora->copy()->subHours(80),
            ],
            [
                'id' => 3, 'id_ticket' => 10, 'id_tecnico' => 7,
                'diagnostico_tecnico' => 'El switch de distribución del segundo piso registraba errores CRC y renegociación en el puerto Gi0/14 por conector RJ-45 sulfatado en el patch cord de enlace.',
                'solucionAplicada' => 'Se reemplazó el patch cord Cat6 certificado, se verificó enlace estable a 1 Gbps Full-Duplex y se comprobó 0 % de pérdida de paquetes mediante pruebas ping prolongadas.',
                'horaCreacion' => $ahora->copy()->subHours(70),
            ],
            [
                'id' => 4, 'id_ticket' => 11, 'id_tecnico' => 4,
                'diagnostico_tecnico' => 'El cliente de correo móvil intentaba conectarse por puertos no cifrados (143/25), rechazados por la política de seguridad TLS del servidor institucional.',
                'solucionAplicada' => 'Se configuró IMAP en puerto 993 (SSL/TLS) y SMTP en puerto 587 (STARTTLS) con autenticación obligatoria, completando la sincronización de carpetas en Android.',
                'horaCreacion' => $ahora->copy()->subHours(206),
            ],
            [
                'id' => 5, 'id_ticket' => 12, 'id_tecnico' => 8,
                'diagnostico_tecnico' => 'El navegador del usuario bloqueaba la apertura automática de la pestaña emergente donde el módulo de Intranet genera el comprobante PDF.',
                'solucionAplicada' => 'Se agregó el dominio de la Intranet a la lista de excepciones de ventanas emergentes y se limpió la caché del navegador, logrando la descarga inmediata de la constancia.',
                'horaCreacion' => $ahora->copy()->subHours(186),
            ],
            [
                'id' => 6, 'id_ticket' => 13, 'id_tecnico' => 4,
                'diagnostico_tecnico' => 'El atributo pwdLastSet de la cuenta en LDAP superó los 180 días de vigencia y el usuario intentaba reutilizar una de sus últimas 3 contraseñas.',
                'solucionAplicada' => 'Tras verificar identidad institucional, se emitió una clave temporal de 10 caracteres y se guió al usuario para definir una nueva contraseña conforme a la política vigente.',
                'horaCreacion' => $ahora->copy()->subHours(141),
            ],
            [
                'id' => 7, 'id_ticket' => 14, 'id_tecnico' => 7,
                'diagnostico_tecnico' => 'El corte eléctrico activó el interruptor térmico del estabilizador de voltaje y dejó la fuente ATX en estado de protección.',
                'solucionAplicada' => 'Se realizó descarga residual desconectando alimentación por 60 segundos, se restableció el estabilizador certificado y se validó el arranque del sistema operativo y video en aula.',
                'horaCreacion' => $ahora->copy()->subHours(118),
            ],
        ]);

        // 10. SecuenciaTickets sincronizada con el último ticket (TCK-0014)
        DB::table('SecuenciaTickets')->insert([
            'id' => 1,
            'ultimo_numero' => 14,
        ]);
    }
}
