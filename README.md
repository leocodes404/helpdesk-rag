# HelpDesk — Versión 2.0.0 (Arquitectura Cliente-Servidor)

Plataforma web para el registro, triaje, atención, resolución y seguimiento en vivo de incidencias tecnológicas institucionales. Esta **Versión 2.0.0** implementa una arquitectura **Cliente-Servidor tradicional en PHP 8 puro + PDO + MySQL (InnoDB 3FN)** (sin patrón MVC, sin frameworks externos y sin integración funcional de Inteligencia Artificial), conservando el diseño visual completo, modo claro/oscuro, controles de seguridad OWASP y manejo global de errores.

> **Nota sobre Inteligencia Artificial:** El espacio visual del **Asistente IA (TOTO)** dentro del panel técnico, la tarjeta de proyección en el dashboard de Administración y el apartado de **Base de Conocimiento** se conservan visiblemente marcados como **"En construcción / Próximamente"** (sin llamadas externas, sin consultas de IA ni simulaciones), dejando preparada la interfaz para la integración inteligente de la siguiente fase del curso.

---

## 📌 Información Académica y Equipo

* **Institución:** Universidad Nacional del Santa (UNS) — Facultad de Ingeniería
* **Escuela:** Escuela Profesional de Ingeniería de Sistemas e Informática (EPISI)
* **Curso:** Aplicaciones Distribuidas I — Ciclo 2026-II
* **Docente:** Dr. Mirko Manrique Ronceros
* **Equipo:** **NexusDesk (Grupo 02)**

| Integrante | Código | Rol Asignado |
| :--- | :---: | :--- |
| **Carranza Albujar, Anthony Leonardo** | `0202414007` | Proyección de Inteligencia Artificial |
| **Carrillo Navarro, Kelvin Jefferson** | `0202414008` | Documentación, Calidad y Pruebas |
| **Crisanto Santiago, Michel Aurelio** | `0202414013` | Base de Datos y Modelado Relacional |
| **Norabuena Melgarejo, Joshua** | `0202414031` | Frontend, Vistas e Interfaz |
| **Ramirez Saldaña, Carlos Fabrizio** | `0202414040` | Backend y Arquitectura Cliente-Servidor |

---

## 📂 Arquitectura Cliente-Servidor y Árbol de Archivos

```text
helpdesk-rag/
├── index.php                                  # Landing pública (carrusel interactivo + modo claro/oscuro)
├── ticket.php                                 # Formulario público en 2 pasos para registrar incidencias
├── confirmacion.php                           # Comprobante tras registrar ticket (código TCK-XXXX)
├── seguimiento.php                            # Consulta pública en vivo del estado y solución del ticket
├── login.php                                  # Inicio de sesión y registro público (rol Solicitante)
├── panel.php                                  # Panel operativo modular por rol (espacio IA "En construcción")
├── error.php                                  # Vista reutilizable de errores HTTP (400/401/403/404/405/500/503)
├── .htaccess                                  # Bloqueo Apache 403 a .env, .sql, config/, database/ e includes/
├── .gitignore                                 # Excluye .env, .env.* (salvo .env.example), *.log y uploads/*
├── .env.example                               # Plantilla segura de variables de BD y APP_ENV
├── README.md                                  # Documentación de la Versión 2.0.0
│
├── config/
│   ├── env.php                                # Cargador ligero de .env en PHP puro (solo APP_ENV y DB_*)
│   └── conexion.php                           # Conexión PDO preparada (EMULATE_PREPARES=false)
│
├── includes/
│   └── seguridad.php                          # Manejador global de errores, sesión segura, CSRF, RBAC y escape e()
│
├── acciones/                                  # Scripts de servidor (procesamiento POST + CSRF + PDO)
│   ├── autenticar.php                         # Inicio de sesión con password_verify() y session_regenerate_id()
│   ├── registrar_usuario.php                  # Registro público forzado a rol Solicitante (id_Rol = 1)
│   ├── logout.php                             # Cierre de sesión seguro vía POST + CSRF
│   ├── guardar_ticket.php                     # Registro ACID de ticket, correlativo FOR UPDATE y adjunto ≤ 5 MB
│   ├── asignar_ticket.php                     # Asignación de técnico activo y prioridad (Supervisor / Admin)
│   ├── resolver_ticket.php                    # Diagnóstico, solución aplicada y transición de estado ACID
│   ├── cerrar_ticket.php                      # Cierre definitivo de tickets Resueltos (Supervisor / Admin)
│   ├── ver_evidencia.php                      # Descarga autenticada de adjuntos con control RBAC/propiedad
│   ├── crear_usuario.php                      # Alta de usuarios y roles (Admin)
│   ├── cambiar_estado_usuario.php             # Activación/desactivación de usuarios (Admin)
│   ├── crear_servicio.php                     # Alta en catálogo Servicios (Admin)
│   ├── crear_categoria.php                    # Alta en catálogo Categorías (Admin)
│   ├── crear_prioridad.php                    # Alta en catálogo Prioridades (Admin)
│   └── crear_estado.php                       # Alta en catálogo Estados (Admin)
│
├── api/
│   └── consultar_ticket.php                   # Endpoint JSON para seguimiento.php (código + correo)
│
├── assets/
│   ├── css/                                   # theme.css, landing.css, auth.css, panel.css, estilos.css
│   ├── js/                                    # theme.js, landing.js, auth.js, app.js, login-bg.js, robot-hint.js
│   └── img/                                   # Logos, íconos y recursos gráficos
│
├── database/
│   └── Script_HelpDesk_ClienteServidor.sql    # Script único oficial (13 tablas 3FN: 11 operativas con datos + 2 de IA vacías)
│
└── uploads/
    ├── .gitkeep
    └── .htaccess                              # Bloquea ejecución PHP y acceso directo a evidencias
```

