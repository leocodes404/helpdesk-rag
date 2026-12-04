<?php
// views/erp/panel.php - Panel dinámico y centrado dividido por roles (IA sin modificar)
$rolId     = (int)($_SESSION['usuario_rol_id'] ?? 1);
$rolNombre = $_SESSION['usuario_rol_nombre'] ?? 'Solicitante';
$rolNorm   = strtolower(trim($rolNombre));

$esAdmin       = $esAdmin ?? (($rolId === 4) || in_array($rolNorm, ['administrador', 'admin'], true));
$esSupervisor  = $esSupervisor ?? (($rolId === 2) || in_array($rolNorm, ['supervisor', 'supervisor de soporte'], true));
$esTecnico     = $esTecnico ?? (($rolId === 3) || in_array($rolNorm, ['tecnico', 'técnico', 'tecnico ti', 'técnico ti'], true));
$esSolicitante = $esSolicitante ?? (($rolId === 1) || in_array($rolNorm, ['solicitante'], true));

if (!$esAdmin && !$esSupervisor && !$esTecnico && !$esSolicitante) {
    $esSolicitante = true;
}

$m             = $metricas ?? ['abiertos' => 0, 'en_proceso' => 0, 'resueltos' => 0];
$abiertos      = (int)($m['abiertos'] ?? 0);
$enProceso     = (int)($m['en_proceso'] ?? 0);
$resueltos     = (int)($m['resueltos'] ?? 0);
$totalTickets  = $abiertos + $enProceso + $resueltos;

$pctAbiertos  = $totalTickets > 0 ? round(($abiertos / $totalTickets) * 100) : 0;
$pctProceso   = $totalTickets > 0 ? round(($enProceso / $totalTickets) * 100) : 0;
$pctResueltos = $totalTickets > 0 ? max(0, 100 - $pctAbiertos - $pctProceso) : 0;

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
    if (in_array($norm, ['en atencion', 'en atención', 'en proceso', 'asignado', 'en espera de usuario'], true)) {
        return 'badge-estado--proceso';
    }
    return 'badge-estado--resuelto';
};

$renderFiltroTabla = static function (string $tbodyId, string $placeholder): void {
    ?>
    <div class="barra-filtros-tabla" data-tabla-filtro="<?= htmlspecialchars($tbodyId, ENT_QUOTES, 'UTF-8') ?>">
        <div class="chips-filtro" role="group" aria-label="Filtrar por estado">
            <button type="button" class="chip-filtro activo" data-estado="todos">Todos</button>
            <button type="button" class="chip-filtro" data-estado="abierto">Abiertos</button>
            <button type="button" class="chip-filtro" data-estado="proceso">En Proceso</button>
            <button type="button" class="chip-filtro" data-estado="resuelto">Resueltos</button>
        </div>
        <div class="buscador-tabla-wrap">
            <input type="search" class="input-filtro-tabla" placeholder="<?= htmlspecialchars($placeholder, ENT_QUOTES, 'UTF-8') ?>">
            <span class="contador-filas">0 de 0</span>
        </div>
    </div>
    <?php
};

