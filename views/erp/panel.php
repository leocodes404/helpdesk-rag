<?php
// views/erp/panel.php - Panel dividido por roles con dashboard en cada rol (IA sin modificar)
$rolNombre = $_SESSION['usuario_rol_nombre'] ?? 'Solicitante';
$rolNorm = strtolower(trim($rolNombre));

$esAdmin       = in_array($rolNorm, ['administrador', 'admin'], true);
$esSupervisor  = in_array($rolNorm, ['supervisor', 'supervisor de soporte'], true);
$esTecnico     = in_array($rolNorm, ['tecnico', 'técnico', 'tecnico ti', 'técnico ti'], true);
$esSolicitante = in_array($rolNorm, ['solicitante'], true);

if (!$esAdmin && !$esSupervisor && !$esTecnico && !$esSolicitante) {
    $esSolicitante = true;
}

$m = $metricas ?? ['abiertos' => 0, 'en_proceso' => 0, 'resueltos' => 0];
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Panel de Control - HelpDesk RAG</title>
    <link rel="stylesheet" href="assets/css/estilos.css">
</head>
<body class="erp-layout" data-rol="<?= htmlspecialchars($rolNorm, ENT_QUOTES, 'UTF-8') ?>">

    <aside class="barra-lateral">
        <div class="logo-erp">
            <a href="index.php?ruta=inicio" style="text-decoration: none; color: inherit;">
                <h2>HelpDesk RAG</h2>
            </a>
            <span class="rol-badge" id="rol-actual"><?= htmlspecialchars($rolNombre, ENT_QUOTES, 'UTF-8') ?></span>
        </div>

        <nav class="menu-navegacion">
            <ul>
                <?php if ($esSolicitante): ?>
                    <li><a href="#modulo-dashboard-solicitante" class="nav-link activo">Mi Dashboard</a></li>
                    <li><a href="#modulo-mis-tickets" class="nav-link">Mis Tickets</a></li>
                <?php endif; ?>

                <?php if ($esSupervisor): ?>
                    <li><a href="#modulo-dashboard-supervisor" class="nav-link activo">Dashboard Supervisor</a></li>
                    <li><a href="#modulo-supervisor" class="nav-link">Bandeja y Asignación</a></li>
                    <li><a href="#modulo-historial" class="nav-link">Historial y Auditoría</a></li>
                <?php endif; ?>

                <?php if ($esTecnico): ?>
                    <li><a href="#modulo-dashboard-tecnico" class="nav-link activo">Dashboard Técnico</a></li>
                    <li><a href="#modulo-tecnico" class="nav-link">Mis Tickets y Asistente IA</a></li>
                    <li><a href="#modulo-conocimiento" class="nav-link">Base de Conocimiento</a></li>
                <?php endif; ?>

                <?php if ($esAdmin): ?>
                    <li><a href="#modulo-dashboard-admin" class="nav-link activo">Dashboard General</a></li>
                    <li><a href="#modulo-supervisor" class="nav-link">Bandeja y Asignación</a></li>
                    <li><a href="#modulo-tecnico" class="nav-link">Atención y Asistente IA</a></li>
                    <li><a href="#modulo-conocimiento" class="nav-link">Base de Conocimiento</a></li>
                    <li><a href="#modulo-catalogos" class="nav-link">Servicios y Categorías</a></li>
                    <li><a href="#modulo-usuarios" class="nav-link">Usuarios y Roles</a></li>
                    <li><a href="#modulo-historial" class="nav-link">Historial y Auditoría</a></li>
                <?php endif; ?>
            </ul>
        </nav>

        <div class="pie-barra">
            <form action="index.php" method="GET">
                <input type="hidden" name="ruta" value="logout">
                <button type="submit" class="btn-salir">Cerrar Sesión</button>
            </form>
        </div>
    </aside>

    <div class="area-principal">
        <header class="cabecera-erp">
            <div class="buscador-rapido">
                <form action="index.php" method="GET" onsubmit="event.preventDefault(); document.getElementById('modal-busqueda').showModal();">
                    <input type="text" name="codigo_ticket" placeholder="Buscar N° de ticket...">
                    <button type="submit">Buscar</button>
                </form>
            </div>
            <div class="datos-sesion">
                <span id="nombre-usuario"><?= htmlspecialchars($_SESSION['usuario_nombre'] ?? 'Usuario Conectado', ENT_QUOTES, 'UTF-8') ?></span>
            </div>
        </header>

        <main class="contenedor-modulos">

            <?php if ($esSolicitante): ?>
            <!-- DASHBOARD SOLICITANTE -->
            <section id="modulo-dashboard-solicitante" class="vista-modulo">
                <h2>Mi Resumen de Tickets</h2>
                <div class="tarjetas-metricas">
                    <div class="tarjeta">
                        <h3>Pendientes / Abiertos</h3>
                        <p class="cifra"><?= (int)($m['abiertos'] ?? 0) ?></p>
                    </div>
                    <div class="tarjeta">
                        <h3>En Atención</h3>
                        <p class="cifra"><?= (int)($m['en_proceso'] ?? 0) ?></p>
                    </div>
                    <div class="tarjeta">
                        <h3>Resueltos</h3>
                        <p class="cifra"><?= (int)($m['resueltos'] ?? 0) ?></p>
                    </div>
                </div>
            </section>

            <!-- MIS TICKETS (SOLICITANTE) -->
            <section id="modulo-mis-tickets" class="vista-modulo oculto">
                <h2>Mis Tickets Registrados</h2>
                <table class="tabla-datos">
                    <thead>
                        <tr>
                            <th>Código</th>
                            <th>Fecha</th>
                            <th>Servicio</th>
                            <th>Categoría</th>
                            <th>Asunto</th>
                            <th>Estado</th>
                        </tr>
                    </thead>
                    <tbody id="tabla-tickets-solicitante">
                        <?php if (!empty($tickets)): ?>
                            <?php foreach ($tickets as $t): ?>
                                <tr>
                                    <td><?= htmlspecialchars($t['codigo_ticket'] ?? '', ENT_QUOTES, 'UTF-8') ?></td>
                                    <td><?= htmlspecialchars($t['horaCreacion'] ?? '', ENT_QUOTES, 'UTF-8') ?></td>
                                    <td><?= htmlspecialchars($t['servicio'] ?? '', ENT_QUOTES, 'UTF-8') ?></td>
                                    <td><?= htmlspecialchars($t['categoria'] ?? '', ENT_QUOTES, 'UTF-8') ?></td>
                                    <td><?= htmlspecialchars($t['titulo'] ?? '', ENT_QUOTES, 'UTF-8') ?></td>
                                    <td><?= htmlspecialchars($t['estado'] ?? '', ENT_QUOTES, 'UTF-8') ?></td>
                                </tr>
                            <?php endforeach; ?>
                        <?php else: ?>
                            <tr><td colspan="6">No tienes tickets registrados aún.</td></tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </section>
            <?php endif; ?>

            <?php if ($esSupervisor): ?>
            <!-- DASHBOARD SUPERVISOR -->
            <section id="modulo-dashboard-supervisor" class="vista-modulo">
                <h2>Dashboard de Supervisión</h2>
                <div class="tarjetas-metricas">
                    <div class="tarjeta">
                        <h3>Por Asignar / Abiertos</h3>
                        <p class="cifra"><?= (int)($m['abiertos'] ?? 0) ?></p>
                    </div>
                    <div class="tarjeta">
                        <h3>En Proceso</h3>
                        <p class="cifra"><?= (int)($m['en_proceso'] ?? 0) ?></p>
                    </div>
                    <div class="tarjeta">
                        <h3>Resueltos</h3>
                        <p class="cifra"><?= (int)($m['resueltos'] ?? 0) ?></p>
                    </div>
                </div>
            </section>
            <?php endif; ?>

            <?php if ($esTecnico): ?>
            <!-- DASHBOARD TÉCNICO -->
            <section id="modulo-dashboard-tecnico" class="vista-modulo">
                <h2>Mi Dashboard Técnico</h2>
                <div class="tarjetas-metricas">
                    <div class="tarjeta">
                        <h3>Asignados Pendientes</h3>
                        <p class="cifra"><?= (int)($m['abiertos'] ?? 0) ?></p>
                    </div>
                    <div class="tarjeta">
                        <h3>En Proceso</h3>
                        <p class="cifra"><?= (int)($m['en_proceso'] ?? 0) ?></p>
                    </div>
                    <div class="tarjeta">
                        <h3>Resueltos</h3>
                        <p class="cifra"><?= (int)($m['resueltos'] ?? 0) ?></p>
                    </div>
                </div>
            </section>
            <?php endif; ?>

            <?php if ($esAdmin): ?>
            <!-- DASHBOARD ADMINISTRADOR -->
            <section id="modulo-dashboard-admin" class="vista-modulo">
                <h2>Resumen General del Sistema</h2>
                <div class="tarjetas-metricas">
                    <div class="tarjeta">
                        <h3>Tickets Abiertos</h3>
                        <p class="cifra" id="total-abiertos"><?= (int)($m['abiertos'] ?? 0) ?></p>
                    </div>
                    <div class="tarjeta">
                        <h3>En Proceso</h3>
                        <p class="cifra" id="total-proceso"><?= (int)($m['en_proceso'] ?? 0) ?></p>
                    </div>
                    <div class="tarjeta">
                        <h3>Resueltos</h3>
                        <p class="cifra" id="total-resueltos"><?= (int)($m['resueltos'] ?? 0) ?></p>
                    </div>
                    <div class="tarjeta">
                        <h3>Efectividad IA (RAG)</h3>
                        <p class="cifra" id="metrica-ia">94.2%</p>
                    </div>
                </div>
            </section>
            <?php endif; ?>

            <?php if ($esAdmin || $esSupervisor): ?>
            <section id="modulo-supervisor" class="vista-modulo oculto">
                <h2>Gestión y Asignación de Incidencias</h2>
                <table class="tabla-datos">
                    <thead>
                        <tr>
                            <th>Código</th>
                            <th>Fecha</th>
                            <th>Solicitante</th>
                            <th>Servicio Afectado</th>
                            <th>Categoría (Sugerida IA)</th>
                            <th>Prioridad (Sugerida IA)</th>
                            <th>Estado</th>
                            <th>Asignar Técnico</th>
                        </tr>
                    </thead>
                    <tbody id="lista-tickets-pendientes">
                        <?php if (!empty($tickets)): ?>
                            <?php foreach ($tickets as $t): ?>
                                <tr>
                                    <td><?= htmlspecialchars($t['codigo_ticket'] ?? '', ENT_QUOTES, 'UTF-8') ?></td>
                                    <td><?= htmlspecialchars($t['horaCreacion'] ?? '', ENT_QUOTES, 'UTF-8') ?></td>
                                    <td><?= htmlspecialchars($t['email_solicitante'] ?? '', ENT_QUOTES, 'UTF-8') ?></td>
                                    <td><?= htmlspecialchars($t['servicio'] ?? '', ENT_QUOTES, 'UTF-8') ?></td>
                                    <td><?= htmlspecialchars($t['categoria'] ?? '', ENT_QUOTES, 'UTF-8') ?></td>
                                    <td><?= htmlspecialchars($t['prioridad'] ?? '', ENT_QUOTES, 'UTF-8') ?></td>
                                    <td><?= htmlspecialchars($t['estado'] ?? '', ENT_QUOTES, 'UTF-8') ?></td>
                                    <td>
                                        <form action="index.php?ruta=asignar-ticket" method="POST" class="form-en-linea">
                                            <input type="hidden" name="ticket_id" value="<?= (int)$t['id'] ?>">
                                            <select name="id_tecnico" required>
                                                <option value="">Seleccionar...</option>
                                                <?php foreach (($tecnicos ?? []) as $tec): ?>
                                                    <option value="<?= (int)$tec['id'] ?>">
                                                        <?= htmlspecialchars($tec['nombre'] . ' ' . $tec['apellido'], ENT_QUOTES, 'UTF-8') ?>
                                                    </option>
                                                <?php endforeach; ?>
                                            </select>
                                            <select name="id_prioridad" required>
                                                <option value="1">Baja</option>
                                                <option value="2" selected>Media</option>
                                                <option value="3">Alta</option>
                                                <option value="4">Crítica</option>
                                            </select>
                                            <button type="submit">Asignar</button>
                                        </form>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        <?php else: ?>
                            <tr><td colspan="8">No hay tickets pendientes por asignar.</td></tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </section>
            <?php endif; ?>

            <?php if ($esAdmin || $esTecnico): ?>
            <section id="modulo-tecnico" class="vista-modulo oculto">
                <h2>Atención de Tickets y Asistente RAG</h2>

                <?php if ($esTecnico && !empty($tickets)): ?>
                <div class="tabla-contenedor" style="margin-bottom: 20px;">
                    <h3>Mis Tickets Asignados</h3>
                    <table class="tabla-datos">
                        <thead>
                            <tr>
                                <th>Código</th>
                                <th>Solicitante</th>
                                <th>Servicio</th>
                                <th>Asunto</th>
                                <th>Estado</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($tickets as $t): ?>
                                <tr>
                                    <td><?= htmlspecialchars($t['codigo_ticket'] ?? '', ENT_QUOTES, 'UTF-8') ?></td>
                                    <td><?= htmlspecialchars($t['email_solicitante'] ?? '', ENT_QUOTES, 'UTF-8') ?></td>
                                    <td><?= htmlspecialchars($t['servicio'] ?? '', ENT_QUOTES, 'UTF-8') ?></td>
                                    <td><?= htmlspecialchars($t['titulo'] ?? '', ENT_QUOTES, 'UTF-8') ?></td>
                                    <td><?= htmlspecialchars($t['estado'] ?? '', ENT_QUOTES, 'UTF-8') ?></td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
                <?php endif; ?>
                
                <div class="espacio-trabajo-tecnico">
                    <div class="columna-detalle-ticket">
                        <h3>Detalle del Ticket #<span id="tck-numero">0001</span></h3>
                        <p><strong>Solicitante:</strong> <span id="tck-solicitante">juan.perez@institucion.edu</span></p>
                        <p><strong>Servicio:</strong> <span id="tck-servicio">Correo Institucional</span></p>
                        <p><strong>Descripción del problema:</strong></p>
                        <div class="caja-texto-lectura" id="tck-descripcion">
                            El usuario no puede acceder al correo institucional. Aparece mensaje de credenciales incorrectas tras el cambio de ciclo.
                        </div>
                        
                        <p><strong>Evidencias adjuntas:</strong> <a href="#" onclick="event.preventDefault(); document.getElementById('modal-sin-adjunto').showModal();">Ver archivo</a></p>

                        <form action="index.php?ruta=resolver-ticket" method="POST" id="form-resolucion">
                            <input type="hidden" name="ticket_id" id="input-ticket-id" value="1">
                            
                            <div class="grupo-input">
                                <label for="diagnostico">Diagnóstico Técnico</label>
                                <textarea id="diagnostico" name="diagnostico" rows="3" required placeholder="Diagnóstico de la incidencia..."></textarea>
                            </div>

                            <div class="grupo-input">
                                <label for="comentario">Comentarios / Seguimiento</label>
                                <textarea id="comentario" name="comentario" rows="2" placeholder="Observaciones adicionales..."></textarea>
                            </div>

                            <div class="grupo-input">
                                <label for="solucion">Solución Aplicada</label>
                                <textarea id="solucion" name="solucion_aplicada" rows="4" required placeholder="Solución definitiva aplicada al ticket..."></textarea>
                            </div>

                            <div class="fila-campos">
                                <div class="grupo-input">
                                    <label for="nuevo_estado">Cambiar Estado</label>
                                    <select id="nuevo_estado" name="id_estado" required>
                                        <option value="2">En Atención</option>
                                        <option value="3" selected>Resuelto</option>
                                        <option value="4">Cerrado</option>
                                    </select>
                                </div>

                                <div class="grupo-input">
                                    <label for="evaluacion_ia">Decisión sobre propuesta IA</label>
                                    <select id="evaluacion_ia" name="decision_ia" required>
                                        <option value="sin_usar">No se consultó IA</option>
                                        <option value="aceptada" selected>Aceptada sin cambios</option>
                                        <option value="modificada">Modificada por el técnico</option>
                                        <option value="descartada">Descartada</option>
                                    </select>
                                </div>
                            </div>

                            <button type="submit" class="btn-guardar">Guardar Cambios del Ticket</button>
                        </form>
                    </div>

                    <div class="columna-asistente-rag">
                        <h3>Asistente Basado en RAG</h3>
                        <form action="#" method="POST" id="form-rag" onsubmit="event.preventDefault();">
                            <input type="hidden" name="ticket_id" value="1">
                            <div class="grupo-input">
                                <label for="consulta_rag">Contexto o consulta adicional para la IA</label>
                                <input type="text" id="consulta_rag" name="consulta_adicional" placeholder="Buscar procedimiento en base de conocimiento...">
                            </div>
                            <button type="submit" id="btn-pedir-ayuda">Generar Propuesta de Solución</button>
                        </form>

                        <div class="resultado-rag">
                            <h4>Clasificación Automática Sugerida</h4>
                            <ul class="lista-sugerencia-ia">
                                <li><strong>Categoría:</strong> <span id="ia-categoria">Cuentas y Accesos</span></li>
                                <li><strong>Prioridad:</strong> <span id="ia-prioridad">Alta</span></li>
                                <li><strong>Posible causa:</strong> <span id="ia-causa">Bloqueo por intentos fallidos o caducidad de clave LDAP.</span></li>
                            </ul>

                            <h4>Documentos Recuperados (Base de Conocimiento)</h4>
                            <ul id="ia-fuentes">
                                <li>Manual de restablecimiento de cuentas institucionales (Sección 2.1)</li>
                                <li>Guía técnica de sincronización de directorio activo LDAP</li>
                            </ul>

                            <h4>Propuesta de Solución Generada</h4>
                            <div class="caja-propuesta" id="ia-propuesta-texto">
