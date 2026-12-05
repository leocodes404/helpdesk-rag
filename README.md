# HelpDesk RAG — Plataforma Web para Gestión Inteligente de Tickets y Soporte TI

Plataforma web para la recepción, triaje, gestión y resolución asistida de incidencias tecnológicas en entornos institucionales universitarios. Desarrollada en **PHP 8 puro + PDO + cURL + MySQL InnoDB (13 tablas en 3FN)** bajo arquitectura **MVC + Capa de Servicios** (sin Laravel, sin Composer y sin frameworks externos), con controles de seguridad **OWASP**, manejo global de errores HTML/JSON e integración real con **Google Gemini API (`gemini-3.5-flash-lite`)** mediante un pipeline **RAG (Retrieval-Augmented Generation)** con anonimización PII y auditoría *Human-in-the-Loop*.

---

## 📌 Información Académica y Equipo

* **Institución:** Universidad Nacional del Santa (UNS) — Facultad de Ingeniería
* **Escuela:** Escuela Profesional de Ingeniería de Sistemas e Informática (EPISI)
* **Curso:** Aplicaciones Distribuidas I — Ciclo 2026-II
* **Docente:** Dr. Mirko Manrique Ronceros
* **Equipo:** **NexusDesk (Grupo 02)**

| Integrante | Código | Rol Asignado |
| :--- | :---: | :--- |
| **Carranza Albujar, Anthony Leonardo** | `0202414007` | Inteligencia Artificial y Lógica RAG |
| **Carrillo Navarro, Kelvin Jefferson** | `0202414008` | Documentación, Calidad y Pruebas |
| **Crisanto Santiago, Michel Aurelio** | `0202414013` | Base de Datos y Modelado Relacional |
| **Norabuena Melgarejo, Joshua** | `0202414031` | Frontend, Vistas e Interfaz |
| **Ramirez Saldaña, Carlos Fabrizio** | `0202414040` | Backend y Arquitectura de Servidor |

---

## 🛠️ Stack Tecnológico y Arquitectura Real (MVC + Capa de Servicios)

* **Backend:** PHP 8.1+ puro (`pdo_mysql`, `curl`, `openssl`, `fileinfo`, `mbstring`), cero dependencias de terceros.
* **Base de Datos:** MySQL 8.0+ / MariaDB 10.4+ con motor **InnoDB** (`utf8mb4_unicode_ci`), **13 tablas normalizadas en 3FN**, llave foránea compuesta `(id_servicio, id_categoria)`, índice `FULLTEXT` en `BaseConocimiento` y secuencia transaccional `SecuenciaTickets` (`SELECT ... FOR UPDATE`).
* **Frontend:** HTML5 semántico, CSS3 moderno con **Modo Claro / Modo Oscuro** persistente anti-FOUC y JavaScript Vanilla (ES6+).
* **Integración IA:** Cliente HTTP nativo **PHP cURL** hacia `Google Gemini REST API` (`gemini-3.5-flash-lite`) con soporte experimental **Con RAG** vs. **Sin RAG (Línea Base)**.

