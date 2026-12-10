<?php
// panel.php - Panel de gestión operativa por roles (Arquitectura Cliente-Servidor)
require_once __DIR__ . '/includes/seguridad.php';
require_once __DIR__ . '/includes/toto_error.php';
registrarManejadoresGlobales();
iniciarSesionSegura();
exigirSesion('Tu sesión expiró o debes iniciar sesión para acceder al panel.');
require_once __DIR__ . '/config/conexion.php';

$idUsuario     = (int)$_SESSION['usuario_id'];
$rolesCtx      = obtenerRolesSesion();
$rolId         = $rolesCtx['rol_id'];
$rolNombre     = $rolesCtx['rol_nombre'];
$rolNorm       = $rolesCtx['rol_norm'];
$esAdmin       = $rolesCtx['es_admin'];
$esSupervisor  = $rolesCtx['es_supervisor'];
$esTecnico     = $rolesCtx['es_tecnico'];
$esSolicitante = $rolesCtx['es_solicitante'];

$panelExito = $_SESSION['panel_exito'] ?? null;
unset($_SESSION['panel_exito']);
$flashError = consumirFlashError();

$tickets     = [];
$tecnicos    = [];
$usuarios    = [];
$historial   = [];
$roles       = [];
$servicios   = [];
$categorias  = [];
$prioridades = [];
$estados     = [];

$pdo = obtenerConexion();

// Catálogos dinámicos desde MySQL cargados únicamente para los roles que los utilizan
if ($esAdmin || $esSupervisor) {
    $servicios   = $pdo->query("SELECT id, nombre, descripcion, estado FROM Servicios ORDER BY id ASC")->fetchAll(PDO::FETCH_ASSOC);
    $categorias  = $pdo->query(
        "SELECT c.id, c.id_servicios, c.nombre, c.descripcion, s.nombre AS servicio_nombre
         FROM Categorias c
         INNER JOIN Servicios s ON c.id_servicios = s.id
         ORDER BY c.id ASC"
    )->fetchAll(PDO::FETCH_ASSOC);
    $prioridades = $pdo->query("SELECT id, nivel, tiempoResolucionHoras, color FROM Prioridades ORDER BY id ASC")->fetchAll(PDO::FETCH_ASSOC);
    $estados     = $pdo->query("SELECT id, nombre FROM Estados ORDER BY id ASC")->fetchAll(PDO::FETCH_ASSOC);
} elseif ($esTecnico) {
    $estados     = $pdo->query("SELECT id, nombre FROM Estados ORDER BY id ASC")->fetchAll(PDO::FETCH_ASSOC);
}

if ($esAdmin || $esSupervisor) {
    $tickets = $pdo->query(
        "SELECT t.id, t.codigo_ticket, t.titulo, t.descripcion, t.horaCreacion,
                t.id_estado, t.id_prioridad, t.id_tecnico_asignado,
                u.email AS email_solicitante, s.nombre AS servicio,
                c.nombre AS categoria, p.nivel AS prioridad, p.color AS prioridad_color,
                p.tiempoResolucionHoras AS sla_horas, e.nombre AS estado,
                CONCAT(tec.nombre, ' ', tec.apellido) AS tecnico_nombre,
                ds.diagnostico_tecnico, ds.solucionAplicada AS solucion_aplicada
         FROM Tickets t
         INNER JOIN Usuarios u ON t.id_Solicitante = u.id
         INNER JOIN Servicios s ON t.id_servicio = s.id
         INNER JOIN Categorias c ON t.id_categoria = c.id
         INNER JOIN Prioridades p ON t.id_prioridad = p.id
         INNER JOIN Estados e ON t.id_estado = e.id
         LEFT JOIN Usuarios tec ON t.id_tecnico_asignado = tec.id
         LEFT JOIN DiagnosticoSoluciones ds ON ds.id_ticket = t.id
         ORDER BY t.horaCreacion DESC"
    )->fetchAll(PDO::FETCH_ASSOC);

    $tecnicos = $pdo->query(
        "SELECT u.id, u.nombre, u.apellido, u.email
         FROM Usuarios u
         LEFT JOIN Roles r ON u.id_Rol = r.id
         WHERE u.estado = 'Activo'
           AND (u.id_Rol = 3 OR LOWER(TRIM(r.nombre)) IN ('tecnico', 'técnico', 'tecnico ti', 'técnico ti'))
         ORDER BY u.nombre ASC, u.apellido ASC"
    )->fetchAll(PDO::FETCH_ASSOC);

    $stmtHist = $pdo->prepare(
        "SELECT h.hora_creacion, h.comentario_cambio, t.codigo_ticket,
                CONCAT(u.nombre, ' ', u.apellido) AS usuario_nombre,
                ea.nombre AS estado_anterior, en.nombre AS estado_nuevo
         FROM HistorialEstados h
         INNER JOIN Tickets t ON h.id_ticket = t.id
         INNER JOIN Usuarios u ON h.id_usuario_accion = u.id
         INNER JOIN Estados ea ON h.id_estado_anterior = ea.id
         INNER JOIN Estados en ON h.id_estado_nuevo = en.id
         ORDER BY h.hora_creacion DESC
         LIMIT :limite"
    );
    $stmtHist->bindValue(':limite', 50, PDO::PARAM_INT);
    $stmtHist->execute();
    $historial = $stmtHist->fetchAll(PDO::FETCH_ASSOC);

    if ($esAdmin) {
        $usuarios = $pdo->query(
            "SELECT u.id, u.id_Rol, u.nombre, u.apellido, u.email, u.telefono, u.estado,
                    COALESCE(r.nombre, 'Sin rol') AS rol
             FROM Usuarios u
             LEFT JOIN Roles r ON u.id_Rol = r.id
             ORDER BY u.id ASC"
        )->fetchAll(PDO::FETCH_ASSOC);
        $roles = $pdo->query("SELECT id, nombre, descripcion FROM Roles ORDER BY id ASC")->fetchAll(PDO::FETCH_ASSOC);
    }
} elseif ($esTecnico) {
    $stmtTec = $pdo->prepare(
        "SELECT t.id, t.codigo_ticket, t.titulo, t.descripcion, t.horaCreacion,
                t.id_estado, t.id_prioridad, t.id_tecnico_asignado,
                u.email AS email_solicitante, s.nombre AS servicio,
                c.nombre AS categoria, p.nivel AS prioridad, p.color AS prioridad_color,
                p.tiempoResolucionHoras AS sla_horas, e.nombre AS estado,
                ds.diagnostico_tecnico, ds.solucionAplicada AS solucion_aplicada
         FROM Tickets t
         INNER JOIN Usuarios u ON t.id_Solicitante = u.id
         INNER JOIN Servicios s ON t.id_servicio = s.id
         INNER JOIN Categorias c ON t.id_categoria = c.id
         INNER JOIN Prioridades p ON t.id_prioridad = p.id
         INNER JOIN Estados e ON t.id_estado = e.id
         LEFT JOIN DiagnosticoSoluciones ds ON ds.id_ticket = t.id
         WHERE t.id_tecnico_asignado = :id_tecnico
         ORDER BY t.horaCreacion DESC"
    );
    $stmtTec->execute([':id_tecnico' => $idUsuario]);
    $tickets = $stmtTec->fetchAll(PDO::FETCH_ASSOC);
} else {
    $stmtSol = $pdo->prepare(
        "SELECT t.id, t.codigo_ticket, t.titulo, t.horaCreacion, t.id_estado,
                s.nombre AS servicio, c.nombre AS categoria, e.nombre AS estado
         FROM Tickets t
         INNER JOIN Servicios s ON t.id_servicio = s.id
         INNER JOIN Categorias c ON t.id_categoria = c.id
         INNER JOIN Estados e ON t.id_estado = e.id
         WHERE t.id_Solicitante = :id_solicitante
         ORDER BY t.horaCreacion DESC"
    );
    $stmtSol->execute([':id_solicitante' => $idUsuario]);
    $tickets = $stmtSol->fetchAll(PDO::FETCH_ASSOC);
}

// Adjuntar evidencias en lote sin consultas N+1
if (!empty($tickets)) {
    $idsTickets = array_values(array_unique(array_filter(array_map('intval', array_column($tickets, 'id')), static fn($v) => $v > 0)));
    $evidenciasMapa = [];
    if (!empty($idsTickets)) {
        $placeholders = implode(',', array_fill(0, count($idsTickets), '?'));
        $stmtEv = $pdo->prepare(
            "SELECT id, id_ticket, ruta_archivo, tipo_archivo, peso_kb
             FROM EvidenciasTickets
             WHERE id_ticket IN ({$placeholders})
             ORDER BY id ASC"
        );
        $stmtEv->execute($idsTickets);
        foreach ($stmtEv->fetchAll(PDO::FETCH_ASSOC) as $ev) {
            $evidenciasMapa[(int)$ev['id_ticket']][] = $ev;
        }
    }
    foreach ($tickets as &$t) {
        $t['evidencias'] = $evidenciasMapa[(int)($t['id'] ?? 0)] ?? [];
    }
    unset($t);
}

// Calcular métricas reales de tickets
$abiertos        = 0;
$enProceso       = 0;
$resueltos       = 0;
$sinAsignarCount = 0;
$conteoPrioridad = [];
foreach ($tickets as $t) {
    $est = strtolower(trim((string)($t['estado'] ?? '')));
    if (in_array($est, ['registrado', 'abierto', 'pendiente'], true)) {
        $abiertos++;
    } elseif (in_array($est, ['en atencion', 'en atención', 'en proceso'], true)) {
        $enProceso++;
    } elseif (in_array($est, ['resuelto', 'cerrado'], true)) {
        $resueltos++;
    }
    if (empty($t['id_tecnico_asignado']) && !in_array($est, ['resuelto', 'cerrado'], true)) {
        $sinAsignarCount++;
    }
    $prioNom = trim((string)($t['prioridad'] ?? ''));
    if ($prioNom !== '') {
        $conteoPrioridad[$prioNom] = ($conteoPrioridad[$prioNom] ?? 0) + 1;
    }
}
$totalTickets = $abiertos + $enProceso + $resueltos;
$pctAbiertos  = $totalTickets > 0 ? round(($abiertos / $totalTickets) * 100) : 0;
$pctProceso   = $totalTickets > 0 ? round(($enProceso / $totalTickets) * 100) : 0;
$pctResueltos = $totalTickets > 0 ? max(0, 100 - $pctAbiertos - $pctProceso) : 0;
$tasaResolucion = $totalTickets > 0 ? round(($resueltos / $totalTickets) * 100) : 0;
$usuariosActivosCount = count(array_filter($usuarios, static fn($u) => ($u['estado'] ?? '') === 'Activo'));

$clasePrioridadBadge = static function (string $prioridad): string {
    $norm = mb_strtolower(trim($prioridad));
    if (str_contains($norm, 'crít') || str_contains($norm, 'crit') || str_contains($norm, 'alta')) {
        return 'badge-prio--alta';
    }
    if (str_contains($norm, 'media')) {
        return 'badge-prio--media';
    }
    return 'badge-prio--baja';
};

$nombreUsuario = trim((string)($_SESSION['usuario_nombre'] ?? 'Usuario Conectado'));
$partesNombre  = preg_split('/\s+/', $nombreUsuario) ?: ['U'];
$primerNombre  = $partesNombre[0] ?? 'Usuario';
$iniciales     = '';
foreach (array_slice($partesNombre, 0, 2) as $parte) {
    $iniciales .= mb_strtoupper(mb_substr($parte, 0, 1));
}
if ($iniciales === '') {
    $iniciales = 'US';
}

$moduloTicketsPrincipal = $esSolicitante
    ? 'modulo-mis-tickets'
    : (($esAdmin || $esSupervisor) ? 'modulo-supervisor' : 'modulo-tecnico');

$claseEstadoBadge = static function (string $estado): string {
    $norm = mb_strtolower(trim($estado));
    if (in_array($norm, ['registrado', 'abierto', 'pendiente'], true)) {
        return 'badge-estado--abierto';
    }
    if (in_array($norm, ['en atencion', 'en atención', 'en proceso'], true)) {
        return 'badge-estado--proceso';
    }
    return 'badge-estado--resuelto';
};

$renderFiltroTabla = static function (string $tbodyId, string $placeholder): void {
    ?>
    <div class="barra-filtros-tabla" data-tabla-filtro="<?= e($tbodyId) ?>">
        <div class="chips-filtro" role="group" aria-label="Filtrar por estado">
            <button type="button" class="chip-filtro activo" data-estado="todos">Todos</button>
            <button type="button" class="chip-filtro" data-estado="abierto">Abiertos</button>
            <button type="button" class="chip-filtro" data-estado="proceso">En Proceso</button>
            <button type="button" class="chip-filtro" data-estado="resuelto">Resueltos</button>
        </div>
        <div class="buscador-tabla-wrap">
            <input type="search" class="input-filtro-tabla" placeholder="<?= e($placeholder) ?>">
            <span class="contador-filas">0 de 0</span>
        </div>
    </div>
    <p class="tabla-scroll-hint" aria-hidden="true">← Desliza la tabla para ver más columnas →</p>
    <?php
};

