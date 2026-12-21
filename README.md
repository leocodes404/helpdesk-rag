# HelpDesk RAG v3.0.0

Sistema web de mesa de ayuda TI desarrollado para el curso **Aplicaciones Distribuidas I** (Universidad Nacional del Santa - EPISI, Grupo 02 - NexusDesk).

Implementado sobre **Laravel 12 (MVC + Eloquent)**, **MySQL 8 (14 tablas InnoDB `utf8mb4`)** y un **pipeline RAG real con Google Gemini API** (`gemini-3.5-flash-lite`) que combina recuperación `FULLTEXT` sobre la Base de Conocimiento institucional, anonimización PII previa, supervisión humana obligatoria y módulo de experimentación controlada (`sin_rag` vs. `con_rag` sobre 50 casos sintéticos).

---

## Requisitos

- **PHP** `>= 8.2` con extensiones `pdo_mysql`, `mbstring`, `openssl`, `curl`, `fileinfo`
- **Composer** `2.x`
- **MySQL** `8.0+` (o MariaDB `10.6+`)
- **Apache** con `mod_rewrite` (Laragon en local o hosting compartido Linux)

---

## Instalación local (Laragon)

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

3. Crear el archivo de entorno local a partir de `.env.example`:
   ```bash
   cp .env.example .env
   ```
   Editar `.env` configurando las credenciales de MySQL local (`DB_DATABASE=helpdesk_rag_laravel`, `DB_USERNAME=root`, `DB_PASSWORD=`) y tu clave real en `GEMINI_API_KEY` (`GEMINI_MODEL=gemini-3.5-flash-lite`).

4. Generar la clave de aplicación:
   ```bash
   php artisan key:generate
   ```

5. Crear la base de datos `helpdesk_rag_laravel` en MySQL y ejecutar migraciones + seeders (datos base, 16 artículos de `BaseConocimiento` y 50 casos de `CasosExperimento`):
   ```bash
   php artisan migrate --seed
   ```

6. Levantar el servidor local:
   ```bash
   php artisan serve
   ```
   Acceder en `http://127.0.0.1:8000`.

---

## Despliegue en hosting compartido (sin SSH vía FileZilla)

1. **Preparar dependencias en local:** Ejecutar `composer install --no-dev --optimize-autoloader` y limpiar cachés locales con `php artisan optimize:clear`.
2. **Subir archivos por FileZilla:** Subir el contenido del proyecto (incluyendo la carpeta `vendor/` y los archivos `.htaccess` de la raíz y de `public/`) hacia la subcarpeta asignada en el hosting (por ejemplo, `/ad1/Grupo02_HelpDeskRAG/02_CodigoFuente/`). No subir `.git/` ni `storage/logs/*.log`.
3. **Configurar `.env` en el servidor:** Crear el archivo `.env` en la raíz subida con:
   ```dotenv
   APP_ENV=production
   APP_DEBUG=false
   APP_KEY=base64:... # generada previamente con php artisan key:generate --show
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
4. **Permisos de escritura:** Verificar en FileZilla permisos `775` (o `755` según el hosting) en `storage/` y `bootstrap/cache/`.
5. **Importar base de datos en phpMyAdmin:** Seleccionar la base de datos del hosting e importar directamente el script consolidado:
   ```text
   database/sql/Script_HelpDeskRAG_U3_Laravel.sql
   ```
   Este archivo crea las 14 tablas de negocio + `migrations`, índices `FULLTEXT`, claves foráneas y los datos iniciales listos para operar sin ejecutar Artisan.

---

## Cuentas sintéticas de demostración

Todas las cuentas de prueba son sintéticas y comparten la contraseña **`password`**:

| Rol | Correo institucional | Contraseña | Alcance en el panel |
|---|---|---|---|
| **Administrador** | `lucia.paredes@institucion.edu.pe` | `password` | Acceso total: tickets, atención RAG, Base de Conocimiento, usuarios, catálogos, auditoría IA y Experimento RAG |
| **Supervisor** | `diego.salazar@institucion.edu.pe` | `password` | Triaje asistido con IA, asignación, cierres, Base de Conocimiento, auditoría IA y Experimento RAG |
| **Técnico** | `tecnico@institucion.edu.pe` | `password` | Bandeja personal de tickets asignados, Asistente RAG (TOTO), veredicto inmutable y consulta de Base de Conocimiento |
| **Solicitante** | `carlos.mendoza@institucion.edu.pe` | `password` | Registro y consulta de sus propios tickets |

*(El usuario `marco.gutierrez@institucion.edu.pe` está en estado `Inactivo` para pruebas de control de acceso).*

---

## Módulo experimental (`sin_rag` vs. `con_rag`) y exportación CSV

Para ejecutar el lote completo de los **50 casos sintéticos** (`EXP-001` a `EXP-050`) cuidando el límite de cuota gratuita de Gemini y sin timeouts del navegador:

```bash
php artisan experimento:ejecutar --modo=ambos --pausa=5 --solo-pendientes
```

Opciones útiles del comando:
- `--modo=ambos|sin_rag|con_rag`: selecciona el enfoque a ejecutar.
- `--limite=50`: limita la cantidad de casos por corrida.
- `--pausa=5`: segundos de espera entre llamadas a Gemini API.
- `--solo-pendientes`: omite pares caso + modo ya guardados para reanudar tras una interrupción o límite HTTP 429.
- `--caso=EXP-001`: ejecuta únicamente un caso específico.

Desde el panel web (**Experimento RAG**, visible para Supervisor y Administrador) se pueden ejecutar casos individuales en vivo, comparar lado a lado `sin_rag` vs. `con_rag`, calificar la rúbrica (`Cumple manual`, `Sin alucinación`, `Resuelve el caso` y veredicto) y descargar los resultados desde **Exportar resultados (CSV)** (`GET /panel/experimento/exportar-csv`, archivo `resultados_experimento_helpdesk_rag.csv` en UTF-8 con BOM).

---

## Pruebas automatizadas

```bash
php artisan test
```

Incluye las suites `HelpDeskFlujoTest` (flujo público, RBAC, ciclo de estados y rate limit), `IaRagTest` (anonimización PII, recuperación `FULLTEXT`, CRUD versionado de Base de Conocimiento, veredicto inmutable `409` y errores reales de Gemini) y `ExperimentoRagTest` (RBAC, ejecución comparativa, rúbrica de fidelidad, comando Artisan y exportación CSV).
