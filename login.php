<?php
// login.php - Inicio de sesión y registro público de Solicitantes (Cliente-Servidor)
require_once __DIR__ . '/includes/seguridad.php';
require_once __DIR__ . '/includes/toto_error.php';
require_once __DIR__ . '/includes/rate_limit_login.php';
registrarManejadoresGlobales();
iniciarSesionSegura();

if (!empty($_SESSION['usuario_id'])) {
    header('Location: panel.php');
    exit;
}

obtenerTokenCsrf();

$flashError       = consumirFlashError();
$authExito        = $_SESSION['auth_exito'] ?? null;
$authTab          = $_SESSION['auth_tab'] ?? 'login';
$authEmail        = $_SESSION['auth_email'] ?? '';
$bloqueoSegundos  = isset($_SESSION['flash_bloqueo_segundos']) ? max(0, (int)$_SESSION['flash_bloqueo_segundos']) : 0;
$bloqueoCorreo    = isset($_SESSION['flash_bloqueo_correo']) ? trim((string)$_SESSION['flash_bloqueo_correo']) : '';

unset(
    $_SESSION['auth_exito'],
    $_SESSION['auth_tab'],
    $_SESSION['auth_email'],
    $_SESSION['flash_bloqueo_segundos'],
    $_SESSION['flash_bloqueo_correo']
);

if ($bloqueoCorreo !== '') {
    $authEmail = $bloqueoCorreo;
}

// Verificar en servidor si persiste un bloqueo activo tras recargar la página (F5)
$correoSeguimientoBloqueo = $bloqueoCorreo !== ''
    ? $bloqueoCorreo
    : (isset($_SESSION['login_correo_bloqueo']) ? trim((string)$_SESSION['login_correo_bloqueo']) : '');

if ($correoSeguimientoBloqueo !== '') {
    $estadoServidor = login_obtener_estado($correoSeguimientoBloqueo, login_obtener_ip_cliente());
    if ($estadoServidor['bloqueado']) {
        $bloqueoSegundos = (int)$estadoServidor['segundos_restantes'];
        if ($authEmail === '') {
            $authEmail = $correoSeguimientoBloqueo;
        }
    } else {
        $bloqueoSegundos = 0;
        unset($_SESSION['login_correo_bloqueo']);
    }
}

$tiempoBloqueoInicial = $bloqueoSegundos > 0
    ? sprintf('%02d:%02d', intdiv($bloqueoSegundos, 60), $bloqueoSegundos % 60)
    : '';
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Acceso al Sistema - HelpDesk</title>
    <link rel="icon" type="image/png" href="<?= htmlspecialchars(asset_url('assets/img/LogoHelpDesk.png'), ENT_QUOTES, 'UTF-8') ?>">

    <script>
        (function() {
            const saved = localStorage.getItem('helpdesk-theme');
            const theme = saved || (window.matchMedia('(prefers-color-scheme: dark)').matches ? 'dark' : 'light');
            document.documentElement.setAttribute('data-theme', theme);
        })();
    </script>

    <link rel="stylesheet" href="<?= htmlspecialchars(asset_url('assets/css/theme.css'), ENT_QUOTES, 'UTF-8') ?>">
    <link rel="stylesheet" href="<?= htmlspecialchars(asset_url('assets/css/auth.css'), ENT_QUOTES, 'UTF-8') ?>">
    <link rel="stylesheet" href="<?= htmlspecialchars(asset_url('assets/css/toto-errores.css'), ENT_QUOTES, 'UTF-8') ?>">
