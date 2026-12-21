@php
    use App\Support\UiHelper;

    $categoriasPorServicio = [];
    foreach ($servicios as $srv) {
        $categoriasPorServicio[(int) $srv->id] = $srv->categorias->map(fn ($c) => [
            'id' => (int) $c->id,
            'nombre' => (string) $c->nombre,
        ])->values()->all();
    }
@endphp
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Registro de Ticket - HelpDesk</title>
    <link rel="icon" type="image/png" href="{{ UiHelper::asset('assets/img/LogoHelpDesk.png') }}">

    <script>
        (function() {
            const saved = localStorage.getItem('helpdesk-theme');
            const theme = saved || (window.matchMedia('(prefers-color-scheme: dark)').matches ? 'dark' : 'light');
            document.documentElement.setAttribute('data-theme', theme);
        })();
    </script>

    <link rel="stylesheet" href="{{ UiHelper::asset('assets/css/theme.css') }}">
    <link rel="stylesheet" href="{{ UiHelper::asset('assets/css/estilos.css') }}">
    <link rel="stylesheet" href="{{ UiHelper::asset('assets/css/toto-errores.css') }}">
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
            <a href="{{ route('inicio') }}" class="topbar-brand topbar-brand-lg" title="HelpDesk">
                <img src="{{ UiHelper::asset('assets/img/LogoTitulo.png') }}" alt="HelpDesk" class="logo-light">
                <img src="{{ UiHelper::asset('assets/img/LogoTitulo-dark.png') }}" alt="HelpDesk" class="logo-dark">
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
        <div class="seguimiento-card ticket-card-layout">
            <a href="{{ route('inicio') }}" class="uiverse-back-btn" aria-label="Volver al inicio" title="Volver al inicio">
                <div class="uiverse-back-slider" aria-hidden="true">
                    <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 1024 1024" height="20px" width="20px">
                        <path d="M224 480h640a32 32 0 1 1 0 64H224a32 32 0 0 1 0-64z" fill="#FFFFFF"></path>
                        <path d="m237.248 512 265.408 265.344a32 32 0 0 1-45.312 45.312l-288-288a32 32 0 0 1 0-45.312l288-288a32 32 0 1 1 45.312 45.312L237.248 512z" fill="#FFFFFF"></path>
                    </svg>
                </div>
                <span class="uiverse-back-label">Volver al inicio</span>
            </a>

            <div class="seguimiento-visual-panel">
                <div id="robot-idle-hint-ticket" class="robot-speech-bubble" role="status" aria-live="polite" aria-hidden="true">
                    <span class="robot-speech-icon" aria-hidden="true">
                        <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round">
                            <circle cx="12" cy="12" r="10"></circle>
                            <line x1="12" y1="16" x2="12" y2="12"></line>
                            <line x1="12" y1="8" x2="12.01" y2="8"></line>
                        </svg>
                    </span>
                    <p class="robot-speech-text">¿Tienes dudas? Toca el ícono de información en la esquina inferior derecha.</p>
                    <button type="button" id="btn-cerrar-robot-hint-ticket" class="robot-speech-close" aria-label="Cerrar aviso">&times;</button>
                </div>

                <svg id="robotRegistro" class="robot-svg robot-exito robot-estado-bienvenida" viewBox="0 0 360 480" xmlns="http://www.w3.org/2000/svg" role="img" aria-label="Asistente HelpDesk para registro de ticket">
                    <defs>
                        <clipPath id="clip-cabeza-reg"><rect x="118" y="136" width="124" height="118" rx="38" /></clipPath>
                        <clipPath id="clip-cuerpo-reg"><path d="M 126 276 Q 180 272 234 276 C 238 330 228 422 180 422 C 132 422 122 330 126 276 Z" /></clipPath>
                    </defs>
                    <g class="robot-sombra">
                        <ellipse cx="180" cy="450" rx="64" ry="9" fill="rgba(30, 90, 156, 0.14)" />
                        <ellipse cx="180" cy="450" rx="34" ry="5" fill="rgba(30, 90, 156, 0.22)" />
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
                            <path d="M 225 280 C 230 340 218 410 175 414 C 215 426 244 365 242 278 Z" fill="#dbe6f7" opacity="0.7" clip-path="url(#clip-cuerpo-reg)" />
                            <path d="M 164 323 H 196 A 6 6 0 0 1 202 329 V 332 A 4 4 0 0 0 202 340 V 343 A 6 6 0 0 1 196 349 H 164 A 6 6 0 0 1 158 343 V 340 A 4 4 0 0 0 158 332 V 329 A 6 6 0 0 1 164 323 Z" fill="#0d1015" />
                            <rect x="168" y="330" width="24" height="4.5" rx="2.25" fill="#6aa2f8" />
                            <rect x="168" y="338" width="16" height="4.5" rx="2.25" fill="#6aa2f8" />
                        </g>
                        <g class="robot-cabeza">
                            <rect x="118" y="136" width="124" height="118" rx="38" fill="#ffffff" stroke="#b8cae6" stroke-width="3" />
                            <path d="M 232 145 C 238 205 224 244 150 248 L 245 258 L 245 140 Z" fill="#dbe6f7" opacity="0.65" clip-path="url(#clip-cabeza-reg)" />
                            <rect x="136" y="166" width="88" height="58" rx="26" fill="#0d1015" />
                            <g class="ojos-normal">
                                <ellipse cx="162" cy="193" rx="9" ry="12" fill="#9bc3ff" />
                                <ellipse cx="159" cy="188" rx="3" ry="4" fill="#ffffff" />
                                <ellipse cx="198" cy="192" rx="9" ry="12" fill="#9bc3ff" />
                                <ellipse cx="195" cy="187" rx="3" ry="4" fill="#ffffff" />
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

            <div class="seguimiento-form-panel">
                <h1 class="seguimiento-card-title">Registro de Ticket</h1>
                <p class="ticket-card-subtitle">Describe tu incidencia y nuestro equipo te ayudará.</p>

                <div class="ticket-progress" aria-label="Progreso de registro de ticket">
                    <div class="ticket-progress-header">
                        <span id="wizard-step-label">Paso 1 de 2</span>
                        <span id="wizard-step-name" class="ticket-progress-step-name">Información del usuario</span>
                    </div>
                    <div class="ticket-progress-bar" role="progressbar" aria-valuemin="1" aria-valuemax="2" aria-valuenow="1" id="wizard-progressbar">
                        <div class="ticket-progress-fill" id="wizard-progress-fill"></div>
                    </div>
                </div>

                <form id="form-registro-ticket" action="{{ route('ticket.store') }}" method="POST" enctype="multipart/form-data" class="form-ticket-interna formulario-ticket" novalidate>
                    @csrf
                    <!-- ETAPA 1 -->
                    <div id="ticket-step-1" class="ticket-step is-active" data-step="1">
                        <div id="wizard-error-step1" class="wizard-error-banner" role="alert" aria-live="polite"></div>

                        <div class="grupo-input" data-field="nombre">
                            <label for="nombre">Nombre Completo</label>
                            <input type="text" id="nombre" name="nombre" value="{{ old('nombre') }}" placeholder="Ej: Carlos Mendoza" required>
                            <small class="field-error-text" id="error-nombre" aria-live="polite"></small>
                        </div>

                        <div class="grupo-input" data-field="correo">
                            <label for="correo">Correo Electrónico Institucional</label>
                            <input type="email" id="correo" name="correo" value="{{ old('correo') }}" placeholder="Ej: usuario@institucion.edu.pe" required>
                            <small class="field-error-text" id="error-correo" aria-live="polite"></small>
                        </div>

                        <div class="grupo-input" data-field="servicio">
                            <label for="servicio">Servicio afectado</label>
                            <select id="servicio" name="servicio" required>
                                <option value="" disabled {{ old('servicio') ? '' : 'selected' }}>Seleccione un servicio</option>
                                @foreach ($servicios as $srv)
                                    <option value="{{ (int) $srv->id }}" {{ (string) old('servicio') === (string) $srv->id ? 'selected' : '' }}>
                                        {{ $srv->nombre }}
                                    </option>
                                @endforeach
                            </select>
                            <small class="field-error-text" id="error-servicio" aria-live="polite"></small>
                        </div>

                        <div class="grupo-input" data-field="categoria" id="grupo-categoria-ticket" style="display: none;">
                            <label for="id_categoria">Categoría de la incidencia</label>
                            <select id="id_categoria" name="id_categoria" data-old-categoria="{{ old('id_categoria') }}">
                                <option value="">Seleccione una categoría</option>
                            </select>
                            <small class="field-error-text" id="error-categoria" aria-live="polite"></small>
                        </div>

                        <button type="button" id="btn-wizard-next" class="btn-google">Siguiente</button>
                    </div>

                    <!-- ETAPA 2 -->
                    <div id="ticket-step-2" class="ticket-step" data-step="2" aria-hidden="true">
                        <div id="wizard-error-step2" class="wizard-error-banner" role="alert" aria-live="polite"></div>

                        <div class="grupo-input" data-field="descripcion">
                            <label for="descripcion">Descripción del problema</label>
                            <textarea id="descripcion" name="descripcion" maxlength="1000" placeholder="Detalla qué problema ocurre con la mayor precisión posible..." required>{{ old('descripcion') }}</textarea>
                            <small class="field-error-text" id="error-descripcion" aria-live="polite"></small>
                        </div>

                        <div class="grupo-input" data-field="archivo">
                            <label for="archivo">Adjuntar evidencia o captura <span>(opcional, máx. 5 MB)</span></label>
                            <input type="file" id="archivo" name="archivo" accept=".jpg,.jpeg,.png,.webp,.pdf">
                            <small class="field-error-text" id="error-archivo" aria-live="polite"></small>
                        </div>

                        <div class="ticket-step-actions">
                            <button type="button" id="btn-wizard-prev" class="btn-wizard-prev">&larr; Anterior</button>
                            <button type="submit" id="btn-wizard-submit" class="btn-google">Enviar ticket</button>
                        </div>
                    </div>
                </form>

                <div class="seguimiento-acciones-secundarias">
                    <a href="{{ route('ticket.seguimiento') }}" class="btn-blanco-secundario">Consultar estado de mi ticket</a>
                    <a href="{{ route('login') }}" class="btn-blanco-secundario">Acceso personal TI</a>
                </div>
            </div>
        </div>
    </main>

    <script src="{{ UiHelper::asset('assets/js/theme.js') }}"></script>

    <div class="ayuda-flotante-wrapper">
        <div id="popover-ayuda-ticket" class="popover-ayuda oculto" role="dialog" aria-label="Ayuda para registrar ticket">
            <div class="popover-ayuda-header">
                <strong>¿Cómo registrar tu ticket?</strong>
                <button type="button" id="btn-cerrar-ayuda-ticket" class="popover-ayuda-cerrar" aria-label="Cerrar ayuda">&times;</button>
            </div>
            <p>Ingresa tu <strong>correo institucional</strong> vigente para poder consultar el avance de tu ticket.</p>
            <p>Describe el problema con claridad y, si lo deseas, adjunta una captura o PDF (máximo <strong>5 MB</strong>).</p>
        </div>
        <button type="button" id="btn-ayuda-ticket" class="btn-ayuda-flotante" aria-label="Ayuda sobre registro de ticket" aria-expanded="false" title="¿Necesitas ayuda?">
            <img src="{{ UiHelper::asset('assets/img/ayuda-bot.png') }}" alt="Ayuda HelpDesk">
        </button>
    </div>

    <script>
        window.HELPDESK_CATEGORIAS_SERVICIO = @json($categoriasPorServicio);

        (function() {
            const btnAyuda = document.getElementById('btn-ayuda-ticket');
            const popoverAyuda = document.getElementById('popover-ayuda-ticket');
            const btnCerrar = document.getElementById('btn-cerrar-ayuda-ticket');
            if (!btnAyuda || !popoverAyuda) return;

            const toggleAyuda = (forceClose) => {
                const isHidden = forceClose ? true : !popoverAyuda.classList.contains('oculto');
                popoverAyuda.classList.toggle('oculto', isHidden);
                btnAyuda.setAttribute('aria-expanded', isHidden ? 'false' : 'true');
            };

            btnAyuda.addEventListener('click', () => toggleAyuda(false));
            if (btnCerrar) btnCerrar.addEventListener('click', () => toggleAyuda(true));
            document.addEventListener('keydown', (e) => { if (e.key === 'Escape') toggleAyuda(true); });
        })();

        (function() {
            const form = document.getElementById('form-registro-ticket');
            const step1 = document.getElementById('ticket-step-1');
            const step2 = document.getElementById('ticket-step-2');
            const btnNext = document.getElementById('btn-wizard-next');
            const btnPrev = document.getElementById('btn-wizard-prev');
            const btnSubmit = document.getElementById('btn-wizard-submit');
            const stepLabel = document.getElementById('wizard-step-label');
            const stepName = document.getElementById('wizard-step-name');
            const progressBar = document.getElementById('wizard-progressbar');
            const progressFill = document.getElementById('wizard-progress-fill');
            const bannerStep1 = document.getElementById('wizard-error-step1');
            const bannerStep2 = document.getElementById('wizard-error-step2');
            const nombre = document.getElementById('nombre');
            const correo = document.getElementById('correo');
            const servicio = document.getElementById('servicio');
            const grupoCategoria = document.getElementById('grupo-categoria-ticket');
            const selectCategoria = document.getElementById('id_categoria');
            const descripcion = document.getElementById('descripcion');
            const archivo = document.getElementById('archivo');
            const robot = document.getElementById('robotRegistro');

            if (!form || !step1 || !step2 || !btnNext || !btnPrev) return;

            const poblarCategorias = () => {
                if (!servicio || !selectCategoria || !grupoCategoria) return;
                const srvId = servicio.value;
                const mapa = window.HELPDESK_CATEGORIAS_SERVICIO || {};
                const lista = Array.isArray(mapa[srvId]) ? mapa[srvId] : [];
                const oldCat = selectCategoria.getAttribute('data-old-categoria') || '';

                selectCategoria.textContent = '';
                if (lista.length === 0) {
                    grupoCategoria.style.display = 'none';
                    return;
                }

                lista.forEach((cat, idx) => {
                    const opt = document.createElement('option');
                    opt.value = String(cat.id);
                    opt.textContent = cat.nombre;
                    if ((oldCat && String(cat.id) === oldCat) || (!oldCat && idx === 0)) {
                        opt.selected = true;
                    }
                    selectCategoria.appendChild(opt);
                });
                selectCategoria.removeAttribute('data-old-categoria');
                grupoCategoria.style.display = '';
            };

            if (servicio) {
                servicio.addEventListener('change', poblarCategorias);
                if (servicio.value) poblarCategorias();
            }

            const MAX_BYTES = 5 * 1024 * 1024;
            const EXT_PERMITIDAS = ['jpg', 'jpeg', 'png', 'webp', 'pdf'];
            const EMAIL_REGEX = /^[^\s@]+@[^\s@]+\.[^\s@]{2,}$/;
            const reducedMotion = window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches;
            let robotTransitionTimer = null;
            let currentStep = 1;

            function setRobotState(stateClass) {
                if (!robot) return;
                if (robotTransitionTimer) { clearTimeout(robotTransitionTimer); robotTransitionTimer = null; }
                robot.classList.remove('robot-estado-bienvenida', 'robot-estado-transicion', 'robot-estado-escucha', 'robot-estado-envio');
                if (stateClass) robot.classList.add(stateClass);
            }

            function setFieldError(inputEl, errorId, message) {
                if (!inputEl) return;
                const group = inputEl.closest('.grupo-input');
                const errorEl = document.getElementById(errorId);
                const hasErr = Boolean(message);
                inputEl.classList.toggle('is-invalid', hasErr);
                if (group) group.classList.toggle('has-error', hasErr);
                if (errorEl) errorEl.textContent = message || '';
            }

            function showBanner(banner, message) {
                if (!banner) return;
                banner.textContent = message || '';
                banner.classList.toggle('is-visible', Boolean(message));
            }

            function validateStep1() {
                let firstInvalid = null;
                let valid = true;
                if (!nombre.value.trim()) {
                    setFieldError(nombre, 'error-nombre', 'Ingresa tu nombre completo.');
                    firstInvalid = firstInvalid || nombre; valid = false;
                } else { setFieldError(nombre, 'error-nombre', ''); }

                const correoVal = correo.value.trim();
                if (!correoVal) {
                    setFieldError(correo, 'error-correo', 'Ingresa tu correo electrónico institucional.');
                    firstInvalid = firstInvalid || correo; valid = false;
                } else if (!EMAIL_REGEX.test(correoVal) || !correo.checkValidity()) {
                    setFieldError(correo, 'error-correo', 'Ingresa un correo electrónico válido (ej: usuario@institucion.edu.pe).');
                    firstInvalid = firstInvalid || correo; valid = false;
                } else { setFieldError(correo, 'error-correo', ''); }

                if (!servicio.value) {
                    setFieldError(servicio, 'error-servicio', 'Selecciona el servicio afectado.');
                    firstInvalid = firstInvalid || servicio; valid = false;
                } else { setFieldError(servicio, 'error-servicio', ''); }

                if (!valid) {
                    showBanner(bannerStep1, 'Completa correctamente los tres campos obligatorios antes de continuar.');
                    if (firstInvalid) firstInvalid.focus();
                } else { showBanner(bannerStep1, ''); }
                return valid;
            }

            function validateArchivo() {
                if (!archivo || !archivo.files || archivo.files.length === 0) {
                    setFieldError(archivo, 'error-archivo', ''); return true;
                }
                const file = archivo.files[0];
                const ext = file.name.includes('.') ? file.name.split('.').pop().toLowerCase() : '';
                if (!EXT_PERMITIDAS.includes(ext)) {
                    setFieldError(archivo, 'error-archivo', 'Formato no permitido. Usa JPG, PNG, WEBP o PDF.'); return false;
                }
                if (file.size > MAX_BYTES) {
                    setFieldError(archivo, 'error-archivo', 'El archivo supera el límite máximo de 5 MB.'); return false;
                }
                setFieldError(archivo, 'error-archivo', '');
                return true;
            }

            function validateStep2() {
                let firstInvalid = null;
                let valid = true;
                if (!descripcion.value.trim() || descripcion.value.trim().length < 10) {
                    setFieldError(descripcion, 'error-descripcion', 'Describe detalladamente el problema presentado (mínimo 10 caracteres).');
                    firstInvalid = firstInvalid || descripcion; valid = false;
                } else { setFieldError(descripcion, 'error-descripcion', ''); }

                if (!validateArchivo()) { firstInvalid = firstInvalid || archivo; valid = false; }

                if (!valid) {
                    showBanner(bannerStep2, 'Revisa los datos de la incidencia antes de enviar el ticket.');
                    if (firstInvalid) firstInvalid.focus();
                } else { showBanner(bannerStep2, ''); }
                return valid;
            }

            function goToStep(targetStep) {
                const isForward = targetStep === 2;
                currentStep = targetStep;
                step1.classList.remove('is-active', 'anim-forward', 'anim-backward');
                step2.classList.remove('is-active', 'anim-forward', 'anim-backward');

                if (isForward) {
                    step1.setAttribute('aria-hidden', 'true');
                    step2.setAttribute('aria-hidden', 'false');
                    step2.classList.add('is-active');
                    if (!reducedMotion) step2.classList.add('anim-forward');
                    if (stepLabel) stepLabel.textContent = 'Paso 2 de 2';
                    if (stepName) stepName.textContent = 'Detalles de la incidencia';
                    if (progressBar) progressBar.setAttribute('aria-valuenow', '2');
                    if (progressFill) progressFill.style.width = '100%';
                    if (reducedMotion) { setRobotState('robot-estado-escucha'); }
                    else {
                        setRobotState('robot-estado-transicion');
                        robotTransitionTimer = setTimeout(() => setRobotState('robot-estado-escucha'), 520);
                    }
                    setTimeout(() => descripcion.focus({ preventScroll: true }), reducedMotion ? 0 : 180);
                } else {
                    step2.setAttribute('aria-hidden', 'true');
                    step1.setAttribute('aria-hidden', 'false');
                    step1.classList.add('is-active');
                    if (!reducedMotion) step1.classList.add('anim-backward');
                    if (stepLabel) stepLabel.textContent = 'Paso 1 de 2';
                    if (stepName) stepName.textContent = 'Información del usuario';
                    if (progressBar) progressBar.setAttribute('aria-valuenow', '1');
                    if (progressFill) progressFill.style.width = '50%';
                    showBanner(bannerStep2, '');
                    setRobotState('robot-estado-bienvenida');
                }
            }

            btnNext.addEventListener('click', () => { if (validateStep1()) goToStep(2); });
            btnPrev.addEventListener('click', () => goToStep(1));

            const validarCampoIndividual = (field) => {
                if (field === nombre) {
                    setFieldError(nombre, 'error-nombre', nombre.value.trim() ? '' : 'Ingresa tu nombre completo.');
                } else if (field === correo) {
                    const val = correo.value.trim();
                    if (!val) setFieldError(correo, 'error-correo', 'Ingresa tu correo electrónico institucional.');
                    else if (!EMAIL_REGEX.test(val) || !correo.checkValidity()) setFieldError(correo, 'error-correo', 'Ingresa un correo electrónico válido (ej: usuario@institucion.edu.pe).');
                    else setFieldError(correo, 'error-correo', '');
                } else if (field === servicio) {
                    setFieldError(servicio, 'error-servicio', servicio.value ? '' : 'Selecciona el servicio afectado.');
                } else if (field === descripcion) {
                    setFieldError(descripcion, 'error-descripcion', descripcion.value.trim().length >= 10 ? '' : 'Describe detalladamente el problema presentado (mínimo 10 caracteres).');
                }
            };

            [nombre, correo, servicio].forEach((field) => {
                field.addEventListener('blur', () => validarCampoIndividual(field));
                field.addEventListener('input', () => { setFieldError(field, 'error-' + field.id, ''); showBanner(bannerStep1, ''); });
                field.addEventListener('change', () => { setFieldError(field, 'error-' + field.id, ''); showBanner(bannerStep1, ''); });
                field.addEventListener('keydown', (e) => {
                    if (e.key === 'Enter' && currentStep === 1 && field.tagName !== 'SELECT') {
                        e.preventDefault();
                        if (validateStep1()) goToStep(2);
                    }
                });
            });

            descripcion.addEventListener('blur', () => validarCampoIndividual(descripcion));
            descripcion.addEventListener('input', () => { setFieldError(descripcion, 'error-descripcion', ''); showBanner(bannerStep2, ''); });
            archivo.addEventListener('change', () => { validateArchivo(); showBanner(bannerStep2, ''); });

            form.addEventListener('submit', (e) => {
                if (currentStep === 1) { e.preventDefault(); if (validateStep1()) goToStep(2); return; }
                if (!validateStep1()) { e.preventDefault(); goToStep(1); return; }
                if (!validateStep2()) { e.preventDefault(); return; }
                setRobotState('robot-estado-envio');
                if (btnSubmit) { btnSubmit.disabled = true; btnSubmit.classList.add('is-loading'); btnSubmit.textContent = 'Enviando ticket...'; }
            });

            window.addEventListener('pageshow', () => {
                if (btnSubmit) { btnSubmit.disabled = false; btnSubmit.classList.remove('is-loading'); btnSubmit.textContent = 'Enviar ticket'; }
            });
        })();
    </script>
    <script src="{{ UiHelper::asset('assets/js/robot-hint.js') }}"></script>
    <script>
        if (window.initRobotIdleHint) {
            window.initRobotIdleHint({
                bubbleId: 'robot-idle-hint-ticket',
                closeBtnId: 'btn-cerrar-robot-hint-ticket',
                helpBtnId: 'btn-ayuda-ticket',
                formId: 'form-registro-ticket',
                delayMs: 5500
            });
        }
    </script>

    @if (session('flash_error'))
        <x-toto-error
            :tipo="session('flash_error_tipo', 'validacion')"
            :titulo="session('flash_error_titulo', 'Revisa los datos ingresados')"
            :mensaje="session('flash_error')"
            :codigo-badge="session('flash_error_badge')"
            variante="modal"
        />
    @endif

    <script src="{{ UiHelper::asset('assets/js/toto-errores.js') }}"></script>
</body>
</html>