$renderDashboard = static function (array $cfg) use (
    $abiertos,
    $enProceso,
    $resueltos,
    $totalTickets,
    $pctAbiertos,
    $pctProceso,
    $pctResueltos,
    $tickets,
    $primerNombre,
    $rolNombre,
    $moduloTicketsPrincipal,
    $claseEstadoBadge
): void {
    $recientes = array_slice($tickets ?? [], 0, 4);
    ?>
    <section id="<?= htmlspecialchars($cfg['id'], ENT_QUOTES, 'UTF-8') ?>" class="vista-modulo">
        <div class="modulo-header-centrado">
            <span class="modulo-pill"><?= htmlspecialchars($rolNombre, ENT_QUOTES, 'UTF-8') ?> · Panel en vivo</span>
            <h2><span id="saludo-dinamico">Bienvenido</span>, <?= htmlspecialchars($primerNombre, ENT_QUOTES, 'UTF-8') ?></h2>
            <p class="modulo-subtitulo"><?= htmlspecialchars($cfg['subtitulo'], ENT_QUOTES, 'UTF-8') ?></p>

            <div class="dashboard-acciones-rapidas">
                <button type="button" class="btn-primario" data-goto-module="<?= htmlspecialchars($moduloTicketsPrincipal, ENT_QUOTES, 'UTF-8') ?>">
                    <span><?= htmlspecialchars($cfg['cta_texto'], ENT_QUOTES, 'UTF-8') ?></span>
                    <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                        <line x1="5" y1="12" x2="19" y2="12"></line>
                        <polyline points="12 5 19 12 12 19"></polyline>
                    </svg>
                </button>
                <a href="index.php?ruta=ticket" class="btn-secundario">Registrar Nuevo Ticket</a>
                <a href="index.php?ruta=seguimiento" class="btn-secundario">Seguimiento Público</a>
            </div>
        </div>

        <div class="tarjetas-metricas">
            <div class="tarjeta tarjeta--abiertos tarjeta-interactiva" role="button" tabindex="0"
                 data-goto-module="<?= htmlspecialchars($moduloTicketsPrincipal, ENT_QUOTES, 'UTF-8') ?>"
                 data-filter-estado="abierto">
                <span class="tarjeta-icono" aria-hidden="true">
                    <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                        <circle cx="12" cy="12" r="10"></circle>
                        <polyline points="12 6 12 12 16 14"></polyline>
                    </svg>
                </span>
                <h3><?= htmlspecialchars($cfg['label_abiertos'], ENT_QUOTES, 'UTF-8') ?></h3>
                <p class="cifra" <?= !empty($cfg['ids_admin']) ? 'id="total-abiertos"' : '' ?> data-count="<?= $abiertos ?>"><?= $abiertos ?></p>
                <span class="tarjeta-meta"><?= $pctAbiertos ?>% del total · Ver</span>
            </div>

            <div class="tarjeta tarjeta--proceso tarjeta-interactiva" role="button" tabindex="0"
                 data-goto-module="<?= htmlspecialchars($moduloTicketsPrincipal, ENT_QUOTES, 'UTF-8') ?>"
                 data-filter-estado="proceso">
                <span class="tarjeta-icono" aria-hidden="true">
                    <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                        <path d="M12 2v4M12 18v4M4.93 4.93l2.83 2.83M16.24 16.24l2.83 2.83M2 12h4M18 12h4M4.93 19.07l2.83-2.83M16.24 7.76l2.83-2.83"></path>
                    </svg>
                </span>
                <h3><?= htmlspecialchars($cfg['label_proceso'], ENT_QUOTES, 'UTF-8') ?></h3>
                <p class="cifra" <?= !empty($cfg['ids_admin']) ? 'id="total-proceso"' : '' ?> data-count="<?= $enProceso ?>"><?= $enProceso ?></p>
                <span class="tarjeta-meta"><?= $pctProceso ?>% del total · Ver</span>
            </div>

            <div class="tarjeta tarjeta--resueltos tarjeta-interactiva" role="button" tabindex="0"
                 data-goto-module="<?= htmlspecialchars($moduloTicketsPrincipal, ENT_QUOTES, 'UTF-8') ?>"
                 data-filter-estado="resuelto">
                <span class="tarjeta-icono" aria-hidden="true">
                    <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                        <path d="M22 11.08V12a10 10 0 1 1-5.93-9.14"></path>
                        <polyline points="22 4 12 14.01 9 11.01"></polyline>
                    </svg>
                </span>
                <h3><?= htmlspecialchars($cfg['label_resueltos'], ENT_QUOTES, 'UTF-8') ?></h3>
                <p class="cifra" <?= !empty($cfg['ids_admin']) ? 'id="total-resueltos"' : '' ?> data-count="<?= $resueltos ?>"><?= $resueltos ?></p>
                <span class="tarjeta-meta"><?= $pctResueltos ?>% del total · Ver</span>
            </div>

            <?php if (!empty($cfg['incluir_ia'])): ?>
            <div class="tarjeta tarjeta--ia tarjeta-interactiva" role="button" tabindex="0" data-goto-module="modulo-tecnico">
                <span class="tarjeta-icono" aria-hidden="true">
                    <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                        <path d="m12 3-1.9 5.8a2 2 0 0 1-1.3 1.3L3 12l5.8 1.9a2 2 0 0 1 1.3 1.3L12 21l1.9-5.8a2 2 0 0 1 1.3-1.3L21 12l-5.8-1.9a2 2 0 0 1-1.3-1.3L12 3Z"></path>
                    </svg>
                </span>
                <h3>Efectividad IA (RAG)</h3>
                <p class="cifra" id="metrica-ia" data-count="94.2" data-suffix="%">94.2%</p>
                <span class="tarjeta-meta">Asistente activo</span>
            </div>
            <?php endif; ?>
        </div>

        <div class="dashboard-detalle-grid">
            <div class="cuadro-dinamico">
                <div class="cuadro-dinamico-header">
                    <h3>Distribución de Estados</h3>
                    <span class="cuadro-badge"><?= $totalTickets ?> ticket(s)</span>
                </div>

                <div class="barra-distribucion" aria-label="Proporción de tickets por estado">
                    <?php if ($totalTickets > 0): ?>
                        <div class="barra-seg barra-seg--abiertos" style="width: <?= $pctAbiertos ?>%;" title="Abiertos: <?= $pctAbiertos ?>%"></div>
                        <div class="barra-seg barra-seg--proceso" style="width: <?= $pctProceso ?>%;" title="En Proceso: <?= $pctProceso ?>%"></div>
                        <div class="barra-seg barra-seg--resueltos" style="width: <?= $pctResueltos ?>%;" title="Resueltos: <?= $pctResueltos ?>%"></div>
                    <?php else: ?>
                        <div class="barra-seg barra-seg--proceso" style="width: 100%; opacity: 0.25;"></div>
                    <?php endif; ?>
                </div>

                <div class="leyenda-distribucion">
                    <div class="leyenda-item">
                        <span class="leyenda-label"><span class="leyenda-dot" style="background:#f59e0b;"></span>Abiertos</span>
                        <span class="leyenda-valor"><?= $abiertos ?></span>
                    </div>
                    <div class="leyenda-item">
                        <span class="leyenda-label"><span class="leyenda-dot" style="background:#3b82f6;"></span>En Atención</span>
                        <span class="leyenda-valor"><?= $enProceso ?></span>
                    </div>
                    <div class="leyenda-item">
                        <span class="leyenda-label"><span class="leyenda-dot" style="background:#10b981;"></span>Resueltos</span>
                        <span class="leyenda-valor"><?= $resueltos ?></span>
                    </div>
                </div>
            </div>

            <div class="cuadro-dinamico">
                <div class="cuadro-dinamico-header">
                    <h3>Actividad Reciente</h3>
                    <button type="button" class="cuadro-badge" data-goto-module="<?= htmlspecialchars($moduloTicketsPrincipal, ENT_QUOTES, 'UTF-8') ?>" style="cursor:pointer;">
                        Ver todos →
                    </button>
                </div>

                <?php if (!empty($recientes)): ?>
                    <div class="lista-recientes">
                        <?php foreach ($recientes as $t): ?>
                            <?php $estadoTxt = (string)($t['estado'] ?? 'Registrado'); ?>
                            <div class="item-reciente" role="button" tabindex="0"
                                 data-goto-module="<?= htmlspecialchars($moduloTicketsPrincipal, ENT_QUOTES, 'UTF-8') ?>">
                                <div class="item-reciente-info">
                                    <span class="item-reciente-codigo"><?= htmlspecialchars($t['codigo_ticket'] ?? '', ENT_QUOTES, 'UTF-8') ?></span>
                                    <span class="item-reciente-titulo"><?= htmlspecialchars($t['titulo'] ?? ($t['servicio'] ?? 'Incidencia'), ENT_QUOTES, 'UTF-8') ?></span>
                                    <span class="item-reciente-sub"><?= htmlspecialchars($t['servicio'] ?? '', ENT_QUOTES, 'UTF-8') ?> · <?= htmlspecialchars($t['horaCreacion'] ?? '', ENT_QUOTES, 'UTF-8') ?></span>
                                </div>
                                <span class="badge-estado <?= $claseEstadoBadge($estadoTxt) ?>">
                                    <?= htmlspecialchars($estadoTxt, ENT_QUOTES, 'UTF-8') ?>
                                </span>
                            </div>
                        <?php endforeach; ?>
                    </div>
                <?php else: ?>
                    <div class="estado-vacio-recientes">
                        No hay tickets registrados todavía para mostrar actividad reciente.
                    </div>
                <?php endif; ?>
            </div>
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
    <title>Panel de Control - HelpDesk RAG</title>
    <link rel="icon" type="image/png" href="assets/img/logo-icono.png">

    <!-- Script Anti-FOUC para mantener el tema elegido sin parpadeos -->
    <script>
        (function() {
            const saved = localStorage.getItem('helpdesk-theme');
            const theme = saved || (window.matchMedia('(prefers-color-scheme: dark)').matches ? 'dark' : 'light');
            document.documentElement.setAttribute('data-theme', theme);
        })();
    </script>

    <link rel="stylesheet" href="assets/css/theme.css?v=20261204b">
    <link rel="stylesheet" href="assets/css/panel.css?v=20261204a">
</head>
<body class="erp-layout"
      data-rol="<?= htmlspecialchars($rolNorm, ENT_QUOTES, 'UTF-8') ?>"
      data-modulo-tickets="<?= htmlspecialchars($moduloTicketsPrincipal, ENT_QUOTES, 'UTF-8') ?>">

    <div class="sidebar-backdrop" id="sidebar-backdrop" aria-hidden="true"></div>

    <aside class="barra-lateral" id="barra-lateral">
        <div class="logo-erp">
            <a href="index.php?ruta=inicio" class="logo-erp-link" title="Ir a HelpDesk RAG">
                <img src="assets/img/LogoTitulo.png" alt="HelpDesk RAG" class="logo-light">
                <img src="assets/img/LogoTitulo-dark.png" alt="HelpDesk RAG" class="logo-dark">
            </a>
            <span class="rol-badge" id="rol-actual"><?= htmlspecialchars($rolNombre, ENT_QUOTES, 'UTF-8') ?></span>
        </div>

        <nav class="menu-navegacion" aria-label="Menú del panel">
            <ul>
                <?php if ($esSolicitante): ?>
                    <li>
                        <a href="#modulo-dashboard-solicitante" class="nav-link activo">
                            <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><rect x="3" y="3" width="7" height="9" rx="1"></rect><rect x="14" y="3" width="7" height="5" rx="1"></rect><rect x="14" y="12" width="7" height="9" rx="1"></rect><rect x="3" y="16" width="7" height="5" rx="1"></rect></svg>
                            <span>Mi Dashboard</span>
                        </a>
                    </li>
                    <li>
                        <a href="#modulo-mis-tickets" class="nav-link">
                            <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"></path><polyline points="14 2 14 8 20 8"></polyline><line x1="16" y1="13" x2="8" y2="13"></line><line x1="16" y1="17" x2="8" y2="17"></line></svg>
                            <span>Mis Tickets</span>
                            <span class="nav-count-pill"><?= count($tickets ?? []) ?></span>
                        </a>
                    </li>
                <?php endif; ?>

                <?php if ($esSupervisor): ?>
                    <li>
                        <a href="#modulo-dashboard-supervisor" class="nav-link activo">
                            <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><rect x="3" y="3" width="7" height="9" rx="1"></rect><rect x="14" y="3" width="7" height="5" rx="1"></rect><rect x="14" y="12" width="7" height="9" rx="1"></rect><rect x="3" y="16" width="7" height="5" rx="1"></rect></svg>
                            <span>Dashboard Supervisor</span>
                        </a>
                    </li>
                    <li>
                        <a href="#modulo-supervisor" class="nav-link">
                            <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><polyline points="22 12 16 12 14 15 10 15 8 12 2 12"></polyline><path d="M5.45 5.11 2 12v6a2 2 0 0 0 2 2h16a2 2 0 0 0 2-2v-6l-3.45-6.89A2 2 0 0 0 16.76 4H7.24a2 2 0 0 0-1.79 1.11z"></path></svg>
                            <span>Bandeja y Asignación</span>
                            <span class="nav-count-pill"><?= count($tickets ?? []) ?></span>
                        </a>
                    </li>
                    <li>
                        <a href="#modulo-historial" class="nav-link">
                            <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="10"></circle><polyline points="12 6 12 12 16 14"></polyline></svg>
                            <span>Historial y Auditoría</span>
                        </a>
                    </li>
                <?php endif; ?>

                <?php if ($esTecnico): ?>
                    <li>
                        <a href="#modulo-dashboard-tecnico" class="nav-link activo">
                            <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><rect x="3" y="3" width="7" height="9" rx="1"></rect><rect x="14" y="3" width="7" height="5" rx="1"></rect><rect x="14" y="12" width="7" height="9" rx="1"></rect><rect x="3" y="16" width="7" height="5" rx="1"></rect></svg>
                            <span>Dashboard Técnico</span>
                        </a>
                    </li>
                    <li>
                        <a href="#modulo-tecnico" class="nav-link">
                            <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M14.7 6.3a1 1 0 0 0 0 1.4l1.6 1.6a1 1 0 0 0 1.4 0l3.77-3.77a6 6 0 0 1-7.94 7.94l-6.91 6.91a2.12 2.12 0 0 1-3-3l6.91-6.91a6 6 0 0 1 7.94-7.94l-3.76 3.76z"></path></svg>
                            <span>Mis Tickets y Asistente IA</span>
                            <span class="nav-count-pill"><?= count($tickets ?? []) ?></span>
                        </a>
                    </li>
                    <li>
                        <a href="#modulo-conocimiento" class="nav-link">
                            <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M4 19.5A2.5 2.5 0 0 1 6.5 17H20"></path><path d="M6.5 2H20v20H6.5A2.5 2.5 0 0 1 4 19.5v-15A2.5 2.5 0 0 1 6.5 2z"></path></svg>
                            <span>Base de Conocimiento</span>
                        </a>
                    </li>
                <?php endif; ?>

                <?php if ($esAdmin): ?>
                    <li>
                        <a href="#modulo-dashboard-admin" class="nav-link activo">
                            <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><rect x="3" y="3" width="7" height="9" rx="1"></rect><rect x="14" y="3" width="7" height="5" rx="1"></rect><rect x="14" y="12" width="7" height="9" rx="1"></rect><rect x="3" y="16" width="7" height="5" rx="1"></rect></svg>
                            <span>Dashboard General</span>
                        </a>
                    </li>
                    <li>
                        <a href="#modulo-supervisor" class="nav-link">
                            <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><polyline points="22 12 16 12 14 15 10 15 8 12 2 12"></polyline><path d="M5.45 5.11 2 12v6a2 2 0 0 0 2 2h16a2 2 0 0 0 2-2v-6l-3.45-6.89A2 2 0 0 0 16.76 4H7.24a2 2 0 0 0-1.79 1.11z"></path></svg>
                            <span>Bandeja y Asignación</span>
                            <span class="nav-count-pill"><?= count($tickets ?? []) ?></span>
                        </a>
                    </li>
                    <li>
                        <a href="#modulo-tecnico" class="nav-link">
                            <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="m12 3-1.9 5.8a2 2 0 0 1-1.3 1.3L3 12l5.8 1.9a2 2 0 0 1 1.3 1.3L12 21l1.9-5.8a2 2 0 0 1 1.3-1.3L21 12l-5.8-1.9a2 2 0 0 1-1.3-1.3L12 3Z"></path></svg>
                            <span>Atención y Asistente IA</span>
                        </a>
                    </li>
                    <li>
                        <a href="#modulo-conocimiento" class="nav-link">
                            <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M4 19.5A2.5 2.5 0 0 1 6.5 17H20"></path><path d="M6.5 2H20v20H6.5A2.5 2.5 0 0 1 4 19.5v-15A2.5 2.5 0 0 1 6.5 2z"></path></svg>
                            <span>Base de Conocimiento</span>
                        </a>
                    </li>
                    <li>
                        <a href="#modulo-catalogos" class="nav-link">
                            <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><line x1="8" y1="6" x2="21" y2="6"></line><line x1="8" y1="12" x2="21" y2="12"></line><line x1="8" y1="18" x2="21" y2="18"></line><line x1="3" y1="6" x2="3.01" y2="6"></line><line x1="3" y1="12" x2="3.01" y2="12"></line><line x1="3" y1="18" x2="3.01" y2="18"></line></svg>
                            <span>Servicios y Categorías</span>
                        </a>
                    </li>
                    <li>
                        <a href="#modulo-usuarios" class="nav-link">
                            <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M17 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"></path><circle cx="9" cy="7" r="4"></circle><path d="M23 21v-2a4 4 0 0 0-3-3.87"></path><path d="M16 3.13a4 4 0 0 1 0 7.75"></path></svg>
                            <span>Usuarios y Roles</span>
                        </a>
                    </li>
                    <li>
                        <a href="#modulo-historial" class="nav-link">
                            <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="10"></circle><polyline points="12 6 12 12 16 14"></polyline></svg>
                            <span>Historial y Auditoría</span>
                        </a>
                    </li>
                <?php endif; ?>
            </ul>
        </nav>

        <div class="pie-barra">
            <a href="index.php?ruta=inicio" class="btn-portal-secundario">Portal Público</a>
            <form action="index.php" method="GET">
                <input type="hidden" name="ruta" value="logout">
                <button type="submit" class="btn-salir">Cerrar Sesión</button>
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

                <div class="buscador-rapido">
                    <form action="index.php" method="GET" id="form-buscador-rapido">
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
                <button type="button" class="theme-toggle-btn theme-pill-switch" aria-label="Cambiar entre modo claro y oscuro" aria-pressed="false" title="Cambiar tema">
                    <span class="theme-switch-thumb" aria-hidden="true">
                        <svg class="theme-icon-sun" width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round">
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
                        <svg class="theme-icon-moon" width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round">
                            <path d="M21 12.79A9 9 0 1 1 11.21 3 7 7 0 0 0 21 12.79z"></path>
                        </svg>
                    </span>
                    <span class="theme-switch-text">Light Mode</span>
                </button>

                <div class="datos-sesion">
                    <span class="avatar-usuario" aria-hidden="true"><?= htmlspecialchars($iniciales, ENT_QUOTES, 'UTF-8') ?></span>
                    <span id="nombre-usuario"><?= htmlspecialchars($nombreUsuario, ENT_QUOTES, 'UTF-8') ?></span>
                </div>
            </div>
        </header>

        <main class="contenedor-modulos">
            <?php if (!empty($panelExito)): ?>
                <div class="panel-alerta panel-alerta-exito" role="status">
                    <div class="panel-alerta-izq">
                        <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2"><polyline points="20 6 9 17 4 12"></polyline></svg>
                        <span><?= htmlspecialchars($panelExito, ENT_QUOTES, 'UTF-8') ?></span>
                    </div>
                    <button type="button" class="panel-alerta-cerrar" aria-label="Cerrar alerta">&times;</button>
                </div>
            <?php endif; ?>

            <?php if (!empty($panelError)): ?>
                <div class="panel-alerta panel-alerta-error" role="alert">
                    <div class="panel-alerta-izq">
                        <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2"><circle cx="12" cy="12" r="10"></circle><line x1="12" y1="8" x2="12" y2="12"></line><line x1="12" y1="16" x2="12.01" y2="16"></line></svg>
                        <span><?= htmlspecialchars($panelError, ENT_QUOTES, 'UTF-8') ?></span>
                    </div>
                    <button type="button" class="panel-alerta-cerrar" aria-label="Cerrar alerta">&times;</button>
                </div>
            <?php endif; ?>

            <?php if ($esSolicitante): ?>
                <?php $renderDashboard([
                    'id'              => 'modulo-dashboard-solicitante',
                    'subtitulo'       => 'Monitorea el estado de tus solicitudes registradas y accede rápido a tus tickets activos.',
                    'cta_texto'       => 'Ver Mis Tickets',
                    'label_abiertos'  => 'Pendientes / Abiertos',
                    'label_proceso'   => 'En Atención',
                    'label_resueltos' => 'Resueltos',
                    'incluir_ia'      => false,
                    'ids_admin'       => false,
                ]); ?>

                <!-- MIS TICKETS (SOLICITANTE) -->
                <section id="modulo-mis-tickets" class="vista-modulo oculto">
                    <div class="modulo-header-centrado">
                        <span class="modulo-pill">Historial personal</span>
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
                                        <tr data-ticket-row data-estado="<?= htmlspecialchars($estadoTxt, ENT_QUOTES, 'UTF-8') ?>">
                                            <td><strong><?= htmlspecialchars($t['codigo_ticket'] ?? '', ENT_QUOTES, 'UTF-8') ?></strong></td>
                                            <td><?= htmlspecialchars($t['horaCreacion'] ?? '', ENT_QUOTES, 'UTF-8') ?></td>
                                            <td><?= htmlspecialchars($t['servicio'] ?? '', ENT_QUOTES, 'UTF-8') ?></td>
                                            <td><?= htmlspecialchars($t['categoria'] ?? '', ENT_QUOTES, 'UTF-8') ?></td>
                                            <td><?= htmlspecialchars($t['titulo'] ?? '', ENT_QUOTES, 'UTF-8') ?></td>
                                            <td><span class="badge-estado <?= $claseEstadoBadge($estadoTxt) ?>"><?= htmlspecialchars($estadoTxt, ENT_QUOTES, 'UTF-8') ?></span></td>
                                        </tr>
                                    <?php endforeach; ?>
                                <?php else: ?>
                                    <tr><td colspan="6">No tienes tickets registrados aún.</td></tr>
                                <?php endif; ?>
                            </tbody>
                        </table>
                    </div>
                </section>
            <?php endif; ?>

            <?php if ($esSupervisor): ?>
                <?php $renderDashboard([
                    'id'              => 'modulo-dashboard-supervisor',
                    'subtitulo'       => 'Supervisa la carga de soporte, asigna técnicos rápidamente y controla los tiempos de atención.',
                    'cta_texto'       => 'Ir a Bandeja de Asignación',
                    'label_abiertos'  => 'Por Asignar / Abiertos',
                    'label_proceso'   => 'En Proceso',
                    'label_resueltos' => 'Resueltos',
                    'incluir_ia'      => false,
                    'ids_admin'       => false,
                ]); ?>
            <?php endif; ?>

            <?php if ($esTecnico): ?>
                <?php $renderDashboard([
                    'id'              => 'modulo-dashboard-tecnico',
                    'subtitulo'       => 'Revisa tus incidencias asignadas y apóyate en el asistente RAG para resolverlas más rápido.',
                    'cta_texto'       => 'Atender Mis Tickets',
                    'label_abiertos'  => 'Asignados Pendientes',
                    'label_proceso'   => 'En Proceso',
                    'label_resueltos' => 'Resueltos',
                    'incluir_ia'      => false,
                    'ids_admin'       => false,
                ]); ?>
            <?php endif; ?>

            <?php if ($esAdmin): ?>
                <?php $renderDashboard([
                    'id'              => 'modulo-dashboard-admin',
                    'subtitulo'       => 'Vista integral del rendimiento de soporte, distribución de tickets y efectividad del asistente RAG.',
                    'cta_texto'       => 'Gestionar Bandeja',
                    'label_abiertos'  => 'Tickets Abiertos',
                    'label_proceso'   => 'En Proceso',
                    'label_resueltos' => 'Resueltos',
                    'incluir_ia'      => true,
                    'ids_admin'       => true,
                ]); ?>
            <?php endif; ?>

            <?php if ($esAdmin || $esSupervisor): ?>
                <section id="modulo-supervisor" class="vista-modulo oculto">
                    <div class="modulo-header-centrado">
                        <span class="modulo-pill">Supervisión operativa</span>
                        <h2>Gestión y Asignación de Incidencias</h2>
                        <p class="modulo-subtitulo">Filtra incidencias en vivo y asigna el técnico y la prioridad correspondiente.</p>
                    </div>

                    <?php $renderFiltroTabla('lista-tickets-pendientes', 'Buscar código, solicitante o servicio...'); ?>

                    <div class="tabla-contenedor">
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
                                        <?php $estadoTxt = (string)($t['estado'] ?? ''); ?>
                                        <tr data-ticket-row data-estado="<?= htmlspecialchars($estadoTxt, ENT_QUOTES, 'UTF-8') ?>">
                                            <td><strong><?= htmlspecialchars($t['codigo_ticket'] ?? '', ENT_QUOTES, 'UTF-8') ?></strong></td>
                                            <td><?= htmlspecialchars($t['horaCreacion'] ?? '', ENT_QUOTES, 'UTF-8') ?></td>
                                            <td><?= htmlspecialchars($t['email_solicitante'] ?? '', ENT_QUOTES, 'UTF-8') ?></td>
                                            <td><?= htmlspecialchars($t['servicio'] ?? '', ENT_QUOTES, 'UTF-8') ?></td>
                                            <td><?= htmlspecialchars($t['categoria'] ?? '', ENT_QUOTES, 'UTF-8') ?></td>
                                            <td><?= htmlspecialchars($t['prioridad'] ?? '', ENT_QUOTES, 'UTF-8') ?></td>
                                            <td><span class="badge-estado <?= $claseEstadoBadge($estadoTxt) ?>"><?= htmlspecialchars($estadoTxt, ENT_QUOTES, 'UTF-8') ?></span></td>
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
                    </div>
                </section>
            <?php endif; ?>

            <?php if ($esAdmin || $esTecnico): ?>
                <section id="modulo-tecnico" class="vista-modulo oculto">
                    <div class="modulo-header-centrado">
                        <span class="modulo-pill">Mesa de soporte</span>
                        <h2>Atención de Tickets y Asistente RAG</h2>
                        <p class="modulo-subtitulo">Haz clic en cualquier ticket de la lista para cargar su detalle en el panel de resolución.</p>
                    </div>

                    <?php if (($esTecnico || $esAdmin) && !empty($tickets)): ?>
                        <?php $renderFiltroTabla('tabla-tickets-asignados', 'Filtrar ticket por código, solicitante o asunto...'); ?>

                        <div class="tabla-contenedor" style="margin-bottom: 24px;">
                            <table class="tabla-datos">
                                <thead>
                                    <tr>
                                        <th>Código</th>
                                        <th>Solicitante</th>
                                        <th>Servicio</th>
                                        <th>Asunto</th>
                                        <th>Estado</th>
                                        <th>Acción</th>
                                    </tr>
                                </thead>
                                <tbody id="tabla-tickets-asignados">
                                    <?php foreach ($tickets as $t): ?>
                                        <?php $estadoTxt = (string)($t['estado'] ?? ''); ?>
                                        <tr class="fila-ticket-seleccionable"
                                            data-ticket-row
                                            data-estado="<?= htmlspecialchars($estadoTxt, ENT_QUOTES, 'UTF-8') ?>"
                                            data-ticket-id="<?= (int)($t['id'] ?? 1) ?>"
                                            data-ticket-codigo="<?= htmlspecialchars($t['codigo_ticket'] ?? '', ENT_QUOTES, 'UTF-8') ?>"
                                            data-ticket-solicitante="<?= htmlspecialchars($t['email_solicitante'] ?? '', ENT_QUOTES, 'UTF-8') ?>"
                                            data-ticket-servicio="<?= htmlspecialchars($t['servicio'] ?? '', ENT_QUOTES, 'UTF-8') ?>"
                                            data-ticket-descripcion="<?= htmlspecialchars($t['descripcion'] ?? ($t['titulo'] ?? ''), ENT_QUOTES, 'UTF-8') ?>">
                                            <td><strong><?= htmlspecialchars($t['codigo_ticket'] ?? '', ENT_QUOTES, 'UTF-8') ?></strong></td>
                                            <td><?= htmlspecialchars($t['email_solicitante'] ?? '', ENT_QUOTES, 'UTF-8') ?></td>
                                            <td><?= htmlspecialchars($t['servicio'] ?? '', ENT_QUOTES, 'UTF-8') ?></td>
                                            <td><?= htmlspecialchars($t['titulo'] ?? '', ENT_QUOTES, 'UTF-8') ?></td>
                                            <td><span class="badge-estado <?= $claseEstadoBadge($estadoTxt) ?>"><?= htmlspecialchars($estadoTxt, ENT_QUOTES, 'UTF-8') ?></span></td>
                                            <td><button type="button">Atender</button></td>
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
                    <div class="modulo-header-centrado">
                        <span class="modulo-pill">Documentación indexada</span>
                        <h2>Base de Conocimiento (Fuentes para RAG)</h2>
                        <p class="modulo-subtitulo">Registra manuales, procedimientos y soluciones previas para enriquecer las respuestas.</p>
                    </div>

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

                    <div class="tabla-contenedor">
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
                    </div>
                </section>
            <?php endif; ?>

            <?php if ($esAdmin): ?>
                <section id="modulo-catalogos" class="vista-modulo oculto">
                    <div class="modulo-header-centrado">
                        <span class="modulo-pill">Parámetros del sistema</span>
                        <h2>Configuración de Servicios, Categorías, Prioridades y Estados</h2>
                        <p class="modulo-subtitulo">Administra los catálogos maestros utilizados en la clasificación y atención de tickets.</p>
                    </div>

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
                    <div class="modulo-header-centrado">
                        <span class="modulo-pill">Control de accesos</span>
                        <h2>Gestión de Usuarios y Roles</h2>
                        <p class="modulo-subtitulo">Registra nuevo personal y habilita o deshabilita cuentas de acceso al panel.</p>
                    </div>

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

                    <div class="tabla-contenedor">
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
                                            <td>
                                                <span class="badge-estado <?= (($u['estado'] ?? '') === 'Activo') ? 'badge-estado--resuelto' : 'badge-estado--abierto' ?>">
                                                    <?= htmlspecialchars($u['estado'] ?? '', ENT_QUOTES, 'UTF-8') ?>
                                                </span>
                                            </td>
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
                    </div>
                </section>
            <?php endif; ?>

            <?php if ($esAdmin || $esSupervisor): ?>
                <section id="modulo-historial" class="vista-modulo oculto">
                    <div class="modulo-header-centrado">
                        <span class="modulo-pill">Trazabilidad</span>
                        <h2>Historial de Tickets y Auditoría del Sistema</h2>
                        <p class="modulo-subtitulo">Consulta la bitácora reciente de asignaciones, cambios de estado y diagnósticos.</p>
                    </div>

                    <div class="filtros-auditoria">
                        <form action="#" method="GET" class="fila-campos" onsubmit="event.preventDefault(); document.getElementById('modal-operacion').showModal();">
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

                    <div class="tabla-contenedor">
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
                                            <td><strong><?= htmlspecialchars($h['codigo_ticket'] ?? '', ENT_QUOTES, 'UTF-8') ?></strong></td>
                                            <td><?= htmlspecialchars($h['comentario_cambio'] ?? '', ENT_QUOTES, 'UTF-8') ?></td>
                                            <td>-</td>
                                        </tr>
                                    <?php endforeach; ?>
                                <?php else: ?>
                                    <tr><td colspan="5">Sin registros de auditoría recientes.</td></tr>
                                <?php endif; ?>
                            </tbody>
                        </table>
                    </div>
                </section>
            <?php endif; ?>

        </main>
    </div>

    <!-- Modales interactivos del panel -->
    <dialog id="modal-operacion" class="panel-dialog">
        <h3>Operación Registrada</h3>
        <p>La acción ha sido procesada en el panel.</p>
        <button type="button" class="btn-primario" onclick="document.getElementById('modal-operacion').close();" style="width: 100%;">Aceptar</button>
    </dialog>

    <dialog id="modal-busqueda" class="panel-dialog">
        <h3>Búsqueda de Incidencias</h3>
        <p id="mensaje-busqueda">Para consultar un ticket en tiempo real use el módulo de Seguimiento Público o la bandeja correspondiente.</p>
        <div id="resultados-busqueda-lista" class="resultados-busqueda-lista"></div>
        <button type="button" class="btn-primario" onclick="document.getElementById('modal-busqueda').close();" style="width: 100%;">Cerrar</button>
    </dialog>

    <dialog id="modal-sin-adjunto" class="panel-dialog">
        <h3>Evidencias de la Incidencia</h3>
        <p>Revisa los archivos asociados al ticket en el directorio <code>uploads/</code>.</p>
        <button type="button" class="btn-primario" onclick="document.getElementById('modal-sin-adjunto').close();" style="width: 100%;">Cerrar</button>
    </dialog>

    <script>
        window.HELPDESK_TICKETS = <?= json_encode($tickets ?? [], JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_UNESCAPED_UNICODE) ?>;
    </script>
    <script src="assets/js/theme.js?v=20261204b"></script>
    <script src="assets/js/app.js?v=20261204a"></script>
</body>
</html>
