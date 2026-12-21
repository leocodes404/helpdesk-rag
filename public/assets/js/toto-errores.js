// assets/js/toto-errores.js - Control de modal y renderizado seguro de errores con TOTO
(function () {
    'use strict';

    const TIPOS_VALIDOS = ['http', '403', 'auth', 'validacion', 'bd', 'servidor'];
    const BADGES_DEFECTO = {
        http: 'Error HTTP 404',
        '403': 'Error HTTP 403',
        auth: 'Autenticación',
        validacion: 'Validación',
        bd: 'Error 503 · Base de Datos',
        servidor: 'Error HTTP 500'
    };

    let svgCounter = 0;
    let ultimoElementoActivo = null;

    function normalizarTipo(tipo) {
        const t = String(tipo || '').toLowerCase().trim();
        return TIPOS_VALIDOS.includes(t) ? t : 'servidor';
    }

    function crearTotoSvg(tipo, codigoHttp) {
        svgCounter += 1;
        const clipCabeza = `clip-cabeza-js-${svgCounter}`;
        const clipCuerpo = `clip-cuerpo-js-${svgCounter}`;
        const codigo = String(codigoHttp || '404').replace(/[^0-9A-Za-z]/g, '').slice(0, 5) || '404';

        // Plantilla SVG fija (cero interpolación de datos de usuario; el código se asigna vía textContent)
        const plantilla = `
            <svg class="toto-svg modo-${tipo}" viewBox="0 0 360 480" xmlns="http://www.w3.org/2000/svg" role="img" aria-label="TOTO indicando estado de error">
                <defs>
                    <clipPath id="${clipCabeza}"><rect x="118" y="136" width="124" height="118" rx="38" /></clipPath>
                    <clipPath id="${clipCuerpo}"><path d="M 126 276 Q 180 272 234 276 C 238 330 228 422 180 422 C 132 422 122 330 126 276 Z" /></clipPath>
                </defs>
                <g class="robot-sombra">
                    <ellipse class="sombra-ext" cx="180" cy="450" rx="64" ry="9" />
                    <ellipse class="sombra-int" cx="180" cy="450" rx="34" ry="5" />
                </g>
                <g class="icono-error ico-http">
                    <rect x="128" y="30" width="104" height="50" rx="16" fill="#4f46e5" />
                    <polygon points="172,80 188,80 180,92" fill="#4f46e5" />
                    <text class="toto-codigo-http" x="180" y="63" text-anchor="middle" fill="#ffffff" font-size="25" font-weight="800" font-family="system-ui, sans-serif"></text>
                    <text x="246" y="42" fill="#6366f1" font-size="26" font-weight="800" font-family="system-ui, sans-serif">?</text>
                </g>
                <g class="icono-error ico-auth">
                    <path d="M 162 52 V 40 A 18 18 0 0 1 198 40 V 52" fill="none" stroke="#dc2626" stroke-width="8" stroke-linecap="round" />
                    <rect x="150" y="50" width="60" height="44" rx="12" fill="#dc2626" />
                    <circle cx="180" cy="68" r="6" fill="#ffffff" />
                    <rect x="177" y="72" width="6" height="11" rx="3" fill="#ffffff" />
                </g>
                <g class="icono-error ico-403">
                    <path d="M 180 22 L 214 36 V 60 C 214 80 198 94 180 100 C 162 94 146 80 146 60 V 36 Z" fill="#e11d48" />
                    <path d="M 168 50 L 192 74 M 192 50 L 168 74" stroke="#ffffff" stroke-width="7" stroke-linecap="round" />
                </g>
                <g class="icono-error ico-validacion">
                    <path d="M 180 24 L 222 92 H 138 Z" fill="#f59e0b" stroke="#d97706" stroke-width="4" stroke-linejoin="round" />
                    <rect x="176" y="47" width="8" height="24" rx="4" fill="#ffffff" />
                    <circle cx="180" cy="80" r="4.5" fill="#ffffff" />
                </g>
                <g class="icono-error ico-bd">
                    <ellipse cx="180" cy="36" rx="30" ry="10" fill="#fb923c" stroke="#c2410c" stroke-width="3" />
                    <path d="M 150 36 V 76 C 150 82 210 82 210 76 V 36" fill="#ea580c" stroke="#c2410c" stroke-width="3" />
                    <path d="M 150 56 C 150 62 210 62 210 56" fill="none" stroke="#fed7aa" stroke-width="2.5" />
                    <circle cx="206" cy="76" r="14" fill="#dc2626" stroke="#ffffff" stroke-width="3" />
                    <path d="M 200 70 L 212 82 M 212 70 L 200 82" stroke="#ffffff" stroke-width="3.5" stroke-linecap="round" />
                </g>
                <g class="icono-error ico-servidor">
                    <circle class="humo" cx="145" cy="48" r="10" fill="#94a3b8" opacity="0.6" />
                    <circle class="humo" cx="215" cy="44" r="8" fill="#94a3b8" opacity="0.5" />
                    <circle cx="180" cy="58" r="32" fill="#dc2626" />
                    <path d="M 184 34 L 164 62 H 179 L 174 83 L 196 54 H 181 Z" fill="#fef08a" />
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
                        <path d="M 225 280 C 230 340 218 410 175 414 C 215 426 244 365 242 278 Z" fill="#dbe6f7" opacity="0.7" clip-path="url(#${clipCuerpo})" />
                        <path d="M 164 323 H 196 A 6 6 0 0 1 202 329 V 332 A 4 4 0 0 0 202 340 V 343 A 6 6 0 0 1 196 349 H 164 A 6 6 0 0 1 158 343 V 340 A 4 4 0 0 0 158 332 V 329 A 6 6 0 0 1 164 323 Z" fill="#0d1015" />
                        <rect class="pecho-barra" x="168" y="330" width="24" height="4.5" rx="2.25" />
                        <rect class="pecho-barra" x="168" y="338" width="16" height="4.5" rx="2.25" opacity="0.75" />
                    </g>
                    <g class="robot-cabeza">
                        <rect x="118" y="136" width="124" height="118" rx="38" fill="#ffffff" stroke="#b8cae6" stroke-width="3" />
                        <path d="M 232 145 C 238 205 224 244 150 248 L 245 258 L 245 140 Z" fill="#dbe6f7" opacity="0.65" clip-path="url(#${clipCabeza})" />
                        <rect x="136" y="166" width="88" height="58" rx="26" fill="#0d1015" />
                        <g class="expresion exp-triste">
                            <ellipse cx="162" cy="193" rx="8.5" ry="10.5" fill="#a5b4fc" />
                            <ellipse cx="160" cy="189" rx="2.8" ry="3.5" fill="#ffffff" />
                            <ellipse cx="198" cy="193" rx="8.5" ry="10.5" fill="#a5b4fc" />
                            <ellipse cx="196" cy="189" rx="2.8" ry="3.5" fill="#ffffff" />
                            <path d="M 152 179 L 170 175" stroke="#818cf8" stroke-width="3.2" stroke-linecap="round" />
                            <path d="M 208 179 L 190 175" stroke="#818cf8" stroke-width="3.2" stroke-linecap="round" />
                            <path d="M 171 212 Q 180 205 189 212" fill="none" stroke="#818cf8" stroke-width="3.4" stroke-linecap="round" />
                        </g>
                        <g class="expresion exp-alerta">
                            <path d="M 152 183 L 171 190 L 152 197 Z" fill="#f87171" />
                            <path d="M 208 183 L 189 190 L 208 197 Z" fill="#f87171" />
                            <path d="M 171 210 H 189" stroke="#fca5a5" stroke-width="3.6" stroke-linecap="round" />
                        </g>
                        <g class="expresion exp-sorpresa">
                            <circle cx="161" cy="191" r="10" fill="#fcd34d" />
                            <circle cx="158" cy="187" r="3" fill="#ffffff" />
                            <circle cx="199" cy="191" r="10" fill="#fcd34d" />
                            <circle cx="196" cy="187" r="3" fill="#ffffff" />
                            <ellipse cx="180" cy="210" rx="5.5" ry="4.5" fill="none" stroke="#fbbf24" stroke-width="3.2" />
                        </g>
                        <g class="expresion exp-desconectado">
                            <rect x="151" y="189" width="21" height="5" rx="2.5" fill="#fb923c" />
                            <rect x="188" y="189" width="21" height="5" rx="2.5" fill="#fb923c" />
                            <path d="M 169 210 Q 174 205 180 210 T 191 210" fill="none" stroke="#fdba74" stroke-width="3.2" stroke-linecap="round" />
                        </g>
                        <g class="expresion exp-mareado">
                            <path d="M 154 183 L 170 199 M 170 183 L 154 199" stroke="#f87171" stroke-width="5" stroke-linecap="round" />
                            <path d="M 190 183 L 206 199 M 206 183 L 190 199" stroke="#f87171" stroke-width="5" stroke-linecap="round" />
                            <path d="M 169 211 Q 174 206 180 211 T 191 211" fill="none" stroke="#fca5a5" stroke-width="3.2" stroke-linecap="round" />
                        </g>
                        <path d="M 104 186 C 102 102 258 102 256 186" fill="none" stroke="#4682eb" stroke-width="8" stroke-linecap="round" />
                        <rect x="92" y="170" width="20" height="52" rx="10" fill="#4682eb" transform="rotate(-4 102 196)" />
                        <rect x="248" y="170" width="20" height="52" rx="10" fill="#4682eb" transform="rotate(4 258 196)" />
                        <path d="M 102 218 C 106 254 134 260 156 256" fill="none" stroke="#4682eb" stroke-width="5.5" stroke-linecap="round" />
                        <rect x="148" y="249" width="24" height="12" rx="6" fill="#4682eb" transform="rotate(-4 160 255)" />
                    </g>
                </g>
            </svg>`;

        const parser = new DOMParser();
        const doc = parser.parseFromString(plantilla, 'image/svg+xml');
        const svgEl = doc.documentElement;
        const txtCodigo = svgEl.querySelector('.toto-codigo-http');
        if (txtCodigo) txtCodigo.textContent = codigo;
        return document.importNode(svgEl, true);
    }

    function restaurarFocoFormulario() {
        if (ultimoElementoActivo && document.contains(ultimoElementoActivo) && typeof ultimoElementoActivo.focus === 'function') {
            ultimoElementoActivo.focus();
            ultimoElementoActivo = null;
            return;
        }
        const campo = document.querySelector('form:not(.oculto) input:not([type="hidden"]):not([disabled]), form:not(.oculto) select:not([disabled]), form:not(.oculto) textarea:not([disabled])');
        if (campo && typeof campo.focus === 'function') {
            campo.focus();
        }
    }

    function cerrarModal(overlay) {
        if (!overlay || overlay.dataset.closing === '1') return;
        overlay.dataset.closing = '1';
        overlay.classList.add('is-closing');
        setTimeout(() => {
            overlay.remove();
            restaurarFocoFormulario();
        }, 170);
    }

    function enlazarModal(overlay) {
        if (!overlay || overlay.dataset.bound === '1') return;
        overlay.dataset.bound = '1';

        overlay.querySelectorAll('[data-toto-close]').forEach((btn) => {
            btn.addEventListener('click', () => cerrarModal(overlay));
        });

        overlay.addEventListener('click', (e) => {
            if (e.target === overlay) {
                cerrarModal(overlay);
            }
        });

        const btnPrincipal = overlay.querySelector('.toto-modal-btn-primario');
        if (btnPrincipal) {
            requestAnimationFrame(() => btnPrincipal.focus());
        }
    }

    document.addEventListener('keydown', (e) => {
        if (e.key !== 'Escape') return;
        const overlays = document.querySelectorAll('[data-toto-modal]');
        if (overlays.length > 0) {
            cerrarModal(overlays[overlays.length - 1]);
        }
    });

    function formatearTiempoMMSS(segundosTotales) {
        const s = Math.max(0, Math.floor(Number(segundosTotales) || 0));
        const min = Math.floor(s / 60);
        const seg = s % 60;
        return `${String(min).padStart(2, '0')}:${String(seg).padStart(2, '0')}`;
    }

    function iniciarCuentaRegresivaBloqueo() {
        const btnLogin = document.getElementById('btn-login-submit');
        const pillModal = document.querySelector('[data-toto-countdown]');
        const segsBtn = btnLogin ? parseInt(btnLogin.getAttribute('data-bloqueo-segundos') || '0', 10) : 0;
        const segsModal = pillModal ? parseInt(pillModal.getAttribute('data-toto-countdown') || '0', 10) : 0;
        let restantes = Math.max(segsBtn || 0, segsModal || 0);

        if (restantes <= 0) return;

        const btnLabel = btnLogin ? btnLogin.querySelector('.auth-btn-label') : null;
        const btnArrow = btnLogin ? btnLogin.querySelector('.auth-btn-arrow') : null;

        const aplicarEstadoBloqueo = (segs) => {
            const tiempo = formatearTiempoMMSS(segs);

            if (btnLogin) {
                if (segs > 0) {
                    btnLogin.disabled = true;
                    btnLogin.classList.add('is-locked');
                    btnLogin.setAttribute('data-bloqueo-segundos', String(segs));
                    if (btnLabel) {
                        btnLabel.textContent = `Bloqueado (${tiempo})`;
                    } else {
                        btnLogin.textContent = `Bloqueado (${tiempo})`;
                    }
                    if (btnArrow) btnArrow.style.display = 'none';
                } else {
                    btnLogin.disabled = false;
                    btnLogin.classList.remove('is-locked');
                    btnLogin.removeAttribute('data-bloqueo-segundos');
                    if (btnLabel) {
                        btnLabel.textContent = 'Ingresar';
                    } else {
                        btnLogin.textContent = 'Ingresar';
                    }
                    if (btnArrow) btnArrow.style.display = '';
                }
            }

            const pillActual = document.querySelector('[data-toto-countdown]');
            if (pillActual) {
                const timeEl = pillActual.querySelector('[data-toto-countdown-time]');
                const prefixEl = pillActual.querySelector('[data-toto-countdown-prefix]');
                if (segs > 0) {
                    if (timeEl) timeEl.textContent = tiempo;
                } else {
                    pillActual.classList.add('is-ready');
                    if (prefixEl) prefixEl.textContent = 'Ya puedes intentar iniciar sesión nuevamente.';
                    if (timeEl) timeEl.textContent = '';

                    const modalCard = pillActual.closest('.toto-error-modal');
                    if (modalCard) {
                        const msgEl = modalCard.querySelector('.toto-error-mensaje');
                        if (msgEl) msgEl.textContent = 'Ya puedes intentar iniciar sesión nuevamente.';
                        const btnCierre = modalCard.querySelector('.toto-modal-btn-primario');
                        if (btnCierre) btnCierre.textContent = 'Intentar de nuevo';
                    }
                }
            }
        };

        aplicarEstadoBloqueo(restantes);

        const finTimestamp = Date.now() + (restantes * 1000);
        const timerId = window.setInterval(() => {
            const diffSegs = Math.ceil((finTimestamp - Date.now()) / 1000);
            restantes = Math.max(0, diffSegs);
            aplicarEstadoBloqueo(restantes);
            if (restantes <= 0) {
                window.clearInterval(timerId);
            }
        }, 1000);
    }

    document.addEventListener('DOMContentLoaded', () => {
        document.querySelectorAll('[data-toto-modal]').forEach((overlay) => {
            enlazarModal(overlay);
        });
        iniciarCuentaRegresivaBloqueo();
    });

    /**
     * Renderiza un error animado de TOTO desde JS usando exclusivamente textContent.
     * @param {Object} opciones { tipo, titulo, mensaje, codigoBadge, codigoHttp, variante: 'modal'|'inline', contenedor, textoBoton }
     */
    window.mostrarTotoError = function (opciones = {}) {
        const tipo = normalizarTipo(opciones.tipo || 'validacion');
        const badgeTexto = (opciones.codigoBadge && String(opciones.codigoBadge).trim()) || BADGES_DEFECTO[tipo] || 'Aviso';
        let codigoHttp = opciones.codigoHttp ? String(opciones.codigoHttp) : '404';
        if (!opciones.codigoHttp && tipo === 'http') {
            const match = badgeTexto.match(/\b(\d{3})\b/);
            if (match) codigoHttp = match[1];
        }

        const tituloTexto = String(opciones.titulo || 'Ocurrió un inconveniente');
        const mensajeTexto = String(opciones.mensaje || 'Intenta nuevamente en unos momentos.');
        const variante = opciones.variante === 'inline' ? 'inline' : 'modal';

        const escena = document.createElement('div');
        escena.className = 'toto-error-escena';
        escena.appendChild(crearTotoSvg(tipo, codigoHttp));

        const badge = document.createElement('span');
        badge.className = 'toto-error-badge';
        badge.textContent = badgeTexto;

        const titulo = document.createElement(variante === 'inline' ? 'h3' : 'h2');
        titulo.className = 'toto-error-titulo';
        titulo.textContent = tituloTexto;

        const mensaje = document.createElement('p');
        mensaje.className = 'toto-error-mensaje';
        mensaje.textContent = mensajeTexto;

        if (variante === 'inline') {
            const target = typeof opciones.contenedor === 'string'
                ? document.querySelector(opciones.contenedor)
                : opciones.contenedor;
            if (!target) return null;

            const card = document.createElement('div');
            card.className = `toto-error-scope toto-error-inline tipo-${tipo}`;
            card.setAttribute('role', 'alert');
            card.setAttribute('aria-live', 'polite');
            card.appendChild(escena);
            card.appendChild(badge);
            card.appendChild(titulo);
            card.appendChild(mensaje);

            target.textContent = '';
            target.appendChild(card);
            return card;
        }

        // Variante modal: reemplazar cualquier modal previo
        document.querySelectorAll('[data-toto-modal]').forEach((m) => m.remove());
        ultimoElementoActivo = document.activeElement;

        const overlay = document.createElement('div');
        overlay.className = 'toto-modal-overlay';
        overlay.setAttribute('data-toto-modal', '');
        overlay.setAttribute('role', 'dialog');
        overlay.setAttribute('aria-modal', 'true');

        const card = document.createElement('div');
        card.className = `toto-error-scope toto-error-modal tipo-${tipo}`;

        const btnX = document.createElement('button');
        btnX.type = 'button';
        btnX.className = 'toto-modal-cerrar-x';
        btnX.setAttribute('data-toto-close', '');
        btnX.setAttribute('aria-label', 'Cerrar aviso');
        btnX.textContent = '\u00D7';

        const btnOk = document.createElement('button');
        btnOk.type = 'button';
        btnOk.className = 'toto-modal-btn-primario';
        btnOk.setAttribute('data-toto-close', '');
        btnOk.textContent = String(opciones.textoBoton || 'Entendido / Intentar de nuevo');

        card.appendChild(btnX);
        card.appendChild(escena);
        card.appendChild(badge);
        card.appendChild(titulo);
        card.appendChild(mensaje);
        card.appendChild(btnOk);
        overlay.appendChild(card);

        document.body.appendChild(overlay);
        enlazarModal(overlay);
        return overlay;
    };
})();