$renderPrincipal = static function (array $cfg) use (
    $abiertos,
    $enProceso,
    $resueltos,
    $totalTickets,
    $pctAbiertos,
    $pctProceso,
    $pctResueltos,
    $tasaResolucion,
    $sinAsignarCount,
    $conteoPrioridad,
    $tickets,
    $tecnicos,
    $servicios,
    $usuariosActivosCount,
    $esAdmin,
    $esSupervisor,
    $esTecnico,
    $primerNombre,
    $moduloTicketsPrincipal,
    $claseEstadoBadge,
    $clasePrioridadBadge
): void {
    $recientes = array_slice($tickets ?? [], 0, 4);
    ?>
    <section id="modulo-principal" class="vista-modulo">
        <div class="modulo-header-centrado">
            <h2><span id="saludo-dinamico">Bienvenido</span>, <?= e($primerNombre) ?></h2>
            <p class="modulo-subtitulo"><?= e($cfg['subtitulo']) ?></p>
        </div>

        <div class="tarjetas-metricas" data-sortable-group="metricas">
            <div class="tarjeta tarjeta--abiertos tarjeta-interactiva" role="button" tabindex="0"
                 draggable="true" data-card-key="abiertos" title="Clic para ver o arrastra para mover"
                 data-goto-module="<?= e($moduloTicketsPrincipal) ?>"
                 data-filter-estado="abierto">
                <span class="drag-grip" aria-hidden="true">⋮⋮</span>
                <span class="tarjeta-icono" aria-hidden="true">
                    <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                        <circle cx="12" cy="12" r="10"></circle>
                        <polyline points="12 6 12 12 16 14"></polyline>
                    </svg>
                </span>
                <h3><?= e($cfg['label_abiertos']) ?></h3>
                <p class="cifra" <?= !empty($cfg['ids_admin']) ? 'id="total-abiertos"' : '' ?> data-count="<?= $abiertos ?>"><?= $abiertos ?></p>
                <span class="tarjeta-meta"><?= $pctAbiertos ?>% · Ver lista →</span>
            </div>

            <div class="tarjeta tarjeta--proceso tarjeta-interactiva" role="button" tabindex="0"
                 draggable="true" data-card-key="proceso" title="Clic para ver o arrastra para mover"
                 data-goto-module="<?= e($moduloTicketsPrincipal) ?>"
                 data-filter-estado="proceso">
                <span class="drag-grip" aria-hidden="true">⋮⋮</span>
                <span class="tarjeta-icono" aria-hidden="true">
                    <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                        <path d="M12 2v4M12 18v4M4.93 4.93l2.83 2.83M16.24 16.24l2.83 2.83M2 12h4M18 12h4M4.93 19.07l2.83-2.83M16.24 7.76l2.83-2.83"></path>
                    </svg>
                </span>
                <h3><?= e($cfg['label_proceso']) ?></h3>
                <p class="cifra" <?= !empty($cfg['ids_admin']) ? 'id="total-proceso"' : '' ?> data-count="<?= $enProceso ?>"><?= $enProceso ?></p>
                <span class="tarjeta-meta"><?= $pctProceso ?>% · Ver lista →</span>
            </div>

            <div class="tarjeta tarjeta--resueltos tarjeta-interactiva" role="button" tabindex="0"
                 draggable="true" data-card-key="resueltos" title="Clic para ver o arrastra para mover"
                 data-goto-module="<?= e($moduloTicketsPrincipal) ?>"
                 data-filter-estado="resuelto">
                <span class="drag-grip" aria-hidden="true">⋮⋮</span>
                <span class="tarjeta-icono" aria-hidden="true">
                    <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                        <path d="M22 11.08V12a10 10 0 1 1-5.93-9.14"></path>
                        <polyline points="22 4 12 14.01 9 11.01"></polyline>
                    </svg>
                </span>
                <h3><?= e($cfg['label_resueltos']) ?></h3>
                <p class="cifra" <?= !empty($cfg['ids_admin']) ? 'id="total-resueltos"' : '' ?> data-count="<?= $resueltos ?>"><?= $resueltos ?></p>
                <span class="tarjeta-meta"><?= $pctResueltos ?>% · Ver lista →</span>
            </div>

            <?php if (!empty($cfg['incluir_ia'])): ?>
            <div class="tarjeta tarjeta--ia tarjeta-interactiva" role="button" tabindex="0"
                 draggable="true" data-card-key="ia" title="Módulo de Asistente IA en construcción"
                 data-goto-module="modulo-tecnico">
                <span class="drag-grip" aria-hidden="true">⋮⋮</span>
                <span class="tarjeta-icono" aria-hidden="true">
                    <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                        <path d="m12 3-1.9 5.8a2 2 0 0 1-1.3 1.3L3 12l5.8 1.9a2 2 0 0 1 1.3 1.3L12 21l1.9-5.8a2 2 0 0 1 1.3-1.3L21 12l-5.8-1.9a2 2 0 0 1-1.3-1.3L12 3Z"></path>
                    </svg>
                </span>
                <h3>Asistente IA</h3>
                <p class="cifra" id="metrica-ia" style="font-size: 1.05rem;">En construcción</p>
                <span class="tarjeta-meta">Próximamente · Siguiente fase</span>
            </div>
            <?php endif; ?>
        </div>

        <div class="principal-dashboard-grid">
            <div class="principal-resumen-card">
                <div class="principal-resumen-top">
                    <div>
                        <h3>Actividad Reciente (<?= $totalTickets ?> total)</h3>
                        <p class="resumen-subtitulo">Distribución en vivo y últimos tickets registrados</p>
                    </div>
                    <button type="button" class="btn-secundario" data-goto-module="<?= e($moduloTicketsPrincipal) ?>">
                        <?= e($cfg['cta_texto']) ?> →
                    </button>
                </div>

                <div class="barra-distribucion" aria-label="Proporción de tickets por estado">
                    <?php if ($totalTickets > 0): ?>
                        <div class="barra-seg barra-seg--abiertos" style="width: <?= $pctAbiertos ?>%;" title="Abiertos: <?= $pctAbiertos ?>%"></div>
                        <div class="barra-seg barra-seg--proceso" style="width: <?= $pctProceso ?>%;" title="En Proceso: <?= $pctProceso ?>%"></div>
                        <div class="barra-seg barra-seg--resueltos" style="width: <?= $pctResueltos ?>%;" title="Resueltos: <?= $pctResueltos ?>%"></div>
                    <?php else: ?>
                        <div class="barra-seg barra-seg--proceso" style="width: 100%; opacity: 0.2;"></div>
                    <?php endif; ?>
                </div>

                <div class="leyenda-distribucion">
                    <span><i class="dot-leyenda dot-abiertos"></i>Abiertos: <strong><?= $abiertos ?></strong> (<?= $pctAbiertos ?>%)</span>
                    <span><i class="dot-leyenda dot-proceso"></i>En Proceso: <strong><?= $enProceso ?></strong> (<?= $pctProceso ?>%)</span>
                    <span><i class="dot-leyenda dot-resueltos"></i>Resueltos: <strong><?= $resueltos ?></strong> (<?= $pctResueltos ?>%)</span>
                </div>

                <?php if (!empty($recientes)): ?>
                    <div class="lista-recientes">
                        <?php foreach ($recientes as $t): ?>
                            <?php
                                $estadoTxt = (string)($t['estado'] ?? 'Registrado');
                                $prioTxt = (string)($t['prioridad'] ?? '');
                            ?>
                            <div class="item-reciente" role="button" tabindex="0"
                                 data-goto-module="<?= e($moduloTicketsPrincipal) ?>">
                                <div class="item-reciente-info">
                                    <div class="item-reciente-top-row">
                                        <span class="item-reciente-codigo"><?= e($t['codigo_ticket'] ?? '') ?></span>
                                        <?php if ($prioTxt !== ''): ?>
                                            <span class="badge-prio <?= $clasePrioridadBadge($prioTxt) ?>"><?= e($prioTxt) ?></span>
                                        <?php endif; ?>
                                    </div>
                                    <span class="item-reciente-titulo"><?= e($t['titulo'] ?? ($t['servicio'] ?? 'Incidencia')) ?></span>
                                    <span class="item-reciente-sub"><?= e($t['servicio'] ?? '') ?> · <?= e($t['horaCreacion'] ?? '') ?></span>
                                </div>
                                <span class="badge-estado <?= $claseEstadoBadge($estadoTxt) ?>">
                                    <?= e($estadoTxt) ?>
                                </span>
                            </div>
                        <?php endforeach; ?>
                    </div>
                <?php else: ?>
                    <div class="estado-vacio-recientes">
                        <img src="<?= htmlspecialchars(asset_url('assets/img/robot-cuerpo-completo.png'), ENT_QUOTES, 'UTF-8') ?>" alt="TOTO esperando tickets" class="empty-mascot">
                        No hay tickets registrados todavía para mostrar actividad reciente.
                    </div>
                <?php endif; ?>
            </div>

            <aside class="principal-panel-lateral">
                <div class="panel-lateral-card">
                    <h3>Estado Operativo</h3>
                    <div class="mini-kpi-grid">
                        <div class="mini-kpi-item">
                            <span class="mini-kpi-label">Tasa de resolución</span>
                            <strong class="mini-kpi-val"><?= $tasaResolucion ?>%</strong>
                        </div>
                        <?php if ($esAdmin || $esSupervisor): ?>
                            <div class="mini-kpi-item">
                                <span class="mini-kpi-label">Sin asignar</span>
                                <strong class="mini-kpi-val"><?= $sinAsignarCount ?></strong>
                            </div>
                            <div class="mini-kpi-item">
                                <span class="mini-kpi-label">Técnicos activos</span>
                                <strong class="mini-kpi-val"><?= count($tecnicos) ?></strong>
                            </div>
                            <div class="mini-kpi-item">
                                <span class="mini-kpi-label"><?= $esAdmin ? 'Usuarios activos' : 'Servicios TI' ?></span>
                                <strong class="mini-kpi-val"><?= $esAdmin ? $usuariosActivosCount : count($servicios) ?></strong>
                            </div>
                        <?php else: ?>
                            <div class="mini-kpi-item">
                                <span class="mini-kpi-label">Total asignados</span>
                                <strong class="mini-kpi-val"><?= $totalTickets ?></strong>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>

                <?php if (!empty($conteoPrioridad)): ?>
                    <div class="panel-lateral-card">
                        <h3>Tickets por Prioridad</h3>
                        <div class="prio-barras-lista">
                            <?php foreach ($conteoPrioridad as $pNombre => $pCant): ?>
                                <?php $pPct = $totalTickets > 0 ? round(($pCant / $totalTickets) * 100) : 0; ?>
                                <div class="prio-barra-item">
                                    <div class="prio-barra-head">
                                        <span class="badge-prio <?= $clasePrioridadBadge((string)$pNombre) ?>"><?= e((string)$pNombre) ?></span>
                                        <span class="prio-barra-num"><?= (int)$pCant ?> (<?= $pPct ?>%)</span>
                                    </div>
                                    <div class="prio-barra-track">
                                        <div class="prio-barra-fill <?= $clasePrioridadBadge((string)$pNombre) ?>" style="width: <?= $pPct ?>%;"></div>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    </div>
                <?php endif; ?>

                <div class="panel-lateral-card">
                    <h3>Accesos Rápidos</h3>
                    <div class="accesos-rapidos-grid">
                        <?php if ($esAdmin): ?>
                            <button type="button" class="btn-acceso-rapido" data-goto-module="modulo-supervisor">Asignar Tickets</button>
                            <button type="button" class="btn-acceso-rapido" data-goto-module="modulo-tecnico">Atender Casos</button>
                            <button type="button" class="btn-acceso-rapido" data-goto-module="modulo-usuarios">Usuarios y Roles</button>
                            <button type="button" class="btn-acceso-rapido" data-goto-module="modulo-catalogos">Catálogos TI</button>
                        <?php elseif ($esTecnico): ?>
                            <button type="button" class="btn-acceso-rapido" data-goto-module="modulo-tecnico" data-filter-estado="abierto">Pendientes</button>
                            <button type="button" class="btn-acceso-rapido" data-goto-module="modulo-tecnico" data-filter-estado="proceso">En Atención</button>
                            <button type="button" class="btn-acceso-rapido" data-goto-module="modulo-conocimiento">Base Conocimiento</button>
                            <a href="seguimiento.php" class="btn-acceso-rapido">Seguimiento Público</a>
                        <?php elseif ($esSupervisor): ?>
                            <button type="button" class="btn-acceso-rapido" data-goto-module="modulo-supervisor">Bandeja Global</button>
                            <button type="button" class="btn-acceso-rapido" data-goto-module="modulo-historial">Historial Estados</button>
                        <?php else: ?>
                            <a href="ticket.php" class="btn-acceso-rapido">Nuevo Ticket</a>
                            <a href="seguimiento.php" class="btn-acceso-rapido">Consultar Ticket</a>
                        <?php endif; ?>
                    </div>
                </div>
            </aside>
        </div>

        <div class="principal-footer-links">
            <a href="ticket.php" class="btn-secundario">Registrar Ticket</a>
            <a href="seguimiento.php" class="btn-secundario">Seguimiento Público</a>
        </div>
    </section>
    <?php
};
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="<?= e(obtenerTokenCsrf()) ?>">
    <title>Panel de Gestión - HelpDesk</title>
    <link rel="icon" type="image/png" href="<?= htmlspecialchars(asset_url('assets/img/LogoHelpDesk.png'), ENT_QUOTES, 'UTF-8') ?>">

    <script>
        (function() {
            const saved = localStorage.getItem('helpdesk-theme');
            const theme = saved || (window.matchMedia('(prefers-color-scheme: dark)').matches ? 'dark' : 'light');
            document.documentElement.setAttribute('data-theme', theme);
        })();
    </script>

    <link rel="stylesheet" href="<?= htmlspecialchars(asset_url('assets/css/theme.css'), ENT_QUOTES, 'UTF-8') ?>">
    <link rel="stylesheet" href="<?= htmlspecialchars(asset_url('assets/css/panel.css'), ENT_QUOTES, 'UTF-8') ?>">
    <link rel="stylesheet" href="<?= htmlspecialchars(asset_url('assets/css/toto-errores.css'), ENT_QUOTES, 'UTF-8') ?>">
    <style>
        .badge-en-construccion {
            display: inline-flex;
            align-items: center;
            gap: 6px;
            padding: 4px 11px;
            border-radius: 999px;
            font-size: 0.74rem;
            font-weight: 700;
            letter-spacing: 0.03em;
            text-transform: uppercase;
            background: rgba(245, 158, 11, 0.14);
            color: var(--accent-warning);
            border: 1px solid rgba(245, 158, 11, 0.34);
        }
        .caja-en-construccion {
            padding: 18px 16px;
            border-radius: 14px;
            border: 1px dashed var(--border-hover);
            background: var(--gradient-soft);
            margin-bottom: 16px;
        }
        .caja-en-construccion h4 {
            margin: 8px 0 6px;
            font-size: 1rem;
            color: var(--text-primary);
        }
        .caja-en-construccion p {
            margin: 0;
            font-size: 0.9rem;
            line-height: 1.55;
            color: var(--text-secondary);
        }
        .controles-ia-bloqueados {
            opacity: 0.58;
            pointer-events: none;
            user-select: none;
        }
        .modulo-construccion-card {
            max-width: 680px;
            margin: 12px auto 0;
            padding: 36px 28px;
            border-radius: 20px;
            border: 1px dashed var(--border-hover);
            background: var(--bg-card);
            text-align: center;
        }
        .modulo-construccion-card img {
            width: 92px;
            height: auto;
            margin: 0 auto 14px;
            display: block;
        }
        .modulo-construccion-card h3 {
            margin: 12px 0 8px;
            color: var(--text-primary);
        }
        .modulo-construccion-card p {
            margin: 0 auto;
            max-width: 520px;
            color: var(--text-secondary);
            line-height: 1.6;
        }
    </style>