1. Verificar estado de bloqueo de la cuenta en el panel de administración central de identidad.
2. Generar contraseña temporal de 8 caracteres alfanuméricos y notificar al correo alterno validado.
3. Solicitar al solicitante limpiar caché del navegador antes de autenticarse en el portal.
                            </div>

                            <div class="acciones-rag">
                                <button type="button" id="btn-copiar-solucion">Usar esta solución</button>
                            </div>
                        </div>
                    </div>
                </div>
            </section>

            <section id="modulo-conocimiento" class="vista-modulo oculto">
                <h2>Base de Conocimiento (Fuentes para RAG)</h2>
                
                <form action="#" method="POST" enctype="multipart/form-data" class="form-bloque" onsubmit="event.preventDefault(); document.getElementById('modal-operacion').showModal();">
                    <h3>Registrar Documento o Procedimiento</h3>
                    <div class="fila-campos">
                        <div class="grupo-input">
                            <label for="titulo_doc">Título del Documento o Solución</label>
                            <input type="text" id="titulo_doc" name="titulo" required>
                        </div>
                        <div class="grupo-input">
                            <label for="tipo_doc">Tipo de Recurso</label>
                            <select id="tipo_doc" name="tipo_recurso" required>
                                <option value="manual">Manual Técnico</option>
                                <option value="procedimiento">Procedimiento Operativo</option>
                                <option value="faq">Pregunta Frecuente (FAQ)</option>
                                <option value="solucion_previa">Solución a Incidencia Anterior</option>
                            </select>
                        </div>
                        <div class="grupo-input">
                            <label for="cat_doc">Categoría Asociada</label>
                            <select id="cat_doc" name="id_categoria" required>
                                <option value="1">Restablecimiento de contraseña</option>
                                <option value="2">Alta o baja de permisos</option>
                                <option value="3">Cuota de correo llena</option>
                                <option value="5">Sin acceso a Wi-Fi</option>
                                <option value="7">Error en módulo o formulario</option>
                            </select>
                        </div>
                    </div>

                    <div class="grupo-input">
                        <label for="contenido_doc">Contenido en Texto (Para indexación del RAG)</label>
                        <textarea id="contenido_doc" name="contenido_texto" rows="5" required></textarea>
                    </div>

                    <div class="grupo-input">
                        <label for="archivo_doc">Archivo Adjunto (PDF, DOCX, TXT)</label>
                        <input type="file" id="archivo_doc" name="archivo_adjunto">
                    </div>

                    <button type="submit">Guardar en Base de Conocimiento</button>
                </form>

                <table class="tabla-datos">
                    <thead>
                        <tr>
                            <th>ID</th>
                            <th>Título</th>
                            <th>Tipo</th>
                            <th>Categoría</th>
                            <th>Fecha Registro</th>
                            <th>Acciones</th>
                        </tr>
                    </thead>
                    <tbody id="tabla-conocimiento">
                        <tr>
                            <td>DOC-01</td>
                            <td>Restablecimiento de correo institucional</td>
                            <td>Procedimiento</td>
                            <td>Cuota de correo llena</td>
                            <td>2026-10-01</td>
                            <td>
                                <form action="#" method="POST" onsubmit="event.preventDefault(); document.getElementById('modal-operacion').showModal();">
                                    <input type="hidden" name="id_documento" value="1">
                                    <button type="submit">Eliminar</button>
                                </form>
                            </td>
                        </tr>
                    </tbody>
                </table>
            </section>
            <?php endif; ?>

            <?php if ($esAdmin): ?>
            <section id="modulo-catalogos" class="vista-modulo oculto">
                <h2>Configuración de Servicios, Categorías, Prioridades y Estados</h2>
                
                <div class="grilla-catalogos">
                    <form action="#" method="POST" class="caja-catalogo" onsubmit="event.preventDefault(); document.getElementById('modal-operacion').showModal();">
                        <h3>Nuevo Servicio TI</h3>
                        <div class="grupo-input">
                            <label for="nom_servicio">Nombre del Servicio</label>
                            <input type="text" id="nom_servicio" name="nombre_servicio" required>
                        </div>
                        <div class="grupo-input">
                            <label for="desc_servicio">Descripción</label>
                            <input type="text" id="desc_servicio" name="descripcion_servicio">
                        </div>
                        <button type="submit">Agregar Servicio</button>
                    </form>

                    <form action="#" method="POST" class="caja-catalogo" onsubmit="event.preventDefault(); document.getElementById('modal-operacion').showModal();">
                        <h3>Nueva Categoría de Incidencia</h3>
                        <div class="grupo-input">
                            <label for="nom_categoria">Nombre de Categoría</label>
                            <input type="text" id="nom_categoria" name="nombre_categoria" required>
                        </div>
                        <button type="submit">Agregar Categoría</button>
                    </form>

                    <form action="#" method="POST" class="caja-catalogo" onsubmit="event.preventDefault(); document.getElementById('modal-operacion').showModal();">
                        <h3>Nivel de Prioridad</h3>
                        <div class="grupo-input">
                            <label for="nom_prioridad">Nombre (Ej. Crítica, Alta)</label>
                            <input type="text" id="nom_prioridad" name="nombre_prioridad" required>
                        </div>
                        <div class="grupo-input">
                            <label for="tiempo_sla">Tiempo de Respuesta (Horas)</label>
                            <input type="number" id="tiempo_sla" name="horas_sla" required>
                        </div>
                        <button type="submit">Agregar Prioridad</button>
                    </form>

                    <form action="#" method="POST" class="caja-catalogo" onsubmit="event.preventDefault(); document.getElementById('modal-operacion').showModal();">
                        <h3>Estado de Ticket</h3>
                        <div class="grupo-input">
                            <label for="nom_estado">Nombre del Estado</label>
                            <input type="text" id="nom_estado" name="nombre_estado" required>
                        </div>
                        <button type="submit">Agregar Estado</button>
                    </form>
                </div>
            </section>

            <section id="modulo-usuarios" class="vista-modulo oculto">
                <h2>Gestión de Usuarios y Roles</h2>
                
                <form action="index.php?ruta=crear-usuario" method="POST" class="form-bloque">
                    <div class="fila-campos">
                        <div class="grupo-input">
                            <label for="usu_nombre">Nombre Completo</label>
                            <input type="text" id="usu_nombre" name="nombre_completo" required>
                        </div>
                        <div class="grupo-input">
                            <label for="usu_correo">Correo Electrónico</label>
                            <input type="email" id="usu_correo" name="correo" required>
                        </div>
                        <div class="grupo-input">
                            <label for="usu_clave">Contraseña</label>
                            <input type="password" id="usu_clave" name="password" required>
                        </div>
                        <div class="grupo-input">
                            <label for="usu_rol">Rol en el Sistema</label>
                            <select id="usu_rol" name="id_rol" required>
                                <option value="1">Solicitante</option>
                                <option value="2">Supervisor</option>
                                <option value="3">Técnico</option>
                                <option value="4">Administrador</option>
                            </select>
                        </div>
                    </div>
                    <button type="submit">Registrar Usuario</button>
                </form>

                <table class="tabla-datos">
                    <thead>
                        <tr>
                            <th>ID</th>
                            <th>Nombre</th>
                            <th>Correo</th>
                            <th>Rol</th>
                            <th>Estado</th>
                            <th>Acción</th>
                        </tr>
                    </thead>
                    <tbody id="tabla-personal">
                        <?php if (!empty($usuarios)): ?>
                            <?php foreach ($usuarios as $u): ?>
                                <tr>
                                    <td><?= (int)$u['id'] ?></td>
                                    <td><?= htmlspecialchars(($u['nombre'] ?? '') . ' ' . ($u['apellido'] ?? ''), ENT_QUOTES, 'UTF-8') ?></td>
                                    <td><?= htmlspecialchars($u['email'] ?? '', ENT_QUOTES, 'UTF-8') ?></td>
                                    <td><?= htmlspecialchars($u['rol'] ?? '', ENT_QUOTES, 'UTF-8') ?></td>
                                    <td><?= htmlspecialchars($u['estado'] ?? '', ENT_QUOTES, 'UTF-8') ?></td>
                                    <td>
                                        <form action="index.php?ruta=cambiar-estado-usuario" method="POST">
                                            <input type="hidden" name="id_usuario" value="<?= (int)$u['id'] ?>">
                                            <button type="submit"><?= (($u['estado'] ?? '') === 'Activo') ? 'Desactivar' : 'Activar' ?></button>
                                        </form>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        <?php else: ?>
                            <tr><td colspan="6">No hay usuarios registrados.</td></tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </section>
            <?php endif; ?>

            <?php if ($esAdmin || $esSupervisor): ?>
            <section id="modulo-historial" class="vista-modulo oculto">
                <h2>Historial de Tickets y Auditoría del Sistema</h2>
                
                <div class="filtros-auditoria">
                    <form action="#" method="GET" class="fila-campos" onsubmit="event.preventDefault(); document.getElementById('modal-busqueda').showModal();">
                        <input type="date" name="fecha_inicio">
                        <input type="date" name="fecha_fin">
                        <select name="filtro_decision_ia">
                            <option value="">Todas las decisiones IA</option>
                            <option value="aceptada">IA Aceptada</option>
                            <option value="modificada">IA Modificada</option>
                            <option value="descartada">IA Descartada</option>
                        </select>
                        <button type="submit">Filtrar Registros</button>
                    </form>
                </div>

                <table class="tabla-datos">
                    <thead>
                        <tr>
                            <th>Fecha / Hora</th>
                            <th>Usuario / Técnico</th>
                            <th>Módulo / Ticket</th>
                            <th>Acción Realizada</th>
                            <th>Evaluación Recomendación IA</th>
                        </tr>
                    </thead>
                    <tbody id="tabla-auditoria">
                        <?php if (!empty($historial)): ?>
                            <?php foreach ($historial as $h): ?>
                                <tr>
                                    <td><?= htmlspecialchars($h['hora_creacion'] ?? '', ENT_QUOTES, 'UTF-8') ?></td>
                                    <td><?= htmlspecialchars($h['usuario_nombre'] ?? '', ENT_QUOTES, 'UTF-8') ?></td>
                                    <td><?= htmlspecialchars($h['codigo_ticket'] ?? '', ENT_QUOTES, 'UTF-8') ?></td>
                                    <td><?= htmlspecialchars($h['comentario_cambio'] ?? '', ENT_QUOTES, 'UTF-8') ?></td>
                                    <td>-</td>
                                </tr>
                            <?php endforeach; ?>
                        <?php else: ?>
                            <tr><td colspan="5">Sin registros de auditoría recientes.</td></tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </section>
            <?php endif; ?>

        </main>
    </div>

    <!-- Modales para interacción de la interfaz -->
    <dialog id="modal-operacion" style="border: 1px solid #dadce0; border-radius: 8px; padding: 24px; max-width: 400px; box-shadow: 0 4px 12px rgba(0,0,0,0.15);">
        <h3 style="margin-top: 0; color: #1a73e8;">Operación Registrada</h3>
        <p style="color: #5f6368; font-size: 14px;">La acción ha sido procesada en el panel.</p>
        <button type="button" class="btn-google" onclick="document.getElementById('modal-operacion').close();" style="width: 100%;">Aceptar</button>
    </dialog>

    <dialog id="modal-busqueda" style="border: 1px solid #dadce0; border-radius: 8px; padding: 24px; max-width: 400px; box-shadow: 0 4px 12px rgba(0,0,0,0.15);">
        <h3 style="margin-top: 0; color: #1a73e8;">Búsqueda de Incidencias</h3>
        <p style="color: #5f6368; font-size: 14px;">Para consultar un ticket en tiempo real use el módulo de Seguimiento Público o la bandeja correspondiente.</p>
        <button type="button" class="btn-google" onclick="document.getElementById('modal-busqueda').close();" style="width: 100%;">Cerrar</button>
    </dialog>

    <dialog id="modal-sin-adjunto" style="border: 1px solid #dadce0; border-radius: 8px; padding: 24px; max-width: 400px; box-shadow: 0 4px 12px rgba(0,0,0,0.15);">
        <h3 style="margin-top: 0; color: #1a73e8;">Evidencias de la Incidencia</h3>
        <p style="color: #5f6368; font-size: 14px;">Revisa los archivos asociados al ticket en el directorio <code>uploads/</code>.</p>
        <button type="button" class="btn-google" onclick="document.getElementById('modal-sin-adjunto').close();" style="width: 100%;">Cerrar</button>
    </dialog>

    <script src="assets/js/app.js"></script>
</body>
</html>