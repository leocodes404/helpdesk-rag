<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

class BaseConocimientoSeeder extends Seeder
{
    public function run(): void
    {
        $ahora = Carbon::now();

        $articulos = [
            // ================================================================
            // FRENTE 1: CUENTAS, ACCESOS Y CORREO INSTITUCIONAL (IDs 1..4)
            // ================================================================
            [
                'id' => 1,
                'id_categoria' => 1,
                'id_usuario_creador' => 5,
                'titulo' => 'Desbloqueo de cuentas LDAP y restablecimiento de contraseña institucional',
                'tipo_recurso' => 'procedimiento',
                'contenido' => "POLÍTICA INSTITUCIONAL DE CONTRASEÑAS LDAP:\n"
                    . "- Las contraseñas caducan cada 180 días (atributo pwdLastSet) y bloquean la reutilización de las últimas 3 claves.\n"
                    . "- Después de 5 intentos fallidos consecutivos, la cuenta se bloquea automáticamente por 30 minutos.\n"
                    . "PROCEDIMIENTO DE ATENCIÓN:\n"
                    . "1. Verificar identidad del usuario mediante carné universitario o DNI y correo alterno registrado.\n"
                    . "2. Consultar en consola LDAP el estado del atributo lockoutTime y pwdLastSet.\n"
                    . "3. Si existe bloqueo por intentos fallidos, liberar lockoutTime y verificar que no haya un dispositivo móvil guardando la clave antigua.\n"
                    . "4. Emitir una contraseña temporal de 10 caracteres alfanuméricos con cambio obligatorio en el primer inicio de sesión.\n"
                    . "5. Solicitar al usuario definir una clave nueva de mínimo 10 caracteres (mayúscula, minúscula, número y símbolo) y validar acceso en Portal Institucional y Aula Virtual.",
                'palabras_clave' => 'ldap, contraseña, clave vencida, cuenta bloqueada, pwdLastSet, lockoutTime, restablecer acceso, portal institucional',
                'ruta_archivo' => null,
                'version' => 1,
                'estado' => 1,
                'horaCreacion' => $ahora,
                'horaModificar' => null,
            ],
            [
                'id' => 2,
                'id_categoria' => 2,
                'id_usuario_creador' => 5,
                'titulo' => 'Alta, modificación y revocación de permisos en repositorios y sistemas académicos',
                'tipo_recurso' => 'procedimiento',
                'contenido' => "GESTIÓN DE PERMISOS Y GRUPOS DE SEGURIDAD:\n"
                    . "1. Verificar que la solicitud cuente con aprobación de Jefatura de Escuela, Dirección de Departamento o Secretaría Académica.\n"
                    . "2. Identificar el recurso solicitado: repositorio de actas, carpeta compartida SMB/Nextcloud, módulo de registro de notas o repositorio Git institucional.\n"
                    . "3. Asignar el principio de mínimo privilegio añadiendo la cuenta al grupo de seguridad correspondiente (ej. GRP-ACTAS-LECTURA, GRP-ACTAS-ESCRITURA, GRP-DOCENTES-NOTAS).\n"
                    . "4. Indicar al solicitante cerrar sesión y volver a iniciar para refrescar el token de membresía (Kerberos/SSO).\n"
                    . "5. Registrar la fecha de vencimiento del permiso si es por semestre académico y confirmar acceso efectivo con el usuario.",
                'palabras_clave' => 'permisos, repositorio actas, grupos seguridad, alta baja acceso, carpeta compartida, rol modulo, privilegios, sso',
                'ruta_archivo' => null,
                'version' => 1,
                'estado' => 1,
                'horaCreacion' => $ahora,
                'horaModificar' => null,
            ],
            [
                'id' => 3,
                'id_categoria' => 3,
                'id_usuario_creador' => 3,
                'titulo' => 'Resolución de buzón de correo institucional lleno y errores de cuota',
                'tipo_recurso' => 'manual',
                'contenido' => "DIAGNÓSTICO DE CUOTA EXCEDIDA (ERROR 552 / BOUNCE):\n"
                    . "Cuando un buzón institucional supera el 95 % de su cuota asignada, los remitentes reciben rebote 552 Quota Exceeded y el envío queda restringido.\n"
                    . "PASOS DE DEPURACIÓN:\n"
                    . "1. Ingresar al Webmail institucional y revisar el indicador de almacenamiento en Configuración > Almacenamiento.\n"
                    . "2. Buscar correos con adjuntos pesados utilizando el filtro: has:attachment larger:10M.\n"
                    . "3. Descargar o respaldar los adjuntos relevantes en Drive/OneDrive institucional y eliminar los mensajes respaldados.\n"
                    . "4. Vaciar obligatoriamente las carpetas Papelera (Elementos eliminados) y Spam, ya que consumen cuota activa.\n"
                    . "5. Comprobar que el uso descienda por debajo del 80 % y enviar un correo de prueba entrante y saliente.",
                'palabras_clave' => 'correo lleno, cuota excedida, buzon 99%, error 552, rebote mensajes, adjuntos grandes, vaciar papelera, webmail',
                'ruta_archivo' => null,
                'version' => 1,
                'estado' => 1,
                'horaCreacion' => $ahora,
                'horaModificar' => null,
            ],
            [
                'id' => 4,
                'id_categoria' => 4,
                'id_usuario_creador' => 3,
                'titulo' => 'Configuración segura IMAP y SMTP del correo institucional en Outlook y móviles',
                'tipo_recurso' => 'manual',
                'contenido' => "PARÁMETROS OFICIALES DEL SERVIDOR DE CORREO INSTITUCIONAL:\n"
                    . "Los puertos no cifrados 143 (IMAP) y 25 (SMTP) están bloqueados por política de seguridad institucional.\n"
                    . "- Servidor entrante (IMAP): imap.institucion.edu.pe | Puerto: 993 | Cifrado: SSL/TLS.\n"
                    . "- Servidor saliente (SMTP): smtp.institucion.edu.pe | Puerto: 587 | Cifrado: STARTTLS (autenticación obligatoria).\n"
                    . "- Usuario: correo institucional completo (usuario@institucion.edu.pe).\n"
                    . "PASOS EN ANDROID / iOS / OUTLOOK:\n"
                    . "1. Seleccionar configuración manual IMAP (no POP3 para conservar sincronización entre dispositivos).\n"
                    . "2. Ingresar los puertos 993 y 587 con TLS habilitado y verificar que la fecha y hora del equipo sean automáticas.\n"
                    . "3. Si la cuenta tiene MFA activo, generar una contraseña de aplicación desde el portal de perfil institucional.",
                'palabras_clave' => 'imap, smtp, correo movil, android, ios, outlook, puerto 993, puerto 587, ssl, starttls, sincronizacion correo',
                'ruta_archivo' => null,
                'version' => 1,
                'estado' => 1,
                'horaCreacion' => $ahora,
                'horaModificar' => null,
            ],

            // ================================================================
            // FRENTE 2: REDES Y CONECTIVIDAD (IDs 5..8)
            // ================================================================
            [
                'id' => 5,
                'id_categoria' => 5,
                'id_usuario_creador' => 5,
                'titulo' => 'Diagnóstico y reconexión a la red Wi-Fi institucional eduroam (802.1X)',
                'tipo_recurso' => 'manual',
                'contenido' => "RESOLUCIÓN DE FALLAS WI-FI EDUROAM Y DIRECCIÓN APIPA 169.254.x.x:\n"
                    . "1. Verificar si el equipo recibe IP 169.254.x.x mediante 'ipconfig' (indica fallo de DHCP o saturación de AP).\n"
                    . "2. Olvidar el perfil guardado de 'eduroam' en Windows/Android/macOS y volver a conectar con el correo institucional completo.\n"
                    . "3. Confirmar parámetros 802.1X: Método EAP = PEAP, Fase 2 = MSCHAPv2, Certificado CA = Usar certificados del sistema, Dominio = institucion.edu.pe, Identidad anónima vacía.\n"
                    . "4. Ejecutar en terminal: ipconfig /release, ipconfig /renew e ipconfig /flushdns.\n"
                    . "5. Si varios equipos del mismo laboratorio presentan IP 169.254.x.x, escalar a Infraestructura para revisar el pool DHCP de la VLAN y reiniciar el Access Point.",
                'palabras_clave' => 'wifi, eduroam, 802.1x, peap, mschapv2, dhcp, 169.254, sin acceso a internet, access point, vlan',
                'ruta_archivo' => null,
                'version' => 1,
                'estado' => 1,
                'horaCreacion' => $ahora,
                'horaModificar' => null,
            ],
            [
                'id' => 6,
                'id_categoria' => 6,
                'id_usuario_creador' => 5,
                'titulo' => 'Atención de lentitud, pérdida de paquetes y caídas en red cableada de pabellones',
                'tipo_recurso' => 'procedimiento',
                'contenido' => "DIAGNÓSTICO DE MICROCORTES Y LATENCIA EN RED LAN:\n"
                    . "1. Ejecutar 'ping -t 10.10.0.1' (puerta de enlace) y 'tracert 8.8.8.8' durante 60 segundos para distinguir pérdida interna vs. salida a Internet.\n"
                    . "2. Inspeccionar físicamente el patch cord Cat6 y la roseta RJ-45 del punto de red buscando conectores sulfatados o pestañas rotas.\n"
                    . "3. Verificar en el switch de distribución del piso los contadores de errores CRC, colisiones y estado de negociación (esperado: 1 Gbps Full-Duplex).\n"
                    . "4. Descartar bucles de capa 2 (Spanning Tree / BPDU Guard) revisando puertos en estado err-disable.\n"
                    . "5. Reemplazar el patch cord defectuoso por cable Cat6 certificado y validar 0 % de pérdida de paquetes.",
                'palabras_clave' => 'red cableada, microcortes, lentitud red, perdida paquetes, switch, crc, patch cord, full duplex, latencia, lan',
                'ruta_archivo' => null,
                'version' => 1,
                'estado' => 1,
                'horaCreacion' => $ahora,
                'horaModificar' => null,
            ],
            [
                'id' => 7,
                'id_categoria' => 7,
                'id_usuario_creador' => 3,
                'titulo' => 'Configuración y soporte de acceso VPN institucional para laboratorios remotos',
                'tipo_recurso' => 'manual',
                'contenido' => "SOPORTE AL TÚNEL VPN INSTITUCIONAL (OPENVPN):\n"
                    . "1. Confirmar que el usuario pertenece al grupo LDAP 'GRP-VPN-REMOTO' con autorización vigente.\n"
                    . "2. Verificar que el perfil .ovpn instalado corresponda a la versión del semestre vigente (los certificados cliente caducan anualmente).\n"
                    . "3. Comprobar que el puerto UDP 1194 (o TCP 443 respaldo) no esté bloqueado por el firewall local de Windows o el router doméstico.\n"
                    . "4. Ejecutar el cliente OpenVPN con privilegios de administrador para permitir la creación de rutas hacia la subred de servidores de práctica (10.20.0.0/16).\n"
                    . "5. Validar conectividad interna mediante ping o acceso SSH/HTTP al servidor de laboratorio asignado.",
                'palabras_clave' => 'vpn, openvpn, certificado vpn, acceso remoto, servidor pruebas, puerto 1194, perfil ovpn, tunel, grupo vpn',
                'ruta_archivo' => null,
                'version' => 1,
                'estado' => 1,
                'horaCreacion' => $ahora,
                'horaModificar' => null,
            ],
            [
                'id' => 8,
                'id_categoria' => 5,
                'id_usuario_creador' => 3,
                'titulo' => 'Resolución de errores DNS y conflictos de dirección IP en estaciones de laboratorio',
                'tipo_recurso' => 'faq',
                'contenido' => "PREGUNTAS FRECUENTES — DNS Y CONFLICTOS IP EN LABORATORIOS:\n"
                    . "Síntoma: El navegador muestra DNS_PROBE_FINISHED_NXDOMAIN o Windows advierte 'Conflicto de direcciones IP'.\n"
                    . "SOLUCIÓN:\n"
                    . "1. Abrir Propiedades de TCP/IPv4 en el adaptador Ethernet/Wi-Fi y verificar que esté configurado en 'Obtener una dirección IP automáticamente' (DHCP) y DNS institucional (10.10.0.10 / 10.10.0.11).\n"
                    . "2. Limpiar caché DNS y tabla ARP ejecutando como administrador: ipconfig /flushdns y netsh winsock reset.\n"
                    . "3. Verificar que no exista proxy manual activo en Configuración de Proxy de Windows.\n"
                    . "4. Comprobar resolución con 'nslookup aulavirtual.institucion.edu.pe'.",
                'palabras_clave' => 'dns, conflicto ip, nxdomain, flushdns, nslookup, winsock, proxy, dhcp automatico, ethernet laboratorio',
                'ruta_archivo' => null,
                'version' => 1,
                'estado' => 1,
                'horaCreacion' => $ahora,
                'horaModificar' => null,
            ],

            // ================================================================
            // FRENTE 3: PLATAFORMAS ACADÉMICAS Y SOFTWARE (IDs 9..12)
            // ================================================================
            [
                'id' => 9,
                'id_categoria' => 8,
                'id_usuario_creador' => 5,
                'titulo' => 'Resolución de errores HTTP 500 y sesiones SSO caducadas en el Aula Virtual',
                'tipo_recurso' => 'procedimiento',
                'contenido' => "ATENCIÓN DE ERRORES 500 Y FALLOS DE CARGA EN AULA VIRTUAL:\n"
                    . "1. Verificar que el archivo adjunto (PDF/ZIP) no exceda el límite institucional de 20 MB y que su nombre no contenga caracteres especiales (#, %, &, tildes dobles).\n"
                    . "2. Eliminar cookies y caché específicas del dominio aulavirtual.institucion.edu.pe y sso.institucion.edu.pe, o probar en ventana de incógnito.\n"
                    . "3. Confirmar que no existan dos sesiones institucionales abiertas simultáneamente en el mismo navegador.\n"
                    . "4. Si el error HTTP 500 persiste en múltiples cursos o usuarios, recopilar la hora exacta, URL y captura de consola de red y escalar de inmediato a Administración de Plataformas para revisar logs PHP/Nginx.",
                'palabras_clave' => 'aula virtual, error 500, sso, subir examen, pdf, limite carga 20mb, cookies, sesion reiniciada, moodle',
                'ruta_archivo' => null,
                'version' => 1,
                'estado' => 1,
                'horaCreacion' => $ahora,
                'horaModificar' => null,
            ],
            [
                'id' => 10,
                'id_categoria' => 8,
                'id_usuario_creador' => 3,
                'titulo' => 'Soporte para incidencias en matrícula web y evaluaciones cronometradas en línea',
                'tipo_recurso' => 'faq',
                'contenido' => "GUÍA RÁPIDA DE MATRÍCULA WEB Y EXÁMENES EN LÍNEA:\n"
                    . "1. Verificar si el estudiante tiene turno activo de matrícula y sin bloqueos administrativos pendientes (biblioteca o tesorería).\n"
                    . "2. Ante bloqueo de botones o formularios que no envían, desactivar temporalmente extensiones bloqueadoras de scripts/anuncios (AdBlock, uBlock) en el dominio institucional.\n"
                    . "3. En evaluaciones cronometradas con pérdida momentánea de conexión, NO cerrar el navegador: reconectar red y guardar respuestas locales antes de recargar.\n"
                    . "4. Si una asignatura no figura en el listado de matrícula pese a cumplir prerrequisitos, derivar evidencia de récord académico a Registros Académicos.",
                'palabras_clave' => 'matricula web, examen en linea, evaluacion cronometrada, prerrequisitos, turno matricula, adblock, cursos no aparecen',
                'ruta_archivo' => null,
                'version' => 1,
                'estado' => 1,
                'horaCreacion' => $ahora,
                'horaModificar' => null,
            ],
            [
                'id' => 11,
                'id_categoria' => 9,
                'id_usuario_creador' => 3,
                'titulo' => 'Descarga de constancias PDF y consultas funcionales de la Intranet Académica',
                'tipo_recurso' => 'faq',
                'contenido' => "SOLUCIÓN DE DESCARGA DE CONSTANCIAS, BOLETAS Y REPORTES PDF:\n"
                    . "La Intranet Académica genera constancias de matrícula y reportes de notas en una pestaña emergente.\n"
                    . "1. Verificar en la barra de direcciones del navegador el ícono de 'Ventana emergente bloqueada' y seleccionar 'Permitir siempre ventanas emergentes y redirecciones de intranet.institucion.edu.pe'.\n"
                    . "2. Limpiar caché del navegador y confirmar que el visor PDF integrado de Chrome/Edge esté habilitado.\n"
                    . "3. Si el PDF descarga en blanco o con datos desactualizados, cerrar sesión en Intranet, esperar 2 minutos para refresco de caché de reportes y volver a generar.",
                'palabras_clave' => 'intranet academica, constancia matricula, pdf, ventana emergente, popup bloqueado, boleta notas, reporte descarga',
                'ruta_archivo' => null,
                'version' => 1,
                'estado' => 1,
                'horaCreacion' => $ahora,
                'horaModificar' => null,
            ],
            [
                'id' => 12,
                'id_categoria' => 11,
                'id_usuario_creador' => 5,
                'titulo' => 'Resolución de conflictos de puerto 3306 y 80 en Laragon y servicios locales de laboratorio',
                'tipo_recurso' => 'procedimiento',
                'contenido' => "DIAGNÓSTICO DE CONFLICTOS DE PUERTOS EN LABORATORIOS DE DESARROLLO:\n"
                    . "1. Abrir PowerShell o CMD como administrador y ejecutar 'netstat -ano | findstr :3306' (para MySQL) o ':80' (para Apache).\n"
                    . "2. Identificar el PID responsable y consultar el proceso con 'tasklist /FI \"PID eq <PID>\"'.\n"
                    . "3. Abrir services.msc, localizar el servicio en conflicto (habitualmente MySQL80, MariaDB o W3SVC/IIS), detenerlo y cambiar su Tipo de inicio a 'Manual'.\n"
                    . "4. Reiniciar los servicios en Laragon y verificar conexión PDO local en 127.0.0.1:3306 y acceso a http://localhost.",
                'palabras_clave' => 'laragon, puerto 3306, puerto 80, mysql80, netstat, services.msc, apache no inicia, conflicto puerto, laboratorio desarrollo',
                'ruta_archivo' => null,
                'version' => 1,
                'estado' => 1,
                'horaCreacion' => $ahora,
                'horaModificar' => null,
            ],

            // ================================================================
            // FRENTE 4: EQUIPOS, SOFTWARE E IMPRESORAS (IDs 13..16)
            // ================================================================
            [
                'id' => 13,
                'id_categoria' => 10,
                'id_usuario_creador' => 5,
                'titulo' => 'Restablecimiento de impresoras en red y limpieza de cola de impresión (Spooler)',
                'tipo_recurso' => 'procedimiento',
                'contenido' => "ATENCIÓN DE IMPRESORAS SIN CONEXIÓN O COLA ATASCADA:\n"
                    . "1. Verificar físicamente que la impresora esté encendida, sin atasco de papel, con tóner y conectada a la red (probar ping a su IP fija).\n"
                    . "2. En la PC cliente o servidor de impresión, abrir CMD como administrador y ejecutar:\n"
                    . "   - net stop spooler\n"
                    . "   - Eliminar archivos temporales en C:\\Windows\\System32\\spool\\PRINTERS\\\n"
                    . "   - net start spooler\n"
                    . "3. Confirmar en Propiedades de Impresora > Puertos que apunte al puerto TCP/IP estándar (no WSD) y desactivar 'Usar impresora sin conexión'.\n"
                    . "4. Enviar página de prueba y verificar driver PCL6 institucional.",
                'palabras_clave' => 'impresora sin conexion, cola impresion, spooler, net stop spooler, atasco, puerto tcp ip, wsd, pcl6, secretaria',
                'ruta_archivo' => null,
                'version' => 1,
                'estado' => 1,
                'horaCreacion' => $ahora,
                'horaModificar' => null,
            ],
            [
                'id' => 14,
                'id_categoria' => 11,
                'id_usuario_creador' => 3,
                'titulo' => 'Activación de licencias académicas flotantes e instalación de software en laboratorios',
                'tipo_recurso' => 'manual',
                'contenido' => "GESTIÓN DE SOFTWARE ACADÉMICO Y SERVIDOR DE LICENCIAS CAMPUS:\n"
                    . "1. Verificar que el software solicitado figure en el catálogo institucional autorizado (MATLAB, AutoCAD, SPSS, Visual Studio Code, IntelliJ, JDK, Python).\n"
                    . "2. Para licencias flotantes, validar conectividad al servidor licencias.institucion.edu.pe en el puerto TCP 27000 (requiere red de campus o VPN activa).\n"
                    . "3. Ejecutar la instalación con cuenta de administrador técnico de laboratorio y comprobar variables de entorno (JAVA_HOME, PATH) para todos los usuarios.\n"
                    . "4. Si el laboratorio usa congelamiento de disco (Deep Freeze), descongelar antes de instalar, probar ejecución y volver a congelar.",
                'palabras_clave' => 'licencia flotante, software academico, matlab, autocad, spss, servidor licencias, puerto 27000, deep freeze, instalar ide',
                'ruta_archivo' => null,
                'version' => 1,
                'estado' => 1,
                'horaCreacion' => $ahora,
                'horaModificar' => null,
            ],
            [
                'id' => 15,
                'id_categoria' => 12,
                'id_usuario_creador' => 5,
                'titulo' => 'Diagnóstico de proyectores multimedia sin señal HDMI o VGA en aulas',
                'tipo_recurso' => 'procedimiento',
                'contenido' => "PROCEDIMIENTO ANTE PROYECTOR MULTIMEDIA 'SIN SEÑAL':\n"
                    . "1. En la laptop docente presionar Win + P y seleccionar modo 'Duplicar' o 'Extender'.\n"
                    . "2. En el control remoto o panel del proyector, presionar 'Source / Input' y alternar entre HDMI1, HDMI2 y Computer/VGA.\n"
                    . "3. Revisar adaptadores USB-C a HDMI o Mini-DisplayPort y probar con un cable HDMI de repuesto certificado para descartar daño en el cable empotrado.\n"
                    . "4. Ajustar la resolución de salida a 1920x1080 a 60 Hz (o 1280x800 en proyectores WXGA).\n"
                    . "5. Si el proyector enciende con LED rojo parpadeante de lámpara/temperatura, apagar, limpiar filtro de polvo y programar reemplazo preventivo.",
                'palabras_clave' => 'proyector, sin señal, hdmi, vga, win+p, aula multimedia, adaptador usb-c, lampara proyector, resolucion',
                'ruta_archivo' => null,
                'version' => 1,
                'estado' => 1,
                'horaCreacion' => $ahora,
                'horaModificar' => null,
            ],
            [
                'id' => 16,
                'id_categoria' => 12,
                'id_usuario_creador' => 5,
                'titulo' => 'Recuperación de estaciones de trabajo sin encendido tras corte eléctrico',
                'tipo_recurso' => 'procedimiento',
                'contenido' => "PROTOCOLO DE RECUPERACIÓN DE PC SIN ARRANQUE TRAS CORTE DE ENERGÍA:\n"
                    . "1. Comprobar toma de corriente, estabilizador de voltaje o UPS verificando si el disyuntor térmico (botón reset) se activó.\n"
                    . "2. Realizar descarga residual de la fuente ATX: desconectar el cable AC de la PC y mantener presionado el botón de encendido durante 30 a 60 segundos.\n"
                    . "3. Conectar nuevamente la PC a un estabilizador certificado operativo y encender verificando LED de placa base, ventiladores y secuencia POST.\n"
                    . "4. Si emite pitidos de memoria o no da video, apagar, retirar corriente y reasentar módulos RAM antes de escalar por reemplazo de fuente de poder.",
                'palabras_clave' => 'pc no enciende, sin arranque, corte electrico, estabilizador, ups, disyuntor termico, fuente atx, descarga residual, post',
                'ruta_archivo' => null,
                'version' => 1,
                'estado' => 1,
                'horaCreacion' => $ahora,
                'horaModificar' => null,
            ],
        ];

        DB::table('BaseConocimiento')->insert($articulos);
    }
}
