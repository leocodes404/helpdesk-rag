# HelpDesk RAG - Sistema Web de Gestión de Tickets TI

Aplicación web cliente-servidor desarrollada en PHP 8, PDO y MySQL para registrar, asignar, atender y dar seguimiento a incidencias de soporte TI en una institución educativa. Este proyecto corresponde al curso de Aplicaciones Distribuidas I de la Escuela Profesional de Ingeniería de Sistemas e Informática, Universidad Nacional del Santa.

## Tecnologías utilizadas

- PHP 8 (PDO para consultas a la base de datos)
- MySQL / MariaDB
- HTML5, CSS3 y JavaScript
- Apache (entorno local probado en Laragon)

## Estructura del proyecto

```text
helpdesk-rag/
├── index.php                                  # Página de inicio pública
├── ticket.php                                 # Formulario público para registrar incidencias
├── confirmacion.php                           # Comprobante con el código de ticket generado
├── seguimiento.php                            # Consulta pública de estado y técnico asignado
├── login.php                                  # Inicio de sesión y registro de solicitantes
├── panel.php                                  # Panel de gestión según el rol del usuario
├── error.php                                  # Pantalla para errores de página o servidor
├── .env.example                               # Plantilla de variables de conexión a MySQL
├── .htaccess                                  # Reglas básicas de acceso en Apache
├── .gitignore                                 # Archivos ignorados por Git
├── README.md                                  # Documentación del proyecto
├── config/
│   ├── env.php                                # Carga de variables desde el archivo .env
│   └── conexion.php                           # Conexión a MySQL mediante PDO
├── includes/
│   ├── seguridad.php                          # Sesiones, CSRF, escape HTML, manejo de errores y cache-busting
│   ├── toto_error.php                         # Componente reutilizable de mensajes de error con TOTO
│   └── rate_limit_login.php                   # Control de intentos de acceso con bloqueo progresivo
├── acciones/
│   ├── autenticar.php                         # Procesa el inicio de sesión y valida el límite de intentos
│   ├── registrar_usuario.php                  # Procesa el registro público de solicitantes
│   ├── logout.php                             # Cierra la sesión activa
│   ├── guardar_ticket.php                     # Registra un ticket nuevo y guarda su adjunto
│   ├── asignar_ticket.php                     # Asigna técnico y prioridad a un ticket
│   ├── resolver_ticket.php                    # Guarda diagnóstico, solución y cambio de estado
│   ├── cerrar_ticket.php                      # Cierra definitivamente un ticket resuelto
│   ├── ver_evidencia.php                      # Descarga o visualiza archivos adjuntos del ticket
│   ├── crear_usuario.php                      # Registra nuevos usuarios desde el panel
│   ├── cambiar_estado_usuario.php             # Activa o desactiva cuentas de usuario
│   ├── crear_servicio.php                     # Agrega un servicio al catálogo
│   ├── crear_categoria.php                    # Agrega una categoría asociada a un servicio
│   ├── crear_prioridad.php                    # Agrega un nivel de prioridad y su SLA
│   └── crear_estado.php                       # Agrega un estado de ticket al catálogo
├── api/
│   └── consultar_ticket.php                   # Devuelve en JSON los datos del ticket consultado
├── assets/
│   ├── css/
│   │   ├── theme.css                          # Variables de tema claro y oscuro
│   │   ├── landing.css                        # Estilos de la página de inicio
│   │   ├── estilos.css                        # Estilos de vistas públicas (ticket, confirmación, seguimiento)
│   │   ├── auth.css                           # Estilos de la pantalla de inicio de sesión y registro
│   │   ├── panel.css                          # Estilos del panel interno
│   │   └── toto-errores.css                   # Estilos y animaciones de errores con TOTO
│   ├── js/
│   │   ├── theme.js                           # Cambio y persistencia del modo claro/oscuro
│   │   ├── landing.js                         # Carrusel e interacciones de la página de inicio
│   │   ├── auth.js                            # Validaciones y pestañas del login/registro
│   │   ├── login-bg.js                        # Fondo animado del login
│   │   ├── app.js                             # Navegación, filtros y acciones del panel
│   │   ├── robot-hint.js                      # Globo de ayuda de la mascota en formularios públicos
│   │   └── toto-errores.js                    # Modales, errores en línea y cuenta regresiva de bloqueo
│   └── img/                                   # Imágenes, logos, fondos e ilustraciones de TOTO
├── database/
│   └── Script_HelpDesk_ClienteServidor.sql    # Script único con la base de datos y datos de prueba
└── uploads/
    ├── .gitkeep                               # Mantiene la carpeta en el repositorio
    └── .htaccess                              # Restringe el acceso directo a los adjuntos
```

