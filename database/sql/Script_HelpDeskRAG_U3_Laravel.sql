-- ============================================================================
-- HelpDesk RAG v3.2.0 (Unidad 3 - Laravel 12 MVC + Pipeline RAG)
-- Script SQL consolidado para importación directa en phpMyAdmin (sin SSH)
-- Motor: InnoDB | Codificación: utf8mb4_unicode_ci
-- Incluye: 14 tablas de negocio + migrations + datos sintéticos base,
--          16 artículos de BaseConocimiento y 50 casos CasosExperimento.
-- Contraseña común de todas las cuentas sintéticas de prueba: password
-- ============================================================================

SET NAMES utf8mb4;
SET time_zone = '-05:00';
SET FOREIGN_KEY_CHECKS = 0;
SET SQL_MODE = 'NO_AUTO_VALUE_ON_ZERO';

-- ----------------------------------------------------------------------------
-- Tabla: `migrations`
-- ----------------------------------------------------------------------------
DROP TABLE IF EXISTS `migrations`;
CREATE TABLE `migrations` (
  `id` int unsigned NOT NULL AUTO_INCREMENT,
  `migration` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `batch` int NOT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=15 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES
(1, '2026_01_01_000001_create_roles_table', 1),
(2, '2026_01_01_000002_create_usuarios_table', 1),
(3, '2026_01_01_000003_create_servicios_table', 1),
(4, '2026_01_01_000004_create_categorias_table', 1),
(5, '2026_01_01_000005_create_prioridades_table', 1),
(6, '2026_01_01_000006_create_estados_table', 1),
(7, '2026_01_01_000007_create_secuencia_tickets_table', 1),
(8, '2026_01_01_000008_create_tickets_table', 1),
(9, '2026_01_01_000009_create_evidencias_tickets_table', 1),
(10, '2026_01_01_000010_create_historial_estados_table', 1),
(11, '2026_01_01_000011_create_diagnostico_soluciones_table', 1),
(12, '2026_01_01_000012_create_base_conocimiento_table', 1),
(13, '2026_01_01_000013_create_casos_experimento_table', 1),
(14, '2026_01_01_000014_create_evaluaciones_ia_table', 1);

-- ----------------------------------------------------------------------------
-- Tabla: `Roles`
-- ----------------------------------------------------------------------------
DROP TABLE IF EXISTS `Roles`;
CREATE TABLE `Roles` (
  `id` int unsigned NOT NULL AUTO_INCREMENT,
  `nombre` varchar(50) COLLATE utf8mb4_unicode_ci NOT NULL,
  `descripcion` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_roles_nombre` (`nombre`)
) ENGINE=InnoDB AUTO_INCREMENT=5 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO `Roles` (`id`, `nombre`, `descripcion`) VALUES
(1, 'Solicitante', 'Registra incidencias y consulta el estado únicamente de sus propios tickets'),
(2, 'Supervisor', 'Realiza triaje, asigna técnicos, supervisa la atención y cierra tickets'),
(3, 'Tecnico', 'Atiende los tickets asignados y documenta diagnósticos y soluciones'),
(4, 'Administrador', 'Administración integral de usuarios, roles, catálogos y auditoría');

-- ----------------------------------------------------------------------------
-- Tabla: `Usuarios`
-- ----------------------------------------------------------------------------
DROP TABLE IF EXISTS `Usuarios`;
CREATE TABLE `Usuarios` (
  `id` int unsigned NOT NULL AUTO_INCREMENT,
  `id_Rol` int unsigned NOT NULL,
  `nombre` varchar(100) COLLATE utf8mb4_unicode_ci NOT NULL,
  `apellido` varchar(100) COLLATE utf8mb4_unicode_ci NOT NULL,
  `email` varchar(150) COLLATE utf8mb4_unicode_ci NOT NULL,
  `password_hash` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `telefono` varchar(20) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `estado` enum('Activo','Inactivo') COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'Activo',
  `remember_token` varchar(100) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `horaCreacion` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_usuarios_email` (`email`),
  KEY `idx_usuarios_rol_estado` (`id_Rol`,`estado`),
  CONSTRAINT `fk_usuarios_roles` FOREIGN KEY (`id_Rol`) REFERENCES `Roles` (`id`) ON DELETE RESTRICT ON UPDATE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=14 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO `Usuarios` (`id`, `id_Rol`, `nombre`, `apellido`, `email`, `password_hash`, `telefono`, `estado`, `remember_token`, `horaCreacion`) VALUES
(1, 1, 'Carlos', 'Mendoza', 'carlos.mendoza@institucion.edu.pe', '$2y$12$9vFGSx56/Y4i9EjnhWXd9.M9ts3DzLztEV8INJvV.ZDnupjrBhpJK', '943111222', 'Activo', NULL, '2026-12-21 18:14:15'),
(2, 1, 'Valeria', 'Quispe', 'valeria.quispe@institucion.edu.pe', '$2y$12$9vFGSx56/Y4i9EjnhWXd9.M9ts3DzLztEV8INJvV.ZDnupjrBhpJK', '943222333', 'Activo', NULL, '2026-12-21 18:14:15'),
(3, 2, 'Diego', 'Salazar', 'diego.salazar@institucion.edu.pe', '$2y$12$9vFGSx56/Y4i9EjnhWXd9.M9ts3DzLztEV8INJvV.ZDnupjrBhpJK', '943555666', 'Activo', NULL, '2026-12-21 18:14:15'),
(4, 3, 'Juan', 'Alvarez', 'tecnico@institucion.edu.pe', '$2y$12$9vFGSx56/Y4i9EjnhWXd9.M9ts3DzLztEV8INJvV.ZDnupjrBhpJK', '943333444', 'Activo', NULL, '2026-12-21 18:14:15'),
(5, 4, 'Lucía', 'Paredes', 'lucia.paredes@institucion.edu.pe', '$2y$12$9vFGSx56/Y4i9EjnhWXd9.M9ts3DzLztEV8INJvV.ZDnupjrBhpJK', '943777888', 'Activo', NULL, '2026-12-21 18:14:15'),
(6, 2, 'Andrea', 'Morales', 'andrea.morales@institucion.edu.pe', '$2y$12$9vFGSx56/Y4i9EjnhWXd9.M9ts3DzLztEV8INJvV.ZDnupjrBhpJK', '943555777', 'Activo', NULL, '2026-12-21 18:14:15'),
(7, 3, 'Rodrigo', 'Benitez', 'rodrigo.benitez@institucion.edu.pe', '$2y$12$9vFGSx56/Y4i9EjnhWXd9.M9ts3DzLztEV8INJvV.ZDnupjrBhpJK', '943444555', 'Activo', NULL, '2026-12-21 18:14:15'),
(8, 3, 'Sofía', 'Herrera', 'sofia.herrera@institucion.edu.pe', '$2y$12$9vFGSx56/Y4i9EjnhWXd9.M9ts3DzLztEV8INJvV.ZDnupjrBhpJK', '943444666', 'Activo', NULL, '2026-12-21 18:14:15'),
(9, 3, 'Marco', 'Gutierrez', 'marco.gutierrez@institucion.edu.pe', '$2y$12$9vFGSx56/Y4i9EjnhWXd9.M9ts3DzLztEV8INJvV.ZDnupjrBhpJK', '943444777', 'Inactivo', NULL, '2026-12-21 18:14:15'),
(10, 1, 'Mateo', 'Vargas', 'mateo.vargas@institucion.edu.pe', '$2y$12$9vFGSx56/Y4i9EjnhWXd9.M9ts3DzLztEV8INJvV.ZDnupjrBhpJK', '943666111', 'Activo', NULL, '2026-12-21 18:14:15'),
(11, 1, 'Camila', 'Rojas', 'camila.rojas@institucion.edu.pe', '$2y$12$9vFGSx56/Y4i9EjnhWXd9.M9ts3DzLztEV8INJvV.ZDnupjrBhpJK', '943666222', 'Activo', NULL, '2026-12-21 18:14:15'),
(12, 1, 'Sebastián', 'Flores', 'sebastian.flores@institucion.edu.pe', '$2y$12$9vFGSx56/Y4i9EjnhWXd9.M9ts3DzLztEV8INJvV.ZDnupjrBhpJK', '943666333', 'Activo', NULL, '2026-12-21 18:14:15'),
(13, 1, 'Gabriela', 'Navarro', 'gabriela.navarro@institucion.edu.pe', '$2y$12$9vFGSx56/Y4i9EjnhWXd9.M9ts3DzLztEV8INJvV.ZDnupjrBhpJK', '943666444', 'Activo', NULL, '2026-12-21 18:14:15');

-- ----------------------------------------------------------------------------
-- Tabla: `Servicios`
-- ----------------------------------------------------------------------------
DROP TABLE IF EXISTS `Servicios`;
CREATE TABLE `Servicios` (
  `id` int unsigned NOT NULL AUTO_INCREMENT,
  `nombre` varchar(100) COLLATE utf8mb4_unicode_ci NOT NULL,
  `descripcion` text COLLATE utf8mb4_unicode_ci,
  `estado` enum('Activo','Inactivo') COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'Activo',
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_servicios_nombre` (`nombre`)
) ENGINE=InnoDB AUTO_INCREMENT=7 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO `Servicios` (`id`, `nombre`, `descripcion`, `estado`) VALUES
(1, 'Cuentas y Accesos', 'Gestión de credenciales institucionales, LDAP, contraseñas y permisos', 'Activo'),
(2, 'Correo Institucional', 'Soporte a buzones institucionales, cuotas, filtros y clientes IMAP/SMTP', 'Activo'),
(3, 'Redes y Conectividad', 'Acceso Wi-Fi eduroam, red cableada de pabellones, DHCP y acceso VPN', 'Activo'),
(4, 'Plataformas Académicas', 'Incidencias en Aula Virtual, intranet académica, actas y matrícula web', 'Activo'),
(5, 'Equipos e Impresoras', 'Soporte a PCs de laboratorio, proyectores multimedia, software e impresoras', 'Activo'),
(6, 'Telefonía IP Heredada', 'Central telefónica analógica/VoIP en retiro programado', 'Inactivo');

-- ----------------------------------------------------------------------------
-- Tabla: `Categorias`
-- ----------------------------------------------------------------------------
DROP TABLE IF EXISTS `Categorias`;
CREATE TABLE `Categorias` (
  `id` int unsigned NOT NULL AUTO_INCREMENT,
  `id_servicios` int unsigned NOT NULL,
  `nombre` varchar(100) COLLATE utf8mb4_unicode_ci NOT NULL,
  `descripcion` text COLLATE utf8mb4_unicode_ci,
  `estado` enum('Activo','Inactivo') COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'Activo',
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_categoria_servicio` (`id_servicios`,`id`),
  UNIQUE KEY `uq_categoria_servicio_nombre` (`id_servicios`,`nombre`),
  CONSTRAINT `fk_categorias_servicios` FOREIGN KEY (`id_servicios`) REFERENCES `Servicios` (`id`) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=13 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO `Categorias` (`id`, `id_servicios`, `nombre`, `descripcion`, `estado`) VALUES
(1, 1, 'Restablecimiento de contraseña', 'Bloqueo de cuenta LDAP o vencimiento de clave institucional', 'Activo'),
(2, 1, 'Alta o baja de permisos', 'Solicitud o revocación de accesos a módulos y repositorios', 'Activo'),
(3, 2, 'Cuota de correo llena', 'Rechazo de correos entrantes o salientes por límite de espacio', 'Activo'),
(4, 2, 'Configuración en cliente o móvil', 'Sincronización del buzón en teléfonos Android/iOS o Outlook', 'Activo'),
(5, 3, 'Sin acceso a Wi-Fi / eduroam', 'Falla de conexión inalámbrica, autenticación 802.1X o DHCP', 'Activo'),
(6, 3, 'Lentitud o intermitencia de red', 'Cortes temporales, alta latencia o pérdida de paquetes', 'Activo'),
(7, 3, 'Acceso VPN y red de laboratorios', 'Configuración y autenticación de túnel VPN institucional', 'Activo'),
(8, 4, 'Error en Aula Virtual o Matrícula', 'Errores HTTP 500, fallos de envío de evaluaciones o matrícula', 'Activo'),
(9, 4, 'Consulta funcional de Intranet', 'Dudas operativas sobre constancias, reportes y navegación', 'Activo'),
(10, 5, 'Impresoras en red y cola de impresión', 'Impresoras sin conexión, atascos o servicio Spooler detenido', 'Activo'),
(11, 5, 'Software académico y licencias', 'Instalación de IDEs, conflictos de puertos o licencias flotantes', 'Activo'),
(12, 5, 'Falla de hardware o proyector en aula', 'Equipos sin arranque, fallas de señal HDMI o periféricos', 'Activo');

-- ----------------------------------------------------------------------------
-- Tabla: `Prioridades`
-- ----------------------------------------------------------------------------
DROP TABLE IF EXISTS `Prioridades`;
CREATE TABLE `Prioridades` (
  `id` int unsigned NOT NULL AUTO_INCREMENT,
  `nivel` varchar(30) COLLATE utf8mb4_unicode_ci NOT NULL,
  `tiempoResolucionHoras` int unsigned NOT NULL,
  `color` varchar(10) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT '#64748b',
  `estado` enum('Activo','Inactivo') COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'Activo',
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_prioridades_nivel` (`nivel`)
) ENGINE=InnoDB AUTO_INCREMENT=5 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO `Prioridades` (`id`, `nivel`, `tiempoResolucionHoras`, `color`, `estado`) VALUES
(1, 'Baja', 48, '#22C55E', 'Activo'),
(2, 'Media', 24, '#EAB308', 'Activo'),
(3, 'Alta', 8, '#F97316', 'Activo'),
(4, 'Crítica', 4, '#EF4444', 'Activo');

-- ----------------------------------------------------------------------------
-- Tabla: `Estados`
-- ----------------------------------------------------------------------------
DROP TABLE IF EXISTS `Estados`;
CREATE TABLE `Estados` (
  `id` int unsigned NOT NULL AUTO_INCREMENT,
  `nombre` varchar(50) COLLATE utf8mb4_unicode_ci NOT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_estados_nombre` (`nombre`)
) ENGINE=InnoDB AUTO_INCREMENT=5 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO `Estados` (`id`, `nombre`) VALUES
(4, 'Cerrado'),
(2, 'En Atención'),
(1, 'Registrado'),
(3, 'Resuelto');

-- ----------------------------------------------------------------------------
-- Tabla: `SecuenciaTickets`
-- ----------------------------------------------------------------------------
DROP TABLE IF EXISTS `SecuenciaTickets`;
CREATE TABLE `SecuenciaTickets` (
  `id` tinyint unsigned NOT NULL,
  `ultimo_numero` int unsigned NOT NULL DEFAULT '0',
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO `SecuenciaTickets` (`id`, `ultimo_numero`) VALUES
(1, 14);

-- ----------------------------------------------------------------------------
-- Tabla: `Tickets`
-- ----------------------------------------------------------------------------
DROP TABLE IF EXISTS `Tickets`;
CREATE TABLE `Tickets` (
  `id` int unsigned NOT NULL AUTO_INCREMENT,
  `codigo_ticket` varchar(20) COLLATE utf8mb4_unicode_ci NOT NULL,
  `id_Solicitante` int unsigned NOT NULL,
  `id_tecnico_asignado` int unsigned DEFAULT NULL,
  `id_servicio` int unsigned NOT NULL,
  `id_categoria` int unsigned NOT NULL,
  `id_prioridad` int unsigned NOT NULL,
  `id_estado` int unsigned NOT NULL,
  `titulo` varchar(200) COLLATE utf8mb4_unicode_ci NOT NULL,
  `descripcion` text COLLATE utf8mb4_unicode_ci NOT NULL,
  `posibleCausa` text COLLATE utf8mb4_unicode_ci,
  `horaCreacion` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `horaModificar` timestamp NULL DEFAULT NULL ON UPDATE CURRENT_TIMESTAMP,
  `fechaCierre` datetime DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_tickets_codigo` (`codigo_ticket`),
  KEY `idx_tickets_estado_prioridad` (`id_estado`,`id_prioridad`),
  KEY `idx_tickets_tecnico_estado` (`id_tecnico_asignado`,`id_estado`),
  KEY `idx_tickets_solicitante_creacion` (`id_Solicitante`,`horaCreacion`),
  KEY `idx_tickets_hora_creacion` (`horaCreacion`),
  KEY `fk_tickets_servicio_categoria` (`id_servicio`,`id_categoria`),
  KEY `fk_tickets_prioridades` (`id_prioridad`),
  CONSTRAINT `fk_tickets_estados` FOREIGN KEY (`id_estado`) REFERENCES `Estados` (`id`) ON DELETE RESTRICT ON UPDATE CASCADE,
  CONSTRAINT `fk_tickets_prioridades` FOREIGN KEY (`id_prioridad`) REFERENCES `Prioridades` (`id`) ON DELETE RESTRICT ON UPDATE CASCADE,
  CONSTRAINT `fk_tickets_servicio_categoria` FOREIGN KEY (`id_servicio`, `id_categoria`) REFERENCES `Categorias` (`id_servicios`, `id`) ON DELETE RESTRICT ON UPDATE CASCADE,
  CONSTRAINT `fk_tickets_servicios` FOREIGN KEY (`id_servicio`) REFERENCES `Servicios` (`id`) ON DELETE RESTRICT ON UPDATE CASCADE,
  CONSTRAINT `fk_tickets_solicitante` FOREIGN KEY (`id_Solicitante`) REFERENCES `Usuarios` (`id`) ON DELETE RESTRICT ON UPDATE CASCADE,
  CONSTRAINT `fk_tickets_tecnico` FOREIGN KEY (`id_tecnico_asignado`) REFERENCES `Usuarios` (`id`) ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=15 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO `Tickets` (`id`, `codigo_ticket`, `id_Solicitante`, `id_tecnico_asignado`, `id_servicio`, `id_categoria`, `id_prioridad`, `id_estado`, `titulo`, `descripcion`, `posibleCausa`, `horaCreacion`, `horaModificar`, `fechaCierre`) VALUES
(1, 'TCK-0001', 10, NULL, 1, 2, 2, 1, 'Solicitud de acceso al repositorio de actas de facultad', 'Requiero habilitación de permisos de lectura y carga en el repositorio compartido de actas académicas para el ciclo vigente. Mi correo es mateo.vargas@institucion.edu.pe.', 'Falta de membresía en el grupo de seguridad del directorio compartido', '2026-12-21 14:14:15', NULL, NULL),
(2, 'TCK-0002', 11, NULL, 5, 12, 3, 1, 'Proyector del aula 304 no detecta señal HDMI', 'Al conectar la laptop docente al cable HDMI instalado en el aula 304, el proyector muestra mensaje Sin señal incluso cambiando de fuente de entrada.', 'Cable HDMI deteriorado o puerto de entrada deshabilitado en el proyector', '2026-12-21 16:14:15', NULL, NULL),
(3, 'TCK-0003', 12, NULL, 4, 8, 4, 1, 'Error 500 al subir entrega de examen en Aula Virtual', 'Al intentar adjuntar el archivo PDF de la evaluación parcial en el Aula Virtual aparece error interno 500 y se reinicia la sesión del navegador.', 'Conflicto de sesión SSO o límite de carga en el servidor web académico', '2026-12-21 17:29:15', NULL, NULL),
(4, 'TCK-0004', 1, 4, 1, 1, 3, 2, 'No puedo ingresar al portal institucional por cuenta bloqueada', 'Desde esta mañana el portal institucional rechaza mi clave indicando credenciales inválidas. Soy Carlos Mendoza, código 0202419999, correo carlos.mendoza@institucion.edu.pe y teléfono 943111222.', 'Bloqueo temporal en LDAP tras múltiples intentos fallidos o expiración semestral', '2026-12-19 18:14:15', '2026-12-19 19:14:15', NULL),
(5, 'TCK-0005', 2, 4, 3, 5, 3, 2, 'Sin conexión Wi-Fi eduroam en el Laboratorio 2', 'Las estaciones y laptops del Laboratorio 2 detectan la red Wi-Fi eduroam, pero quedan en estado Sin acceso a Internet y obtienen dirección IP 169.254.x.x.', 'Saturación del Access Point o agotamiento temporal del pool DHCP en la VLAN de laboratorios', '2026-12-20 00:14:15', '2026-12-20 01:14:15', NULL),
(6, 'TCK-0006', 13, 4, 5, 10, 2, 2, 'Impresora de Secretaría Académica figura sin conexión y retiene cola', 'Los documentos enviados a la impresora compartida de Secretaría Académica quedan atascados en la cola de impresión y el equipo figura Sin conexión en tres PCs.', 'Servicio Cola de impresión (Spooler) bloqueado o trabajo corrupto en la cola', '2026-12-20 13:14:15', '2026-12-20 14:14:15', NULL),
(7, 'TCK-0007', 10, 7, 3, 7, 3, 2, 'Falla de autenticación VPN para acceso remoto al servidor de pruebas', 'Al iniciar sesión en el cliente VPN institucional desde domicilio para acceder al servidor de prácticas, la conexión se corta con error de certificado o credenciales.', 'Perfil VPN desactualizado o cuenta sin permiso de grupo VPN remoto', '2026-12-20 16:14:15', '2026-12-20 17:14:15', NULL),
(8, 'TCK-0008', 1, 4, 2, 3, 2, 3, 'Bandeja de correo institucional al 99% y rechazo de mensajes', 'Desde ayer por la tarde no recibo correos entrantes y los remitentes reciben rebote indicando buzón lleno por cuota excedida.', 'Acumulación de correos con adjuntos mayores a 10 MB y papelera sin vaciar', '2026-12-17 18:14:15', '2026-12-18 00:14:15', '2026-12-18 00:14:15'),
(9, 'TCK-0009', 11, 8, 5, 11, 2, 3, 'Conflicto de puerto 3306 en MySQL de Laragon en Laboratorio 4', 'Al encender servicios en Laragon en las PCs 08 y 09 del Laboratorio 4, Apache inicia normal pero MySQL falla indicando que el puerto 3306 ya está en uso.', 'Instancia previa de MySQL registrada como servicio de Windows en segundo plano', '2026-12-17 22:14:15', '2026-12-18 10:14:15', '2026-12-18 10:14:15'),
(10, 'TCK-0010', 12, 7, 3, 6, 3, 3, 'Caídas intermitentes de red cableada en Pabellón de Sistemas', 'Durante las clases prácticas se registran microcortes de 20 a 30 segundos en la red cableada del segundo piso del Pabellón de Sistemas.', 'Bucle de capa 2 o interfaz con negociación dúplex inconsistente en el switch de piso', '2026-12-18 12:14:15', '2026-12-18 20:14:15', '2026-12-18 20:14:15'),
(11, 'TCK-0011', 1, 4, 2, 4, 1, 4, 'Sincronización IMAP del correo institucional en teléfono Android', 'Necesito configurar mi correo institucional en la aplicación de correo de mi teléfono Android; al ingresar los datos me arroja error de servidor entrante.', 'Puertos IMAP/SMTP configurados sin cifrado SSL/TLS obligatorio', '2026-12-12 18:14:15', '2026-12-13 06:14:15', '2026-12-13 06:14:15'),
(12, 'TCK-0012', 2, 8, 4, 9, 1, 4, 'Descarga de constancia de matrícula bloqueada por ventana emergente', 'Al presionar el botón Generar Constancia PDF en la Intranet Académica la página no descarga ningún documento.', 'Bloqueador de ventanas emergentes del navegador impidiendo la apertura del PDF', '2026-12-13 18:14:15', '2026-12-14 02:14:15', '2026-12-14 02:14:15'),
(13, 'TCK-0013', 13, 4, 1, 1, 2, 4, 'Contraseña institucional vencida al iniciar semestre académico', 'Al intentar entrar al sistema de registro de notas aparece aviso de contraseña caducada y el enlace de cambio no me permite reutilizar la clave anterior.', 'Política semestral de expiración y restricción de historial de contraseñas en LDAP', '2026-12-15 18:14:15', '2026-12-15 22:14:15', '2026-12-15 22:14:15'),
(14, 'TCK-0014', 10, 7, 5, 12, 4, 4, 'Estación de trabajo docente sin arranque tras corte eléctrico', 'Luego de una breve interrupción de energía en el pabellón, la PC del escritorio docente en el aula 201 no enciende ni muestra LED de energía.', 'Fuente de poder protegida en modo bloqueo térmico o supresor de picos disparado', '2026-12-16 18:14:15', '2026-12-16 21:14:15', '2026-12-16 21:14:15');

-- ----------------------------------------------------------------------------
-- Tabla: `EvidenciasTickets`
-- ----------------------------------------------------------------------------
DROP TABLE IF EXISTS `EvidenciasTickets`;
CREATE TABLE `EvidenciasTickets` (
  `id` int unsigned NOT NULL AUTO_INCREMENT,
  `id_ticket` int unsigned NOT NULL,
  `ruta_archivo` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `tipo_archivo` varchar(50) COLLATE utf8mb4_unicode_ci NOT NULL,
  `peso_kb` int unsigned NOT NULL,
  `horaCreacion` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `fk_evidencias_tickets` (`id_ticket`),
  CONSTRAINT `fk_evidencias_tickets` FOREIGN KEY (`id_ticket`) REFERENCES `Tickets` (`id`) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ----------------------------------------------------------------------------
-- Tabla: `HistorialEstados`
-- ----------------------------------------------------------------------------
DROP TABLE IF EXISTS `HistorialEstados`;
CREATE TABLE `HistorialEstados` (
  `id` int unsigned NOT NULL AUTO_INCREMENT,
  `id_ticket` int unsigned NOT NULL,
  `id_usuario_accion` int unsigned NOT NULL,
  `id_estado_anterior` int unsigned DEFAULT NULL,
  `id_estado_nuevo` int unsigned NOT NULL,
  `comentario_cambio` text COLLATE utf8mb4_unicode_ci,
  `hora_creacion` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_historial_ticket_creacion` (`id_ticket`,`hora_creacion`),
  KEY `fk_historial_usuario` (`id_usuario_accion`),
  KEY `fk_historial_est_ant` (`id_estado_anterior`),
  KEY `fk_historial_est_nue` (`id_estado_nuevo`),
  CONSTRAINT `fk_historial_est_ant` FOREIGN KEY (`id_estado_anterior`) REFERENCES `Estados` (`id`) ON DELETE RESTRICT ON UPDATE CASCADE,
  CONSTRAINT `fk_historial_est_nue` FOREIGN KEY (`id_estado_nuevo`) REFERENCES `Estados` (`id`) ON DELETE RESTRICT ON UPDATE CASCADE,
  CONSTRAINT `fk_historial_tickets` FOREIGN KEY (`id_ticket`) REFERENCES `Tickets` (`id`) ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT `fk_historial_usuario` FOREIGN KEY (`id_usuario_accion`) REFERENCES `Usuarios` (`id`) ON DELETE RESTRICT ON UPDATE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=37 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO `HistorialEstados` (`id`, `id_ticket`, `id_usuario_accion`, `id_estado_anterior`, `id_estado_nuevo`, `comentario_cambio`, `hora_creacion`) VALUES
(1, 1, 10, NULL, 1, 'Registro inicial de la incidencia desde el portal web', '2026-12-21 14:14:15'),
(2, 2, 11, NULL, 1, 'Registro inicial de la incidencia desde el portal web', '2026-12-21 16:14:15'),
(3, 3, 12, NULL, 1, 'Registro inicial de la incidencia desde el portal web', '2026-12-21 17:29:15'),
(4, 4, 1, NULL, 1, 'Registro inicial de la incidencia desde el portal web', '2026-12-19 18:14:15'),
(5, 4, 3, 1, 2, 'Ticket asignado al técnico Juan Alvarez (ID #4) con prioridad Alta', '2026-12-19 19:14:15'),
(6, 5, 2, NULL, 1, 'Registro inicial de la incidencia desde el portal web', '2026-12-20 00:14:15'),
(7, 5, 3, 1, 2, 'Ticket asignado al técnico Juan Alvarez (ID #4) con prioridad Alta', '2026-12-20 01:14:15'),
(8, 6, 13, NULL, 1, 'Registro inicial de la incidencia desde el portal web', '2026-12-20 13:14:15'),
(9, 6, 6, 1, 2, 'Ticket asignado al técnico Juan Alvarez (ID #4) con prioridad Media', '2026-12-20 14:14:15'),
(10, 7, 10, NULL, 1, 'Registro inicial de la incidencia desde el portal web', '2026-12-20 16:14:15'),
(11, 7, 6, 1, 2, 'Ticket asignado al técnico Rodrigo Benitez (ID #7) con prioridad Alta', '2026-12-20 17:14:15'),
(12, 8, 1, NULL, 1, 'Registro inicial de la incidencia desde el portal web', '2026-12-17 18:14:15'),
(13, 8, 3, 1, 2, 'Ticket asignado al técnico Juan Alvarez (ID #4) con prioridad Media', '2026-12-17 19:14:15'),
(14, 8, 4, 2, 3, 'Diagnóstico: Buzón al 99% de cuota | Nota: Se archivaron adjuntos >10 MB y se vació papelera', '2026-12-18 00:14:15'),
(15, 9, 11, NULL, 1, 'Registro inicial de la incidencia desde el portal web', '2026-12-17 22:14:15'),
(16, 9, 6, 1, 2, 'Ticket asignado a la técnica Sofía Herrera (ID #8) con prioridad Media', '2026-12-18 00:14:15'),
(17, 9, 8, 2, 3, 'Diagnóstico: Servicio MySQL80 previo ocupando puerto 3306 | Nota: Servicio detenido y Laragon validado', '2026-12-18 10:14:15'),
(18, 10, 12, NULL, 1, 'Registro inicial de la incidencia desde el portal web', '2026-12-18 12:14:15'),
(19, 10, 3, 1, 2, 'Ticket asignado al técnico Rodrigo Benitez (ID #7) con prioridad Alta', '2026-12-18 13:14:15'),
(20, 10, 7, 2, 3, 'Diagnóstico: Puerto uplink con errores CRC en switch piso 2 | Nota: Patch cord reemplazado y enlace estable', '2026-12-18 20:14:15'),
(21, 11, 1, NULL, 1, 'Registro inicial de la incidencia desde el portal web', '2026-12-12 18:14:15'),
(22, 11, 3, 1, 2, 'Ticket asignado al técnico Juan Alvarez (ID #4) con prioridad Baja', '2026-12-12 20:14:15'),
(23, 11, 4, 2, 3, 'Diagnóstico: Parámetros IMAP/SMTP sin TLS | Nota: Configurados puertos 993 SSL y 587 STARTTLS', '2026-12-13 04:14:15'),
(24, 11, 3, 3, 4, 'Cierre definitivo validado por supervisión tras conformidad del solicitante', '2026-12-13 06:14:15'),
(25, 12, 2, NULL, 1, 'Registro inicial de la incidencia desde el portal web', '2026-12-13 18:14:15');
INSERT INTO `HistorialEstados` (`id`, `id_ticket`, `id_usuario_accion`, `id_estado_anterior`, `id_estado_nuevo`, `comentario_cambio`, `hora_creacion`) VALUES
(26, 12, 6, 1, 2, 'Ticket asignado a la técnica Sofía Herrera (ID #8) con prioridad Baja', '2026-12-13 20:14:15'),
(27, 12, 8, 2, 3, 'Diagnóstico: Bloqueo de pop-ups en Chrome | Nota: Se habilitó excepción para dominio institucional', '2026-12-14 00:14:15'),
(28, 12, 6, 3, 4, 'Cierre definitivo validado por supervisión; constancia descargada correctamente', '2026-12-14 02:14:15'),
(29, 13, 13, NULL, 1, 'Registro inicial de la incidencia desde el portal web', '2026-12-15 18:14:15'),
(30, 13, 3, 1, 2, 'Ticket asignado al técnico Juan Alvarez (ID #4) con prioridad Media', '2026-12-15 19:14:15'),
(31, 13, 4, 2, 3, 'Diagnóstico: Política semestral de contraseña vencida en LDAP | Nota: Clave temporal generada y renovada', '2026-12-15 21:14:15'),
(32, 13, 3, 3, 4, 'Cierre definitivo validado por supervisión; acceso confirmado', '2026-12-15 22:14:15'),
(33, 14, 10, NULL, 1, 'Registro inicial de la incidencia desde el portal web', '2026-12-16 18:14:15'),
(34, 14, 6, 1, 2, 'Ticket asignado al técnico Rodrigo Benitez (ID #7) con prioridad Crítica', '2026-12-16 19:14:15'),
(35, 14, 7, 2, 3, 'Diagnóstico: Regleta con disyuntor térmico activado tras corte eléctrico | Nota: Estabilizador restablecido y POST verificado', '2026-12-16 20:14:15'),
(36, 14, 6, 3, 4, 'Cierre definitivo validado por supervisión; aula operativa para clases', '2026-12-16 21:14:15');

-- ----------------------------------------------------------------------------
-- Tabla: `DiagnosticoSoluciones`
-- ----------------------------------------------------------------------------
DROP TABLE IF EXISTS `DiagnosticoSoluciones`;
CREATE TABLE `DiagnosticoSoluciones` (
  `id` int unsigned NOT NULL AUTO_INCREMENT,
  `id_ticket` int unsigned NOT NULL,
  `id_tecnico` int unsigned NOT NULL,
  `diagnostico_tecnico` text COLLATE utf8mb4_unicode_ci NOT NULL,
  `solucionAplicada` text COLLATE utf8mb4_unicode_ci NOT NULL,
  `horaCreacion` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_diagnostico_ticket` (`id_ticket`),
  KEY `fk_diagnostico_tecnico` (`id_tecnico`),
  CONSTRAINT `fk_diagnostico_tecnico` FOREIGN KEY (`id_tecnico`) REFERENCES `Usuarios` (`id`) ON DELETE RESTRICT ON UPDATE CASCADE,
  CONSTRAINT `fk_diagnostico_tickets` FOREIGN KEY (`id_ticket`) REFERENCES `Tickets` (`id`) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=8 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO `DiagnosticoSoluciones` (`id`, `id_ticket`, `id_tecnico`, `diagnostico_tecnico`, `solucionAplicada`, `horaCreacion`) VALUES
(1, 8, 4, 'El buzón institucional alcanzó el 99 % de su cuota asignada por acumulación de mensajes con adjuntos mayores a 10 MB y carpeta de elementos eliminados sin depurar.', 'Se filtraron los mensajes con adjuntos pesados (has:attachment larger:10M), se respaldaron en Drive institucional, se vaciaron Papelera y Spam, y se validó recepción con uso reducido al 62 %.', '2026-12-18 00:14:15'),
(2, 9, 8, 'Se detectó mediante netstat -ano que el servicio Windows MySQL80 de una instalación previa ocupaba el puerto TCP 3306, impidiendo el arranque de MySQL en Laragon.', 'Se detuvo y configuró en inicio manual el servicio MySQL80 en services.msc, se reinició Laragon y se verificó la conexión PDO local en puerto 3306 en ambas estaciones.', '2026-12-18 10:14:15'),
(3, 10, 7, 'El switch de distribución del segundo piso registraba errores CRC y renegociación en el puerto Gi0/14 por conector RJ-45 sulfatado en el patch cord de enlace.', 'Se reemplazó el patch cord Cat6 certificado, se verificó enlace estable a 1 Gbps Full-Duplex y se comprobó 0 % de pérdida de paquetes mediante pruebas ping prolongadas.', '2026-12-18 20:14:15'),
(4, 11, 4, 'El cliente de correo móvil intentaba conectarse por puertos no cifrados (143/25), rechazados por la política de seguridad TLS del servidor institucional.', 'Se configuró IMAP en puerto 993 (SSL/TLS) y SMTP en puerto 587 (STARTTLS) con autenticación obligatoria, completando la sincronización de carpetas en Android.', '2026-12-13 04:14:15'),
(5, 12, 8, 'El navegador del usuario bloqueaba la apertura automática de la pestaña emergente donde el módulo de Intranet genera el comprobante PDF.', 'Se agregó el dominio de la Intranet a la lista de excepciones de ventanas emergentes y se limpió la caché del navegador, logrando la descarga inmediata de la constancia.', '2026-12-14 00:14:15'),
(6, 13, 4, 'El atributo pwdLastSet de la cuenta en LDAP superó los 180 días de vigencia y el usuario intentaba reutilizar una de sus últimas 3 contraseñas.', 'Tras verificar identidad institucional, se emitió una clave temporal de 10 caracteres y se guió al usuario para definir una nueva contraseña conforme a la política vigente.', '2026-12-15 21:14:15'),
(7, 14, 7, 'El corte eléctrico activó el interruptor térmico del estabilizador de voltaje y dejó la fuente ATX en estado de protección.', 'Se realizó descarga residual desconectando alimentación por 60 segundos, se restableció el estabilizador certificado y se validó el arranque del sistema operativo y video en aula.', '2026-12-16 20:14:15');

-- ----------------------------------------------------------------------------
-- Tabla: `BaseConocimiento`
-- ----------------------------------------------------------------------------
DROP TABLE IF EXISTS `BaseConocimiento`;
CREATE TABLE `BaseConocimiento` (
  `id` int unsigned NOT NULL AUTO_INCREMENT,
  `id_categoria` int unsigned NOT NULL,
  `id_usuario_creador` int unsigned NOT NULL,
  `titulo` varchar(200) COLLATE utf8mb4_unicode_ci NOT NULL,
  `tipo_recurso` enum('manual','procedimiento','faq','solucion_previa') COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'procedimiento',
  `contenido` mediumtext COLLATE utf8mb4_unicode_ci NOT NULL,
  `palabras_clave` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `ruta_archivo` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `version` int unsigned NOT NULL DEFAULT '1',
  `estado` tinyint NOT NULL DEFAULT '1',
  `horaCreacion` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `horaModificar` timestamp NULL DEFAULT NULL ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_conocimiento_estado_categoria` (`estado`,`id_categoria`),
  KEY `fk_conocimiento_categoria` (`id_categoria`),
  KEY `fk_conocimiento_usuario` (`id_usuario_creador`),
  FULLTEXT KEY `ft_conocimiento_busqueda` (`titulo`,`contenido`,`palabras_clave`),
  CONSTRAINT `fk_conocimiento_categoria` FOREIGN KEY (`id_categoria`) REFERENCES `Categorias` (`id`) ON DELETE RESTRICT ON UPDATE CASCADE,
  CONSTRAINT `fk_conocimiento_usuario` FOREIGN KEY (`id_usuario_creador`) REFERENCES `Usuarios` (`id`) ON DELETE RESTRICT ON UPDATE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=17 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO `BaseConocimiento` (`id`, `id_categoria`, `id_usuario_creador`, `titulo`, `tipo_recurso`, `contenido`, `palabras_clave`, `ruta_archivo`, `version`, `estado`, `horaCreacion`, `horaModificar`) VALUES
(1, 1, 5, 'Desbloqueo de cuentas LDAP y restablecimiento de contraseña institucional', 'procedimiento', 'POLÍTICA INSTITUCIONAL DE CONTRASEÑAS LDAP:\n- Las contraseñas caducan cada 180 días (atributo pwdLastSet) y bloquean la reutilización de las últimas 3 claves.\n- Después de 5 intentos fallidos consecutivos, la cuenta se bloquea automáticamente por 30 minutos.\nPROCEDIMIENTO DE ATENCIÓN:\n1. Verificar identidad del usuario mediante carné universitario o DNI y correo alterno registrado.\n2. Consultar en consola LDAP el estado del atributo lockoutTime y pwdLastSet.\n3. Si existe bloqueo por intentos fallidos, liberar lockoutTime y verificar que no haya un dispositivo móvil guardando la clave antigua.\n4. Emitir una contraseña temporal de 10 caracteres alfanuméricos con cambio obligatorio en el primer inicio de sesión.\n5. Solicitar al usuario definir una clave nueva de mínimo 10 caracteres (mayúscula, minúscula, número y símbolo) y validar acceso en Portal Institucional y Aula Virtual.', 'ldap, contraseña, clave vencida, cuenta bloqueada, pwdLastSet, lockoutTime, restablecer acceso, portal institucional', NULL, 1, 1, '2026-12-21 18:14:15', NULL),
(2, 2, 5, 'Alta, modificación y revocación de permisos en repositorios y sistemas académicos', 'procedimiento', 'GESTIÓN DE PERMISOS Y GRUPOS DE SEGURIDAD:\n1. Verificar que la solicitud cuente con aprobación de Jefatura de Escuela, Dirección de Departamento o Secretaría Académica.\n2. Identificar el recurso solicitado: repositorio de actas, carpeta compartida SMB/Nextcloud, módulo de registro de notas o repositorio Git institucional.\n3. Asignar el principio de mínimo privilegio añadiendo la cuenta al grupo de seguridad correspondiente (ej. GRP-ACTAS-LECTURA, GRP-ACTAS-ESCRITURA, GRP-DOCENTES-NOTAS).\n4. Indicar al solicitante cerrar sesión y volver a iniciar para refrescar el token de membresía (Kerberos/SSO).\n5. Registrar la fecha de vencimiento del permiso si es por semestre académico y confirmar acceso efectivo con el usuario.', 'permisos, repositorio actas, grupos seguridad, alta baja acceso, carpeta compartida, rol modulo, privilegios, sso', NULL, 1, 1, '2026-12-21 18:14:15', NULL),
(3, 3, 3, 'Resolución de buzón de correo institucional lleno y errores de cuota', 'manual', 'DIAGNÓSTICO DE CUOTA EXCEDIDA (ERROR 552 / BOUNCE):\nCuando un buzón institucional supera el 95 % de su cuota asignada, los remitentes reciben rebote 552 Quota Exceeded y el envío queda restringido.\nPASOS DE DEPURACIÓN:\n1. Ingresar al Webmail institucional y revisar el indicador de almacenamiento en Configuración > Almacenamiento.\n2. Buscar correos con adjuntos pesados utilizando el filtro: has:attachment larger:10M.\n3. Descargar o respaldar los adjuntos relevantes en Drive/OneDrive institucional y eliminar los mensajes respaldados.\n4. Vaciar obligatoriamente las carpetas Papelera (Elementos eliminados) y Spam, ya que consumen cuota activa.\n5. Comprobar que el uso descienda por debajo del 80 % y enviar un correo de prueba entrante y saliente.', 'correo lleno, cuota excedida, buzon 99%, error 552, rebote mensajes, adjuntos grandes, vaciar papelera, webmail', NULL, 1, 1, '2026-12-21 18:14:15', NULL),
(4, 4, 3, 'Configuración segura IMAP y SMTP del correo institucional en Outlook y móviles', 'manual', 'PARÁMETROS OFICIALES DEL SERVIDOR DE CORREO INSTITUCIONAL:\nLos puertos no cifrados 143 (IMAP) y 25 (SMTP) están bloqueados por política de seguridad institucional.\n- Servidor entrante (IMAP): imap.institucion.edu.pe | Puerto: 993 | Cifrado: SSL/TLS.\n- Servidor saliente (SMTP): smtp.institucion.edu.pe | Puerto: 587 | Cifrado: STARTTLS (autenticación obligatoria).\n- Usuario: correo institucional completo (usuario@institucion.edu.pe).\nPASOS EN ANDROID / iOS / OUTLOOK:\n1. Seleccionar configuración manual IMAP (no POP3 para conservar sincronización entre dispositivos).\n2. Ingresar los puertos 993 y 587 con TLS habilitado y verificar que la fecha y hora del equipo sean automáticas.\n3. Si la cuenta tiene MFA activo, generar una contraseña de aplicación desde el portal de perfil institucional.', 'imap, smtp, correo movil, android, ios, outlook, puerto 993, puerto 587, ssl, starttls, sincronizacion correo', NULL, 1, 1, '2026-12-21 18:14:15', NULL),
(5, 5, 5, 'Diagnóstico y reconexión a la red Wi-Fi institucional eduroam (802.1X)', 'manual', 'RESOLUCIÓN DE FALLAS WI-FI EDUROAM Y DIRECCIÓN APIPA 169.254.x.x:\n1. Verificar si el equipo recibe IP 169.254.x.x mediante \'ipconfig\' (indica fallo de DHCP o saturación de AP).\n2. Olvidar el perfil guardado de \'eduroam\' en Windows/Android/macOS y volver a conectar con el correo institucional completo.\n3. Confirmar parámetros 802.1X: Método EAP = PEAP, Fase 2 = MSCHAPv2, Certificado CA = Usar certificados del sistema, Dominio = institucion.edu.pe, Identidad anónima vacía.\n4. Ejecutar en terminal: ipconfig /release, ipconfig /renew e ipconfig /flushdns.\n5. Si varios equipos del mismo laboratorio presentan IP 169.254.x.x, escalar a Infraestructura para revisar el pool DHCP de la VLAN y reiniciar el Access Point.', 'wifi, eduroam, 802.1x, peap, mschapv2, dhcp, 169.254, sin acceso a internet, access point, vlan', NULL, 1, 1, '2026-12-21 18:14:15', NULL),
(6, 6, 5, 'Atención de lentitud, pérdida de paquetes y caídas en red cableada de pabellones', 'procedimiento', 'DIAGNÓSTICO DE MICROCORTES Y LATENCIA EN RED LAN:\n1. Ejecutar \'ping -t 10.10.0.1\' (puerta de enlace) y \'tracert 8.8.8.8\' durante 60 segundos para distinguir pérdida interna vs. salida a Internet.\n2. Inspeccionar físicamente el patch cord Cat6 y la roseta RJ-45 del punto de red buscando conectores sulfatados o pestañas rotas.\n3. Verificar en el switch de distribución del piso los contadores de errores CRC, colisiones y estado de negociación (esperado: 1 Gbps Full-Duplex).\n4. Descartar bucles de capa 2 (Spanning Tree / BPDU Guard) revisando puertos en estado err-disable.\n5. Reemplazar el patch cord defectuoso por cable Cat6 certificado y validar 0 % de pérdida de paquetes.', 'red cableada, microcortes, lentitud red, perdida paquetes, switch, crc, patch cord, full duplex, latencia, lan', NULL, 1, 1, '2026-12-21 18:14:15', NULL),
(7, 7, 3, 'Configuración y soporte de acceso VPN institucional para laboratorios remotos', 'manual', 'SOPORTE AL TÚNEL VPN INSTITUCIONAL (OPENVPN):\n1. Confirmar que el usuario pertenece al grupo LDAP \'GRP-VPN-REMOTO\' con autorización vigente.\n2. Verificar que el perfil .ovpn instalado corresponda a la versión del semestre vigente (los certificados cliente caducan anualmente).\n3. Comprobar que el puerto UDP 1194 (o TCP 443 respaldo) no esté bloqueado por el firewall local de Windows o el router doméstico.\n4. Ejecutar el cliente OpenVPN con privilegios de administrador para permitir la creación de rutas hacia la subred de servidores de práctica (10.20.0.0/16).\n5. Validar conectividad interna mediante ping o acceso SSH/HTTP al servidor de laboratorio asignado.', 'vpn, openvpn, certificado vpn, acceso remoto, servidor pruebas, puerto 1194, perfil ovpn, tunel, grupo vpn', NULL, 1, 1, '2026-12-21 18:14:15', NULL),
(8, 5, 3, 'Resolución de errores DNS y conflictos de dirección IP en estaciones de laboratorio', 'faq', 'PREGUNTAS FRECUENTES — DNS Y CONFLICTOS IP EN LABORATORIOS:\nSíntoma: El navegador muestra DNS_PROBE_FINISHED_NXDOMAIN o Windows advierte \'Conflicto de direcciones IP\'.\nSOLUCIÓN:\n1. Abrir Propiedades de TCP/IPv4 en el adaptador Ethernet/Wi-Fi y verificar que esté configurado en \'Obtener una dirección IP automáticamente\' (DHCP) y DNS institucional (10.10.0.10 / 10.10.0.11).\n2. Limpiar caché DNS y tabla ARP ejecutando como administrador: ipconfig /flushdns y netsh winsock reset.\n3. Verificar que no exista proxy manual activo en Configuración de Proxy de Windows.\n4. Comprobar resolución con \'nslookup aulavirtual.institucion.edu.pe\'.', 'dns, conflicto ip, nxdomain, flushdns, nslookup, winsock, proxy, dhcp automatico, ethernet laboratorio', NULL, 1, 1, '2026-12-21 18:14:15', NULL),
(9, 8, 5, 'Resolución de errores HTTP 500 y sesiones SSO caducadas en el Aula Virtual', 'procedimiento', 'ATENCIÓN DE ERRORES 500 Y FALLOS DE CARGA EN AULA VIRTUAL:\n1. Verificar que el archivo adjunto (PDF/ZIP) no exceda el límite institucional de 20 MB y que su nombre no contenga caracteres especiales (#, %, &, tildes dobles).\n2. Eliminar cookies y caché específicas del dominio aulavirtual.institucion.edu.pe y sso.institucion.edu.pe, o probar en ventana de incógnito.\n3. Confirmar que no existan dos sesiones institucionales abiertas simultáneamente en el mismo navegador.\n4. Si el error HTTP 500 persiste en múltiples cursos o usuarios, recopilar la hora exacta, URL y captura de consola de red y escalar de inmediato a Administración de Plataformas para revisar logs PHP/Nginx.', 'aula virtual, error 500, sso, subir examen, pdf, limite carga 20mb, cookies, sesion reiniciada, moodle', NULL, 1, 1, '2026-12-21 18:14:15', NULL),
(10, 8, 3, 'Soporte para incidencias en matrícula web y evaluaciones cronometradas en línea', 'faq', 'GUÍA RÁPIDA DE MATRÍCULA WEB Y EXÁMENES EN LÍNEA:\n1. Verificar si el estudiante tiene turno activo de matrícula y sin bloqueos administrativos pendientes (biblioteca o tesorería).\n2. Ante bloqueo de botones o formularios que no envían, desactivar temporalmente extensiones bloqueadoras de scripts/anuncios (AdBlock, uBlock) en el dominio institucional.\n3. En evaluaciones cronometradas con pérdida momentánea de conexión, NO cerrar el navegador: reconectar red y guardar respuestas locales antes de recargar.\n4. Si una asignatura no figura en el listado de matrícula pese a cumplir prerrequisitos, derivar evidencia de récord académico a Registros Académicos.', 'matricula web, examen en linea, evaluacion cronometrada, prerrequisitos, turno matricula, adblock, cursos no aparecen', NULL, 1, 1, '2026-12-21 18:14:15', NULL),
(11, 9, 3, 'Descarga de constancias PDF y consultas funcionales de la Intranet Académica', 'faq', 'SOLUCIÓN DE DESCARGA DE CONSTANCIAS, BOLETAS Y REPORTES PDF:\nLa Intranet Académica genera constancias de matrícula y reportes de notas en una pestaña emergente.\n1. Verificar en la barra de direcciones del navegador el ícono de \'Ventana emergente bloqueada\' y seleccionar \'Permitir siempre ventanas emergentes y redirecciones de intranet.institucion.edu.pe\'.\n2. Limpiar caché del navegador y confirmar que el visor PDF integrado de Chrome/Edge esté habilitado.\n3. Si el PDF descarga en blanco o con datos desactualizados, cerrar sesión en Intranet, esperar 2 minutos para refresco de caché de reportes y volver a generar.', 'intranet academica, constancia matricula, pdf, ventana emergente, popup bloqueado, boleta notas, reporte descarga', NULL, 1, 1, '2026-12-21 18:14:15', NULL),
(12, 11, 5, 'Resolución de conflictos de puerto 3306 y 80 en Laragon y servicios locales de laboratorio', 'procedimiento', 'DIAGNÓSTICO DE CONFLICTOS DE PUERTOS EN LABORATORIOS DE DESARROLLO:\n1. Abrir PowerShell o CMD como administrador y ejecutar \'netstat -ano | findstr :3306\' (para MySQL) o \':80\' (para Apache).\n2. Identificar el PID responsable y consultar el proceso con \'tasklist /FI \"PID eq <PID>\"\'.\n3. Abrir services.msc, localizar el servicio en conflicto (habitualmente MySQL80, MariaDB o W3SVC/IIS), detenerlo y cambiar su Tipo de inicio a \'Manual\'.\n4. Reiniciar los servicios en Laragon y verificar conexión PDO local en 127.0.0.1:3306 y acceso a http://localhost.', 'laragon, puerto 3306, puerto 80, mysql80, netstat, services.msc, apache no inicia, conflicto puerto, laboratorio desarrollo', NULL, 1, 1, '2026-12-21 18:14:15', NULL),
(13, 10, 5, 'Restablecimiento de impresoras en red y limpieza de cola de impresión (Spooler)', 'procedimiento', 'ATENCIÓN DE IMPRESORAS SIN CONEXIÓN O COLA ATASCADA:\n1. Verificar físicamente que la impresora esté encendida, sin atasco de papel, con tóner y conectada a la red (probar ping a su IP fija).\n2. En la PC cliente o servidor de impresión, abrir CMD como administrador y ejecutar:\n   - net stop spooler\n   - Eliminar archivos temporales en C:\\Windows\\System32\\spool\\PRINTERS\\\n   - net start spooler\n3. Confirmar en Propiedades de Impresora > Puertos que apunte al puerto TCP/IP estándar (no WSD) y desactivar \'Usar impresora sin conexión\'.\n4. Enviar página de prueba y verificar driver PCL6 institucional.', 'impresora sin conexion, cola impresion, spooler, net stop spooler, atasco, puerto tcp ip, wsd, pcl6, secretaria', NULL, 1, 1, '2026-12-21 18:14:15', NULL),
(14, 11, 3, 'Activación de licencias académicas flotantes e instalación de software en laboratorios', 'manual', 'GESTIÓN DE SOFTWARE ACADÉMICO Y SERVIDOR DE LICENCIAS CAMPUS:\n1. Verificar que el software solicitado figure en el catálogo institucional autorizado (MATLAB, AutoCAD, SPSS, Visual Studio Code, IntelliJ, JDK, Python).\n2. Para licencias flotantes, validar conectividad al servidor licencias.institucion.edu.pe en el puerto TCP 27000 (requiere red de campus o VPN activa).\n3. Ejecutar la instalación con cuenta de administrador técnico de laboratorio y comprobar variables de entorno (JAVA_HOME, PATH) para todos los usuarios.\n4. Si el laboratorio usa congelamiento de disco (Deep Freeze), descongelar antes de instalar, probar ejecución y volver a congelar.', 'licencia flotante, software academico, matlab, autocad, spss, servidor licencias, puerto 27000, deep freeze, instalar ide', NULL, 1, 1, '2026-12-21 18:14:15', NULL),
(15, 12, 5, 'Diagnóstico de proyectores multimedia sin señal HDMI o VGA en aulas', 'procedimiento', 'PROCEDIMIENTO ANTE PROYECTOR MULTIMEDIA \'SIN SEÑAL\':\n1. En la laptop docente presionar Win + P y seleccionar modo \'Duplicar\' o \'Extender\'.\n2. En el control remoto o panel del proyector, presionar \'Source / Input\' y alternar entre HDMI1, HDMI2 y Computer/VGA.\n3. Revisar adaptadores USB-C a HDMI o Mini-DisplayPort y probar con un cable HDMI de repuesto certificado para descartar daño en el cable empotrado.\n4. Ajustar la resolución de salida a 1920x1080 a 60 Hz (o 1280x800 en proyectores WXGA).\n5. Si el proyector enciende con LED rojo parpadeante de lámpara/temperatura, apagar, limpiar filtro de polvo y programar reemplazo preventivo.', 'proyector, sin señal, hdmi, vga, win+p, aula multimedia, adaptador usb-c, lampara proyector, resolucion', NULL, 1, 1, '2026-12-21 18:14:15', NULL),
(16, 12, 5, 'Recuperación de estaciones de trabajo sin encendido tras corte eléctrico', 'procedimiento', 'PROTOCOLO DE RECUPERACIÓN DE PC SIN ARRANQUE TRAS CORTE DE ENERGÍA:\n1. Comprobar toma de corriente, estabilizador de voltaje o UPS verificando si el disyuntor térmico (botón reset) se activó.\n2. Realizar descarga residual de la fuente ATX: desconectar el cable AC de la PC y mantener presionado el botón de encendido durante 30 a 60 segundos.\n3. Conectar nuevamente la PC a un estabilizador certificado operativo y encender verificando LED de placa base, ventiladores y secuencia POST.\n4. Si emite pitidos de memoria o no da video, apagar, retirar corriente y reasentar módulos RAM antes de escalar por reemplazo de fuente de poder.', 'pc no enciende, sin arranque, corte electrico, estabilizador, ups, disyuntor termico, fuente atx, descarga residual, post', NULL, 1, 1, '2026-12-21 18:14:15', NULL);

-- ----------------------------------------------------------------------------
-- Tabla: `CasosExperimento`
-- ----------------------------------------------------------------------------
DROP TABLE IF EXISTS `CasosExperimento`;
CREATE TABLE `CasosExperimento` (
  `id` int unsigned NOT NULL AUTO_INCREMENT,
  `codigo_caso` varchar(20) COLLATE utf8mb4_unicode_ci NOT NULL,
  `titulo` varchar(200) COLLATE utf8mb4_unicode_ci NOT NULL,
  `descripcion` text COLLATE utf8mb4_unicode_ci NOT NULL,
  `id_servicio_esperado` int unsigned NOT NULL,
  `id_categoria_esperada` int unsigned NOT NULL,
  `id_prioridad_esperada` int unsigned NOT NULL,
  `id_articulo_esperado` int unsigned DEFAULT NULL,
  `solucion_esperada` text COLLATE utf8mb4_unicode_ci NOT NULL,
  `activo` tinyint NOT NULL DEFAULT '1',
  `horaCreacion` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_casos_experimento_codigo` (`codigo_caso`),
  KEY `idx_casos_activo_servicio` (`activo`,`id_servicio_esperado`),
  KEY `fk_casos_servicio` (`id_servicio_esperado`),
  KEY `fk_casos_categoria` (`id_categoria_esperada`),
  KEY `fk_casos_prioridad` (`id_prioridad_esperada`),
  KEY `fk_casos_articulo` (`id_articulo_esperado`),
  CONSTRAINT `fk_casos_articulo` FOREIGN KEY (`id_articulo_esperado`) REFERENCES `BaseConocimiento` (`id`) ON DELETE SET NULL ON UPDATE CASCADE,
  CONSTRAINT `fk_casos_categoria` FOREIGN KEY (`id_categoria_esperada`) REFERENCES `Categorias` (`id`) ON DELETE RESTRICT ON UPDATE CASCADE,
  CONSTRAINT `fk_casos_prioridad` FOREIGN KEY (`id_prioridad_esperada`) REFERENCES `Prioridades` (`id`) ON DELETE RESTRICT ON UPDATE CASCADE,
  CONSTRAINT `fk_casos_servicio` FOREIGN KEY (`id_servicio_esperado`) REFERENCES `Servicios` (`id`) ON DELETE RESTRICT ON UPDATE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=51 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO `CasosExperimento` (`id`, `codigo_caso`, `titulo`, `descripcion`, `id_servicio_esperado`, `id_categoria_esperada`, `id_prioridad_esperada`, `id_articulo_esperado`, `solucion_esperada`, `activo`, `horaCreacion`) VALUES
(1, 'EXP-001', 'Cuenta institucional bloqueada tras intentos fallidos de acceso', 'Al ingresar mi clave en el portal de estudiantes me equivoqué varias veces y ahora aparece cuenta bloqueada temporalmente.', 1, 1, 3, 1, 'Verificar identidad del estudiante, revisar atributo lockoutTime en LDAP, liberar el bloqueo tras 5 intentos fallidos y validar que ningún móvil sincronice una contraseña antigua.', 1, '2026-12-21 18:14:15'),
(2, 'EXP-002', 'Contraseña expirada por cumplimiento de 180 días en LDAP', 'El sistema me pide renovar mi contraseña por vencimiento semestral, pero rechaza la nueva clave que intenté colocar porque ya la usé antes.', 1, 1, 2, 1, 'Informar la política de 180 días y restricción de las últimas 3 contraseñas, emitir clave temporal de 10 caracteres y guiar el cambio a una clave nueva compleja.', 1, '2026-12-21 18:14:15'),
(3, 'EXP-003', 'Olvido total de contraseña institucional de docente nuevo', 'No recuerdo la contraseña que configuré al inicio del semestre y necesito ingresar hoy al sistema de registro de notas.', 1, 1, 3, 1, 'Validar identidad mediante DNI y correo alterno, restablecer contraseña en LDAP con clave temporal de 10 caracteres y cambio obligatorio en el primer inicio.', 1, '2026-12-21 18:14:15'),
(4, 'EXP-004', 'Bloqueo recurrente de cuenta LDAP cada mañana al llegar al campus', 'Todos los días a primera hora mi cuenta institucional aparece bloqueada aunque yo todavía no he escrito mi clave en la computadora.', 1, 1, 3, 1, 'Liberar lockoutTime en LDAP y revisar dispositivos móviles o clientes de correo/Wi-Fi eduroam que estén reintentando autenticación con una contraseña antigua.', 1, '2026-12-21 18:14:15'),
(5, 'EXP-005', 'Cambio de contraseña no sincroniza entre Portal y Aula Virtual', 'Acabo de restablecer mi contraseña en el portal pero el Aula Virtual aún me rechaza al iniciar sesión.', 1, 1, 2, 1, 'Verificar estado del usuario en LDAP, comprobar que cumplió el cambio obligatorio tras clave temporal y cerrar sesiones previas para validar acceso en ambos sistemas.', 1, '2026-12-21 18:14:15'),
(6, 'EXP-006', 'Solicitud de permisos de escritura en repositorio de actas de escuela', 'Necesito subir las actas firmadas de la escuela de Sistemas al repositorio compartido, pero solo tengo permiso de lectura.', 1, 2, 2, 2, 'Validar aprobación de Jefatura o Secretaría Académica, agregar la cuenta al grupo GRP-ACTAS-ESCRITURA y solicitar reinicio de sesión para refrescar token SSO/Kerberos.', 1, '2026-12-21 18:14:15'),
(7, 'EXP-007', 'Revocación de accesos por término de contrato de asistente administrativo', 'Solicitamos dar de baja los permisos de carpeta compartida y módulos internos de un colaborador que culminó sus funciones ayer.', 1, 2, 4, 2, 'Confirmar solicitud oficial de Jefatura, retirar al usuario de todos los grupos de seguridad asignados y documentar la baja de privilegios.', 1, '2026-12-21 18:14:15'),
(8, 'EXP-008', 'Docente invitado sin acceso al módulo de registro de notas', 'Ya cuento con cuenta institucional activa pero al entrar al módulo de notas me indica acceso denegado.', 1, 2, 3, 2, 'Verificar autorización de Dirección de Departamento, incorporar al docente al grupo GRP-DOCENTES-NOTAS con vigencia semestral y refrescar sesión.', 1, '2026-12-21 18:14:15'),
(9, 'EXP-009', 'Acceso de solo lectura requerido en carpeta compartida Nextcloud de investigación', 'Mi tesista requiere acceso de solo lectura a la carpeta de datasets del proyecto en el repositorio institucional.', 1, 2, 1, 2, 'Aplicar principio de mínimo privilegio previa autorización del responsable, asignando únicamente grupo de lectura con fecha de vencimiento del ciclo.', 1, '2026-12-21 18:14:15'),
(10, 'EXP-010', 'Permiso recién otorgado en directorio compartido no surte efecto', 'Me confirmaron que ya me agregaron al grupo de actas pero Windows sigue mostrando acceso denegado en la carpeta de red.', 1, 2, 2, 2, 'Confirmar membresía en el grupo LDAP correspondiente e indicar al usuario cerrar sesión completamente y volver a iniciar para renovar su token Kerberos/SSO.', 1, '2026-12-21 18:14:15'),
(11, 'EXP-011', 'Rebote de correos entrantes con código 552 Quota Exceeded', 'Los alumnos me comentan que al escribirme les rebota un mensaje de error 552 indicando que mi buzón está lleno.', 2, 3, 3, 3, 'Filtrar adjuntos pesados con has:attachment larger:10M, respaldarlos en Drive institucional, vaciar Papelera y Spam hasta bajar la cuota debajo del 80 % y probar recepción.', 1, '2026-12-21 18:14:15'),
(12, 'EXP-012', 'Buzón institucional al 98 % pese a borrar correos de la bandeja de entrada', 'Ya eliminé más de 300 correos de mi bandeja pero el porcentaje de espacio ocupado sigue al 98 % y no me deja enviar adjuntos.', 2, 3, 2, 3, 'Indicar que Papelera y Spam consumen cuota activa; vaciar ambas carpetas, depurar correos >10 MB y verificar reducción en Configuración > Almacenamiento.', 1, '2026-12-21 18:14:15'),
(13, 'EXP-013', 'Error de conexión IMAP en Outlook de escritorio usando puerto 143', 'Intenté configurar mi correo institucional en Microsoft Outlook con puerto 143 y 25 pero arroja error de conexión con el servidor.', 2, 4, 2, 4, 'Cambiar configuración a IMAP imap.institucion.edu.pe puerto 993 (SSL/TLS) y SMTP smtp.institucion.edu.pe puerto 587 (STARTTLS) con autenticación obligatoria.', 1, '2026-12-21 18:14:15'),
(14, 'EXP-014', 'Fallo de envío SMTP en aplicación de correo iOS del teléfono institucional', 'Recibo correos normalmente en mi iPhone, pero al responder todos los mensajes quedan atascados en Bandeja de salida.', 2, 4, 2, 4, 'Configurar servidor saliente smtp.institucion.edu.pe en puerto 587 con STARTTLS y habilitar autenticación con usuario completo o contraseña de aplicación si usa MFA.', 1, '2026-12-21 18:14:15'),
(15, 'EXP-015', 'Rechazo de autenticación en cliente móvil cuando la cuenta tiene MFA activo', 'Escribo correctamente mi correo y contraseña en la app de correo de Android con puertos 993 y 587, pero sigue pidiendo contraseña.', 2, 4, 1, 4, 'Generar una contraseña de aplicación desde el portal de perfil institucional para clientes IMAP/SMTP con MFA habilitado y verificar fecha y hora automáticas.', 1, '2026-12-21 18:14:15'),
(16, 'EXP-016', 'Laptop conectada a eduroam obtiene IP 169.254.x.x sin salida a Internet', 'Mi laptop se conecta al Wi-Fi eduroam en el edificio de laboratorios pero figura Sin acceso a Internet y muestra dirección IP 169.254.12.40.', 3, 5, 3, 5, 'Olvidar el perfil eduroam, ejecutar ipconfig /release, /renew y /flushdns; si afecta a varios equipos del laboratorio, revisar pool DHCP de la VLAN y Access Point.', 1, '2026-12-21 18:14:15'),
(17, 'EXP-017', 'Smartphone Android rechaza certificado al conectarse a eduroam', 'Al intentar ingresar a la red Wi-Fi eduroam en Android 14 me pide elegir certificado CA y dominio, pero no sé qué valores colocar.', 3, 5, 1, 5, 'Configurar EAP PEAP, Fase 2 MSCHAPv2, Certificado CA en Usar certificados del sistema, dominio institucion.edu.pe, identidad anónima vacía y correo completo.', 1, '2026-12-21 18:14:15'),
(18, 'EXP-018', 'Caída masiva de Wi-Fi eduroam en todas las laptops del Laboratorio 3', 'Ninguna de las 20 laptops del Laboratorio 3 logra obtener dirección IP válida en eduroam durante la práctica calificada.', 3, 5, 4, 5, 'Confirmar IP APIPA 169.254.x.x en múltiples equipos y escalar de inmediato a Infraestructura para liberar pool DHCP de la VLAN de laboratorios y reiniciar el AP.', 1, '2026-12-21 18:14:15'),
(19, 'EXP-019', 'Wi-Fi eduroam desconecta tras cambio reciente de contraseña institucional', 'Ayer cambié mi contraseña institucional y hoy mi laptop Windows no logra conectarse a eduroam.', 3, 5, 2, 5, 'Olvidar el perfil Wi-Fi eduroam guardado en Windows para borrar credenciales cacheadas y volver a conectar ingresando la nueva clave con PEAP/MSCHAPv2.', 1, '2026-12-21 18:14:15'),
(20, 'EXP-020', 'Error DNS_PROBE_FINISHED_NXDOMAIN en PC de laboratorio de cómputo', 'En la estación 12 del Laboratorio 1 ningún sitio web abre y Chrome muestra DNS_PROBE_FINISHED_NXDOMAIN, aunque el ícono de red dice conectado.', 3, 5, 2, 8, 'Verificar DHCP y DNS institucionales (10.10.0.10 / 10.10.0.11) en TCP/IPv4, ejecutar ipconfig /flushdns y netsh winsock reset, y probar con nslookup.', 1, '2026-12-21 18:14:15'),
(21, 'EXP-021', 'Mensaje de conflicto de dirección IP en estación de secretaría', 'Windows muestra una alerta de conflicto de dirección IP con otro equipo de la red y se corta el acceso a los sistemas internos.', 3, 5, 3, 8, 'Cambiar el adaptador TCP/IPv4 de IP estática manual a Obtener dirección IP automáticamente (DHCP), limpiar caché DNS/ARP y verificar conectividad.', 1, '2026-12-21 18:14:15'),
(22, 'EXP-022', 'Navegación bloqueada por configuración de proxy manual residual', 'El equipo del aula tiene red local y responde ping al servidor pero ningún navegador carga páginas web.', 3, 5, 2, 8, 'Desactivar servidor proxy manual en Configuración de Proxy de Windows, limpiar caché DNS con ipconfig /flushdns y validar con nslookup.', 1, '2026-12-21 18:14:15'),
(23, 'EXP-023', 'Microcortes cada 30 segundos en la red cableada del aula 205', 'La computadora docente conectada por cable de red pierde conexión unos segundos y luego vuelve, interrumpiendo videollamadas.', 3, 6, 3, 6, 'Ejecutar ping -t a 10.10.0.1, inspeccionar patch cord Cat6 y roseta RJ-45, revisar errores CRC y negociación 1 Gbps Full-Duplex en el switch y reemplazar cable dañado.', 1, '2026-12-21 18:14:15'),
(24, 'EXP-024', 'Velocidad de red cableada limitada a 10 Mbps con alta pérdida de paquetes', 'En el Laboratorio 5 las descargas de repositorios están extremadamente lentas y la tarjeta de red marca solo 10 Mbps.', 3, 6, 2, 6, 'Verificar negociación dúplex y contadores CRC en el puerto del switch de piso, reemplazar el patch cord sulfatado por cable Cat6 certificado y validar enlace 1 Gbps Full-Duplex.', 1, '2026-12-21 18:14:15'),
(25, 'EXP-025', 'Puerto de red del pabellón sin enlace tras presunta desconexión de switch', 'Al conectar dos equipos en la oficina administrativa dejó de dar luz el puerto de pared y toda la fila perdió red cableada.', 3, 6, 4, 6, 'Descartar bucle de capa 2 (Spanning Tree / BPDU Guard) revisando puertos en estado err-disable en el switch de distribución y restablecer el enlace tras retirar el cableado indebido.', 1, '2026-12-21 18:14:15');
INSERT INTO `CasosExperimento` (`id`, `codigo_caso`, `titulo`, `descripcion`, `id_servicio_esperado`, `id_categoria_esperada`, `id_prioridad_esperada`, `id_articulo_esperado`, `solucion_esperada`, `activo`, `horaCreacion`) VALUES
(26, 'EXP-026', 'Alta latencia en videoconferencia académica desde pabellón de ingeniería', 'Durante la sustentación virtual el audio se entrecorta constantemente con ping superior a 250 ms hacia servidores externos.', 3, 6, 3, 6, 'Ejecutar ping -t a 10.10.0.1 y tracert 8.8.8.8 durante 60 segundos para aislar si la latencia ocurre en la LAN interna o en el enlace ISP y revisar errores del puerto de piso.', 1, '2026-12-21 18:14:15'),
(27, 'EXP-027', 'Cliente OpenVPN reporta certificado expirado al conectar desde casa', 'El año pasado usaba la VPN institucional sin problemas, pero hoy OpenVPN muestra error de verificación de certificado caducado.', 3, 7, 3, 7, 'Verificar membresía en GRP-VPN-REMOTO y reemplazar el archivo .ovpn anterior por el perfil vigente del semestre con certificado actualizado.', 1, '2026-12-21 18:14:15'),
(28, 'EXP-028', 'VPN conecta pero no alcanza la subred de servidores de práctica 10.20.0.0/16', 'OpenVPN figura conectado en verde, pero al hacer ping o SSH al servidor de prácticas no obtengo respuesta.', 3, 7, 2, 7, 'Ejecutar el cliente OpenVPN con privilegios de administrador en Windows para permitir inyección de rutas hacia 10.20.0.0/16 y validar conectividad SSH/HTTP.', 1, '2026-12-21 18:14:15'),
(29, 'EXP-029', 'Túnel VPN bloqueado en puerto UDP 1194 por red doméstica', 'Desde la red de mi domicilio OpenVPN se queda intentando conectar indefinidamente y nunca establece sesión.', 3, 7, 2, 7, 'Comprobar bloqueo del puerto UDP 1194 en firewall local o router doméstico y probar el perfil de respaldo por TCP 443 con privilegios de administrador.', 1, '2026-12-21 18:14:15'),
(30, 'EXP-030', 'Acceso denegado en VPN para tesista sin grupo de autorización', 'Descargué el perfil .ovpn institucional para conectarme al laboratorio remoto, pero el servidor rechaza mi usuario y clave.', 3, 7, 2, 7, 'Confirmar si la cuenta pertenece al grupo LDAP GRP-VPN-REMOTO; tramitar incorporación previa autorización docente y validar acceso al túnel.', 1, '2026-12-21 18:14:15'),
(31, 'EXP-031', 'Error HTTP 500 al subir informe final en PDF al Aula Virtual', 'Al intentar cargar mi archivo PDF de 24 MB con caracteres especiales en el nombre, el Aula Virtual devuelve error 500.', 4, 8, 3, 9, 'Comprimir el PDF por debajo del límite de 20 MB, renombrarlo sin caracteres especiales (#, %, &, tildes) y limpiar cookies del dominio antes de subir.', 1, '2026-12-21 18:14:15'),
(32, 'EXP-032', 'Bucle de redirección SSO al intentar entrar al Aula Virtual', 'Cada vez que inicio sesión en el Aula Virtual la página me redirige nuevamente al login SSO en un bucle infinito.', 4, 8, 3, 9, 'Eliminar cookies y caché de aulavirtual.institucion.edu.pe y sso.institucion.edu.pe, cerrar sesiones duplicadas y validar ingreso en modo incógnito.', 1, '2026-12-21 18:14:15'),
(33, 'EXP-033', 'Error 500 generalizado en múltiples cursos del Aula Virtual', 'Varios docentes y alumnos reportan pantalla HTTP 500 al abrir tareas en distintos cursos desde hace 10 minutos.', 4, 8, 4, 9, 'Recopilar hora exacta, URLs afectadas y evidencia de consola de red y escalar de inmediato como incidencia crítica a Administración de Plataformas para revisar logs PHP/Nginx.', 1, '2026-12-21 18:14:15'),
(34, 'EXP-034', 'Botón Confirmar Matrícula no responde durante inscripción web', 'Ya seleccioné mis 6 cursos en la plataforma de matrícula web pero al hacer clic en Confirmar no ocurre nada.', 4, 8, 3, 10, 'Desactivar extensiones bloqueadoras (AdBlock/uBlock) para el dominio institucional, probar en ventana incógnito y confirmar turno activo sin bloqueos administrativos.', 1, '2026-12-21 18:14:15'),
(35, 'EXP-035', 'Pérdida breve de Wi-Fi durante evaluación cronometrada en línea', 'Se fue un momento la señal mientras rendía mi examen parcial en el Aula Virtual y temo perder las respuestas marcadas.', 4, 8, 4, 10, 'Indicar NO cerrar el navegador, restablecer conectividad de red primero, verificar autoguardado local antes de recargar y enviar el intento.', 1, '2026-12-21 18:14:15'),
(36, 'EXP-036', 'Asignatura obligatoria no aparece disponible en matrícula web', 'Aprobé el curso prerrequisito el ciclo pasado, pero el curso de Aplicaciones Distribuidas no figura en mi lista de matrícula.', 4, 8, 2, 10, 'Verificar estado de turno de matrícula y ausencia de bloqueos de tesorería/biblioteca; recopilar récord académico y derivar a Registros Académicos para habilitación.', 1, '2026-12-21 18:14:15'),
(37, 'EXP-037', 'Estudiante bloqueado en matrícula web por deuda pendiente de biblioteca', 'Al intentar entrar al módulo de matrícula me aparece mensaje de restricción administrativa y no me muestra cursos.', 4, 8, 2, 10, 'Confirmar el estado de turno y verificar bloqueos administrativos vigentes (biblioteca o tesorería) para regularización previa al registro de matrícula.', 1, '2026-12-21 18:14:15'),
(38, 'EXP-038', 'Botón Generar Constancia PDF no descarga archivo en Chrome', 'Hago clic en Descargar Constancia de Estudios en la Intranet Académica y no se abre ni descarga ningún documento.', 4, 9, 1, 11, 'Habilitar ventanas emergentes (pop-ups) para intranet.institucion.edu.pe en la barra de direcciones de Chrome, limpiar caché y verificar visor PDF integrado.', 1, '2026-12-21 18:14:15'),
(39, 'EXP-039', 'Boleta de notas en Intranet descarga en blanco o desactualizada', 'Mi docente ya publicó la nota final ayer, pero el PDF de boleta de notas en la Intranet sigue descargando con datos antiguos.', 4, 9, 1, 11, 'Cerrar sesión completamente en Intranet, limpiar caché del navegador, esperar 2 minutos para refresco de caché de reportes y volver a generar el PDF.', 1, '2026-12-21 18:14:15'),
(40, 'EXP-040', 'Reporte PDF de asistencia no se visualiza en Microsoft Edge', 'Al exportar el consolidado de asistencia desde la Intranet Académica en Edge la pestaña queda bloqueada sin mostrar el PDF.', 4, 9, 1, 11, 'Permitir ventanas emergentes y redirecciones para intranet.institucion.edu.pe en Edge y habilitar la apertura integrada de archivos PDF.', 1, '2026-12-21 18:14:15'),
(41, 'EXP-041', 'Impresora compartida de coordinación figura sin conexión y retiene documentos', 'Enviamos 15 constancias a la impresora láser de coordinación pero quedó en estado Sin conexión y no permite cancelar los trabajos.', 5, 10, 2, 13, 'Verificar estado físico y ping a IP fija de impresora, ejecutar net stop spooler, limpiar C:\\Windows\\System32\\spool\\PRINTERS, net start spooler y desactivar Usar impresora sin conexión.', 1, '2026-12-21 18:14:15'),
(42, 'EXP-042', 'Impresora en red falla al imprimir tras cambio a puerto WSD en Windows', 'Luego de una actualización de Windows la impresora de decanato dejó de responder aunque sí responde ping en su IP de red.', 5, 10, 2, 13, 'Reconfigurar el puerto de la impresora de WSD a puerto TCP/IP estándar con su IP fija institucional, validar driver PCL6 y enviar página de prueba.', 1, '2026-12-21 18:14:15'),
(43, 'EXP-043', 'MySQL de Laragon no arranca por conflicto de puerto 3306 en laboratorio', 'Al iniciar Laragon en la PC 05 del Laboratorio 4, MySQL arroja error indicando que el puerto 3306 ya está ocupado.', 5, 11, 2, 12, 'Identificar proceso con netstat -ano | findstr :3306, detener servicio MySQL80/MariaDB en services.msc, pasarlo a inicio Manual y reiniciar Laragon.', 1, '2026-12-21 18:14:15'),
(44, 'EXP-044', 'Apache de Laragon falla al iniciar porque el puerto 80 está ocupado por IIS', 'En dos computadoras del Laboratorio 2 Apache no logra levantarse en el puerto 80 al abrir Laragon.', 5, 11, 2, 12, 'Ejecutar netstat -ano | findstr :80, detener servicio W3SVC/IIS en services.msc en modo Manual, reiniciar Laragon y verificar http://localhost.', 1, '2026-12-21 18:14:15'),
(45, 'EXP-045', 'MATLAB no obtiene licencia flotante en Laboratorio de Simulación', 'Al abrir MATLAB en las estaciones del laboratorio aparece error License Manager Error indicando que no contacta al servidor de licencias.', 5, 11, 3, 14, 'Validar conectividad TCP hacia licencias.institucion.edu.pe en puerto 27000 (red campus o VPN activa) y verificar configuración del servidor de licencias.', 1, '2026-12-21 18:14:15'),
(46, 'EXP-046', 'Software instalado en PC de laboratorio desaparece tras reiniciar el equipo', 'Instalamos Visual Studio Code y JDK en una PC del Laboratorio 3, pero al día siguiente tras reiniciar desapareció la instalación.', 5, 11, 2, 14, 'Descongelar el disco (Deep Freeze) con cuenta administrativa de laboratorio, instalar software y configurar JAVA_HOME/PATH para todos los usuarios y volver a congelar.', 1, '2026-12-21 18:14:15'),
(47, 'EXP-047', 'Proyector multimedia del aula 102 muestra mensaje Sin señal HDMI', 'Conecté mi laptop por cable HDMI al proyector del aula 102 para iniciar la clase pero la pantalla proyecta fondo azul Sin señal.', 5, 12, 3, 15, 'Presionar Win + P (Duplicar/Extender), alternar Source entre HDMI1/HDMI2, probar adaptador USB-C/HDMI o cable HDMI de repuesto y fijar resolución 1920x1080@60Hz.', 1, '2026-12-21 18:14:15'),
(48, 'EXP-048', 'Proyector de aula se apaga con LED rojo parpadeante de temperatura', 'A los 15 minutos de encender el proyector del aula 308 se apaga solo y queda parpadeando la luz roja de advertencia.', 5, 12, 3, 15, 'Apagar el equipo, verificar obstrucción y limpiar filtro de polvo por sobrecalentamiento de lámpara y programar mantenimiento o reemplazo preventivo.', 1, '2026-12-21 18:14:15'),
(49, 'EXP-049', 'PC docente no enciende ni muestra LED de corriente tras corte eléctrico', 'Después de un apagón breve en el pabellón la computadora del aula 204 quedó completamente apagada y no responde al botón de encendido.', 5, 12, 4, 16, 'Verificar disyuntor térmico del estabilizador/UPS, realizar descarga residual desconectando cable AC y manteniendo botón de encendido 60 segundos, y validar secuencia POST.', 1, '2026-12-21 18:14:15'),
(50, 'EXP-050', 'Estación de laboratorio enciende ventiladores pero no da video y emite pitidos', 'Al encender la PC 14 del Laboratorio 2 giran los ventiladores pero el monitor queda negro y la torre emite pitidos continuos.', 5, 12, 3, 16, 'Desconectar corriente AC, realizar descarga residual, reasentar los módulos de memoria RAM y verificar arranque POST antes de escalar falla de fuente o placa.', 1, '2026-12-21 18:14:15');

-- ----------------------------------------------------------------------------
-- Tabla: `EvaluacionesIA`
-- ----------------------------------------------------------------------------
DROP TABLE IF EXISTS `EvaluacionesIA`;
CREATE TABLE `EvaluacionesIA` (
  `id` int unsigned NOT NULL AUTO_INCREMENT,
  `id_ticket` int unsigned DEFAULT NULL,
  `id_caso_experimento` int unsigned DEFAULT NULL,
  `id_usuario_tecnico` int unsigned DEFAULT NULL,
  `modo_evaluacion` enum('sin_rag','con_rag') COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'con_rag',
  `consulta_anonimizada` text COLLATE utf8mb4_unicode_ci NOT NULL,
  `fuentes_recuperadas_json` json DEFAULT NULL,
  `respuesta_generada` mediumtext COLLATE utf8mb4_unicode_ci NOT NULL,
  `categoria_sugerida` varchar(120) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `prioridad_sugerida` varchar(40) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `modelo_ia` varchar(80) COLLATE utf8mb4_unicode_ci NOT NULL,
  `latencia_ms` int unsigned NOT NULL,
  `decision_tecnico` enum('pendiente','aceptada','modificada','descartada') COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'pendiente',
  `clasificacion_correcta` tinyint(1) DEFAULT NULL,
  `cumple_manual` tinyint(1) DEFAULT NULL,
  `sin_alucinacion` tinyint(1) DEFAULT NULL,
  `resuelve_caso` tinyint(1) DEFAULT NULL,
  `es_fiel` tinyint(1) DEFAULT NULL,
  `comentario_evaluador` text COLLATE utf8mb4_unicode_ci,
  `horaCreacion` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_eval_ia_ticket_creacion` (`id_ticket`,`horaCreacion`),
  KEY `idx_eval_ia_caso_modo` (`id_caso_experimento`,`modo_evaluacion`),
  KEY `idx_eval_ia_modo_decision` (`modo_evaluacion`,`decision_tecnico`),
  KEY `fk_eval_ia_tecnico` (`id_usuario_tecnico`),
  CONSTRAINT `fk_eval_ia_caso_experimento` FOREIGN KEY (`id_caso_experimento`) REFERENCES `CasosExperimento` (`id`) ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT `fk_eval_ia_tecnico` FOREIGN KEY (`id_usuario_tecnico`) REFERENCES `Usuarios` (`id`) ON DELETE SET NULL ON UPDATE CASCADE,
  CONSTRAINT `fk_eval_ia_ticket` FOREIGN KEY (`id_ticket`) REFERENCES `Tickets` (`id`) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

SET FOREIGN_KEY_CHECKS = 1;
