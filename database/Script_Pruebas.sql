USE helpdesk_rag;

-- 1. Roles
USE helpdesk_rag;

INSERT INTO Roles (id, nombre, descripcion) VALUES
(1, 'Solicitante', 'Consulta únicamente los tickets que ha registrado y su estado'),
(2, 'Supervisor', 'Revisa incidencias entrantes, asigna técnicos y define prioridades'),
(3, 'Tecnico', 'Atiende los tickets asignados, registra diagnóstico y solución'),
(4, 'Administrador', 'Administración completa del sistema, usuarios y catálogos')
ON DUPLICATE KEY UPDATE nombre = VALUES(nombre), descripcion = VALUES(descripcion);

-- 2. Usuarios (solicitantes y técnicos)
--contra: password
INSERT INTO Usuarios (id, id_Rol, nombre, apellido, email, password_hash, telefono, estado) VALUES
(1, 1, 'Carlos', 'Mendoza', 'carlos.mendoza@institucion.edu.pe', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', '943111222', 'Activo'),
(2, 1, 'Valeria', 'Quispe', 'valeria.quispe@institucion.edu.pe', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', '943333444', 'Activo'),
(3, 2, 'Diego', 'Salazar', 'diego.salazar@institucion.edu.pe', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', '943555666', 'Activo'),
(4, 3, 'Juan','Alvarez','tecnico@institucion.edu.pe','$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi','943333444', 'Activo'),
(5, 4, 'Lucia', 'Paredes', 'lucia.paredes@institucion.edu.pe', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', '943777888', 'Activo')
ON DUPLICATE KEY UPDATE nombre = VALUES(nombre), apellido = VALUES(apellido);

-- 3. Servicios
INSERT INTO Servicios (id, nombre, descripcion, estado) VALUES
(1, 'Cuentas y Accesos', 'Gestión de usuarios, contraseñas y permisos institucionales', 'Activo'),
(2, 'Correo Institucional', 'Soporte para cuentas de correo, cuotas y filtros antispam', 'Activo'),
(3, 'Red y Conectividad', 'Acceso a Wi-Fi, cableado de red y VPN', 'Activo'),
(4, 'Sistemas y Aplicaciones', 'Incidencias en plataformas web, intranet y sistemas internos', 'Activo')
ON DUPLICATE KEY UPDATE nombre = VALUES(nombre), descripcion = VALUES(descripcion);

-- 4. Categorias (cada categoría apunta a su servicio correspondiente)
INSERT INTO Categorias (id, id_servicios, nombre, descripcion) VALUES
(1, 1, 'Restablecimiento de contraseña', 'Bloqueo de cuenta o cambio de clave de acceso'),
(2, 1, 'Alta o baja de permisos', 'Solicitud de accesos a módulos o carpetas'),
(3, 2, 'Cuota de correo llena', 'Problemas para recibir o enviar mensajes por límite de espacio'),
(4, 2, 'Configuración en cliente o móvil', 'Sincronización de correo en teléfono o gestor de escritorio'),
(5, 3, 'Sin acceso a Wi-Fi', 'Falla de conexión inalámbrica o autenticación de red'),
(6, 3, 'Lentitud o intermitencia de red', 'Caídas temporales o baja velocidad de conexión'),
(7, 4, 'Error en módulo o formulario', 'Fallo de validación, carga o guardado en el sistema'),
(8, 4, 'Consulta funcional', 'Dudas sobre el uso de una funcionalidad existente')
ON DUPLICATE KEY UPDATE id_servicios = VALUES(id_servicios), nombre = VALUES(nombre), descripcion = VALUES(descripcion);

-- 5. Prioridades
INSERT INTO Prioridades (id, nivel, tiempoResolucionHoras, color) VALUES
(1, 'Baja', 48, '#22C55E'),
(2, 'Media', 24, '#EAB308'),
(3, 'Alta', 8, '#F97316'),
(4, 'Crítica', 4, '#EF4444')
ON DUPLICATE KEY UPDATE nivel = VALUES(nivel), tiempoResolucionHoras = VALUES(tiempoResolucionHoras), color = VALUES(color);

-- 6. Estados
INSERT INTO Estados (id, nombre) VALUES
(1, 'Registrado'),
(2, 'En Atención'),
(3, 'Resuelto'),
(4, 'Cerrado')
ON DUPLICATE KEY UPDATE nombre = VALUES(nombre);

-- 7. Tickets de prueba
INSERT INTO Tickets (
    id, codigo_ticket, id_Solicitante, id_tecnico_asignado,
    id_servicio, id_categoria, id_prioridad, id_estado,
    titulo, descripcion, posibleCausa, fechaCierre
) VALUES
(1, 'TCK-0001', 1, 3, 1, 1, 2, 1,
 'No puedo ingresar al portal institucional',
 'No puedo ingresar al portal institucional desde esta mañana, me indica credenciales inválidas.',
 'Contraseña expirada o bloqueo temporal por intentos fallidos', NULL),
(2, 'TCK-0002', 2, 3, 3, 5, 3, 2,
 'Sin conexión Wi-Fi en el laboratorio 2',
 'Sin conexión Wi-Fi en el laboratorio 2; el equipo detecta la red pero no obtiene IP.',
 ' Saturación o caída del punto de acceso / servidor DHCP', NULL),
(3, 'TCK-0003', 1, 3, 2, 3, 1, 3,
 'Bandeja de correo llena y no llegan mensajes',
 'Bandeja de correo llena y no llegan mensajes importantes desde ayer por la tarde.',
 'Archivos adjuntos pesados acumulados en enviados o papelera', '2026-11-24 14:30:00')
ON DUPLICATE KEY UPDATE titulo = VALUES(titulo), descripcion = VALUES(descripcion);

-- 8. EvidenciasTickets
INSERT INTO EvidenciasTickets (id, id_ticket, ruta_archivo, tipo_archivo, peso_kb) VALUES
(1, 1, 'evidencia_tck0001_login.png', 'image/png', 245),
(2, 2, 'evidencia_tck0002_wifi.jpg', 'image/jpeg', 410)
ON DUPLICATE KEY UPDATE ruta_archivo = VALUES(ruta_archivo);

-- 9. HistorialEstados
INSERT INTO HistorialEstados (id, id_ticket, id_usuario_accion, id_estado_anterior, id_estado_nuevo, comentario_cambio) VALUES
(1, 1, 1, 1, 1, 'Registro inicial de la incidencia desde el portal web'),
(2, 2, 2, 1, 1, 'Registro inicial de la incidencia desde el portal web'),
(3, 2, 3, 1, 2, 'Técnico asignado revisando el punto de acceso en laboratorio'),
(4, 3, 1, 1, 1, 'Registro inicial de la incidencia desde el portal web'),
(5, 3, 3, 1, 3, 'Se liberó espacio en buzón y se limpiaron carpetas antiguas')
ON DUPLICATE KEY UPDATE comentario_cambio = VALUES(comentario_cambio);

-- 10. DiagnosticoSoluciones (para el ticket ya resuelto)
INSERT INTO DiagnosticoSoluciones (id, id_ticket, id_tecnico, diagnostico_tecnico, solucionAplicada) VALUES
(1, 3, 3,
 'El buzón alcanzaba el 99% de su cuota por correos antiguos con adjuntos pesados.',
 'Se archivaron mensajes anteriores al año vigente y se vació la carpeta de elementos eliminados.')
ON DUPLICATE KEY UPDATE diagnostico_tecnico = VALUES(diagnostico_tecnico), solucionAplicada = VALUES(solucionAplicada);

-- 11. Actualizar SecuenciaTickets para que el próximo ticket sea TCK-0004
UPDATE SecuenciaTickets SET ultimo_numero = 3 WHERE id = 1;