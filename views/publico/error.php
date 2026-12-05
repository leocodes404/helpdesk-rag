<?php
// views/publico/error.php - Vista reutilizable de errores HTTP (400, 403, 404, 405, 500, 503)
$codigoHttp    = isset($codigoHttp) ? (int)$codigoHttp : 500;
$tituloError   = $tituloError ?? 'Ocurrió un inconveniente';
$mensajeError  = $mensajeError ?? 'No pudimos completar tu solicitud en este momento. Intenta nuevamente en unos instantes.';
$etiquetaError = $etiquetaError ?? 'Error del sistema';
$rutaAccion    = !empty($_SESSION['usuario_id']) ? 'index.php?ruta=panel' : 'index.php?ruta=inicio';
$textoAccion   = !empty($_SESSION['usuario_id']) ? 'Volver al panel' : 'Volver al inicio';
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Error <?= $codigoHttp ?> - HelpDesk RAG</title>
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
    <style>
        .error-page-card {
            max-width: 620px;
            margin: 0 auto;
            padding: 44px 36px;
            border-radius: 24px;
            background: var(--bg-card);
            border: 1px solid var(--border-subtle);
            box-shadow: var(--shadow-card);
            text-align: center;
            position: relative;
            z-index: 2;
        }
        .error-page-badge {
            display: inline-flex;
            align-items: center;
            gap: 8px;
            padding: 6px 14px;
            border-radius: 999px;
            font-size: 0.8rem;
            font-weight: 700;
            letter-spacing: 0.04em;
            text-transform: uppercase;
            background: rgba(239, 68, 68, 0.12);
            color: var(--accent-danger);
            border: 1px solid rgba(239, 68, 68, 0.25);
            margin-bottom: 18px;
        }
        .error-page-code {
            font-size: clamp(3.4rem, 9vw, 5.2rem);
            font-weight: 800;
            line-height: 1;
            margin: 0 0 12px;
            background: var(--gradient-brand);
            -webkit-background-clip: text;
            background-clip: text;
            color: transparent;
        }
        .error-page-title {
            margin: 0 0 12px;
            font-size: 1.5rem;
            color: var(--text-primary);
            font-weight: 700;
        }
        .error-page-message {
            margin: 0 auto 28px;
            max-width: 480px;
            font-size: 0.98rem;
            line-height: 1.65;
            color: var(--text-secondary);
        }
        .error-page-actions {
            display: flex;
            flex-wrap: wrap;
            justify-content: center;
            gap: 12px;
        }
        .error-page-actions .btn-google,
        .error-page-actions .btn-blanco-secundario {
            text-decoration: none;
            min-width: 170px;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            cursor: pointer;
        }
    </style>
</head>
<body class="pagina-publica">
    <svg class="public-bg-curves" viewBox="0 0 1440 900" preserveAspectRatio="none" aria-hidden="true">
        <path d="M-40 160 C 160 220, 220 420, 40 620 C -20 690, 80 820, 220 880" fill="none" stroke="#2456B8" stroke-opacity="0.16" stroke-width="2" />
        <path d="M1480 140 C 1280 220, 1240 430, 1410 610 C 1470 680, 1360 820, 1220 880" fill="none" stroke="#2456B8" stroke-opacity="0.16" stroke-width="2" />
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
        <section class="error-page-card" role="alert" aria-live="assertive">
            <span class="error-page-badge">HTTP <?= $codigoHttp ?> · <?= htmlspecialchars($etiquetaError, ENT_QUOTES, 'UTF-8') ?></span>
            <h1 class="error-page-code"><?= $codigoHttp ?></h1>
            <h2 class="error-page-title"><?= htmlspecialchars($tituloError, ENT_QUOTES, 'UTF-8') ?></h2>
            <p class="error-page-message"><?= htmlspecialchars($mensajeError, ENT_QUOTES, 'UTF-8') ?></p>

            <div class="error-page-actions">
                <a href="<?= htmlspecialchars($rutaAccion, ENT_QUOTES, 'UTF-8') ?>" class="btn-google"><?= htmlspecialchars($textoAccion, ENT_QUOTES, 'UTF-8') ?></a>
                <button type="button" class="btn-blanco-secundario" onclick="window.location.reload();">Reintentar</button>
                <?php if ($rutaAccion !== 'index.php?ruta=inicio'): ?>
                    <a href="index.php?ruta=inicio" class="btn-blanco-secundario">Ir al inicio</a>
                <?php endif; ?>
            </div>
        </section>
    </main>

    <script src="assets/js/theme.js?v=20261204b"></script>
</body>
</html>
