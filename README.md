# HelpDesk RAG — v3.1.0

![Laravel 12](https://img.shields.io/badge/Laravel-12-FF2D20?style=flat-square&logo=laravel&logoColor=white)
![PHP 8.2+](https://img.shields.io/badge/PHP-8.2%2B-777BB4?style=flat-square&logo=php&logoColor=white)
![MySQL 8](https://img.shields.io/badge/MySQL-8%20InnoDB-4479A1?style=flat-square&logo=mysql&logoColor=white)
![Gemini API](https://img.shields.io/badge/Google%20Gemini-3.5%20Flash%20Lite-4285F4?style=flat-square&logo=google&logoColor=white)
![RAG](https://img.shields.io/badge/Arquitectura-MVC%20%2B%20RAG-06B6D4?style=flat-square)

Plataforma web institucional para la gestión inteligente de tickets y soporte técnico TI con recuperación documental **RAG (Retrieval-Augmented Generation)**, supervisión humana obligatoria (*Human-in-the-Loop*) y módulo de experimentación controlada (`sin_rag` vs. `con_rag` sobre 50 casos sintéticos).

---

## Información Académica y Equipo

- **Institución:** Universidad Nacional del Santa (UNS) — Facultad de Ingeniería
- **Escuela:** Escuela Profesional de Ingeniería de Sistemas e Informática (EPISI)
- **Curso:** Aplicaciones Distribuidas I — Ciclo 2026-II
- **Docente:** Dr. Mirko Manrique Ronceros
- **Equipo:** **NexusDesk (Grupo 02)**

| Integrante | Código | Rol Asignado |
| :--- | :---: | :--- |
| **Carranza Albujar, Anthony Leonardo** | `0202414007` | Inteligencia Artificial y Lógica RAG |
| **Carrillo Navarro, Kelvin Jefferson** | `0202414008` | Documentación, Calidad y Pruebas |
| **Crisanto Santiago, Michel Aurelio** | `0202414013` | Base de Datos y Modelado Relacional |
| **Norabuena Melgarejo, Joshua** | `0202414031` | Frontend, Vistas e Interfaz |
| **Ramírez Saldaña, Carlos Fabrizio** | `0202414040` | Backend y Arquitectura de Servidor |

---

## Descripción del Proyecto y Evolución de Ramas

**HelpDesk RAG** centraliza el ciclo de vida de incidencias TI universitarias (correo institucional, redes/Wi-Fi, cuentas y accesos, plataformas académicas y equipos/impresoras). A diferencia de una mesa de ayuda convencional, incorpora un pipeline RAG que recupera procedimientos oficiales desde una **Base de Conocimiento versionada**, anonimiza datos personales (PII) antes de consultar a **Google Gemini API** y exige validación humana explícita en cada recomendación. Además, integra un entorno experimental reproducible para contrastar respuestas **Sin RAG (Línea Base)** frente a **Con RAG** mediante rúbrica de fidelidad y detección de alucinaciones.

| Rama | Unidad | Versión | Enfoque y Stack | Estado |
| :--- | :---: | :---: | :--- | :--- |
| `entrega-cliente-servidor` | Unidad 2 | `v2.3.6` | Arquitectura Cliente-Servidor en PHP 8 puro + PDO + MySQL (sin MVC ni IA funcional) | Entregada |
| `unidad3-laravel-rag` | Unidad 3 | `v3.1.0` | **Laravel 12 MVC + Eloquent + MySQL 14 tablas + Pipeline RAG + Mini-Chat TOTO + Experimento** | **Activa (por defecto)** |

---

## Arquitectura y Stack Tecnológico

- **Backend:** **Laravel 12 (MVC + Capa de Servicios)** sobre PHP `>= 8.2` (`pdo_mysql`, `mbstring`, `openssl`, `curl`, `fileinfo`), Eloquent ORM con nombres de tablas en `PascalCase`, transacciones ACID y rutas nombradas portables.
- **Base de Datos:** **MySQL 8.0+ / MariaDB 10.6+** con motor InnoDB (`utf8mb4_unicode_ci`), **14 tablas normalizadas en 3FN**, índices compuestos, índice `FULLTEXT(titulo, contenido, palabras_clave)` en `BaseConocimiento` y secuencia atómica `SecuenciaTickets` (`SELECT ... FOR UPDATE`).
- **Inteligencia Artificial:** **Google Gemini API (`gemini-3.5-flash-lite`)** integrada vía cliente HTTP nativo de Laravel con anonimización PII previa, detección automática de `cacert.pem`, timeout estricto y cero respuestas simuladas ante fallos reales.
- **Frontend:** **Blade + HTML5 semántico + CSS3 moderno + JavaScript Vanilla (ES6+)** sin frameworks CSS externos, con **Modo Claro / Modo Oscuro** persistente anti-FOUC, diseño 100 % responsive y mascota interactiva **TOTO**.
- **Despliegue:** **Laragon** en entorno local y **hosting compartido Apache + PHP + MySQL** (FileZilla + phpMyAdmin, compatible con subcarpeta sin SSH).

```text
helpdesk-rag/
├── .htaccess                                    # Protección de archivos sensibles y enrutamiento hacia public/
├── .env.example                                 # Plantilla segura de variables de entorno (sin secretos reales)
├── README.md                                    # Documentación general del proyecto
├── app/
│   ├── Console/Commands/
│   │   └── EjecutarExperimentoRag.php           # Comando CLI: php artisan experimento:ejecutar
│   ├── Exceptions/
│   │   └── RagServiceException.php              # Excepción controlada con código HTTP para fallos de Gemini
│   ├── Http/
│   │   ├── Controllers/
│   │   │   ├── PublicoController.php            # Landing, registro de tickets, comprobante y API de seguimiento
│   │   │   ├── AuthController.php               # Login con rate limit progresivo, registro Solicitante y logout
│   │   │   ├── PanelController.php              # Dashboard por rol, KPIs reales y carga modular del panel
│   │   │   ├── TicketGestionController.php      # Asignación, comentarios sin cierre, resolución, devolución/cierre y evidencias
│   │   │   ├── AdminController.php              # CRUD completo (crear, editar, toggle) de Usuarios y Catálogos
│   │   │   ├── ConocimientoController.php       # CRUD con versionado automático (v1 -> v2) de BaseConocimiento
│   │   │   ├── IaController.php                 # Endpoints RAG: recomendar, clasificar en triaje y veredicto inmutable
│   │   │   ├── ExperimentoController.php        # Ejecución comparativa, rúbrica de fidelidad y exportación CSV
│   │   │   └── TotoChatController.php           # Mini-chat guía interactivo de TOTO por rol (POST /api/toto/chat)
│   │   └── Middleware/
│   │       └── VerificarRol.php                 # Control RBAC estricto y validación de cuenta activa
│   ├── Models/                                  # 14 modelos Eloquent mapeados a tablas PascalCase
│   └── Services/
│       ├── GeneradorCodigoTicket.php            # Correlativo atómico TCK-XXXX con bloqueo pesimista
│       └── Ia/
│           ├── AnonimizadorPiiService.php       # Enmascarado de correos, teléfonos, DNIs y nombres
│           ├── RecuperadorConocimientoService.php # Búsqueda en 3 niveles (FULLTEXT -> LIKE -> categoría)
│           ├── GeminiRagService.php             # Pipeline RAG, línea base sin_rag y guía conversacional TOTO
│           └── ExperimentoRagService.php        # Ejecución de lote y cálculo de métricas comparativas
├── database/
│   ├── migrations/                              # Migraciones ordenadas para las 14 tablas de negocio
│   ├── seeders/                                 # Datos base, 16 manuales KB y 50 casos experimentales
│   └── sql/
│       └── Script_HelpDeskRAG_U3_Laravel.sql    # Script consolidado listo para importar en phpMyAdmin
├── docs/
│   └── API_REST_HelpDeskRAG.md                  # Especificación formal de los 8 endpoints JSON/CSV
├── public/
│   ├── .htaccess                                # Reglas estándar de Laravel para Apache mod_rewrite
│   └── assets/                                  # CSS (theme, landing, estilos, auth, panel, toto-errores, toto-chat), JS e imágenes
├── resources/views/
│   ├── components/                              # toto-error.blade.php y toto-chat.blade.php
│   ├── errors/                                  # toto.blade.php (errores HTTP 400–503 con mascota animada)
│   ├── publico/                                 # index, ticket, confirmacion, seguimiento
│   ├── auth/                                    # login (inicio de sesión y registro en 2 pasos)
│   └── erp/                                     # panel y 9 parciales modulares por rol
├── routes/web.php                               # 39 rutas nombradas con protección CSRF y middleware RBAC
└── tests/Feature/                               # HelpDeskFlujoTest, IaRagTest, ExperimentoRagTest y TotoGuiaChatTest
```

---

## Módulos Implementados

1. **Portal público y registro de incidencias:** Landing institucional, registro de tickets en 2 pasos con adjuntos validados (JPG, PNG, WEBP o PDF hasta 5 MB), emisión de código correlativo `TCK-XXXX` y seguimiento público en vivo por código + correo (mostrando estado, técnico asignado, solución e historial cronológico).
2. **Control de acceso basado en roles (RBAC):** Gestión diferenciada para **Solicitante**, **Técnico**, **Supervisor** y **Administrador**, con verificación de usuario activo en cada petición.
3. **Ciclo completo de atención de tickets:**
   - Transiciones controladas: `Registrado → En Atención → Resuelto → Cerrado`.
   - **Comentarios de seguimiento sin cerrar** (`POST /panel/tickets/comentar`) con control de propiedad del técnico y bitácora visible en el detalle del ticket.
   - **Devolución de tickets resueltos** (`Resuelto → En Atención`) con observación obligatoria desde supervisión.
   - Registro formal de diagnóstico y solución aplicada en `DiagnosticoSoluciones`.
4. **Administración integral (Usuarios y Catálogos):** Creación, edición mediante modales y activación/desactivación lógica (sin borrado físico) para **Usuarios y Roles**, **Servicios TI**, **Categorías** (`UNIQUE(id_servicios, nombre)`), **Prioridades SLA** (horas y color) y **Estados**.
5. **Base de Conocimiento institucional:** CRUD completo con **versionado automático** (`v1 → v2` en cada edición), filtros en vivo, lectura completa para técnicos y recuperación `FULLTEXT` con respaldos `LIKE` y categoría.
6. **Asistente RAG (TOTO) y Clasificación Asistida en Triaje:**
   - En atención técnica (`POST /panel/ia/recomendar`) y triaje (`POST /panel/ia/clasificar`), TOTO analiza el ticket anonimizado junto a los manuales institucionales y sugiere **servicio, categoría, prioridad SLA, posible causa y pasos concretos citando `KB-XX`**.
   - **Veredicto humano inmutable (`CU-13`):** el técnico decide `Aceptar`, `Modificar` o `Descartar`; cualquier intento posterior de alterar el veredicto devuelve HTTP `409 Conflict`.
7. **Mini-Chat Guía Interactivo de TOTO (`POST /api/toto/chat`):** Widget flotante presente en vistas públicas y panel interno que orienta a cada usuario sobre el uso de la plataforma según su rol real y vista activa, con chips rápidos, botones de navegación filtrados por RBAC, rate limit de 10 mensajes/min y **sin escribir en `EvaluacionesIA`**.
8. **Auditoría y Dashboard de KPIs:** Bitácoras *append-only* de `HistorialEstados` y `EvaluacionesIA`, combinadas con indicadores en tiempo real (tickets por estado/prioridad, tasa de resolución, consultas IA, tasa de aceptación humana y latencia media).
9. **Módulo de Experimentación Controlada (`sin_rag` vs. `con_rag`):** Banco de **50 casos sintéticos** (`EXP-001` a `EXP-050`), ejecución individual en vivo o por lote CLI, comparación lado a lado, rúbrica de fidelidad/alucinación (`Cumple manual`, `Sin alucinación`, `Resuelve el caso`), dashboard comparativo por servicio y exportación **CSV UTF-8 con BOM**.

---

## Seguridad OWASP y Documentación de API REST

Controles de seguridad activos en toda la aplicación:
- Contraseñas hasheadas con **bcrypt** (`Hash::make`) y **rate limiting progresivo** en login (bloqueo de 30 s, 2 min y 5 min tras 5 intentos fallidos sin enumeración de usuarios) + rate limit de 10 req/min en el mini-chat guía.
- Protección **CSRF** obligatoria en formularios y endpoints `POST`/`PUT`.
- Prevención de **XSS** mediante escape automático de Blade (`{{ ... }}`) y construcción DOM estricta con `createElement` y `textContent` en JavaScript.
- Prevención de **SQL Injection** usando exclusivamente Eloquent ORM y consultas preparadas PDO.
- Validación real de tipo MIME con `finfo` en evidencias y descarga autorizada mediante controlador (`X-Content-Type-Options: nosniff`).
- **Anonimización PII** automática (`[CORREO_OCULTO]`, `[TELEFONO_OCULTO]`, `[ID_OCULTO]`, `[SOLICITANTE]`) previa a cualquier envío a Gemini API.
- Reglas `.htaccess` bloqueando el acceso directo a `.env`, `.git`, `composer.*`, `artisan` y carpetas internas.

La especificación completa de los **8 endpoints JSON/CSV** (parámetros, cabeceras, ejemplos de respuesta `200` y tabla de errores HTTP `400`–`504`) está disponible en:

- **[`docs/API_REST_HelpDeskRAG.md`](docs/API_REST_HelpDeskRAG.md)**

---

## Instalación Local (Laragon)

### Requisitos
- **PHP** `>= 8.2` con extensiones `pdo_mysql`, `mbstring`, `openssl`, `curl`, `fileinfo`
- **Composer** `2.x`
- **MySQL** `8.0+` (o MariaDB `10.6+`)
- **Apache** con `mod_rewrite` (Laragon)

### Pasos de configuración

1. Clonar el repositorio y ubicarse en la rama de la Unidad 3:
   ```bash
   git clone <url-del-repositorio> helpdesk-rag
   cd helpdesk-rag
   git checkout unidad3-laravel-rag
   ```

2. Instalar dependencias PHP:
   ```bash
   composer install
   ```

3. Crear el archivo `.env` local a partir de la plantilla:
   ```bash
   cp .env.example .env
   ```
   Configurar en `.env` los parámetros de MySQL local (`DB_DATABASE=helpdesk_rag_laravel`, `DB_USERNAME=root`, `DB_PASSWORD=`) y tu clave personal en `GEMINI_API_KEY` con `GEMINI_MODEL=gemini-3.5-flash-lite`.

4. Generar la clave de aplicación:
   ```bash
   php artisan key:generate
   ```

5. Crear la base de datos `helpdesk_rag_laravel` en MySQL y ejecutar migraciones + seeders (datos iniciales, 16 manuales de `BaseConocimiento` y 50 casos de `CasosExperimento`):
   ```bash
   php artisan migrate --seed
   ```

6. Iniciar el servidor local:
   ```bash
   php artisan serve
   ```
   Abrir en el navegador: `http://127.0.0.1:8000` (o la URL virtual de Laragon).

---

## Despliegue en Hosting Compartido (FileZilla + phpMyAdmin, sin SSH)

1. **Preparar el paquete en local:**
   ```bash
   composer install --no-dev --optimize-autoloader
   php artisan optimize:clear
   ```
2. **Subir archivos vía FileZilla:** Subir el proyecto completo (incluyendo `vendor/`, `.htaccess` de la raíz y `public/.htaccess`) a la subcarpeta asignada en el hosting (ej. `/ad1/Grupo02_HelpDeskRAG/02_CodigoFuente/`). No subir `.git/`, `.env` local ni archivos de `storage/logs/*.log`.
3. **Crear `.env` en el servidor:**
   ```dotenv
   APP_ENV=production
   APP_DEBUG=false
   APP_KEY=base64:... # generada localmente con php artisan key:generate --show
   APP_URL=https://tu-dominio.com/ad1/Grupo02_HelpDeskRAG/02_CodigoFuente

   DB_CONNECTION=mysql
   DB_HOST=127.0.0.1
   DB_PORT=3306
   DB_DATABASE=nombre_bd_hosting
   DB_USERNAME=usuario_bd_hosting
   DB_PASSWORD=clave_bd_hosting

   SESSION_DRIVER=file
   CACHE_STORE=file
   QUEUE_CONNECTION=sync

   GEMINI_API_KEY=tu_api_key_real
   GEMINI_MODEL=gemini-3.5-flash-lite
   ```
4. **Permisos de escritura:** Verificar permisos `775` (o `755` según el proveedor) sobre `storage/` y `bootstrap/cache/`.
5. **Importar la base de datos en phpMyAdmin:** Importar directamente el script consolidado:
   ```text
   database/sql/Script_HelpDeskRAG_U3_Laravel.sql
   ```
   Crea las 14 tablas de negocio + `migrations`, claves foráneas, índices `FULLTEXT` y datos semilla listos para operar sin necesidad de consola SSH.

---

## Cuentas Sintéticas de Demostración

> Todos los registros precargados corresponden a **datos ficticios de demostración académica** (cero datos personales reales). La contraseña común de todas las cuentas de prueba es **`password`**.

| Rol | Nombre | Correo Institucional | Contraseña | Estado | Alcance Principal |
| :--- | :--- | :--- | :---: | :---: | :--- |
| **Administrador** | Lucía Paredes | `lucia.paredes@institucion.edu.pe` | `password` | Activo | Acceso total: tickets, atención RAG, KB, usuarios, catálogos, auditoría y experimento |
| **Supervisor** | Diego Salazar | `diego.salazar@institucion.edu.pe` | `password` | Activo | Triaje IA, asignación, cierre/devolución, KB, auditoría y experimento |
| **Supervisor** | Andrea Morales | `andrea.morales@institucion.edu.pe` | `password` | Activo | Supervisión operativa, KB, auditoría y experimento |
| **Técnico** | Juan Álvarez | `tecnico@institucion.edu.pe` | `password` | Activo | Bandeja asignada, comentarios, Asistente RAG (TOTO), veredicto inmutable y KB |
| **Técnico** | Rodrigo Benítez | `rodrigo.benitez@institucion.edu.pe` | `password` | Activo | Atención técnica especializada sobre tickets asignados |
| **Técnico** | Sofía Herrera | `sofia.herrera@institucion.edu.pe` | `password` | Activo | Atención técnica especializada sobre tickets asignados |
| **Técnico** | Marco Gutiérrez | `marco.gutierrez@institucion.edu.pe` | `password` | **Inactivo** | Cuenta de prueba para validar el bloqueo de usuarios inactivos |
| **Solicitante** | Carlos Mendoza | `carlos.mendoza@institucion.edu.pe` | `password` | Activo | Registro y consulta exclusiva de sus propios tickets |

*(El seeder incluye además 5 solicitantes sintéticos adicionales para poblar las bandejas de prueba).*

---

## Pruebas Automatizadas y Comando Experimental

### Suite de pruebas (`php artisan test`)
```bash
php artisan test
```
Actualmente pasan **30 pruebas automatizadas (273 aserciones)** distribuidas en:
- `HelpDeskFlujoTest` (10 pruebas): vistas públicas, registro y consulta API, RBAC, ciclo de estados, comentarios sin cierre, edición CRUD de usuarios/catálogos, rate limit progresivo y página 404 con TOTO.
- `IaRagTest` (7 pruebas): anonimización PII, recuperación `FULLTEXT`/respaldos, CRUD versionado de KB, Asistente RAG con propiedad de ticket, veredicto inmutable `409`, triaje asistido con `servicio_sugerido` y manejo real de errores Gemini.
- `ExperimentoRagTest` (6 pruebas): RBAC experimental, ejecución `sin_rag` vs. `con_rag`, rúbrica de fidelidad, comando Artisan reanudable, métricas comparativas y exportación CSV.
- `TotoGuiaChatTest` (5 pruebas): aislamiento de KB para visitantes sin contaminar `EvaluacionesIA`, apoyo técnico con filtrado RBAC de acciones, validación `422`, rate limit `429` y fallos reales de Gemini.
- `ExampleTest` (2 pruebas base Unit/Feature).

### Ejecución del lote experimental de 50 casos (`sin_rag` vs. `con_rag`)
```bash
php artisan experimento:ejecutar --modo=ambos --pausa=5 --solo-pendientes
```
Opciones disponibles: `--modo=ambos|sin_rag|con_rag`, `--limite=50`, `--pausa=5` (segundos entre llamadas para cuidar cuota gratuita), `--solo-pendientes` (reanudación automática) y `--caso=EXP-001`.
