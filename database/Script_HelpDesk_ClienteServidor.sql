-- ============================================================================
-- HelpDesk RAG
-- Curso: Aplicaciones Distribuidas I (UNS - EPISI)
-- ============================================================================
-- AVISO DE PRIVACIDAD:
-- Todos los usuarios, correos, teléfonos, tickets y diagnósticos de este
-- archivo son datos sintéticos para demostración académica.
--
-- Contraseña común de todas las cuentas de prueba: password
-- Hash bcrypt estándar ($2y$10$...) compatible con PHP password_verify().
-- ============================================================================

CREATE DATABASE IF NOT EXISTS helpdesk_rag
    CHARACTER SET utf8mb4
    COLLATE utf8mb4_unicode_ci;

USE helpdesk_rag;

-- ============================================================================
-- SECCIÓN 1: CREACIÓN DE TABLAS (ESTRUCTURA RELACIONAL 3FN - INNODB)
-- ============================================================================

-- 1. Tabla Roles
CREATE TABLE IF NOT EXISTS Roles (
    id INT AUTO_INCREMENT PRIMARY KEY,
    nombre VARCHAR(50) NOT NULL UNIQUE,
    descripcion VARCHAR(255) NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 2. Tabla Usuarios
CREATE TABLE IF NOT EXISTS Usuarios (
    id INT AUTO_INCREMENT PRIMARY KEY,
    id_Rol INT NOT NULL,
    nombre VARCHAR(100) NOT NULL,
    apellido VARCHAR(100) NOT NULL,
    email VARCHAR(150) NOT NULL UNIQUE,
    password_hash VARCHAR(255) NOT NULL,
    telefono VARCHAR(20) NULL,
    estado ENUM('Activo', 'Inactivo') DEFAULT 'Activo',
    horaCreacion TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT fk_usuarios_roles FOREIGN KEY (id_Rol) REFERENCES Roles(id) ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 3. Tabla Servicios
CREATE TABLE IF NOT EXISTS Servicios (
    id INT AUTO_INCREMENT PRIMARY KEY,
    nombre VARCHAR(100) NOT NULL UNIQUE,
    descripcion TEXT NULL,
    estado ENUM('Activo', 'Inactivo') DEFAULT 'Activo'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 4. Tabla Categorias
CREATE TABLE IF NOT EXISTS Categorias (
    id INT AUTO_INCREMENT PRIMARY KEY,
    id_servicios INT NOT NULL,
    nombre VARCHAR(100) NOT NULL,
    descripcion TEXT NULL,
    UNIQUE KEY uq_categoria_servicio (id_servicios, id),
    CONSTRAINT fk_categorias_servicios FOREIGN KEY (id_servicios) REFERENCES Servicios(id) ON UPDATE CASCADE ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 5. Tabla Prioridades
CREATE TABLE IF NOT EXISTS Prioridades (
    id INT AUTO_INCREMENT PRIMARY KEY,
    nivel VARCHAR(30) NOT NULL UNIQUE,
    tiempoResolucionHoras INT NOT NULL,
    color VARCHAR(10) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 6. Tabla Estados
CREATE TABLE IF NOT EXISTS Estados (
    id INT AUTO_INCREMENT PRIMARY KEY,
    nombre VARCHAR(50) NOT NULL UNIQUE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 7. Tabla SecuenciaTickets (control de correlativo TCK-XXXX sin condiciones de carrera)
CREATE TABLE IF NOT EXISTS SecuenciaTickets (
    id TINYINT PRIMARY KEY,
    ultimo_numero INT NOT NULL DEFAULT 0
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 8. Tabla Tickets
CREATE TABLE IF NOT EXISTS Tickets (
    id INT AUTO_INCREMENT PRIMARY KEY,
    codigo_ticket VARCHAR(20) NOT NULL UNIQUE,
    id_Solicitante INT NOT NULL,
    id_tecnico_asignado INT NULL,
    id_servicio INT NOT NULL,
    id_categoria INT NOT NULL,
    id_prioridad INT NOT NULL,
    id_estado INT NOT NULL,
    titulo VARCHAR(200) NOT NULL,
    descripcion TEXT NOT NULL,
    posibleCausa TEXT NULL,
    horaCreacion TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    horaModificar TIMESTAMP NULL ON UPDATE CURRENT_TIMESTAMP,
    fechaCierre DATETIME NULL,
    CONSTRAINT fk_tickets_solicitante FOREIGN KEY (id_Solicitante) REFERENCES Usuarios(id) ON UPDATE CASCADE,
    CONSTRAINT fk_tickets_tecnico FOREIGN KEY (id_tecnico_asignado) REFERENCES Usuarios(id) ON UPDATE CASCADE ON DELETE SET NULL,
    CONSTRAINT fk_tickets_servicios FOREIGN KEY (id_servicio) REFERENCES Servicios(id) ON UPDATE CASCADE,
    CONSTRAINT fk_tickets_servicio_categoria FOREIGN KEY (id_servicio, id_categoria) REFERENCES Categorias(id_servicios, id) ON UPDATE CASCADE,
    CONSTRAINT fk_tickets_prioridades FOREIGN KEY (id_prioridad) REFERENCES Prioridades(id) ON UPDATE CASCADE,
    CONSTRAINT fk_tickets_estados FOREIGN KEY (id_estado) REFERENCES Estados(id) ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 9. Tabla EvidenciasTickets
CREATE TABLE IF NOT EXISTS EvidenciasTickets (
    id INT AUTO_INCREMENT PRIMARY KEY,
    id_ticket INT NOT NULL,
    ruta_archivo VARCHAR(255) NOT NULL,
    tipo_archivo VARCHAR(50) NOT NULL,
    peso_kb INT NOT NULL,
    horaCreacion TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT fk_evidencias_tickets FOREIGN KEY (id_ticket) REFERENCES Tickets(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 10. Tabla HistorialEstados
CREATE TABLE IF NOT EXISTS HistorialEstados (
    id INT AUTO_INCREMENT PRIMARY KEY,
    id_ticket INT NOT NULL,
    id_usuario_accion INT NOT NULL,
    id_estado_anterior INT NOT NULL,
    id_estado_nuevo INT NOT NULL,
    comentario_cambio TEXT NULL,
    hora_creacion TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT fk_historial_tickets FOREIGN KEY (id_ticket) REFERENCES Tickets(id) ON DELETE CASCADE,
    CONSTRAINT fk_historial_usuario FOREIGN KEY (id_usuario_accion) REFERENCES Usuarios(id),
    CONSTRAINT fk_historial_est_ant FOREIGN KEY (id_estado_anterior) REFERENCES Estados(id),
    CONSTRAINT fk_historial_est_nue FOREIGN KEY (id_estado_nuevo) REFERENCES Estados(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 11. Tabla DiagnosticoSoluciones
CREATE TABLE IF NOT EXISTS DiagnosticoSoluciones (
    id INT AUTO_INCREMENT PRIMARY KEY,
    id_ticket INT NOT NULL UNIQUE,
    id_tecnico INT NOT NULL,
    diagnostico_tecnico TEXT NOT NULL,
    solucionAplicada TEXT NOT NULL,
    horaCreacion TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT fk_diagnostico_tickets FOREIGN KEY (id_ticket) REFERENCES Tickets(id) ON DELETE CASCADE,
    CONSTRAINT fk_diagnostico_tecnico FOREIGN KEY (id_tecnico) REFERENCES Usuarios(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 12. Tabla BaseConocimiento (estructura lista, sin datos de prueba precargados)
CREATE TABLE IF NOT EXISTS BaseConocimiento (
    id INT AUTO_INCREMENT PRIMARY KEY,
    id_categoria INT NOT NULL,
    id_usuario_creador INT NOT NULL,
    titulo VARCHAR(200) NOT NULL,
    tipo_recurso ENUM('manual', 'procedimiento', 'faq', 'solucion_previa') NOT NULL DEFAULT 'procedimiento',
    contenido TEXT NOT NULL,
    palabras_clave VARCHAR(255) NULL,
    ruta_archivo VARCHAR(255) NULL,
    estado TINYINT(1) NOT NULL DEFAULT 1,
    horaCreacion TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    horaModificar TIMESTAMP NULL ON UPDATE CURRENT_TIMESTAMP,
    FULLTEXT KEY ft_conocimiento_busqueda (titulo, contenido, palabras_clave),
    CONSTRAINT fk_conocimiento_categoria FOREIGN KEY (id_categoria) REFERENCES Categorias(id) ON UPDATE CASCADE,
    CONSTRAINT fk_conocimiento_usuario FOREIGN KEY (id_usuario_creador) REFERENCES Usuarios(id) ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 13. Tabla EvaluacionesIA (estructura lista, sin datos de prueba precargados)
CREATE TABLE IF NOT EXISTS EvaluacionesIA (
    id INT AUTO_INCREMENT PRIMARY KEY,
    id_ticket INT NOT NULL,
    id_usuario_tecnico INT NOT NULL,
    modo_evaluacion ENUM('sin_rag', 'con_rag') NOT NULL DEFAULT 'con_rag',
    consulta_anonimizada TEXT NOT NULL,
    fuentes_recuperadas_json TEXT NULL,
    respuesta_generada TEXT NOT NULL,
    categoria_sugerida VARCHAR(100) NULL,
    prioridad_sugerida VARCHAR(50) NULL,
    modelo_ia VARCHAR(80) NOT NULL,
    latencia_ms INT NOT NULL,
    decision_tecnico ENUM('pendiente', 'aceptada', 'modificada', 'descartada') NOT NULL DEFAULT 'pendiente',
    horaCreacion TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT fk_eval_ia_ticket FOREIGN KEY (id_ticket) REFERENCES Tickets(id) ON DELETE CASCADE,
    CONSTRAINT fk_eval_ia_tecnico FOREIGN KEY (id_usuario_tecnico) REFERENCES Usuarios(id) ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================================================
-- SECCIÓN 2: LIMPIEZA CONTROLADA (PERMITE RE-EJECUTAR EL SCRIPT SIN ERRORES)
-- ============================================================================
DELETE FROM EvaluacionesIA;
DELETE FROM DiagnosticoSoluciones;
DELETE FROM HistorialEstados;
DELETE FROM EvidenciasTickets;
DELETE FROM BaseConocimiento;
DELETE FROM Tickets;
DELETE FROM Categorias;
DELETE FROM Servicios;
DELETE FROM Prioridades;
DELETE FROM Estados;
DELETE FROM Usuarios;
DELETE FROM Roles;

-- ============================================================================
-- SECCIÓN 3: CARGA DE DATOS SINTÉTICOS OPERATIVOS (SIN DATOS DE IA)
-- ============================================================================

-- 1. Roles (4 registros - IDs fijos alineados con RBAC en servidor)
INSERT INTO Roles (id, nombre, descripcion) VALUES
(1, 'Solicitante', 'Registra incidencias y consulta el estado únicamente de sus propios tickets'),
(2, 'Supervisor', 'Realiza triaje, asigna técnicos, supervisa la atención y cierra tickets'),
(3, 'Tecnico', 'Atiende los tickets asignados y documenta diagnósticos y soluciones'),
(4, 'Administrador', 'Administración integral de usuarios, roles, catálogos y auditoría');

-- 2. Usuarios sintéticos (13 registros - contraseña de prueba: password)
--    1 Administrador, 2 Supervisores, 3 Técnicos activos, 1 Técnico inactivo,
--    6 Solicitantes institucionales activos.
INSERT INTO Usuarios (id, id_Rol, nombre, apellido, email, password_hash, telefono, estado) VALUES
-- Solicitantes (Rol 1)
(1,  1, 'Carlos',    'Mendoza',   'carlos.mendoza@institucion.edu.pe',    '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', '943111222', 'Activo'),
(2,  1, 'Valeria',   'Quispe',    'valeria.quispe@institucion.edu.pe',    '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', '943222333', 'Activo'),
(10, 1, 'Mateo',     'Vargas',    'mateo.vargas@institucion.edu.pe',      '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', '943666111', 'Activo'),
(11, 1, 'Camila',    'Rojas',     'camila.rojas@institucion.edu.pe',      '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', '943666222', 'Activo'),
(12, 1, 'Sebastián', 'Flores',    'sebastian.flores@institucion.edu.pe',  '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', '943666333', 'Activo'),
(13, 1, 'Gabriela',  'Navarro',   'gabriela.navarro@institucion.edu.pe',  '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', '943666444', 'Activo'),
-- Supervisores (Rol 2)
(3,  2, 'Diego',     'Salazar',   'diego.salazar@institucion.edu.pe',     '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', '943555666', 'Activo'),
(6,  2, 'Andrea',    'Morales',   'andrea.morales@institucion.edu.pe',    '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', '943555777', 'Activo'),
-- Técnicos TI (Rol 3: 3 activos + 1 inactivo para demo de control de estado)
(4,  3, 'Juan',      'Alvarez',   'tecnico@institucion.edu.pe',           '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', '943333444', 'Activo'),
(7,  3, 'Rodrigo',   'Benitez',   'rodrigo.benitez@institucion.edu.pe',   '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', '943444555', 'Activo'),
(8,  3, 'Sofía',     'Herrera',   'sofia.herrera@institucion.edu.pe',     '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', '943444666', 'Activo'),
(9,  3, 'Marco',     'Gutierrez', 'marco.gutierrez@institucion.edu.pe',   '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', '943444777', 'Inactivo'),
-- Administrador (Rol 4)
(5,  4, 'Lucía',     'Paredes',   'lucia.paredes@institucion.edu.pe',     '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', '943777888', 'Activo');

-- 3. Servicios TI (6 registros: 5 activos + 1 legado inactivo)
INSERT INTO Servicios (id, nombre, descripcion, estado) VALUES
(1, 'Cuentas y Accesos',      'Gestión de credenciales institucionales, LDAP, contraseñas y permisos',       'Activo'),
(2, 'Correo Institucional',   'Soporte a buzones institucionales, cuotas, filtros y clientes IMAP/SMTP',    'Activo'),
(3, 'Redes y Conectividad',   'Acceso Wi-Fi eduroam, red cableada de pabellones, DHCP y acceso VPN',        'Activo'),
(4, 'Plataformas Académicas', 'Incidencias en Aula Virtual, intranet académica, actas y matrícula web',     'Activo'),
(5, 'Equipos e Impresoras',   'Soporte a PCs de laboratorio, proyectores multimedia, software e impresoras','Activo'),
(6, 'Telefonía IP Heredada',  'Central telefónica analógica/VoIP en retiro programado',                     'Inactivo');

-- 4. Categorías (12 registros distribuidos entre los 5 servicios activos)
INSERT INTO Categorias (id, id_servicios, nombre, descripcion) VALUES
(1,  1, 'Restablecimiento de contraseña',        'Bloqueo de cuenta LDAP o vencimiento de clave institucional'),
(2,  1, 'Alta o baja de permisos',               'Solicitud o revocación de accesos a módulos y repositorios'),
(3,  2, 'Cuota de correo llena',                 'Rechazo de correos entrantes o salientes por límite de espacio'),
(4,  2, 'Configuración en cliente o móvil',      'Sincronización del buzón en teléfonos Android/iOS o Outlook'),
(5,  3, 'Sin acceso a Wi-Fi / eduroam',          'Falla de conexión inalámbrica, autenticación 802.1X o DHCP'),
(6,  3, 'Lentitud o intermitencia de red',       'Cortes temporales, alta latencia o pérdida de paquetes'),
(7,  3, 'Acceso VPN y red de laboratorios',      'Configuración y autenticación de túnel VPN institucional'),
(8,  4, 'Error en Aula Virtual o Matrícula',     'Errores HTTP 500, fallos de envío de evaluaciones o matrícula'),
(9,  4, 'Consulta funcional de Intranet',        'Dudas operativas sobre constancias, reportes y navegación'),
(10, 5, 'Impresoras en red y cola de impresión', 'Impresoras sin conexión, atascos o servicio Spooler detenido'),
(11, 5, 'Software académico y licencias',        'Instalación de IDEs, conflictos de puertos o licencias flotantes'),
(12, 5, 'Falla de hardware o proyector en aula', 'Equipos sin arranque, fallas de señal HDMI o periféricos');

-- 5. Prioridades (4 niveles con SLA y colores hexadecimales)
INSERT INTO Prioridades (id, nivel, tiempoResolucionHoras, color) VALUES
(1, 'Baja',    48, '#22C55E'),
(2, 'Media',   24, '#EAB308'),
(3, 'Alta',     8, '#F97316'),
(4, 'Crítica',  4, '#EF4444');

-- 6. Estados (4 estados del ciclo de vida del ticket)
INSERT INTO Estados (id, nombre) VALUES
(1, 'Registrado'),
(2, 'En Atención'),
(3, 'Resuelto'),
(4, 'Cerrado');

-- 7. Tickets sintéticos (14 registros: TCK-0001 a TCK-0014)
--    Distribución:
--      - 3 en Registrado (sin técnico)            -> TCK-0001 a TCK-0003
--      - 4 en En Atención (3 a Juan, 1 a Rodrigo) -> TCK-0004 a TCK-0007
--      - 3 en Resuelto                            -> TCK-0008 a TCK-0010
--      - 4 en Cerrado                             -> TCK-0011 a TCK-0014
INSERT INTO Tickets (
    id, codigo_ticket, id_Solicitante, id_tecnico_asignado,
    id_servicio, id_categoria, id_prioridad, id_estado,
    titulo, descripcion, posibleCausa, horaCreacion, fechaCierre
) VALUES
-- [REGISTRADO - 3 tickets pendientes de triaje por el Supervisor]
(1, 'TCK-0001', 10, NULL, 1, 2, 2, 1,
 'Solicitud de acceso al repositorio de actas de facultad',
 'Requiero habilitación de permisos de lectura y carga en el repositorio compartido de actas académicas para el ciclo vigente. Mi correo es mateo.vargas@institucion.edu.pe.',
 'Falta de membresía en el grupo de seguridad del directorio compartido',
 DATE_SUB(NOW(), INTERVAL 4 HOUR), NULL),

(2, 'TCK-0002', 11, NULL, 5, 12, 3, 1,
 'Proyector del aula 304 no detecta señal HDMI',
 'Al conectar la laptop docente al cable HDMI instalado en el aula 304, el proyector muestra mensaje Sin señal incluso cambiando de fuente de entrada.',
 'Cable HDMI deteriorado o puerto de entrada deshabilitado en el proyector',
 DATE_SUB(NOW(), INTERVAL 2 HOUR), NULL),

(3, 'TCK-0003', 12, NULL, 4, 8, 4, 1,
 'Error 500 al subir entrega de examen en Aula Virtual',
 'Al intentar adjuntar el archivo PDF de la evaluación parcial en el Aula Virtual aparece error interno 500 y se reinicia la sesión del navegador.',
 'Conflicto de sesión SSO o límite de carga en el servidor web académico',
 DATE_SUB(NOW(), INTERVAL 45 MINUTE), NULL),

-- [EN ATENCIÓN - 4 tickets asignados para atención técnica]
(4, 'TCK-0004', 1, 4, 1, 1, 3, 2,
 'No puedo ingresar al portal institucional por cuenta bloqueada',
 'Desde esta mañana el portal institucional rechaza mi clave indicando credenciales inválidas. Soy Carlos Mendoza, código 0202419999, correo carlos.mendoza@institucion.edu.pe y teléfono 943111222.',
 'Bloqueo temporal en LDAP tras múltiples intentos fallidos o expiración semestral',
 DATE_SUB(NOW(), INTERVAL 48 HOUR), NULL),

(5, 'TCK-0005', 2, 4, 3, 5, 3, 2,
 'Sin conexión Wi-Fi eduroam en el Laboratorio 2',
 'Las estaciones y laptops del Laboratorio 2 detectan la red Wi-Fi eduroam, pero quedan en estado Sin acceso a Internet y obtienen dirección IP 169.254.x.x.',
 'Saturación del Access Point o agotamiento temporal del pool DHCP en la VLAN de laboratorios',
 DATE_SUB(NOW(), INTERVAL 42 HOUR), NULL),

(6, 'TCK-0006', 13, 4, 5, 10, 2, 2,
 'Impresora de Secretaría Académica figura sin conexión y retiene cola',
 'Los documentos enviados a la impresora compartida de Secretaría Académica quedan atascados en la cola de impresión y el equipo figura Sin conexión en tres PCs.',
 'Servicio Cola de impresión (Spooler) bloqueado o trabajo corrupto en la cola',
 DATE_SUB(NOW(), INTERVAL 29 HOUR), NULL),

(7, 'TCK-0007', 10, 7, 3, 7, 3, 2,
 'Falla de autenticación VPN para acceso remoto al servidor de pruebas',
 'Al iniciar sesión en el cliente VPN institucional desde domicilio para acceder al servidor de prácticas, la conexión se corta con error de certificado o credenciales.',
 'Perfil VPN desactualizado o cuenta sin permiso de grupo VPN remoto',
 DATE_SUB(NOW(), INTERVAL 26 HOUR), NULL),

-- [RESUELTO - 3 tickets con DiagnosticoSoluciones listos para cierre por Supervisor]
(8, 'TCK-0008', 1, 4, 2, 3, 2, 3,
 'Bandeja de correo institucional al 99% y rechazo de mensajes',
 'Desde ayer por la tarde no recibo correos entrantes y los remitentes reciben rebote indicando buzón lleno por cuota excedida.',
 'Acumulación de correos con adjuntos mayores a 10 MB y papelera sin vaciar',
 DATE_SUB(NOW(), INTERVAL 96 HOUR), DATE_SUB(NOW(), INTERVAL 90 HOUR)),

(9, 'TCK-0009', 11, 8, 5, 11, 2, 3,
 'Conflicto de puerto 3306 en MySQL de Laragon en Laboratorio 4',
 'Al encender servicios en Laragon en las PCs 08 y 09 del Laboratorio 4, Apache inicia normal pero MySQL falla indicando que el puerto 3306 ya está en uso.',
 'Instancia previa de MySQL registrada como servicio de Windows en segundo plano',
 DATE_SUB(NOW(), INTERVAL 92 HOUR), DATE_SUB(NOW(), INTERVAL 80 HOUR)),

(10, 'TCK-0010', 12, 7, 3, 6, 3, 3,
 'Caídas intermitentes de red cableada en Pabellón de Sistemas',
 'Durante las clases prácticas se registran microcortes de 20 a 30 segundos en la red cableada del segundo piso del Pabellón de Sistemas.',
 'Bucle de capa 2 o interfaz con negociación dúplex inconsistente en el switch de piso',
 DATE_SUB(NOW(), INTERVAL 78 HOUR), DATE_SUB(NOW(), INTERVAL 70 HOUR)),

-- [CERRADO - 4 tickets históricos con cierre validado para seguimiento público y KPIs]
(11, 'TCK-0011', 1, 4, 2, 4, 1, 4,
 'Sincronización IMAP del correo institucional en teléfono Android',
 'Necesito configurar mi correo institucional en la aplicación de correo de mi teléfono Android; al ingresar los datos me arroja error de servidor entrante.',
 'Puertos IMAP/SMTP configurados sin cifrado SSL/TLS obligatorio',
 DATE_SUB(NOW(), INTERVAL 216 HOUR), DATE_SUB(NOW(), INTERVAL 204 HOUR)),

(12, 'TCK-0012', 2, 8, 4, 9, 1, 4,
 'Descarga de constancia de matrícula bloqueada por ventana emergente',
 'Al presionar el botón Generar Constancia PDF en la Intranet Académica la página no descarga ningún documento.',
 'Bloqueador de ventanas emergentes del navegador impidiendo la apertura del PDF',
 DATE_SUB(NOW(), INTERVAL 192 HOUR), DATE_SUB(NOW(), INTERVAL 184 HOUR)),

(13, 'TCK-0013', 13, 4, 1, 1, 2, 4,
 'Contraseña institucional vencida al iniciar semestre académico',
 'Al intentar entrar al sistema de registro de notas aparece aviso de contraseña caducada y el enlace de cambio no me permite reutilizar la clave anterior.',
 'Política semestral de expiración y restricción de historial de contraseñas en LDAP',
 DATE_SUB(NOW(), INTERVAL 144 HOUR), DATE_SUB(NOW(), INTERVAL 140 HOUR)),

(14, 'TCK-0014', 10, 7, 5, 12, 4, 4,
 'Estación de trabajo docente sin arranque tras corte eléctrico',
 'Luego de una breve interrupción de energía en el pabellón, la PC del escritorio docente en el aula 201 no enciende ni muestra LED de energía.',
 'Fuente de poder protegida en modo bloqueo térmico o supresor de picos disparado',
 DATE_SUB(NOW(), INTERVAL 120 HOUR), DATE_SUB(NOW(), INTERVAL 117 HOUR));

-- 8. HistorialEstados (36 eventos coherentes con el ciclo de vida de los 14 tickets)
INSERT INTO HistorialEstados (id, id_ticket, id_usuario_accion, id_estado_anterior, id_estado_nuevo, comentario_cambio, hora_creacion) VALUES
-- TCK-0001..0003 (Registrado)
(1,  1,  10, 1, 1, 'Registro inicial de la incidencia desde el portal web', DATE_SUB(NOW(), INTERVAL 4 HOUR)),
(2,  2,  11, 1, 1, 'Registro inicial de la incidencia desde el portal web', DATE_SUB(NOW(), INTERVAL 2 HOUR)),
(3,  3,  12, 1, 1, 'Registro inicial de la incidencia desde el portal web', DATE_SUB(NOW(), INTERVAL 45 MINUTE)),

-- TCK-0004 (Registrado -> En Atención)
(4,  4,  1,  1, 1, 'Registro inicial de la incidencia desde el portal web', DATE_SUB(NOW(), INTERVAL 48 HOUR)),
(5,  4,  3,  1, 2, 'Ticket asignado al técnico Juan Alvarez (ID #4) con prioridad Alta', DATE_SUB(NOW(), INTERVAL 47 HOUR)),

-- TCK-0005 (Registrado -> En Atención)
(6,  5,  2,  1, 1, 'Registro inicial de la incidencia desde el portal web', DATE_SUB(NOW(), INTERVAL 42 HOUR)),
(7,  5,  3,  1, 2, 'Ticket asignado al técnico Juan Alvarez (ID #4) con prioridad Alta', DATE_SUB(NOW(), INTERVAL 41 HOUR)),

-- TCK-0006 (Registrado -> En Atención)
(8,  6,  13, 1, 1, 'Registro inicial de la incidencia desde el portal web', DATE_SUB(NOW(), INTERVAL 29 HOUR)),
(9,  6,  6,  1, 2, 'Ticket asignado al técnico Juan Alvarez (ID #4) con prioridad Media', DATE_SUB(NOW(), INTERVAL 28 HOUR)),

-- TCK-0007 (Registrado -> En Atención)
(10, 7,  10, 1, 1, 'Registro inicial de la incidencia desde el portal web', DATE_SUB(NOW(), INTERVAL 26 HOUR)),
(11, 7,  6,  1, 2, 'Ticket asignado al técnico Rodrigo Benitez (ID #7) con prioridad Alta', DATE_SUB(NOW(), INTERVAL 25 HOUR)),

-- TCK-0008 (Registrado -> En Atención -> Resuelto)
(12, 8,  1,  1, 1, 'Registro inicial de la incidencia desde el portal web', DATE_SUB(NOW(), INTERVAL 96 HOUR)),
(13, 8,  3,  1, 2, 'Ticket asignado al técnico Juan Alvarez (ID #4) con prioridad Media', DATE_SUB(NOW(), INTERVAL 95 HOUR)),
(14, 8,  4,  2, 3, 'Diagnóstico: Buzón al 99% de cuota | Nota: Se archivaron adjuntos >10 MB y se vació papelera', DATE_SUB(NOW(), INTERVAL 90 HOUR)),

-- TCK-0009 (Registrado -> En Atención -> Resuelto)
(15, 9,  11, 1, 1, 'Registro inicial de la incidencia desde el portal web', DATE_SUB(NOW(), INTERVAL 92 HOUR)),
(16, 9,  6,  1, 2, 'Ticket asignado a la técnica Sofía Herrera (ID #8) con prioridad Media', DATE_SUB(NOW(), INTERVAL 90 HOUR)),
(17, 9,  8,  2, 3, 'Diagnóstico: Servicio MySQL80 previo ocupando puerto 3306 | Nota: Servicio detenido y Laragon validado', DATE_SUB(NOW(), INTERVAL 80 HOUR)),

-- TCK-0010 (Registrado -> En Atención -> Resuelto)
(18, 10, 12, 1, 1, 'Registro inicial de la incidencia desde el portal web', DATE_SUB(NOW(), INTERVAL 78 HOUR)),
(19, 10, 3,  1, 2, 'Ticket asignado al técnico Rodrigo Benitez (ID #7) con prioridad Alta', DATE_SUB(NOW(), INTERVAL 77 HOUR)),
(20, 10, 7,  2, 3, 'Diagnóstico: Puerto uplink con errores CRC en switch piso 2 | Nota: Patch cord reemplazado y enlace estable', DATE_SUB(NOW(), INTERVAL 70 HOUR)),

-- TCK-0011 (Registrado -> En Atención -> Resuelto -> Cerrado)
(21, 11, 1,  1, 1, 'Registro inicial de la incidencia desde el portal web', DATE_SUB(NOW(), INTERVAL 216 HOUR)),
(22, 11, 3,  1, 2, 'Ticket asignado al técnico Juan Alvarez (ID #4) con prioridad Baja', DATE_SUB(NOW(), INTERVAL 214 HOUR)),
(23, 11, 4,  2, 3, 'Diagnóstico: Parámetros IMAP/SMTP sin TLS | Nota: Configurados puertos 993 SSL y 587 STARTTLS', DATE_SUB(NOW(), INTERVAL 206 HOUR)),
(24, 11, 3,  3, 4, 'Cierre definitivo validado por supervisión tras conformidad del solicitante', DATE_SUB(NOW(), INTERVAL 204 HOUR)),

-- TCK-0012 (Registrado -> En Atención -> Resuelto -> Cerrado)
(25, 12, 2,  1, 1, 'Registro inicial de la incidencia desde el portal web', DATE_SUB(NOW(), INTERVAL 192 HOUR)),
(26, 12, 6,  1, 2, 'Ticket asignado a la técnica Sofía Herrera (ID #8) con prioridad Baja', DATE_SUB(NOW(), INTERVAL 190 HOUR)),
(27, 12, 8,  2, 3, 'Diagnóstico: Bloqueo de pop-ups en Chrome | Nota: Se habilitó excepción para dominio institucional', DATE_SUB(NOW(), INTERVAL 186 HOUR)),
(28, 12, 6,  3, 4, 'Cierre definitivo validado por supervisión; constancia descargada correctamente', DATE_SUB(NOW(), INTERVAL 184 HOUR)),

-- TCK-0013 (Registrado -> En Atención -> Resuelto -> Cerrado)
(29, 13, 13, 1, 1, 'Registro inicial de la incidencia desde el portal web', DATE_SUB(NOW(), INTERVAL 144 HOUR)),
(30, 13, 3,  1, 2, 'Ticket asignado al técnico Juan Alvarez (ID #4) con prioridad Media', DATE_SUB(NOW(), INTERVAL 143 HOUR)),
(31, 13, 4,  2, 3, 'Diagnóstico: Política semestral de contraseña vencida en LDAP | Nota: Clave temporal generada y renovada', DATE_SUB(NOW(), INTERVAL 141 HOUR)),
(32, 13, 3,  3, 4, 'Cierre definitivo validado por supervisión; acceso confirmado', DATE_SUB(NOW(), INTERVAL 140 HOUR)),

-- TCK-0014 (Registrado -> En Atención -> Resuelto -> Cerrado)
(33, 14, 10, 1, 1, 'Registro inicial de la incidencia desde el portal web', DATE_SUB(NOW(), INTERVAL 120 HOUR)),
(34, 14, 6,  1, 2, 'Ticket asignado al técnico Rodrigo Benitez (ID #7) con prioridad Crítica', DATE_SUB(NOW(), INTERVAL 119 HOUR)),
(35, 14, 7,  2, 3, 'Diagnóstico: Regleta con disyuntor térmico activado tras corte eléctrico | Nota: Estabilizador restablecido y POST verificado', DATE_SUB(NOW(), INTERVAL 118 HOUR)),
(36, 14, 6,  3, 4, 'Cierre definitivo validado por supervisión; aula operativa para clases', DATE_SUB(NOW(), INTERVAL 117 HOUR));

-- 9. DiagnosticoSoluciones (7 registros: todos los tickets Resuelto y Cerrado)
INSERT INTO DiagnosticoSoluciones (id, id_ticket, id_tecnico, diagnostico_tecnico, solucionAplicada, horaCreacion) VALUES
(1, 8, 4,
 'El buzón institucional alcanzó el 99 % de su cuota asignada por acumulación de mensajes con adjuntos mayores a 10 MB y carpeta de elementos eliminados sin depurar.',
 'Se filtraron los mensajes con adjuntos pesados (has:attachment larger:10M), se respaldaron en Drive institucional, se vaciaron Papelera y Spam, y se validó recepción con uso reducido al 62 %.',
 DATE_SUB(NOW(), INTERVAL 90 HOUR)),

(2, 9, 8,
 'Se detectó mediante netstat -ano que el servicio Windows MySQL80 de una instalación previa ocupaba el puerto TCP 3306, impidiendo el arranque de MySQL en Laragon.',
 'Se detuvo y configuró en inicio manual el servicio MySQL80 en services.msc, se reinició Laragon y se verificó la conexión PDO local en puerto 3306 en ambas estaciones.',
 DATE_SUB(NOW(), INTERVAL 80 HOUR)),

(3, 10, 7,
 'El switch de distribución del segundo piso registraba errores CRC y renegociación en el puerto Gi0/14 por conector RJ-45 sulfatado en el patch cord de enlace.',
 'Se reemplazó el patch cord Cat6 certificado, se verificó enlace estable a 1 Gbps Full-Duplex y se comprobó 0 % de pérdida de paquetes mediante pruebas ping prolongadas.',
 DATE_SUB(NOW(), INTERVAL 70 HOUR)),

(4, 11, 4,
 'El cliente de correo móvil intentaba conectarse por puertos no cifrados (143/25), rechazados por la política de seguridad TLS del servidor institucional.',
 'Se configuró IMAP en puerto 993 (SSL/TLS) y SMTP en puerto 587 (STARTTLS) con autenticación obligatoria, completando la sincronización de carpetas en Android.',
 DATE_SUB(NOW(), INTERVAL 206 HOUR)),

(5, 12, 8,
 'El navegador del usuario bloqueaba la apertura automática de la pestaña emergente donde el módulo de Intranet genera el comprobante PDF.',
 'Se agregó el dominio de la Intranet a la lista de excepciones de ventanas emergentes y se limpió la caché del navegador, logrando la descarga inmediata de la constancia.',
 DATE_SUB(NOW(), INTERVAL 186 HOUR)),

(6, 13, 4,
 'El atributo pwdLastSet de la cuenta en LDAP superó los 180 días de vigencia y el usuario intentaba reutilizar una de sus últimas 3 contraseñas.',
 'Tras verificar identidad institucional, se emitió una clave temporal de 10 caracteres y se guió al usuario para definir una nueva contraseña conforme a la política vigente.',
 DATE_SUB(NOW(), INTERVAL 141 HOUR)),

(7, 14, 7,
 'El corte eléctrico activó el interruptor térmico del estabilizador de voltaje y dejó la fuente ATX en estado de protección.',
 'Se realizó descarga residual desconectando alimentación por 60 segundos, se restableció el estabilizador certificado y se validó el arranque del sistema operativo y video en aula.',
 DATE_SUB(NOW(), INTERVAL 118 HOUR));

-- 10. Sincronizar SecuenciaTickets (último correlativo = 14 -> próximo TCK-0015)
INSERT INTO SecuenciaTickets (id, ultimo_numero) VALUES (1, 14)
ON DUPLICATE KEY UPDATE ultimo_numero = 14;