```text
helpdesk-rag/
├── index.php                                  # Front Controller único, manejadores globales y enrutador (25 rutas)
├── .htaccess                                  # Reglas Apache: bloqueo 403 a .env/.sql y carpetas internas
├── .gitignore                                 # Excluye .env, .env.* (salvo .env.example), *.log y uploads/*
├── .env.example                               # Plantilla segura de variables de entorno (versionada en Git)
├── .env                                       # Variables locales reales (SOLO local, ignorado por Git)
├── README.md                                  # Documentación técnica, despliegue, cuentas demo y pruebas E2E
│
├── config/
│   ├── env.php                                # Cargador ligero de .env en PHP puro (sin Composer)
│   └── conexion.php                           # Conexión PDO preparada (EMULATE_PREPARES=false) y DatabaseConnectionException
│
├── app/
│   ├── controllers/
│   │   ├── AuthController.php                 # Login (password_verify), registro Solicitante (Rol 1) y logout POST
│   │   ├── PanelController.php                # Dashboard por rol, KPIs reales, bandejas y trazas de auditoría
│   │   ├── TicketController.php               # Registro, consulta pública JSON, asignación, resolución, cierre y evidencias
│   │   ├── ConocimientoController.php         # CRUD de Base de Conocimiento (Supervisor / Admin + CSRF)
│   │   ├── CatalogoController.php             # Gestión de Servicios, Categorías, Prioridades y Estados (Admin)
│   │   ├── UsuarioController.php              # Alta y activación/desactivación de usuarios (Admin)
│   │   └── IaController.php                   # Endpoints JSON protegidos: consulta RAG real y veredicto humano
│   ├── models/
│   │   ├── TicketModel.php                    # Tickets, SecuenciaTickets (FOR UPDATE), Evidencias y DiagnosticoSoluciones
│   │   ├── UsuarioModel.php                   # Usuarios, Roles y validación de técnicos activos
│   │   ├── HistorialModel.php                 # Bitácora inmutable HistorialEstados
│   │   ├── CatalogoModel.php                  # Servicios, Categorías, Prioridades y Estados
│   │   ├── ConocimientoModel.php              # CRUD BaseConocimiento + recuperación FULLTEXT con respaldo LIKE
│   │   └── EvaluacionIaModel.php              # Trazas EvaluacionesIA, decisiones humanas y métricas reales
│   └── services/
│       ├── SecurityHelper.php                 # Manejador global de errores (HTML/JSON), sesiones seguras, CSRF y logs
│       ├── TicketService.php                  # Transacciones ACID, máquina de estados y validación de adjuntos
│       └── RagService.php                     # Anonimización PII, recuperación documental y cliente cURL Gemini API
│
├── views/
│   ├── publico/
│   │   ├── index.php                          # Landing page institucional (Modo Claro / Oscuro)
│   │   ├── ticket.php                         # Formulario público en 2 pasos con adjunto de evidencia (≤ 5 MB)
│   │   ├── confirmacion.php                   # Emisión del código correlativo TCK-XXXX
│   │   ├── seguimiento.php                    # Consulta pública en vivo del ticket por código y correo
│   │   └── error.php                          # Vista reutilizable de errores HTTP (400, 403, 404, 405, 500, 503)
│   └── erp/
│       ├── login.php                          # Acceso y registro público de Solicitantes (con CSRF)
│       └── panel.php                          # Panel ERP modular por roles (Dashboard, Bandeja, RAG, KB, Catálogos, Auditoría)
│
├── assets/
│   ├── css/                                   # theme.css, landing.css, auth.css, panel.css, estilos.css
│   ├── js/                                    # theme.js, landing.js, auth.js, app.js, login-bg.js, robot-hint.js
│   └── img/                                   # Logos, íconos y recursos gráficos del asistente TOTO
│
├── database/
│   ├── Script_CrearDataBase_HelpDeskRAG.sql   # Esquema DDL completo (13 tablas InnoDB 3FN + FULLTEXT)
│   └── Script_Pruebas.sql                     # Semillas sintéticas (13 usuarios, 14 tickets, 12 artículos KB; EvaluacionesIA vacía)
│
└── uploads/
    ├── .gitkeep
    └── .htaccess                              # Bloquea ejecución PHP y acceso directo HTTP a evidencias
```

---

## ⚙️ Requisitos e Instalación Paso a Paso

### Requisitos previos
* **PHP 8.1 o superior** con las extensiones habilitadas: `pdo_mysql`, `curl`, `openssl`, `fileinfo` y `mbstring`.
* **MySQL 8.0+** (o MariaDB 10.4+) con motor **InnoDB** y soporte `FULLTEXT`.
* **Apache 2.4+** con `mod_rewrite` y `mod_headers` activos.
* Una clave válida de **Google AI Studio** (`GEMINI_API_KEY`) configurada únicamente en `.env`.

### 1. Instalación local en Laragon (Windows)
1. Coloca el proyecto dentro del directorio web de Laragon (ej. `C:\laragon\www\helpdesk-rag`).
2. Crea tu archivo `.env` local a partir de la plantilla versionada `.env.example`:
   ```powershell
   Copy-Item .env.example .env
   ```
