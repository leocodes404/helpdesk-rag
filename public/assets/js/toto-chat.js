/**
 * HelpDesk RAG — Mini-Chat Guía Interactivo de TOTO (Vanilla ES6+)
 * - 100 % construcción DOM segura (createElement / textContent, cero innerHTML)
 * - Persistencia ligera por rol en sessionStorage
 * - Respeta CSRF, rutas portables y cambio de módulos interno del panel
 */
(function () {
    'use strict';

    const initTotoChat = () => {
        const widget = document.getElementById('toto-chat-widget');
        if (!widget || widget.dataset.totoInit === '1') return;
        widget.dataset.totoInit = '1';

        const chatUrl = widget.getAttribute('data-chat-url') || '';
        const csrfToken = widget.getAttribute('data-csrf-token')
            || document.querySelector('meta[name="csrf-token"]')?.getAttribute('content')
            || '';
        const vistaBase = widget.getAttribute('data-vista') || 'inicio';
        const rolKey = widget.getAttribute('data-rol-key') || 'invitado';
        const saludoInicial = widget.getAttribute('data-saludo')
            || '¡Hola! Soy TOTO, tu guía de HelpDesk RAG. Pregúntame cómo usar la plataforma o elige una consulta rápida.';

        const storageKey = `helpdesk_toto_chat_${rolKey}`;

        const btnFab = widget.querySelector('.toto-chat-fab');
        const win = document.getElementById('toto-chat-window');
        const btnClose = document.getElementById('btn-toto-chat-close');
        const btnClear = document.getElementById('btn-toto-chat-clear');
        const bodyEl = document.getElementById('toto-chat-body');
        const chipsWrap = document.getElementById('toto-chat-chips');
        const formEl = document.getElementById('toto-chat-form');
        const inputEl = document.getElementById('toto-chat-input');
        const sendBtn = document.getElementById('toto-chat-send');

        if (!btnFab || !win || !bodyEl || !formEl || !inputEl || !sendBtn) return;

        let cargando = false;
        let mensajes = [];

        const cargarHistorialStorage = () => {
            try {
                const raw = sessionStorage.getItem(storageKey);
                if (!raw) return [];
                const parsed = JSON.parse(raw);
                return Array.isArray(parsed) ? parsed.slice(-12) : [];
            } catch {
                return [];
            }
        };

        const guardarHistorialStorage = () => {
            try {
                sessionStorage.setItem(storageKey, JSON.stringify(mensajes.slice(-12)));
            } catch {
                // Ignorar si sessionStorage no está disponible
            }
        };

        // Limpiar historial temporal al cerrar sesión
        document.querySelectorAll('form[action*="logout"]').forEach((logoutForm) => {
            logoutForm.addEventListener('submit', () => {
                try {
                    Object.keys(sessionStorage).forEach((k) => {
                        if (k.startsWith('helpdesk_toto_chat_')) sessionStorage.removeItem(k);
                    });
                } catch {
                    // Ignorar
                }
            });
        });

        const obtenerVistaActual = () => {
            if (vistaBase !== 'panel') return vistaBase;
            const moduloActivo = Array.from(document.querySelectorAll('.vista-modulo'))
                .find((sec) => !sec.classList.contains('oculto'));
            return moduloActivo ? `panel:${moduloActivo.id}` : 'panel';
        };

        const scrollAbajo = () => {
            bodyEl.scrollTop = bodyEl.scrollHeight;
        };

        const crearBurbujaMensaje = (msg) => {
            const div = document.createElement('div');
            if (msg.tipo === 'error') {
                div.className = 'toto-msg toto-msg--error';
            } else {
                div.className = msg.emisor === 'usuario'
                    ? 'toto-msg toto-msg--usuario'
                    : 'toto-msg toto-msg--toto';
            }

            const textoEl = document.createElement('div');
            textoEl.textContent = msg.texto || '';
            div.appendChild(textoEl);

            if (Array.isArray(msg.fuentes) && msg.fuentes.length > 0) {
                const fuentesWrap = document.createElement('div');
                fuentesWrap.className = 'toto-msg-fuentes';
                msg.fuentes.forEach((cod) => {
                    const chip = document.createElement('span');
                    chip.className = 'toto-msg-fuente-chip';
                    chip.textContent = String(cod);
                    fuentesWrap.appendChild(chip);
                });
                div.appendChild(fuentesWrap);
            }

            if (msg.accion && msg.accion.url && msg.accion.texto) {
                const btnAccion = document.createElement('a');
                btnAccion.className = 'toto-msg-action';
                btnAccion.href = String(msg.accion.url);
                btnAccion.textContent = `${msg.accion.texto} →`;

                if (msg.accion.modulo && document.getElementById(msg.accion.modulo)) {
                    btnAccion.addEventListener('click', (e) => {
                        e.preventDefault();
                        const navTarget = document.querySelector(`.menu-navegacion a[href="#${msg.accion.modulo}"]`);
                        if (navTarget) {
                            navTarget.click();
                        } else {
                            window.location.hash = `#${msg.accion.modulo}`;
                        }
                        toggleVentana(false);
                    });
                }

                div.appendChild(btnAccion);
            }

            return div;
        };

        const renderConversacion = () => {
            bodyEl.textContent = '';

            // Saludo inicial siempre visible arriba
            bodyEl.appendChild(crearBurbujaMensaje({
                emisor: 'toto',
                texto: saludoInicial
            }));

            mensajes.forEach((m) => {
                bodyEl.appendChild(crearBurbujaMensaje(m));
            });

            scrollAbajo();
        };

        const crearIndicadorEscribiendo = () => {
            const div = document.createElement('div');
            div.className = 'toto-msg toto-msg--toto toto-typing';
            div.id = 'toto-typing-indicator';
            div.setAttribute('role', 'status');

            const spanTxt = document.createElement('span');
            spanTxt.textContent = 'TOTO está escribiendo';
            div.appendChild(spanTxt);

            const dots = document.createElement('span');
            dots.className = 'toto-typing-dots';
            dots.setAttribute('aria-hidden', 'true');
            for (let i = 0; i < 3; i++) {
                dots.appendChild(document.createElement('span'));
            }
            div.appendChild(dots);

            return div;
        };

        const setEstadoCargando = (activo) => {
            cargando = activo;
            inputEl.disabled = activo;
            sendBtn.disabled = activo;
            if (chipsWrap) {
                chipsWrap.querySelectorAll('.toto-chat-chip').forEach((c) => {
                    c.disabled = activo;
                });
            }
        };

        const enviarConsulta = async (textoRaw) => {
            const texto = (textoRaw || '').trim();
            if (!texto || cargando || !chatUrl) return;

            if (texto.length < 2) {
                bodyEl.appendChild(crearBurbujaMensaje({
                    tipo: 'error',
                    texto: 'Escribe al menos 2 caracteres para poder ayudarte.'
                }));
                scrollAbajo();
                return;
            }

            // Capturar historial previo válido (máx. 6 turnos usuario/toto sin errores)
            const historialEnvio = mensajes
                .filter((m) => m.tipo !== 'error' && (m.emisor === 'usuario' || m.emisor === 'toto'))
                .slice(-6)
                .map((m) => ({ emisor: m.emisor, texto: m.texto }));

            const msgUsuario = { emisor: 'usuario', texto };
            mensajes.push(msgUsuario);
            guardarHistorialStorage();
            bodyEl.appendChild(crearBurbujaMensaje(msgUsuario));

            inputEl.value = '';
            setEstadoCargando(true);

            const typingEl = crearIndicadorEscribiendo();
            bodyEl.appendChild(typingEl);
            scrollAbajo();

            try {
                const res = await fetch(chatUrl, {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'Accept': 'application/json',
                        'X-CSRF-TOKEN': csrfToken,
                        'X-Requested-With': 'XMLHttpRequest'
                    },
                    body: JSON.stringify({
                        mensaje: texto,
                        vista: obtenerVistaActual(),
                        historial: historialEnvio
                    })
                });

                const json = await res.json().catch(() => null);
                typingEl.remove();

                if (!res.ok || !json || !json.ok) {
                    const errMsg = (json && json.mensaje)
                        ? json.mensaje
                        : (res.status === 419
                            ? 'Tu sesión expiró. Recarga la página e intenta nuevamente.'
                            : `No pude obtener respuesta del servicio de IA (HTTP ${res.status}).`);

                    bodyEl.appendChild(crearBurbujaMensaje({
                        tipo: 'error',
                        texto: errMsg
                    }));
                    scrollAbajo();
                    return;
                }

                const msgToto = {
                    emisor: 'toto',
                    texto: json.respuesta || '',
                    fuentes: Array.isArray(json.fuentes_citadas) ? json.fuentes_citadas : [],
                    accion: json.accion || null
                };
                mensajes.push(msgToto);
                guardarHistorialStorage();
                bodyEl.appendChild(crearBurbujaMensaje(msgToto));
                scrollAbajo();
            } catch {
                typingEl.remove();
                bodyEl.appendChild(crearBurbujaMensaje({
                    tipo: 'error',
                    texto: 'Sin conexión con el servidor. Verifica tu red e intenta nuevamente.'
                }));
                scrollAbajo();
            } finally {
                setEstadoCargando(false);
                if (!win.classList.contains('oculto')) {
                    inputEl.focus({ preventScroll: true });
                }
            }
        };

        const toggleVentana = (abrir) => {
            const mostrar = typeof abrir === 'boolean' ? abrir : win.classList.contains('oculto');
            win.classList.toggle('oculto', !mostrar);
            btnFab.setAttribute('aria-expanded', mostrar ? 'true' : 'false');
            btnFab.classList.remove('is-highlighted');
            if (mostrar) {
                scrollAbajo();
                setTimeout(() => inputEl.focus({ preventScroll: true }), 60);
            }
        };

        btnFab.addEventListener('click', () => toggleVentana());

        if (btnClose) {
            btnClose.addEventListener('click', () => {
                toggleVentana(false);
                btnFab.focus({ preventScroll: true });
            });
        }

        if (btnClear) {
            btnClear.addEventListener('click', () => {
                mensajes = [];
                try {
                    sessionStorage.removeItem(storageKey);
                } catch {
                    // Ignorar
                }
                renderConversacion();
                inputEl.focus({ preventScroll: true });
            });
        }

        if (chipsWrap) {
            chipsWrap.addEventListener('click', (e) => {
                const chip = e.target.closest('.toto-chat-chip');
                if (!chip || cargando) return;
                const pregunta = chip.getAttribute('data-pregunta') || chip.textContent || '';
                enviarConsulta(pregunta);
            });
        }

        formEl.addEventListener('submit', (e) => {
            e.preventDefault();
            enviarConsulta(inputEl.value);
        });

        document.addEventListener('keydown', (e) => {
            if (e.key === 'Escape' && !win.classList.contains('oculto')) {
                toggleVentana(false);
                btnFab.focus({ preventScroll: true });
            }
        });

        mensajes = cargarHistorialStorage();
        renderConversacion();
    };

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', initTotoChat);
    } else {
        initTotoChat();
    }
})();
