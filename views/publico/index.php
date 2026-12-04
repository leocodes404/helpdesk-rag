<?php
// views/publico/index.php - Landing Page Principal (Estilo RedSun SaaS con Modo Claro/Oscuro)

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
    <link rel="stylesheet" href="assets/css/landing.css?v=20261204m">
</head>
<body class="landing-body" id="top">

    <!-- ====================================================================
         SECCIÓN 1: NAVBAR CORPORATIVO EN 2 ZONAS (TODO A LA DERECHA)
         ==================================================================== -->
    <header class="rs-navbar-wrapper">
        <div class="rs-topbar-grid">
            <!-- Izquierda: Logo HelpDesk RAG -->
            <div class="rs-topbar-left">
                <a href="index.php?ruta=inicio" class="rs-brand-titulo" title="HelpDesk RAG">
                    <img src="assets/img/LogoTitulo.png" alt="HelpDesk RAG" class="logo-light">
                    <img src="assets/img/LogoTitulo-dark.png" alt="HelpDesk RAG" class="logo-dark">
                </a>
            </div>

            <!-- Derecha: Botón tema, Consultar Ticket, Registrar Ticket, Separador, Ingresar -->
            <nav class="rs-topbar-right" aria-label="Navegación principal">
                <div class="rs-navbar-actions">
                    <!-- 1. Botón de tema compacto cuadrado (40x40px, solo ícono) -->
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

                    <!-- 2. Consultar Ticket (ghost) -->
                    <a href="index.php?ruta=seguimiento" class="rs-btn rs-btn-ghost">Consultar Ticket</a>

                    <!-- 3. Registrar Ticket (secundario) -->
                    <a href="index.php?ruta=ticket" class="rs-btn rs-btn-secondary rs-nav-register">Registrar Ticket</a>

                    <!-- 4. Separador vertical sutil -->
                    <span class="rs-nav-divider" aria-hidden="true"></span>

                    <!-- 5. Ingresar (primario protagonista, bordes 10px) -->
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
         SECCIÓN 2: HERO SECTION (PORTADA COMPLETA + CONTENIDO ESTILO STEAM)
         ==================================================================== -->
    <section class="rs-hero-section">
        <div class="rs-hero-banner">
            <div class="rs-hero-banner-overlay" aria-hidden="true"></div>
            <div class="rs-hero-banner-fade" aria-hidden="true"></div>

            <div class="rs-container rs-hero-banner-inner">
                <div class="rs-hero-steam-grid">
                    <!-- Lado Izquierdo encima de LadingPortada: Logo grande + HelpDesk RAG + Slogan + CTAs -->
                    <div class="rs-hero-steam-left hero-stagger-2">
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

                <!-- Carrusel giratorio de burbujas SVG con flechas laterales y panel informativo -->
                <div class="rs-bubble-carousel-wrapper hero-stagger-4" id="rs-bubble-carousel-wrapper">
                        <div class="rs-bubble-carousel-stage">
                            <button type="button" class="rs-carousel-arrow" id="rs-carousel-prev" aria-label="Sección anterior" title="Anterior">
                                <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                    <polyline points="15 18 9 12 15 6"></polyline>
                                </svg>
                            </button>

                            <div class="rs-bubble-carousel" id="rs-bubble-carousel" role="group" aria-label="Explorar beneficios y secciones">
                                <button type="button"
                                    class="rs-emoji-bubble"
                                    data-target="#pilares"
                                    data-title="Cómo te ayudamos"
                                    data-desc="Reportas tu falla en segundos con una foto y recibes atención sin crear cuentas."
                                    aria-label="Cómo te ayudamos"
                                    aria-pressed="true">
                                    <svg class="rs-bubble-svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                        <path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"></path>
                                        <polyline points="14 2 14 8 20 8"></polyline>
                                        <line x1="12" y1="18" x2="12" y2="12"></line>
                                        <line x1="9" y1="15" x2="15" y2="15"></line>
                                    </svg>
                                </button>

                                <button type="button"
                                    class="rs-emoji-bubble"
                                    data-target="#funcionalidades"
                                    data-title="Atención sin demoras"
                                    data-desc="Clasificación automática para derivar tu caso al técnico indicado sin esperas."
                                    aria-label="Atención sin demoras"
                                    aria-pressed="false">
                                    <svg class="rs-bubble-svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                        <polygon points="13 2 3 14 12 14 11 22 21 10 12 10 13 2"></polygon>
                                    </svg>
                                </button>

                                <button type="button"
                                    class="rs-emoji-bubble"
                                    data-target="#asistente-rag"
                                    data-title="Manuales oficiales"
                                    data-desc="Respuestas exactas, sin inventar pasos, siempre revisadas por un especialista."
                                    aria-label="Manuales oficiales"
                                    aria-pressed="false">
                                    <svg class="rs-bubble-svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                        <path d="M12 8V4H8"></path>
                                        <rect x="4" y="8" width="16" height="12" rx="3"></rect>
                                        <path d="M2 14h2M20 14h2"></path>
                                        <path d="M9 13v2M15 13v2"></path>
                                    </svg>
                                </button>

                                <button type="button"
                                    class="rs-emoji-bubble"
                                    data-target="#roles"
                                    data-title="Un espacio por perfil"
                                    data-desc="Vistas simples para solicitantes, técnicos de soporte y supervisores de área."
                                    aria-label="Un espacio por perfil"
                                    aria-pressed="false">
                                    <svg class="rs-bubble-svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                        <path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z"></path>
                                        <path d="m9 12 2 2 4-4"></path>
                                    </svg>
                                </button>

                                <button type="button"
                                    class="rs-emoji-bubble"
                                    data-target="#tecnologias"
                                    data-title="Respaldo tecnológico"
                                    data-desc="Construido con PHP 8, MySQL InnoDB, arquitectura MVC e integración con API Gemini."
                                    aria-label="Respaldo tecnológico"
                                    aria-pressed="false">
                                    <svg class="rs-bubble-svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                        <rect x="7" y="7" width="10" height="10" rx="2"></rect>
                                        <rect x="10" y="10" width="4" height="4" rx="0.5"></rect>
                                        <path d="M9 2v3M15 2v3M9 19v3M15 19v3M2 9h3M2 15h3M19 9h3M19 15h3"></path>
                                    </svg>
                                </button>

                                <button type="button"
                                    class="rs-emoji-bubble"
                                    data-target="#equipo"
                                    data-title="Equipo NexusDesk"
                                    data-desc="Desarrollado por el Grupo 02 de Ingeniería de Sistemas e Informática — UNS."
                                    aria-label="Equipo NexusDesk"
                                    aria-pressed="false">
                                    <svg class="rs-bubble-svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                        <path d="M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2"></path>
                                        <circle cx="9" cy="7" r="4"></circle>
                                        <path d="M22 21v-2a4 4 0 0 0-3-3.87"></path>
                                        <path d="M16 3.13a4 4 0 0 1 0 7.75"></path>
                                    </svg>
                                </button>

                                <button type="button"
                                    class="rs-emoji-bubble"
                                    data-target="#contacto-cta"
                                    data-title="¿Listo para empezar?"
                                    data-desc="Envía tu reporte en menos de un minuto o consulta el estado de tu ticket en vivo."
                                    aria-label="¿Listo para empezar?"
                                    aria-pressed="false">
                                    <svg class="rs-bubble-svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                        <path d="M2 9a3 3 0 0 1 0 6v2a2 2 0 0 0 2 2h16a2 2 0 0 0 2-2v-2a3 3 0 0 1 0-6V7a2 2 0 0 0-2-2H4a2 2 0 0 0-2 2Z"></path>
                                        <path d="M13 5v2M13 17v2M13 11v2"></path>
                                    </svg>
                                </button>
                            </div>

                            <button type="button" class="rs-carousel-arrow" id="rs-carousel-next" aria-label="Siguiente sección" title="Siguiente">
                                <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                    <polyline points="9 18 15 12 9 6"></polyline>
                                </svg>
                            </button>
                        </div>

                        <!-- Tarjeta informativa dinámica (solo ícono, título y descripción) -->
                        <div class="rs-carousel-info-card" id="rs-carousel-info-card" aria-live="polite">
                            <div class="rs-carousel-info-content" id="rs-carousel-info-content">
                                <div class="rs-carousel-info-icon" id="rs-carousel-info-icon" aria-hidden="true">
                                    <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                        <path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"></path>
                                        <polyline points="14 2 14 8 20 8"></polyline>
                                        <line x1="12" y1="18" x2="12" y2="12"></line>
                                        <line x1="9" y1="15" x2="15" y2="15"></line>
                                    </svg>
                                </div>
                                <div class="rs-carousel-info-text">
                                    <h2 class="rs-carousel-info-title" id="rs-carousel-info-title">Cómo te ayudamos</h2>
                                    <p class="rs-carousel-info-desc" id="rs-carousel-info-desc">Reportas tu falla en segundos con una foto y recibes atención sin crear cuentas.</p>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <div class="rs-container rs-hero-mockup-container">
            <!-- Mockup Visual de Producto en Alta Fidelidad -->
            <div class="rs-hero-mockup-wrapper hero-stagger-5">
                <div class="rs-mockup-window">
                    <div class="rs-mockup-header">
                        <div class="rs-mockup-dots">
                            <span class="rs-mockup-dot red"></span>
                            <span class="rs-mockup-dot yellow"></span>
                            <span class="rs-mockup-dot green"></span>
                        </div>
                        <div class="rs-mockup-searchbar">
                            <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                <circle cx="11" cy="11" r="8"></circle>
                                <line x1="21" y1="21" x2="16.65" y2="16.65"></line>
                            </svg>
                            <span>helpdesk-rag / panel / #TCK-0042</span>
                        </div>
                    </div>

                    <div class="rs-mockup-body">
                        <!-- Columna Izquierda: Ticket Entrante -->
                        <div class="rs-mockup-col-ticket">
                            <div>
                                <div class="ticket-header">
                                    <span class="ticket-code">#TCK-0042</span>
                                    <span class="ticket-status">En Atención</span>
                                </div>
                                <h4 class="ticket-title">No puedo acceder al correo institucional</h4>
                                <p class="ticket-desc">
                                    "Me indica clave incorrecta al iniciar sesión y necesito enviar un documento urgente."
                                </p>

                                <!-- Clasificación Automática -->
                                <div class="rs-triaje-box">
                                    <div class="rs-triaje-title">
                                        <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                            <polygon points="13 2 3 14 12 14 11 22 21 10 12 10 13 2"></polygon>
                                        </svg>
                                        <span>Clasificación automática</span>
                                    </div>
                                    <div class="rs-triaje-tags">
                                        <span class="rs-tag-item rs-tag-category">
                                            <svg width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2"></path><circle cx="12" cy="7" r="4"></circle></svg>
                                            Cuentas y Accesos
                                        </span>
                                        <span class="rs-tag-item rs-tag-priority">
                                            <svg width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="12" cy="12" r="10"></circle><line x1="12" y1="8" x2="12" y2="12"></line><line x1="12" y1="16" x2="12.01" y2="16"></line></svg>
                                            Prioridad: Alta
                                        </span>
                                        <span class="rs-tag-item rs-tag-service">
                                            <svg width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M4 4h16c1.1 0 2 .9 2 2v12c0 1.1-.9 2-2 2H4c-1.1 0-2-.9-2-2V6c0-1.1.9-2 2-2z"></path><polyline points="22,6 12,13 2,6"></polyline></svg>
                                            Correo Institucional
                                        </span>
                                    </div>
                                </div>
                            </div>

                            <!-- Evidencia adjunta y área asignada -->
                            <div class="rs-ticket-footer-row">
                                <span class="rs-ticket-service-badge">
                                    <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z"></path></svg>
                                    Área: Soporte de Accesos
                                </span>
                                <span class="rs-attachment-chip">
                                    <svg width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M21.44 11.05l-9.19 9.19a6 6 0 0 1-8.49-8.49l9.19-9.19a4 4 0 0 1 5.66 5.66l-9.2 9.19a2 2 0 0 1-2.83-2.83l8.49-8.48"></path></svg>
                                    captura_error.png
                                </span>
                            </div>
                        </div>

                        <!-- Columna Derecha: Soluciones con Manuales Oficiales -->
                        <div class="rs-mockup-col-rag">
                            <div>
                                <div class="rs-rag-header">
                                    <span class="rs-rag-title">
                                        <svg class="rs-rag-title-icon" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                            <path d="M21 16V8a2 2 0 0 0-1-1.73l-7-4a2 2 0 0 0-2 0l-7 4A2 2 0 0 0 3 8v8a2 2 0 0 0 1 1.73l7 4a2 2 0 0 0 2 0l7-4A2 2 0 0 0 21 16z"></path>
                                            <polyline points="3.27 6.96 12 12.01 20.73 6.96"></polyline>
                                            <line x1="12" y1="22.08" x2="12" y2="12"></line>
                                        </svg>
                                        Asistente de Soluciones
                                    </span>
                                    <span class="rs-rag-badge">
                                        <span class="live-dot"></span>
                                        Manuales Oficiales
                                    </span>
                                </div>

                                <div class="rs-rag-sources">
                                    <span class="rs-sources-label">Guías consultadas:</span>
                                    <div class="rs-sources-list">
                                        <div class="rs-source-item">
                                            <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"></path><polyline points="14 2 14 8 20 8"></polyline><line x1="16" y1="13" x2="8" y2="13"></line><line x1="16" y1="17" x2="8" y2="17"></line></svg>
                                            <span>Manual de Correo Institucional (§2.1)</span>
                                        </div>
                                        <div class="rs-source-item">
                                            <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"></path><polyline points="14 2 14 8 20 8"></polyline><line x1="16" y1="13" x2="8" y2="13"></line><line x1="16" y1="17" x2="8" y2="17"></line></svg>
                                            <span>Guía de Recuperación de Acceso</span>
                                        </div>
                                    </div>
                                </div>

                                <div class="rs-rag-solution-box">
                                    <h5>Pasos sugeridos para el técnico:</h5>
                                    <ol>
                                        <li>Revisar si la cuenta tiene bloqueo temporal por intentos fallidos.</li>
                                        <li>Generar una clave provisional y enviarla al correo alterno.</li>
                                        <li>Confirmar el acceso del usuario en una nueva sesión.</li>
                                    </ol>
                                </div>
                            </div>

                            <div class="rs-rag-actions">
                                <button type="button" class="rs-action-btn rs-action-accept">
                                    <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                        <polyline points="20 6 9 17 4 12"></polyline>
                                    </svg>
                                    <span>Aceptar</span>
                                </button>
                                <button type="button" class="rs-action-btn rs-action-modify">
                                    <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                        <path d="M12 20h9"></path>
                                        <path d="M16.5 3.5a2.121 2.121 0 0 1 3 3L7 19l-4 1 1-4L16.5 3.5z"></path>
                                    </svg>
                                    <span>Modificar</span>
                                </button>
                                <button type="button" class="rs-action-btn rs-action-discard">
                                    <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                        <line x1="18" y1="6" x2="6" y2="18"></line>
                                        <line x1="6" y1="6" x2="18" y2="18"></line>
                                    </svg>
                                    <span>Descartar</span>
                                </button>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <!-- ====================================================================
         SECCIÓN 3: CÓMO TE AYUDAMOS EN 3 PASOS (#pilares)
         ==================================================================== -->
    <section class="rs-pillars-section" id="pilares">
        <div class="rs-container">
            <div class="rs-section-header rs-section-header-compact rs-reveal">
                <span class="rs-badge rs-badge-brand">EN 3 PASOS SIMPLES</span>
                <h2>Cómo te ayudamos</h2>
                <p>Reportar y resolver una falla tecnológica ahora es rápido, claro y sin trámites.</p>
            </div>

            <div class="rs-steps-grid">
                <!-- Paso 1 -->
                <div class="rs-pillar-card rs-step-card rs-reveal rs-reveal-delay-1">
                    <div class="rs-step-top">
                        <span class="rs-step-number" aria-hidden="true">1</span>
                        <div class="rs-pillar-icon">
                            <svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">
                                <path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"></path>
                                <polyline points="14 2 14 8 20 8"></polyline>
                                <line x1="12" y1="18" x2="12" y2="12"></line>
                                <line x1="9" y1="15" x2="15" y2="15"></line>
                            </svg>
                        </div>
                    </div>
                    <h3 class="rs-pillar-title">Reportas en segundos</h3>
                    <p class="rs-pillar-desc">
                        Escribes qué falla y adjuntas una foto, sin crear cuentas.
                    </p>
                </div>

                <!-- Paso 2 -->
                <div class="rs-pillar-card rs-step-card rs-reveal rs-reveal-delay-2">
                    <div class="rs-step-top">
                        <span class="rs-step-number" aria-hidden="true">2</span>
                        <div class="rs-pillar-icon">
                            <svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">
                                <polygon points="13 2 3 14 12 14 11 22 21 10 12 10 13 2"></polygon>
                            </svg>
                        </div>
                    </div>
                    <h3 class="rs-pillar-title">Derivación automática</h3>
                    <p class="rs-pillar-desc">
                        El sistema clasifica tu caso y lo asigna al técnico correcto.
                    </p>
                </div>

                <!-- Paso 3 -->
                <div class="rs-pillar-card rs-step-card rs-reveal rs-reveal-delay-3">
                    <div class="rs-step-top">
                        <span class="rs-step-number" aria-hidden="true">3</span>
                        <div class="rs-pillar-icon">
                            <svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">
                                <path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z"></path>
                                <polyline points="9 12 11 14 15 10"></polyline>
                            </svg>
                        </div>
                    </div>
                    <h3 class="rs-pillar-title">Solución verificada</h3>
                    <p class="rs-pillar-desc">
                        Recibes respuesta basada en manuales oficiales y sigues el estado en vivo.
                    </p>
                </div>
            </div>
        </div>
    </section>

    <!-- ====================================================================
         SECCIÓN 4: BLOQUES ALTERNADOS ESTILO STEAM (SCROLL DIFUMINADO)
         ==================================================================== -->
    <section class="rs-feature-block-section" id="funcionalidades">
        <div class="rs-container">
            <!-- Bloque A: Atención sin demoras -->
            <div class="rs-feature-row">
                <div class="rs-feature-content rs-feature-steam rs-reveal">
                    <h2 class="rs-feature-title">Atención sin demoras</h2>
                    <p class="rs-feature-desc">
                        Clasificamos tu reporte automáticamente para derivarlo al técnico indicado, con historial seguro y transparente de cada avance en vivo.
                    </p>
                    <a href="index.php?ruta=seguimiento" class="rs-feature-link">
                        <span>Consultar estado de ticket</span>
                        <span aria-hidden="true">→</span>
                    </a>
                </div>

                <!-- Visual: Mini-Tabla Bandeja Supervisor con difuminado progresivo al scroll -->
                <div class="rs-mockup-supervisor-table rs-scroll-fade-visual">
                    <div class="rs-mockup-table-head">
                        <h4>Bandeja de Incidencias Pendientes</h4>
                        <span class="rs-badge rs-badge-subtle">Activos</span>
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
                                <td><strong class="rs-table-code">TCK-0042</strong></td>
                                <td>Correo Institucional</td>
                                <td><span class="rs-priority-badge rs-priority-high">Alta</span></td>
                                <td><span class="rs-ui-badge badge-status-atencion">En Atención</span></td>
                            </tr>
                            <tr>
                                <td><strong class="rs-table-code">TCK-0041</strong></td>
                                <td>Wi-Fi Pabellón B</td>
                                <td><span class="rs-priority-badge rs-priority-medium">Media</span></td>
                                <td><span class="rs-ui-badge badge-status-registrado">Registrado</span></td>
                            </tr>
                            <tr>
                                <td><strong class="rs-table-code">TCK-0040</strong></td>
                                <td>Laboratorio 03 (Impresora)</td>
                                <td><span class="rs-priority-badge rs-priority-low">Baja</span></td>
                                <td><span class="rs-ui-badge badge-status-resuelto">Resuelto</span></td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            </div>

            <div class="rs-feature-spacer" aria-hidden="true"></div>

            <!-- Bloque B: Soluciones con manuales oficiales -->
            <div class="rs-feature-row reverse" id="asistente-rag">
                <div class="rs-feature-content rs-feature-steam rs-reveal">
                    <h2 class="rs-feature-title">Soluciones con manuales oficiales</h2>
                    <p class="rs-feature-desc">
                        La IA consulta guías institucionales aprobadas para dar respuestas exactas, sin inventar pasos y siempre revisadas por un técnico.
                    </p>
                    <a href="index.php?ruta=ticket" class="rs-feature-link">
                        <span>Registrar un nuevo ticket</span>
                        <span aria-hidden="true">→</span>
                    </a>
                </div>

                <!-- Visual: Comparación clara con difuminado progresivo al scroll -->
                <div class="rs-tabs-card rs-scroll-fade-visual">
                    <div class="rs-tabs-nav" role="tablist">
                        <button type="button" class="rs-tab-btn" data-tab="tab-sin-rag" role="tab">Sin respaldo</button>
                        <button type="button" class="rs-tab-btn active" data-tab="tab-con-rag" role="tab">Con manuales oficiales</button>
                    </div>

                    <!-- Vista 1: Sin respaldo -->
                    <div class="rs-tab-pane" id="tab-sin-rag" role="tabpanel">
                        <div class="rs-tab-content-box rs-tab-box-danger">
                            <div class="rs-tab-box-head">
                                <span class="rs-tab-status rs-tab-status-danger">Respuesta genérica</span>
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
                    </div>

                    <!-- Vista 2: Con manuales oficiales -->
                    <div class="rs-tab-pane active" id="tab-con-rag" role="tabpanel">
                        <div class="rs-tab-content-box rs-tab-box-brand">
                            <div class="rs-tab-box-head">
                                <span class="rs-tab-status rs-tab-status-brand">Solución con respaldo oficial</span>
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
            </div>
        </div>
    </section>

    <!-- ====================================================================
         SECCIÓN 5: UN ESPACIO PARA CADA USUARIO (#roles)
         ==================================================================== -->
    <section class="rs-roles-section" id="roles">
        <div class="rs-container">
            <div class="rs-section-header rs-reveal">
                <span class="rs-badge rs-badge-brand">ACCESOS CLAROS</span>
                <h2>Un espacio para cada usuario</h2>
                <p>Cada persona ve únicamente las herramientas que necesita, sin menús complicados.</p>
            </div>

            <div class="rs-roles-grid">
                <!-- Rol 1: Solicitante -->
                <div class="rs-role-card rs-reveal rs-reveal-delay-1">
                    <div>
                        <div class="rs-role-icon">
                            <svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round">
                                <path d="M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2"></path>
                                <circle cx="12" cy="7" r="4"></circle>
                            </svg>
                        </div>
                        <h3 class="rs-role-name">Usuario Solicitante</h3>
                        <p class="rs-role-desc">Para estudiantes, docentes y personal que necesitan ayuda rápida.</p>

                        <ul class="rs-role-permissions">
                            <li class="rs-perm-item">
                                <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><polyline points="20 6 9 17 4 12"></polyline></svg>
                                <span>Reporta fallas con foto, sin crear cuenta</span>
                            </li>
                            <li class="rs-perm-item">
                                <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><polyline points="20 6 9 17 4 12"></polyline></svg>
                                <span>Recibe tu código <code>TCK-XXXX</code> al instante</span>
                            </li>
                            <li class="rs-perm-item">
                                <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><polyline points="20 6 9 17 4 12"></polyline></svg>
                                <span>Consulta el avance y la solución en vivo</span>
                            </li>
                        </ul>
                    </div>

                    <a href="index.php?ruta=ticket" class="rs-btn rs-btn-secondary">Reportar Incidencia</a>
                </div>

                <!-- Rol 2: Técnico de Soporte (Destacada) -->
                <div class="rs-role-card highlighted rs-reveal rs-reveal-delay-2">
                    <span class="rs-role-top-badge">Asistido por IA</span>
                    <div>
                        <div class="rs-role-icon">
                            <svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round">
                                <path d="M14.7 6.3a1 1 0 0 0 0 1.4l1.6 1.6a1 1 0 0 0 1.4 0l3.77-3.77a6 6 0 0 1-7.94 7.94l-6.91 6.91a2.12 2.12 0 0 1-3-3l6.91-6.91a6 6 0 0 1 7.94-7.94l-3.76 3.76z"></path>
                            </svg>
                        </div>
                        <h3 class="rs-role-name">Técnico de Soporte</h3>
                        <p class="rs-role-desc">Para especialistas que atienden casos con apoyo de manuales oficiales.</p>

                        <ul class="rs-role-permissions">
                            <li class="rs-perm-item">
                                <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><polyline points="20 6 9 17 4 12"></polyline></svg>
                                <span>Bandeja ordenada por prioridad de atención</span>
                            </li>
                            <li class="rs-perm-item">
                                <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><polyline points="20 6 9 17 4 12"></polyline></svg>
                                <span>Soluciones con manuales oficiales a un clic</span>
                            </li>
                            <li class="rs-perm-item">
                                <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><polyline points="20 6 9 17 4 12"></polyline></svg>
                                <span>Aprueba, edita o descarta cada sugerencia</span>
                            </li>
                        </ul>
                    </div>

                    <a href="index.php?ruta=login" class="rs-btn rs-btn-primary">Acceso Técnico</a>
                </div>

                <!-- Rol 3: Supervisor de Soporte -->
                <div class="rs-role-card rs-reveal rs-reveal-delay-3">
                    <div>
                        <div class="rs-role-icon">
                            <svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round">
                                <path d="M12 20h9"></path>
                                <path d="M16.5 3.5a2.121 2.121 0 0 1 3 3L7 19l-4 1 1-4L16.5 3.5z"></path>
                            </svg>
                        </div>
                        <h3 class="rs-role-name">Supervisor de Soporte</h3>
                        <p class="rs-role-desc">Para coordinadores que asignan casos y verifican la calidad del servicio.</p>

                        <ul class="rs-role-permissions">
                            <li class="rs-perm-item">
                                <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><polyline points="20 6 9 17 4 12"></polyline></svg>
                                <span>Confirma o ajusta la clasificación automática</span>
                            </li>
                            <li class="rs-perm-item">
                                <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><polyline points="20 6 9 17 4 12"></polyline></svg>
                                <span>Asigna tickets según carga del equipo</span>
                            </li>
                            <li class="rs-perm-item">
                                <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><polyline points="20 6 9 17 4 12"></polyline></svg>
                                <span>Historial seguro y transparente de cada caso</span>
                            </li>
                        </ul>
                    </div>

                    <a href="index.php?ruta=login" class="rs-btn rs-btn-secondary">Panel Supervisor</a>
                </div>
            </div>
        </div>
    </section>

    <!-- ====================================================================
         SECCIÓN 6: RESPALDO TECNOLÓGICO (#tecnologias)
         ==================================================================== -->
    <section class="rs-tech-strip-section rs-reveal" id="tecnologias">
        <div class="rs-container">
            <p class="rs-tech-strip-title">Respaldo tecnológico del sistema</p>
            <div class="rs-tech-chips-wrapper">
                <div class="rs-tech-chip">
                    <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M16 18l6-6-6-6M8 6l-6 6 6 6"></path></svg>
                    <span>PHP 8 + PDO</span>
                </div>
                <div class="rs-tech-chip">
                    <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><ellipse cx="12" cy="5" rx="9" ry="3"></ellipse><path d="M21 12c0 1.66-4 3-9 3s-9-1.34-9-3"></path><path d="M3 5v14c0 1.66 4 3 9 3s9-1.34 9-3V5"></path></svg>
                    <span>MySQL InnoDB</span>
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

    <!-- ====================================================================
         SECCIÓN 7: EQUIPO DE DESARROLLO (#equipo)
         ==================================================================== -->
    <section class="rs-team-section" id="equipo">
        <div class="rs-container">
            <div class="rs-section-header rs-reveal">
                <span class="rs-badge rs-badge-brand">EQUIPO NEXUSDESK • GRUPO 02</span>
                <h2>Ingeniería de Sistemas e Informática</h2>
                <p>Universidad Nacional del Santa — Aplicaciones Distribuidas I (Ciclo 2026-II)</p>
            </div>

            <!-- Fila Superior: 3 Integrantes -->
            <div class="rs-team-grid">
                <!-- Integrante 1 -->
                <div class="rs-team-card rs-reveal rs-reveal-delay-1">
                    <div class="rs-team-avatar">KJ</div>
                    <div class="rs-team-info">
                        <h4 class="rs-team-name">Carrillo Navarro, Kelvin Jefferson</h4>
                        <p class="rs-team-role">Documentación y Calidad</p>
                        <span class="rs-team-code">0202414008</span>
                    </div>
                </div>

                <!-- Integrante 2 -->
                <div class="rs-team-card rs-reveal rs-reveal-delay-2">
                    <div class="rs-team-avatar">AL</div>
                    <div class="rs-team-info">
                        <h4 class="rs-team-name">Carranza Albujar, Anthony Leonardo</h4>
                        <p class="rs-team-role">Inteligencia Artificial (RAG)</p>
                        <span class="rs-team-code">0202414007</span>
                    </div>
                </div>

                <!-- Integrante 3 -->
                <div class="rs-team-card rs-reveal rs-reveal-delay-3">
                    <div class="rs-team-avatar">MA</div>
                    <div class="rs-team-info">
                        <h4 class="rs-team-name">Crisanto Santiago, Michel Aurelio</h4>
                        <p class="rs-team-role">Base de Datos (MySQL 3FN)</p>
                        <span class="rs-team-code">0202414013</span>
                    </div>
                </div>
            </div>

            <!-- Fila Inferior: 2 Integrantes Centrados -->
            <div class="rs-team-grid-bottom">
                <!-- Integrante 4 -->
                <div class="rs-team-card rs-reveal rs-reveal-delay-1">
                    <div class="rs-team-avatar">JN</div>
                    <div class="rs-team-info">
                        <h4 class="rs-team-name">Norabuena Melgarejo, Joshua</h4>
                        <p class="rs-team-role">Frontend e Interfaz</p>
                        <span class="rs-team-code">0202414031</span>
                    </div>
                </div>

                <!-- Integrante 5 -->
                <div class="rs-team-card rs-reveal rs-reveal-delay-2">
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

    <!-- ====================================================================
         SECCIÓN 8: BANNER CTA FINAL
         ==================================================================== -->
    <section class="rs-cta-section" id="contacto-cta">
        <div class="rs-container">
            <div class="rs-cta-banner rs-reveal">
                <h2 class="rs-cta-title">¿Necesitas ayuda o revisar un ticket?</h2>
                <p class="rs-cta-desc">
                    Envía tu reporte con una foto en menos de un minuto o consulta el avance con tu código.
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
                        <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round">
                            <circle cx="11" cy="11" r="8"></circle>
                            <line x1="21" y1="21" x2="16.65" y2="16.65"></line>
                        </svg>
                        <span>Consultar Estado</span>
                    </a>
                </div>
            </div>
        </div>
    </section>

    <!-- ====================================================================
         SECCIÓN 8: FOOTER ESTRUCTURADO
         ==================================================================== -->
    <footer class="rs-footer">
        <div class="rs-container">
            <div class="rs-footer-grid">
                <!-- Columna 1: Marca y Propuesta -->
                <div class="rs-footer-brand">
                    <h3>
                        <span class="rs-footer-brand-icon">
                            <img src="assets/img/LogoHelpDesk.png" alt="Logo HelpDesk RAG">
                        </span>
                        HelpDesk RAG
                    </h3>
                    <p class="rs-footer-desc">
                        Plataforma web para gestión inteligente de tickets y soporte TI potenciada con PLN y RAG sobre manuales institucionales universitarios.
                    </p>
                </div>

                <!-- Columna 2: Navegación -->
                <div class="rs-footer-col">
                    <h4>Navegación</h4>
                    <ul class="rs-footer-links">
                        <li><a href="#top">Inicio</a></li>
                        <li><a href="#pilares">Cómo te ayudamos</a></li>
                        <li><a href="#funcionalidades">Atención sin demoras</a></li>
                        <li><a href="#asistente-rag">Manuales oficiales</a></li>
                        <li><a href="#roles">Roles</a></li>
                        <li><a href="#tecnologias">Tecnologías</a></li>
                        <li><a href="#equipo">Equipo</a></li>
                    </ul>
                </div>

                <!-- Columna 3: Accesos del Sistema -->
                <div class="rs-footer-col">
                    <h4>Accesos Directos</h4>
                    <ul class="rs-footer-links">
                        <li><a href="index.php?ruta=ticket">Crear Ticket</a></li>
                        <li><a href="index.php?ruta=seguimiento">Seguimiento de Ticket</a></li>
                        <li><a href="index.php?ruta=login">Acceso ERP / Personal TI</a></li>
                        <li><a href="index.php?ruta=panel">Panel de Control</a></li>
                    </ul>
                </div>

                <!-- Columna 4: Info Académica -->
                <div class="rs-footer-col">
                    <h4>Información Académica</h4>
                    <p class="rs-footer-academic">
                        <strong>Universidad Nacional del Santa</strong><br>
                        Escuela de Ingeniería de Sistemas e Informática<br>
                        Aplicaciones Distribuidas I • Ciclo 2026-II<br>
                        <span class="rs-footer-team">Equipo NexusDesk — Grupo 02</span>
                    </p>
                </div>
            </div>

            <div class="rs-footer-bottom">
                <span>&copy; 2026 NexusDesk — Grupo 02. Universidad Nacional del Santa. Todos los derechos reservados.</span>
                <span>Arquitectura Distribuida • PHP/PDO + MySQL InnoDB 3FN</span>
            </div>
        </div>
    </footer>

    <!-- Scripts: Sistema de Tema y Animaciones de la Landing -->
    <script src="assets/js/theme.js?v=20261204c"></script>
    <script src="assets/js/landing.js?v=20261204h"></script>
</body>
</html>
