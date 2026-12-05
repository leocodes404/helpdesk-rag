document.addEventListener("DOMContentLoaded", () => {
    const enlaces = document.querySelectorAll(".menu-navegacion a");
    const vistas = document.querySelectorAll(".vista-modulo");
    const barraLateral = document.getElementById("barra-lateral");
    const backdrop = document.getElementById("sidebar-backdrop");
    const btnMenuMovil = document.getElementById("btn-menu-movil");

    const supPasoLista = document.getElementById("supervisor-paso-lista");
    const supPasoAsignar = document.getElementById("supervisor-paso-asignar");
    const btnVolverBandeja = document.getElementById("btn-volver-bandeja");

    const tecPasoLista = document.getElementById("tecnico-paso-lista");
    const tecPasoDetalle = document.getElementById("tecnico-paso-detalle");
    const tecDetalleLectura = document.getElementById("tecnico-detalle-lectura");
    const tecFormWrap = document.getElementById("tecnico-form-resolucion-wrap");
    const btnVolverListaTickets = document.getElementById("btn-volver-lista-tickets");
    const btnVolverSoloDetalle = document.getElementById("btn-volver-solo-detalle");
    const btnIrModificarTicket = document.getElementById("btn-ir-modificar-ticket");
    const btnAbrirDetalleDemo = document.getElementById("btn-abrir-detalle-demo");
    const indPaso1 = document.getElementById("indicador-paso-1");
    const indPaso2 = document.getElementById("indicador-paso-2");
    const indPaso3 = document.getElementById("indicador-paso-3");

    const totoRagImg = document.getElementById("toto-rag-img");
    const totoRagAvatar = document.getElementById("toto-rag-avatar");
    const totoRagEstado = document.getElementById("toto-rag-estado");
    const TOTO_POSES = {
        normal: "assets/img/toto-asistente.png",
        curioso: "assets/img/robot-cuerpo-completo.png",
        feliz: "assets/img/toto-feliz.png",
        info: "assets/img/ayuda-bot.png"
    };

    const modalOperacion = document.getElementById("modal-operacion");
    const mensajeOperacion = document.getElementById("mensaje-operacion");

    const normalizarTexto = (valor) =>
        (valor || "")
            .toString()
            .toLowerCase()
            .normalize("NFD")
            .replace(/[\u0300-\u036f]/g, "")
            .trim();

    const clasificarEstado = (estadoRaw) => {
        const estado = normalizarTexto(estadoRaw);
        if (["registrado", "abierto", "pendiente"].includes(estado)) return "abierto";
        if (["en atencion", "en proceso", "asignado", "en espera de usuario"].includes(estado)) return "proceso";
        if (["resuelto", "cerrado"].includes(estado)) return "resuelto";
        return "otro";
    };

    const cerrarDrawerMovil = () => {
        if (barraLateral) barraLateral.classList.remove("abierta");
        if (backdrop) backdrop.classList.remove("visible");
    };

    const mostrarModalOperacion = (texto) => {
        if (mensajeOperacion && texto) {
            mensajeOperacion.textContent = texto;
        }
        if (modalOperacion && typeof modalOperacion.showModal === "function") {
            modalOperacion.showModal();
        }
    };

    const toggleSubVista = (mostrarId, ocultarId) => {
        const mostrarEl = document.getElementById(mostrarId);
        const ocultarEl = document.getElementById(ocultarId);
        if (mostrarEl) mostrarEl.classList.remove("oculto");
        if (ocultarEl) ocultarEl.classList.add("oculto");
    };

    const setPasoSupervisor = (paso) => {
        if (!supPasoLista || !supPasoAsignar) return;
        supPasoLista.classList.toggle("oculto", paso !== 1);
        supPasoAsignar.classList.toggle("oculto", paso !== 2);
    };

    const setPasoTecnico = (paso) => {
        if (!tecPasoLista || !tecPasoDetalle) return;
        tecPasoLista.classList.toggle("oculto", paso !== 1);
        tecPasoDetalle.classList.toggle("oculto", paso === 1);

        if (tecDetalleLectura && tecFormWrap) {
            tecDetalleLectura.classList.toggle("oculto", paso !== 2);
            tecFormWrap.classList.toggle("oculto", paso !== 3);
        }
        if (btnVolverSoloDetalle) {
            btnVolverSoloDetalle.classList.toggle("oculto", paso !== 3);
        }

        const actualizarIndicador = (el, num) => {
            if (!el) return;
            el.classList.toggle("activo", paso === num);
            el.classList.toggle("completado", paso > num);
        };
        actualizarIndicador(indPaso1, 1);
        actualizarIndicador(indPaso2, 2);
        actualizarIndicador(indPaso3, 3);
    };

    const setTotoRagState = (pose, mensaje) => {
        if (!totoRagImg || !totoRagEstado) return;
        const src = TOTO_POSES[pose] || TOTO_POSES.normal;
        if (totoRagImg.getAttribute("src") !== src) {
            totoRagImg.setAttribute("src", src);
        }
        totoRagEstado.textContent = mensaje;
        if (totoRagAvatar) {
            totoRagAvatar.classList.add("is-reacting");
            setTimeout(() => totoRagAvatar.classList.remove("is-reacting"), 280);
        }
    };

    const animarContadores = (contenedor) => {
        const cifras = contenedor.querySelectorAll(".cifra[data-count]");
        const reducir = window.matchMedia("(prefers-reduced-motion: reduce)").matches;

        cifras.forEach((el) => {
            const raw = el.getAttribute("data-count") || "0";
            const sufijo = el.getAttribute("data-suffix") || "";
            const target = parseFloat(raw);
            if (Number.isNaN(target)) return;

            const esDecimal = raw.includes(".");
            if (reducir || target === 0) {
                el.textContent = (esDecimal ? target.toFixed(1) : Math.round(target)) + sufijo;
                return;
            }

            const duracion = 650;
            const inicio = performance.now();

            const paso = (ahora) => {
                const progreso = Math.min((ahora - inicio) / duracion, 1);
                const ease = 1 - Math.pow(1 - progreso, 3);
                const actual = target * ease;
                el.textContent = (esDecimal ? actual.toFixed(1) : Math.round(actual)) + sufijo;
                if (progreso < 1) {
                    requestAnimationFrame(paso);
                } else {
                    el.textContent = (esDecimal ? target.toFixed(1) : Math.round(target)) + sufijo;
                }
            };

            requestAnimationFrame(paso);
        });
    };

    const mostrarVista = (id, filterEstado = null) => {
        const vista = document.getElementById(id);
        if (!vista) return;

        vistas.forEach((elemento) => {
            elemento.classList.toggle("oculto", elemento !== vista);
        });

        enlaces.forEach((enlace) => {
            enlace.classList.toggle("activo", enlace.getAttribute("href") === "#" + id);
        });

        if (filterEstado) {
            const chip = vista.querySelector(`.chip-filtro[data-estado="${filterEstado}"]`);
            if (chip) chip.click();
        }

        if (id === "modulo-tecnico") setPasoTecnico(1);
        if (id === "modulo-supervisor") setPasoSupervisor(1);
        if (id === "modulo-conocimiento") toggleSubVista("conocimiento-paso-lista", "conocimiento-paso-form");
        if (id === "modulo-usuarios") toggleSubVista("usuarios-paso-lista", "usuarios-paso-form");

        if (typeof hideIdleHints === "function") {
            hideIdleHints(false);
            scheduleIdleHint(true);
        }

        animarContadores(vista);
        cerrarDrawerMovil();
    };

    const cargarTicketEnDetalle = (fila) => {
        const id = fila.getAttribute("data-ticket-id");
        const codigo = fila.getAttribute("data-ticket-codigo");
        const solicitante = fila.getAttribute("data-ticket-solicitante");
        const servicio = fila.getAttribute("data-ticket-servicio");
        const descripcion = fila.getAttribute("data-ticket-descripcion");
        const diagnosticoPrevio = fila.getAttribute("data-ticket-diagnostico") || "";
        const solucionPrevia = fila.getAttribute("data-ticket-solucion") || "";
        const estadoId = fila.getAttribute("data-ticket-estado-id") || "";
        const evidenciasRaw = fila.getAttribute("data-ticket-evidencias") || "[]";

        if (!id) return;

        const tckNum = document.getElementById("tck-numero");
        const tckNumForm = document.getElementById("tck-numero-form");
        const tckSol = document.getElementById("tck-solicitante");
        const tckSrv = document.getElementById("tck-servicio");
        const tckDesc = document.getElementById("tck-descripcion");
        const inputId = document.getElementById("input-ticket-id");
        const inputDiag = document.getElementById("diagnostico");
        const inputSol = document.getElementById("solucion");
        const selectEstado = document.getElementById("nuevo_estado");
        const evidenciasWrap = document.getElementById("tck-evidencias-wrap");

        if (tckNum && codigo) tckNum.textContent = codigo;
        if (tckNumForm && codigo) tckNumForm.textContent = codigo;
        if (tckSol && solicitante) tckSol.textContent = solicitante;
        if (tckSrv && servicio) tckSrv.textContent = servicio;
        if (tckDesc) tckDesc.textContent = descripcion || "Sin descripción adicional registrada.";
        if (inputId) inputId.value = id;
        const ragTicketInput = document.getElementById("rag-ticket-id");
        if (ragTicketInput) ragTicketInput.value = id;

        if (typeof resetearPanelRag === "function") {
            resetearPanelRag(codigo || `#${id}`);
        }

        if (inputDiag) inputDiag.value = diagnosticoPrevio;
        if (inputSol) inputSol.value = solucionPrevia;
        if (selectEstado && estadoId) {
            const opcionExiste = Array.from(selectEstado.options).some((opt) => opt.value === estadoId);
            if (opcionExiste) selectEstado.value = estadoId;
        }

        if (evidenciasWrap) {
            evidenciasWrap.textContent = "";
            let evidencias = [];
            try {
                const parsed = JSON.parse(evidenciasRaw);
                if (Array.isArray(parsed)) evidencias = parsed;
            } catch {
                evidencias = [];
            }

            if (evidencias.length === 0) {
                evidenciasWrap.textContent = "Sin evidencias adjuntas.";
            } else {
                evidencias.forEach((ev, idx) => {
                    if (idx > 0) {
                        evidenciasWrap.appendChild(document.createTextNode(" · "));
                    }
                    const link = document.createElement("a");
                    link.href = `index.php?ruta=ver-evidencia&id=${encodeURIComponent(String(ev.id || ""))}`;
                    link.target = "_blank";
                    link.rel = "noopener noreferrer";
                    const pesoTxt = ev.peso_kb ? ` (${ev.peso_kb} KB)` : "";
                    link.textContent = `${ev.ruta_archivo || "Evidencia"}${pesoTxt}`;
                    evidenciasWrap.appendChild(link);
                });
            }
        }

        document.querySelectorAll(".fila-ticket-seleccionable").forEach((r) => r.classList.remove("seleccionada"));
        fila.classList.add("seleccionada");

        setPasoTecnico(2);

        setTotoRagState("curioso", `Analizando ticket ${codigo || "#" + id}...`);
        setTimeout(() => {
            setTotoRagState("normal", `Listo para asistirte con ${codigo || "este ticket"}.`);
        }, 700);
    };

    // Saludo dinámico según la hora local
    const saludoEl = document.getElementById("saludo-dinamico");
    if (saludoEl) {
        const hora = new Date().getHours();
        saludoEl.textContent = hora < 12 ? "Buenos días" : hora < 19 ? "Buenas tardes" : "Buenas noches";
    }

    if (btnMenuMovil && barraLateral && backdrop) {
        btnMenuMovil.addEventListener("click", () => {
            const abierto = barraLateral.classList.toggle("abierta");
            backdrop.classList.toggle("visible", abierto);
        });
        backdrop.addEventListener("click", cerrarDrawerMovil);
    }

    // Asistente flotante TOTO (clic para abrir + arrastrable por toda la pantalla)
    const totoWidget = document.getElementById("toto-panel-widget");
    const btnTotoFab = document.getElementById("btn-toto-fab");
    const totoPopover = document.getElementById("toto-panel-popover");
    const btnCerrarToto = document.getElementById("btn-cerrar-toto");
    const btnTotoIr = document.getElementById("btn-toto-ir");
    const totoIdleBubble = document.getElementById("toto-idle-bubble");
    const totoIdleBubbleText = document.getElementById("toto-idle-bubble-text");
    const btnCerrarTotoIdle = document.getElementById("btn-cerrar-toto-idle");

    const totoCatSvg = document.getElementById("toto-catalogo-svg");
    const totoCatBubble = document.getElementById("toto-catalogo-bubble");
    const totoCatBubbleText = document.getElementById("toto-catalogo-bubble-text");
    const btnCerrarTotoCatBubble = document.getElementById("btn-cerrar-toto-cat-bubble");
    let totoCatTimer = null;

    function setTotoCatalogoEstado(estado) {
        if (!totoCatSvg) return;
        totoCatSvg.classList.remove("robot-estado-bienvenida", "robot-estado-escucha", "robot-estado-transicion", "exito");
        if (estado) totoCatSvg.classList.add(estado);
    }

    let totoJustDragged = false;
    let cardJustDragged = false;

    const toggleTotoPopover = (abrir) => {
        if (!totoPopover || !btnTotoFab) return;
        const mostrar = typeof abrir === "boolean" ? abrir : totoPopover.classList.contains("oculto");
        totoPopover.classList.toggle("oculto", !mostrar);
        btnTotoFab.setAttribute("aria-expanded", mostrar ? "true" : "false");
        if (mostrar) hideIdleHints(false);
    };

    if (btnTotoFab && totoPopover) {
        btnTotoFab.addEventListener("click", () => {
            if (totoJustDragged) {
                totoJustDragged = false;
                return;
            }
            toggleTotoPopover();
        });
        if (btnCerrarToto) btnCerrarToto.addEventListener("click", () => toggleTotoPopover(false));
        if (btnTotoIr) btnTotoIr.addEventListener("click", () => toggleTotoPopover(false));
    }

    // Arrastrar libremente al TOTO flotante por la pantalla
    if (totoWidget && btnTotoFab) {
        const TOTO_POS_KEY = "helpdesk-toto-pos";
        const aplicarPosicionToto = (left, top) => {
            const rect = totoWidget.getBoundingClientRect();
            const w = rect.width || 70;
            const h = rect.height || 70;
            const maxLeft = Math.max(12, window.innerWidth - w - 12);
            const maxTop = Math.max(12, window.innerHeight - h - 12);
            const clampedLeft = Math.min(Math.max(12, left), maxLeft);
            const clampedTop = Math.min(Math.max(12, top), maxTop);

            totoWidget.style.left = `${clampedLeft}px`;
            totoWidget.style.top = `${clampedTop}px`;
            totoWidget.style.right = "auto";
            totoWidget.style.bottom = "auto";
            totoWidget.classList.toggle("align-left", clampedLeft < window.innerWidth / 2);
            return { left: clampedLeft, top: clampedTop };
        };

        try {
            const guardada = JSON.parse(localStorage.getItem(TOTO_POS_KEY) || "null");
            if (guardada && typeof guardada.left === "number" && typeof guardada.top === "number") {
                aplicarPosicionToto(guardada.left, guardada.top);
            }
        } catch {
            // Ignorar almacenamiento inválido
        }

        let dragInicioX = 0;
        let dragInicioY = 0;
        let widgetInicioLeft = 0;
        let widgetInicioTop = 0;
        let arrastrandoToto = false;
        let movioToto = false;

        btnTotoFab.addEventListener("pointerdown", (e) => {
            if (e.button !== 0 && e.pointerType === "mouse") return;
            const rect = totoWidget.getBoundingClientRect();
            dragInicioX = e.clientX;
            dragInicioY = e.clientY;
            widgetInicioLeft = rect.left;
            widgetInicioTop = rect.top;
            arrastrandoToto = true;
            movioToto = false;
            btnTotoFab.setPointerCapture(e.pointerId);
        });

        btnTotoFab.addEventListener("pointermove", (e) => {
            if (!arrastrandoToto) return;
            const dx = e.clientX - dragInicioX;
            const dy = e.clientY - dragInicioY;
            if (!movioToto && Math.hypot(dx, dy) > 6) {
                movioToto = true;
                totoWidget.classList.add("is-moving");
            }
            if (movioToto) {
                aplicarPosicionToto(widgetInicioLeft + dx, widgetInicioTop + dy);
            }
        });

        const finalizarDragToto = (e) => {
            if (!arrastrandoToto) return;
            arrastrandoToto = false;
            totoWidget.classList.remove("is-moving");
            if (btnTotoFab.hasPointerCapture(e.pointerId)) {
                btnTotoFab.releasePointerCapture(e.pointerId);
            }
            if (movioToto) {
                totoJustDragged = true;
                const rect = totoWidget.getBoundingClientRect();
                try {
                    localStorage.setItem(TOTO_POS_KEY, JSON.stringify({ left: rect.left, top: rect.top }));
                } catch {
                    // Sin persistencia si storage está bloqueado
                }
            }
        };

        btnTotoFab.addEventListener("pointerup", finalizarDragToto);
        btnTotoFab.addEventListener("pointercancel", finalizarDragToto);

        window.addEventListener("resize", () => {
            if (totoWidget.style.left) {
                const rect = totoWidget.getBoundingClientRect();
                aplicarPosicionToto(rect.left, rect.top);
            }
        });
    }

    // Indicaciones por inactividad de TOTO (si pasa tiempo sin llenar o sin actividad)
    let idleHintTimer = null;
    let idleHintDismissed = false;

    function getMensajeContextualToto() {
        const vistaActiva = Array.from(vistas).find((v) => !v.classList.contains("oculto"));
        if (!vistaActiva) return null;
        const id = vistaActiva.id;

        if (id === "modulo-principal") {
            return "Tip: haz clic en cualquier cuadro para ver sus tickets, o arrástralos para acomodarlos a tu gusto.";
        }
        if (id === "modulo-supervisor") {
            const enAsignar = supPasoAsignar && !supPasoAsignar.classList.contains("oculto");
            return enAsignar
                ? "¿Sin completar la asignación? Elige un técnico y la prioridad para confirmar."
                : "Selecciona un ticket de la bandeja y pulsa 'Asignar →' para continuar.";
        }
        if (id === "modulo-tecnico") {
            if (tecFormWrap && !tecFormWrap.classList.contains("oculto")) {
                return "¿Falta llenar la solución? Escribe el diagnóstico o pulsa 'Usar esta solución' en TOTO.";
            }
            if (tecPasoDetalle && !tecPasoDetalle.classList.contains("oculto")) {
                return "Consulta a TOTO para obtener una propuesta o pulsa 'Modificar / Registrar Solución'.";
            }
            return "Elige un ticket de la lista para ver su detalle y trabajar con TOTO.";
        }
        if (id === "modulo-conocimiento") {
            const formVisible = !document.getElementById("conocimiento-paso-form")?.classList.contains("oculto");
            return formVisible
                ? "¿Aún sin llenar? Completa título, categoría y contenido para indexarlo en el RAG."
                : "Pulsa '+ Registrar Documento' para añadir un nuevo manual o guía.";
        }
        if (id === "modulo-usuarios") {
            const formVisible = !document.getElementById("usuarios-paso-form")?.classList.contains("oculto");
            return formVisible
                ? "Completa nombre, correo, contraseña y rol para registrar la nueva cuenta."
                : "Administra usuarios activos o pulsa '+ Nuevo Usuario' para crear uno.";
        }
        if (id === "modulo-catalogos") {
            return "¿Aún sin llenar? Escribe el nombre en el cuadro del formulario y presiona Agregar.";
        }
        return null;
    }

    function hideIdleHints(userDismissed = false) {
        if (userDismissed) idleHintDismissed = true;
        if (totoIdleBubble) {
            totoIdleBubble.classList.remove("is-visible");
            totoIdleBubble.classList.add("oculto-colapsado");
            totoIdleBubble.setAttribute("aria-hidden", "true");
        }
        if (totoCatBubble) {
            totoCatBubble.classList.remove("is-visible");
            totoCatBubble.classList.add("oculto-colapsado");
            totoCatBubble.setAttribute("aria-hidden", "true");
        }
        if (btnTotoFab) btnTotoFab.classList.remove("is-highlighted");
    }

    function showIdleHints() {
        if (idleHintDismissed) return;
        if (totoPopover && !totoPopover.classList.contains("oculto")) return;

        const msg = getMensajeContextualToto();
        if (!msg) return;

        const enCatalogos = !document.getElementById("modulo-catalogos")?.classList.contains("oculto");
        if (enCatalogos && totoCatBubble && totoCatBubbleText) {
            totoCatBubbleText.textContent = msg;
            totoCatBubble.classList.remove("oculto-colapsado");
            requestAnimationFrame(() => totoCatBubble.classList.add("is-visible"));
            totoCatBubble.setAttribute("aria-hidden", "false");
            setTotoCatalogoEstado("robot-estado-escucha");
            return;
        }

        if (totoIdleBubble && totoIdleBubbleText) {
            totoIdleBubbleText.textContent = msg;
            totoIdleBubble.classList.remove("oculto-colapsado");
            requestAnimationFrame(() => totoIdleBubble.classList.add("is-visible"));
            totoIdleBubble.setAttribute("aria-hidden", "false");
            if (btnTotoFab) btnTotoFab.classList.add("is-highlighted");
        }
    }

    function scheduleIdleHint(resetDismissed = false) {
        if (resetDismissed) idleHintDismissed = false;
        if (idleHintTimer) clearTimeout(idleHintTimer);
        if (idleHintDismissed) return;
        idleHintTimer = setTimeout(showIdleHints, 5500);
    }

    if (btnCerrarTotoIdle) btnCerrarTotoIdle.addEventListener("click", () => hideIdleHints(true));
    if (btnCerrarTotoCatBubble) btnCerrarTotoCatBubble.addEventListener("click", () => hideIdleHints(true));

    document.addEventListener("input", (evento) => {
        hideIdleHints(false);
        scheduleIdleHint(false);
        if (evento.target && evento.target.closest("#modulo-catalogos")) {
            setTotoCatalogoEstado("robot-estado-escucha");
            if (totoCatTimer) clearTimeout(totoCatTimer);
            totoCatTimer = setTimeout(() => setTotoCatalogoEstado("robot-estado-bienvenida"), 2200);
        }
    });
    document.addEventListener("change", () => {
        hideIdleHints(false);
        scheduleIdleHint(false);
    });

    // Delegación global de clics para botones y navegación
    document.addEventListener("click", (evento) => {
        const navLink = evento.target.closest(".menu-navegacion a");
        if (navLink) {
            evento.preventDefault();
            const id = navLink.getAttribute("href").slice(1);
            mostrarVista(id);
            window.history.replaceState(null, "", "#" + id);
            return;
        }

        const gotoTrigger = evento.target.closest("[data-goto-module]");
        if (gotoTrigger) {
            if (cardJustDragged) {
                cardJustDragged = false;
                return;
            }
            const id = gotoTrigger.getAttribute("data-goto-module");
            if (id && document.getElementById(id)) {
                evento.preventDefault();
                const filtro = gotoTrigger.getAttribute("data-filter-estado");
                mostrarVista(id, filtro);
                window.history.replaceState(null, "", "#" + id);
                return;
            }
        }

        const btnAlerta = evento.target.closest(".panel-alerta-cerrar");
        if (btnAlerta) {
            const alerta = btnAlerta.closest(".panel-alerta");
            if (alerta) alerta.remove();
            return;
        }

        const btnAsignar = evento.target.closest(".btn-abrir-asignacion[data-ticket-id]");
        if (btnAsignar) {
            const id = btnAsignar.getAttribute("data-ticket-id") || "";
            const codigo = btnAsignar.getAttribute("data-ticket-codigo") || "";
            const solicitante = btnAsignar.getAttribute("data-ticket-solicitante") || "-";
            const servicio = btnAsignar.getAttribute("data-ticket-servicio") || "-";
            const prioridadId = btnAsignar.getAttribute("data-ticket-prioridad-id") || "";

            const supCodigo = document.getElementById("sup-tck-codigo");
            const supSol = document.getElementById("sup-tck-solicitante");
            const supSrv = document.getElementById("sup-tck-servicio");
            const supInput = document.getElementById("sup-input-ticket-id");
            const supPrio = document.getElementById("sup-id-prioridad");

            if (supCodigo) supCodigo.textContent = codigo;
            if (supSol) supSol.textContent = solicitante;
            if (supSrv) supSrv.textContent = servicio;
            if (supInput) supInput.value = id;
            if (supPrio && prioridadId) {
                const existe = Array.from(supPrio.options).some((opt) => opt.value === prioridadId);
                if (existe) supPrio.value = prioridadId;
            }

            setPasoSupervisor(2);
            return;
        }

        const filaTicket = evento.target.closest(".fila-ticket-seleccionable");
        if (filaTicket) {
            cargarTicketEnDetalle(filaTicket);
            return;
        }

        const catTab = evento.target.closest("[data-catalogo-target]");
        if (catTab) {
            const targetId = catTab.getAttribute("data-catalogo-target");
            document.querySelectorAll("[data-catalogo-target]").forEach((t) => t.classList.remove("activo"));
            catTab.classList.add("activo");
            document.querySelectorAll(".catalogo-panel-centrado .caja-catalogo").forEach((panel) => {
                panel.classList.toggle("oculto", panel.id !== targetId);
            });

            const totoCatTxt = document.getElementById("toto-catalogo-texto");
            const mensajesCatalogo = {
                "cat-servicio": "Agrega nuevos servicios TI para organizar los tickets desde el primer paso.",
                "cat-categoria": "Define categorías claras para que el asistente RAG clasifique mejor.",
                "cat-prioridad": "Configura los niveles de prioridad y su tiempo máximo de respuesta (SLA).",
                "cat-estado": "Administra los estados del ciclo de vida de cada ticket."
            };
            if (mensajesCatalogo[targetId] && totoCatTxt) {
                totoCatTxt.textContent = mensajesCatalogo[targetId];
            }
            setTotoCatalogoEstado("robot-estado-transicion");
            if (totoCatTimer) clearTimeout(totoCatTimer);
            totoCatTimer = setTimeout(() => setTotoCatalogoEstado("robot-estado-bienvenida"), 650);
            return;
        }

        const btnVerDoc = evento.target.closest(".btn-ver-conocimiento");
        if (btnVerDoc) {
            const modalKb = document.getElementById("modal-ver-conocimiento");
            const kbTitulo = document.getElementById("kb-modal-titulo");
            const kbMeta = document.getElementById("kb-modal-meta");
            const kbContenido = document.getElementById("kb-modal-contenido");
            const kbKeywords = document.getElementById("kb-modal-keywords");

            if (kbTitulo) kbTitulo.textContent = btnVerDoc.getAttribute("data-doc-titulo") || "Artículo de conocimiento";
            if (kbMeta) {
                const tipo = btnVerDoc.getAttribute("data-doc-tipo") || "";
                const cat = btnVerDoc.getAttribute("data-doc-categoria") || "";
                const creador = btnVerDoc.getAttribute("data-doc-creador") || "";
                const fecha = btnVerDoc.getAttribute("data-doc-fecha") || "";
                kbMeta.textContent = `${tipo} · ${cat} · Autor: ${creador} · Actualizado: ${fecha}`;
            }
            if (kbContenido) kbContenido.textContent = btnVerDoc.getAttribute("data-doc-contenido") || "";
            if (kbKeywords) {
                const kw = (btnVerDoc.getAttribute("data-doc-keywords") || "").trim();
                kbKeywords.textContent = kw ? `Palabras clave: ${kw}` : "";
            }
            if (modalKb && typeof modalKb.showModal === "function") {
                modalKb.showModal();
            }
            return;
        }

        const btnEditarDoc = evento.target.closest(".btn-editar-conocimiento");
        if (btnEditarDoc) {
            const formKb = document.getElementById("form-conocimiento");
            const idInput = document.getElementById("id_articulo_doc");
            const tituloForm = document.getElementById("titulo-form-conocimiento");
            const btnSubmitKb = document.getElementById("btn-submit-conocimiento");
            const tituloInput = document.getElementById("titulo_doc");
            const tipoSelect = document.getElementById("tipo_doc");
            const catSelect = document.getElementById("cat_doc");
            const kwInput = document.getElementById("palabras_clave_doc");
            const contenidoInput = document.getElementById("contenido_doc");

            if (formKb) formKb.action = "index.php?ruta=editar-conocimiento";
            if (idInput) idInput.value = btnEditarDoc.getAttribute("data-doc-id") || "";
            if (tituloForm) tituloForm.textContent = "Editar Artículo de la Base de Conocimiento";
            if (btnSubmitKb) btnSubmitKb.textContent = "Actualizar Artículo";
            if (tituloInput) tituloInput.value = btnEditarDoc.getAttribute("data-doc-titulo") || "";
            if (tipoSelect) tipoSelect.value = btnEditarDoc.getAttribute("data-doc-tipo-cod") || "procedimiento";
            if (catSelect) catSelect.value = btnEditarDoc.getAttribute("data-doc-categoria-id") || "";
            if (kwInput) kwInput.value = btnEditarDoc.getAttribute("data-doc-keywords") || "";
            if (contenidoInput) contenidoInput.value = btnEditarDoc.getAttribute("data-doc-contenido") || "";

            toggleSubVista("conocimiento-paso-form", "conocimiento-paso-lista");
            if (tituloInput) tituloInput.focus();
            return;
        }
    });

    // Accesibilidad por teclado en tarjetas interactivas
    document.querySelectorAll('[data-goto-module][role="button"]').forEach((el) => {
        el.addEventListener("keydown", (evento) => {
            if (evento.key === "Enter" || evento.key === " ") {
                evento.preventDefault();
                el.click();
            }
        });
    });

    // Filtros dinámicos en vivo para tablas con barra de filtros
    document.querySelectorAll("[data-tabla-filtro]").forEach((barra) => {
        const tbodyId = barra.getAttribute("data-tabla-filtro");
        const tbody = document.getElementById(tbodyId);
        if (!tbody) return;

        const chips = barra.querySelectorAll(".chip-filtro");
        const input = barra.querySelector(".input-filtro-tabla");
        const contador = barra.querySelector(".contador-filas");
        let estadoActivo = "todos";

        const filtrar = () => {
            const texto = normalizarTexto(input ? input.value : "");
            const filas = Array.from(tbody.querySelectorAll("tr[data-ticket-row]"));
            let visibles = 0;

            filas.forEach((fila) => {
                const estadoFila = clasificarEstado(fila.getAttribute("data-estado") || "");
                const contenido = normalizarTexto(fila.textContent);
                const coincideEstado = estadoActivo === "todos" || estadoFila === estadoActivo;
                const coincideTexto = texto === "" || contenido.includes(texto);
                const mostrar = coincideEstado && coincideTexto;

                fila.classList.toggle("oculto", !mostrar);
                if (mostrar) visibles++;
            });

            if (contador) {
                contador.textContent = `${visibles} de ${filas.length}`;
            }
        };

        chips.forEach((chip) => {
            chip.addEventListener("click", () => {
                chips.forEach((c) => c.classList.remove("activo"));
                chip.classList.add("activo");
                estadoActivo = chip.getAttribute("data-estado") || "todos";
                filtrar();
            });
        });

        if (input) input.addEventListener("input", filtrar);
        filtrar();
    });

    // Botones de navegación entre pasos
    if (btnVolverBandeja) btnVolverBandeja.addEventListener("click", () => setPasoSupervisor(1));
    if (btnAbrirDetalleDemo) btnAbrirDetalleDemo.addEventListener("click", () => setPasoTecnico(2));
    if (btnVolverListaTickets) btnVolverListaTickets.addEventListener("click", () => setPasoTecnico(1));
    if (btnIrModificarTicket) btnIrModificarTicket.addEventListener("click", () => setPasoTecnico(3));
    if (btnVolverSoloDetalle) btnVolverSoloDetalle.addEventListener("click", () => setPasoTecnico(2));

    const btnNuevoDoc = document.getElementById("btn-nuevo-documento");
    const btnVolverDocs = document.getElementById("btn-volver-documentos");
    if (btnNuevoDoc) {
        btnNuevoDoc.addEventListener("click", () => {
            const formKb = document.getElementById("form-conocimiento");
            const idInput = document.getElementById("id_articulo_doc");
            const tituloForm = document.getElementById("titulo-form-conocimiento");
            const btnSubmitKb = document.getElementById("btn-submit-conocimiento");

            if (formKb) {
                formKb.reset();
                formKb.action = "index.php?ruta=crear-conocimiento";
            }
            if (idInput) idInput.value = "";
            if (tituloForm) tituloForm.textContent = "Registrar Artículo en Base de Conocimiento";
            if (btnSubmitKb) btnSubmitKb.textContent = "Guardar en Base de Conocimiento";

            toggleSubVista("conocimiento-paso-form", "conocimiento-paso-lista");
            const tituloInput = document.getElementById("titulo_doc");
            if (tituloInput) tituloInput.focus();
        });
    }
    if (btnVolverDocs) btnVolverDocs.addEventListener("click", () => toggleSubVista("conocimiento-paso-lista", "conocimiento-paso-form"));

    const btnNuevoUsu = document.getElementById("btn-nuevo-usuario");
    const btnVolverUsu = document.getElementById("btn-volver-usuarios");
    if (btnNuevoUsu) btnNuevoUsu.addEventListener("click", () => toggleSubVista("usuarios-paso-form", "usuarios-paso-lista"));
    if (btnVolverUsu) btnVolverUsu.addEventListener("click", () => toggleSubVista("usuarios-paso-lista", "usuarios-paso-form"));

    // Buscador rápido en cabecera
    const formBuscador = document.getElementById("form-buscador-rapido");
    const inputBuscador = document.getElementById("input-buscador-rapido");
    const modalBusqueda = document.getElementById("modal-busqueda");
    const listaResultados = document.getElementById("resultados-busqueda-lista");
    const mensajeBusqueda = document.getElementById("mensaje-busqueda");

    if (formBuscador && inputBuscador && modalBusqueda) {
        formBuscador.addEventListener("submit", (evento) => {
            evento.preventDefault();
            const termino = normalizarTexto(inputBuscador.value);
            const tickets = Array.isArray(window.HELPDESK_TICKETS) ? window.HELPDESK_TICKETS : [];

            if (listaResultados) listaResultados.textContent = "";

            if (!termino) {
                if (mensajeBusqueda) {
                    mensajeBusqueda.textContent = "Escribe un código (ej. TCK-0001), servicio, asunto o correo para buscar entre tus tickets.";
                }
                modalBusqueda.showModal();
                return;
            }

            const coincidencias = tickets.filter((t) => {
                const texto = normalizarTexto(`${t.codigo_ticket} ${t.titulo} ${t.servicio} ${t.estado} ${t.email_solicitante || ""}`);
                return texto.includes(termino);
            });

            if (coincidencias.length === 0) {
                if (mensajeBusqueda) {
                    mensajeBusqueda.textContent = `No se encontraron tickets que coincidan con "${inputBuscador.value.trim()}". También puedes consultar en Seguimiento Público.`;
                }
            } else {
                if (mensajeBusqueda) {
                    mensajeBusqueda.textContent = `Se encontraron ${coincidencias.length} coincidencia(s):`;
                }
                if (listaResultados) {
                    const destinoModulo = document.body.dataset.moduloTickets || "";
                    coincidencias.slice(0, 6).forEach((t) => {
                        const item = document.createElement("button");
                        item.type = "button";
                        item.className = "item-reciente";
                        item.style.width = "100%";
                        item.style.textAlign = "left";

                        const infoWrap = document.createElement("div");
                        infoWrap.className = "item-reciente-info";

                        const spanCodigo = document.createElement("span");
                        spanCodigo.className = "item-reciente-codigo";
                        spanCodigo.textContent = t.codigo_ticket || "Ticket";

                        const spanTitulo = document.createElement("span");
                        spanTitulo.className = "item-reciente-titulo";
                        spanTitulo.textContent = t.titulo || t.servicio || "Incidencia";

                        const spanSub = document.createElement("span");
                        spanSub.className = "item-reciente-sub";
                        spanSub.textContent = `${t.servicio || ""} · ${t.estado || ""}`;

                        infoWrap.appendChild(spanCodigo);
                        infoWrap.appendChild(spanTitulo);
                        infoWrap.appendChild(spanSub);
                        item.appendChild(infoWrap);

                        item.addEventListener("click", () => {
                            modalBusqueda.close();
                            if (destinoModulo) {
                                mostrarVista(destinoModulo);
                                const inputTabla = document.querySelector(`#${destinoModulo} .input-filtro-tabla`);
                                if (inputTabla) {
                                    inputTabla.value = t.codigo_ticket || "";
                                    inputTabla.dispatchEvent(new Event("input"));
                                }
                            }
                        });
                        listaResultados.appendChild(item);
                    });
                }
            }

            modalBusqueda.showModal();
        });
    }

    // Asistente TOTO (RAG Real vía Gemini API + Veredicto Humano en EvaluacionesIA)
    const formRag = document.getElementById("form-rag");
    const btnPedirAyuda = document.getElementById("btn-pedir-ayuda");
    const ragFeedback = document.getElementById("rag-feedback");
    const ragMetaInfo = document.getElementById("rag-meta-info");
    const iaCatEl = document.getElementById("ia-categoria");
    const iaPrioEl = document.getElementById("ia-prioridad");
    const iaCausaEl = document.getElementById("ia-causa");
    const iaFuentesEl = document.getElementById("ia-fuentes");
    const iaPropuestaEl = document.getElementById("ia-propuesta-texto");
    const btnIaAceptar = document.getElementById("btn-ia-aceptar");
    const btnIaModificar = document.getElementById("btn-ia-modificar");
    const btnIaDescartar = document.getElementById("btn-ia-descartar");
    const inputEvaluacionId = document.getElementById("input-evaluacion-id");
    const selectDecisionIa = document.getElementById("evaluacion_ia");
    const textareaSolucion = document.getElementById("solucion");

    let estadoRagActual = {
        evaluacionId: 0,
        ticketId: 0,
        textoPasosPlano: ""
    };

    const obtenerCsrfToken = () => {
        const meta = document.querySelector('meta[name="csrf-token"]');
        if (meta && meta.getAttribute("content")) return meta.getAttribute("content");
        const input = formRag ? formRag.querySelector('input[name="csrf_token"]') : null;
        return input ? input.value : "";
    };

    const mostrarFeedbackRag = (mensaje, esError = false) => {
        if (!ragFeedback) return;
        ragFeedback.textContent = "";
        if (!mensaje) {
            ragFeedback.classList.add("oculto");
            ragFeedback.classList.remove("panel-alerta-error", "panel-alerta-exito");
            return;
        }
        ragFeedback.classList.remove("oculto", "panel-alerta-error", "panel-alerta-exito");
        ragFeedback.classList.add(esError ? "panel-alerta-error" : "panel-alerta-exito");
        const span = document.createElement("span");
        span.textContent = mensaje;
        ragFeedback.appendChild(span);
    };

    const toggleBotonesVeredicto = (habilitar) => {
        [btnIaAceptar, btnIaModificar, btnIaDescartar].forEach((b) => {
            if (b) b.disabled = !habilitar;
        });
    };

    function resetearPanelRag(etiquetaTicket = "") {
        estadoRagActual = { evaluacionId: 0, ticketId: 0, textoPasosPlano: "" };
        if (inputEvaluacionId) inputEvaluacionId.value = "";
        if (selectDecisionIa) selectDecisionIa.value = "sin_usar";
        if (ragMetaInfo) ragMetaInfo.textContent = "Modelo: — · Modo: — · Latencia: —";
        if (iaCatEl) iaCatEl.textContent = "Pendiente de consulta";
        if (iaPrioEl) iaPrioEl.textContent = "Pendiente de consulta";
        if (iaCausaEl) iaCausaEl.textContent = etiquetaTicket
            ? `Pulsa "Consultar Asistente RAG" para analizar ${etiquetaTicket} con Gemini.`
            : 'Pulsa "Consultar Asistente RAG" para analizar el ticket con Gemini.';

        if (iaFuentesEl) {
            iaFuentesEl.textContent = "";
            const li = document.createElement("li");
            li.textContent = "Sin fuentes consultadas todavía.";
            iaFuentesEl.appendChild(li);
        }
        if (iaPropuestaEl) {
            iaPropuestaEl.textContent = "Aún no se ha generado una propuesta para este ticket.";
        }
        mostrarFeedbackRag("");
        toggleBotonesVeredicto(false);
    }

    if (formRag) {
        formRag.addEventListener("submit", async (evento) => {
            evento.preventDefault();

            const idTicket = parseInt(
                (document.getElementById("rag-ticket-id")?.value || document.getElementById("input-ticket-id")?.value || "0"),
                10
            );
            const modoEvaluacion = document.getElementById("modo_rag")?.value || "con_rag";
            const consultaAdicional = (document.getElementById("consulta_rag")?.value || "").trim();

            if (!idTicket || idTicket <= 0) {
                mostrarFeedbackRag("Selecciona primero un ticket real de la lista para consultar a Gemini.", true);
                return;
            }

            mostrarFeedbackRag("");
            toggleBotonesVeredicto(false);
            if (btnPedirAyuda) {
                btnPedirAyuda.disabled = true;
                btnPedirAyuda.textContent = "Consultando Gemini...";
            }
            setTotoRagState("curioso", modoEvaluacion === "con_rag"
                ? "Anonimizando ticket, recuperando manuales y consultando Gemini..."
                : "Consultando Gemini en modo Línea Base (Sin RAG)...");

            try {
                const resp = await fetch("index.php?ruta=api-consultar-rag", {
                    method: "POST",
                    headers: {
                        "Content-Type": "application/json",
                        "Accept": "application/json",
                        "X-Requested-With": "XMLHttpRequest",
                        "X-CSRF-Token": obtenerCsrfToken()
                    },
                    body: JSON.stringify({
                        id_ticket: idTicket,
                        modo_evaluacion: modoEvaluacion,
                        consulta_adicional: consultaAdicional
                    })
                });

                const json = await resp.json().catch(() => null);
                if (!resp.ok || !json || (!json.exito && !json.ok) || !json.data) {
                    let msgError = (json && json.mensaje) ? json.mensaje : "";
                    if (!msgError) {
                        if (resp.status === 401) {
                            msgError = "Tu sesión expiró. Recarga la página e inicia sesión nuevamente.";
                        } else if (resp.status === 403) {
                            msgError = "No tienes permisos o tu sesión de formulario expiró. Recarga el panel.";
                        } else if (resp.status === 429) {
                            msgError = "Límite de consultas a Gemini alcanzado (HTTP 429). Espera unos segundos e intenta nuevamente.";
                        } else if (resp.status === 503) {
                            msgError = "El servicio o la base de datos no está disponible temporalmente (HTTP 503). Intenta nuevamente.";
                        } else {
                            msgError = `No se pudo obtener una respuesta válida del servidor (HTTP ${resp.status}).`;
                        }
                    } else if (resp.status === 401) {
                        msgError += " Recarga la página para volver a iniciar sesión.";
                    }
                    mostrarFeedbackRag(msgError, true);
                    setTotoRagState("normal", "No fue posible completar la consulta a Gemini.");
                    return;
                }

                const d = json.data;
                const rec = d.recomendacion || {};
                const pasos = Array.isArray(rec.pasos_solucion) ? rec.pasos_solucion : [];
                const fuentesCitadas = Array.isArray(rec.fuentes_citadas) ? rec.fuentes_citadas : [];
                const fuentesRec = Array.isArray(d.fuentes_recuperadas) ? d.fuentes_recuperadas : [];

                const textoPlano = pasos.map((p, idx) => `${idx + 1}. ${p}`).join("\n");

                estadoRagActual = {
                    evaluacionId: Number(d.evaluacion_id) || 0,
                    ticketId: Number(d.ticket_id) || idTicket,
                    textoPasosPlano: textoPlano
                };

                if (inputEvaluacionId) {
                    inputEvaluacionId.value = String(estadoRagActual.evaluacionId || "");
                }

                if (ragMetaInfo) {
                    const modoTxt = d.modo_evaluacion === "con_rag" ? "Con RAG" : "Sin RAG (Línea Base)";
                    ragMetaInfo.textContent = `Modelo: ${d.modelo_ia || "Gemini"} · Modo: ${modoTxt} · Latencia: ${d.latencia_ms ?? 0} ms · Traza #${estadoRagActual.evaluacionId}`;
                }

                if (iaCatEl) iaCatEl.textContent = rec.categoria_sugerida || "No especificada";
                if (iaPrioEl) iaPrioEl.textContent = rec.prioridad_sugerida || "Media";
                if (iaCausaEl) iaCausaEl.textContent = rec.posible_causa || "Sin causa determinada";

                // Renderizado seguro de fuentes (solo createElement + textContent)
                if (iaFuentesEl) {
                    iaFuentesEl.textContent = "";
                    if (d.modo_evaluacion === "sin_rag") {
                        const li = document.createElement("li");
                        li.textContent = "Modo Línea Base: sin consulta a la Base de Conocimiento.";
                        iaFuentesEl.appendChild(li);
                    } else if (fuentesCitadas.length > 0) {
                        fuentesCitadas.forEach((f) => {
                            const li = document.createElement("li");
                            li.textContent = String(f);
                            iaFuentesEl.appendChild(li);
                        });
                    } else if (fuentesRec.length > 0) {
                        fuentesRec.forEach((f) => {
                            const li = document.createElement("li");
                            li.textContent = `${f.codigo || "KB"}: ${f.titulo || ""}`;
                            iaFuentesEl.appendChild(li);
                        });
                    } else {
                        const li = document.createElement("li");
                        li.textContent = "No se encontraron manuales aplicables en la Base de Conocimiento.";
                        iaFuentesEl.appendChild(li);
                    }
                }

                // Renderizado seguro de pasos recomendados (solo createElement + textContent)
                if (iaPropuestaEl) {
                    iaPropuestaEl.textContent = "";
                    if (pasos.length > 0) {
                        const ol = document.createElement("ol");
                        ol.style.margin = "0";
                        ol.style.paddingLeft = "18px";
                        pasos.forEach((pasoTxt) => {
                            const li = document.createElement("li");
                            li.textContent = String(pasoTxt);
                            ol.appendChild(li);
                        });
                        iaPropuestaEl.appendChild(ol);
                    } else {
                        iaPropuestaEl.textContent = "Sin pasos sugeridos.";
                    }
                }

                toggleBotonesVeredicto(estadoRagActual.evaluacionId > 0);
                mostrarFeedbackRag("Propuesta generada y registrada en EvaluacionesIA. Elige tu veredicto técnico.", false);
                setTotoRagState("feliz", `¡Propuesta lista en ${d.latencia_ms ?? 0} ms! Valídala antes de aplicar.`);
            } catch {
                mostrarFeedbackRag("No hay conexión con el servidor. Verifica tu red e intenta nuevamente.", true);
                setTotoRagState("normal", "No hay conexión con el servidor.");
            } finally {
                if (btnPedirAyuda) {
                    btnPedirAyuda.disabled = false;
                    btnPedirAyuda.textContent = "Consultar Asistente RAG";
                }
            }
        });
    }

    const registrarVeredictoIa = async (decision, aplicarAlFormulario, enfocarParaEdicion) => {
        if (!estadoRagActual.evaluacionId || !estadoRagActual.ticketId) {
            mostrarFeedbackRag("Genera primero una propuesta real del Asistente RAG.", true);
            return;
        }

        toggleBotonesVeredicto(false);
        try {
            const resp = await fetch("index.php?ruta=api-decision-ia", {
                method: "POST",
                headers: {
                    "Content-Type": "application/json",
                    "Accept": "application/json",
                    "X-Requested-With": "XMLHttpRequest",
                    "X-CSRF-Token": obtenerCsrfToken()
                },
                body: JSON.stringify({
                    evaluacion_id: estadoRagActual.evaluacionId,
                    id_ticket: estadoRagActual.ticketId,
                    decision: decision
                })
            });

            const json = await resp.json().catch(() => null);
            if (!resp.ok || !json || (!json.exito && !json.ok)) {
                let msg = (json && json.mensaje) ? json.mensaje : "";
                if (!msg) {
                    if (resp.status === 401) {
                        msg = "Tu sesión expiró. Recarga la página e inicia sesión nuevamente.";
                    } else if (resp.status === 403) {
                        msg = "No tienes permisos o tu sesión de formulario expiró. Recarga el panel.";
                    } else if (resp.status === 503) {
                        msg = "No se pudo conectar con la base de datos en este momento. Intenta nuevamente.";
                    } else {
                        msg = `No se pudo guardar tu decisión en EvaluacionesIA (HTTP ${resp.status}).`;
                    }
                } else if (resp.status === 401) {
                    msg += " Recarga la página para volver a iniciar sesión.";
                }
                mostrarFeedbackRag(msg, true);
                return;
            }

            if (selectDecisionIa) selectDecisionIa.value = decision;
            if (inputEvaluacionId) inputEvaluacionId.value = String(estadoRagActual.evaluacionId);

            if (aplicarAlFormulario && textareaSolucion) {
                setPasoTecnico(3);
                textareaSolucion.value = estadoRagActual.textoPasosPlano;
                if (enfocarParaEdicion) {
                    textareaSolucion.focus();
                    textareaSolucion.setSelectionRange(textareaSolucion.value.length, textareaSolucion.value.length);
                }
            }

            const textosConfirm = {
                aceptada: "Veredicto guardado: propuesta ACEPTADA y aplicada al formulario.",
                modificada: "Veredicto guardado: propuesta copiada para MODIFICACIÓN del técnico.",
                descartada: "Veredicto guardado: propuesta DESCARTADA (registrado para auditoría)."
            };
            mostrarFeedbackRag(textosConfirm[decision] || "Veredicto registrado.", false);
            setTotoRagState("feliz", textosConfirm[decision] || "Veredicto guardado.");
        } catch {
            mostrarFeedbackRag("No hay conexión con el servidor. Verifica tu red e intenta nuevamente.", true);
        } finally {
            toggleBotonesVeredicto(estadoRagActual.evaluacionId > 0);
        }
    };

    if (btnIaAceptar) {
        btnIaAceptar.addEventListener("click", () => registrarVeredictoIa("aceptada", true, false));
    }
    if (btnIaModificar) {
        btnIaModificar.addEventListener("click", () => registrarVeredictoIa("modificada", true, true));
    }
    if (btnIaDescartar) {
        btnIaDescartar.addEventListener("click", () => registrarVeredictoIa("descartada", false, false));
    }

    // Base de Conocimiento: filtro dinámico en vivo (sin simulación DOM ni innerHTML)
    const tablaConocimiento = document.getElementById("tabla-conocimiento");
    const filtroKbInput = document.getElementById("filtro-conocimiento-input");
    const contadorKb = document.getElementById("contador-conocimiento");
    const chipsKb = document.querySelectorAll(".chip-filtro-conocimiento");

    if (tablaConocimiento && (filtroKbInput || chipsKb.length)) {
        let estadoKbActivo = "todos";

        const filtrarConocimiento = () => {
            const texto = normalizarTexto(filtroKbInput ? filtroKbInput.value : "");
            const filas = Array.from(tablaConocimiento.querySelectorAll("tr[data-kb-row]"));
            let visibles = 0;

            filas.forEach((fila) => {
                const estadoFila = fila.getAttribute("data-kb-estado") || "activo";
                const contenido = normalizarTexto(fila.textContent);
                const coincideEstado = estadoKbActivo === "todos" || estadoFila === estadoKbActivo;
                const coincideTexto = texto === "" || contenido.includes(texto);
                const mostrar = coincideEstado && coincideTexto;

                fila.classList.toggle("oculto", !mostrar);
                if (mostrar) visibles++;
            });

            if (contadorKb) {
                contadorKb.textContent = `${visibles} de ${filas.length}`;
            }
        };

        chipsKb.forEach((chip) => {
            chip.addEventListener("click", () => {
                chipsKb.forEach((c) => c.classList.remove("activo"));
                chip.classList.add("activo");
                estadoKbActivo = chip.getAttribute("data-kb-estado") || "todos";
                filtrarConocimiento();
            });
        });

        if (filtroKbInput) filtroKbInput.addEventListener("input", filtrarConocimiento);
        filtrarConocimiento();
    }

    // Catálogos: envío real vía POST al backend (CatalogoController) con feedback de TOTO
    document.querySelectorAll(".catalogo-panel-centrado .caja-catalogo").forEach((form) => {
        form.addEventListener("submit", () => {
            setTotoCatalogoEstado("robot-estado-transicion");
            const btn = form.querySelector('button[type="submit"]');
            if (btn) {
                btn.disabled = true;
                btn.textContent = "Guardando...";
            }
        });
    });

    // Historial y Auditoría: filtrado en vivo por rango de fechas y decisión IA (en ambas tablas)
    const formAuditoria = document.getElementById("form-filtros-auditoria");
    const tablaAuditoria = document.getElementById("tabla-auditoria");
    const tablaAuditoriaIa = document.getElementById("tabla-auditoria-ia");
    if (formAuditoria && (tablaAuditoria || tablaAuditoriaIa)) {
        formAuditoria.addEventListener("submit", (evento) => {
            evento.preventDefault();
            const inicio = document.getElementById("auditoria-fecha-inicio")?.value || "";
            const fin = document.getElementById("auditoria-fecha-fin")?.value || "";
            const filtroIa = normalizarTexto(document.getElementById("auditoria-filtro-ia")?.value || "");

            [tablaAuditoria, tablaAuditoriaIa].forEach((tbody) => {
                if (!tbody) return;
                const filas = Array.from(tbody.querySelectorAll("tr"));
                filas.forEach((fila) => {
                    const celdas = fila.querySelectorAll("td");
                    if (celdas.length < 2) return;
                    const fechaTexto = (celdas[0].textContent || "").trim().slice(0, 10);
                    const textoCompleto = normalizarTexto(fila.textContent);

                    let visible = true;
                    if (inicio && fechaTexto && fechaTexto < inicio) visible = false;
                    if (fin && fechaTexto && fechaTexto > fin) visible = false;
                    if (filtroIa && !textoCompleto.includes(filtroIa)) visible = false;

                    fila.classList.toggle("oculto", !visible);
                });
            });
        });
    }

    // Cuadros y paneles movibles por arrastrar y soltar (con guardado de orden)
    document.querySelectorAll("[data-sortable-group]").forEach((grupo) => {
        const groupKey = grupo.getAttribute("data-sortable-group");
        const storageKey = `helpdesk-sort-${groupKey}`;

        try {
            const ordenGuardado = JSON.parse(localStorage.getItem(storageKey) || "null");
            if (Array.isArray(ordenGuardado)) {
                ordenGuardado.forEach((key) => {
                    const item = grupo.querySelector(`:scope > [data-card-key="${key}"]`);
                    if (item) grupo.appendChild(item);
                });
            }
        } catch {
            // Ignorar orden inválido
        }

        let itemArrastrado = null;

        grupo.addEventListener("dragstart", (e) => {
            if (e.target.closest("input, textarea, select, button, a")) {
                e.preventDefault();
                return;
            }
            const card = e.target.closest("[data-card-key]");
            if (!card || card.parentElement !== grupo) return;
            itemArrastrado = card;
            card.classList.add("is-dragging");
            if (e.dataTransfer) {
                e.dataTransfer.effectAllowed = "move";
                e.dataTransfer.setData("text/plain", card.getAttribute("data-card-key") || "");
            }
        });

        grupo.addEventListener("dragover", (e) => {
            if (!itemArrastrado) return;
            e.preventDefault();
            const destino = e.target.closest("[data-card-key]");
            grupo.querySelectorAll(".is-drop-target").forEach((el) => el.classList.remove("is-drop-target"));
            if (destino && destino !== itemArrastrado && destino.parentElement === grupo) {
                destino.classList.add("is-drop-target");
            }
        });

        grupo.addEventListener("drop", (e) => {
            if (!itemArrastrado) return;
            e.preventDefault();
            const destino = e.target.closest("[data-card-key]");
            grupo.querySelectorAll(".is-drop-target").forEach((el) => el.classList.remove("is-drop-target"));
            if (!destino || destino === itemArrastrado || destino.parentElement !== grupo) return;

            const hijos = Array.from(grupo.children);
            const idxOrigen = hijos.indexOf(itemArrastrado);
            const idxDestino = hijos.indexOf(destino);
            if (idxOrigen < idxDestino) {
                grupo.insertBefore(itemArrastrado, destino.nextSibling);
            } else {
                grupo.insertBefore(itemArrastrado, destino);
            }

            cardJustDragged = true;
            setTimeout(() => { cardJustDragged = false; }, 160);

            const nuevoOrden = Array.from(grupo.querySelectorAll(":scope > [data-card-key]"))
                .map((el) => el.getAttribute("data-card-key"));
            try {
                localStorage.setItem(storageKey, JSON.stringify(nuevoOrden));
            } catch {
                // Ignorar si storage está deshabilitado
            }
        });

        grupo.addEventListener("dragend", () => {
            if (itemArrastrado) itemArrastrado.classList.remove("is-dragging");
            grupo.querySelectorAll(".is-drop-target").forEach((el) => el.classList.remove("is-drop-target"));
            itemArrastrado = null;
        });
    });

    // Inicializar la vista activa DESPUÉS de registrar todas las variables y listeners
    if (vistas.length) {
        const idInicial = window.location.hash.slice(1);
        const vistaInicial = document.getElementById(idInicial);
        mostrarVista(vistaInicial ? idInicial : vistas[0].id);
    }
});
