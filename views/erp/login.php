<?php
// views/erp/login.php - Acceso y Registro de Personal TI (Glassmorphism sobre IA.png con Modo Claro/Oscuro)
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Acceso al Sistema - HelpDesk RAG</title>
    <link rel="icon" type="image/png" href="assets/img/logo-icono.png">

    <!-- Script Anti-FOUC para prevenir parpadeo de tema -->
    <script>
        (function() {
            const saved = localStorage.getItem('helpdesk-theme');
            const theme = saved || (window.matchMedia('(prefers-color-scheme: dark)').matches ? 'dark' : 'light');
            document.documentElement.setAttribute('data-theme', theme);
        })();
    </script>

    <!-- Estilos del Sistema de Temas y Pantalla de Autenticación -->
    <link rel="stylesheet" href="assets/css/theme.css?v=20261204b">
    <link rel="stylesheet" href="assets/css/auth.css?v=20261204g">
</head>
<body class="auth-page">

    <!-- Fondo animado a pantalla completa -->
    <div class="bg-stage" aria-hidden="true">
        <div class="bg-parallax" id="bgParallax">
            <img src="assets/img/IA.png" alt="Robot de soporte técnico con ticket" class="bg-img" id="artImg" />
        </div>
        <div class="bg-scrim"></div>
        <div class="bg-sunbeam"></div>
        <canvas id="bg-canvas"></canvas>
    </div>

    <!-- Capa superior de UI -->
    <main class="ui-layer">
        <header class="topbar">
            <a href="index.php?ruta=inicio" class="glass-pill">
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

                <!-- Selector Iniciar Sesión / Crear Cuenta -->
                <div class="auth-segmented-control" data-active="<?= htmlspecialchars($authTab ?? 'login') ?>" role="tablist">
                    <div class="auth-tab-slider"></div>
                    <button type="button" class="auth-tab-btn <?= ($authTab ?? 'login') === 'login' ? 'active' : '' ?>" data-tab="login" role="tab">Iniciar Sesión</button>
                    <button type="button" class="auth-tab-btn <?= ($authTab ?? 'login') === 'registro' ? 'active' : '' ?>" data-tab="registro" role="tab">Crear Cuenta</button>
                </div>

                <!-- Alertas Flash -->
                <?php if (!empty($authError)): ?>
                    <div class="auth-alert auth-alert-error" role="alert">
                        <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" style="flex-shrink: 0;"><circle cx="12" cy="12" r="10"></circle><line x1="12" y1="8" x2="12" y2="12"></line><line x1="12" y1="16" x2="12.01" y2="16"></line></svg>
                        <span><?= htmlspecialchars($authError) ?></span>
                    </div>
                <?php endif; ?>

                <?php if (!empty($authExito)): ?>
                    <div class="auth-alert auth-alert-success" role="status">
                        <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" style="flex-shrink: 0;"><polyline points="20 6 9 17 4 12"></polyline></svg>
                        <span><?= htmlspecialchars($authExito) ?></span>
                    </div>
                <?php endif; ?>

                <!-- PESTAÑA 1: INICIAR SESIÓN -->
                <div class="auth-tab-content <?= ($authTab ?? 'login') === 'login' ? 'active' : '' ?>" id="tab-login">
                    <form action="index.php?ruta=autenticar" method="POST" class="auth-form">
                        <div class="auth-form-group">
                            <label for="login_correo" class="auth-label">Correo institucional</label>
                            <div class="auth-input-wrapper">
                                <span class="auth-input-icon">
                                    <svg width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round">
                                        <rect x="2" y="4" width="20" height="16" rx="2"></rect>
                                        <path d="m22 7-8.97 5.7a1.94 1.94 0 0 1-2.06 0L2 7"></path>
                                    </svg>
                                </span>
                                <input type="email" id="login_correo" name="correo" class="auth-input" placeholder="Ej: usuario@uns.edu.pe" value="<?= htmlspecialchars($authEmail ?? '') ?>" required autocomplete="email">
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

                        <button type="submit" class="auth-submit-btn">
                            <span>Ingresar</span>
                            <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><line x1="5" y1="12" x2="19" y2="12"></line><polyline points="12 5 19 12 12 19"></polyline></svg>
                        </button>
                    </form>
                </div>

                <!-- PESTAÑA 2: CREAR CUENTA EN 2 PASOS DINÁMICOS -->
                <div class="auth-tab-content <?= ($authTab ?? 'login') === 'registro' ? 'active' : '' ?>" id="tab-registro">
                    <form id="form-registro" action="index.php?ruta=registrar-usuario" method="POST" class="auth-form" novalidate>
                        <!-- Barra de progreso compacta -->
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

                        <!-- PASO 1: DATOS DEL PERSONAL -->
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
                                    <input type="email" id="reg_email" name="email" class="auth-input" placeholder="Ej: cgomez@uns.edu.pe" required autocomplete="email">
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
                                    <label for="reg_rol" class="auth-label">Rol</label>
                                    <div class="auth-input-wrapper">
                                        <span class="auth-input-icon">
                                            <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M16 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"></path><circle cx="8.5" cy="7" r="4"></circle><polyline points="17 11 19 13 23 9"></polyline></svg>
                                        </span>
                                        <select id="reg_rol" name="id_rol" class="auth-select" required>
                                            <?php if (!empty($roles)): ?>
                                                <?php foreach ($roles as $r): ?>
                                                    <?php if ((int)$r['id'] !== 4): ?>
                                                        <option value="<?= (int)$r['id'] ?>" <?= (int)$r['id'] === 3 ? 'selected' : '' ?>>
                                                            <?= htmlspecialchars($r['nombre']) ?>
                                                        </option>
                                                    <?php endif; ?>
                                                <?php endforeach; ?>
                                            <?php else: ?>
                                                <option value="3" selected>Técnico TI</option>
                                                <option value="2">Supervisor de Soporte</option>
                                            <?php endif; ?>
                                        </select>
                                    </div>
                                </div>
                            </div>

                            <button type="button" id="btn-reg-next" class="auth-submit-btn">
                                <span>Continuar</span>
                                <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><line x1="5" y1="12" x2="19" y2="12"></line><polyline points="12 5 19 12 12 19"></polyline></svg>
                            </button>
                        </div>

                        <!-- PASO 2: SEGURIDAD DE ACCESO -->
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
                                    <div class="auth-strength-bar">
                                        <div class="auth-strength-fill" id="strength-fill"></div>
                                    </div>
                                    <div class="auth-strength-label">
                                        <span>Seguridad:</span>
                                        <span id="strength-text">Mínimo 8 caracteres</span>
                                    </div>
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

                <!-- Footer de Autoservicio Público compacto -->
                <footer class="card-footer">
                    <div class="card-footer-links">
                        <span>¿Sin cuenta?</span>
                        <a href="index.php?ruta=ticket">Crear Ticket</a>
                        <span>·</span>
                        <a href="index.php?ruta=seguimiento">Consultar</a>
                        <span>·</span>
                        <a href="index.php?ruta=inicio">Inicio</a>
                    </div>
                </footer>
            </div>
        </section>
    </main>

    <!-- Scripts de Tema, Fondo Animado e Interacciones de Autenticación -->
    <script src="assets/js/theme.js?v=20261204b"></script>
    <script src="assets/js/login-bg.js?v=20261204c"></script>
    <script src="assets/js/auth.js?v=20261204b"></script>
</body>
</html>