---

## ⚙️ Instalación Paso a Paso (Laragon y Hosting Linux)

### Requisitos
* **PHP 8.1+** con extensiones `pdo_mysql`, `fileinfo` y `mbstring`.
* **MySQL 8.0+ / MariaDB 10.4+** con motor **InnoDB**.
* **Apache 2.4+** con `mod_rewrite` y `mod_headers`.

### 1. Entorno Local (Laragon en Windows)
1. Copia el repositorio en tu directorio web (ej. `C:\laragon\www\helpdesk-rag`).
2. Crea tu archivo `.env` a partir de la plantilla:
   ```powershell
   Copy-Item .env.example .env
   ```
3. Verifica en `.env` las credenciales locales de MySQL (`DB_HOST=127.0.0.1`, `DB_PORT=3306`, `DB_NAME=helpdesk_rag`, `DB_USER=root`, `DB_PASS=`).
4. Enciende **Apache** y **MySQL** en Laragon e importa el **único script SQL unificado**:
   ```powershell
   mysql -u root < database/Script_HelpDesk_ClienteServidor.sql
   ```
   *(También puedes abrirlo en **HeidiSQL** y ejecutarlo con **F9**.)*
5. Abre en el navegador: `http://localhost/helpdesk-rag/`.

### 2. Despliegue en Hosting Compartido Linux
1. Sube los archivos conservando exactamente mayúsculas y minúsculas en rutas y tablas SQL.
2. Importa `database/Script_HelpDesk_ClienteServidor.sql` en phpMyAdmin.
3. Crea el archivo `.env` en la raíz con `APP_ENV=production` y tus credenciales de MySQL de producción.
4. Verifica permisos de escritura (`755`) en `uploads/` conservando `uploads/.htaccess` y comprueba que `/.env` responda `403 Forbidden`.

---

## 🔄 Flujos Operativos por Rol

* **Solicitante (`id_Rol = 1`):** Puede registrar tickets desde `ticket.php` (con o sin cuenta, adjuntando imagen/PDF ≤ 5 MB), consultar cualquier ticket propio en `seguimiento.php` o ingresar a `panel.php` para revisar *Mis Tickets*.
* **Técnico TI (`id_Rol = 3`):** Visualiza sus tickets asignados en `panel.php`, revisa evidencias adjuntas vía `acciones/ver_evidencia.php`, registra diagnóstico técnico, solución aplicada y cambio de estado (`En Atención` → `Resuelto`) mediante `acciones/resolver_ticket.php`. El panel lateral de Asistente IA se muestra visible en estado **"En construcción"**.
* **Supervisor (`id_Rol = 2`):** Revisa la bandeja global de incidencias, realiza triaje y asigna tickets a técnicos activos (`acciones/asignar_ticket.php`), cierra definitivamente tickets en estado `Resuelto` (`acciones/cerrar_ticket.php`) y audita la bitácora `HistorialEstados`.
* **Administrador (`id_Rol = 4`):** Dispone de todos los módulos anteriores más la gestión completa de **Usuarios y Roles** (`acciones/crear_usuario.php`, `acciones/cambiar_estado_usuario.php`) y **Catálogos Maestros** (Servicios, Categorías, Prioridades y Estados).