</head>
<body class="erp-layout"
      data-rol="<?= e($rolNorm) ?>"
      data-modulo-tickets="<?= e($moduloTicketsPrincipal) ?>">

    <div class="sidebar-backdrop" id="sidebar-backdrop" aria-hidden="true"></div>

    <aside class="barra-lateral barra-rail" id="barra-lateral">
        <div class="logo-erp">
            <a href="index.php" class="logo-erp-link" title="HelpDesk RAG - Ir al inicio">
                <img src="<?= htmlspecialchars(asset_url('assets/img/LogoHelpDesk.png'), ENT_QUOTES, 'UTF-8') ?>" alt="HelpDesk RAG" class="logo-rail-icon">
                <span class="logo-rail-brand">
                    <strong class="logo-rail-title">HelpDesk <span>RAG</span></strong>
                    <span class="rol-badge" id="rol-actual"><?= e($rolNombre) ?></span>
                </span>
            </a>
        </div>

        <nav class="menu-navegacion" aria-label="Menú del panel">
            <ul>
                <li class="nav-section-label">General</li>
                <li>
                    <a href="#modulo-principal" class="nav-link activo" data-nav-title="Principal">
                        <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M3 10.5L12 3l9 7.5"></path><path d="M5 9.5V20a1 1 0 0 0 1 1h4v-6h4v6h4a1 1 0 0 0 1-1V9.5"></path></svg>
                        <span>Principal</span>
                    </a>
                </li>

                <?php if ($esSolicitante): ?>
                    <li class="nav-section-label">Solicitudes</li>
                    <li>
                        <a href="#modulo-mis-tickets" class="nav-link" data-nav-title="Mis Tickets">
                            <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"></path><polyline points="14 2 14 8 20 8"></polyline><line x1="16" y1="13" x2="8" y2="13"></line><line x1="16" y1="17" x2="8" y2="17"></line></svg>
                            <span>Mis Tickets</span>
                            <span class="nav-count-pill"><?= count($tickets) ?></span>
                        </a>
                    </li>
                <?php endif; ?>

                <?php if ($esSupervisor): ?>
                    <li class="nav-section-label">Operación TI</li>
                    <li>
                        <a href="#modulo-supervisor" class="nav-link" data-nav-title="Bandeja y Asignación">
                            <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><polyline points="22 12 16 12 14 15 10 15 8 12 2 12"></polyline><path d="M5.45 5.11 2 12v6a2 2 0 0 0 2 2h16a2 2 0 0 0 2-2v-6l-3.45-6.89A2 2 0 0 0 16.76 4H7.24a2 2 0 0 0-1.79 1.11z"></path></svg>
                            <span>Bandeja y Asignación</span>
                            <span class="nav-count-pill"><?= count($tickets) ?></span>
                        </a>
                    </li>
                    <li>
                        <a href="#modulo-historial" class="nav-link" data-nav-title="Historial de Estados">
                            <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="10"></circle><polyline points="12 6 12 12 16 14"></polyline></svg>
                            <span>Historial de Estados</span>
                        </a>
                    </li>
                    <li class="nav-section-label">Conocimiento</li>
                    <li>
                        <a href="#modulo-conocimiento" class="nav-link" data-nav-title="Base de Conocimiento">
                            <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M4 19.5A2.5 2.5 0 0 1 6.5 17H20"></path><path d="M6.5 2H20v20H6.5A2.5 2.5 0 0 1 4 19.5v-15A2.5 2.5 0 0 1 6.5 2z"></path></svg>
                            <span>Base de Conocimiento</span>
                        </a>
                    </li>
                <?php endif; ?>

                <?php if ($esTecnico): ?>
                    <li class="nav-section-label">Soporte Técnico</li>
                    <li>
                        <a href="#modulo-tecnico" class="nav-link" data-nav-title="Mis Tickets y Atención">
                            <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M14.7 6.3a1 1 0 0 0 0 1.4l1.6 1.6a1 1 0 0 0 1.4 0l3.77-3.77a6 6 0 0 1-7.94 7.94l-6.91 6.91a2.12 2.12 0 0 1-3-3l6.91-6.91a6 6 0 0 1 7.94-7.94l-3.76 3.76z"></path></svg>
                            <span>Mis Tickets y Atención</span>
                            <?php if (($abiertos ?? 0) > 0): ?>
                                <span class="nav-count-pill nav-count-pill--warn" title="Pendientes"><?= (int)$abiertos ?></span>
                            <?php else: ?>
                                <span class="nav-count-pill"><?= count($tickets) ?></span>
                            <?php endif; ?>
                        </a>
                    </li>
                    <li class="nav-section-label">Conocimiento</li>
                    <li>
                        <a href="#modulo-conocimiento" class="nav-link" data-nav-title="Base de Conocimiento">
                            <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M4 19.5A2.5 2.5 0 0 1 6.5 17H20"></path><path d="M6.5 2H20v20H6.5A2.5 2.5 0 0 1 4 19.5v-15A2.5 2.5 0 0 1 6.5 2z"></path></svg>
                            <span>Base de Conocimiento</span>
                        </a>
                    </li>
                <?php endif; ?>

                <?php if ($esAdmin): ?>
                    <li class="nav-section-label">Operación TI</li>
                    <li>
                        <a href="#modulo-supervisor" class="nav-link" data-nav-title="Bandeja y Asignación">
                            <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><polyline points="22 12 16 12 14 15 10 15 8 12 2 12"></polyline><path d="M5.45 5.11 2 12v6a2 2 0 0 0 2 2h16a2 2 0 0 0 2-2v-6l-3.45-6.89A2 2 0 0 0 16.76 4H7.24a2 2 0 0 0-1.79 1.11z"></path></svg>
                            <span>Bandeja y Asignación</span>
                            <?php if (($sinAsignarCount ?? 0) > 0): ?>
                                <span class="nav-count-pill nav-count-pill--warn" title="Sin asignar"><?= (int)$sinAsignarCount ?></span>
                            <?php else: ?>
                                <span class="nav-count-pill"><?= count($tickets) ?></span>
                            <?php endif; ?>
                        </a>
                    </li>
                    <li>
                        <a href="#modulo-tecnico" class="nav-link" data-nav-title="Atención y Resolución">
                            <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M14.7 6.3a1 1 0 0 0 0 1.4l1.6 1.6a1 1 0 0 0 1.4 0l3.77-3.77a6 6 0 0 1-7.94 7.94l-6.91 6.91a2.12 2.12 0 0 1-3-3l6.91-6.91a6 6 0 0 1 7.94-7.94l-3.76 3.76z"></path></svg>
                            <span>Atención y Resolución</span>
                            <span class="nav-count-pill"><?= count($tickets) ?></span>
                        </a>
                    </li>
                    <li class="nav-section-label">Administración</li>
                    <li>
                        <a href="#modulo-catalogos" class="nav-link" data-nav-title="Servicios y Categorías">
                            <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><line x1="8" y1="6" x2="21" y2="6"></line><line x1="8" y1="12" x2="21" y2="12"></line><line x1="8" y1="18" x2="21" y2="18"></line><line x1="3" y1="6" x2="3.01" y2="6"></line><line x1="3" y1="12" x2="3.01" y2="12"></line><line x1="3" y1="18" x2="3.01" y2="18"></line></svg>
                            <span>Servicios y Categorías</span>
                        </a>
                    </li>
                    <li>
                        <a href="#modulo-usuarios" class="nav-link" data-nav-title="Usuarios y Roles">
                            <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M17 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"></path><circle cx="9" cy="7" r="4"></circle><path d="M23 21v-2a4 4 0 0 0-3-3.87"></path><path d="M16 3.13a4 4 0 0 1 0 7.75"></path></svg>
                            <span>Usuarios y Roles</span>
                            <span class="nav-count-pill"><?= count($usuarios) ?></span>
                        </a>
                    </li>
                    <li>
                        <a href="#modulo-historial" class="nav-link" data-nav-title="Historial de Estados">
                            <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="10"></circle><polyline points="12 6 12 12 16 14"></polyline></svg>
                            <span>Historial de Estados</span>
                        </a>
                    </li>
                    <li class="nav-section-label">Conocimiento</li>
                    <li>
                        <a href="#modulo-conocimiento" class="nav-link" data-nav-title="Base de Conocimiento">
                            <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M4 19.5A2.5 2.5 0 0 1 6.5 17H20"></path><path d="M6.5 2H20v20H6.5A2.5 2.5 0 0 1 4 19.5v-15A2.5 2.5 0 0 1 6.5 2z"></path></svg>
                            <span>Base de Conocimiento</span>
                        </a>
                    </li>
                <?php endif; ?>
            </ul>
        </nav>

        <div class="pie-barra">
            <a href="index.php" class="btn-portal-secundario" title="Portal Público">
                <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="12" cy="12" r="10"></circle><line x1="2" y1="12" x2="22" y2="12"></line><path d="M12 2a15.3 15.3 0 0 1 4 10 15.3 15.3 0 0 1-4 10 15.3 15.3 0 0 1-4-10 15.3 15.3 0 0 1 4-10z"></path></svg>
                <span class="pie-btn-label">Portal Público</span>
            </a>
            <form action="acciones/logout.php" method="POST">
                <?= campoCsrf() ?>
                <button type="submit" class="btn-salir" title="Cerrar Sesión">
                    <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4"></path><polyline points="16 17 21 12 16 7"></polyline><line x1="21" y1="12" x2="9" y2="12"></line></svg>
                    <span class="pie-btn-label">Cerrar Sesión</span>
                </button>
            </form>
        </div>
    </aside>

    <div class="area-principal">
        <header class="cabecera-erp">
            <div class="cabecera-izq">
                <button type="button" class="btn-menu-movil" id="btn-menu-movil" aria-label="Abrir menú lateral">
                    <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round">
                        <line x1="3" y1="6" x2="21" y2="6"></line>
                        <line x1="3" y1="12" x2="21" y2="12"></line>
                        <line x1="3" y1="18" x2="21" y2="18"></line>
                    </svg>
                </button>

                <div class="cabecera-contexto" aria-label="Ubicación actual">
                    <span class="contexto-rol"><?= e($rolNombre) ?></span>
                    <span class="contexto-sep" aria-hidden="true">/</span>
                    <span class="contexto-modulo" id="cabecera-modulo-actual">Principal</span>
                </div>

                <div class="buscador-rapido">
                    <form onsubmit="return false;" id="form-buscador-rapido">
                        <svg class="buscador-icono" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                            <circle cx="11" cy="11" r="8"></circle>
                            <line x1="21" y1="21" x2="16.65" y2="16.65"></line>
                        </svg>
                        <input type="text" name="codigo_ticket" id="input-buscador-rapido" placeholder="Buscar N° de ticket, asunto o servicio...">
                        <button type="submit">Buscar</button>
                    </form>
                </div>
            </div>

            <div class="cabecera-der">
                <button type="button" class="theme-toggle-btn panel-theme-btn" aria-label="Cambiar entre modo claro y oscuro" aria-pressed="false" title="Cambiar tema">
                    <svg class="theme-icon-sun" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                        <circle cx="12" cy="12" r="5"></circle>
                        <line x1="12" y1="1" x2="12" y2="3"></line>
                        <line x1="12" y1="21" x2="12" y2="23"></line>
                        <line x1="4.22" y1="4.22" x2="5.64" y2="5.64"></line>
                        <line x1="18.36" y1="18.36" x2="19.78" y2="19.78"></line>
                        <line x1="1" y1="12" x2="3" y2="12"></line>
                        <line x1="21" y1="12" x2="23" y2="12"></line>
                        <line x1="4.22" y1="19.78" x2="5.64" y2="18.36"></line>
                        <line x1="18.36" y1="5.64" x2="19.78" y2="4.22"></line>
                    </svg>
                    <svg class="theme-icon-moon" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                        <path d="M21 12.79A9 9 0 1 1 11.21 3 7 7 0 0 0 21 12.79z"></path>
                    </svg>
                </button>

                <div class="datos-sesion">
                    <span class="avatar-usuario" aria-hidden="true"><?= e($iniciales) ?></span>
                    <span id="nombre-usuario"><?= e($nombreUsuario) ?></span>
                </div>
            </div>
        </header>

        <main class="contenedor-modulos">
            <?php if (!empty($panelExito)): ?>
                <div class="panel-alerta panel-alerta-exito" role="status">
                    <div class="panel-alerta-izq">
                        <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2"><polyline points="20 6 9 17 4 12"></polyline></svg>
                        <span><?= e($panelExito) ?></span>
                    </div>
                    <button type="button" class="panel-alerta-cerrar" aria-label="Cerrar alerta">&times;</button>
                </div>
            <?php endif; ?>

            <?php if ($esSolicitante): ?>
                <?php $renderPrincipal([
                    'subtitulo'       => 'Resumen de tus solicitudes registradas.',
                    'cta_texto'       => 'Ver Mis Tickets',
                    'label_abiertos'  => 'Pendientes / Abiertos',
                    'label_proceso'   => 'En Atención',
                    'label_resueltos' => 'Resueltos',
                    'incluir_ia'      => false,
                    'ids_admin'       => false,
                ]); ?>

                <section id="modulo-mis-tickets" class="vista-modulo vista-modulo--superficie oculto">
                    <div class="modulo-header-centrado">
                        <h2>Mis Tickets Registrados</h2>
                        <p class="modulo-subtitulo">Filtra por estado o busca por código, servicio o asunto en tiempo real.</p>
                    </div>

                    <?php $renderFiltroTabla('tabla-tickets-solicitante', 'Filtrar mis tickets...'); ?>

                    <div class="tabla-contenedor">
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
                                        <?php $estadoTxt = (string)($t['estado'] ?? ''); ?>
                                        <tr data-ticket-row data-estado="<?= e($estadoTxt) ?>">
                                            <td><strong><?= e($t['codigo_ticket'] ?? '') ?></strong></td>
                                            <td><?= e($t['horaCreacion'] ?? '') ?></td>
                                            <td><?= e($t['servicio'] ?? '') ?></td>
                                            <td><?= e($t['categoria'] ?? '') ?></td>
                                            <td><?= e($t['titulo'] ?? '') ?></td>
                                            <td><span class="badge-estado <?= $claseEstadoBadge($estadoTxt) ?>"><?= e($estadoTxt) ?></span></td>
                                        </tr>
                                    <?php endforeach; ?>
                                <?php else: ?>
                                    <tr><td colspan="6">No tienes tickets registrados aún.</td></tr>
                                <?php endif; ?>
                            </tbody>
                        </table>
                    </div>
                </section>
            <?php elseif ($esSupervisor): ?>
                <?php $renderPrincipal([
                    'subtitulo'       => 'Resumen de carga operativa y asignación de soporte.',
                    'cta_texto'       => 'Ir a Bandeja',
                    'label_abiertos'  => 'Por Asignar / Abiertos',
                    'label_proceso'   => 'En Proceso',
                    'label_resueltos' => 'Resueltos',
                    'incluir_ia'      => false,
                    'ids_admin'       => false,
                ]); ?>
            <?php elseif ($esTecnico): ?>
                <?php $renderPrincipal([
                    'subtitulo'       => 'Resumen de incidencias asignadas para atención.',
                    'cta_texto'       => 'Atender Tickets',
                    'label_abiertos'  => 'Asignados Pendientes',
                    'label_proceso'   => 'En Proceso',
                    'label_resueltos' => 'Resueltos',
                    'incluir_ia'      => false,
                    'ids_admin'       => false,
                ]); ?>
            <?php elseif ($esAdmin): ?>
                <?php $renderPrincipal([
                    'subtitulo'       => 'Resumen general del sistema de soporte (Arquitectura Cliente-Servidor).',
                    'cta_texto'       => 'Gestionar Bandeja',
                    'label_abiertos'  => 'Tickets Abiertos',
                    'label_proceso'   => 'En Proceso',
                    'label_resueltos' => 'Resueltos',
                    'incluir_ia'      => true,
                    'ids_admin'       => true,
                ]); ?>
            <?php endif; ?>

            <?php if ($esAdmin || $esSupervisor): ?>
                <section id="modulo-supervisor" class="vista-modulo vista-modulo--superficie oculto">
                    <div class="modulo-header-centrado">
                        <h2>Gestión y Asignación de Incidencias</h2>
                        <p class="modulo-subtitulo">Selecciona un ticket de la bandeja para asignar técnico, ajustar prioridad o cerrar casos resueltos.</p>
                    </div>

                    <div id="supervisor-paso-lista" class="paso-vista">
                        <div class="mini-stats-strip">
                            <span class="mini-stat-pill">Total: <strong><?= $totalTickets ?></strong></span>
                            <span class="mini-stat-pill mini-stat-pill--warn">Sin asignar: <strong><?= $sinAsignarCount ?></strong></span>
                            <span class="mini-stat-pill mini-stat-pill--info">En atención: <strong><?= $enProceso ?></strong></span>
                            <span class="mini-stat-pill mini-stat-pill--ok">Resueltos/Cerrados: <strong><?= $resueltos ?></strong></span>
                        </div>

                        <?php $renderFiltroTabla('lista-tickets-pendientes', 'Buscar código, asunto, solicitante o técnico...'); ?>

                        <div class="tabla-contenedor">
                            <table class="tabla-datos">
                                <thead>
                                    <tr>
                                        <th>Código</th>
                                        <th>Asunto y Servicio</th>
                                        <th>Solicitante</th>
                                        <th>Técnico Asignado</th>
                                        <th>Prioridad</th>
                                        <th>Estado</th>
                                        <th>Acción</th>
                                    </tr>
                                </thead>
                                <tbody id="lista-tickets-pendientes">
                                    <?php if (!empty($tickets)): ?>
                                        <?php foreach ($tickets as $t): ?>
                                            <?php
                                                $estadoTxt  = (string)($t['estado'] ?? '');
                                                $prioTxt    = (string)($t['prioridad'] ?? '');
                                                $tecNom     = trim((string)($t['tecnico_nombre'] ?? ''));
                                                $slaHoras   = (int)($t['sla_horas'] ?? 0);
                                            ?>
                                            <tr data-ticket-row data-estado="<?= e($estadoTxt) ?>">
                                                <td class="celda-nowrap">
                                                    <strong><?= e($t['codigo_ticket'] ?? '') ?></strong>
                                                    <div class="celda-subfecha"><?= e(substr((string)($t['horaCreacion'] ?? ''), 0, 16)) ?></div>
                                                </td>
                                                <td>
                                                    <div class="celda-titulo"><?= e($t['titulo'] ?? ($t['servicio'] ?? '')) ?></div>
                                                    <div class="celda-sub"><?= e($t['servicio'] ?? '') ?> · <?= e($t['categoria'] ?? '') ?></div>
                                                </td>
                                                <td><?= e($t['email_solicitante'] ?? '') ?></td>
                                                <td>
                                                    <?php if ($tecNom !== ''): ?>
                                                        <span class="badge-tecnico"><?= e($tecNom) ?></span>
                                                    <?php else: ?>
                                                        <span class="badge-sin-asignar">Sin asignar</span>
                                                    <?php endif; ?>
                                                </td>
                                                <td>
                                                    <span class="badge-prio <?= $clasePrioridadBadge($prioTxt) ?>">
                                                        <?= e($prioTxt) ?><?= $slaHoras > 0 ? ' · ' . $slaHoras . 'h' : '' ?>
                                                    </span>
                                                </td>
                                                <td><span class="badge-estado <?= $claseEstadoBadge($estadoTxt) ?>"><?= e($estadoTxt) ?></span></td>
                                                <td>
                                                    <?php $estadoIdRow = (int)($t['id_estado'] ?? 1); ?>
                                                    <?php if ($estadoIdRow === 3): ?>
                                                        <form action="acciones/cerrar_ticket.php" method="POST" style="display: inline;">
                                                            <?= campoCsrf() ?>
                                                            <input type="hidden" name="ticket_id" value="<?= (int)$t['id'] ?>">
                                                            <button type="submit" class="btn-abrir-asignacion btn-cerrar-caso">Cerrar Ticket</button>
                                                        </form>
                                                    <?php elseif ($estadoIdRow === 4): ?>
                                                        <span class="tarjeta-meta">Cerrado</span>
                                                    <?php else: ?>
                                                        <button type="button"
                                                                class="btn-abrir-asignacion"
                                                                data-ticket-id="<?= (int)$t['id'] ?>"
                                                                data-ticket-codigo="<?= e($t['codigo_ticket'] ?? '') ?>"
                                                                data-ticket-titulo="<?= e($t['titulo'] ?? '') ?>"
                                                                data-ticket-solicitante="<?= e($t['email_solicitante'] ?? '') ?>"
                                                                data-ticket-servicio="<?= e($t['servicio'] ?? '') ?>"
                                                                data-ticket-categoria="<?= e($t['categoria'] ?? '') ?>"
                                                                data-ticket-descripcion="<?= e($t['descripcion'] ?? '') ?>"
                                                                data-ticket-tecnico="<?= e($tecNom !== '' ? $tecNom : 'Sin asignar') ?>"
                                                                data-ticket-tecnico-id="<?= (int)($t['id_tecnico_asignado'] ?? 0) ?>"
                                                                data-ticket-prioridad-id="<?= (int)($t['id_prioridad'] ?? 2) ?>">
                                                            <?= $tecNom !== '' ? 'Reasignar →' : 'Asignar →' ?>
                                                        </button>
                                                    <?php endif; ?>
                                                </td>
                                            </tr>
                                        <?php endforeach; ?>
                                    <?php else: ?>
                                        <tr><td colspan="7">No hay tickets registrados todavía.</td></tr>
                                    <?php endif; ?>
                                </tbody>
                            </table>
                        </div>
                    </div>

                    <div id="supervisor-paso-asignar" class="paso-vista oculto">
                        <div class="paso-acciones-top">
                            <button type="button" class="btn-secundario" id="btn-volver-bandeja">← Volver a bandeja</button>
                        </div>

                        <div class="tarjeta-centrada-form">
                            <h3>Asignar Ticket <span id="sup-tck-codigo">TCK-0001</span></h3>
                            <div class="caja-texto-lectura caja-resumen-asignacion">
                                <div class="meta-asignacion-grid">
                                    <div><strong>Asunto:</strong> <span id="sup-tck-titulo">-</span></div>
                                    <div><strong>Solicitante:</strong> <span id="sup-tck-solicitante">-</span></div>
                                    <div><strong>Servicio:</strong> <span id="sup-tck-servicio">-</span></div>
                                    <div><strong>Categoría:</strong> <span id="sup-tck-categoria">-</span></div>
                                    <div><strong>Técnico actual:</strong> <span id="sup-tck-tecnico">-</span></div>
                                </div>
                                <div class="desc-asignacion-wrap">
                                    <strong>Descripción:</strong>
                                    <p id="sup-tck-descripcion">-</p>
                                </div>
                            </div>

                            <form action="acciones/asignar_ticket.php" method="POST">
                                <?= campoCsrf() ?>
                                <input type="hidden" name="ticket_id" id="sup-input-ticket-id" value="">

                                <div class="grupo-input">
                                    <label for="sup-id-tecnico">Técnico Asignado</label>
                                    <select id="sup-id-tecnico" name="id_tecnico" required>
                                        <option value="">Seleccionar técnico...</option>
                                        <?php foreach ($tecnicos as $tec): ?>
                                            <option value="<?= (int)$tec['id'] ?>">
                                                <?= e($tec['nombre'] . ' ' . $tec['apellido']) ?>
                                            </option>
                                        <?php endforeach; ?>
                                    </select>
                                </div>

                                <div class="grupo-input">
                                    <label for="sup-id-prioridad">Nivel de Prioridad</label>
                                    <select id="sup-id-prioridad" name="id_prioridad" required>
                                        <?php foreach ($prioridades as $prio): ?>
                                            <option value="<?= (int)$prio['id'] ?>" <?= ((int)$prio['id'] === 2) ? 'selected' : '' ?>>
                                                <?= e($prio['nivel']) ?> (SLA <?= (int)$prio['tiempoResolucionHoras'] ?>h)
                                            </option>
                                        <?php endforeach; ?>
                                    </select>
                                </div>

                                <button type="submit" class="btn-primario">Confirmar Asignación</button>
                            </form>
                        </div>
                    </div>

                    <div class="catalogos-existentes-wrap">
                        <div class="catalogo-lista-card paso-vista" id="cat-list-servicio" data-catalogo-list="cat-servicio">
                            <div class="catalogo-lista-head">
                                <h3>Servicios TI Registrados</h3>
                                <span class="mini-stat-pill"><?= count($servicios) ?> registro(s)</span>
                            </div>
                            <div class="tabla-contenedor">
                                <table class="tabla-datos">
                                    <thead>
                                        <tr>
                                            <th>ID</th>
                                            <th>Servicio</th>
                                            <th>Descripción</th>
                                            <th>Estado</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php foreach ($servicios as $srv): ?>
                                            <tr>
                                                <td><?= (int)$srv['id'] ?></td>
                                                <td><strong><?= e($srv['nombre']) ?></strong></td>
                                                <td><?= e($srv['descripcion'] ?? '—') ?></td>
                                                <td><span class="badge-estado <?= (($srv['estado'] ?? 'Activo') === 'Activo') ? 'badge-estado--resuelto' : 'badge-estado--abierto' ?>"><?= e($srv['estado'] ?? 'Activo') ?></span></td>
                                            </tr>
                                        <?php endforeach; ?>
                                    </tbody>
                                </table>
                            </div>
                        </div>

                        <div class="catalogo-lista-card paso-vista oculto" id="cat-list-categoria" data-catalogo-list="cat-categoria">
                            <div class="catalogo-lista-head">
                                <h3>Categorías Registradas</h3>
                                <span class="mini-stat-pill"><?= count($categorias) ?> registro(s)</span>
                            </div>
                            <div class="tabla-contenedor">
                                <table class="tabla-datos">
                                    <thead>
                                        <tr>
                                            <th>ID</th>
                                            <th>Categoría</th>
                                            <th>Servicio Asociado</th>
                                            <th>Descripción</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php foreach ($categorias as $cat): ?>
                                            <tr>
                                                <td><?= (int)$cat['id'] ?></td>
                                                <td><strong><?= e($cat['nombre']) ?></strong></td>
                                                <td><?= e($cat['servicio_nombre'] ?? '') ?></td>
                                                <td><?= e($cat['descripcion'] ?? '—') ?></td>
                                            </tr>
                                        <?php endforeach; ?>
                                    </tbody>
                                </table>
                            </div>
                        </div>

                        <div class="catalogo-lista-card paso-vista oculto" id="cat-list-prioridad" data-catalogo-list="cat-prioridad">
                            <div class="catalogo-lista-head">
                                <h3>Niveles de Prioridad y SLA</h3>
                                <span class="mini-stat-pill"><?= count($prioridades) ?> registro(s)</span>
                            </div>
                            <div class="tabla-contenedor">
                                <table class="tabla-datos">
                                    <thead>
                                        <tr>
                                            <th>ID</th>
                                            <th>Nivel</th>
                                            <th>Tiempo SLA</th>
                                            <th>Color</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php foreach ($prioridades as $prio): ?>
                                            <tr>
                                                <td><?= (int)$prio['id'] ?></td>
                                                <td><strong><?= e($prio['nivel']) ?></strong></td>
                                                <td><?= (int)$prio['tiempoResolucionHoras'] ?> horas</td>
                                                <td>
                                                    <span class="color-swatch-pill">
                                                        <span class="color-swatch-dot" style="background: <?= e($prio['color'] ?? '#2563EB') ?>;"></span>
                                                        <code><?= e($prio['color'] ?? '') ?></code>
                                                    </span>
                                                </td>
                                            </tr>
                                        <?php endforeach; ?>
                                    </tbody>
                                </table>
                            </div>
                        </div>

                        <div class="catalogo-lista-card paso-vista oculto" id="cat-list-estado" data-catalogo-list="cat-estado">
                            <div class="catalogo-lista-head">
                                <h3>Estados del Ciclo de Ticket</h3>
                                <span class="mini-stat-pill"><?= count($estados) ?> registro(s)</span>
                            </div>
                            <div class="tabla-contenedor">
                                <table class="tabla-datos">
                                    <thead>
                                        <tr>
                                            <th>ID</th>
                                            <th>Nombre del Estado</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php foreach ($estados as $est): ?>
                                            <tr>
                                                <td><?= (int)$est['id'] ?></td>
                                                <td><span class="badge-estado <?= $claseEstadoBadge((string)$est['nombre']) ?>"><?= e($est['nombre']) ?></span></td>
                                            </tr>
                                        <?php endforeach; ?>
                                    </tbody>
                                </table>
                            </div>
                        </div>
                    </div>
                </section>
            <?php endif; ?>

            <?php if ($esAdmin || $esTecnico): ?>
                <section id="modulo-tecnico" class="vista-modulo vista-modulo--superficie oculto">
                    <div class="modulo-header-centrado">
                        <h2>Atención y Resolución de Tickets</h2>
                        <p class="modulo-subtitulo">Elige un ticket asignado, revisa su detalle y registra el diagnóstico y la solución aplicada.</p>
                    </div>

                    <div class="paso-barra-wrap">
                        <div class="paso-barra" aria-label="Progreso de atención">
                            <span class="paso-item activo" id="indicador-paso-1">1. Seleccionar ticket</span>
                            <span class="paso-item" id="indicador-paso-2">2. Detalle del ticket</span>
                            <span class="paso-item" id="indicador-paso-3">3. Diagnosticar y resolver</span>
                        </div>
                    </div>

                    <!-- PANTALLA 1: LISTA DE TICKETS -->
                    <div id="tecnico-paso-lista" class="paso-vista">
                        <?php if (!empty($tickets)): ?>
                            <div class="mini-stats-strip">
                                <span class="mini-stat-pill">Total: <strong><?= $totalTickets ?></strong></span>
                                <span class="mini-stat-pill mini-stat-pill--warn">Pendientes: <strong><?= $abiertos ?></strong></span>
                                <span class="mini-stat-pill mini-stat-pill--info">En atención: <strong><?= $enProceso ?></strong></span>
                                <span class="mini-stat-pill mini-stat-pill--ok">Resueltos: <strong><?= $resueltos ?></strong></span>
                            </div>

                            <?php $renderFiltroTabla('tabla-tickets-asignados', 'Filtrar ticket por código, solicitante, asunto o prioridad...'); ?>

                            <div class="tabla-contenedor">
                                <table class="tabla-datos">
                                    <thead>
                                        <tr>
                                            <th>Código</th>
                                            <th>Solicitante</th>
                                            <th>Servicio / Categoría</th>
                                            <th>Asunto</th>
                                            <th>Prioridad</th>
                                            <th>Estado</th>
                                            <th>Acción</th>
                                        </tr>
                                    </thead>
                                    <tbody id="tabla-tickets-asignados">
                                        <?php foreach ($tickets as $t): ?>
                                            <?php
                                                $estadoTxt = (string)($t['estado'] ?? '');
                                                $prioTxt   = (string)($t['prioridad'] ?? '');
                                                $slaHoras  = (int)($t['sla_horas'] ?? 0);
                                            ?>
                                            <tr class="fila-ticket-seleccionable"
                                                data-ticket-row
                                                data-estado="<?= e($estadoTxt) ?>"
                                                data-ticket-id="<?= (int)($t['id'] ?? 1) ?>"
                                                data-ticket-codigo="<?= e($t['codigo_ticket'] ?? '') ?>"
                                                data-ticket-titulo="<?= e($t['titulo'] ?? '') ?>"
                                                data-ticket-solicitante="<?= e($t['email_solicitante'] ?? '') ?>"
                                                data-ticket-servicio="<?= e($t['servicio'] ?? '') ?>"
                                                data-ticket-categoria="<?= e($t['categoria'] ?? '') ?>"
                                                data-ticket-prioridad="<?= e($prioTxt) ?>"
                                                data-ticket-sla="<?= $slaHoras ?>"
                                                data-ticket-fecha="<?= e($t['horaCreacion'] ?? '') ?>"
                                                data-ticket-estado="<?= e($estadoTxt) ?>"
                                                data-ticket-descripcion="<?= e($t['descripcion'] ?? ($t['titulo'] ?? '')) ?>"
                                                data-ticket-diagnostico="<?= e($t['diagnostico_tecnico'] ?? '') ?>"
                                                data-ticket-solucion="<?= e($t['solucion_aplicada'] ?? '') ?>"
                                                data-ticket-estado-id="<?= (int)($t['id_estado'] ?? 2) ?>"
                                                data-ticket-evidencias="<?= e(json_encode($t['evidencias'] ?? [], JSON_UNESCAPED_UNICODE)) ?>">
                                                <td class="celda-nowrap">
                                                    <strong><?= e($t['codigo_ticket'] ?? '') ?></strong>
                                                    <div class="celda-subfecha"><?= e(substr((string)($t['horaCreacion'] ?? ''), 0, 16)) ?></div>
                                                </td>
                                                <td><?= e($t['email_solicitante'] ?? '') ?></td>
                                                <td>
                                                    <div class="celda-titulo"><?= e($t['servicio'] ?? '') ?></div>
                                                    <div class="celda-sub"><?= e($t['categoria'] ?? '') ?></div>
                                                </td>
                                                <td><?= e($t['titulo'] ?? '') ?></td>
                                                <td>
                                                    <span class="badge-prio <?= $clasePrioridadBadge($prioTxt) ?>">
                                                        <?= e($prioTxt) ?><?= $slaHoras > 0 ? ' · ' . $slaHoras . 'h' : '' ?>
                                                    </span>
                                                </td>
                                                <td><span class="badge-estado <?= $claseEstadoBadge($estadoTxt) ?>"><?= e($estadoTxt) ?></span></td>
                                                <td><button type="button" class="btn-ver-detalle-ticket">Atender →</button></td>
                                            </tr>
                                        <?php endforeach; ?>
                                    </tbody>
                                </table>
                            </div>
                        <?php else: ?>
                            <div class="estado-vacio-recientes">
                                <img src="<?= htmlspecialchars(asset_url('assets/img/robot-cuerpo-completo.png'), ENT_QUOTES, 'UTF-8') ?>" alt="TOTO esperando tickets" class="empty-mascot">
                                <p style="margin: 0 0 14px;">No hay tickets asignados para atender en este momento.</p>
                            </div>
                        <?php endif; ?>
                    </div>

                    <!-- PANTALLA 2 Y 3: DETALLE + ESPACIO VISUAL ASISTENTE IA (EN CONSTRUCCIÓN) -->
                    <div id="tecnico-paso-detalle" class="paso-vista oculto">
                        <div class="paso-acciones-top">
                            <button type="button" class="btn-secundario" id="btn-volver-lista-tickets">← Volver a la lista</button>
                            <button type="button" class="btn-secundario oculto" id="btn-volver-solo-detalle">← Volver al detalle</button>
                        </div>

                        <div class="espacio-trabajo-tecnico" data-sortable-group="tecnico-cols">
                            <div class="columna-detalle-ticket is-draggable" draggable="true" data-card-key="detalle-ticket">
                                <span class="drag-grip" aria-hidden="true">⋮⋮</span>

                                <!-- Subpantalla 2A: Detalle de solo lectura -->
                                <div id="tecnico-detalle-lectura" class="paso-vista">
                                    <div class="ticket-detalle-cabecera">
                                        <div>
                                            <span class="ticket-codigo-pill" id="tck-numero">TCK-0001</span>
                                            <h3 class="ticket-detalle-titulo" id="tck-titulo">Detalle del Ticket</h3>
                                        </div>
                                        <div class="ticket-detalle-badges">
                                            <span class="badge-prio badge-prio--media" id="tck-prioridad-badge">Media</span>
                                            <span class="badge-estado badge-estado--proceso" id="tck-estado-badge">En Atención</span>
                                        </div>
                                    </div>

                                    <div class="ticket-meta-grid">
                                        <div class="ticket-meta-item">
                                            <span class="meta-label">Solicitante</span>
                                            <strong id="tck-solicitante">-</strong>
                                        </div>
                                        <div class="ticket-meta-item">
                                            <span class="meta-label">Servicio</span>
                                            <strong id="tck-servicio">-</strong>
                                        </div>
                                        <div class="ticket-meta-item">
                                            <span class="meta-label">Categoría</span>
                                            <strong id="tck-categoria">-</strong>
                                        </div>
                                        <div class="ticket-meta-item">
                                            <span class="meta-label">Fecha de registro</span>
                                            <strong id="tck-fecha">-</strong>
                                        </div>
                                    </div>

                                    <p class="detalle-bloque-label">Descripción del problema</p>
                                    <div class="caja-texto-lectura" id="tck-descripcion">
                                        Selecciona un ticket de la lista para visualizar su descripción.
                                    </div>

                                    <div id="tck-solucion-previa-wrap" class="caja-solucion-previa oculto">
                                        <p class="detalle-bloque-label">Diagnóstico y solución registrada</p>
                                        <div class="solucion-previa-grid">
                                            <div><strong>Diagnóstico:</strong> <span id="tck-diagnostico-previo">-</span></div>
                                            <div><strong>Solución aplicada:</strong> <span id="tck-solucion-previa">-</span></div>
                                        </div>
                                    </div>

                                    <p class="detalle-bloque-label">Evidencias adjuntas</p>
                                    <div class="tck-evidencias-box" id="tck-evidencias-wrap">Sin evidencias adjuntas.</div>

                                    <div class="detalle-acciones-cta">
                                        <span class="tarjeta-meta" id="tck-cta-ayuda">¿Listo para atender o actualizar el estado?</span>
                                        <button type="button" class="btn-primario" id="btn-ir-modificar-ticket">Modificar / Registrar Solución</button>
                                    </div>
                                </div>

                                <!-- Subpantalla 3: Formulario de resolución directa (sin campos IA) -->
                                <div id="tecnico-form-resolucion-wrap" class="paso-vista oculto">
                                    <h3>Resolver Ticket <span id="tck-numero-form">TCK-0001</span></h3>
                                    <form action="acciones/resolver_ticket.php" method="POST" id="form-resolucion">
                                        <?= campoCsrf() ?>
                                        <input type="hidden" name="ticket_id" id="input-ticket-id" value="">

                                        <div class="grupo-input">
                                            <label for="diagnostico">Diagnóstico Técnico</label>
                                            <textarea id="diagnostico" name="diagnostico" rows="3" required placeholder="Describe el diagnóstico técnico encontrado..."></textarea>
                                        </div>

                                        <div class="grupo-input">
                                            <label for="comentario">Comentarios / Seguimiento</label>
                                            <textarea id="comentario" name="comentario" rows="2" placeholder="Observaciones adicionales para el historial..."></textarea>
                                        </div>

                                        <div class="grupo-input">
                                            <label for="solucion">Solución Aplicada</label>
                                            <textarea id="solucion" name="solucion_aplicada" rows="4" required placeholder="Detalla la solución definitiva aplicada al ticket..."></textarea>
                                        </div>

                                        <div class="grupo-input">
                                            <label for="nuevo_estado">Cambiar Estado</label>
                                            <select id="nuevo_estado" name="id_estado" required>
                                                <?php foreach ($estados as $est): ?>
                                                    <?php
                                                        $estId = (int)$est['id'];
                                                        if ($estId === 1) continue;
                                                        if ($estId === 4 && !$esAdmin && !$esSupervisor) continue;
                                                    ?>
                                                    <option value="<?= $estId ?>" <?= ($estId === 3) ? 'selected' : '' ?>>
                                                        <?= e($est['nombre']) ?>
                                                    </option>
                                                <?php endforeach; ?>
                                            </select>
                                        </div>

                                        <button type="submit" class="btn-guardar">Guardar Cambios del Ticket</button>
                                    </form>
                                </div>
                            </div>

                            <!-- PANEL DERECHO: ESPACIO VISUAL DEL ASISTENTE IA (EN CONSTRUCCIÓN — SIN FUNCIONALIDAD) -->
                            <div class="columna-asistente-rag is-draggable" draggable="true" data-card-key="asistente-ia">
                                <span class="drag-grip" aria-hidden="true">⋮⋮</span>
                                <div class="rag-mascot-header">
                                    <div class="rag-mascot-avatar">
                                        <img src="<?= htmlspecialchars(asset_url('assets/img/toto-asistente.png'), ENT_QUOTES, 'UTF-8') ?>" alt="TOTO Asistente IA (En construcción)">
                                    </div>
                                    <div class="rag-mascot-copy">
                                        <h3>Asistente IA (TOTO)</h3>
                                        <span class="badge-en-construccion">En construcción</span>
                                    </div>
                                </div>

                                <div class="caja-en-construccion" role="note" aria-label="Módulo de Asistente IA en construcción">
                                    <h4>Asistente IA — Módulo en construcción</h4>
                                    <p>
                                        La integración de asistencia inteligente para sugerencia de diagnósticos y soluciones estará disponible en la próxima fase del proyecto.
                                    </p>
                                </div>

                                <div class="controles-ia-bloqueados" aria-disabled="true">
                                    <div class="grupo-input">
                                        <label for="ia_consulta_placeholder">Consulta de apoyo para el técnico</label>
                                        <input type="text" id="ia_consulta_placeholder" disabled placeholder="Disponible en la próxima fase del proyecto...">
                                    </div>
                                    <button type="button" disabled style="width: 100%; margin-bottom: 14px;">Asistente IA en construcción</button>

                                    <div class="resultado-rag">
                                        <h4>Diagnóstico y Solución Sugerida</h4>
                                        <div class="caja-propuesta">
                                            Este espacio mostrará automáticamente recomendaciones técnicas y guías institucionales una vez habilitada la integración de IA.
                                        </div>
                                        <div class="acciones-rag" style="display: flex; gap: 8px; flex-wrap: wrap;">
                                            <button type="button" disabled>Aceptar</button>
                                            <button type="button" class="btn-secundario" disabled>Modificar</button>
                                            <button type="button" class="btn-secundario" disabled>Descartar</button>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>

                    <div class="catalogos-existentes-wrap">
                        <div class="catalogo-lista-card paso-vista" id="cat-list-servicio" data-catalogo-list="cat-servicio">
                            <div class="catalogo-lista-head">
                                <h3>Servicios TI Registrados</h3>
                                <span class="mini-stat-pill"><?= count($servicios) ?> registro(s)</span>
                            </div>
                            <div class="tabla-contenedor">
                                <table class="tabla-datos">
                                    <thead>
                                        <tr>
                                            <th>ID</th>
                                            <th>Servicio</th>
                                            <th>Descripción</th>
                                            <th>Estado</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php foreach ($servicios as $srv): ?>
                                            <tr>
                                                <td><?= (int)$srv['id'] ?></td>
                                                <td><strong><?= e($srv['nombre']) ?></strong></td>
                                                <td><?= e($srv['descripcion'] ?? '—') ?></td>
                                                <td><span class="badge-estado <?= (($srv['estado'] ?? 'Activo') === 'Activo') ? 'badge-estado--resuelto' : 'badge-estado--abierto' ?>"><?= e($srv['estado'] ?? 'Activo') ?></span></td>
                                            </tr>
                                        <?php endforeach; ?>
                                    </tbody>
                                </table>
                            </div>
                        </div>

                        <div class="catalogo-lista-card paso-vista oculto" id="cat-list-categoria" data-catalogo-list="cat-categoria">
                            <div class="catalogo-lista-head">
                                <h3>Categorías Registradas</h3>
                                <span class="mini-stat-pill"><?= count($categorias) ?> registro(s)</span>
                            </div>
                            <div class="tabla-contenedor">
                                <table class="tabla-datos">
                                    <thead>
                                        <tr>
                                            <th>ID</th>
                                            <th>Categoría</th>
                                            <th>Servicio Asociado</th>
                                            <th>Descripción</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php foreach ($categorias as $cat): ?>
                                            <tr>
                                                <td><?= (int)$cat['id'] ?></td>
                                                <td><strong><?= e($cat['nombre']) ?></strong></td>
                                                <td><?= e($cat['servicio_nombre'] ?? '') ?></td>
                                                <td><?= e($cat['descripcion'] ?? '—') ?></td>
                                            </tr>
                                        <?php endforeach; ?>
                                    </tbody>
                                </table>
                            </div>
                        </div>

                        <div class="catalogo-lista-card paso-vista oculto" id="cat-list-prioridad" data-catalogo-list="cat-prioridad">
                            <div class="catalogo-lista-head">
                                <h3>Niveles de Prioridad y SLA</h3>
                                <span class="mini-stat-pill"><?= count($prioridades) ?> registro(s)</span>
                            </div>
                            <div class="tabla-contenedor">
                                <table class="tabla-datos">
                                    <thead>
                                        <tr>
                                            <th>ID</th>
                                            <th>Nivel</th>
                                            <th>Tiempo SLA</th>
                                            <th>Color</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php foreach ($prioridades as $prio): ?>
                                            <tr>
                                                <td><?= (int)$prio['id'] ?></td>
                                                <td><strong><?= e($prio['nivel']) ?></strong></td>
                                                <td><?= (int)$prio['tiempoResolucionHoras'] ?> horas</td>
                                                <td>
                                                    <span class="color-swatch-pill">
                                                        <span class="color-swatch-dot" style="background: <?= e($prio['color'] ?? '#2563EB') ?>;"></span>
                                                        <code><?= e($prio['color'] ?? '') ?></code>
                                                    </span>
                                                </td>
                                            </tr>
                                        <?php endforeach; ?>
                                    </tbody>
                                </table>
                            </div>
                        </div>

                        <div class="catalogo-lista-card paso-vista oculto" id="cat-list-estado" data-catalogo-list="cat-estado">
                            <div class="catalogo-lista-head">
                                <h3>Estados del Ciclo de Ticket</h3>
                                <span class="mini-stat-pill"><?= count($estados) ?> registro(s)</span>
                            </div>
                            <div class="tabla-contenedor">
                                <table class="tabla-datos">
                                    <thead>
                                        <tr>
                                            <th>ID</th>
                                            <th>Nombre del Estado</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php foreach ($estados as $est): ?>
                                            <tr>
                                                <td><?= (int)$est['id'] ?></td>
                                                <td><span class="badge-estado <?= $claseEstadoBadge((string)$est['nombre']) ?>"><?= e($est['nombre']) ?></span></td>
                                            </tr>
                                        <?php endforeach; ?>
                                    </tbody>
                                </table>
                            </div>
                        </div>
                    </div>
                </section>
            <?php endif; ?>

            <?php if ($esAdmin || $esSupervisor || $esTecnico): ?>
                <!-- PROYECCIÓN ESTÁTICA DE BASE DE CONOCIMIENTO (EN CONSTRUCCIÓN — SIN SQL NI FORMULARIOS) -->
                <section id="modulo-conocimiento" class="vista-modulo vista-modulo--superficie oculto">
                    <div class="modulo-header-centrado">
                        <h2>Base de Conocimiento</h2>
                        <p class="modulo-subtitulo">Repositorio documental proyectado para la siguiente fase del sistema.</p>
                    </div>

                    <div class="modulo-construccion-card" role="note">
                        <img src="<?= htmlspecialchars(asset_url('assets/img/toto-asistente.png'), ENT_QUOTES, 'UTF-8') ?>" alt="Módulo en construcción">
                        <span class="badge-en-construccion">Módulo en construcción</span>
                        <h3>Base de Conocimiento — Próximamente</h3>
                        <p>
                            Este apartado permitirá gestionar manuales, guías técnicas y procedimientos oficiales que alimentarán al Asistente IA en la siguiente unidad del curso. En esta entrega Cliente-Servidor no realiza consultas ni registros.
                        </p>
                    </div>
                </section>
            <?php endif; ?>

            <?php if ($esAdmin): ?>
                <section id="modulo-catalogos" class="vista-modulo vista-modulo--superficie oculto">
                    <div class="modulo-header-centrado">
                        <h2>Configuración de Catálogos</h2>
                        <p class="modulo-subtitulo">Elige el catálogo que deseas registrar para mostrar su formulario.</p>
                    </div>

                    <div class="catalogo-tabs" role="tablist" aria-label="Tipo de catálogo">
                        <button type="button" class="chip-filtro activo" data-catalogo-target="cat-servicio">Servicio TI</button>
                        <button type="button" class="chip-filtro" data-catalogo-target="cat-categoria">Categoría</button>
                        <button type="button" class="chip-filtro" data-catalogo-target="cat-prioridad">Prioridad</button>
                        <button type="button" class="chip-filtro" data-catalogo-target="cat-estado">Estado</button>
                    </div>

                    <div class="catalogo-layout" data-sortable-group="catalogo-cols">
                        <div class="catalogo-visual-panel is-draggable" draggable="true" data-card-key="cat-toto">
                            <span class="drag-grip" aria-hidden="true">⋮⋮</span>
                            <div id="toto-catalogo-bubble" class="toto-speech-bubble oculto-colapsado" role="status" aria-live="polite" aria-hidden="true">
                                <span class="toto-speech-icon" aria-hidden="true">
                                    <svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="10"></circle><line x1="12" y1="16" x2="12" y2="12"></line><line x1="12" y1="8" x2="12.01" y2="8"></line></svg>
                                </span>
                                <p class="toto-speech-text" id="toto-catalogo-bubble-text">¿Aún sin llenar? Empieza escribiendo el nombre en el formulario.</p>
                                <button type="button" class="toto-speech-close" id="btn-cerrar-toto-cat-bubble" aria-label="Cerrar aviso">&times;</button>
                            </div>
                            <svg id="toto-catalogo-svg" class="robot-svg robot-exito robot-estado-bienvenida catalogo-mascot-svg" viewBox="0 0 360 480" xmlns="http://www.w3.org/2000/svg" role="img" aria-label="TOTO asistente animado de catálogos">
                                <defs>
                                    <clipPath id="clip-cabeza-cat"><rect x="118" y="136" width="124" height="118" rx="38" /></clipPath>
                                    <clipPath id="clip-cuerpo-cat"><path d="M 126 276 Q 180 272 234 276 C 238 330 228 422 180 422 C 132 422 122 330 126 276 Z" /></clipPath>
                                </defs>
                                <g class="robot-sombra">
                                    <ellipse cx="180" cy="450" rx="64" ry="9" fill="rgba(30, 90, 156, 0.14)" />
                                    <ellipse cx="180" cy="450" rx="34" ry="5" fill="rgba(30, 90, 156, 0.22)" />
                                </g>
                                <g class="check-grupo">
                                    <path class="check-trazo" d="M 155 56 L 175 76 L 217 33" fill="none" stroke="#2864e8" stroke-width="14" stroke-linecap="round" stroke-linejoin="round" />
                                </g>
                                <g class="robot-cuerpo-total">
                                    <g class="brazo-izq">
                                        <path d="M 112 284 C 96 304 88 352 94 396 C 106 372 115 332 116 293 Z" fill="#ffffff" stroke="#b8cae6" stroke-width="3" stroke-linejoin="round" />
                                        <path d="M 102 316 Q 95 350 97 380" fill="none" stroke="#4682eb" stroke-width="4" stroke-linecap="round" />
                                    </g>
                                    <g class="brazo-der">
                                        <path d="M 248 284 C 264 304 272 352 266 396 C 254 372 245 332 244 293 Z" fill="#ffffff" stroke="#b8cae6" stroke-width="3" stroke-linejoin="round" />
                                        <path d="M 258 316 Q 265 350 263 380" fill="none" stroke="#4682eb" stroke-width="4" stroke-linecap="round" />
                                    </g>
                                    <g class="robot-cuerpo">
                                        <path d="M 126 276 Q 180 272 234 276 C 238 330 228 422 180 422 C 132 422 122 330 126 276 Z" fill="#ffffff" stroke="#b8cae6" stroke-width="3" />
                                        <path d="M 225 280 C 230 340 218 410 175 414 C 215 426 244 365 242 278 Z" fill="#dbe6f7" opacity="0.7" clip-path="url(#clip-cuerpo-cat)" />
                                        <path d="M 164 323 H 196 A 6 6 0 0 1 202 329 V 332 A 4 4 0 0 0 202 340 V 343 A 6 6 0 0 1 196 349 H 164 A 6 6 0 0 1 158 343 V 340 A 4 4 0 0 0 158 332 V 329 A 6 6 0 0 1 164 323 Z" fill="#0d1015" />
                                        <rect x="168" y="330" width="24" height="4.5" rx="2.25" fill="#6aa2f8" />
                                        <rect x="168" y="338" width="16" height="4.5" rx="2.25" fill="#6aa2f8" />
                                    </g>
                                    <g class="robot-cabeza">
                                        <rect x="118" y="136" width="124" height="118" rx="38" fill="#ffffff" stroke="#b8cae6" stroke-width="3" />
                                        <path d="M 232 145 C 238 205 224 244 150 248 L 245 258 L 245 140 Z" fill="#dbe6f7" opacity="0.65" clip-path="url(#clip-cabeza-cat)" />
                                        <rect x="136" y="166" width="88" height="58" rx="26" fill="#0d1015" />
                                        <g class="ojos-normal">
                                            <ellipse cx="162" cy="193" rx="9" ry="12" fill="#9bc3ff" />
                                            <ellipse cx="159" cy="188" rx="3" ry="4" fill="#ffffff" />
                                            <ellipse cx="198" cy="192" rx="9" ry="12" fill="#9bc3ff" />
                                            <ellipse cx="195" cy="187" rx="3" ry="4" fill="#ffffff" />
                                        </g>
                                        <g class="ojos-feliz">
                                            <path d="M 151 196 A 10 10 0 0 1 171 196" fill="none" stroke="#9bc3ff" stroke-width="5.5" stroke-linecap="round" />
                                            <path d="M 189 195 A 10 10 0 0 1 209 195" fill="none" stroke="#9bc3ff" stroke-width="5.5" stroke-linecap="round" />
                                        </g>
                                        <path d="M 173 206 Q 180 213 187 206" fill="none" stroke="#6aa2f8" stroke-width="3.5" stroke-linecap="round" />
                                        <path d="M 104 186 C 102 102 258 102 256 186" fill="none" stroke="#4682eb" stroke-width="8" stroke-linecap="round" />
                                        <rect x="92" y="170" width="20" height="52" rx="10" fill="#4682eb" transform="rotate(-4 102 196)" />
                                        <rect x="248" y="170" width="20" height="52" rx="10" fill="#4682eb" transform="rotate(4 258 196)" />
                                        <path d="M 102 218 C 106 254 134 260 156 256" fill="none" stroke="#4682eb" stroke-width="5.5" stroke-linecap="round" />
                                        <rect x="148" y="249" width="24" height="12" rx="6" fill="#4682eb" transform="rotate(-4 160 255)" />
                                    </g>
                                </g>
                            </svg>
                            <p class="catalogo-mascot-caption" id="toto-catalogo-texto">Agrega nuevos servicios TI para organizar los tickets desde el primer paso.</p>
                        </div>

                        <div class="catalogo-panel-centrado is-draggable" draggable="true" data-card-key="cat-form">
                            <span class="drag-grip" aria-hidden="true">⋮⋮</span>
                            <form id="cat-servicio" action="acciones/crear_servicio.php" method="POST" class="caja-catalogo paso-vista" data-catalogo-label="Servicio TI">
                                <?= campoCsrf() ?>
                                <h3>Nuevo Servicio TI</h3>
                                <div class="grupo-input">
                                    <label for="nom_servicio">Nombre del Servicio</label>
                                    <input type="text" id="nom_servicio" name="nombre_servicio" maxlength="100" required>
                                </div>
                                <div class="grupo-input">
                                    <label for="desc_servicio">Descripción</label>
                                    <input type="text" id="desc_servicio" name="descripcion_servicio">
                                </div>
                                <button type="submit">Agregar Servicio</button>
                            </form>

                            <form id="cat-categoria" action="acciones/crear_categoria.php" method="POST" class="caja-catalogo paso-vista oculto" data-catalogo-label="Categoría">
                                <?= campoCsrf() ?>
                                <h3>Nueva Categoría de Incidencia</h3>
                                <div class="grupo-input">
                                    <label for="cat_id_servicio">Servicio Asociado</label>
                                    <select id="cat_id_servicio" name="id_servicio" required>
                                        <option value="" disabled selected>Seleccionar servicio...</option>
                                        <?php foreach ($servicios as $srv): ?>
                                            <option value="<?= (int)$srv['id'] ?>">
                                                <?= e($srv['nombre']) ?>
                                            </option>
                                        <?php endforeach; ?>
                                    </select>
                                </div>
                                <div class="grupo-input">
                                    <label for="nom_categoria">Nombre de Categoría</label>
                                    <input type="text" id="nom_categoria" name="nombre_categoria" maxlength="100" required>
                                </div>
                                <button type="submit">Agregar Categoría</button>
                            </form>

                            <form id="cat-prioridad" action="acciones/crear_prioridad.php" method="POST" class="caja-catalogo paso-vista oculto" data-catalogo-label="Prioridad">
                                <?= campoCsrf() ?>
                                <h3>Nivel de Prioridad</h3>
                                <div class="grupo-input">
                                    <label for="nom_prioridad">Nombre (Ej. Crítica, Alta)</label>
                                    <input type="text" id="nom_prioridad" name="nombre_prioridad" maxlength="30" required>
                                </div>
                                <div class="grupo-input">
                                    <label for="tiempo_sla">Tiempo de Respuesta (Horas)</label>
                                    <input type="number" id="tiempo_sla" name="horas_sla" min="1" max="720" required>
                                </div>
                                <div class="grupo-input">
                                    <label for="color_prioridad">Color Identificador</label>
                                    <input type="color" id="color_prioridad" name="color_prioridad" value="#2563EB" required>
                                </div>
                                <button type="submit">Agregar Prioridad</button>
                            </form>

                            <form id="cat-estado" action="acciones/crear_estado.php" method="POST" class="caja-catalogo paso-vista oculto" data-catalogo-label="Estado">
                                <?= campoCsrf() ?>
                                <h3>Estado de Ticket</h3>
                                <div class="grupo-input">
                                    <label for="nom_estado">Nombre del Estado</label>
                                    <input type="text" id="nom_estado" name="nombre_estado" maxlength="50" required>
                                </div>
                                <button type="submit">Agregar Estado</button>
                            </form>
                        </div>
                    </div>

                    <div class="catalogos-existentes-wrap">
                        <div class="catalogo-lista-card paso-vista" id="cat-list-servicio" data-catalogo-list="cat-servicio">
                            <div class="catalogo-lista-head">
                                <h3>Servicios TI Registrados</h3>
                                <span class="mini-stat-pill"><?= count($servicios) ?> registro(s)</span>
                            </div>
                            <div class="tabla-contenedor">
                                <table class="tabla-datos">
                                    <thead>
                                        <tr>
                                            <th>ID</th>
                                            <th>Servicio</th>
                                            <th>Descripción</th>
                                            <th>Estado</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php foreach ($servicios as $srv): ?>
                                            <tr>
                                                <td><?= (int)$srv['id'] ?></td>
                                                <td><strong><?= e($srv['nombre']) ?></strong></td>
                                                <td><?= e($srv['descripcion'] ?? '—') ?></td>
                                                <td><span class="badge-estado <?= (($srv['estado'] ?? 'Activo') === 'Activo') ? 'badge-estado--resuelto' : 'badge-estado--abierto' ?>"><?= e($srv['estado'] ?? 'Activo') ?></span></td>
                                            </tr>
                                        <?php endforeach; ?>
                                    </tbody>
                                </table>
                            </div>
                        </div>

                        <div class="catalogo-lista-card paso-vista oculto" id="cat-list-categoria" data-catalogo-list="cat-categoria">
                            <div class="catalogo-lista-head">
                                <h3>Categorías Registradas</h3>
                                <span class="mini-stat-pill"><?= count($categorias) ?> registro(s)</span>
                            </div>
                            <div class="tabla-contenedor">
                                <table class="tabla-datos">
                                    <thead>
                                        <tr>
                                            <th>ID</th>
                                            <th>Categoría</th>
                                            <th>Servicio Asociado</th>
                                            <th>Descripción</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php foreach ($categorias as $cat): ?>
                                            <tr>
                                                <td><?= (int)$cat['id'] ?></td>
                                                <td><strong><?= e($cat['nombre']) ?></strong></td>
                                                <td><?= e($cat['servicio_nombre'] ?? '') ?></td>
                                                <td><?= e($cat['descripcion'] ?? '—') ?></td>
                                            </tr>
                                        <?php endforeach; ?>
                                    </tbody>
                                </table>
                            </div>
                        </div>

                        <div class="catalogo-lista-card paso-vista oculto" id="cat-list-prioridad" data-catalogo-list="cat-prioridad">
                            <div class="catalogo-lista-head">
                                <h3>Niveles de Prioridad y SLA</h3>
                                <span class="mini-stat-pill"><?= count($prioridades) ?> registro(s)</span>
                            </div>
                            <div class="tabla-contenedor">
                                <table class="tabla-datos">
                                    <thead>
                                        <tr>
                                            <th>ID</th>
                                            <th>Nivel</th>
                                            <th>Tiempo SLA</th>
                                            <th>Color</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php foreach ($prioridades as $prio): ?>
                                            <tr>
                                                <td><?= (int)$prio['id'] ?></td>
                                                <td><strong><?= e($prio['nivel']) ?></strong></td>
                                                <td><?= (int)$prio['tiempoResolucionHoras'] ?> horas</td>
                                                <td>
                                                    <span class="color-swatch-pill">
                                                        <span class="color-swatch-dot" style="background: <?= e($prio['color'] ?? '#2563EB') ?>;"></span>
                                                        <code><?= e($prio['color'] ?? '') ?></code>
                                                    </span>
                                                </td>
                                            </tr>
                                        <?php endforeach; ?>
                                    </tbody>
                                </table>
                            </div>
                        </div>

                        <div class="catalogo-lista-card paso-vista oculto" id="cat-list-estado" data-catalogo-list="cat-estado">
                            <div class="catalogo-lista-head">
                                <h3>Estados del Ciclo de Ticket</h3>
                                <span class="mini-stat-pill"><?= count($estados) ?> registro(s)</span>
                            </div>
                            <div class="tabla-contenedor">
                                <table class="tabla-datos">
                                    <thead>
                                        <tr>
                                            <th>ID</th>
                                            <th>Nombre del Estado</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php foreach ($estados as $est): ?>
                                            <tr>
                                                <td><?= (int)$est['id'] ?></td>
                                                <td><span class="badge-estado <?= $claseEstadoBadge((string)$est['nombre']) ?>"><?= e($est['nombre']) ?></span></td>
                                            </tr>
                                        <?php endforeach; ?>
                                    </tbody>
                                </table>
                            </div>
                        </div>
                    </div>
                </section>

                <section id="modulo-usuarios" class="vista-modulo vista-modulo--superficie oculto">
                    <div class="modulo-header-centrado">
                        <h2>Gestión de Usuarios y Roles</h2>
                        <p class="modulo-subtitulo">Administra el personal registrado o crea una nueva cuenta.</p>
                    </div>

                    <div id="usuarios-paso-lista" class="paso-vista">
                        <div class="paso-acciones-top">
                            <div class="mini-stats-strip" style="margin-bottom: 0;">
                                <span class="mini-stat-pill">Total: <strong><?= count($usuarios) ?></strong></span>
                                <span class="mini-stat-pill mini-stat-pill--ok">Activos: <strong><?= $usuariosActivosCount ?></strong></span>
                                <span class="mini-stat-pill mini-stat-pill--warn">Inactivos: <strong><?= max(0, count($usuarios) - $usuariosActivosCount) ?></strong></span>
                            </div>
                            <button type="button" class="btn-primario" id="btn-nuevo-usuario">+ Nuevo Usuario</button>
                        </div>

                        <div class="barra-filtros-tabla" id="barra-filtros-usuarios">
                            <div class="chips-filtro" role="group" aria-label="Filtrar usuarios por rol">
                                <button type="button" class="chip-filtro activo" data-rol-filtro="todos">Todos</button>
                                <?php foreach ($roles as $rolItem): ?>
                                    <button type="button" class="chip-filtro" data-rol-filtro="<?= e(mb_strtolower(trim((string)$rolItem['nombre']))) ?>"><?= e($rolItem['nombre']) ?></button>
                                <?php endforeach; ?>
                            </div>
                            <div class="buscador-tabla-wrap">
                                <input type="search" id="filtro-usuarios-input" class="input-filtro-tabla" placeholder="Buscar nombre o correo...">
                                <span class="contador-filas" id="contador-usuarios"><?= count($usuarios) ?> de <?= count($usuarios) ?></span>
                            </div>
                        </div>

                        <p class="tabla-scroll-hint" aria-hidden="true">← Desliza la tabla para ver más columnas →</p>

                        <div class="tabla-contenedor">
                            <table class="tabla-datos">
                                <thead>
                                    <tr>
                                        <th>ID</th>
                                        <th>Usuario</th>
                                        <th>Correo</th>
                                        <th>Rol</th>
                                        <th>Estado</th>
                                        <th>Acción</th>
                                    </tr>
                                </thead>
                                <tbody id="tabla-personal">
                                    <?php if (!empty($usuarios)): ?>
                                        <?php foreach ($usuarios as $u): ?>
                                            <?php
                                                $uNom = trim(($u['nombre'] ?? '') . ' ' . ($u['apellido'] ?? ''));
                                                $uPartes = preg_split('/\s+/', $uNom) ?: ['U'];
                                                $uIni = '';
                                                foreach (array_slice($uPartes, 0, 2) as $p) {
                                                    $uIni .= mb_strtoupper(mb_substr($p, 0, 1));
                                                }
                                                $uActivo = ($u['estado'] ?? '') === 'Activo';
                                            ?>
                                            <tr data-usuario-row data-rol-nombre="<?= e(mb_strtolower(trim((string)($u['rol'] ?? '')))) ?>">
                                                <td><?= (int)$u['id'] ?></td>
                                                <td>
                                                    <div class="usuario-celda">
                                                        <span class="usuario-avatar-mini" aria-hidden="true"><?= e($uIni !== '' ? $uIni : 'U') ?></span>
                                                        <span><?= e($uNom) ?></span>
                                                    </div>
                                                </td>
                                                <td><?= e($u['email'] ?? '') ?></td>
                                                <td><span class="badge-rol-tabla"><?= e($u['rol'] ?? '') ?></span></td>
                                                <td>
                                                    <span class="badge-estado <?= $uActivo ? 'badge-estado--resuelto' : 'badge-estado--abierto' ?>">
                                                        <?= e($u['estado'] ?? '') ?>
                                                    </span>
                                                </td>
                                                <td>
                                                    <form action="acciones/cambiar_estado_usuario.php" method="POST">
                                                        <?= campoCsrf() ?>
                                                        <input type="hidden" name="id_usuario" value="<?= (int)$u['id'] ?>">
                                                        <button type="submit" class="<?= $uActivo ? 'btn-tabla-desactivar' : 'btn-tabla-activar' ?>">
                                                            <?= $uActivo ? 'Desactivar' : 'Activar' ?>
                                                        </button>
                                                    </form>
                                                </td>
                                            </tr>
                                        <?php endforeach; ?>
                                    <?php else: ?>
                                        <tr><td colspan="6">No hay usuarios registrados.</td></tr>
                                    <?php endif; ?>
                                </tbody>
                            </table>
                        </div>
                    </div>

                    <div id="usuarios-paso-form" class="paso-vista oculto">
                        <div class="paso-acciones-top">
                            <button type="button" class="btn-secundario" id="btn-volver-usuarios">← Volver a usuarios</button>
                        </div>

                        <div class="tarjeta-centrada-form">
                            <h3>Registrar Nuevo Usuario</h3>
                            <form action="acciones/crear_usuario.php" method="POST">
                                <?= campoCsrf() ?>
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
                                        <label for="usu_clave">Contraseña (mín. 8 caracteres)</label>
                                        <input type="password" id="usu_clave" name="password" minlength="8" required>
                                    </div>
                                    <div class="grupo-input">
                                        <label for="usu_rol">Rol en el Sistema</label>
                                        <select id="usu_rol" name="id_rol" required>
                                            <?php foreach ($roles as $rolItem): ?>
                                                <option value="<?= (int)$rolItem['id'] ?>">
                                                    <?= e($rolItem['nombre']) ?>
                                                </option>
                                            <?php endforeach; ?>
                                        </select>
                                    </div>
                                </div>
                                <button type="submit" class="btn-primario">Registrar Usuario</button>
                            </form>
                        </div>
                    </div>

                    <div class="catalogos-existentes-wrap">
                        <div class="catalogo-lista-card paso-vista" id="cat-list-servicio" data-catalogo-list="cat-servicio">
                            <div class="catalogo-lista-head">
                                <h3>Servicios TI Registrados</h3>
                                <span class="mini-stat-pill"><?= count($servicios) ?> registro(s)</span>
                            </div>
                            <div class="tabla-contenedor">
                                <table class="tabla-datos">
                                    <thead>
                                        <tr>
                                            <th>ID</th>
                                            <th>Servicio</th>
                                            <th>Descripción</th>
                                            <th>Estado</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php foreach ($servicios as $srv): ?>
                                            <tr>
                                                <td><?= (int)$srv['id'] ?></td>
                                                <td><strong><?= e($srv['nombre']) ?></strong></td>
                                                <td><?= e($srv['descripcion'] ?? '—') ?></td>
                                                <td><span class="badge-estado <?= (($srv['estado'] ?? 'Activo') === 'Activo') ? 'badge-estado--resuelto' : 'badge-estado--abierto' ?>"><?= e($srv['estado'] ?? 'Activo') ?></span></td>
                                            </tr>
                                        <?php endforeach; ?>
                                    </tbody>
                                </table>
                            </div>
                        </div>

                        <div class="catalogo-lista-card paso-vista oculto" id="cat-list-categoria" data-catalogo-list="cat-categoria">
                            <div class="catalogo-lista-head">
                                <h3>Categorías Registradas</h3>
                                <span class="mini-stat-pill"><?= count($categorias) ?> registro(s)</span>
                            </div>
                            <div class="tabla-contenedor">
                                <table class="tabla-datos">
                                    <thead>
                                        <tr>
                                            <th>ID</th>
                                            <th>Categoría</th>
                                            <th>Servicio Asociado</th>
                                            <th>Descripción</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php foreach ($categorias as $cat): ?>
                                            <tr>
                                                <td><?= (int)$cat['id'] ?></td>
                                                <td><strong><?= e($cat['nombre']) ?></strong></td>
                                                <td><?= e($cat['servicio_nombre'] ?? '') ?></td>
                                                <td><?= e($cat['descripcion'] ?? '—') ?></td>
                                            </tr>
                                        <?php endforeach; ?>
                                    </tbody>
                                </table>
                            </div>
                        </div>

                        <div class="catalogo-lista-card paso-vista oculto" id="cat-list-prioridad" data-catalogo-list="cat-prioridad">
                            <div class="catalogo-lista-head">
                                <h3>Niveles de Prioridad y SLA</h3>
                                <span class="mini-stat-pill"><?= count($prioridades) ?> registro(s)</span>
                            </div>
                            <div class="tabla-contenedor">
                                <table class="tabla-datos">
                                    <thead>
                                        <tr>
                                            <th>ID</th>
                                            <th>Nivel</th>
                                            <th>Tiempo SLA</th>
                                            <th>Color</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php foreach ($prioridades as $prio): ?>
                                            <tr>
                                                <td><?= (int)$prio['id'] ?></td>
                                                <td><strong><?= e($prio['nivel']) ?></strong></td>
                                                <td><?= (int)$prio['tiempoResolucionHoras'] ?> horas</td>
                                                <td>
                                                    <span class="color-swatch-pill">
                                                        <span class="color-swatch-dot" style="background: <?= e($prio['color'] ?? '#2563EB') ?>;"></span>
                                                        <code><?= e($prio['color'] ?? '') ?></code>
                                                    </span>
                                                </td>
                                            </tr>
                                        <?php endforeach; ?>
                                    </tbody>
                                </table>
                            </div>
                        </div>

                        <div class="catalogo-lista-card paso-vista oculto" id="cat-list-estado" data-catalogo-list="cat-estado">
                            <div class="catalogo-lista-head">
                                <h3>Estados del Ciclo de Ticket</h3>
                                <span class="mini-stat-pill"><?= count($estados) ?> registro(s)</span>
                            </div>
                            <div class="tabla-contenedor">
                                <table class="tabla-datos">
                                    <thead>
                                        <tr>
                                            <th>ID</th>
                                            <th>Nombre del Estado</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php foreach ($estados as $est): ?>
                                            <tr>
                                                <td><?= (int)$est['id'] ?></td>
                                                <td><span class="badge-estado <?= $claseEstadoBadge((string)$est['nombre']) ?>"><?= e($est['nombre']) ?></span></td>
                                            </tr>
                                        <?php endforeach; ?>
                                    </tbody>
                                </table>
                            </div>
                        </div>
                    </div>
                </section>
            <?php endif; ?>

            <?php if ($esAdmin || $esSupervisor): ?>
                <section id="modulo-historial" class="vista-modulo vista-modulo--superficie oculto">
                    <div class="modulo-header-centrado">
                        <h2>Historial de Estados de Tickets</h2>
                        <p class="modulo-subtitulo">Bitácora inmutable de registros, asignaciones, resoluciones y cierres del sistema.</p>
                    </div>

                    <div class="filtros-auditoria">
                        <form id="form-filtros-auditoria" onsubmit="return false;" class="filtros-auditoria-grid">
                            <input type="search" id="auditoria-texto" placeholder="Buscar por código, usuario o acción..." aria-label="Buscar en historial">
                            <input type="date" id="auditoria-fecha-inicio" name="fecha_inicio" aria-label="Fecha inicio">
                            <input type="date" id="auditoria-fecha-fin" name="fecha_fin" aria-label="Fecha fin">
                            <button type="submit">Filtrar</button>
                            <button type="button" class="btn-secundario" id="btn-limpiar-auditoria">Limpiar</button>
                        </form>
                    </div>

                    <p class="tabla-scroll-hint" aria-hidden="true">← Desliza la tabla para ver más columnas →</p>

                    <div class="tabla-contenedor">
                        <table class="tabla-datos">
                            <thead>
                                <tr>
                                    <th>Fecha / Hora</th>
                                    <th>Usuario / Técnico</th>
                                    <th>Ticket</th>
                                    <th>Acción Realizada</th>
                                    <th>Transición de Estado</th>
                                </tr>
                            </thead>
                            <tbody id="tabla-auditoria">
                                <?php if (!empty($historial)): ?>
                                    <?php foreach ($historial as $h): ?>
                                        <tr>
                                            <td class="celda-nowrap"><?= e($h['hora_creacion'] ?? '') ?></td>
                                            <td><?= e($h['usuario_nombre'] ?? '') ?></td>
                                            <td class="celda-nowrap"><strong><?= e($h['codigo_ticket'] ?? '') ?></strong></td>
                                            <td><?= e($h['comentario_cambio'] ?? '') ?></td>
                                            <td class="celda-nowrap">
                                                <span class="badge-estado <?= $claseEstadoBadge((string)($h['estado_anterior'] ?? '')) ?>"><?= e($h['estado_anterior'] ?? '') ?></span>
                                                <span aria-hidden="true"> → </span>
                                                <span class="badge-estado <?= $claseEstadoBadge((string)($h['estado_nuevo'] ?? '')) ?>"><?= e($h['estado_nuevo'] ?? '') ?></span>
                                            </td>
                                        </tr>
                                    <?php endforeach; ?>
                                <?php else: ?>
                                    <tr><td colspan="5">Sin registros de historial recientes.</td></tr>
                                <?php endif; ?>
                            </tbody>
                        </table>
                    </div>
                </section>
            <?php endif; ?>

        </main>
    </div>

    <!-- Modales interactivos del panel -->
    <dialog id="modal-busqueda" class="panel-dialog">
        <h3>Búsqueda de Incidencias</h3>
        <p id="mensaje-busqueda">Escribe un código, asunto o servicio para ubicar tus tickets.</p>
        <div id="resultados-busqueda-lista" class="resultados-busqueda-lista"></div>
        <button type="button" class="btn-primario" onclick="document.getElementById('modal-busqueda').close();" style="width: 100%;">Cerrar</button>
    </dialog>

    <?php
        $totoPopoverImg = ($abiertos === 0 && $resueltos > 0)
            ? 'assets/img/toto-feliz.png'
            : ($abiertos > 0 ? 'assets/img/robot-cuerpo-completo.png' : 'assets/img/toto-asistente.png');
        $totoPopoverTitulo = ($abiertos === 0 && $resueltos > 0)
            ? '¡Todo al día, ' . $primerNombre . '!'
            : 'Hola, soy TOTO';
        $totoPopoverTexto = $abiertos > 0
            ? "Tienes {$abiertos} ticket(s) abiertos esperando atención. Haz clic en el botón para ir directo."
            : 'Estoy aquí para guiarte en tu gestión operativa de tickets.';
        $totoCtaModulo = ($esAdmin || $esTecnico) ? 'modulo-tecnico' : $moduloTicketsPrincipal;
        $totoCtaTexto  = ($esAdmin || $esTecnico) ? 'Ir a Atención de Tickets' : 'Ir a Mis Tickets';
        if ($esSupervisor) {
            $totoCtaModulo = 'modulo-supervisor';
            $totoCtaTexto  = 'Ir a Bandeja';
        }
    ?>
    <div class="toto-widget" id="toto-panel-widget">
        <div id="toto-idle-bubble" class="toto-speech-bubble oculto-colapsado" role="status" aria-live="polite" aria-hidden="true">
            <span class="toto-speech-icon" aria-hidden="true">
                <svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="10"></circle><line x1="12" y1="16" x2="12" y2="12"></line><line x1="12" y1="8" x2="12.01" y2="8"></line></svg>
            </span>
            <p class="toto-speech-text" id="toto-idle-bubble-text">¿Necesitas una mano? Haz clic en TOTO o arrástrame donde prefieras.</p>
            <button type="button" class="toto-speech-close" id="btn-cerrar-toto-idle" aria-label="Cerrar sugerencia">&times;</button>
        </div>

        <div class="toto-popover oculto" id="toto-panel-popover" role="dialog" aria-label="Guía rápida TOTO">
            <div class="toto-popover-top">
                <img src="<?= htmlspecialchars(asset_url($totoPopoverImg), ENT_QUOTES, 'UTF-8') ?>" alt="TOTO" class="toto-popover-img">
                <div>
                    <p class="toto-popover-title"><?= e($totoPopoverTitulo) ?></p>
                    <p class="toto-popover-text"><?= e($totoPopoverTexto) ?></p>
                </div>
            </div>
            <div class="toto-popover-actions">
                <button type="button" class="toto-popover-close" id="btn-cerrar-toto">Cerrar</button>
                <button type="button" class="btn-primario" id="btn-toto-ir" data-goto-module="<?= e($totoCtaModulo) ?>">
                    <?= e($totoCtaTexto) ?>
                </button>
            </div>
        </div>

        <button type="button" class="toto-fab" id="btn-toto-fab" aria-expanded="false" aria-controls="toto-panel-popover" title="Clic para guía rápida o arrastra para mover">
            <img src="<?= htmlspecialchars(asset_url('assets/img/ayuda-bot.png'), ENT_QUOTES, 'UTF-8') ?>" alt="Abrir guía TOTO">
        </button>
    </div>

    <?php if ($flashError !== null): ?>
        <?= render_toto_error(
            $flashError['tipo'],
            $flashError['titulo'],
            $flashError['mensaje'],
            $flashError['badge'],
            'modal'
        ) ?>
    <?php endif; ?>

    <script>
        window.HELPDESK_TICKETS = <?= json_encode($tickets, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_UNESCAPED_UNICODE) ?>;
    </script>
    <script src="<?= htmlspecialchars(asset_url('assets/js/theme.js'), ENT_QUOTES, 'UTF-8') ?>"></script>
    <script src="<?= htmlspecialchars(asset_url('assets/js/app.js'), ENT_QUOTES, 'UTF-8') ?>"></script>
    <script src="<?= htmlspecialchars(asset_url('assets/js/toto-errores.js'), ENT_QUOTES, 'UTF-8') ?>"></script>
</body>
</html>
