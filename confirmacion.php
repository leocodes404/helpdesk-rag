<?php
// confirmacion.php - Comprobante tras registrar ticket (PRG seguro con flash en sesión)
require_once __DIR__ . '/includes/seguridad.php';
registrarManejadoresGlobales();
iniciarSesionSegura();

$flash = $_SESSION['ticket_confirmacion'] ?? null;
unset($_SESSION['ticket_confirmacion']);

if (!is_array($flash)) {
    header('Location: ticket.php');
    exit;
}

$exito         = !empty($flash['exito']);
$codigoTicket  = (string)($flash['codigo_ticket'] ?? '');
$nombre        = (string)($flash['nombre'] ?? '');
$correo        = (string)($flash['correo'] ?? '');
$estadoInicial = (string)($flash['estado'] ?? 'Registrado');
$errorMensaje  = (string)($flash['error'] ?? 'Ocurrió un error inesperado al procesar la solicitud.');
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= $exito ? 'Ticket Registrado' : 'Error al Registrar' ?> - HelpDesk</title>
    <link rel="icon" type="image/png" href="<?= htmlspecialchars(asset_url('assets/img/LogoHelpDesk.png'), ENT_QUOTES, 'UTF-8') ?>">

    <script>
        (function() {
            const saved = localStorage.getItem('helpdesk-theme');
            const theme = saved || (window.matchMedia('(prefers-color-scheme: dark)').matches ? 'dark' : 'light');
            document.documentElement.setAttribute('data-theme', theme);
        })();
    </script>

    <link rel="stylesheet" href="<?= htmlspecialchars(asset_url('assets/css/theme.css'), ENT_QUOTES, 'UTF-8') ?>">
    <link rel="stylesheet" href="<?= htmlspecialchars(asset_url('assets/css/estilos.css'), ENT_QUOTES, 'UTF-8') ?>">
