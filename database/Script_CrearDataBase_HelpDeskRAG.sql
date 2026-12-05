CREATE DATABASE IF NOT EXISTS helpdesk_rag CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE helpdesk_rag;

-- 1. Tabla Roles
CREATE TABLE IF NOT EXISTS Roles (
    id INT AUTO_INCREMENT PRIMARY KEY,
    nombre VARCHAR(50) NOT NULL UNIQUE,
    descripcion VARCHAR(255) NULL
) ENGINE=InnoDB;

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
) ENGINE=InnoDB;

-- 3. Tabla Servicios
CREATE TABLE IF NOT EXISTS Servicios (
    id INT AUTO_INCREMENT PRIMARY KEY,
    nombre VARCHAR(100) NOT NULL UNIQUE,
    descripcion TEXT NULL,
    estado ENUM('Activo', 'Inactivo') DEFAULT 'Activo'
) ENGINE=InnoDB;

-- 4. Tabla Categorias
-- Se incluye UNIQUE KEY (id_servicios, id) para permitir la FK compuesta desde Tickets
CREATE TABLE IF NOT EXISTS Categorias (
    id INT AUTO_INCREMENT PRIMARY KEY,
    id_servicios INT NOT NULL,
    nombre VARCHAR(100) NOT NULL,
    descripcion TEXT NULL,
    UNIQUE KEY uq_categoria_servicio (id_servicios, id),
    CONSTRAINT fk_categorias_servicios FOREIGN KEY (id_servicios) REFERENCES Servicios(id) ON UPDATE CASCADE ON DELETE CASCADE
) ENGINE=InnoDB;

-- 5. Tabla Prioridades
CREATE TABLE IF NOT EXISTS Prioridades (
    id INT AUTO_INCREMENT PRIMARY KEY,
    nivel VARCHAR(30) NOT NULL UNIQUE,
    tiempoResolucionHoras INT NOT NULL,
    color VARCHAR(10) NOT NULL
) ENGINE=InnoDB;

-- 6. Tabla Estados
CREATE TABLE IF NOT EXISTS Estados (
    id INT AUTO_INCREMENT PRIMARY KEY,
    nombre VARCHAR(50) NOT NULL UNIQUE
) ENGINE=InnoDB;

-- 7. Tabla SecuenciaTickets (control de correlativo TCK-XXXX sin condiciones de carrera)
CREATE TABLE IF NOT EXISTS SecuenciaTickets (
    id TINYINT PRIMARY KEY,
    ultimo_numero INT NOT NULL DEFAULT 0
) ENGINE=InnoDB;

INSERT INTO SecuenciaTickets (id, ultimo_numero) VALUES (1, 0)
ON DUPLICATE KEY UPDATE id = id;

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
) ENGINE=InnoDB;

-- 9. Tabla EvidenciasTickets
CREATE TABLE IF NOT EXISTS EvidenciasTickets (
    id INT AUTO_INCREMENT PRIMARY KEY,
    id_ticket INT NOT NULL,
    ruta_archivo VARCHAR(255) NOT NULL,
    tipo_archivo VARCHAR(50) NOT NULL,
    peso_kb INT NOT NULL,
    horaCreacion TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT fk_evidencias_tickets FOREIGN KEY (id_ticket) REFERENCES Tickets(id) ON DELETE CASCADE
) ENGINE=InnoDB;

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
) ENGINE=InnoDB;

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
) ENGINE=InnoDB;

-- 12. Tabla BaseConocimiento (Artículos, manuales y FAQs oficiales para el pipeline RAG)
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

-- 13. Tabla EvaluacionesIA (Trazas, latencia y decisiones Human-in-the-Loop del Asistente RAG)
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