---

## 🔐 Cuentas de Prueba (Datos Sintéticos)

> **Aviso:** Todas las cuentas e incidencias incluidas en `database/Script_HelpDesk_ClienteServidor.sql` son **100 % sintéticas para demostración académica**. La contraseña de todas las cuentas es **`password`** (hash `bcrypt`).

| Rol | Nombre | Correo (Usuario) | Contraseña | Estado |
| :--- | :--- | :--- | :---: | :---: |
| **Administrador** (`4`) | Lucía Paredes | `lucia.paredes@institucion.edu.pe` | `password` | `Activo` |
| **Supervisor** (`2`) | Diego Salazar | `diego.salazar@institucion.edu.pe` | `password` | `Activo` |
| **Supervisor** (`2`) | Andrea Morales | `andrea.morales@institucion.edu.pe` | `password` | `Activo` |
| **Técnico TI** (`3`) | Juan Álvarez *(TCK-0004..0006)* | `tecnico@institucion.edu.pe` | `password` | `Activo` |
| **Técnico TI** (`3`) | Rodrigo Benítez *(TCK-0007)* | `rodrigo.benitez@institucion.edu.pe` | `password` | `Activo` |
| **Técnico TI** (`3`) | Sofía Herrera | `sofia.herrera@institucion.edu.pe` | `password` | `Activo` |
| **Técnico TI** (`3`) | Marco Gutiérrez *(bloqueo inactivo)* | `marco.gutierrez@institucion.edu.pe` | `password` | `Inactivo` |
| **Solicitante** (`1`) | Carlos Mendoza | `carlos.mendoza@institucion.edu.pe` | `password` | `Activo` |
| **Solicitante** (`1`) | Valeria Quispe | `valeria.quispe@institucion.edu.pe` | `password` | `Activo` |
| **Solicitante** (`1`) | Mateo Vargas | `mateo.vargas@institucion.edu.pe` | `password` | `Activo` |
| **Solicitante** (`1`) | Camila Rojas | `camila.rojas@institucion.edu.pe` | `password` | `Activo` |
| **Solicitante** (`1`) | Sebastián Flores | `sebastian.flores@institucion.edu.pe` | `password` | `Activo` |
| **Solicitante** (`1`) | Gabriela Navarro | `gabriela.navarro@institucion.edu.pe` | `password` | `Activo` |

---

## 🛡️ Seguridad OWASP y Manejo de Errores

* **SQLi:** 100 % sentencias preparadas PDO (`PDO::ATTR_EMULATE_PREPARES => false`).
* **XSS:** Escape HTML `htmlspecialchars(..., ENT_QUOTES, 'UTF-8')` vía `e()` y construcción DOM segura (`createElement` + `textContent`).
* **CSRF:** Token de 256 bits validado con `hash_equals()` en todos los `acciones/*.php` (incluido `logout.php`).
* **RBAC y Sesiones:** `password_verify()`, `session_regenerate_id(true)`, cookies `HttpOnly` + `SameSite=Lax`, registro público forzado al Rol `1` y verificación estricta de permisos en servidor.
* **Protección de archivos y secretos:** `.htaccess` bloquea `.env`, `.sql`, `config/`, `database/` e `includes/`; `uploads/.htaccess` bloquea ejecución PHP y acceso directo.
* **Manejo global de errores:** `includes/seguridad.php` intercepta errores, excepciones, fallos fatales y caídas de MySQL devolviendo `error.php` (HTML `400/403/404/405/500/503`) o JSON estructurado en `api/consultar_ticket.php` sin exponer trazas técnicas.
