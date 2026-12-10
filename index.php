<?php
// index.php - Landing Page Pública (Arquitectura Cliente-Servidor)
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
    <title>HelpDesk - Gestión de Tickets y Soporte TI</title>
    <link rel="icon" type="image/png" href="<?= htmlspecialchars(asset_url('assets/img/LogoHelpDesk.png'), ENT_QUOTES, 'UTF-8') ?>">

    <!-- Script Anti-FOUC para prevenir parpadeo de tema -->
    <script>
        (function() {
            const saved = localStorage.getItem('helpdesk-theme');
            const theme = saved || (window.matchMedia('(prefers-color-scheme: dark)').matches ? 'dark' : 'light');
            document.documentElement.setAttribute('data-theme', theme);
        })();
    </script>

    <!-- Sistema Global de Temas y Estilos de la Landing -->
    <link rel="stylesheet" href="<?= htmlspecialchars(asset_url('assets/css/theme.css'), ENT_QUOTES, 'UTF-8') ?>">
    <link rel="stylesheet" href="<?= htmlspecialchars(asset_url('assets/css/landing.css'), ENT_QUOTES, 'UTF-8') ?>">
</head>
<body class="landing-body landing-single-screen" id="top">

    <!-- NAVBAR CORPORATIVO -->
    <header class="rs-navbar-wrapper">
        <div class="rs-topbar-grid">
            <div class="rs-topbar-left">
                <a href="index.php" class="rs-brand-titulo" title="HelpDesk RAG">
                    <img src="<?= htmlspecialchars(asset_url('assets/img/LogoTitulo.png'), ENT_QUOTES, 'UTF-8') ?>" alt="HelpDesk RAG" class="logo-light">
                    <img src="<?= htmlspecialchars(asset_url('assets/img/LogoTitulo-dark.png'), ENT_QUOTES, 'UTF-8') ?>" alt="HelpDesk RAG" class="logo-dark">
                </a>
            </div>

            <button type="button" class="rs-mobile-nav-toggle" id="rs-mobile-nav-btn" aria-label="Abrir menú de navegación" aria-expanded="false" aria-controls="rs-primary-nav">
                <svg class="rs-menu-icon-open" width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                    <line x1="3" y1="6" x2="21" y2="6"></line>
                    <line x1="3" y1="12" x2="21" y2="12"></line>
                    <line x1="3" y1="18" x2="21" y2="18"></line>
                </svg>
                <svg class="rs-menu-icon-close" width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                    <line x1="18" y1="6" x2="6" y2="18"></line>
                    <line x1="6" y1="6" x2="18" y2="18"></line>
                </svg>
            </button>

            <nav class="rs-topbar-right" id="rs-primary-nav" aria-label="Navegación principal">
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
                        </a>
                    <?php else: ?>
                        <a href="login.php" class="rs-btn rs-btn-primary rs-nav-login">
                            <span>Acceder</span>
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
            <div class="rs-hero-banner-fade" aria-hidden="true"></div>

            <!-- Escena natural viva sobre el fondo del robot (césped mecido por el viento + hojas en Light y Dark) -->
            <div class="rs-living-grass" aria-hidden="true">
                <!-- Césped izquierdo-centro de la colina (detrás del carrusel) -->
                <svg class="rs-grass-cluster rs-grass-center" viewBox="0 0 520 210" fill="none" preserveAspectRatio="xMidYMax meet">
                    <!-- Capa posterior (más oscura, movimiento lento) -->
                    <g class="rs-sway rs-sway-slow" style="transform-origin: 110px 210px;">
                        <path class="g-dark" d="M78 212 C74 176, 62 146, 46 122 C66 142, 82 168, 92 212 Z"/>
                        <path class="g-dark" d="M108 212 C108 168, 102 132, 92 104 C112 132, 122 168, 124 212 Z"/>
                        <path class="g-dark" d="M138 212 C142 174, 152 140, 166 112 C158 148, 154 178, 152 212 Z"/>
                    </g>
                    <g class="rs-sway rs-sway-med" style="transform-origin: 270px 210px;">
                        <path class="g-dark" d="M222 212 C214 166, 198 124, 178 90 C206 118, 226 160, 238 212 Z"/>
                        <path class="g-dark" d="M262 212 C258 158, 248 112, 234 74 C262 110, 274 156, 278 212 Z"/>
                        <path class="g-dark" d="M302 212 C308 162, 320 118, 340 84 C328 126, 322 168, 318 212 Z"/>
                        <path class="g-dark" d="M342 212 C352 168, 368 130, 392 98 C374 136, 364 172, 358 212 Z"/>
                    </g>
                    <g class="rs-sway rs-sway-slow" style="transform-origin: 430px 210px;">
                        <path class="g-dark" d="M398 212 C394 164, 384 122, 368 88 C394 120, 408 162, 414 212 Z"/>
                        <path class="g-dark" d="M442 212 C448 162, 464 118, 488 84 C470 124, 462 166, 458 212 Z"/>
                    </g>

                    <!-- Capa intermedia (verde oliva medio + tallos de flores) -->
                    <g class="rs-sway rs-sway-breeze" style="transform-origin: 155px 210px;">
                        <path class="g-mid" d="M96 212 C88 176, 74 146, 56 124 C80 144, 98 172, 110 212 Z"/>
                        <path class="g-mid" d="M134 212 C132 168, 126 130, 118 96 C138 128, 148 166, 150 212 Z"/>
                        <path class="g-mid" d="M168 212 C174 168, 188 132, 206 102 C194 140, 186 174, 184 212 Z"/>
                        <!-- Flor silvestre 1 -->
                        <path class="g-stem" d="M154 212 C152 174, 148 144, 140 118"/>
                        <g class="g-flower" transform="translate(140 116)">
                            <circle cx="0" cy="-4.5" r="3.4" class="g-petal"/>
                            <circle cx="4.3" cy="-1.2" r="3.4" class="g-petal"/>
                            <circle cx="2.6" cy="3.8" r="3.4" class="g-petal"/>
                            <circle cx="-2.6" cy="3.8" r="3.4" class="g-petal"/>
                            <circle cx="-4.3" cy="-1.2" r="3.4" class="g-petal"/>
                            <circle cx="0" cy="0" r="2.4" class="g-core"/>
                        </g>
                    </g>
                    <g class="rs-sway rs-sway-gust" style="transform-origin: 315px 210px;">
                        <path class="g-mid" d="M242 212 C232 164, 214 120, 192 84 C222 116, 244 158, 258 212 Z"/>
                        <path class="g-mid" d="M286 212 C284 154, 276 104, 264 62 C290 102, 302 152, 304 212 Z"/>
                        <path class="g-mid" d="M326 212 C334 158, 350 112, 372 74 C356 118, 346 162, 342 212 Z"/>
                        <path class="g-mid" d="M370 212 C382 166, 400 126, 424 92 C404 132, 392 170, 386 212 Z"/>
                        <!-- Flor silvestre 2 -->
                        <path class="g-stem" d="M312 212 C316 168, 326 130, 342 98"/>
                        <g class="g-flower" transform="translate(342 96)">
                            <circle cx="0" cy="-5" r="3.8" class="g-petal"/>
                            <circle cx="4.8" cy="-1.4" r="3.8" class="g-petal"/>
                            <circle cx="2.9" cy="4.1" r="3.8" class="g-petal"/>
                            <circle cx="-2.9" cy="4.1" r="3.8" class="g-petal"/>
                            <circle cx="-4.8" cy="-1.4" r="3.8" class="g-petal"/>
                            <circle cx="0" cy="0" r="2.6" class="g-core"/>
                        </g>
                    </g>

                    <!-- Capa frontal iluminada (briznas altas ágiles) -->
                    <g class="rs-sway rs-sway-gust-alt" style="transform-origin: 250px 210px;">
                        <path class="g-light" d="M188 212 C180 174, 166 142, 148 116 C174 140, 192 172, 202 212 Z"/>
                        <path class="g-light" d="M268 212 C264 164, 252 122, 236 86 C264 120, 278 162, 282 212 Z"/>
                        <path class="g-tip" d="M352 212 C360 168, 376 130, 398 98 C382 136, 372 172, 368 212 Z"/>
                        <path class="g-light" d="M424 212 C432 174, 448 140, 470 112 C452 146, 442 178, 438 212 Z"/>
                        <!-- Flor silvestre 3 -->
                        <path class="g-stem" d="M412 212 C408 176, 400 148, 390 124"/>
                        <g class="g-flower" transform="translate(390 122)">
                            <circle cx="0" cy="-4" r="3.1" class="g-petal"/>
                            <circle cx="3.8" cy="-1.1" r="3.1" class="g-petal"/>
                            <circle cx="2.3" cy="3.3" r="3.1" class="g-petal"/>
                            <circle cx="-2.3" cy="3.3" r="3.1" class="g-petal"/>
                            <circle cx="-3.8" cy="-1.1" r="3.1" class="g-petal"/>
                            <circle cx="0" cy="0" r="2.1" class="g-core"/>
                        </g>
                    </g>
                </svg>

                <!-- Borde bajo del césped frente a la roca del robot -->
                <svg class="rs-grass-cluster rs-grass-front-right" viewBox="0 0 360 140" fill="none" preserveAspectRatio="xMidYMax meet">
                    <g class="rs-sway rs-sway-med" style="transform-origin: 120px 140px;">
                        <path class="g-dark" d="M34 142 C28 112, 18 86, 6 64 C24 84, 38 110, 46 142 Z"/>
                        <path class="g-mid" d="M68 142 C66 106, 60 76, 52 50 C70 76, 80 106, 82 142 Z"/>
                        <path class="g-light" d="M104 142 C110 108, 122 80, 138 56 C126 86, 118 112, 116 142 Z"/>
                        <path class="g-dark" d="M148 142 C144 110, 136 82, 124 58 C144 82, 156 108, 162 142 Z"/>
                    </g>
                    <g class="rs-sway rs-sway-gust" style="transform-origin: 255px 140px;">
                        <path class="g-mid" d="M196 142 C192 104, 184 72, 172 44 C196 72, 208 104, 212 142 Z"/>
                        <path class="g-light" d="M238 142 C244 102, 258 68, 276 40 C262 76, 254 108, 252 142 Z"/>
                        <path class="g-dark" d="M282 142 C288 108, 302 78, 320 54 C306 86, 298 112, 296 142 Z"/>
                        <path class="g-tip" d="M318 142 C326 112, 340 86, 356 64 C342 92, 334 116, 332 142 Z"/>
                    </g>
                </svg>

                <!-- Césped alto de la ladera derecha (junto al robot) -->
                <svg class="rs-grass-cluster rs-grass-right" viewBox="0 0 420 340" fill="none" preserveAspectRatio="xMaxYMax meet">
                    <!-- Fondo oscuro -->
                    <g class="rs-sway rs-sway-slow" style="transform-origin: 270px 340px;">
                        <path class="g-dark" d="M174 342 C164 274, 146 212, 118 158 C156 206, 180 268, 194 342 Z"/>
                        <path class="g-dark" d="M226 342 C220 264, 206 196, 184 134 C222 192, 240 260, 246 342 Z"/>
                        <path class="g-dark" d="M280 342 C284 256, 294 182, 310 112 C302 186, 298 260, 298 342 Z"/>
                        <path class="g-dark" d="M336 342 C346 250, 362 168, 386 92 C368 172, 358 254, 354 342 Z"/>
                        <path class="g-dark" d="M382 342 C392 252, 404 172, 418 104 C408 178, 402 256, 398 342 Z"/>
                    </g>

                    <!-- Capa media exuberante -->
                    <g class="rs-sway rs-sway-breeze" style="transform-origin: 310px 340px;">
                        <path class="g-mid" d="M142 342 C130 286, 110 236, 82 194 C118 232, 144 282, 160 342 Z"/>
                        <path class="g-mid" d="M202 342 C194 270, 178 206, 154 148 C192 202, 214 266, 222 342 Z"/>
                        <path class="g-mid" d="M256 342 C256 258, 250 184, 240 116 C266 182, 276 256, 276 342 Z"/>
                        <path class="g-mid" d="M312 342 C320 256, 336 178, 360 106 C344 182, 334 258, 330 342 Z"/>
                        <path class="g-mid" d="M364 342 C376 244, 394 156, 418 76 C398 162, 386 248, 382 342 Z"/>
                        <!-- Espiga / flor derecha -->
                        <path class="g-stem" d="M294 342 C292 276, 286 218, 274 166"/>
                        <g class="g-flower" transform="translate(274 164)">
                            <circle cx="0" cy="-4.5" r="3.4" class="g-petal"/>
                            <circle cx="4.3" cy="-1.2" r="3.4" class="g-petal"/>
                            <circle cx="2.6" cy="3.8" r="3.4" class="g-petal"/>
                            <circle cx="-2.6" cy="3.8" r="3.4" class="g-petal"/>
                            <circle cx="-4.3" cy="-1.2" r="3.4" class="g-petal"/>
                            <circle cx="0" cy="0" r="2.3" class="g-core"/>
                        </g>
                    </g>

                    <!-- Capa frontal luminosa con ráfagas rápidas -->
                    <g class="rs-sway rs-sway-gust" style="transform-origin: 340px 340px;">
                        <path class="g-light" d="M182 342 C170 282, 150 228, 124 182 C160 224, 184 278, 198 342 Z"/>
                        <path class="g-tip" d="M244 342 C238 272, 226 210, 208 154 C240 206, 256 268, 262 342 Z"/>
                        <path class="g-light" d="M298 342 C304 268, 318 200, 340 138 C326 204, 318 270, 314 342 Z"/>
                        <path class="g-tip" d="M348 342 C360 258, 380 182, 408 114 C386 188, 374 262, 368 342 Z"/>
                        <path class="g-light" d="M392 342 C402 276, 412 216, 422 162 C414 220, 408 278, 404 342 Z"/>
                    </g>
                </svg>
            </div>

            <!-- Hojas ilustradas movidas por la brisa (Light & Dark Mode) + luciérnagas sutiles nocturnas -->
            <div class="rs-ambient-wind" aria-hidden="true">
                <svg class="rs-leaf-defs" width="0" height="0" aria-hidden="true">
                    <defs>
                        <symbol id="rs-leaf-a" viewBox="0 0 32 18">
                            <path d="M2 12 C9 2, 22 1, 30 6 C23 15, 11 17, 2 12 Z" fill="currentColor" stroke="var(--leaf-outline)" stroke-width="1.35" stroke-linejoin="round"/>
                            <path d="M4 11.5 C12 9.5, 20 7.8, 27.5 6.4" stroke="var(--leaf-vein)" stroke-width="1" stroke-linecap="round" fill="none"/>
                        </symbol>
                        <symbol id="rs-leaf-b" viewBox="0 0 28 20">
                            <path d="M2 15 C6 4, 18 1, 26 4 C23 14, 12 19, 2 15 Z" fill="currentColor" stroke="var(--leaf-outline)" stroke-width="1.35" stroke-linejoin="round"/>
                            <path d="M4 14 C11 11, 18 8, 24 5" stroke="var(--leaf-vein)" stroke-width="1" stroke-linecap="round" fill="none"/>
                        </symbol>
                    </defs>
                </svg>
                <span class="rs-wind-leaf l1"><svg viewBox="0 0 32 18"><use href="#rs-leaf-a"/></svg></span>
                <span class="rs-wind-leaf l2"><svg viewBox="0 0 28 20"><use href="#rs-leaf-b"/></svg></span>
                <span class="rs-wind-leaf l3"><svg viewBox="0 0 32 18"><use href="#rs-leaf-a"/></svg></span>
                <span class="rs-wind-leaf l4"><svg viewBox="0 0 28 20"><use href="#rs-leaf-b"/></svg></span>
                <span class="rs-wind-leaf l5"><svg viewBox="0 0 32 18"><use href="#rs-leaf-a"/></svg></span>
                <span class="rs-wind-leaf l6"><svg viewBox="0 0 28 20"><use href="#rs-leaf-b"/></svg></span>
                <span class="rs-wind-leaf l7"><svg viewBox="0 0 32 18"><use href="#rs-leaf-a"/></svg></span>
                <span class="rs-wind-leaf l8"><svg viewBox="0 0 28 20"><use href="#rs-leaf-b"/></svg></span>
                <span class="rs-wind-leaf l9"><svg viewBox="0 0 32 18"><use href="#rs-leaf-a"/></svg></span>
                <span class="rs-wind-leaf l10"><svg viewBox="0 0 28 20"><use href="#rs-leaf-b"/></svg></span>
                <span class="rs-wind-leaf l11"><svg viewBox="0 0 32 18"><use href="#rs-leaf-a"/></svg></span>
                <span class="rs-wind-leaf l12"><svg viewBox="0 0 28 20"><use href="#rs-leaf-b"/></svg></span>
                <i class="rs-night-firefly f1"></i>
                <i class="rs-night-firefly f2"></i>
                <i class="rs-night-firefly f3"></i>
                <i class="rs-night-firefly f4"></i>
                <i class="rs-night-firefly f5"></i>
                <i class="rs-night-firefly f6"></i>
            </div>

            <div class="rs-container rs-hero-banner-inner rs-stage-inner">
                <div class="rs-slides-viewport" id="rs-slides-viewport" aria-live="polite">

                    <!-- SLIDE 0: PORTADA PRINCIPAL -->
                    <section class="rs-hero-slide is-active" data-slide="0" aria-label="Inicio" aria-hidden="false">
                        <div class="rs-hero-steam-grid">
                            <div class="rs-hero-steam-left">
                                <div class="rs-hero-brand-row">
                                    <img src="<?= htmlspecialchars(asset_url('assets/img/LogoHelpDesk.png'), ENT_QUOTES, 'UTF-8') ?>" alt="Logo HelpDesk RAG" class="rs-hero-logo-img">
                                    <span class="rs-hero-brand-name">HelpDesk <span class="rs-brand-rag">RAG</span></span>
                                </div>

                                <h1 class="rs-hero-title">
                                    Resolvemos tus problemas técnicos rápido, <span class="text-gradient">sin vueltas ni largas esperas</span>
                                </h1>

                                <p class="rs-hero-card-sub">
                                    Reporta fallas de correo, red o equipos en segundos, recibe un código de seguimiento y consulta el avance de tu atención TI en tiempo real.
                                </p>

                                <div class="rs-hero-cta-row">
                                    <a href="ticket.php" class="rs-btn rs-btn-primary rs-btn-lg rs-hero-btn-primary">
                                        <span>Registrar Ticket</span>
                                    </a>
                                    <a href="seguimiento.php" class="rs-btn rs-btn-secondary rs-btn-lg">
                                        <span>Consultar Ticket</span>
                                    </a>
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
                                            "En esta entrega Cliente-Servidor operan al 100 % el registro, triaje, resolución técnica, catálogos, usuarios y auditoría. La asistencia inteligente se integrará en la siguiente fase."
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
                                <span class="rs-badge rs-badge-brand">ARQUITECTURA CLIENTE-SERVIDOR</span>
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

                <!-- CARRUSEL DE ÍCONOS CON FLECHAS -->
                <div class="rs-bubble-carousel-wrapper" id="rs-bubble-carousel-wrapper">
                    <div class="rs-bubble-carousel-stage">
                        <button type="button" class="rs-carousel-arrow" id="rs-carousel-prev" aria-label="Vista anterior" title="Anterior">
                            <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                <polyline points="15 18 9 12 15 6"></polyline>
                            </svg>
                        </button>

                        <div class="rs-bubble-carousel" id="rs-bubble-carousel" role="tablist" aria-label="Cambiar vista de la landing">
                            <button type="button" class="rs-emoji-bubble" data-slide-index="0" aria-label="Inicio" aria-pressed="true" aria-current="true">
                                <svg class="rs-bubble-svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                    <path d="M3 9l9-7 9 7v11a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2z"></path>
                                    <polyline points="9 22 9 12 15 12 15 22"></polyline>
                                </svg>
                            </button>

                            <button type="button" class="rs-emoji-bubble" data-slide-index="1" aria-label="Cómo te ayudamos" aria-pressed="false">
                                <svg class="rs-bubble-svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                    <path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"></path>
                                    <polyline points="14 2 14 8 20 8"></polyline>
                                    <line x1="12" y1="18" x2="12" y2="12"></line>
                                    <line x1="9" y1="15" x2="15" y2="15"></line>
                                </svg>
                            </button>

                            <button type="button" class="rs-emoji-bubble" data-slide-index="2" aria-label="Atención sin demoras" aria-pressed="false">
                                <svg class="rs-bubble-svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                    <polygon points="13 2 3 14 12 14 11 22 21 10 12 10 13 2"></polygon>
                                </svg>
                            </button>

                            <button type="button" class="rs-emoji-bubble" data-slide-index="3" aria-label="Asistente IA (Próximamente)" aria-pressed="false">
                                <svg class="rs-bubble-svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                    <path d="M12 8V4H8"></path>
                                    <rect x="4" y="8" width="16" height="12" rx="3"></rect>
                                    <path d="M2 14h2M20 14h2"></path>
                                    <path d="M9 13v2M15 13v2"></path>
                                </svg>
                            </button>

                            <button type="button" class="rs-emoji-bubble" data-slide-index="4" aria-label="Un espacio por perfil" aria-pressed="false">
                                <svg class="rs-bubble-svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                    <path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z"></path>
                                    <path d="m9 12 2 2 4-4"></path>
                                </svg>
                            </button>

                            <button type="button" class="rs-emoji-bubble" data-slide-index="5" aria-label="Respaldo tecnológico" aria-pressed="false">
                                <svg class="rs-bubble-svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                    <rect x="7" y="7" width="10" height="10" rx="2"></rect>
                                    <rect x="10" y="10" width="4" height="4" rx="0.5"></rect>
                                    <path d="M9 2v3M15 2v3M9 19v3M15 19v3M2 9h3M2 15h3M19 9h3M19 15h3"></path>
                                </svg>
                            </button>

                            <button type="button" class="rs-emoji-bubble" data-slide-index="6" aria-label="Equipo NexusDesk" aria-pressed="false">
                                <svg class="rs-bubble-svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                    <path d="M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2"></path>
                                    <circle cx="9" cy="7" r="4"></circle>
                                    <path d="M22 21v-2a4 4 0 0 0-3-3.87"></path>
                                    <path d="M16 3.13a4 4 0 0 1 0 7.75"></path>
                                </svg>
                            </button>

                            <button type="button" class="rs-emoji-bubble" data-slide-index="7" aria-label="¿Listo para empezar?" aria-pressed="false">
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

    <script src="<?= htmlspecialchars(asset_url('assets/js/theme.js'), ENT_QUOTES, 'UTF-8') ?>"></script>
    <script src="<?= htmlspecialchars(asset_url('assets/js/landing.js'), ENT_QUOTES, 'UTF-8') ?>"></script>
</body>
</html>