3. Edita `.env` (nunca se sube a Git) y configura tus credenciales locales y tu clave de Gemini:
   ```ini
   APP_ENV=local
   DB_HOST=127.0.0.1
   DB_PORT=3306
   DB_NAME=helpdesk_rag
   DB_USER=root
   DB_PASS=
   GEMINI_API_KEY=TU_CLAVE_REAL_DE_GOOGLE_AI_STUDIO
   GEMINI_MODEL=gemini-3.5-flash-lite
   ```
4. Enciende **Apache** y **MySQL** en Laragon e importa los scripts SQL en este **orden exacto**:
   ```powershell
   mysql -u root < database/Script_CrearDataBase_HelpDeskRAG.sql
   mysql -u root < database/Script_Pruebas.sql
   ```
   *(También puedes abrirlos y ejecutarlos con **F9** desde **HeidiSQL** en ese mismo orden.)*
5. Verifica en el `php.ini` de Laragon que `curl.cainfo` apunte a `C:\laragon\etc\ssl\cacert.pem` (el sistema además lo detecta automáticamente en `RagService.php`).
6. Abre en el navegador: `http://localhost/helpdesk-rag/`.

### 2. Despliegue en Hosting Compartido Linux
1. Sube todos los archivos respetando exactamente mayúsculas y minúsculas (Linux es *case-sensitive* en rutas y nombres de tablas SQL).
2. Crea la base de datos en cPanel/phpMyAdmin e importa primero `database/Script_CrearDataBase_HelpDeskRAG.sql` y luego `database/Script_Pruebas.sql`.
3. Crea manualmente el archivo `.env` en la raíz del hosting con `APP_ENV=production`, credenciales MySQL de producción, `GEMINI_API_KEY` y `GEMINI_MODEL=gemini-3.5-flash-lite`.
4. Otorga permisos de escritura (`755`) a `uploads/` conservando `uploads/.htaccess`.
5. Verifica que el acceso directo por navegador a `/.env` y `/database/Script_CrearDataBase_HelpDeskRAG.sql` responda `403 Forbidden`.

---

## 🔐 Cuentas de Prueba / Demostración (Datos Sintéticos)

> **Aviso:** Todas las cuentas, correos, teléfonos e incidencias cargadas por `database/Script_Pruebas.sql` son **100 % sintéticos para demostración académica** (cero datos personales reales). Todas comparten la contraseña **`password`** almacenada con hash `bcrypt`.

