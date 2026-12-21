<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

class CasosExperimentoSeeder extends Seeder
{
    public function run(): void
    {
        $ahora = Carbon::now();

        // 50 casos sintéticos (EXP-001 a EXP-050):
        // - 15 de Cuentas, Accesos y Correo Institucional (EXP-001..EXP-015)
        // - 15 de Redes y Conectividad                    (EXP-016..EXP-030)
        // - 10 de Plataformas Académicas                  (EXP-031..EXP-040)
        // - 10 de Equipos, Software e Impresoras          (EXP-041..EXP-050)
        $casos = [
            // ================================================================
            // BLOQUE 1: 15 CASOS DE CUENTAS, ACCESOS Y CORREO (EXP-001..EXP-015)
            // ================================================================
            [
                'codigo_caso' => 'EXP-001',
                'titulo' => 'Cuenta institucional bloqueada tras intentos fallidos de acceso',
                'descripcion' => 'Al ingresar mi clave en el portal de estudiantes me equivoqué varias veces y ahora aparece cuenta bloqueada temporalmente.',
                'id_servicio_esperado' => 1, 'id_categoria_esperada' => 1, 'id_prioridad_esperada' => 3, 'id_articulo_esperado' => 1,
                'solucion_esperada' => 'Verificar identidad del estudiante, revisar atributo lockoutTime en LDAP, liberar el bloqueo tras 5 intentos fallidos y validar que ningún móvil sincronice una contraseña antigua.',
            ],
            [
                'codigo_caso' => 'EXP-002',
                'titulo' => 'Contraseña expirada por cumplimiento de 180 días en LDAP',
                'descripcion' => 'El sistema me pide renovar mi contraseña por vencimiento semestral, pero rechaza la nueva clave que intenté colocar porque ya la usé antes.',
                'id_servicio_esperado' => 1, 'id_categoria_esperada' => 1, 'id_prioridad_esperada' => 2, 'id_articulo_esperado' => 1,
                'solucion_esperada' => 'Informar la política de 180 días y restricción de las últimas 3 contraseñas, emitir clave temporal de 10 caracteres y guiar el cambio a una clave nueva compleja.',
            ],
            [
                'codigo_caso' => 'EXP-003',
                'titulo' => 'Olvido total de contraseña institucional de docente nuevo',
                'descripcion' => 'No recuerdo la contraseña que configuré al inicio del semestre y necesito ingresar hoy al sistema de registro de notas.',
                'id_servicio_esperado' => 1, 'id_categoria_esperada' => 1, 'id_prioridad_esperada' => 3, 'id_articulo_esperado' => 1,
                'solucion_esperada' => 'Validar identidad mediante DNI y correo alterno, restablecer contraseña en LDAP con clave temporal de 10 caracteres y cambio obligatorio en el primer inicio.',
            ],
            [
                'codigo_caso' => 'EXP-004',
                'titulo' => 'Bloqueo recurrente de cuenta LDAP cada mañana al llegar al campus',
                'descripcion' => 'Todos los días a primera hora mi cuenta institucional aparece bloqueada aunque yo todavía no he escrito mi clave en la computadora.',
                'id_servicio_esperado' => 1, 'id_categoria_esperada' => 1, 'id_prioridad_esperada' => 3, 'id_articulo_esperado' => 1,
                'solucion_esperada' => 'Liberar lockoutTime en LDAP y revisar dispositivos móviles o clientes de correo/Wi-Fi eduroam que estén reintentando autenticación con una contraseña antigua.',
            ],
            [
                'codigo_caso' => 'EXP-005',
                'titulo' => 'Cambio de contraseña no sincroniza entre Portal y Aula Virtual',
                'descripcion' => 'Acabo de restablecer mi contraseña en el portal pero el Aula Virtual aún me rechaza al iniciar sesión.',
                'id_servicio_esperado' => 1, 'id_categoria_esperada' => 1, 'id_prioridad_esperada' => 2, 'id_articulo_esperado' => 1,
                'solucion_esperada' => 'Verificar estado del usuario en LDAP, comprobar que cumplió el cambio obligatorio tras clave temporal y cerrar sesiones previas para validar acceso en ambos sistemas.',
            ],
            [
                'codigo_caso' => 'EXP-006',
                'titulo' => 'Solicitud de permisos de escritura en repositorio de actas de escuela',
                'descripcion' => 'Necesito subir las actas firmadas de la escuela de Sistemas al repositorio compartido, pero solo tengo permiso de lectura.',
                'id_servicio_esperado' => 1, 'id_categoria_esperada' => 2, 'id_prioridad_esperada' => 2, 'id_articulo_esperado' => 2,
                'solucion_esperada' => 'Validar aprobación de Jefatura o Secretaría Académica, agregar la cuenta al grupo GRP-ACTAS-ESCRITURA y solicitar reinicio de sesión para refrescar token SSO/Kerberos.',
            ],
            [
                'codigo_caso' => 'EXP-007',
                'titulo' => 'Revocación de accesos por término de contrato de asistente administrativo',
                'descripcion' => 'Solicitamos dar de baja los permisos de carpeta compartida y módulos internos de un colaborador que culminó sus funciones ayer.',
                'id_servicio_esperado' => 1, 'id_categoria_esperada' => 2, 'id_prioridad_esperada' => 4, 'id_articulo_esperado' => 2,
                'solucion_esperada' => 'Confirmar solicitud oficial de Jefatura, retirar al usuario de todos los grupos de seguridad asignados y documentar la baja de privilegios.',
            ],
            [
                'codigo_caso' => 'EXP-008',
                'titulo' => 'Docente invitado sin acceso al módulo de registro de notas',
                'descripcion' => 'Ya cuento con cuenta institucional activa pero al entrar al módulo de notas me indica acceso denegado.',
                'id_servicio_esperado' => 1, 'id_categoria_esperada' => 2, 'id_prioridad_esperada' => 3, 'id_articulo_esperado' => 2,
                'solucion_esperada' => 'Verificar autorización de Dirección de Departamento, incorporar al docente al grupo GRP-DOCENTES-NOTAS con vigencia semestral y refrescar sesión.',
            ],
            [
                'codigo_caso' => 'EXP-009',
                'titulo' => 'Acceso de solo lectura requerido en carpeta compartida Nextcloud de investigación',
                'descripcion' => 'Mi tesista requiere acceso de solo lectura a la carpeta de datasets del proyecto en el repositorio institucional.',
                'id_servicio_esperado' => 1, 'id_categoria_esperada' => 2, 'id_prioridad_esperada' => 1, 'id_articulo_esperado' => 2,
                'solucion_esperada' => 'Aplicar principio de mínimo privilegio previa autorización del responsable, asignando únicamente grupo de lectura con fecha de vencimiento del ciclo.',
            ],
            [
                'codigo_caso' => 'EXP-010',
                'titulo' => 'Permiso recién otorgado en directorio compartido no surte efecto',
                'descripcion' => 'Me confirmaron que ya me agregaron al grupo de actas pero Windows sigue mostrando acceso denegado en la carpeta de red.',
                'id_servicio_esperado' => 1, 'id_categoria_esperada' => 2, 'id_prioridad_esperada' => 2, 'id_articulo_esperado' => 2,
                'solucion_esperada' => 'Confirmar membresía en el grupo LDAP correspondiente e indicar al usuario cerrar sesión completamente y volver a iniciar para renovar su token Kerberos/SSO.',
            ],
            [
                'codigo_caso' => 'EXP-011',
                'titulo' => 'Rebote de correos entrantes con código 552 Quota Exceeded',
                'descripcion' => 'Los alumnos me comentan que al escribirme les rebota un mensaje de error 552 indicando que mi buzón está lleno.',
                'id_servicio_esperado' => 2, 'id_categoria_esperada' => 3, 'id_prioridad_esperada' => 3, 'id_articulo_esperado' => 3,
                'solucion_esperada' => 'Filtrar adjuntos pesados con has:attachment larger:10M, respaldarlos en Drive institucional, vaciar Papelera y Spam hasta bajar la cuota debajo del 80 % y probar recepción.',
            ],
            [
                'codigo_caso' => 'EXP-012',
                'titulo' => 'Buzón institucional al 98 % pese a borrar correos de la bandeja de entrada',
                'descripcion' => 'Ya eliminé más de 300 correos de mi bandeja pero el porcentaje de espacio ocupado sigue al 98 % y no me deja enviar adjuntos.',
                'id_servicio_esperado' => 2, 'id_categoria_esperada' => 3, 'id_prioridad_esperada' => 2, 'id_articulo_esperado' => 3,
                'solucion_esperada' => 'Indicar que Papelera y Spam consumen cuota activa; vaciar ambas carpetas, depurar correos >10 MB y verificar reducción en Configuración > Almacenamiento.',
            ],
            [
                'codigo_caso' => 'EXP-013',
                'titulo' => 'Error de conexión IMAP en Outlook de escritorio usando puerto 143',
                'descripcion' => 'Intenté configurar mi correo institucional en Microsoft Outlook con puerto 143 y 25 pero arroja error de conexión con el servidor.',
                'id_servicio_esperado' => 2, 'id_categoria_esperada' => 4, 'id_prioridad_esperada' => 2, 'id_articulo_esperado' => 4,
                'solucion_esperada' => 'Cambiar configuración a IMAP imap.institucion.edu.pe puerto 993 (SSL/TLS) y SMTP smtp.institucion.edu.pe puerto 587 (STARTTLS) con autenticación obligatoria.',
            ],
            [
                'codigo_caso' => 'EXP-014',
                'titulo' => 'Fallo de envío SMTP en aplicación de correo iOS del teléfono institucional',
                'descripcion' => 'Recibo correos normalmente en mi iPhone, pero al responder todos los mensajes quedan atascados en Bandeja de salida.',
                'id_servicio_esperado' => 2, 'id_categoria_esperada' => 4, 'id_prioridad_esperada' => 2, 'id_articulo_esperado' => 4,
                'solucion_esperada' => 'Configurar servidor saliente smtp.institucion.edu.pe en puerto 587 con STARTTLS y habilitar autenticación con usuario completo o contraseña de aplicación si usa MFA.',
            ],
            [
                'codigo_caso' => 'EXP-015',
                'titulo' => 'Rechazo de autenticación en cliente móvil cuando la cuenta tiene MFA activo',
                'descripcion' => 'Escribo correctamente mi correo y contraseña en la app de correo de Android con puertos 993 y 587, pero sigue pidiendo contraseña.',
                'id_servicio_esperado' => 2, 'id_categoria_esperada' => 4, 'id_prioridad_esperada' => 1, 'id_articulo_esperado' => 4,
                'solucion_esperada' => 'Generar una contraseña de aplicación desde el portal de perfil institucional para clientes IMAP/SMTP con MFA habilitado y verificar fecha y hora automáticas.',
            ],

            // ================================================================
            // BLOQUE 2: 15 CASOS DE REDES Y CONECTIVIDAD (EXP-016..EXP-030)
            // ================================================================
            [
                'codigo_caso' => 'EXP-016',
                'titulo' => 'Laptop conectada a eduroam obtiene IP 169.254.x.x sin salida a Internet',
                'descripcion' => 'Mi laptop se conecta al Wi-Fi eduroam en el edificio de laboratorios pero figura Sin acceso a Internet y muestra dirección IP 169.254.12.40.',
                'id_servicio_esperado' => 3, 'id_categoria_esperada' => 5, 'id_prioridad_esperada' => 3, 'id_articulo_esperado' => 5,
                'solucion_esperada' => 'Olvidar el perfil eduroam, ejecutar ipconfig /release, /renew y /flushdns; si afecta a varios equipos del laboratorio, revisar pool DHCP de la VLAN y Access Point.',
            ],
            [
                'codigo_caso' => 'EXP-017',
                'titulo' => 'Smartphone Android rechaza certificado al conectarse a eduroam',
                'descripcion' => 'Al intentar ingresar a la red Wi-Fi eduroam en Android 14 me pide elegir certificado CA y dominio, pero no sé qué valores colocar.',
                'id_servicio_esperado' => 3, 'id_categoria_esperada' => 5, 'id_prioridad_esperada' => 1, 'id_articulo_esperado' => 5,
                'solucion_esperada' => 'Configurar EAP PEAP, Fase 2 MSCHAPv2, Certificado CA en Usar certificados del sistema, dominio institucion.edu.pe, identidad anónima vacía y correo completo.',
            ],
            [
                'codigo_caso' => 'EXP-018',
                'titulo' => 'Caída masiva de Wi-Fi eduroam en todas las laptops del Laboratorio 3',
                'descripcion' => 'Ninguna de las 20 laptops del Laboratorio 3 logra obtener dirección IP válida en eduroam durante la práctica calificada.',
                'id_servicio_esperado' => 3, 'id_categoria_esperada' => 5, 'id_prioridad_esperada' => 4, 'id_articulo_esperado' => 5,
                'solucion_esperada' => 'Confirmar IP APIPA 169.254.x.x en múltiples equipos y escalar de inmediato a Infraestructura para liberar pool DHCP de la VLAN de laboratorios y reiniciar el AP.',
            ],
            [
                'codigo_caso' => 'EXP-019',
                'titulo' => 'Wi-Fi eduroam desconecta tras cambio reciente de contraseña institucional',
                'descripcion' => 'Ayer cambié mi contraseña institucional y hoy mi laptop Windows no logra conectarse a eduroam.',
                'id_servicio_esperado' => 3, 'id_categoria_esperada' => 5, 'id_prioridad_esperada' => 2, 'id_articulo_esperado' => 5,
                'solucion_esperada' => 'Olvidar el perfil Wi-Fi eduroam guardado en Windows para borrar credenciales cacheadas y volver a conectar ingresando la nueva clave con PEAP/MSCHAPv2.',
            ],
            [
                'codigo_caso' => 'EXP-020',
                'titulo' => 'Error DNS_PROBE_FINISHED_NXDOMAIN en PC de laboratorio de cómputo',
                'descripcion' => 'En la estación 12 del Laboratorio 1 ningún sitio web abre y Chrome muestra DNS_PROBE_FINISHED_NXDOMAIN, aunque el ícono de red dice conectado.',
                'id_servicio_esperado' => 3, 'id_categoria_esperada' => 5, 'id_prioridad_esperada' => 2, 'id_articulo_esperado' => 8,
                'solucion_esperada' => 'Verificar DHCP y DNS institucionales (10.10.0.10 / 10.10.0.11) en TCP/IPv4, ejecutar ipconfig /flushdns y netsh winsock reset, y probar con nslookup.',
            ],
            [
                'codigo_caso' => 'EXP-021',
                'titulo' => 'Mensaje de conflicto de dirección IP en estación de secretaría',
                'descripcion' => 'Windows muestra una alerta de conflicto de dirección IP con otro equipo de la red y se corta el acceso a los sistemas internos.',
                'id_servicio_esperado' => 3, 'id_categoria_esperada' => 5, 'id_prioridad_esperada' => 3, 'id_articulo_esperado' => 8,
                'solucion_esperada' => 'Cambiar el adaptador TCP/IPv4 de IP estática manual a Obtener dirección IP automáticamente (DHCP), limpiar caché DNS/ARP y verificar conectividad.',
            ],
            [
                'codigo_caso' => 'EXP-022',
                'titulo' => 'Navegación bloqueada por configuración de proxy manual residual',
                'descripcion' => 'El equipo del aula tiene red local y responde ping al servidor pero ningún navegador carga páginas web.',
                'id_servicio_esperado' => 3, 'id_categoria_esperada' => 5, 'id_prioridad_esperada' => 2, 'id_articulo_esperado' => 8,
                'solucion_esperada' => 'Desactivar servidor proxy manual en Configuración de Proxy de Windows, limpiar caché DNS con ipconfig /flushdns y validar con nslookup.',
            ],
            [
                'codigo_caso' => 'EXP-023',
                'titulo' => 'Microcortes cada 30 segundos en la red cableada del aula 205',
                'descripcion' => 'La computadora docente conectada por cable de red pierde conexión unos segundos y luego vuelve, interrumpiendo videollamadas.',
                'id_servicio_esperado' => 3, 'id_categoria_esperada' => 6, 'id_prioridad_esperada' => 3, 'id_articulo_esperado' => 6,
                'solucion_esperada' => 'Ejecutar ping -t a 10.10.0.1, inspeccionar patch cord Cat6 y roseta RJ-45, revisar errores CRC y negociación 1 Gbps Full-Duplex en el switch y reemplazar cable dañado.',
            ],
            [
                'codigo_caso' => 'EXP-024',
                'titulo' => 'Velocidad de red cableada limitada a 10 Mbps con alta pérdida de paquetes',
                'descripcion' => 'En el Laboratorio 5 las descargas de repositorios están extremadamente lentas y la tarjeta de red marca solo 10 Mbps.',
                'id_servicio_esperado' => 3, 'id_categoria_esperada' => 6, 'id_prioridad_esperada' => 2, 'id_articulo_esperado' => 6,
                'solucion_esperada' => 'Verificar negociación dúplex y contadores CRC en el puerto del switch de piso, reemplazar el patch cord sulfatado por cable Cat6 certificado y validar enlace 1 Gbps Full-Duplex.',
            ],
            [
                'codigo_caso' => 'EXP-025',
                'titulo' => 'Puerto de red del pabellón sin enlace tras presunta desconexión de switch',
                'descripcion' => 'Al conectar dos equipos en la oficina administrativa dejó de dar luz el puerto de pared y toda la fila perdió red cableada.',
                'id_servicio_esperado' => 3, 'id_categoria_esperada' => 6, 'id_prioridad_esperada' => 4, 'id_articulo_esperado' => 6,
                'solucion_esperada' => 'Descartar bucle de capa 2 (Spanning Tree / BPDU Guard) revisando puertos en estado err-disable en el switch de distribución y restablecer el enlace tras retirar el cableado indebido.',
            ],
            [
                'codigo_caso' => 'EXP-026',
                'titulo' => 'Alta latencia en videoconferencia académica desde pabellón de ingeniería',
                'descripcion' => 'Durante la sustentación virtual el audio se entrecorta constantemente con ping superior a 250 ms hacia servidores externos.',
                'id_servicio_esperado' => 3, 'id_categoria_esperada' => 6, 'id_prioridad_esperada' => 3, 'id_articulo_esperado' => 6,
                'solucion_esperada' => 'Ejecutar ping -t a 10.10.0.1 y tracert 8.8.8.8 durante 60 segundos para aislar si la latencia ocurre en la LAN interna o en el enlace ISP y revisar errores del puerto de piso.',
            ],
            [
                'codigo_caso' => 'EXP-027',
                'titulo' => 'Cliente OpenVPN reporta certificado expirado al conectar desde casa',
                'descripcion' => 'El año pasado usaba la VPN institucional sin problemas, pero hoy OpenVPN muestra error de verificación de certificado caducado.',
                'id_servicio_esperado' => 3, 'id_categoria_esperada' => 7, 'id_prioridad_esperada' => 3, 'id_articulo_esperado' => 7,
                'solucion_esperada' => 'Verificar membresía en GRP-VPN-REMOTO y reemplazar el archivo .ovpn anterior por el perfil vigente del semestre con certificado actualizado.',
            ],
            [
                'codigo_caso' => 'EXP-028',
                'titulo' => 'VPN conecta pero no alcanza la subred de servidores de práctica 10.20.0.0/16',
                'descripcion' => 'OpenVPN figura conectado en verde, pero al hacer ping o SSH al servidor de prácticas no obtengo respuesta.',
                'id_servicio_esperado' => 3, 'id_categoria_esperada' => 7, 'id_prioridad_esperada' => 2, 'id_articulo_esperado' => 7,
                'solucion_esperada' => 'Ejecutar el cliente OpenVPN con privilegios de administrador en Windows para permitir inyección de rutas hacia 10.20.0.0/16 y validar conectividad SSH/HTTP.',
            ],
            [
                'codigo_caso' => 'EXP-029',
                'titulo' => 'Túnel VPN bloqueado en puerto UDP 1194 por red doméstica',
                'descripcion' => 'Desde la red de mi domicilio OpenVPN se queda intentando conectar indefinidamente y nunca establece sesión.',
                'id_servicio_esperado' => 3, 'id_categoria_esperada' => 7, 'id_prioridad_esperada' => 2, 'id_articulo_esperado' => 7,
                'solucion_esperada' => 'Comprobar bloqueo del puerto UDP 1194 en firewall local o router doméstico y probar el perfil de respaldo por TCP 443 con privilegios de administrador.',
            ],
            [
                'codigo_caso' => 'EXP-030',
                'titulo' => 'Acceso denegado en VPN para tesista sin grupo de autorización',
                'descripcion' => 'Descargué el perfil .ovpn institucional para conectarme al laboratorio remoto, pero el servidor rechaza mi usuario y clave.',
                'id_servicio_esperado' => 3, 'id_categoria_esperada' => 7, 'id_prioridad_esperada' => 2, 'id_articulo_esperado' => 7,
                'solucion_esperada' => 'Confirmar si la cuenta pertenece al grupo LDAP GRP-VPN-REMOTO; tramitar incorporación previa autorización docente y validar acceso al túnel.',
            ],

            // ================================================================
            // BLOQUE 3: 10 CASOS DE PLATAFORMAS ACADÉMICAS (EXP-031..EXP-040)
            // ================================================================
            [
                'codigo_caso' => 'EXP-031',
                'titulo' => 'Error HTTP 500 al subir informe final en PDF al Aula Virtual',
                'descripcion' => 'Al intentar cargar mi archivo PDF de 24 MB con caracteres especiales en el nombre, el Aula Virtual devuelve error 500.',
                'id_servicio_esperado' => 4, 'id_categoria_esperada' => 8, 'id_prioridad_esperada' => 3, 'id_articulo_esperado' => 9,
                'solucion_esperada' => 'Comprimir el PDF por debajo del límite de 20 MB, renombrarlo sin caracteres especiales (#, %, &, tildes) y limpiar cookies del dominio antes de subir.',
            ],
            [
                'codigo_caso' => 'EXP-032',
                'titulo' => 'Bucle de redirección SSO al intentar entrar al Aula Virtual',
                'descripcion' => 'Cada vez que inicio sesión en el Aula Virtual la página me redirige nuevamente al login SSO en un bucle infinito.',
                'id_servicio_esperado' => 4, 'id_categoria_esperada' => 8, 'id_prioridad_esperada' => 3, 'id_articulo_esperado' => 9,
                'solucion_esperada' => 'Eliminar cookies y caché de aulavirtual.institucion.edu.pe y sso.institucion.edu.pe, cerrar sesiones duplicadas y validar ingreso en modo incógnito.',
            ],
            [
                'codigo_caso' => 'EXP-033',
                'titulo' => 'Error 500 generalizado en múltiples cursos del Aula Virtual',
                'descripcion' => 'Varios docentes y alumnos reportan pantalla HTTP 500 al abrir tareas en distintos cursos desde hace 10 minutos.',
                'id_servicio_esperado' => 4, 'id_categoria_esperada' => 8, 'id_prioridad_esperada' => 4, 'id_articulo_esperado' => 9,
                'solucion_esperada' => 'Recopilar hora exacta, URLs afectadas y evidencia de consola de red y escalar de inmediato como incidencia crítica a Administración de Plataformas para revisar logs PHP/Nginx.',
            ],
            [
                'codigo_caso' => 'EXP-034',
                'titulo' => 'Botón Confirmar Matrícula no responde durante inscripción web',
                'descripcion' => 'Ya seleccioné mis 6 cursos en la plataforma de matrícula web pero al hacer clic en Confirmar no ocurre nada.',
                'id_servicio_esperado' => 4, 'id_categoria_esperada' => 8, 'id_prioridad_esperada' => 3, 'id_articulo_esperado' => 10,
                'solucion_esperada' => 'Desactivar extensiones bloqueadoras (AdBlock/uBlock) para el dominio institucional, probar en ventana incógnito y confirmar turno activo sin bloqueos administrativos.',
            ],
            [
                'codigo_caso' => 'EXP-035',
                'titulo' => 'Pérdida breve de Wi-Fi durante evaluación cronometrada en línea',
                'descripcion' => 'Se fue un momento la señal mientras rendía mi examen parcial en el Aula Virtual y temo perder las respuestas marcadas.',
                'id_servicio_esperado' => 4, 'id_categoria_esperada' => 8, 'id_prioridad_esperada' => 4, 'id_articulo_esperado' => 10,
                'solucion_esperada' => 'Indicar NO cerrar el navegador, restablecer conectividad de red primero, verificar autoguardado local antes de recargar y enviar el intento.',
            ],
            [
                'codigo_caso' => 'EXP-036',
                'titulo' => 'Asignatura obligatoria no aparece disponible en matrícula web',
                'descripcion' => 'Aprobé el curso prerrequisito el ciclo pasado, pero el curso de Aplicaciones Distribuidas no figura en mi lista de matrícula.',
                'id_servicio_esperado' => 4, 'id_categoria_esperada' => 8, 'id_prioridad_esperada' => 2, 'id_articulo_esperado' => 10,
                'solucion_esperada' => 'Verificar estado de turno de matrícula y ausencia de bloqueos de tesorería/biblioteca; recopilar récord académico y derivar a Registros Académicos para habilitación.',
            ],
            [
                'codigo_caso' => 'EXP-037',
                'titulo' => 'Estudiante bloqueado en matrícula web por deuda pendiente de biblioteca',
                'descripcion' => 'Al intentar entrar al módulo de matrícula me aparece mensaje de restricción administrativa y no me muestra cursos.',
                'id_servicio_esperado' => 4, 'id_categoria_esperada' => 8, 'id_prioridad_esperada' => 2, 'id_articulo_esperado' => 10,
                'solucion_esperada' => 'Confirmar el estado de turno y verificar bloqueos administrativos vigentes (biblioteca o tesorería) para regularización previa al registro de matrícula.',
            ],
            [
                'codigo_caso' => 'EXP-038',
                'titulo' => 'Botón Generar Constancia PDF no descarga archivo en Chrome',
                'descripcion' => 'Hago clic en Descargar Constancia de Estudios en la Intranet Académica y no se abre ni descarga ningún documento.',
                'id_servicio_esperado' => 4, 'id_categoria_esperada' => 9, 'id_prioridad_esperada' => 1, 'id_articulo_esperado' => 11,
                'solucion_esperada' => 'Habilitar ventanas emergentes (pop-ups) para intranet.institucion.edu.pe en la barra de direcciones de Chrome, limpiar caché y verificar visor PDF integrado.',
            ],
            [
                'codigo_caso' => 'EXP-039',
                'titulo' => 'Boleta de notas en Intranet descarga en blanco o desactualizada',
                'descripcion' => 'Mi docente ya publicó la nota final ayer, pero el PDF de boleta de notas en la Intranet sigue descargando con datos antiguos.',
                'id_servicio_esperado' => 4, 'id_categoria_esperada' => 9, 'id_prioridad_esperada' => 1, 'id_articulo_esperado' => 11,
                'solucion_esperada' => 'Cerrar sesión completamente en Intranet, limpiar caché del navegador, esperar 2 minutos para refresco de caché de reportes y volver a generar el PDF.',
            ],
            [
                'codigo_caso' => 'EXP-040',
                'titulo' => 'Reporte PDF de asistencia no se visualiza en Microsoft Edge',
                'descripcion' => 'Al exportar el consolidado de asistencia desde la Intranet Académica en Edge la pestaña queda bloqueada sin mostrar el PDF.',
                'id_servicio_esperado' => 4, 'id_categoria_esperada' => 9, 'id_prioridad_esperada' => 1, 'id_articulo_esperado' => 11,
                'solucion_esperada' => 'Permitir ventanas emergentes y redirecciones para intranet.institucion.edu.pe en Edge y habilitar la apertura integrada de archivos PDF.',
            ],

            // ================================================================
            // BLOQUE 4: 10 CASOS DE EQUIPOS, SOFTWARE E IMPRESORAS (EXP-041..EXP-050)
            // ================================================================
            [
                'codigo_caso' => 'EXP-041',
                'titulo' => 'Impresora compartida de coordinación figura sin conexión y retiene documentos',
                'descripcion' => 'Enviamos 15 constancias a la impresora láser de coordinación pero quedó en estado Sin conexión y no permite cancelar los trabajos.',
                'id_servicio_esperado' => 5, 'id_categoria_esperada' => 10, 'id_prioridad_esperada' => 2, 'id_articulo_esperado' => 13,
                'solucion_esperada' => 'Verificar estado físico y ping a IP fija de impresora, ejecutar net stop spooler, limpiar C:\\Windows\\System32\\spool\\PRINTERS, net start spooler y desactivar Usar impresora sin conexión.',
            ],
            [
                'codigo_caso' => 'EXP-042',
                'titulo' => 'Impresora en red falla al imprimir tras cambio a puerto WSD en Windows',
                'descripcion' => 'Luego de una actualización de Windows la impresora de decanato dejó de responder aunque sí responde ping en su IP de red.',
                'id_servicio_esperado' => 5, 'id_categoria_esperada' => 10, 'id_prioridad_esperada' => 2, 'id_articulo_esperado' => 13,
                'solucion_esperada' => 'Reconfigurar el puerto de la impresora de WSD a puerto TCP/IP estándar con su IP fija institucional, validar driver PCL6 y enviar página de prueba.',
            ],
            [
                'codigo_caso' => 'EXP-043',
                'titulo' => 'MySQL de Laragon no arranca por conflicto de puerto 3306 en laboratorio',
                'descripcion' => 'Al iniciar Laragon en la PC 05 del Laboratorio 4, MySQL arroja error indicando que el puerto 3306 ya está ocupado.',
                'id_servicio_esperado' => 5, 'id_categoria_esperada' => 11, 'id_prioridad_esperada' => 2, 'id_articulo_esperado' => 12,
                'solucion_esperada' => 'Identificar proceso con netstat -ano | findstr :3306, detener servicio MySQL80/MariaDB en services.msc, pasarlo a inicio Manual y reiniciar Laragon.',
            ],
            [
                'codigo_caso' => 'EXP-044',
                'titulo' => 'Apache de Laragon falla al iniciar porque el puerto 80 está ocupado por IIS',
                'descripcion' => 'En dos computadoras del Laboratorio 2 Apache no logra levantarse en el puerto 80 al abrir Laragon.',
                'id_servicio_esperado' => 5, 'id_categoria_esperada' => 11, 'id_prioridad_esperada' => 2, 'id_articulo_esperado' => 12,
                'solucion_esperada' => 'Ejecutar netstat -ano | findstr :80, detener servicio W3SVC/IIS en services.msc en modo Manual, reiniciar Laragon y verificar http://localhost.',
            ],
            [
                'codigo_caso' => 'EXP-045',
                'titulo' => 'MATLAB no obtiene licencia flotante en Laboratorio de Simulación',
                'descripcion' => 'Al abrir MATLAB en las estaciones del laboratorio aparece error License Manager Error indicando que no contacta al servidor de licencias.',
                'id_servicio_esperado' => 5, 'id_categoria_esperada' => 11, 'id_prioridad_esperada' => 3, 'id_articulo_esperado' => 14,
                'solucion_esperada' => 'Validar conectividad TCP hacia licencias.institucion.edu.pe en puerto 27000 (red campus o VPN activa) y verificar configuración del servidor de licencias.',
            ],
            [
                'codigo_caso' => 'EXP-046',
                'titulo' => 'Software instalado en PC de laboratorio desaparece tras reiniciar el equipo',
                'descripcion' => 'Instalamos Visual Studio Code y JDK en una PC del Laboratorio 3, pero al día siguiente tras reiniciar desapareció la instalación.',
                'id_servicio_esperado' => 5, 'id_categoria_esperada' => 11, 'id_prioridad_esperada' => 2, 'id_articulo_esperado' => 14,
                'solucion_esperada' => 'Descongelar el disco (Deep Freeze) con cuenta administrativa de laboratorio, instalar software y configurar JAVA_HOME/PATH para todos los usuarios y volver a congelar.',
            ],
            [
                'codigo_caso' => 'EXP-047',
                'titulo' => 'Proyector multimedia del aula 102 muestra mensaje Sin señal HDMI',
                'descripcion' => 'Conecté mi laptop por cable HDMI al proyector del aula 102 para iniciar la clase pero la pantalla proyecta fondo azul Sin señal.',
                'id_servicio_esperado' => 5, 'id_categoria_esperada' => 12, 'id_prioridad_esperada' => 3, 'id_articulo_esperado' => 15,
                'solucion_esperada' => 'Presionar Win + P (Duplicar/Extender), alternar Source entre HDMI1/HDMI2, probar adaptador USB-C/HDMI o cable HDMI de repuesto y fijar resolución 1920x1080@60Hz.',
            ],
            [
                'codigo_caso' => 'EXP-048',
                'titulo' => 'Proyector de aula se apaga con LED rojo parpadeante de temperatura',
                'descripcion' => 'A los 15 minutos de encender el proyector del aula 308 se apaga solo y queda parpadeando la luz roja de advertencia.',
                'id_servicio_esperado' => 5, 'id_categoria_esperada' => 12, 'id_prioridad_esperada' => 3, 'id_articulo_esperado' => 15,
                'solucion_esperada' => 'Apagar el equipo, verificar obstrucción y limpiar filtro de polvo por sobrecalentamiento de lámpara y programar mantenimiento o reemplazo preventivo.',
            ],
            [
                'codigo_caso' => 'EXP-049',
                'titulo' => 'PC docente no enciende ni muestra LED de corriente tras corte eléctrico',
                'descripcion' => 'Después de un apagón breve en el pabellón la computadora del aula 204 quedó completamente apagada y no responde al botón de encendido.',
                'id_servicio_esperado' => 5, 'id_categoria_esperada' => 12, 'id_prioridad_esperada' => 4, 'id_articulo_esperado' => 16,
                'solucion_esperada' => 'Verificar disyuntor térmico del estabilizador/UPS, realizar descarga residual desconectando cable AC y manteniendo botón de encendido 60 segundos, y validar secuencia POST.',
            ],
            [
                'codigo_caso' => 'EXP-050',
                'titulo' => 'Estación de laboratorio enciende ventiladores pero no da video y emite pitidos',
                'descripcion' => 'Al encender la PC 14 del Laboratorio 2 giran los ventiladores pero el monitor queda negro y la torre emite pitidos continuos.',
                'id_servicio_esperado' => 5, 'id_categoria_esperada' => 12, 'id_prioridad_esperada' => 3, 'id_articulo_esperado' => 16,
                'solucion_esperada' => 'Desconectar corriente AC, realizar descarga residual, reasentar los módulos de memoria RAM y verificar arranque POST antes de escalar falla de fuente o placa.',
            ],
        ];

        $filas = array_map(static function (array $caso) use ($ahora): array {
            $caso['activo'] = 1;
            $caso['horaCreacion'] = $ahora;
            return $caso;
        }, $casos);

        DB::table('CasosExperimento')->insert($filas);
    }
}