## Instalación y ejecución local (Laragon)

1. Clona el repositorio o copia la carpeta `helpdesk-rag` dentro del directorio `www` de Laragon (por ejemplo, `C:\laragon\www\helpdesk-rag`).
2. Crea un archivo `.env` en la raíz del proyecto tomando como base `.env.example` y verifica los datos de conexión a MySQL (`APP_ENV`, `DB_HOST`, `DB_PORT`, `DB_NAME`, `DB_USER` y `DB_PASS`).
3. Abre HeidiSQL o phpMyAdmin e importa el archivo `database/Script_HelpDesk_ClienteServidor.sql`, el cual crea la base de datos `helpdesk_rag`, las tablas operativas y los datos de prueba.
4. Inicia Apache y MySQL desde Laragon y abre en el navegador `http://localhost/helpdesk-rag/`.

## Roles y flujo del sistema

El sistema maneja cuatro roles definidos en la base de datos:

- Solicitante: puede registrar incidencias desde `ticket.php` (con o sin cuenta), consultar el avance en `seguimiento.php` o ingresar a `panel.php` para revisar únicamente sus propios tickets.
- Técnico: revisa en `panel.php` los tickets asignados a su cuenta, visualiza evidencias adjuntas y registra el diagnóstico técnico, la solución aplicada y el cambio de estado.
- Supervisor: accede a la bandeja general de tickets para asignar un técnico activo y definir la prioridad, valida y cierra tickets resueltos, y consulta el historial de cambios.
- Administrador: cuenta con acceso a todos los módulos operativos, además de la gestión de usuarios, roles y catálogos (servicios, categorías, prioridades y estados).

Recorrido habitual de un ticket:

1. Registrado: el usuario envía su incidencia desde `ticket.php` (opcionalmente con una captura o PDF de hasta 5 MB), recibe su código correlativo en `confirmacion.php` y el ticket queda pendiente de asignación.
2. En Atención: un supervisor o administrador selecciona el ticket en `panel.php`, elige un técnico activo y una prioridad, y guarda la asignación.
3. Resuelto: el técnico asignado atiende el caso desde `panel.php`, ingresa el diagnóstico técnico y la solución aplicada, y actualiza el estado a Resuelto.
4. Cerrado: el supervisor o administrador verifica la atención y realiza el cierre definitivo del ticket.

En cualquier momento, el solicitante puede ingresar el código del ticket y su correo en `seguimiento.php` para ver el estado actual, el técnico asignado y la solución registrada.

## Cuentas de prueba

Todos los usuarios siguientes son datos ficticios cargados por `database/Script_HelpDesk_ClienteServidor.sql` para probar el sistema. La contraseña de todas las cuentas es `password`.

| Rol | Nombre | Correo | Contraseña | Estado |
| :--- | :--- | :--- | :--- | :--- |
| Administrador | Lucía Paredes | lucia.paredes@institucion.edu.pe | password | Activo |
| Supervisor | Diego Salazar | diego.salazar@institucion.edu.pe | password | Activo |
| Supervisor | Andrea Morales | andrea.morales@institucion.edu.pe | password | Activo |
| Técnico | Juan Alvarez | tecnico@institucion.edu.pe | password | Activo |
| Técnico | Rodrigo Benitez | rodrigo.benitez@institucion.edu.pe | password | Activo |
| Técnico | Sofía Herrera | sofia.herrera@institucion.edu.pe | password | Activo |
| Técnico | Marco Gutierrez | marco.gutierrez@institucion.edu.pe | password | Inactivo |
| Solicitante | Carlos Mendoza | carlos.mendoza@institucion.edu.pe | password | Activo |
| Solicitante | Valeria Quispe | valeria.quispe@institucion.edu.pe | password | Activo |
| Solicitante | Mateo Vargas | mateo.vargas@institucion.edu.pe | password | Activo |
| Solicitante | Camila Rojas | camila.rojas@institucion.edu.pe | password | Activo |
| Solicitante | Sebastián Flores | sebastian.flores@institucion.edu.pe | password | Activo |
| Solicitante | Gabriela Navarro | gabriela.navarro@institucion.edu.pe | password | Activo |

## Integrantes (Grupo 02 - NexusDesk)

- Carranza Albujar, Anthony Leonardo
- Carrillo Navarro, Kelvin Jefferson
- Crisanto Santiago, Michel Aurelio
- Norabuena Melgarejo, Joshua
- Ramírez Saldaña, Carlos Fabrizio
