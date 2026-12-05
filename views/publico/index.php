<?php
// views/publico/index.php - Landing Page Interactiva 100vh (V 3.3.0)
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>HelpDesk RAG - Gestión Inteligente de Tickets y Soporte TI</title>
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
    <link rel="stylesheet" href="assets/css/landing.css?v=20261204u">
</head>
<body class="landing-body landing-single-screen" id="top">

    <!-- ====================================================================
         NAVBAR CORPORATIVO
         ==================================================================== -->
    <header class="rs-navbar-wrapper">
        <div class="rs-topbar-grid">
            <div class="rs-topbar-left">
                <a href="index.php?ruta=inicio" class="rs-brand-titulo" title="HelpDesk RAG">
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

                    <a href="index.php?ruta=seguimiento" class="rs-btn rs-btn-ghost">Consultar Ticket</a>
                    <a href="index.php?ruta=ticket" class="rs-btn rs-btn-secondary rs-nav-register">Registrar Ticket</a>
                    <span class="rs-nav-divider" aria-hidden="true"></span>
                    <a href="index.php?ruta=login" class="rs-btn rs-btn-primary rs-nav-login">
                        <span>Ingresar</span>
                        <svg class="btn-arrow" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                            <line x1="5" y1="12" x2="19" y2="12"></line>
                            <polyline points="12 5 19 12 12 19"></polyline>
                        </svg>
                    </a>
                </div>
            </nav>
        </div>
    </header>

    <!-- ====================================================================
         ESCENARIO ÚNICO 100VH CON CARRUSEL HORIZONTAL DE 8 VISTAS
         ==================================================================== -->
    <main class="rs-hero-section rs-stage-fullscreen" id="rs-stage-root" data-active-slide="0">
        <div class="rs-hero-banner rs-hero-banner-full">
            <div class="rs-hero-banner-overlay" aria-hidden="true"></div>

            <div class="rs-container rs-hero-banner-inner rs-stage-inner">
                <div class="rs-slides-viewport" id="rs-slides-viewport" aria-live="polite">

                    <!-- SLIDE 0: PORTADA PRINCIPAL -->
                    <section class="rs-hero-slide is-active" data-slide="0" aria-label="Inicio" aria-hidden="false">
                        <div class="rs-hero-steam-grid">
                            <div class="rs-hero-steam-left">
                                <div class="rs-hero-brand-row">
                                    <img src="assets/img/LogoHelpDesk.png" alt="Logo HelpDesk RAG" class="rs-hero-logo-img">
                                    <span class="rs-hero-brand-name">HelpDesk <span class="rs-brand-rag">RAG</span></span>
                                </div>

                                <h1 class="rs-hero-title">
                                    Resolvemos tus problemas técnicos rápido, <span class="text-gradient">sin vueltas ni largas esperas</span>
                                </h1>

                                <p class="rs-hero-card-sub">
                                    Reporta fallas de correo, red o equipos en segundos y recibe soluciones respaldadas con IA.
                                </p>

                                <div class="rs-hero-cta-row">
                                    <a href="index.php?ruta=ticket" class="rs-btn rs-btn-primary rs-btn-lg">
                                        <span>Registrar Ticket</span>
                                        <svg class="btn-arrow" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                            <line x1="5" y1="12" x2="19" y2="12"></line>
                                            <polyline points="12 5 19 12 12 19"></polyline>
                                        </svg>
                                    </a>
                                    <a href="index.php?ruta=seguimiento" class="rs-btn rs-btn-secondary rs-btn-lg">
                                        <span>Consultar Ticket</span>
                                    </a>
                                </div>
                            </div>
                        </div>
                    </section>

                    <!-- SLIDE 1: CÓMO TE AYUDAMOS (3 PASOS EN CASCADA) -->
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
                                    <p class="rs-pillar-desc">Escribes qué falla y adjuntas una foto, sin crear cuentas.</p>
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
                                    <h3 class="rs-pillar-title">Derivación automática</h3>
                                    <p class="rs-pillar-desc">El sistema clasifica tu caso y lo asigna al técnico correcto.</p>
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
                                    <h3 class="rs-pillar-title">Solución verificada</h3>
                                    <p class="rs-pillar-desc">Recibes respuesta basada en manuales oficiales y sigues el estado en vivo.</p>
                                </div>
                            </div>
                        </div>
                    </section>

                    <!-- SLIDE 2: ATENCIÓN SIN DEMORAS (APERTURA DIVIDIDA) -->
                    <section class="rs-hero-slide" data-slide="2" data-anim="split" aria-label="Atención sin demoras" aria-hidden="true" inert>
                        <div class="rs-slide-panel">
                            <div class="rs-feature-row rs-slide-feature-row">
                                <div class="rs-feature-content rs-split-left">
                                    <span class="rs-badge rs-badge-brand">TRIAJE Y SEGUIMIENTO</span>
                                    <h2 class="rs-feature-title">Atención sin demoras</h2>
                                    <p class="rs-feature-desc">
                                        Clasificamos tu reporte automáticamente para derivarlo al técnico indicado, con historial seguro y transparente de cada avance en vivo.
                                    </p>
                                    <a href="index.php?ruta=seguimiento" class="rs-btn rs-btn-primary">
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
                                                <td class="rs-nowrap"><strong class="rs-table-code">TCK-0042</strong></td>
                                                <td>Correo Institucional</td>
                                                <td><span class="rs-priority-badge rs-priority-high">Alta</span></td>
                                                <td class="rs-nowrap"><span class="rs-ui-badge badge-status-atencion">En Atención</span></td>
                                            </tr>
                                            <tr>
                                                <td class="rs-nowrap"><strong class="rs-table-code">TCK-0041</strong></td>
                                                <td>Wi-Fi Pabellón B</td>
                                                <td><span class="rs-priority-badge rs-priority-medium">Media</span></td>
                                                <td class="rs-nowrap"><span class="rs-ui-badge badge-status-registrado">Registrado</span></td>
                                            </tr>
                                            <tr>
                                                <td class="rs-nowrap"><strong class="rs-table-code">TCK-0040</strong></td>
                                                <td>Laboratorio 03 (Impresora)</td>
                                                <td><span class="rs-priority-badge rs-priority-low">Baja</span></td>
                                                <td class="rs-nowrap"><span class="rs-ui-badge badge-status-resuelto">Resuelto</span></td>
                                            </tr>
                                        </tbody>
                                    </table>
                                </div>
                            </div>
                        </div>
                    </section>

                    <!-- SLIDE 3: PANEL RAG MINIMALISTA (SIN PUNTOS MACOS NI BARRA FALSA) -->
                    <section class="rs-hero-slide" data-slide="3" data-anim="rag-reveal" aria-label="Asistente con Manuales Oficiales" aria-hidden="true" inert>
                        <div class="rs-slide-panel rs-rag-shell">
                            <div class="rs-rag-topbar">
                                <div class="rs-rag-title-bar">
                                    <span class="live-dot" aria-hidden="true"></span>
                                    <span>Panel de Atención RAG &middot; #TCK-0042</span>
                                    <span class="rs-ui-badge badge-status-atencion">En Atención</span>
                                </div>

                                <div class="rs-mockup-mode-switch" role="tablist" aria-label="Modo de vista previa">
                                    <button type="button" class="rs-mockup-mode-btn active" data-rag-view="live" role="tab" aria-selected="true">Asistente en vivo</button>
                                    <button type="button" class="rs-mockup-mode-btn" data-rag-view="compare" role="tab" aria-selected="false">Sin vs Con Manuales</button>
                                </div>
                            </div>

                            <!-- Vista A: Panel RAG minimalista (2 columnas) -->
                            <div class="rs-rag-body rs-rag-view active" id="rag-view-live">
                                <div class="rs-rag-col-left">
                                    <div>
                                        <div class="rs-rag-meta-row">
                                            <span class="rs-rag-id">#TCK-0042</span>
                                            <span class="rs-rag-section-label" style="margin-bottom: 0;">Correo Institucional</span>
                                        </div>
                                        <h3 class="rs-rag-ticket-title">No puedo acceder al correo institucional</h3>
                                        <p class="rs-rag-quote">
                                            "Me indica clave incorrecta al iniciar sesión y necesito enviar un documento urgente."
                                        </p>

                                        <div class="rs-rag-section-label">Clasificación automática</div>
                                        <div class="rs-dot-tags">
                                            <span class="rs-dot-tag"><span class="rs-dot-6 is-blue"></span>Cuentas y Accesos</span>
                                            <span class="rs-dot-tag"><span class="rs-dot-6 is-red"></span>Prioridad: Alta</span>
                                            <span class="rs-dot-tag"><span class="rs-dot-6 is-teal"></span>Correo Institucional</span>
                                        </div>
                                    </div>

                                    <div class="rs-rag-footer-meta">
                                        <span>Área: Soporte de Accesos</span>
                                        <span>captura_error.png</span>
                                    </div>
                                </div>

                                <div class="rs-rag-col-right">
                                    <div>
                                        <div class="rs-rag-section-label">Guías consultadas</div>
                                        <div class="rs-guide-chips">
                                            <span class="rs-guide-chip">
                                                <svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"></path><polyline points="14 2 14 8 20 8"></polyline></svg>
                                                Manual de Correo Institucional (§2.1)
                                            </span>
                                            <span class="rs-guide-chip">
                                                <svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"></path><polyline points="14 2 14 8 20 8"></polyline></svg>
                                                Guía de Recuperación de Acceso
                                            </span>
                                        </div>

                                        <div class="rs-rag-highlight-box">
                                            <div class="rs-rag-section-label" style="color: var(--accent);">Pasos sugeridos para el técnico</div>
                                            <ol class="rs-rag-steps">
                                                <li>Revisar si la cuenta tiene bloqueo temporal por intentos fallidos.</li>
                                                <li>Generar una clave provisional y enviarla al correo alterno.</li>
                                                <li>Confirmar el acceso del usuario en una nueva sesión.</li>
                                            </ol>
                                        </div>
                                    </div>

                                    <div class="rs-rag-actions">
                                        <button type="button" class="rs-btn rs-btn-primary rs-btn-sm rs-action-btn" data-demo-feedback="Propuesta aceptada y copiada al ticket.">
                                            <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" aria-hidden="true"><polyline points="20 6 9 17 4 12"></polyline></svg>
                                            <span>Aceptar</span>
                                        </button>
                                        <button type="button" class="rs-btn-ghost-sm rs-action-btn" data-demo-feedback="Modo edición: el técnico ajusta los pasos antes de enviar.">
                                            <span>Modificar</span>
                                        </button>
                                        <button type="button" class="rs-btn-ghost-sm rs-action-btn" data-demo-feedback="Sugerencia descartada y registrada para mejora.">
                                            <span>Descartar</span>
                                        </button>
                                    </div>
                                </div>
                            </div>

                            <!-- Vista B: Comparativa Sin respaldo vs Con manuales oficiales -->
                            <div class="rs-mockup-compare-grid rs-rag-view" id="rag-view-compare">
                                <div class="rs-tab-content-box rs-tab-box-danger">
                                    <div class="rs-tab-box-head">
                                        <span class="rs-tab-status rs-tab-status-danger">Sin respaldo</span>
                                        <span class="rs-tab-meta">Sin guías de la institución</span>
                                    </div>
                                    <p class="rs-tab-quote">
                                        "Intente reiniciar su equipo o acérquese a ventanilla para pedir una nueva contraseña."
                                    </p>
                                    <div class="rs-tab-metric-row">
                                        <div class="rs-tab-metric">
                                            <div class="rs-tab-metric-title">Manuales citados</div>
                                            <div class="rs-tab-metric-value rs-metric-danger">Ninguno</div>
                                        </div>
                                        <div class="rs-tab-metric">
                                            <div class="rs-tab-metric-title">Precisión</div>
                                            <div class="rs-tab-metric-value rs-metric-danger">Pasos imprecisos</div>
                                        </div>
                                    </div>
                                </div>

                                <div class="rs-tab-content-box rs-tab-box-brand">
                                    <div class="rs-tab-box-head">
                                        <span class="rs-tab-status rs-tab-status-brand">Con manuales oficiales</span>
                                        <span class="rs-badge rs-badge-brand rs-badge-sm">Revisado por técnico</span>
                                    </div>
                                    <p class="rs-tab-answer">
                                        Según el <strong>Manual de Correo (§2.1)</strong>: verificar bloqueo temporal, enviar clave provisional al correo alterno y confirmar ingreso.
                                    </p>
                                    <div class="rs-tab-metric-row">
                                        <div class="rs-tab-metric">
                                            <div class="rs-tab-metric-title">Guías usadas</div>
                                            <div class="rs-tab-metric-value rs-metric-success">2 Manuales</div>
                                        </div>
                                        <div class="rs-tab-metric">
                                            <div class="rs-tab-metric-title">Atención</div>
                                            <div class="rs-tab-metric-value rs-metric-brand">Rápida y exacta</div>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </section>

                    <!-- SLIDE 4: UN ESPACIO PARA CADA USUARIO (DESPLIEGUE CENTRAL) -->
                    <section class="rs-hero-slide" data-slide="4" data-anim="center-spread" aria-label="Un espacio para cada usuario" aria-hidden="true" inert>
                        <div class="rs-slide-panel">
                            <div class="rs-slide-head">
                                <span class="rs-badge rs-badge-brand">ACCESOS CLAROS</span>
                                <h2>Un espacio para cada usuario</h2>
                                <p>Cada persona ve únicamente las herramientas que necesita, sin menús complicados.</p>
                            </div>

                            <div class="rs-roles-grid rs-slide-roles">
                                <div class="rs-role-card rs-role-left">
                                    <div>
                                        <h3 class="rs-role-name">Usuario Solicitante</h3>
                                        <p class="rs-role-desc">Para estudiantes, docentes y personal que necesitan ayuda rápida.</p>
                                        <ul class="rs-role-permissions">
                                            <li class="rs-perm-item"><span>Reporta fallas con foto, sin crear cuenta</span></li>
                                            <li class="rs-perm-item"><span>Recibe tu código <code>TCK-XXXX</code> al instante</span></li>
                                            <li class="rs-perm-item"><span>Consulta el avance y la solución en vivo</span></li>
                                        </ul>
                                    </div>
                                    <a href="index.php?ruta=ticket" class="rs-btn rs-btn-secondary">Reportar Incidencia</a>
                                </div>

                                <div class="rs-role-card highlighted rs-role-center">
                                    <span class="rs-role-top-badge">Asistido por IA</span>
                                    <div>
                                        <h3 class="rs-role-name">Técnico de Soporte</h3>
                                        <p class="rs-role-desc">Para especialistas que atienden casos con apoyo de manuales oficiales.</p>
                                        <ul class="rs-role-permissions">
                                            <li class="rs-perm-item"><span>Bandeja ordenada por prioridad de atención</span></li>
                                            <li class="rs-perm-item"><span>Soluciones con manuales oficiales a un clic</span></li>
                                            <li class="rs-perm-item"><span>Aprueba, edita o descarta cada sugerencia</span></li>
                                        </ul>
                                    </div>
                                    <a href="index.php?ruta=login" class="rs-btn rs-btn-primary">Acceso Técnico</a>
                                </div>

                                <div class="rs-role-card rs-role-right">
                                    <div>
                                        <h3 class="rs-role-name">Supervisor de Soporte</h3>
                                        <p class="rs-role-desc">Para coordinadores que asignan casos y verifican la calidad del servicio.</p>
                                        <ul class="rs-role-permissions">
                                            <li class="rs-perm-item"><span>Confirma o ajusta la clasificación automática</span></li>
                                            <li class="rs-perm-item"><span>Asigna tickets según carga del equipo</span></li>
                                            <li class="rs-perm-item"><span>Historial seguro y transparente de cada caso</span></li>
                                        </ul>
                                    </div>
                                    <a href="index.php?ruta=login" class="rs-btn rs-btn-secondary">Panel Supervisor</a>
                                </div>
                            </div>
                        </div>
                    </section>

                    <!-- SLIDE 5: RESPALDO TECNOLÓGICO (PULSO ESCALONADO) -->
                    <section class="rs-hero-slide" data-slide="5" data-anim="pulse-stagger" aria-label="Respaldo tecnológico" aria-hidden="true" inert>
                        <div class="rs-slide-panel rs-slide-compact-panel">
                            <div class="rs-slide-head">
                                <span class="rs-badge rs-badge-brand">ARQUITECTURA SÓLIDA</span>
                                <h2>Respaldo tecnológico del sistema</h2>
                                <p>Construido con estándares modernos para garantizar rapidez, seguridad e integridad.</p>
                            </div>

                            <div class="rs-tech-chips-wrapper rs-slide-tech-grid">
                                <div class="rs-tech-chip">
                                    <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M16 18l6-6-6-6M8 6l-6 6 6 6"></path></svg>
                                    <span>PHP 8 + PDO</span>
                                </div>
                                <div class="rs-tech-chip">
                                    <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><ellipse cx="12" cy="5" rx="9" ry="3"></ellipse><path d="M21 12c0 1.66-4 3-9 3s-9-1.34-9-3"></path><path d="M3 5v14c0 1.66 4 3 9 3s9-1.34 9-3V5"></path></svg>
                                    <span>MySQL InnoDB (3FN)</span>
                                </div>
                                <div class="rs-tech-chip">
                                    <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><rect x="3" y="3" width="18" height="18" rx="2" ry="2"></rect><line x1="3" y1="9" x2="21" y2="9"></line><line x1="9" y1="21" x2="9" y2="9"></line></svg>
                                    <span>Arquitectura MVC</span>
                                </div>
                                <div class="rs-tech-chip">
                                    <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><polygon points="12 2 2 7 12 12 22 7 12 2"></polygon><polyline points="2 17 12 22 22 17"></polyline><polyline points="2 12 12 17 22 12"></polyline></svg>
                                    <span>Búsqueda en Manuales (RAG)</span>
                                </div>
                                <div class="rs-tech-chip">
                                    <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M12 2v20M17 5H9.5a3.5 3.5 0 0 0 0 7h5a3.5 3.5 0 0 1 0 7H6"></path></svg>
                                    <span>API Gemini</span>
                                </div>
                            </div>
                        </div>
                    </section>

                    <!-- SLIDE 6: EQUIPO NEXUSDESK (5 CARDS CENTRADAS + PERSPECTIVA SUAVE) -->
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
                                        <p class="rs-team-role">Inteligencia Artificial (RAG)</p>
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

                    <!-- SLIDE 7: ¿LISTO PARA EMPEZAR? (ENFOQUE DIRECTO) -->
                    <section class="rs-hero-slide" data-slide="7" data-anim="focus-in" aria-label="¿Listo para empezar?" aria-hidden="true" inert>
                        <div class="rs-slide-panel rs-slide-compact-panel">
                            <div class="rs-cta-banner rs-slide-cta-banner">
                                <span class="rs-badge rs-badge-brand">SOPORTE INMEDIATO</span>
                                <h2 class="rs-cta-title">¿Necesitas ayuda o revisar un ticket?</h2>
                                <p class="rs-cta-desc">
                                    Envía tu reporte con una foto en menos de un minuto o consulta el avance en vivo con tu código.
                                </p>
                                <div class="rs-cta-buttons">
                                    <a href="index.php?ruta=ticket" class="rs-btn rs-btn-primary rs-btn-lg">
                                        <span>Crear Nuevo Ticket</span>
                                        <svg class="btn-arrow" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                            <line x1="5" y1="12" x2="19" y2="12"></line>
                                            <polyline points="12 5 19 12 12 19"></polyline>
                                        </svg>
                                    </a>
                                    <a href="index.php?ruta=seguimiento" class="rs-btn rs-btn-secondary rs-btn-lg">
                                        <span>Consultar Estado</span>
                                    </a>
                                    <a href="index.php?ruta=login" class="rs-btn rs-btn-ghost rs-btn-lg">
                                        <span>Acceso Personal TI</span>
                                    </a>
                                </div>
                                <p class="rs-slide-mini-foot">&copy; 2026 NexusDesk — Grupo 02 &middot; Universidad Nacional del Santa</p>
                            </div>
                        </div>
                    </section>
                </div>

                <!-- CARRUSEL DE ÍCONOS CON FLECHAS -->
                <div class="rs-bubble-carousel-wrapper" id="rs-bubble-carousel-wrapper">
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

                            <button type="button" class="rs-emoji-bubble" data-slide-index="3" aria-label="Vista previa Asistente RAG" title="Vista previa Asistente RAG" aria-pressed="false">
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

    <!-- Toast discreto inspirado en prototipo 100vh -->
    <div class="rs-toast" id="rs-toast" role="status" aria-live="polite"></div>

    <!-- Scripts: Sistema de Tema y Carrusel de Vistas -->
    <script src="assets/js/theme.js?v=20261204c"></script>
    <script src="assets/js/landing.js?v=20261204m"></script>
</body>
</html>
