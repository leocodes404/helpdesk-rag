@php
    use App\Support\UiHelper;
@endphp
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Seguimiento de Ticket - HelpDesk</title>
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
        <div class="seguimiento-card">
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
                <div id="robot-idle-hint" class="robot-speech-bubble" role="status" aria-live="polite" aria-hidden="true">
                    <span class="robot-speech-icon" aria-hidden="true">
                        <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round">
                            <circle cx="12" cy="12" r="10"></circle>
                            <line x1="12" y1="16" x2="12" y2="12"></line>
                            <line x1="12" y1="8" x2="12.01" y2="8"></line>
                        </svg>
                    </span>
                    <p class="robot-speech-text">¿No sabes qué ingresar? Mira el ícono de información en la esquina inferior derecha.</p>
                    <button type="button" id="btn-cerrar-robot-hint" class="robot-speech-close" aria-label="Cerrar aviso">&times;</button>
                </div>

                <svg class="robot-svg" viewBox="0 0 360 480" xmlns="http://www.w3.org/2000/svg" role="img" aria-label="Robot pensando">
                    <defs>
                        <clipPath id="clip-cabeza"><rect x="118" y="126" width="124" height="118" rx="38" /></clipPath>
                        <clipPath id="clip-cuerpo"><path d="M 126 266 Q 180 262 234 266 C 238 320 228 412 180 412 C 132 412 122 320 126 266 Z" /></clipPath>
                    </defs>
                    <g class="robot-sombra">
                        <ellipse cx="180" cy="446" rx="64" ry="9" fill="rgba(30, 90, 156, 0.14)" />
                        <ellipse cx="180" cy="446" rx="34" ry="5" fill="rgba(30, 90, 156, 0.22)" />
                    </g>
                    <g class="robot-flotando">
                        <g class="signo-pregunta">
                            <path d="M 192 44 C 195 25 227 24 229 44 C 230 58 212 62 208 72 L 207 79" fill="none" stroke="#2864e8" stroke-width="11" stroke-linecap="round" />
                            <circle cx="206" cy="96" r="6.5" fill="#2864e8" />
                        </g>
                        <g class="brazo-izq">
                            <path d="M 114 280 C 98 298 87 346 92 388 C 103 364 114 326 117 289 Z" fill="#ffffff" stroke="#b8cae6" stroke-width="3" stroke-linejoin="round" />
                            <path d="M 103 310 Q 95 344 95 374" fill="none" stroke="#4682eb" stroke-width="4" stroke-linecap="round" />
                        </g>
                        <g class="brazo-der">
                            <path d="M 248 280 C 272 290 298 328 312 365 C 292 348 265 318 245 292 Z" fill="#ffffff" stroke="#b8cae6" stroke-width="3" stroke-linejoin="round" />
                            <path d="M 264 304 Q 286 326 303 354" fill="none" stroke="#4682eb" stroke-width="4" stroke-linecap="round" />
                        </g>
                        <g class="robot-cuerpo">
                            <path d="M 126 266 Q 180 262 234 266 C 238 320 228 412 180 412 C 132 412 122 320 126 266 Z" fill="#ffffff" stroke="#b8cae6" stroke-width="3" />
                            <path d="M 225 270 C 230 330 218 400 175 404 C 215 416 244 355 242 268 Z" fill="#dbe6f7" opacity="0.7" clip-path="url(#clip-cuerpo)" />
                            <path d="M 164 313 H 196 A 6 6 0 0 1 202 319 V 322 A 4 4 0 0 0 202 330 V 333 A 6 6 0 0 1 196 339 H 164 A 6 6 0 0 1 158 333 V 330 A 4 4 0 0 0 158 322 V 319 A 6 6 0 0 1 164 313 Z" fill="#0d1015" />
                            <rect x="168" y="320" width="24" height="4.5" rx="2.25" fill="#6aa2f8" />
                            <rect x="168" y="328" width="16" height="4.5" rx="2.25" fill="#6aa2f8" />
                        </g>
                        <g class="robot-cabeza">
                            <rect x="118" y="126" width="124" height="118" rx="38" fill="#ffffff" stroke="#b8cae6" stroke-width="3" />
                            <path d="M 232 135 C 238 195 224 234 150 238 L 245 248 L 245 130 Z" fill="#dbe6f7" opacity="0.65" clip-path="url(#clip-cabeza)" />
                            <rect x="136" y="156" width="88" height="58" rx="26" fill="#0d1015" />
                            <g class="robot-ojos-mirada">
                                <g class="robot-ojos-parpadeo">
                                    <ellipse cx="162" cy="183" rx="9" ry="12" fill="#9bc3ff" />
                                    <ellipse cx="159" cy="178" rx="3" ry="4" fill="#ffffff" />
                                    <ellipse cx="198" cy="182" rx="9" ry="12" fill="#9bc3ff" />
                                    <ellipse cx="195" cy="177" rx="3" ry="4" fill="#ffffff" />
                                </g>
                            </g>
                            <path d="M 173 196 Q 180 203 187 196" fill="none" stroke="#6aa2f8" stroke-width="3.5" stroke-linecap="round" />
                            <path d="M 104 176 C 102 92 258 92 256 176" fill="none" stroke="#4682eb" stroke-width="8" stroke-linecap="round" />
                            <rect x="92" y="160" width="20" height="52" rx="10" fill="#4682eb" transform="rotate(-4 102 186)" />
                            <rect x="248" y="160" width="20" height="52" rx="10" fill="#4682eb" transform="rotate(4 258 186)" />
                            <path d="M 102 208 C 106 244 134 250 156 246" fill="none" stroke="#4682eb" stroke-width="5.5" stroke-linecap="round" />
                            <rect x="148" y="239" width="24" height="12" rx="6" fill="#4682eb" transform="rotate(-4 160 245)" />
                        </g>
                    </g>
                </svg>
            </div>

            <div class="seguimiento-form-panel">
                <h1 class="seguimiento-card-title">Consultar Estado de Ticket</h1>

                <form id="form-consulta-ticket" class="form-consulta-interna" data-consulta-url="{{ route('api.ticket.consultar') }}" novalidate>
                    <div id="seguimiento-error-banner" class="wizard-error-banner" role="alert" aria-live="polite"></div>
                    <div class="grupo-input">
                        <label for="codigo">
                            <span>Número de Ticket</span>
                            <span class="ticket-format-hint">TCK-0011</span>
                        </label>
                        <input type="text" id="codigo" name="codigo_ticket" placeholder="Ej: TCK-0011" required>
                        <small class="field-error-text" id="error-codigo" aria-live="polite"></small>
                    </div>
                    <div class="grupo-input">
                        <label for="correo_solicitante">Correo con el que registró la incidencia</label>
                        <input type="email" id="correo_solicitante" name="correo" placeholder="Ej: carlos.mendoza@institucion.edu.pe" required>
                        <small class="field-error-text" id="error-correo-seg" aria-live="polite"></small>
                    </div>
                    <button type="submit" id="btn-buscar-ticket" class="btn-google">Buscar Ticket</button>
                </form>

                <div class="seguimiento-acciones-secundarias">
                    <a href="{{ route('ticket.create') }}" class="btn-blanco-secundario">Registrar nueva incidencia</a>
                    <a href="{{ route('login') }}" class="btn-blanco-secundario">Acceso personal TI</a>
                </div>
            </div>
        </div>

        <section id="resultado-error-toto" class="oculto" tabindex="-1" aria-live="polite" style="width:100%;max-width:940px;margin:20px auto 0;"></section>

        <section id="resultado-seguimiento" class="caja-resultado resultado-seguimiento-card oculto" tabindex="-1">
            <div class="resultado-header-row">
                <div>
                    <span class="resultado-kicker">Resultado de búsqueda</span>
                    <h2>Ticket <span id="seg-codigo" class="seg-codigo-valor"></span></h2>
                </div>
                <span id="seg-estado" class="seg-estado-valor"></span>
            </div>

            <div class="resultado-meta-grid">
                <div class="resultado-meta-item">
                    <span class="resultado-meta-label">Fecha de registro</span>
                    <strong id="seg-fecha" class="resultado-meta-val"></strong>
                </div>
                <div class="resultado-meta-item">
                    <span class="resultado-meta-label">Solicitante</span>
                    <strong id="seg-solicitante" class="resultado-meta-val"></strong>
                </div>
                <div class="resultado-meta-item">
                    <span class="resultado-meta-label">Servicio afectado</span>
                    <strong id="seg-servicio" class="resultado-meta-val"></strong>
                </div>
                <div class="resultado-meta-item">
                    <span class="resultado-meta-label">Prioridad</span>
                    <strong id="seg-prioridad" class="resultado-meta-val"></strong>
                </div>
                <div class="resultado-meta-item">
                    <span class="resultado-meta-label">Técnico asignado</span>
                    <strong id="seg-tecnico" class="resultado-meta-val"></strong>
                </div>
            </div>

            <div class="resultado-bloque-desc">
                <span class="resultado-meta-label">Descripción de la incidencia</span>
                <p id="seg-descripcion" class="seg-descripcion-texto"></p>
            </div>

            <div class="bloque-respuesta">
                <h3>Última actualización / Solución</h3>
                <p id="seg-comentario" class="resultado-comentario-texto"></p>
            </div>

            <div id="seg-historial-wrap" class="resultado-bloque-desc oculto" style="margin-top: 16px;">
                <span class="resultado-meta-label">Historial cronológico de estados</span>
                <ul id="seg-historial-lista" style="margin: 10px 0 0; padding-left: 18px; display: grid; gap: 8px; color: var(--text-secondary); font-size: 0.92rem;"></ul>
            </div>
        </section>
    </main>

    <script src="{{ UiHelper::asset('assets/js/theme.js') }}"></script>
    <script src="{{ UiHelper::asset('assets/js/toto-errores.js') }}"></script>

    <script>
        const formConsulta = document.getElementById('form-consulta-ticket');
        const btnBuscarTicket = document.getElementById('btn-buscar-ticket');
        const bannerErrorSeg = document.getElementById('seguimiento-error-banner');
        const resultadoBoxSeg = document.getElementById('resultado-seguimiento');
        const resultadoErrorToto = document.getElementById('resultado-error-toto');
        const consultaApiUrl = formConsulta ? formConsulta.getAttribute('data-consulta-url') : '';

        const limpiarErrorSeguimiento = () => {
            if (bannerErrorSeg) {
                bannerErrorSeg.textContent = '';
                bannerErrorSeg.classList.remove('is-visible');
            }
            if (resultadoErrorToto) {
                resultadoErrorToto.textContent = '';
                resultadoErrorToto.classList.add('oculto');
            }
        };

        const mostrarErrorSeguimiento = (mensaje, meta = {}) => {
            if (!mensaje) {
                limpiarErrorSeguimiento();
                return;
            }
            if (resultadoBoxSeg) resultadoBoxSeg.classList.add('oculto');
            if (bannerErrorSeg) {
                bannerErrorSeg.textContent = '';
                bannerErrorSeg.classList.remove('is-visible');
            }

            if (resultadoErrorToto && typeof window.mostrarTotoError === 'function') {
                resultadoErrorToto.classList.remove('oculto');
                window.mostrarTotoError({
                    tipo: meta.tipo || 'validacion',
                    titulo: meta.titulo || 'No se pudo completar la consulta',
                    mensaje: mensaje,
                    codigoBadge: meta.codigoBadge || '',
                    codigoHttp: meta.codigoHttp || '404',
                    variante: 'inline',
                    contenedor: resultadoErrorToto
                });
                requestAnimationFrame(() => {
                    resultadoErrorToto.scrollIntoView({ behavior: 'smooth', block: 'center' });
                    resultadoErrorToto.focus({ preventScroll: true });
                });
            } else if (bannerErrorSeg) {
                bannerErrorSeg.textContent = mensaje;
                bannerErrorSeg.classList.add('is-visible');
            }
        };

        const setSegFieldError = (inputEl, errorId, message) => {
            if (!inputEl) return;
            const group = inputEl.closest('.grupo-input');
            const errEl = document.getElementById(errorId);
            const hasErr = Boolean(message);
            inputEl.classList.toggle('is-invalid', hasErr);
            if (group) group.classList.toggle('has-error', hasErr);
            if (errEl) errEl.textContent = message || '';
        };

        const validarCodigoSeg = () => {
            const el = document.getElementById('codigo');
            if (!el) return true;
            const val = el.value.trim();
            if (!val) {
                setSegFieldError(el, 'error-codigo', 'Ingresa el número de ticket (ej. TCK-0011).');
                return false;
            }
            setSegFieldError(el, 'error-codigo', '');
            return true;
        };

        const validarCorreoSeg = () => {
            const el = document.getElementById('correo_solicitante');
            if (!el) return true;
            const val = el.value.trim();
            if (!val) {
                setSegFieldError(el, 'error-correo-seg', 'Ingresa el correo institucional con el que registraste el ticket.');
                return false;
            }
            if (!/^[^\s@]+@[^\s@]+\.[^\s@]{2,}$/.test(val)) {
                setSegFieldError(el, 'error-correo-seg', 'Ingresa un correo electrónico con formato válido.');
                return false;
            }
            setSegFieldError(el, 'error-correo-seg', '');
            return true;
        };

        const inputCodigoSeg = document.getElementById('codigo');
        const inputCorreoSeg = document.getElementById('correo_solicitante');
        if (inputCodigoSeg) {
            inputCodigoSeg.addEventListener('blur', validarCodigoSeg);
            inputCodigoSeg.addEventListener('input', () => { setSegFieldError(inputCodigoSeg, 'error-codigo', ''); mostrarErrorSeguimiento(''); });
        }
        if (inputCorreoSeg) {
            inputCorreoSeg.addEventListener('blur', validarCorreoSeg);
            inputCorreoSeg.addEventListener('input', () => { setSegFieldError(inputCorreoSeg, 'error-correo-seg', ''); mostrarErrorSeguimiento(''); });
        }

        formConsulta.addEventListener('submit', async (e) => {
            e.preventDefault();
            const codigo = document.getElementById('codigo').value.trim();
            const correo = document.getElementById('correo_solicitante').value.trim();

            if (!codigo || !correo) {
                validarCodigoSeg();
                validarCorreoSeg();
                mostrarErrorSeguimiento(
                    'Ingresa el número de ticket y el correo institucional para realizar la búsqueda.',
                    {
                        tipo: 'validacion',
                        titulo: 'Campos incompletos',
                        codigoBadge: 'Error HTTP 400 · Validación'
                    }
                );
                return;
            }

            if (!/^[^\s@]+@[^\s@]+\.[^\s@]{2,}$/.test(correo)) {
                validarCorreoSeg();
                mostrarErrorSeguimiento(
                    'Ingresa un correo electrónico con formato válido (ej: usuario@institucion.edu.pe).',
                    {
                        tipo: 'validacion',
                        titulo: 'Correo no válido',
                        codigoBadge: 'Error HTTP 400 · Validación'
                    }
                );
                return;
            }

            limpiarErrorSeguimiento();
            const textoOriginal = btnBuscarTicket ? btnBuscarTicket.textContent : 'Buscar Ticket';
            if (btnBuscarTicket) {
                btnBuscarTicket.disabled = true;
                btnBuscarTicket.classList.add('is-loading');
                btnBuscarTicket.textContent = 'Buscando ticket...';
            }

            try {
                const url = `${consultaApiUrl}?codigo_ticket=${encodeURIComponent(codigo)}&correo=${encodeURIComponent(correo)}`;
                const res = await fetch(url, {
                    headers: {
                        'Accept': 'application/json',
                        'X-Requested-With': 'XMLHttpRequest'
                    }
                });

                const data = await res.json().catch(() => null);

                if (!res.ok || !data || (!data.exito && !data.ok)) {
                    const status = res.status || (data && data.codigo) || 500;
                    const tipoApi = (data && data.error_tipo) ? data.error_tipo : (
                        status === 400 ? 'validacion' :
                        status === 404 || status === 405 ? 'http' :
                        status === 503 ? 'bd' : 'servidor'
                    );
                    const tituloApi = (data && data.titulo) ? data.titulo : (
                        status === 400 ? 'Datos de consulta inválidos' :
                        status === 404 ? 'Ticket no encontrado' :
                        status === 503 ? 'Sin conexión con la base de datos MySQL' :
                        'Ocurrió un error interno en el servidor'
                    );
                    const badgeApi =
                        status === 400 ? 'Error HTTP 400 · Validación' :
                        status === 404 ? 'Error HTTP 404' :
                        status === 503 ? 'Error 503 · Base de Datos' :
                        `Error HTTP ${status}`;

                    let msg = (data && data.mensaje) ? data.mensaje : '';
                    if (!msg) {
                        if (status === 503) {
                            msg = 'No se pudo conectar con la base de datos en este momento. Intenta nuevamente en unos minutos.';
                        } else if (status === 404) {
                            msg = 'No se encontró ningún ticket con ese código y correo institucional.';
                        } else if (status === 400) {
                            msg = 'Verifica el código de ticket y el correo institucional ingresados.';
                        } else {
                            msg = `No fue posible consultar el ticket en este momento (HTTP ${status}).`;
                        }
                    }

                    mostrarErrorSeguimiento(msg, {
                        tipo: tipoApi,
                        titulo: tituloApi,
                        codigoBadge: badgeApi,
                        codigoHttp: String(status)
                    });
                    return;
                }

                limpiarErrorSeguimiento();
                const t = data.ticket;
                document.getElementById('seg-codigo').textContent = t.codigo_ticket;
                document.getElementById('seg-fecha').textContent = t.created_at;
                document.getElementById('seg-solicitante').textContent = t.nombre_solicitante;
                document.getElementById('seg-servicio').textContent = t.servicio_afectado;
                if (document.getElementById('seg-prioridad')) document.getElementById('seg-prioridad').textContent = t.prioridad || 'Media';
                const segTecnico = document.getElementById('seg-tecnico');
                if (segTecnico) {
                    const tecnicoVal = (t.tecnico_asignado || '').toString().trim();
                    segTecnico.textContent = tecnicoVal !== '' ? tecnicoVal : 'Sin asignar';
                }
                if (document.getElementById('seg-descripcion')) document.getElementById('seg-descripcion').textContent = t.descripcion || '';
                document.getElementById('seg-estado').textContent = t.estado;
                document.getElementById('seg-comentario').textContent = t.solucion_aplicada || 'El ticket se encuentra registrado y pendiente de atención técnica.';

                const histWrap = document.getElementById('seg-historial-wrap');
                const histLista = document.getElementById('seg-historial-lista');
                if (histWrap && histLista) {
                    histLista.textContent = '';
                    const eventos = Array.isArray(t.historial) ? t.historial : [];
                    if (eventos.length > 0) {
                        eventos.forEach((ev) => {
                            const li = document.createElement('li');
                            const trans = ev.estado_anterior
                                ? `${ev.estado_anterior} → ${ev.estado_nuevo}`
                                : `Inicio → ${ev.estado_nuevo}`;
                            const strong = document.createElement('strong');
                            strong.textContent = `[${ev.hora_creacion || ''}] ${trans}`;
                            li.appendChild(strong);
                            if (ev.comentario_cambio) {
                                li.appendChild(document.createTextNode(` — ${ev.comentario_cambio}`));
                            }
                            histLista.appendChild(li);
                        });
                        histWrap.classList.remove('oculto');
                    } else {
                        histWrap.classList.add('oculto');
                    }
                }

                if (resultadoBoxSeg) {
                    resultadoBoxSeg.classList.remove('oculto', 'is-highlighted');
                    void resultadoBoxSeg.offsetWidth;
                    resultadoBoxSeg.classList.add('is-highlighted');
                    requestAnimationFrame(() => {
                        resultadoBoxSeg.scrollIntoView({ behavior: 'smooth', block: 'center' });
                        resultadoBoxSeg.focus({ preventScroll: true });
                    });
                }
            } catch (err) {
                mostrarErrorSeguimiento(
                    'No hay conexión con el servidor. Verifica tu red e intenta nuevamente.',
                    {
                        tipo: 'bd',
                        titulo: 'Sin conexión con el servidor',
                        codigoBadge: 'Error de conexión'
                    }
                );
            } finally {
                if (btnBuscarTicket) {
                    btnBuscarTicket.disabled = false;
                    btnBuscarTicket.classList.remove('is-loading');
                    btnBuscarTicket.textContent = textoOriginal;
                }
            }
        });

        const urlParams = new URLSearchParams(window.location.search);
        if (urlParams.get('codigo') && urlParams.get('correo')) {
            document.getElementById('codigo').value = urlParams.get('codigo');
            document.getElementById('correo_solicitante').value = urlParams.get('correo');
            formConsulta.dispatchEvent(new Event('submit'));
        }
    </script>

    <div class="ayuda-flotante-wrapper">
        <div id="popover-ayuda-seguimiento" class="popover-ayuda oculto" role="dialog" aria-label="Ayuda para consultar ticket">
            <div class="popover-ayuda-header">
                <strong>¿Cómo consultar tu ticket?</strong>
                <button type="button" id="btn-cerrar-ayuda" class="popover-ayuda-cerrar" aria-label="Cerrar ayuda">&times;</button>
            </div>
            <p>Ingresa el código correlativo asignado al registrar tu incidencia (ejemplo: <strong>TCK-0011</strong>).</p>
            <p>Usa el mismo <strong>correo institucional</strong> con el que enviaste el reporte para verificar su estado en vivo.</p>
        </div>
        <button type="button" id="btn-ayuda-seguimiento" class="btn-ayuda-flotante" aria-label="Ayuda sobre consulta de ticket" aria-expanded="false" title="¿Necesitas ayuda?">
            <img src="{{ UiHelper::asset('assets/img/ayuda-bot.png') }}" alt="Ayuda HelpDesk">
        </button>
    </div>

    <script>
        (function() {
            const btnAyuda = document.getElementById('btn-ayuda-seguimiento');
            const popoverAyuda = document.getElementById('popover-ayuda-seguimiento');
            const btnCerrar = document.getElementById('btn-cerrar-ayuda');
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
    </script>
    <script src="{{ UiHelper::asset('assets/js/robot-hint.js') }}"></script>
    <script>
        if (window.initRobotIdleHint) {
            window.initRobotIdleHint({
                bubbleId: 'robot-idle-hint',
                closeBtnId: 'btn-cerrar-robot-hint',
                helpBtnId: 'btn-ayuda-seguimiento',
                formId: 'form-consulta-ticket',
                delayMs: 5500
            });
        }
    </script>
</body>
</html>