</head>
<body class="pagina-publica">
    <svg class="public-bg-curves" viewBox="0 0 1440 900" preserveAspectRatio="none" aria-hidden="true">
        <path d="M-40 160 C 160 220, 220 420, 40 620 C -20 690, 80 820, 220 880" fill="none" stroke="#2456B8" stroke-opacity="0.16" stroke-width="2" />
        <path d="M1480 140 C 1280 220, 1240 430, 1410 610 C 1470 680, 1360 820, 1220 880" fill="none" stroke="#2456B8" stroke-opacity="0.16" stroke-width="2" />
    </svg>

    <header class="seguimiento-topbar">
        <div class="seguimiento-topbar-inner">
            <a href="index.php" class="topbar-brand topbar-brand-lg" title="HelpDesk">
                <img src="<?= htmlspecialchars(asset_url('assets/img/LogoTitulo.png'), ENT_QUOTES, 'UTF-8') ?>" alt="HelpDesk" class="logo-light">
                <img src="<?= htmlspecialchars(asset_url('assets/img/LogoTitulo-dark.png'), ENT_QUOTES, 'UTF-8') ?>" alt="HelpDesk" class="logo-dark">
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
            <a href="index.php" class="card-back-arrow" aria-label="Volver al inicio" title="Volver al inicio">
                <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                    <line x1="19" y1="12" x2="5" y2="12"></line>
                    <polyline points="12 19 5 12 12 5"></polyline>
                </svg>
                <span>Volver al inicio</span>
            </a>

            <div class="seguimiento-visual-panel">
                <svg id="robotExito" class="robot-svg robot-exito" viewBox="0 0 360 480" xmlns="http://www.w3.org/2000/svg" role="img" aria-label="Robot de confirmación de ticket">
                    <defs>
                        <clipPath id="clip-cabeza"><rect x="118" y="136" width="124" height="118" rx="38" /></clipPath>
                        <clipPath id="clip-cuerpo"><path d="M 126 276 Q 180 272 234 276 C 238 330 228 422 180 422 C 132 422 122 330 126 276 Z" /></clipPath>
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
                            <path d="M 225 280 C 230 340 218 410 175 414 C 215 426 244 365 242 278 Z" fill="#dbe6f7" opacity="0.7" clip-path="url(#clip-cuerpo)" />
                            <path d="M 164 323 H 196 A 6 6 0 0 1 202 329 V 332 A 4 4 0 0 0 202 340 V 343 A 6 6 0 0 1 196 349 H 164 A 6 6 0 0 1 158 343 V 340 A 4 4 0 0 0 158 332 V 329 A 6 6 0 0 1 164 323 Z" fill="#0d1015" />
                            <rect x="168" y="330" width="24" height="4.5" rx="2.25" fill="#6aa2f8" />
                            <rect x="168" y="338" width="16" height="4.5" rx="2.25" fill="#6aa2f8" />
                        </g>
                        <g class="robot-cabeza">
                            <rect x="118" y="136" width="124" height="118" rx="38" fill="#ffffff" stroke="#b8cae6" stroke-width="3" />
                            <path d="M 232 145 C 238 205 224 244 150 248 L 245 258 L 245 140 Z" fill="#dbe6f7" opacity="0.65" clip-path="url(#clip-cabeza)" />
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
            </div>

            <div class="seguimiento-form-panel confirmacion-panel-centro">
            <?php if ($exito): ?>
                <div class="confirmacion-icono-estado confirmacion-icono-exito" aria-hidden="true">
                    <svg width="28" height="28" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round">
                        <polyline points="20 6 9 17 4 12"></polyline>
                    </svg>
                </div>

                <h2 class="confirmacion-titulo-exito">¡Tu ticket ha sido registrado!</h2>
                <p class="confirmacion-subtitulo">Hemos guardado tu solicitud y su historial inicial</p>

                <div class="confirmacion-codigo-caja">
                    <span class="confirmacion-codigo-label">Código de seguimiento:</span>
                    <strong class="confirmacion-codigo-valor"><?= e($codigoTicket) ?></strong>
                </div>

                <p class="confirmacion-detalle">
                    <strong>Solicitante:</strong> <?= e($nombre) ?> (<?= e($correo) ?>)
                </p>
                <p class="confirmacion-detalle confirmacion-detalle-ultimo">
                    <strong>Estado inicial:</strong> <?= e($estadoInicial) ?>
                </p>

                <div class="confirmacion-acciones">
                    <a href="seguimiento.php?codigo=<?= urlencode($codigoTicket) ?>&correo=<?= urlencode($correo) ?>" class="btn-google confirmacion-btn-principal">Ver estado en vivo</a>
                    <div class="seguimiento-acciones-secundarias">
                        <a href="ticket.php" class="btn-blanco-secundario">Crear otro ticket</a>
                        <a href="login.php" class="btn-blanco-secundario">Acceso personal TI</a>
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
                <p class="confirmacion-subtitulo"><?= e($errorMensaje) ?></p>

                <div class="confirmacion-acciones">
                    <a href="ticket.php" class="btn-google confirmacion-btn-principal">Reintentar registro</a>
                    <div class="seguimiento-acciones-secundarias">
                        <a href="seguimiento.php" class="btn-blanco-secundario">Consultar estado de mi ticket</a>
                        <a href="index.php" class="btn-blanco-secundario">Ir al inicio</a>
                    </div>
                </div>
            <?php endif; ?>
            </div>
        </div>
    </main>

    <script src="<?= htmlspecialchars(asset_url('assets/js/theme.js'), ENT_QUOTES, 'UTF-8') ?>"></script>
    <?php if ($exito): ?>
    <script>
        (function() {
            const robot = document.getElementById('robotExito');
            if (!robot) return;
            setTimeout(() => robot.classList.add('exito'), 550);
        })();
    </script>
    <?php endif; ?>
</body>
</html>