</head>
<body class="auth-page">

    <div class="bg-stage" aria-hidden="true">
        <div class="bg-parallax" id="bgParallax">
            <img src="<?= htmlspecialchars(asset_url('assets/img/IA.png'), ENT_QUOTES, 'UTF-8') ?>" alt="Robot de soporte técnico con ticket" class="bg-img" id="artImg" />
        </div>
        <div class="bg-scrim"></div>
        <div class="bg-sunbeam"></div>
        <canvas id="bg-canvas"></canvas>
    </div>

    <main class="ui-layer">
        <header class="topbar">
            <a href="index.php" class="glass-pill">
                <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                    <line x1="19" y1="12" x2="5" y2="12"></line>
                    <polyline points="12 19 5 12 12 5"></polyline>
                </svg>
                <span>Volver al inicio</span>
            </a>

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
        </header>

        <section class="content-area">
            <div class="login-card">
                <h1 class="login-title" id="auth-card-title">Acceso al Sistema</h1>
                <p class="login-subtitle" id="auth-card-subtitle">Ingresa con tu cuenta de soporte TI.</p>

                <div class="auth-segmented-control" data-active="<?= e($authTab) ?>" role="tablist">
                    <div class="auth-tab-slider"></div>
                    <button type="button" class="auth-tab-btn <?= $authTab === 'login' ? 'active' : '' ?>" data-tab="login" role="tab">Iniciar Sesión</button>
                    <button type="button" class="auth-tab-btn <?= $authTab === 'registro' ? 'active' : '' ?>" data-tab="registro" role="tab">Crear Cuenta</button>
                </div>

                <?php if (!empty($authExito)): ?>
                    <div class="auth-alert auth-alert-success" role="status">
                        <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" style="flex-shrink: 0;"><polyline points="20 6 9 17 4 12"></polyline></svg>
                        <span><?= e($authExito) ?></span>
                    </div>
                <?php endif; ?>

                <!-- PESTAÑA 1: INICIAR SESIÓN -->
                <div class="auth-tab-content <?= $authTab === 'login' ? 'active' : '' ?>" id="tab-login">
                    <form action="acciones/autenticar.php" method="POST" class="auth-form">
                        <?= campoCsrf() ?>
                        <div class="auth-form-group">
                            <label for="login_correo" class="auth-label">Correo institucional</label>
                            <div class="auth-input-wrapper">
                                <span class="auth-input-icon">
                                    <svg width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round">
                                        <rect x="2" y="4" width="20" height="16" rx="2"></rect>
                                        <path d="m22 7-8.97 5.7a1.94 1.94 0 0 1-2.06 0L2 7"></path>
                                    </svg>
                                </span>
                                <input type="email" id="login_correo" name="correo" class="auth-input" placeholder="Ej: tecnico@institucion.edu.pe" value="<?= e($authEmail) ?>" required autocomplete="email">
                            </div>
                        </div>

                        <div class="auth-form-group">
                            <label for="login_clave" class="auth-label">Contraseña</label>
                            <div class="auth-input-wrapper">
                                <span class="auth-input-icon">
                                    <svg width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round">
                                        <rect x="3" y="11" width="18" height="11" rx="2" ry="2"></rect>
                                        <path d="M7 11V7a5 5 0 0 1 10 0v4"></path>
                                    </svg>
                                </span>
                                <input type="password" id="login_clave" name="clave" class="auth-input has-toggle" placeholder="••••••••" required autocomplete="current-password">
                                <button type="button" class="auth-password-toggle" data-target="login_clave" aria-label="Mostrar u ocultar contraseña">
                                    <svg class="eye-open" width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round">
                                        <path d="M2 12s3-7 10-7 10 7 10 7-3 7-10 7-10-7-10-7Z"></path>
                                        <circle cx="12" cy="12" r="3"></circle>
                                    </svg>
                                    <svg class="eye-closed" width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" style="display: none;">
                                        <path d="M17.94 17.94A10.07 10.07 0 0 1 12 20c-7 0-11-8-11-8a18.45 18.45 0 0 1 5.06-5.94M9.9 4.24A9.12 9.12 0 0 1 12 4c7 0 11 8 11 8a18.5 18.5 0 0 1-2.16 3.19m-6.72-1.07a3 3 0 1 1-4.24-4.24"></path>
                                        <line x1="1" y1="1" x2="23" y2="23"></line>
                                    </svg>
                                </button>
                            </div>
                        </div>

                        <button type="submit" id="btn-login-submit" class="auth-submit-btn<?= $bloqueoSegundos > 0 ? ' is-locked' : '' ?>"<?= $bloqueoSegundos > 0 ? ' disabled data-bloqueo-segundos="' . (int)$bloqueoSegundos . '"' : '' ?>>
                            <span class="auth-btn-label"><?= $bloqueoSegundos > 0 ? 'Bloqueado (' . e($tiempoBloqueoInicial) . ')' : 'Ingresar' ?></span>
                            <svg class="auth-btn-arrow" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"<?= $bloqueoSegundos > 0 ? ' style="display: none;"' : '' ?>><line x1="5" y1="12" x2="19" y2="12"></line><polyline points="12 5 19 12 12 19"></polyline></svg>
                        </button>
                    </form>
                </div>

                <!-- PESTAÑA 2: CREAR CUENTA (SOLO SOLICITANTE) -->
                <div class="auth-tab-content <?= $authTab === 'registro' ? 'active' : '' ?>" id="tab-registro">
                    <form id="form-registro" action="acciones/registrar_usuario.php" method="POST" class="auth-form" novalidate>
                        <?= campoCsrf() ?>
                        <div class="auth-progress" aria-label="Progreso de registro">
                            <div class="auth-progress-header">
                                <span id="reg-step-label">Paso 1 de 2</span>
                                <span id="reg-step-name" class="auth-progress-name">Datos básicos</span>
                            </div>
                            <div class="auth-progress-bar" role="progressbar" aria-valuemin="1" aria-valuemax="2" aria-valuenow="1" id="reg-progressbar">
                                <div class="auth-progress-fill" id="reg-progress-fill"></div>
                            </div>
                        </div>

                        <div class="auth-step-error" id="reg-step-error" role="alert" aria-live="polite"></div>

                        <div class="auth-step is-active" id="reg-step-1" aria-hidden="false">
                            <div class="auth-form-row">
                                <div class="auth-form-group">
                                    <label for="reg_nombre" class="auth-label">Nombres</label>
                                    <div class="auth-input-wrapper">
                                        <span class="auth-input-icon">
                                            <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2"></path><circle cx="12" cy="7" r="4"></circle></svg>
                                        </span>
                                        <input type="text" id="reg_nombre" name="nombre" class="auth-input" placeholder="Ej: Carlos" required autocomplete="given-name">
                                    </div>
                                </div>
                                <div class="auth-form-group">
                                    <label for="reg_apellido" class="auth-label">Apellidos</label>
                                    <div class="auth-input-wrapper">
                                        <span class="auth-input-icon">
                                            <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2"></path><circle cx="12" cy="7" r="4"></circle></svg>
                                        </span>
                                        <input type="text" id="reg_apellido" name="apellido" class="auth-input" placeholder="Ej: Gómez" required autocomplete="family-name">
                                    </div>
                                </div>
                            </div>

                            <div class="auth-form-group">
                                <label for="reg_email" class="auth-label">Correo institucional</label>
                                <div class="auth-input-wrapper">
                                    <span class="auth-input-icon">
                                        <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M4 4h16c1.1 0 2 .9 2 2v12c0 1.1-.9 2-2 2H4c-1.1 0-2-.9-2-2V6c0-1.1.9-2 2-2z"></path><polyline points="22,6 12,13 2,6"></polyline></svg>
                                    </span>
                                    <input type="email" id="reg_email" name="email" class="auth-input" placeholder="Ej: cgomez@institucion.edu.pe" required autocomplete="email">
                                </div>
                            </div>

                            <div class="auth-form-row">
                                <div class="auth-form-group">
                                    <label for="reg_telefono" class="auth-label">Teléfono <span class="auth-label-opt">(opcional)</span></label>
                                    <div class="auth-input-wrapper">
                                        <span class="auth-input-icon">
                                            <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M22 16.92v3a2 2 0 0 1-2.18 2 19.79 19.79 0 0 1-8.63-3.07 19.5 19.5 0 0 1-6-6 19.79 19.79 0 0 1-3.07-8.67A2 2 0 0 1 4.11 2h3a2 2 0 0 1 2 1.72 12.84 12.84 0 0 0 .7 2.81 2 2 0 0 1-.45 2.11L8.09 9.91a16 16 0 0 0 6 6l1.27-1.27a2 2 0 0 1 2.11-.45 12.84 12.84 0 0 0 2.81.7A2 2 0 0 1 22 16.92z"></path></svg>
                                        </span>
                                        <input type="tel" id="reg_telefono" name="telefono" class="auth-input" placeholder="Ej: 943123456" autocomplete="tel">
                                    </div>
                                </div>
                                <div class="auth-form-group">
                                    <label for="reg_rol_display" class="auth-label">Tipo de cuenta</label>
                                    <div class="auth-input-wrapper">
                                        <span class="auth-input-icon">
                                            <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M16 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"></path><circle cx="8.5" cy="7" r="4"></circle><polyline points="17 11 19 13 23 9"></polyline></svg>
                                        </span>
                                        <input type="text" id="reg_rol_display" class="auth-input" value="Solicitante" readonly aria-label="Rol asignado automáticamente: Solicitante">
                                    </div>
                                </div>
                            </div>

                            <button type="button" id="btn-reg-next" class="auth-submit-btn">
                                <span>Continuar</span>
                                <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><line x1="5" y1="12" x2="19" y2="12"></line><polyline points="12 5 19 12 12 19"></polyline></svg>
                            </button>
                        </div>

                        <div class="auth-step" id="reg-step-2" aria-hidden="true">
                            <div class="auth-form-group">
                                <label for="reg_password" class="auth-label">Contraseña</label>
                                <div class="auth-input-wrapper">
                                    <span class="auth-input-icon">
                                        <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><rect x="3" y="11" width="18" height="11" rx="2" ry="2"></rect><path d="M7 11V7a5 5 0 0 1 10 0v4"></path></svg>
                                    </span>
                                    <input type="password" id="reg_password" name="password" class="auth-input has-toggle" placeholder="Mínimo 8 caracteres" minlength="8" required autocomplete="new-password">
                                    <button type="button" class="auth-password-toggle" data-target="reg_password" aria-label="Mostrar u ocultar contraseña">
                                        <svg class="eye-open" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"></path><circle cx="12" cy="12" r="3"></circle></svg>
                                        <svg class="eye-closed" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" style="display: none;"><path d="M17.94 17.94A10.07 10.07 0 0 1 12 20c-7 0-11-8-11-8a18.45 18.45 0 0 1 5.06-5.94M9.9 4.24A9.12 9.12 0 0 1 12 4c7 0 11 8 11 8a18.5 18.5 0 0 1-2.16 3.19m-6.72-1.07a3 3 0 1 1-4.24-4.24"></path><line x1="1" y1="1" x2="23" y2="23"></line></svg>
                                    </button>
                                </div>
                                <div class="auth-strength-meter">
                                    <div class="auth-strength-bar"><div class="auth-strength-fill" id="strength-fill"></div></div>
                                    <div class="auth-strength-label"><span>Seguridad:</span><span id="strength-text">Mínimo 8 caracteres</span></div>
                                </div>
                            </div>

                            <div class="auth-form-group">
                                <label for="reg_password_confirm" class="auth-label">Confirmar contraseña</label>
                                <div class="auth-input-wrapper">
                                    <span class="auth-input-icon">
                                        <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><rect x="3" y="11" width="18" height="11" rx="2" ry="2"></rect><path d="M7 11V7a5 5 0 0 1 10 0v4"></path></svg>
                                    </span>
                                    <input type="password" id="reg_password_confirm" name="password_confirm" class="auth-input has-toggle" placeholder="Repite tu contraseña" minlength="8" required autocomplete="new-password">
                                    <button type="button" class="auth-password-toggle" data-target="reg_password_confirm" aria-label="Mostrar u ocultar contraseña">
                                        <svg class="eye-open" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"></path><circle cx="12" cy="12" r="3"></circle></svg>
                                        <svg class="eye-closed" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" style="display: none;"><path d="M17.94 17.94A10.07 10.07 0 0 1 12 20c-7 0-11-8-11-8a18.45 18.45 0 0 1 5.06-5.94M9.9 4.24A9.12 9.12 0 0 1 12 4c7 0 11 8 11 8a18.5 18.5 0 0 1-2.16 3.19m-6.72-1.07a3 3 0 1 1-4.24-4.24"></path><line x1="1" y1="1" x2="23" y2="23"></line></svg>
                                    </button>
                                </div>
                                <div class="auth-match-indicator" id="match-indicator"></div>
                            </div>

                            <div class="auth-step-actions">
                                <button type="button" id="btn-reg-prev" class="auth-secondary-btn">
                                    <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4"><line x1="19" y1="12" x2="5" y2="12"></line><polyline points="12 19 5 12 12 5"></polyline></svg>
                                    <span>Atrás</span>
                                </button>
                                <button type="submit" id="btn-reg-submit" class="auth-submit-btn">
                                    <span>Crear Cuenta</span>
                                    <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><polyline points="20 6 9 17 4 12"></polyline></svg>
                                </button>
                            </div>
                        </div>
                    </form>
                </div>

                <footer class="card-footer">
                    <div class="card-footer-links">
                        <span>¿Sin cuenta?</span>
                        <a href="ticket.php">Crear Ticket</a>
                        <span>·</span>
                        <a href="seguimiento.php">Consultar</a>
                        <span>·</span>
                        <a href="index.php">Inicio</a>
                    </div>
                </footer>
            </div>
        </section>
    </main>

    <?php if ($flashError !== null): ?>
        <?= render_toto_error(
            $flashError['tipo'],
            $flashError['titulo'],
            $flashError['mensaje'],
            $flashError['badge'],
            'modal',
            '',
            $bloqueoSegundos
        ) ?>
    <?php endif; ?>

    <script src="<?= htmlspecialchars(asset_url('assets/js/theme.js'), ENT_QUOTES, 'UTF-8') ?>"></script>
    <script src="<?= htmlspecialchars(asset_url('assets/js/login-bg.js'), ENT_QUOTES, 'UTF-8') ?>"></script>
    <script src="<?= htmlspecialchars(asset_url('assets/js/auth.js'), ENT_QUOTES, 'UTF-8') ?>"></script>
    <script src="<?= htmlspecialchars(asset_url('assets/js/toto-errores.js'), ENT_QUOTES, 'UTF-8') ?>"></script>
</body>
</html>
