<?php
// index.php - Landing Page Pública (Versión 2.0.0 - Arquitectura Cliente-Servidor)
require_once __DIR__ . '/includes/seguridad.php';
registrarManejadoresGlobales();
iniciarSesionSegura();
$sesionActiva = !empty($_SESSION['usuario_id']);
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>HelpDesk - Gestión de Tickets y Soporte TI (v2.0.0)</title>
    <link rel="icon" type="image/png" href="assets/img/LogoHelpDesk.png">

    <!-- Script Anti-FOUC para prevenir parpadeo de tema -->
    <script>
        (function() {
            const saved = localStorage.getItem('helpdesk-theme');
            const theme = saved || (window.matchMedia('(prefers-color-scheme: dark)').matches ? 'dark' : 'light');
            document.documentElement.setAttribute('data-theme', theme);
        })();
    </script>

    <!-- Sistema Global de Temas y Estilos de la Landing -->
    <link rel="stylesheet" href="assets/css/theme.css?v=20261204c">
    <link rel="stylesheet" href="assets/css/landing.css?v=20261207a">
</head>
<body class="landing-body landing-single-screen" id="top">

    <!-- NAVBAR CORPORATIVO -->
    <header class="rs-navbar-wrapper">
        <div class="rs-topbar-grid">
            <div class="rs-topbar-left">
                <a href="index.php" class="rs-brand-titulo" title="HelpDesk RAG">
                    <img src="assets/img/LogoTitulo.png" alt="HelpDesk RAG" class="logo-light">
                    <img src="assets/img/LogoTitulo-dark.png" alt="HelpDesk RAG" class="logo-dark">
                </a>
            </div>

            <nav class="rs-topbar-right" aria-label="Navegación principal">
                <div class="rs-navbar-actions">
                    <button type="button" class="theme-toggle-btn rs-theme-btn" aria-label="Cambiar tema claro u oscuro" aria-pressed="false" title="Cambiar tema claro u oscuro">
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

                    <a href="seguimiento.php" class="rs-btn rs-btn-secondary rs-nav-register">Consultar Ticket</a>
                    <a href="ticket.php" class="rs-btn rs-btn-secondary rs-nav-register">Registrar Ticket</a>
                    <span class="rs-nav-divider" aria-hidden="true"></span>
                    <?php if ($sesionActiva): ?>
                        <a href="panel.php" class="rs-btn rs-btn-primary rs-nav-login">
                            <span>Ir al Panel</span>
                            <svg class="btn-arrow" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                <line x1="5" y1="12" x2="19" y2="12"></line>
                                <polyline points="12 5 19 12 12 19"></polyline>
                            </svg>
                        </a>
                    <?php else: ?>
                        <a href="login.php" class="rs-btn rs-btn-primary rs-nav-login">
                            <span>Ingresar</span>
                            <svg class="btn-arrow" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                <line x1="5" y1="12" x2="19" y2="12"></line>
                                <polyline points="12 5 19 12 12 19"></polyline>
                            </svg>
                        </a>
                    <?php endif; ?>
                </div>
            </nav>
        </div>
    </header>

    <!-- ESCENARIO ÚNICO 100VH CON CARRUSEL HORIZONTAL DE 8 VISTAS -->
    <main class="rs-hero-section rs-stage-fullscreen" id="rs-stage-root" data-active-slide="0">
        <div class="rs-hero-banner rs-hero-banner-full">
            <div class="rs-hero-banner-overlay" aria-hidden="true"></div>

            <div class="rs-container rs-hero-banner-inner rs-stage-inner">
                <div class="rs-slides-viewport" id="rs-slides-viewport" aria-live="polite">

                    <!-- SLIDE 0: PORTADA PRINCIPAL -->
                    <section class="rs-hero-slide is-active" data-slide="0" aria-label="Inicio" aria-hidden="false">
                        <div class="rs-hero-steam-grid">
                            <div class="rs-hero-steam-left">
                                <div class="rs-hero-status-pill">
                                    <span class="live-dot" aria-hidden="true"></span>
                                    <span>Soporte Técnico Institucional &middot; UNS - EPISI &middot; v2.0.0</span>
                                </div>

                                <div class="rs-hero-brand-row">
                                    <img src="assets/img/LogoHelpDesk.png" alt="Logo HelpDesk RAG" class="rs-hero-logo-img">
                                    <span class="rs-hero-brand-name">HelpDesk <span class="rs-brand-rag">RAG</span></span>
                                </div>

                                <h1 class="rs-hero-title">
                                    Resolvemos tus problemas técnicos rápido, <span class="text-gradient">sin vueltas ni largas esperas</span>
                                </h1>

                                <p class="rs-hero-card-sub">
                                    Reporta fallas de correo, red o equipos en segundos, recibe un código de seguimiento y consulta el avance de tu atención TI en tiempo real.
                                </p>

                                <div class="rs-hero-cta-row">
                                    <a href="ticket.php" class="rs-btn rs-btn-primary rs-btn-lg">
                                        <span>Registrar Ticket</span>
                                        <svg class="btn-arrow" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                            <line x1="5" y1="12" x2="19" y2="12"></line>
                                            <polyline points="12 5 19 12 12 19"></polyline>
                                        </svg>
                                    </a>
                                    <a href="seguimiento.php" class="rs-btn rs-btn-secondary rs-btn-lg">
                                        <span>Consultar Ticket</span>
                                    </a>
                                </div>

                                <div class="rs-hero-trust-row" aria-label="Ventajas del servicio">
                                    <span class="rs-hero-trust-item">
                                        <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><polyline points="20 6 9 17 4 12"></polyline></svg>
                                        Sin registro previo
                                    </span>
                                    <span class="rs-hero-trust-item">
                                        <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><polyline points="20 6 9 17 4 12"></polyline></svg>
                                        Código único TCK-XXXX
                                    </span>
                                    <span class="rs-hero-trust-item">
                                        <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><polyline points="20 6 9 17 4 12"></polyline></svg>
                                        Evidencias adjuntas ≤ 5 MB
                                    </span>
                                </div>
                            </div>
                        </div>
                    </section>

                    <!-- SLIDE 1: CÓMO TE AYUDAMOS (3 PASOS) -->
                    <section class="rs-hero-slide" data-slide="1" data-anim="cascade" aria-label="Cómo te ayudamos" aria-hidden="true" inert>
                        <div class="rs-slide-panel">
                            <div class="rs-slide-head">
                                <span class="rs-badge rs-badge-brand">EN 3 PASOS SIMPLES</span>
                                <h2>Cómo te ayudamos</h2>
                                <p>Reportar y resolver una falla tecnológica ahora es rápido, claro y sin trámites.</p>
                            </div>

                            <div class="rs-steps-grid rs-slide-steps">
                                <div class="rs-pillar-card rs-step-card">
                                    <div class="rs-step-top">
                                        <span class="rs-step-number" aria-hidden="true">1</span>
                                        <div class="rs-pillar-icon">
                                            <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">
                                                <path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"></path>
                                                <polyline points="14 2 14 8 20 8"></polyline>
                                                <line x1="12" y1="18" x2="12" y2="12"></line>
                                                <line x1="9" y1="15" x2="15" y2="15"></line>
                                            </svg>
                                        </div>
                                    </div>
                                    <h3 class="rs-pillar-title">Reportas en segundos</h3>
                                    <p class="rs-pillar-desc">Escribes qué falla y adjuntas una captura o PDF, sin crear cuentas.</p>
                                    <span class="rs-step-tag">Paso 01 &middot; Registro ágil</span>
                                </div>

                                <div class="rs-pillar-card rs-step-card">
                                    <div class="rs-step-top">
                                        <span class="rs-step-number" aria-hidden="true">2</span>
                                        <div class="rs-pillar-icon">
                                            <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">
                                                <polygon points="13 2 3 14 12 14 11 22 21 10 12 10 13 2"></polygon>
                                            </svg>
                                        </div>
                                    </div>
                                    <h3 class="rs-pillar-title">Triaje y asignación</h3>
                                    <p class="rs-pillar-desc">Supervisión clasifica tu prioridad y asigna el caso al técnico indicado.</p>
                                    <span class="rs-step-tag">Paso 02 &middot; Control SLA</span>
                                </div>

                                <div class="rs-pillar-card rs-step-card">
                                    <div class="rs-step-top">
                                        <span class="rs-step-number" aria-hidden="true">3</span>
                                        <div class="rs-pillar-icon">
                                            <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">
                                                <path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z"></path>
                                                <polyline points="9 12 11 14 15 10"></polyline>
                                            </svg>
                                        </div>
                                    </div>
                                    <h3 class="rs-pillar-title">Solución documentada</h3>
                                    <p class="rs-pillar-desc">El técnico registra diagnóstico y solución aplicada con historial auditable.</p>
                                    <span class="rs-step-tag">Paso 03 &middot; Trazabilidad</span>
                                </div>
                            </div>
                        </div>
                    </section>

                    <!-- SLIDE 2: ATENCIÓN SIN DEMORAS -->
                    <section class="rs-hero-slide" data-slide="2" data-anim="split" aria-label="Atención sin demoras" aria-hidden="true" inert>
                        <div class="rs-slide-panel">
                            <div class="rs-feature-row rs-slide-feature-row">
                                <div class="rs-feature-content rs-split-left">
                                    <span class="rs-badge rs-badge-brand">TRIAJE Y SEGUIMIENTO</span>
                                    <h2 class="rs-feature-title">Atención sin demoras</h2>
                                    <p class="rs-feature-desc">
                                        Centralizamos las incidencias por servicio, categoría y SLA, con historial inmutable de estados y consulta pública en tiempo real.
                                    </p>
                                    <a href="seguimiento.php" class="rs-btn rs-btn-primary">
                                        <span>Consultar estado de ticket</span>
                                        <span aria-hidden="true">&rarr;</span>
                                    </a>
                                </div>

                                <div class="rs-mockup-supervisor-table rs-split-right">
                                    <div class="rs-mockup-table-head">
                                        <h4>Bandeja de Incidencias Pendientes</h4>
                                        <span class="rs-badge rs-badge-subtle">ACTIVOS</span>
                                    </div>
                                    <table class="rs-ui-table">
                                        <thead>
                                            <tr>
                                                <th>Código</th>
                                                <th>Servicio</th>
                                                <th>Prioridad</th>
                                                <th>Estado</th>
                                            </tr>
                                        </thead>
                                        <tbody>
                                            <tr>
                                                <td class="rs-nowrap"><strong class="rs-table-code">TCK-0004</strong></td>
                                                <td>Cuentas y Accesos</td>
                                                <td><span class="rs-priority-badge rs-priority-high">Alta</span></td>
                                                <td class="rs-nowrap"><span class="rs-ui-badge badge-status-atencion">En Atención</span></td>
                                            </tr>
                                            <tr>
                                                <td class="rs-nowrap"><strong class="rs-table-code">TCK-0001</strong></td>
                                                <td>Cuentas y Accesos</td>
                                                <td><span class="rs-priority-badge rs-priority-medium">Media</span></td>
                                                <td class="rs-nowrap"><span class="rs-ui-badge badge-status-registrado">Registrado</span></td>
                                            </tr>
                                            <tr>
                                                <td class="rs-nowrap"><strong class="rs-table-code">TCK-0008</strong></td>
                                                <td>Correo Institucional</td>
                                                <td><span class="rs-priority-badge rs-priority-low">Media</span></td>
                                                <td class="rs-nowrap"><span class="rs-ui-badge badge-status-resuelto">Resuelto</span></td>
                                            </tr>
                                        </tbody>
                                    </table>
                                </div>
                            </div>
                        </div>
                    </section>

                    <!-- SLIDE 3: PROYECCIÓN VISUAL DEL MÓDULO DE ASISTENTE IA (EN CONSTRUCCIÓN) -->
                    <section class="rs-hero-slide" data-slide="3" data-anim="rag-reveal" aria-label="Asistente IA (Próximamente)" aria-hidden="true" inert>
                        <div class="rs-slide-panel rs-rag-shell">
                            <div class="rs-rag-topbar">
                                <div class="rs-rag-title-bar">
                                    <span class="live-dot" aria-hidden="true"></span>
                                    <span>Asistente Inteligente de Soporte</span>
                                    <span class="rs-ui-badge badge-status-registrado">En construcción · Próximamente</span>
                                </div>
                            </div>

                            <div class="rs-rag-body rs-rag-view active" id="rag-view-live">
                                <div class="rs-rag-col-left">
                                    <div>
                                        <div class="rs-rag-meta-row">
                                            <span class="rs-rag-id">FASE SIGUIENTE</span>
                                            <span class="rs-rag-section-label" style="margin-bottom: 0;">Proyección del módulo IA</span>
                                        </div>
                                        <h3 class="rs-rag-ticket-title">Asistente IA — Módulo en construcción</h3>
                                        <p class="rs-rag-quote">
                                            "En esta versión 2.0.0 (Cliente-Servidor) operan al 100 % el registro, triaje, resolución técnica, catálogos, usuarios y auditoría. La asistencia inteligente se integrará en la siguiente fase."
                                        </p>

                                        <div class="rs-rag-section-label">Alcance planificado</div>
                                        <div class="rs-dot-tags">
                                            <span class="rs-dot-tag"><span class="rs-dot-6 is-blue"></span>Sugerencia de diagnóstico</span>
                                            <span class="rs-dot-tag"><span class="rs-dot-6 is-teal"></span>Manuales institucionales</span>
                                            <span class="rs-dot-tag"><span class="rs-dot-6 is-red"></span>Validación humana</span>
                                        </div>
                                    </div>

                                    <div class="rs-rag-footer-meta">
                                        <span>Versión actual: 2.0.0 Cliente-Servidor</span>
                                        <span>Estado IA: En construcción</span>
                                    </div>
                                </div>

                                <div class="rs-rag-col-right">
                                    <div>
                                        <div class="rs-rag-section-label">Estado de implementación</div>
                                        <div class="rs-rag-highlight-box">
                                            <div class="rs-rag-section-label" style="color: var(--accent);">¿Qué está disponible hoy?</div>
                                            <ol class="rs-rag-steps">
                                                <li>Registro público de tickets con adjuntos validados (≤ 5 MB) y correlativo seguro.</li>
                                                <li>Panel operativo por roles (Admin, Supervisor, Técnico y Solicitante) sobre PDO + MySQL.</li>
                                                <li>Espacio reservado en el panel técnico para incorporar la IA en la siguiente unidad.</li>
                                            </ol>
                                        </div>
                                    </div>

                                    <div class="rs-rag-actions">
                                        <a href="login.php" class="rs-btn rs-btn-primary rs-btn-sm">
                                            <span>Explorar Panel Operativo</span>
                                        </a>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </section>

                    <!-- SLIDE 4: UN ESPACIO PARA CADA USUARIO -->
                    <section class="rs-hero-slide" data-slide="4" data-anim="center-spread" aria-label="Un espacio para cada usuario" aria-hidden="true" inert>
                        <div class="rs-slide-panel">
                            <div class="rs-slide-head">
                                <span class="rs-badge rs-badge-brand">ACCESOS CLAROS</span>
                                <h2>Un espacio para cada usuario</h2>
                                <p>Cada persona ve únicamente las herramientas que necesita, con control de acceso basado en roles.</p>
                            </div>

                            <div class="rs-roles-grid rs-slide-roles">
                                <div class="rs-role-card rs-role-left">
                                    <div>
                                        <div class="rs-role-head-row">
                                            <span class="rs-role-icon-box" aria-hidden="true">
                                                <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2"></path><circle cx="12" cy="7" r="4"></circle></svg>
                                            </span>
                                            <span class="rs-badge rs-badge-subtle rs-badge-sm">Portal Público</span>
                                        </div>
                                        <h3 class="rs-role-name">Usuario Solicitante</h3>
                                        <p class="rs-role-desc">Para estudiantes, docentes y personal que necesitan ayuda rápida.</p>
                                        <ul class="rs-role-permissions">
                                            <li class="rs-perm-item"><span>Reporta fallas con evidencia, sin crear cuenta</span></li>
                                            <li class="rs-perm-item"><span>Recibe tu código <code>TCK-XXXX</code> al instante</span></li>
                                            <li class="rs-perm-item"><span>Consulta el avance y la solución en vivo</span></li>
                                        </ul>
                                    </div>
                                    <a href="ticket.php" class="rs-btn rs-btn-secondary">Reportar Incidencia</a>
                                </div>

                                <div class="rs-role-card highlighted rs-role-center">
                                    <span class="rs-role-top-badge">Atención TI</span>
                                    <div>
                                        <div class="rs-role-head-row">
                                            <span class="rs-role-icon-box" aria-hidden="true">
                                                <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M14.7 6.3a1 1 0 0 0 0 1.4l1.6 1.6a1 1 0 0 0 1.4 0l3.77-3.77a6 6 0 0 1-7.94 7.94l-6.91 6.91a2.12 2.12 0 0 1-3-3l6.91-6.91a6 6 0 0 1 7.94-7.94l-3.76 3.76z"></path></svg>
                                            </span>
                                        </div>
                                        <h3 class="rs-role-name">Técnico de Soporte</h3>
                                        <p class="rs-role-desc">Para especialistas que diagnostican y resuelven tickets asignados.</p>
                                        <ul class="rs-role-permissions">
                                            <li class="rs-perm-item"><span>Bandeja filtrada de incidencias asignadas</span></li>
                                            <li class="rs-perm-item"><span>Registro formal de diagnóstico y solución</span></li>
                                            <li class="rs-perm-item"><span>Panel IA reservado (En construcción)</span></li>
                                        </ul>
                                    </div>
                                    <a href="<?= $sesionActiva ? 'panel.php' : 'login.php' ?>" class="rs-btn rs-btn-primary">Acceso Técnico</a>
                                </div>

                                <div class="rs-role-card rs-role-right">
                                    <div>
                                        <div class="rs-role-head-row">
                                            <span class="rs-role-icon-box" aria-hidden="true">
                                                <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z"></path><path d="m9 12 2 2 4-4"></path></svg>
                                            </span>
                                            <span class="rs-badge rs-badge-subtle rs-badge-sm">Gestión Global</span>
                                        </div>
                                        <h3 class="rs-role-name">Supervisor y Admin</h3>
                                        <p class="rs-role-desc">Control integral de asignación, catálogos, usuarios y auditoría.</p>
                                        <ul class="rs-role-permissions">
                                            <li class="rs-perm-item"><span>Prioriza y asigna tickets a técnicos activos</span></li>
                                            <li class="rs-perm-item"><span>Administra usuarios, roles y catálogos TI</span></li>
                                            <li class="rs-perm-item"><span>Cierre formal y bitácora inmutable de estados</span></li>
                                        </ul>
                                    </div>
                                    <a href="<?= $sesionActiva ? 'panel.php' : 'login.php' ?>" class="rs-btn rs-btn-secondary">Panel Gestión</a>
                                </div>
                            </div>
                        </div>
                    </section>

                    <!-- SLIDE 5: RESPALDO TECNOLÓGICO -->
                    <section class="rs-hero-slide" data-slide="5" data-anim="pulse-stagger" aria-label="Respaldo tecnológico" aria-hidden="true" inert>
                        <div class="rs-slide-panel rs-slide-compact-panel">
                            <div class="rs-slide-head">
                                <span class="rs-badge rs-badge-brand">ARQUITECTURA SÓLIDA · V2.0.0</span>
                                <h2>Respaldo tecnológico del sistema</h2>
                                <p>Construido con estándares limpios de arquitectura Cliente-Servidor para rapidez, seguridad e integridad.</p>
                            </div>

                            <div class="rs-tech-cards-grid">
                                <div class="rs-tech-chip rs-tech-card">
                                    <div class="rs-tech-card-icon" aria-hidden="true">
                                        <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M16 18l6-6-6-6M8 6l-6 6 6 6"></path></svg>
                                    </div>
                                    <div class="rs-tech-card-body">
                                        <strong>PHP 8 + PDO</strong>
                                        <span>Consultas preparadas y transacciones ACID</span>
                                    </div>
                                </div>
                                <div class="rs-tech-chip rs-tech-card">
                                    <div class="rs-tech-card-icon" aria-hidden="true">
                                        <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><ellipse cx="12" cy="5" rx="9" ry="3"></ellipse><path d="M21 12c0 1.66-4 3-9 3s-9-1.34-9-3"></path><path d="M3 5v14c0 1.66 4 3 9 3s9-1.34 9-3V5"></path></svg>
                                    </div>
                                    <div class="rs-tech-card-body">
                                        <strong>MySQL InnoDB (3FN)</strong>
                                        <span>Integridad referencial y auditoría de estados</span>
                                    </div>
                                </div>
                                <div class="rs-tech-chip rs-tech-card">
                                    <div class="rs-tech-card-icon" aria-hidden="true">
                                        <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><rect x="3" y="3" width="18" height="18" rx="2" ry="2"></rect><line x1="3" y1="9" x2="21" y2="9"></line><line x1="9" y1="21" x2="9" y2="9"></line></svg>
                                    </div>
                                    <div class="rs-tech-card-body">
                                        <strong>Cliente-Servidor</strong>
                                        <span>Procesamiento directo sin dependencias externas</span>
                                    </div>
                                </div>
                                <div class="rs-tech-chip rs-tech-card">
                                    <div class="rs-tech-card-icon" aria-hidden="true">
                                        <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z"></path></svg>
                                    </div>
                                    <div class="rs-tech-card-body">
                                        <strong>Seguridad OWASP</strong>
                                        <span>CSRF, RBAC estricto y escape seguro</span>
                                    </div>
                                </div>
                                <div class="rs-tech-chip rs-tech-card">
                                    <div class="rs-tech-card-icon" aria-hidden="true">
                                        <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><polygon points="12 2 2 7 12 12 22 7 12 2"></polygon><polyline points="2 17 12 22 22 17"></polyline><polyline points="2 12 12 17 22 12"></polyline></svg>
                                    </div>
                                    <div class="rs-tech-card-body">
                                        <strong>Módulo IA (Próximamente)</strong>
                                        <span>Arquitectura lista para la fase RAG</span>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </section>

                    <!-- SLIDE 6: EQUIPO NEXUSDESK -->
                    <section class="rs-hero-slide" data-slide="6" data-anim="perspective" aria-label="Equipo NexusDesk" aria-hidden="true" inert>
                        <div class="rs-slide-panel">
                            <div class="rs-slide-head">
                                <span class="rs-badge rs-badge-brand">EQUIPO NEXUSDESK &bull; GRUPO 02</span>
                                <h2>Ingeniería de Sistemas e Informática</h2>
                                <p>Universidad Nacional del Santa — Aplicaciones Distribuidas I (Ciclo 2026-II)</p>
                            </div>

                            <div class="rs-team-flex">
                                <div class="rs-team-card">
                                    <div class="rs-team-avatar">KJ</div>
                                    <div class="rs-team-info">
                                        <h4 class="rs-team-name">Carrillo Navarro, Kelvin Jefferson</h4>
                                        <p class="rs-team-role">Documentación y Calidad</p>
                                        <span class="rs-team-code">0202414008</span>
                                    </div>
                                </div>
                                <div class="rs-team-card">
                                    <div class="rs-team-avatar">AL</div>
                                    <div class="rs-team-info">
                                        <h4 class="rs-team-name">Carranza Albujar, Anthony Leonardo</h4>
                                        <p class="rs-team-role">Inteligencia Artificial (Próxima fase)</p>
                                        <span class="rs-team-code">0202414007</span>
                                    </div>
                                </div>
                                <div class="rs-team-card">
                                    <div class="rs-team-avatar">MA</div>
                                    <div class="rs-team-info">
                                        <h4 class="rs-team-name">Crisanto Santiago, Michel Aurelio</h4>
                                        <p class="rs-team-role">Base de Datos (MySQL 3FN)</p>
                                        <span class="rs-team-code">0202414013</span>
                                    </div>
                                </div>
                                <div class="rs-team-card">
                                    <div class="rs-team-avatar">JN</div>
                                    <div class="rs-team-info">
                                        <h4 class="rs-team-name">Norabuena Melgarejo, Joshua</h4>
                                        <p class="rs-team-role">Frontend e Interfaz</p>
                                        <span class="rs-team-code">0202414031</span>
                                    </div>
                                </div>
                                <div class="rs-team-card">
                                    <div class="rs-team-avatar">CF</div>
                                    <div class="rs-team-info">
                                        <h4 class="rs-team-name">Ramírez Saldaña, Carlos Fabrizio</h4>
                                        <p class="rs-team-role">Backend y Servidor</p>
                                        <span class="rs-team-code">0202414040</span>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </section>

                    <!-- SLIDE 7: ¿LISTO PARA EMPEZAR? -->
                    <section class="rs-hero-slide" data-slide="7" data-anim="focus-in" aria-label="¿Listo para empezar?" aria-hidden="true" inert>
                        <div class="rs-slide-panel rs-slide-compact-panel">
                            <div class="rs-cta-banner rs-slide-cta-banner">
                                <span class="rs-badge rs-badge-brand">SOPORTE INMEDIATO</span>
                                <h2 class="rs-cta-title">¿Necesitas ayuda o revisar un ticket?</h2>
                                <p class="rs-cta-desc">
                                    Envía tu reporte con una foto en menos de un minuto o consulta el avance en vivo con tu código.
                                </p>
                                <div class="rs-cta-buttons">
                                    <a href="ticket.php" class="rs-btn rs-btn-primary rs-btn-lg">
                                        <span>Crear Nuevo Ticket</span>
                                        <svg class="btn-arrow" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                            <line x1="5" y1="12" x2="19" y2="12"></line>
                                            <polyline points="12 5 19 12 12 19"></polyline>
                                        </svg>
                                    </a>
                                    <a href="seguimiento.php" class="rs-btn rs-btn-secondary rs-btn-lg">
                                        <span>Consultar Estado</span>
                                    </a>
                                    <a href="<?= $sesionActiva ? 'panel.php' : 'login.php' ?>" class="rs-btn rs-btn-ghost rs-btn-lg">
                                        <span><?= $sesionActiva ? 'Ir al Panel TI' : 'Acceso Personal TI' ?></span>
                                    </a>
                                </div>
                                <p class="rs-slide-mini-foot">&copy; 2026 NexusDesk — Grupo 02 &middot; Universidad Nacional del Santa</p>
                            </div>
                        </div>
                    </section>
                </div>

                <!-- CARRUSEL DE ÍCONOS CON FLECHAS + INDICADOR DE VISTA -->
                <div class="rs-bubble-carousel-wrapper" id="rs-bubble-carousel-wrapper">
                    <div class="rs-carousel-caption" aria-live="polite">
                        <span class="rs-carousel-step" id="rs-carousel-step">1 / 8</span>
                        <span class="rs-carousel-label" id="rs-carousel-label">Inicio</span>
                        <span class="rs-carousel-kbd-hint">← →</span>
                    </div>
                    <div class="rs-bubble-carousel-stage">
                        <button type="button" class="rs-carousel-arrow" id="rs-carousel-prev" aria-label="Vista anterior" title="Anterior">
                            <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                <polyline points="15 18 9 12 15 6"></polyline>
                            </svg>
                        </button>

                        <div class="rs-bubble-carousel" id="rs-bubble-carousel" role="tablist" aria-label="Cambiar vista de la landing">
                            <button type="button" class="rs-emoji-bubble" data-slide-index="0" aria-label="Inicio" title="Inicio" aria-pressed="true">
                                <svg class="rs-bubble-svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                    <path d="M3 9l9-7 9 7v11a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2z"></path>
                                    <polyline points="9 22 9 12 15 12 15 22"></polyline>
                                </svg>
                            </button>

                            <button type="button" class="rs-emoji-bubble" data-slide-index="1" aria-label="Cómo te ayudamos" title="Cómo te ayudamos" aria-pressed="false">
                                <svg class="rs-bubble-svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                    <path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"></path>
                                    <polyline points="14 2 14 8 20 8"></polyline>
                                    <line x1="12" y1="18" x2="12" y2="12"></line>
                                    <line x1="9" y1="15" x2="15" y2="15"></line>
                                </svg>
                            </button>

                            <button type="button" class="rs-emoji-bubble" data-slide-index="2" aria-label="Atención sin demoras" title="Atención sin demoras" aria-pressed="false">
                                <svg class="rs-bubble-svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                    <polygon points="13 2 3 14 12 14 11 22 21 10 12 10 13 2"></polygon>
                                </svg>
                            </button>

                            <button type="button" class="rs-emoji-bubble" data-slide-index="3" aria-label="Asistente IA (Próximamente)" title="Asistente IA (Próximamente)" aria-pressed="false">
                                <svg class="rs-bubble-svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                    <path d="M12 8V4H8"></path>
                                    <rect x="4" y="8" width="16" height="12" rx="3"></rect>
                                    <path d="M2 14h2M20 14h2"></path>
                                    <path d="M9 13v2M15 13v2"></path>
                                </svg>
                            </button>

                            <button type="button" class="rs-emoji-bubble" data-slide-index="4" aria-label="Un espacio por perfil" title="Un espacio por perfil" aria-pressed="false">
                                <svg class="rs-bubble-svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                    <path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z"></path>
                                    <path d="m9 12 2 2 4-4"></path>
                                </svg>
                            </button>

                            <button type="button" class="rs-emoji-bubble" data-slide-index="5" aria-label="Respaldo tecnológico" title="Respaldo tecnológico" aria-pressed="false">
                                <svg class="rs-bubble-svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                    <rect x="7" y="7" width="10" height="10" rx="2"></rect>
                                    <rect x="10" y="10" width="4" height="4" rx="0.5"></rect>
                                    <path d="M9 2v3M15 2v3M9 19v3M15 19v3M2 9h3M2 15h3M19 9h3M19 15h3"></path>
                                </svg>
                            </button>

                            <button type="button" class="rs-emoji-bubble" data-slide-index="6" aria-label="Equipo NexusDesk" title="Equipo NexusDesk" aria-pressed="false">
                                <svg class="rs-bubble-svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                    <path d="M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2"></path>
                                    <circle cx="9" cy="7" r="4"></circle>
                                    <path d="M22 21v-2a4 4 0 0 0-3-3.87"></path>
                                    <path d="M16 3.13a4 4 0 0 1 0 7.75"></path>
                                </svg>
                            </button>

                            <button type="button" class="rs-emoji-bubble" data-slide-index="7" aria-label="¿Listo para empezar?" title="¿Listo para empezar?" aria-pressed="false">
                                <svg class="rs-bubble-svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                    <path d="M2 9a3 3 0 0 1 0 6v2a2 2 0 0 0 2 2h16a2 2 0 0 0 2-2v-2a3 3 0 0 1 0-6V7a2 2 0 0 0-2-2H4a2 2 0 0 0-2 2Z"></path>
                                    <path d="M13 5v2M13 17v2M13 11v2"></path>
                                </svg>
                            </button>
                        </div>

                        <button type="button" class="rs-carousel-arrow" id="rs-carousel-next" aria-label="Siguiente vista" title="Siguiente">
                            <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                <polyline points="9 18 15 12 9 6"></polyline>
                            </svg>
                        </button>
                    </div>
                </div>
            </div>
        </div>
    </main>

    <div class="rs-toast" id="rs-toast" role="status" aria-live="polite"></div>

    <script src="assets/js/theme.js?v=20261204c"></script>
    <script src="assets/js/landing.js?v=20261207a"></script>
</body>
</html>