| Rol | Nombre | Correo (Usuario) | Contraseña | Estado | Módulos que puede probar |
| :--- | :--- | :--- | :---: | :---: | :--- |
| **Administrador** (`4`) | Lucía Paredes | `lucia.paredes@institucion.edu.pe` | `password` | `Activo` | Acceso total: Dashboard global, Bandeja/Asignación, Atención RAG, Base de Conocimiento (CRUD), Usuarios y Roles, Catálogos (4 tablas) e Historial/Auditoría IA |
| **Supervisor** (`2`) | Diego Salazar | `diego.salazar@institucion.edu.pe` | `password` | `Activo` | Triaje y asignación de tickets (`TCK-0001..0003`), cierre de tickets resueltos (`TCK-0008..0010`), CRUD Base de Conocimiento y Auditoría IA |
| **Supervisor** (`2`) | Andrea Morales | `andrea.morales@institucion.edu.pe` | `password` | `Activo` | Mismos permisos de supervisión para pruebas multi-supervisor y bitácora |
| **Técnico TI** (`3`) | Juan Álvarez | `tecnico@institucion.edu.pe` | `password` | `Activo` | Tickets asignados en atención (`TCK-0004`, `TCK-0005`, `TCK-0006`), Asistente RAG real (`con_rag` / `sin_rag`), veredicto humano y consulta KB (solo lectura) |
| **Técnico TI** (`3`) | Rodrigo Benítez | `rodrigo.benitez@institucion.edu.pe` | `password` | `Activo` | Atención de ticket asignado (`TCK-0007` — VPN), Asistente RAG y consulta KB |
| **Técnico TI** (`3`) | Sofía Herrera | `sofia.herrera@institucion.edu.pe` | `password` | `Activo` | Consulta de historial de tickets atendidos (`TCK-0009`, `TCK-0012`) y KB solo lectura |
| **Técnico TI** (`3`) | Marco Gutiérrez | `marco.gutierrez@institucion.edu.pe` | `password` | `Inactivo` | Prueba de bloqueo de acceso para cuentas inactivas y reactivación desde Usuarios y Roles |
| **Solicitante** (`1`) | Carlos Mendoza | `carlos.mendoza@institucion.edu.pe` | `password` | `Activo` | Panel de "Mis Tickets" (`TCK-0004`, `TCK-0008`, `TCK-0011`) y seguimiento público |
| **Solicitante** (`1`) | Valeria Quispe | `valeria.quispe@institucion.edu.pe` | `password` | `Activo` | Panel de "Mis Tickets" (`TCK-0005`, `TCK-0012`) y seguimiento público |
| **Solicitante** (`1`) | Mateo Vargas | `mateo.vargas@institucion.edu.pe` | `password` | `Activo` | Panel de "Mis Tickets" (`TCK-0001`, `TCK-0007`, `TCK-0014`) y seguimiento público |
| **Solicitante** (`1`) | Camila Rojas | `camila.rojas@institucion.edu.pe` | `password` | `Activo` | Panel de "Mis Tickets" (`TCK-0002`, `TCK-0009`) y seguimiento público |
| **Solicitante** (`1`) | Sebastián Flores | `sebastian.flores@institucion.edu.pe` | `password` | `Activo` | Panel de "Mis Tickets" (`TCK-0003`, `TCK-0010`) y seguimiento público |
| **Solicitante** (`1`) | Gabriela Navarro | `gabriela.navarro@institucion.edu.pe` | `password` | `Activo` | Panel de "Mis Tickets" (`TCK-0006`, `TCK-0013`) y seguimiento público |

---

## 🧭 Tabla de Rutas Activas (`index.php`)

| Ruta (`index.php?ruta=...`) | Método HTTP | Controlador / Vista | CSRF | Permiso RBAC |
| :--- | :---: | :--- | :-: | :--- |
| `inicio` *(default)* | GET | `views/publico/index.php` | — | Público |
| `ticket` | GET | `TicketController::formulario()` | Genera token | Público |
| `guardar-ticket` | POST | `TicketController::guardar()` | Sí | Público |
| `seguimiento` | GET | `views/publico/seguimiento.php` | — | Público |
| `api-consultar-ticket` / `consultar-ticket` | GET (JSON) | `TicketController::consultarPublico()` | — | Público (código + correo exacto) |
| `login` | GET | `AuthController::mostrarLogin()` | Genera token | Público (redirige si hay sesión) |
| `autenticar` | POST | `AuthController::autenticar()` | Sí | Público (`password_verify`) |
| `registrar` / `registrar-usuario` | POST | `AuthController::registrar()` | Sí | Público (forzado a Rol `1` Solicitante) |
| `logout` | POST | `AuthController::logout()` | Sí | Sesión activa |
| `panel` | GET | `PanelController::mostrar()` | — | Sesión activa (vista por rol) |
| `asignar-ticket` | POST | `TicketController::asignarTecnico()` | Sí | Supervisor (`2`) / Admin (`4`) |
| `resolver-ticket` | POST | `TicketController::resolver()` | Sí | Técnico asignado (`3`) / Sup (`2`) / Admin (`4`) |
| `cerrar-ticket` | POST | `TicketController::cerrar()` | Sí | Supervisor (`2`) / Admin (`4`) *(desde Resuelto)* |
| `ver-evidencia` | GET | `TicketController::verEvidencia()` | — | Sesión + dueño / técnico asignado / Sup / Admin |
| `crear-conocimiento` | POST | `ConocimientoController::crear()` | Sí | Supervisor (`2`) / Admin (`4`) |
| `editar-conocimiento` | POST | `ConocimientoController::actualizar()` | Sí | Supervisor (`2`) / Admin (`4`) |
| `cambiar-estado-conocimiento` | POST | `ConocimientoController::cambiarEstado()` | Sí | Supervisor (`2`) / Admin (`4`) |
| `api-consultar-rag` | POST (JSON) | `IaController::consultarRag()` | Sí (`X-CSRF-Token`) | Supervisor (`2`) / Técnico asignado (`3`) / Admin (`4`) |
| `api-decision-ia` | POST (JSON) | `IaController::registrarDecision()` | Sí (`X-CSRF-Token`) | Supervisor (`2`) / Técnico dueño/asignado (`3`) / Admin (`4`) |
| `crear-usuario` | POST | `UsuarioController::crear()` | Sí | Solo Admin (`4`) |
| `cambiar-estado-usuario` | POST | `UsuarioController::cambiarEstado()` | Sí | Solo Admin (`4`) |
| `crear-servicio` | POST | `CatalogoController::crearServicio()` | Sí | Solo Admin (`4`) |
| `crear-categoria` | POST | `CatalogoController::crearCategoria()` | Sí | Solo Admin (`4`) |
| `crear-prioridad` | POST | `CatalogoController::crearPrioridad()` | Sí | Solo Admin (`4`) |
| `crear-estado` | POST | `CatalogoController::crearEstado()` | Sí | Solo Admin (`4`) |

