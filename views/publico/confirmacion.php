<?php
// views/publico/confirmacion.php - Pantalla de confirmación de registro de ticket
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Ticket Registrado - HelpDesk RAG</title>
    <link rel="icon" type="image/png" href="assets/img/LogoHelpDesk.png">

    <!-- Script Anti-FOUC para prevenir parpadeo de tema -->
    <script>
        (function() {
            const saved = localStorage.getItem('helpdesk-theme');
            const theme = saved || (window.matchMedia('(prefers-color-scheme: dark)').matches ? 'dark' : 'light');
            document.documentElement.setAttribute('data-theme', theme);
        })();
    </script>

    <link rel="stylesheet" href="assets/css/theme.css?v=20261204b">
    <link rel="stylesheet" href="assets/css/estilos.css?v=20261204j">
</head>
<body class="pagina-publica">
    <svg class="public-bg-curves" viewBox="0 0 1440 900" preserveAspectRatio="none" aria-hidden="true">
        <path d="M-40 160 C 160 220, 220 420, 40 620 C -20 690, 80 820, 220 880" fill="none" stroke="#2456B8" stroke-opacity="0.16" stroke-width="2" />
        <path d="M-20 260 C 110 310, 150 470, 20 650" fill="none" stroke="#6B9BF2" stroke-opacity="0.22" stroke-width="1.5" />
        <circle cx="118" cy="405" r="5" fill="#2456B8" fill-opacity="0.2" />
        <circle cx="72" cy="575" r="4" fill="#6B9BF2" fill-opacity="0.24" />
        <path d="M1480 140 C 1280 220, 1240 430, 1410 610 C 1470 680, 1360 820, 1220 880" fill="none" stroke="#2456B8" stroke-opacity="0.16" stroke-width="2" />
        <path d="M1460 250 C 1330 310, 1300 470, 1420 640" fill="none" stroke="#6B9BF2" stroke-opacity="0.22" stroke-width="1.5" />
        <circle cx="1325" cy="395" r="5" fill="#2456B8" fill-opacity="0.2" />
        <circle cx="1365" cy="565" r="4" fill="#6B9BF2" fill-opacity="0.24" />
    </svg>

    <header class="seguimiento-topbar">
        <div class="seguimiento-topbar-inner">
            <a href="index.php?ruta=inicio" class="topbar-brand topbar-brand-lg" title="HelpDesk RAG">
                <img src="assets/img/LogoTitulo.png" alt="HelpDesk RAG" class="logo-light">
                <img src="assets/img/LogoTitulo-dark.png" alt="HelpDesk RAG" class="logo-dark">
            </a>

            <button type="button" class="theme-toggle-btn theme-pill-switch" aria-label="Cambiar tema claro u oscuro" aria-pressed="false" title="Cambiar tema">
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
        </div>
    </header>

    <main class="contenedor-publico contenedor-seguimiento">
        <div class="seguimiento-card">
            <a href="index.php?ruta=inicio" class="card-back-arrow" aria-label="Volver al inicio" title="Volver al inicio">
                <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                    <line x1="19" y1="12" x2="5" y2="12"></line>
                    <polyline points="12 19 5 12 12 5"></polyline>
                </svg>
                <span>Volver al inicio</span>
            </a>

            <div class="seguimiento-visual-panel">
                <svg id="robotExito" class="robot-svg robot-exito" viewBox="0 0 360 480" xmlns="http://www.w3.org/2000/svg" role="img" aria-label="Robot celebrando registro exitoso de ticket">
                    <defs>
                        <clipPath id="clip-cabeza">
                            <rect x="118" y="136" width="124" height="118" rx="38" />
                        </clipPath>
                        <clipPath id="clip-cuerpo">
                            <path d="M 126 276 Q 180 272 234 276 C 238 330 228 422 180 422 C 132 422 122 330 126 276 Z" />
                        </clipPath>
                    </defs>

                    <!-- Sombra del piso -->
                    <g class="robot-sombra">
                        <ellipse cx="180" cy="450" rx="64" ry="9" fill="rgba(30, 90, 156, 0.14)" />
                        <ellipse cx="180" cy="450" rx="34" ry="5" fill="rgba(30, 90, 156, 0.22)" />
                    </g>

                    <!-- Check azul superior (aparece en el estado de éxito) -->
                    <g class="check-grupo">
                        <path
                            class="check-trazo"
                            d="M 155 56 L 175 76 L 217 33"
                            fill="none"
                            stroke="#2864e8"
                            stroke-width="14"
                            stroke-linecap="round"
                            stroke-linejoin="round"
                        />
                    </g>

                    <!-- Cuerpo completo del robot -->
                    <g class="robot-cuerpo-total">

                        <!-- Brazo izquierdo -->
                        <g class="brazo-izq">
                            <path
                                d="M 112 284 C 96 304 88 352 94 396 C 106 372 115 332 116 293 Z"
                                fill="#ffffff"
                                stroke="#b8cae6"
                                stroke-width="3"
                                stroke-linejoin="round"
                            />
                            <path
                                d="M 102 316 Q 95 350 97 380"
                                fill="none"
                                stroke="#4682eb"
                                stroke-width="4"
                                stroke-linecap="round"
                            />
                        </g>

                        <!-- Brazo derecho -->
                        <g class="brazo-der">
                            <path
                                d="M 248 284 C 264 304 272 352 266 396 C 254 372 245 332 244 293 Z"
                                fill="#ffffff"
                                stroke="#b8cae6"
                                stroke-width="3"
                                stroke-linejoin="round"
                            />
                            <path
                                d="M 258 316 Q 265 350 263 380"
                                fill="none"
                                stroke="#4682eb"
                                stroke-width="4"
                                stroke-linecap="round"
                            />
                        </g>

                        <!-- Torso -->
                        <g class="robot-cuerpo">
                            <path
                                d="M 126 276 Q 180 272 234 276 C 238 330 228 422 180 422 C 132 422 122 330 126 276 Z"
                                fill="#ffffff"
                                stroke="#b8cae6"
                                stroke-width="3"
                            />
                            <path
                                d="M 225 280 C 230 340 218 410 175 414 C 215 426 244 365 242 278 Z"
                                fill="#dbe6f7"
                                opacity="0.7"
                                clip-path="url(#clip-cuerpo)"
                            />

                            <!-- Ícono de ticket en el pecho -->
                            <path
                                d="M 164 323 H 196 A 6 6 0 0 1 202 329 V 332 A 4 4 0 0 0 202 340 V 343 A 6 6 0 0 1 196 349 H 164 A 6 6 0 0 1 158 343 V 340 A 4 4 0 0 0 158 332 V 329 A 6 6 0 0 1 164 323 Z"
                                fill="#0d1015"
                            />
                            <rect x="168" y="330" width="24" height="4.5" rx="2.25" fill="#6aa2f8" />
                            <rect x="168" y="338" width="16" height="4.5" rx="2.25" fill="#6aa2f8" />
                        </g>

                        <!-- Cabeza + Audífonos -->
                        <g class="robot-cabeza">
                            <rect
                                x="118"
                                y="136"
                                width="124"
                                height="118"
                                rx="38"
                                fill="#ffffff"
                                stroke="#b8cae6"
                                stroke-width="3"
                            />
                            <path
                                d="M 232 145 C 238 205 224 244 150 248 L 245 258 L 245 140 Z"
                                fill="#dbe6f7"
                                opacity="0.65"
                                clip-path="url(#clip-cabeza)"
                            />

                            <!-- Visor negro -->
                            <rect x="136" y="166" width="88" height="58" rx="26" fill="#0d1015" />

                            <!-- Ojos Estado 1 (normales) -->
                            <g class="ojos-normal">
                                <ellipse cx="162" cy="193" rx="9" ry="12" fill="#9bc3ff" />
                                <ellipse cx="159" cy="188" rx="3" ry="4" fill="#ffffff" />

                                <ellipse cx="198" cy="192" rx="9" ry="12" fill="#9bc3ff" />
                                <ellipse cx="195" cy="187" rx="3" ry="4" fill="#ffffff" />
                            </g>

                            <!-- Ojos Estado 2 (felices ^ ^) -->
                            <g class="ojos-feliz">
                                <path
                                    d="M 151 196 A 10 10 0 0 1 171 196"
                                    fill="none"
                                    stroke="#9bc3ff"
                                    stroke-width="5.5"
                                    stroke-linecap="round"
                                />
                                <path
                                    d="M 189 195 A 10 10 0 0 1 209 195"
                                    fill="none"
                                    stroke="#9bc3ff"
                                    stroke-width="5.5"
                                    stroke-linecap="round"
                                />
                            </g>

                            <!-- Sonrisa -->
                            <path
                                d="M 173 206 Q 180 213 187 206"
                                fill="none"
                                stroke="#6aa2f8"
                                stroke-width="3.5"
                                stroke-linecap="round"
                            />

                            <!-- Diadema -->
                            <path
                                d="M 104 186 C 102 102 258 102 256 186"
                                fill="none"
                                stroke="#4682eb"
                                stroke-width="8"
                                stroke-linecap="round"
                            />

                            <!-- Orejeras -->
                            <rect x="92" y="170" width="20" height="52" rx="10" fill="#4682eb" transform="rotate(-4 102 196)" />
                            <rect x="248" y="170" width="20" height="52" rx="10" fill="#4682eb" transform="rotate(4 258 196)" />

                            <!-- Micrófono -->
                            <path
                                d="M 102 218 C 106 254 134 260 156 256"
                                fill="none"
                                stroke="#4682eb"
                                stroke-width="5.5"
                                stroke-linecap="round"
                            />
                            <rect x="148" y="249" width="24" height="12" rx="6" fill="#4682eb" transform="rotate(-4 160 255)" />
                        </g>

                    </g>
                </svg>
            </div>

            <div class="seguimiento-form-panel confirmacion-panel-centro">
            <?php if (!empty($exito)): ?>
                <div class="confirmacion-icono-estado confirmacion-icono-exito" aria-hidden="true">
                    <svg width="28" height="28" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round">
                        <polyline points="20 6 9 17 4 12"></polyline>
                    </svg>
                </div>

                <h2 class="confirmacion-titulo-exito">¡Tu ticket ha sido registrado!</h2>
                <p class="confirmacion-subtitulo">Hemos guardado tu solicitud y su historial inicial</p>
                
                <div class="confirmacion-codigo-caja">
                    <span class="confirmacion-codigo-label">Código de seguimiento:</span>
                    <strong class="confirmacion-codigo-valor"><?= htmlspecialchars($codigoTicket ?? '', ENT_QUOTES, 'UTF-8') ?></strong>
                </div>

                <p class="confirmacion-detalle">
                    <strong>Solicitante:</strong> <?= htmlspecialchars($nombre ?? '', ENT_QUOTES, 'UTF-8') ?> (<?= htmlspecialchars($correo ?? '', ENT_QUOTES, 'UTF-8') ?>)
                </p>
                <p class="confirmacion-detalle confirmacion-detalle-ultimo">
                    <strong>Estado inicial:</strong> <?= htmlspecialchars($estadoInicial ?? 'Registrado (Pendiente)', ENT_QUOTES, 'UTF-8') ?>
                </p>

                <div class="confirmacion-acciones">
                    <a href="index.php?ruta=seguimiento&codigo=<?= urlencode($codigoTicket ?? '') ?>&correo=<?= urlencode($correo ?? '') ?>" class="btn-google confirmacion-btn-principal">Ver estado en vivo</a>
                    <div class="seguimiento-acciones-secundarias">
                        <a href="index.php?ruta=ticket" class="btn-blanco-secundario">Crear otro ticket</a>
                        <a href="index.php?ruta=login" class="btn-blanco-secundario">Acceso personal TI</a>
                    </div>
                </div>
            <?php else: ?>
                <div class="confirmacion-icono-estado confirmacion-icono-error" aria-hidden="true">
                    <svg width="28" height="28" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round">
                        <line x1="18" y1="6" x2="6" y2="18"></line>
                        <line x1="6" y1="6" x2="18" y2="18"></line>
                    </svg>
                </div>

                <h2 class="confirmacion-titulo-error">Error al Registrar Ticket</h2>
                <p class="confirmacion-subtitulo">
                    <?= htmlspecialchars($errorMensaje ?? 'Ocurrió un error inesperado al procesar la solicitud.', ENT_QUOTES, 'UTF-8') ?>
                </p>

                <div class="confirmacion-acciones">
                    <a href="index.php?ruta=ticket" class="btn-google confirmacion-btn-principal">Reintentar registro</a>
                    <div class="seguimiento-acciones-secundarias">
                        <a href="index.php?ruta=seguimiento" class="btn-blanco-secundario">Consultar estado de mi ticket</a>
                        <a href="index.php?ruta=inicio" class="btn-blanco-secundario">Ir al inicio</a>
                    </div>
                </div>
            <?php endif; ?>
        </div>
        </div>
    </main>

    <script src="assets/js/theme.js?v=20261204b"></script>
    <?php if (!empty($exito)): ?>
    <script>
        (function() {
            const robot = document.getElementById('robotExito');
            if (!robot) return;
            setTimeout(() => {
                robot.classList.add('exito');
            }, 550);
        })();
    </script>
    <?php endif; ?>
</body>
</html>