*(Cualquier ruta inexistente devuelve HTTP `404` y cualquier acceso GET indebido a una ruta POST devuelve HTTP `405` mediante `views/publico/error.php` o JSON estructurado.)*

---

## 🤖 Integración Real de IA (Gemini API + RAG) y Seguridad OWASP

### Pipeline RAG Real (`app/services/RagService.php`)
* **Modelo y endpoint:** `gemini-3.5-flash-lite` sobre `https://generativelanguage.googleapis.com/v1beta/models/{MODEL}:generateContent` con llave en cabecera `x-goog-api-key` (nunca en URL, BD ni logs).
* **Parámetros de inferencia:** `temperature = 0.2`, `maxOutputTokens = 1024`, `responseMimeType = "application/json"`, `CURLOPT_TIMEOUT = 25s`, `CURLOPT_CONNECTTIMEOUT = 10s`, `CURLOPT_IPRESOLVE = CURL_IPRESOLVE_V4` y TLS estricto (`VERIFYPEER = true`, `VERIFYHOST = 2`).
* **Anonimización PII obligatoria:** Antes de contactar a Gemini se reemplazan correos → `[CORREO_OCULTO]`, teléfonos → `[TELEFONO_OCULTO]`, códigos/DNI de 8–10 dígitos → `[ID_OCULTO]` y nombre/apellido del solicitante → `[SOLICITANTE]`.
* **Modos experimentales:**
  * **`con_rag`:** Recupera los Top-3 artículos activos (`estado = 1`) de `BaseConocimiento` usando `FULLTEXT` (`NATURAL LANGUAGE MODE`) con respaldo `LIKE` y categoría, exigiendo citas exactas (`KB-XXX`).
  * **`sin_rag`:** Línea base sin documentos institucionales (`fuentes_citadas = []`) para comparación objetiva.
* **Trazabilidad y métricas reales:** Cada llamada persiste consulta anonimizada, fuentes recuperadas, respuesta JSON, modelo, latencia real (`hrtime` en `ms`) y decisión humana (`pendiente` / `aceptada` / `modificada` / `descartada`) en `EvaluacionesIA` (esta tabla inicia vacía en `Script_Pruebas.sql` para que todo dato sea 100 % real).

### Controles de Seguridad OWASP y Manejo de Errores
* **SQL Injection:** 100 % sentencias preparadas PDO (`PDO::ATTR_EMULATE_PREPARES => false`) aisladas exclusivamente en `app/models/`.
* **XSS:** Escape estricto `htmlspecialchars(..., ENT_QUOTES, 'UTF-8')` en vistas PHP y construcción segura del DOM (`createElement` + `textContent`) en `assets/js/app.js`.
* **CSRF:** Tokens de 256 bits (`random_bytes(32)`) validados con `hash_equals` en todos los formularios POST (incluido `logout`) y en cabecera `X-CSRF-Token` para APIs JSON.
* **RBAC y Sesiones:** `password_hash`/`password_verify`, `session_regenerate_id(true)`, cookies `HttpOnly` + `SameSite=Lax` + `use_strict_mode=1`, registro público bloqueado al Rol `1` y validación de propiedad/asignación en servidor.
* **Archivos y `.htaccess`:** Bloqueo `403` en `.htaccess` para `.env`, `.sql` y carpetas internas (`app/`, `config/`, `database/`, `views/`); `uploads/.htaccess` deshabilita ejecución PHP y niega acceso directo; evidencias validadas por MIME real (`finfo`) y servidas únicamente por `ver-evidencia`.
* **Manejo global de errores:** `display_errors = 0`, `set_error_handler`, `set_exception_handler` y `register_shutdown_function` con respuestas limpias `400/401/403/404/405/500/503` (HTML en `views/publico/error.php` o JSON estructurado en `api-*`), traduciendo errores PDO (`1062`, `1451`, `1452`) y fallos de red/MySQL sin filtrar trazas técnicas.

---

## 🧪 Guía Rápida de Pruebas Extremo a Extremo (E2E)

| # | Flujo a probar | Pasos rápidos | Resultado esperado |
| :-: | :--- | :--- | :--- |
| **1** | **Registro público + evidencia** | Abrir `index.php?ruta=ticket`, registrar incidencia adjuntando una imagen PNG/PDF ≤ 5 MB y enviar. | Se emite **`TCK-0015`** (desde `SecuenciaTickets`), se almacena el archivo en `uploads/` con nombre aleatorio y se registra el evento inicial en `HistorialEstados`. |
| **2** | **Triaje y asignación (Supervisor)** | Ingresar como `diego.salazar@institucion.edu.pe` / `password`, ir a **Bandeja y Asignación** y asignar `TCK-0001` (o `TCK-0015`) a Juan Álvarez con prioridad Alta. | El ticket cambia de `Registrado` a `En Atención`, se asigna al técnico y se audita en `HistorialEstados`. |
| **3** | **CRUD Base de Conocimiento** | Como Supervisor o Admin, abrir **Base de Conocimiento**, filtrar por inactivos (ver `KB-012`), crear un artículo nuevo, editarlo y probar Desactivar/Activar. | Persistencia real en `BaseConocimiento`; los técnicos solo ven artículos con `estado = 1` en modo lectura. |
| **4** | **Asistente RAG real (`Con RAG` vs `Sin RAG`)** | Ingresar como `tecnico@institucion.edu.pe` / `password`, abrir **`TCK-0004`** (contiene datos PII sintéticos) y consultar en **Con RAG**; luego repetir en **Sin RAG**. | Llamada real a `gemini-3.5-flash-lite`, PII redactada en `EvaluacionesIA`, cita `KB-001` en **Con RAG** y sin citas en **Sin RAG**, con latencia real en `ms`. |
| **5** | **Veredicto humano y resolución** | Pulsar **Aceptar y aplicar** (o **Modificar** / **Descartar**), completar diagnóstico y guardar como **Resuelto**. | Se actualiza `EvaluacionesIA.decision_tecnico`, se guarda `DiagnosticoSoluciones`, se actualiza `Tickets.id_estado`/`fechaCierre` y se registra en `HistorialEstados`. |
| **6** | **Cierre, Auditoría y Seguimiento** | Como Supervisor, cerrar `TCK-0008` (o el ticket resuelto), revisar **Historial y Auditoría** (KPIs reales de IA) y consultar **`TCK-0011`** + `carlos.mendoza@institucion.edu.pe` en `index.php?ruta=seguimiento`. | El seguimiento público muestra estado `Cerrado` y solución aplicada real; el dashboard de auditoría refleja latencia promedio y tasa de adopción reales. |
| **7** | **Seguridad OWASP y manejo de errores** | Probar `/.env` (`403`), `?ruta=inexistente` (`404`), `?ruta=logout` por GET (`405`), cuenta inactiva `marco.gutierrez@institucion.edu.pe` y MySQL detenido (`503`). | Respuestas controladas con `views/publico/error.php` o alertas limpias, cero trazas PHP/SQL expuestas y cero botones congelados. |
