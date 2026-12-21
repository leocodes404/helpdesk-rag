// assets/js/app.js - Interacciones del panel operativo (Arquitectura Cliente-Servidor)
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
    const indPaso1 = document.getElementById("indicador-paso-1");
    const indPaso2 = document.getElementById("indicador-paso-2");
    const indPaso3 = document.getElementById("indicador-paso-3");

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
        if (["en atencion", "en proceso"].includes(estado)) return "proceso";
        if (["resuelto", "cerrado"].includes(estado)) return "resuelto";
        return "otro";
    };

    const cerrarDrawerMovil = () => {
        if (barraLateral) barraLateral.classList.remove("abierta");
        if (backdrop) backdrop.classList.remove("visible");
        document.body.classList.remove("sidebar-abierta");
    };

    document.addEventListener("keydown", (e) => {
        if (e.key === "Escape" && barraLateral && barraLateral.classList.contains("abierta")) {
            cerrarDrawerMovil();
        }
    });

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

        let tituloActivo = "";
        enlaces.forEach((enlace) => {
            const activo = enlace.getAttribute("href") === "#" + id;
            enlace.classList.toggle("activo", activo);
            if (activo) {
                tituloActivo = enlace.getAttribute("data-nav-title") || enlace.textContent.trim();
            }
        });

        const moduloActualEl = document.getElementById("cabecera-modulo-actual");
        if (moduloActualEl && tituloActivo) {
            moduloActualEl.textContent = tituloActivo;
        }

        if (filterEstado) {
            const chip = vista.querySelector(`.chip-filtro[data-estado="${filterEstado}"]`);
            if (chip) chip.click();
        }

        if (id === "modulo-tecnico") setPasoTecnico(1);
        if (id === "modulo-supervisor") setPasoSupervisor(1);
        if (id === "modulo-usuarios") toggleSubVista("usuarios-paso-lista", "usuarios-paso-form");

        if (typeof hideIdleHints === "function") {
            hideIdleHints(false);
            scheduleIdleHint(true);
        }

        animarContadores(vista);
        cerrarDrawerMovil();
    };

    const clasePrioridad = (prioRaw) => {
        const p = normalizarTexto(prioRaw);
        if (p.includes("crit") || p.includes("alta")) return "badge-prio--alta";
        if (p.includes("media")) return "badge-prio--media";
        return "badge-prio--baja";
    };

    const claseEstado = (estRaw) => {
        const cat = clasificarEstado(estRaw);
        if (cat === "abierto") return "badge-estado--abierto";
        if (cat === "proceso") return "badge-estado--proceso";
        return "badge-estado--resuelto";
    };

    const cargarTicketEnDetalle = (fila) => {
        const id = fila.getAttribute("data-ticket-id");
        const codigo = fila.getAttribute("data-ticket-codigo");
        const titulo = fila.getAttribute("data-ticket-titulo") || "Detalle del Ticket";
        const solicitante = fila.getAttribute("data-ticket-solicitante");
        const servicio = fila.getAttribute("data-ticket-servicio");
        const categoria = fila.getAttribute("data-ticket-categoria") || "-";
        const prioridad = fila.getAttribute("data-ticket-prioridad") || "Media";
        const sla = fila.getAttribute("data-ticket-sla") || "";
        const fecha = fila.getAttribute("data-ticket-fecha") || "-";
        const estadoTxt = fila.getAttribute("data-ticket-estado") || "En Atención";
        const descripcion = fila.getAttribute("data-ticket-descripcion");
        const diagnosticoPrevio = fila.getAttribute("data-ticket-diagnostico") || "";
        const solucionPrevia = fila.getAttribute("data-ticket-solucion") || "";
        const estadoId = fila.getAttribute("data-ticket-estado-id") || "";
        const evidenciasRaw = fila.getAttribute("data-ticket-evidencias") || "[]";
        const historialRaw = fila.getAttribute("data-ticket-historial") || "[]";

        if (!id) return;

        const tckNum = document.getElementById("tck-numero");
        const tckTitulo = document.getElementById("tck-titulo");
        const tckNumForm = document.getElementById("tck-numero-form");
        const tckSol = document.getElementById("tck-solicitante");
        const tckSrv = document.getElementById("tck-servicio");
        const tckCat = document.getElementById("tck-categoria");
        const tckFecha = document.getElementById("tck-fecha");
        const tckPrioBadge = document.getElementById("tck-prioridad-badge");
        const tckEstBadge = document.getElementById("tck-estado-badge");
        const tckDesc = document.getElementById("tck-descripcion");
        const solPreviaWrap = document.getElementById("tck-solucion-previa-wrap");
        const diagPrevioEl = document.getElementById("tck-diagnostico-previo");
        const solPreviaEl = document.getElementById("tck-solucion-previa");
        const ctaAyudaEl = document.getElementById("tck-cta-ayuda");
        const inputId = document.getElementById("input-ticket-id");
        const inputDiag = document.getElementById("diagnostico");
        const inputSol = document.getElementById("solucion");
        const selectEstado = document.getElementById("nuevo_estado");
        const evidenciasWrap = document.getElementById("tck-evidencias-wrap");
        const historialWrap = document.getElementById("tck-historial-wrap");
        const formComentario = document.getElementById("form-comentario-ticket");
        const inputComentarioTicketId = document.getElementById("comentario-ticket-id");
        const inputComentarioTexto = document.getElementById("comentario-seguimiento-input");

        if (tckNum && codigo) tckNum.textContent = codigo;
        if (tckTitulo) tckTitulo.textContent = titulo;
        if (tckNumForm && codigo) tckNumForm.textContent = codigo;
        if (tckSol && solicitante) tckSol.textContent = solicitante;
        if (tckSrv && servicio) tckSrv.textContent = servicio;
        if (tckCat) tckCat.textContent = categoria;
        if (tckFecha) tckFecha.textContent = fecha;
        if (tckDesc) tckDesc.textContent = descripcion || "Sin descripción adicional registrada.";
        if (inputId) inputId.value = id;

        if (tckPrioBadge) {
            tckPrioBadge.className = `badge-prio ${clasePrioridad(prioridad)}`;
            tckPrioBadge.textContent = sla && Number(sla) > 0 ? `${prioridad} · ${sla}h` : prioridad;
        }
        if (tckEstBadge) {
            tckEstBadge.className = `badge-estado ${claseEstado(estadoTxt)}`;
            tckEstBadge.textContent = estadoTxt;
        }

        if (solPreviaWrap && diagPrevioEl && solPreviaEl) {
            const tienePrevio = diagnosticoPrevio.trim() !== "" || solucionPrevia.trim() !== "";
            solPreviaWrap.classList.toggle("oculto", !tienePrevio);
            diagPrevioEl.textContent = diagnosticoPrevio || "—";
            solPreviaEl.textContent = solucionPrevia || "—";
        }

        const rolActual = normalizarTexto(document.body.dataset.rol || "");
        const esCerrado = estadoId === "4";
        const esResueltoTecnico = estadoId === "3" && rolActual === "tecnico";
        if (btnIrModificarTicket && ctaAyudaEl) {
            if (esCerrado) {
                btnIrModificarTicket.classList.add("oculto");
                ctaAyudaEl.textContent = "Este ticket ya está Cerrado y no permite modificaciones.";
            } else if (esResueltoTecnico) {
                btnIrModificarTicket.classList.add("oculto");
                ctaAyudaEl.textContent = "Ticket Resuelto. Pendiente de validación y cierre por Supervisión.";
            } else {
                btnIrModificarTicket.classList.remove("oculto");
                ctaAyudaEl.textContent = "¿Listo para atender o actualizar el estado?";
            }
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
                const vacio = document.createElement("span");
                vacio.className = "tarjeta-meta";
                vacio.textContent = "Sin evidencias adjuntas.";
                evidenciasWrap.appendChild(vacio);
            } else {
                evidencias.forEach((ev) => {
                    const link = document.createElement("a");
                    link.className = "evidencia-pill-link";
                    const plantillaEv = (window.HELPDESK_ROUTES && window.HELPDESK_ROUTES.evidenciaTemplate) || "/panel/evidencias/__ID__";
                    link.href = plantillaEv.replace("__ID__", encodeURIComponent(String(ev.id || "")));
                    link.target = "_blank";
                    link.rel = "noopener noreferrer";
                    const pesoTxt = ev.peso_kb ? ` (${ev.peso_kb} KB)` : "";
                    link.textContent = `${ev.ruta_archivo || "Evidencia"}${pesoTxt}`;
                    evidenciasWrap.appendChild(link);
                });
            }
        }

        if (historialWrap) {
            historialWrap.textContent = "";
            let movimientos = [];
            try {
                const parsedHist = JSON.parse(historialRaw);
                if (Array.isArray(parsedHist)) movimientos = parsedHist;
            } catch {
                movimientos = [];
            }

            if (movimientos.length === 0) {
                const vacioH = document.createElement("span");
                vacioH.className = "tarjeta-meta";
                vacioH.textContent = "Sin movimientos registrados.";
                historialWrap.appendChild(vacioH);
            } else {
                movimientos.forEach((m) => {
                    const item = document.createElement("div");
                    item.className = "tck-historial-item";

                    const head = document.createElement("div");
                    head.className = "tck-historial-item-head";

                    const trans = document.createElement("strong");
                    trans.textContent = m.estado_anterior && m.estado_anterior !== m.estado_nuevo
                        ? `${m.estado_anterior} → ${m.estado_nuevo}`
                        : `${m.estado_nuevo || "Seguimiento"} (Comentario)`;
                    head.appendChild(trans);

                    const meta = document.createElement("span");
                    meta.textContent = `${m.usuario || "Sistema"} · ${m.fecha || ""}`;
                    head.appendChild(meta);

                    item.appendChild(head);

                    const body = document.createElement("div");
                    body.textContent = m.comentario || "Sin detalle adicional.";
                    item.appendChild(body);

                    historialWrap.appendChild(item);
                });
            }
        }

        if (inputComentarioTicketId) inputComentarioTicketId.value = id;
        if (inputComentarioTexto) inputComentarioTexto.value = "";
        if (formComentario) {
            formComentario.classList.toggle("oculto", esCerrado);
        }

        document.querySelectorAll(".fila-ticket-seleccionable").forEach((r) => r.classList.remove("seleccionada"));
        fila.classList.add("seleccionada");

        if (typeof prepararPanelIaParaTicket === "function") {
            let evalsPrevias = [];
            try {
                const parsedEvals = JSON.parse(fila.getAttribute("data-ticket-evaluaciones") || "[]");
                if (Array.isArray(parsedEvals)) evalsPrevias = parsedEvals;
            } catch {
                evalsPrevias = [];
            }
            prepararPanelIaParaTicket(id, evalsPrevias);
        }

        setPasoTecnico(2);
    };

    // Saludo dinámico según hora local
    const saludoEl = document.getElementById("saludo-dinamico");
    if (saludoEl) {
        const hora = new Date().getHours();
        saludoEl.textContent = hora < 12 ? "Buenos días" : hora < 19 ? "Buenas tardes" : "Buenas noches";
    }

    if (btnMenuMovil && barraLateral && backdrop) {
        btnMenuMovil.addEventListener("click", () => {
            const abierto = barraLateral.classList.toggle("abierta");
            backdrop.classList.toggle("visible", abierto);
            document.body.classList.toggle("sidebar-abierta", abierto);
        });
        backdrop.addEventListener("click", cerrarDrawerMovil);
    }

    // Widget flotante TOTO (guía operativa rápida + arrastrable)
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

    // Sugerencias contextuales por inactividad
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
                return "Completa el diagnóstico técnico, la solución aplicada y guarda los cambios del ticket.";
            }
            if (tecPasoDetalle && !tecPasoDetalle.classList.contains("oculto")) {
                return "Revisa el detalle del ticket y pulsa 'Modificar / Registrar Solución' para atenderlo.";
            }
            return "Elige un ticket de la lista para revisar su detalle y registrar la solución.";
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

    // Delegación global de clics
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
            const titulo = btnAsignar.getAttribute("data-ticket-titulo") || "-";
            const solicitante = btnAsignar.getAttribute("data-ticket-solicitante") || "-";
            const servicio = btnAsignar.getAttribute("data-ticket-servicio") || "-";
            const categoria = btnAsignar.getAttribute("data-ticket-categoria") || "-";
            const descripcion = btnAsignar.getAttribute("data-ticket-descripcion") || "Sin descripción registrada.";
            const tecnicoActual = btnAsignar.getAttribute("data-ticket-tecnico") || "Sin asignar";
            const tecnicoId = btnAsignar.getAttribute("data-ticket-tecnico-id") || "";
            const prioridadId = btnAsignar.getAttribute("data-ticket-prioridad-id") || "";

            const supCodigo = document.getElementById("sup-tck-codigo");
            const supTitulo = document.getElementById("sup-tck-titulo");
            const supSol = document.getElementById("sup-tck-solicitante");
            const supSrv = document.getElementById("sup-tck-servicio");
            const supCat = document.getElementById("sup-tck-categoria");
            const supDesc = document.getElementById("sup-tck-descripcion");
            const supTecActual = document.getElementById("sup-tck-tecnico");
            const supTecSelect = document.getElementById("sup-id-tecnico");
            const supInput = document.getElementById("sup-input-ticket-id");
            const supPrio = document.getElementById("sup-id-prioridad");

            if (supCodigo) supCodigo.textContent = codigo;
            if (supTitulo) supTitulo.textContent = titulo;
            if (supSol) supSol.textContent = solicitante;
            if (supSrv) supSrv.textContent = servicio;
            if (supCat) supCat.textContent = categoria;
            if (supDesc) supDesc.textContent = descripcion;
            if (supTecActual) supTecActual.textContent = tecnicoActual;
            if (supInput) supInput.value = id;
            if (supTecSelect) {
                const tecExiste = tecnicoId && Array.from(supTecSelect.options).some((opt) => opt.value === tecnicoId);
                supTecSelect.value = tecExiste ? tecnicoId : "";
            }
            if (supPrio && prioridadId) {
                const existe = Array.from(supPrio.options).some((opt) => opt.value === prioridadId);
                if (existe) supPrio.value = prioridadId;
            }

            const estadoIdSup = btnAsignar.getAttribute("data-ticket-estado-id") || "";
            if (typeof prepararTriajeIa === "function") {
                prepararTriajeIa(id, estadoIdSup);
            }

            setPasoSupervisor(2);
            return;
        }

        const audTab = evento.target.closest("[data-auditoria-tab]");
        if (audTab) {
            const targetId = audTab.getAttribute("data-auditoria-tab");
            document.querySelectorAll("[data-auditoria-tab]").forEach((t) => t.classList.remove("activo"));
            audTab.classList.add("activo");
            ["auditoria-estados", "auditoria-ia"].forEach((panelId) => {
                const el = document.getElementById(panelId);
                if (el) el.classList.toggle("oculto", panelId !== targetId);
            });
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
            document.querySelectorAll(".catalogo-lista-card[data-catalogo-list]").forEach((lista) => {
                lista.classList.toggle("oculto", lista.getAttribute("data-catalogo-list") !== targetId);
            });

            const totoCatTxt = document.getElementById("toto-catalogo-texto");
            const mensajesCatalogo = {
                "cat-servicio": "Agrega nuevos servicios TI para organizar los tickets desde el primer paso.",
                "cat-categoria": "Define categorías claras asociadas a cada servicio TI institucional.",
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

    // Filtros dinámicos en vivo para tablas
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

    // Navegación entre pasos
    if (btnVolverBandeja) btnVolverBandeja.addEventListener("click", () => setPasoSupervisor(1));
    if (btnVolverListaTickets) btnVolverListaTickets.addEventListener("click", () => setPasoTecnico(1));
    if (btnIrModificarTicket) btnIrModificarTicket.addEventListener("click", () => setPasoTecnico(3));
    if (btnVolverSoloDetalle) btnVolverSoloDetalle.addEventListener("click", () => setPasoTecnico(2));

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
                    mensajeBusqueda.textContent = `No se encontraron tickets que coincidan con "${inputBuscador.value.trim()}".`;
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

    // Catálogos: envío real vía POST con feedback de TOTO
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

    // Filtros dinámicos en vivo para tabla de usuarios (Admin)
    const barraUsuarios = document.getElementById("barra-filtros-usuarios");
    const tbodyUsuarios = document.getElementById("tabla-personal");
    if (barraUsuarios && tbodyUsuarios) {
        const chipsRol = barraUsuarios.querySelectorAll("[data-rol-filtro]");
        const inputUsuario = document.getElementById("filtro-usuarios-input");
        const contadorUsuarios = document.getElementById("contador-usuarios");
        let rolActivo = "todos";

        const filtrarUsuarios = () => {
            const texto = normalizarTexto(inputUsuario ? inputUsuario.value : "");
            const filas = Array.from(tbodyUsuarios.querySelectorAll("tr[data-usuario-row]"));
            let visibles = 0;

            filas.forEach((fila) => {
                const rolFila = normalizarTexto(fila.getAttribute("data-rol-nombre") || "");
                const contenido = normalizarTexto(fila.textContent);
                const coincideRol = rolActivo === "todos" || rolFila === normalizarTexto(rolActivo);
                const coincideTexto = texto === "" || contenido.includes(texto);
                const mostrar = coincideRol && coincideTexto;

                fila.classList.toggle("oculto", !mostrar);
                if (mostrar) visibles++;
            });

            if (contadorUsuarios) {
                contadorUsuarios.textContent = `${visibles} de ${filas.length}`;
            }
        };

        chipsRol.forEach((chip) => {
            chip.addEventListener("click", () => {
                chipsRol.forEach((c) => c.classList.remove("activo"));
                chip.classList.add("activo");
                rolActivo = chip.getAttribute("data-rol-filtro") || "todos";
                filtrarUsuarios();
            });
        });

        if (inputUsuario) inputUsuario.addEventListener("input", filtrarUsuarios);
    }

    // Historial de Estados: filtrado en vivo por texto y rango de fechas
    const formAuditoria = document.getElementById("form-filtros-auditoria");
    const tablaAuditoria = document.getElementById("tabla-auditoria");
    if (formAuditoria && tablaAuditoria) {
        const inputTextoAud = document.getElementById("auditoria-texto");
        const inputInicioAud = document.getElementById("auditoria-fecha-inicio");
        const inputFinAud = document.getElementById("auditoria-fecha-fin");
        const btnLimpiarAud = document.getElementById("btn-limpiar-auditoria");

        const filtrarAuditoria = () => {
            const texto = normalizarTexto(inputTextoAud ? inputTextoAud.value : "");
            const inicio = inputInicioAud?.value || "";
            const fin = inputFinAud?.value || "";

            const filas = Array.from(tablaAuditoria.querySelectorAll("tr"));
            filas.forEach((fila) => {
                const celdas = fila.querySelectorAll("td");
                if (celdas.length < 2) return;
                const fechaTexto = (celdas[0].textContent || "").trim().slice(0, 10);
                const contenido = normalizarTexto(fila.textContent);

                let visible = true;
                if (texto && !contenido.includes(texto)) visible = false;
                if (inicio && fechaTexto && fechaTexto < inicio) visible = false;
                if (fin && fechaTexto && fechaTexto > fin) visible = false;

                fila.classList.toggle("oculto", !visible);
            });
        };

        formAuditoria.addEventListener("submit", (evento) => {
            evento.preventDefault();
            filtrarAuditoria();
        });
        if (inputTextoAud) inputTextoAud.addEventListener("input", filtrarAuditoria);
        if (btnLimpiarAud) {
            btnLimpiarAud.addEventListener("click", () => {
                if (inputTextoAud) inputTextoAud.value = "";
                if (inputInicioAud) inputInicioAud.value = "";
                if (inputFinAud) inputFinAud.value = "";
                filtrarAuditoria();
            });
        }
    }

    // Paneles y tarjetas movibles por arrastrar y soltar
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

    // =========================================================================
    // FASE 3: ASISTENTE RAG (TOTO), CLASIFICACIÓN EN TRIAJE Y BASE DE CONOCIMIENTO
    // =========================================================================
    const csrfToken = document.querySelector('meta[name="csrf-token"]')?.getAttribute("content") || "";
    const routes = window.HELPDESK_ROUTES || {};

    let ticketActivoIaId = null;
    let evaluacionIaActivaId = null;
    let ultimaPropuestaIa = null;

    const btnConsultarRag = document.getElementById("btn-consultar-rag");
    const inputConsultaIa = document.getElementById("ia-consulta-adicional");
    const iaErrorBanner = document.getElementById("ia-error-banner");
    const iaResultadoBox = document.getElementById("ia-resultado-box");
    const iaModeloChip = document.getElementById("ia-modelo-chip");
    const iaLatenciaChip = document.getElementById("ia-latencia-chip");
    const iaPrioChip = document.getElementById("ia-prio-chip");
    const iaSrvTexto = document.getElementById("ia-srv-texto");
    const iaCatTexto = document.getElementById("ia-cat-texto");
    const iaPosibleCausa = document.getElementById("ia-posible-causa");
    const iaPasosLista = document.getElementById("ia-pasos-lista");
    const iaFuentesLista = document.getElementById("ia-fuentes-lista");
    const btnCopiarIaSolucion = document.getElementById("btn-copiar-ia-solucion");
    const iaVeredictoBotones = document.getElementById("ia-veredicto-botones");
    const iaVeredictoEstado = document.getElementById("ia-veredicto-estado");
    const iaHistWrap = document.getElementById("ia-historial-ticket-wrap");
    const iaHistLista = document.getElementById("ia-historial-ticket-lista");
    const ragMascotAvatar = document.getElementById("rag-mascot-avatar");
    const ragEstadoPill = document.getElementById("rag-estado-pill");

    function renderFuentesChips(contenedor, citadas, recuperadas) {
        if (!contenedor) return;
        contenedor.textContent = "";
        const lista = Array.isArray(citadas) && citadas.length > 0
            ? citadas
            : [];

        if (lista.length === 0) {
            const vacio = document.createElement("span");
            vacio.className = "tarjeta-meta";
            vacio.textContent = "Sin fuentes citadas de Base de Conocimiento.";
            contenedor.appendChild(vacio);
            return;
        }

        const titulosPorCod = {};
        if (Array.isArray(recuperadas)) {
            recuperadas.forEach((f) => {
                if (f && f.codigo) titulosPorCod[String(f.codigo).toUpperCase()] = f.titulo || "";
            });
        }

        lista.forEach((cod) => {
            const chip = document.createElement("span");
            chip.className = "ia-fuente-chip";
            const titulo = titulosPorCod[String(cod).toUpperCase()];
            chip.textContent = titulo ? `${cod} · ${titulo}` : String(cod);
            contenedor.appendChild(chip);
        });
    }

    function renderHistorialIaTicket(evals) {
        if (!iaHistWrap || !iaHistLista) return;
        iaHistLista.textContent = "";
        if (!Array.isArray(evals) || evals.length === 0) {
            iaHistWrap.classList.add("oculto");
            return;
        }

        evals.forEach((ev) => {
            const item = document.createElement("div");
            item.className = "ia-historial-item";

            const head = document.createElement("div");
            const strong = document.createElement("strong");
            strong.textContent = `${ev.fecha || "Reciente"} · ${ev.modelo || "Gemini"} (${ev.latencia_ms || 0} ms)`;
            head.appendChild(strong);
            head.appendChild(document.createTextNode(` · Veredicto: ${ev.decision || "pendiente"}`));
            item.appendChild(head);

            if (ev.posible_causa) {
                const p = document.createElement("div");
                p.style.marginTop = "4px";
                p.textContent = ev.posible_causa;
                item.appendChild(p);
            }

            iaHistLista.appendChild(item);
        });

        iaHistWrap.classList.remove("oculto");
    }

    function prepararPanelIaParaTicket(ticketId, evalsPrevias) {
        ticketActivoIaId = ticketId;
        evaluacionIaActivaId = null;
        ultimaPropuestaIa = null;
        if (inputConsultaIa) inputConsultaIa.value = "";
        if (iaErrorBanner) {
            iaErrorBanner.textContent = "";
            iaErrorBanner.classList.add("oculto");
        }
        if (iaResultadoBox) iaResultadoBox.classList.add("oculto");
        if (iaVeredictoEstado) {
            iaVeredictoEstado.textContent = "";
            iaVeredictoEstado.classList.add("oculto");
        }
        if (iaVeredictoBotones) {
            iaVeredictoBotones.querySelectorAll("button[data-ia-decision]").forEach((b) => {
                b.disabled = false;
            });
        }
        if (ragEstadoPill) ragEstadoPill.textContent = "Listo · Base de Conocimiento activa";
        renderHistorialIaTicket(evalsPrevias || []);
    }

    if (btnConsultarRag) {
        btnConsultarRag.addEventListener("click", async () => {
            if (!ticketActivoIaId || !routes.iaRecomendar) return;

            const textoOriginal = btnConsultarRag.textContent;
            btnConsultarRag.disabled = true;
            btnConsultarRag.textContent = "Consultando Base de Conocimiento y Gemini...";
            if (ragMascotAvatar) ragMascotAvatar.classList.add("is-reacting");
            if (ragEstadoPill) ragEstadoPill.textContent = "Analizando manuales institucionales...";
            if (iaErrorBanner) {
                iaErrorBanner.textContent = "";
                iaErrorBanner.classList.add("oculto");
            }

            try {
                const res = await fetch(routes.iaRecomendar, {
                    method: "POST",
                    headers: {
                        "Content-Type": "application/json",
                        "Accept": "application/json",
                        "X-CSRF-TOKEN": csrfToken,
                        "X-Requested-With": "XMLHttpRequest"
                    },
                    body: JSON.stringify({
                        ticket_id: Number(ticketActivoIaId),
                        consulta_adicional: inputConsultaIa ? inputConsultaIa.value.trim() : ""
                    })
                });

                const json = await res.json().catch(() => null);
                if (!res.ok || !json || !json.ok || !json.data) {
                    const msg = (json && json.mensaje)
                        ? json.mensaje
                        : `No se pudo obtener respuesta del Asistente IA (HTTP ${res.status}).`;
                    if (iaErrorBanner) {
                        iaErrorBanner.textContent = msg;
                        iaErrorBanner.classList.remove("oculto");
                    }
                    if (ragEstadoPill) ragEstadoPill.textContent = "Error al consultar Gemini";
                    return;
                }

                const d = json.data;
                ultimaPropuestaIa = d;
                evaluacionIaActivaId = d.evaluacion_id;

                if (iaModeloChip) iaModeloChip.textContent = d.modelo_ia || "gemini";
                if (iaLatenciaChip) iaLatenciaChip.textContent = `${d.latencia_ms || 0} ms`;
                if (iaPrioChip) {
                    const prio = d.prioridad_sugerida || "Media";
                    iaPrioChip.className = `badge-prio ${clasePrioridad(prio)}`;
                    iaPrioChip.textContent = prio;
                }
                if (iaSrvTexto) iaSrvTexto.textContent = d.servicio_sugerido || "-";
                if (iaCatTexto) iaCatTexto.textContent = d.categoria_sugerida || "-";
                if (iaPosibleCausa) iaPosibleCausa.textContent = d.posible_causa || "-";

                if (iaPasosLista) {
                    iaPasosLista.textContent = "";
                    const pasos = Array.isArray(d.pasos_solucion) ? d.pasos_solucion : [];
                    pasos.forEach((paso) => {
                        const li = document.createElement("li");
                        li.textContent = String(paso);
                        iaPasosLista.appendChild(li);
                    });
                }

                renderFuentesChips(iaFuentesLista, d.fuentes_citadas, d.fuentes_recuperadas);

                if (iaVeredictoBotones) {
                    iaVeredictoBotones.querySelectorAll("button[data-ia-decision]").forEach((b) => {
                        b.disabled = false;
                    });
                }
                if (iaVeredictoEstado) {
                    iaVeredictoEstado.textContent = "";
                    iaVeredictoEstado.classList.add("oculto");
                }
                if (iaResultadoBox) iaResultadoBox.classList.remove("oculto");
                if (ragEstadoPill) ragEstadoPill.textContent = `Sugerencia lista · ${d.latencia_ms || 0} ms`;
            } catch {
                if (iaErrorBanner) {
                    iaErrorBanner.textContent = "Error de conexión con el servidor al consultar al Asistente RAG.";
                    iaErrorBanner.classList.remove("oculto");
                }
                if (ragEstadoPill) ragEstadoPill.textContent = "Sin conexión con el servidor";
            } finally {
                btnConsultarRag.disabled = false;
                btnConsultarRag.textContent = textoOriginal;
                if (ragMascotAvatar) ragMascotAvatar.classList.remove("is-reacting");
            }
        });
    }

    if (btnCopiarIaSolucion) {
        btnCopiarIaSolucion.addEventListener("click", () => {
            if (!ultimaPropuestaIa) return;
            const inputDiag = document.getElementById("diagnostico");
            const inputSol = document.getElementById("solucion");
            if (inputDiag && ultimaPropuestaIa.posible_causa) {
                inputDiag.value = ultimaPropuestaIa.posible_causa;
            }
            if (inputSol) {
                const pasos = Array.isArray(ultimaPropuestaIa.pasos_solucion) ? ultimaPropuestaIa.pasos_solucion : [];
                let textoSol = pasos.map((p, i) => `${i + 1}. ${p}`).join("\n");
                if (Array.isArray(ultimaPropuestaIa.fuentes_citadas) && ultimaPropuestaIa.fuentes_citadas.length > 0) {
                    textoSol += `\n\nFuentes consultadas: ${ultimaPropuestaIa.fuentes_citadas.join(", ")}`;
                }
                inputSol.value = textoSol;
            }
            setPasoTecnico(3);
        });
    }

    if (iaVeredictoBotones) {
        iaVeredictoBotones.addEventListener("click", async (e) => {
            const btn = e.target.closest("button[data-ia-decision]");
            if (!btn || !evaluacionIaActivaId || !routes.iaDecisionTemplate) return;

            const decision = btn.getAttribute("data-ia-decision");
            const todos = iaVeredictoBotones.querySelectorAll("button[data-ia-decision]");
            todos.forEach((b) => { b.disabled = true; });

            try {
                const url = routes.iaDecisionTemplate.replace("__ID__", encodeURIComponent(String(evaluacionIaActivaId)));
                const res = await fetch(url, {
                    method: "POST",
                    headers: {
                        "Content-Type": "application/json",
                        "Accept": "application/json",
                        "X-CSRF-TOKEN": csrfToken,
                        "X-Requested-With": "XMLHttpRequest"
                    },
                    body: JSON.stringify({ decision })
                });

                const json = await res.json().catch(() => null);
                if (!res.ok || !json || !json.ok) {
                    const msg = (json && json.mensaje) ? json.mensaje : `No se pudo registrar el veredicto (HTTP ${res.status}).`;
                    if (iaErrorBanner) {
                        iaErrorBanner.textContent = msg;
                        iaErrorBanner.classList.remove("oculto");
                    }
                    if (res.status !== 409) {
                        todos.forEach((b) => { b.disabled = false; });
                    }
                    return;
                }

                if (iaVeredictoEstado) {
                    iaVeredictoEstado.textContent = `Veredicto registrado (inmutable): ${decision.toUpperCase()}`;
                    iaVeredictoEstado.classList.remove("oculto");
                }
            } catch {
                if (iaErrorBanner) {
                    iaErrorBanner.textContent = "Error de red al guardar el veredicto humano.";
                    iaErrorBanner.classList.remove("oculto");
                }
                todos.forEach((b) => { b.disabled = false; });
            }
        });
    }

    // Clasificación asistida IA en Triaje (Supervisor / Admin)
    const btnSupSugerirIa = document.getElementById("btn-sup-sugerir-ia");
    const supIaBox = document.getElementById("sup-ia-sugerencia-box");
    const supIaError = document.getElementById("sup-ia-error");
    const supIaMeta = document.getElementById("sup-ia-meta");
    const supIaSrv = document.getElementById("sup-ia-servicio");
    const supIaCat = document.getElementById("sup-ia-categoria");
    const supIaPrio = document.getElementById("sup-ia-prioridad");
    const supIaCausa = document.getElementById("sup-ia-causa");
    const supIaFuentes = document.getElementById("sup-ia-fuentes");
    const btnSupAplicarIa = document.getElementById("btn-sup-aplicar-ia");
    let supTicketIdActivo = null;
    let supSugerenciaActual = null;

    function prepararTriajeIa(ticketId, estadoId) {
        supTicketIdActivo = ticketId;
        supSugerenciaActual = null;
        if (supIaBox) supIaBox.classList.add("oculto");
        if (supIaError) {
            supIaError.textContent = "";
            supIaError.classList.add("oculto");
        }
        if (btnSupAplicarIa) {
            btnSupAplicarIa.textContent = "Aplicar prioridad sugerida";
            btnSupAplicarIa.disabled = false;
        }
        if (btnSupSugerirIa) {
            btnSupSugerirIa.classList.toggle("oculto", String(estadoId) !== "1");
        }
    }

    if (btnSupSugerirIa) {
        btnSupSugerirIa.addEventListener("click", async () => {
            if (!supTicketIdActivo || !routes.iaClasificar) return;
            const spanTxt = btnSupSugerirIa.querySelector("span");
            const textoOrig = spanTxt ? spanTxt.textContent : "Sugerir con IA";
            btnSupSugerirIa.disabled = true;
            if (spanTxt) spanTxt.textContent = "Analizando...";
            if (supIaError) {
                supIaError.textContent = "";
                supIaError.classList.add("oculto");
            }

            try {
                const res = await fetch(routes.iaClasificar, {
                    method: "POST",
                    headers: {
                        "Content-Type": "application/json",
                        "Accept": "application/json",
                        "X-CSRF-TOKEN": csrfToken,
                        "X-Requested-With": "XMLHttpRequest"
                    },
                    body: JSON.stringify({ ticket_id: Number(supTicketIdActivo) })
                });

                const json = await res.json().catch(() => null);
                if (!res.ok || !json || !json.ok || !json.data) {
                    const msg = (json && json.mensaje) ? json.mensaje : `No se pudo clasificar el ticket (HTTP ${res.status}).`;
                    if (supIaError) {
                        supIaError.textContent = msg;
                        supIaError.classList.remove("oculto");
                    }
                    return;
                }

                const d = json.data;
                supSugerenciaActual = d;
                if (supIaMeta) supIaMeta.textContent = `${d.modelo_ia || "gemini"} · ${d.latencia_ms || 0} ms`;
                if (supIaSrv) supIaSrv.textContent = d.servicio_sugerido || "-";
                if (supIaCat) supIaCat.textContent = d.categoria_sugerida || "-";
                if (supIaPrio) supIaPrio.textContent = d.prioridad_sugerida || "Media";
                if (supIaCausa) supIaCausa.textContent = d.posible_causa || "-";
                renderFuentesChips(supIaFuentes, d.fuentes_citadas, d.fuentes_recuperadas);
                if (supIaBox) supIaBox.classList.remove("oculto");
            } catch {
                if (supIaError) {
                    supIaError.textContent = "Error de conexión al solicitar clasificación asistida.";
                    supIaError.classList.remove("oculto");
                }
            } finally {
                btnSupSugerirIa.disabled = false;
                if (spanTxt) spanTxt.textContent = textoOrig;
            }
        });
    }

    if (btnSupAplicarIa) {
        btnSupAplicarIa.addEventListener("click", () => {
            if (!supSugerenciaActual) return;
            const supPrio = document.getElementById("sup-id-prioridad");
            if (supPrio && supSugerenciaActual.id_prioridad_sugerida) {
                const val = String(supSugerenciaActual.id_prioridad_sugerida);
                if (Array.from(supPrio.options).some((opt) => opt.value === val)) {
                    supPrio.value = val;
                    btnSupAplicarIa.textContent = "Prioridad preseleccionada ✓";
                }
            }
        });
    }

    // Base de Conocimiento: filtros en vivo + modales de lectura y edición/creación
    const tbodyKb = document.getElementById("tabla-conocimiento");
    const kbFiltroTexto = document.getElementById("kb-filtro-texto");
    const kbFiltroCat = document.getElementById("kb-filtro-categoria");
    const kbFiltroTipo = document.getElementById("kb-filtro-tipo");
    const kbFiltroEstado = document.getElementById("kb-filtro-estado");
    const kbContador = document.getElementById("kb-contador-filas");

    if (tbodyKb) {
        const filtrarKb = () => {
            const q = normalizarTexto(kbFiltroTexto ? kbFiltroTexto.value : "");
            const cat = kbFiltroCat ? kbFiltroCat.value : "";
            const tipo = kbFiltroTipo ? kbFiltroTipo.value : "";
            const est = kbFiltroEstado ? kbFiltroEstado.value : "";
            const filas = Array.from(tbodyKb.querySelectorAll("tr[data-kb-row]"));
            let visibles = 0;

            filas.forEach((tr) => {
                const okCat = !cat || tr.getAttribute("data-kb-categoria-id") === cat;
                const okTipo = !tipo || tr.getAttribute("data-kb-tipo") === tipo;
                const okEst = est === "" || tr.getAttribute("data-kb-estado") === est;
                const txt = normalizarTexto(
                    `${tr.getAttribute("data-kb-codigo")} ${tr.getAttribute("data-kb-titulo")} ${tr.getAttribute("data-kb-palabras")} ${tr.getAttribute("data-kb-contenido")}`
                );
                const okTxt = q === "" || txt.includes(q);
                const mostrar = okCat && okTipo && okEst && okTxt;
                tr.classList.toggle("oculto", !mostrar);
                if (mostrar) visibles++;
            });

            if (kbContador) kbContador.textContent = `${visibles} de ${filas.length}`;
        };

        [kbFiltroTexto, kbFiltroCat, kbFiltroTipo, kbFiltroEstado].forEach((el) => {
            if (!el) return;
            el.addEventListener(el.tagName === "INPUT" ? "input" : "change", filtrarKb);
        });

        const modalKbLectura = document.getElementById("modal-kb-lectura");
        const modalKbEditor = document.getElementById("modal-kb-editor");
        const formKbEditor = document.getElementById("form-kb-editor");

        tbodyKb.addEventListener("click", (e) => {
            const fila = e.target.closest("tr[data-kb-row]");
            if (!fila) return;

            if (e.target.closest(".btn-ver-kb") && modalKbLectura) {
                const setTxt = (id, val) => {
                    const el = document.getElementById(id);
                    if (el) el.textContent = val || "—";
                };
                setTxt("kb-ver-codigo", fila.getAttribute("data-kb-codigo"));
                setTxt("kb-ver-version", fila.getAttribute("data-kb-version"));
                setTxt("kb-ver-tipo", fila.getAttribute("data-kb-tipo-label"));
                setTxt("kb-ver-titulo", fila.getAttribute("data-kb-titulo"));
                setTxt("kb-ver-categoria", fila.getAttribute("data-kb-categoria-nombre"));
                setTxt("kb-ver-autor", fila.getAttribute("data-kb-autor"));
                setTxt("kb-ver-fecha", fila.getAttribute("data-kb-fecha"));
                setTxt("kb-ver-contenido", fila.getAttribute("data-kb-contenido"));
                setTxt("kb-ver-palabras", fila.getAttribute("data-kb-palabras") || "Sin palabras clave");
                modalKbLectura.showModal();
                return;
            }

            if (e.target.closest(".btn-editar-kb") && modalKbEditor && formKbEditor) {
                const id = fila.getAttribute("data-kb-id") || "";
                const codigo = fila.getAttribute("data-kb-codigo") || "";
                const version = fila.getAttribute("data-kb-version") || "v1";
                const tituloModal = document.getElementById("kb-editor-titulo-modal");
                if (tituloModal) tituloModal.textContent = `Editar ${codigo} (actual ${version})`;
                if (routes.conocimientoUpdateTemplate) {
                    formKbEditor.action = routes.conocimientoUpdateTemplate.replace("__ID__", encodeURIComponent(id));
                }
                const inpTitulo = document.getElementById("kb-inp-titulo");
                const inpCat = document.getElementById("kb-inp-categoria");
                const inpTipo = document.getElementById("kb-inp-tipo");
                const inpPal = document.getElementById("kb-inp-palabras");
                const inpCont = document.getElementById("kb-inp-contenido");
                if (inpTitulo) inpTitulo.value = fila.getAttribute("data-kb-titulo") || "";
                if (inpCat) inpCat.value = fila.getAttribute("data-kb-categoria-id") || "";
                if (inpTipo) inpTipo.value = fila.getAttribute("data-kb-tipo") || "procedimiento";
                if (inpPal) inpPal.value = fila.getAttribute("data-kb-palabras") || "";
                if (inpCont) inpCont.value = fila.getAttribute("data-kb-contenido") || "";
                modalKbEditor.showModal();
            }
        });

        const btnNuevoKb = document.getElementById("btn-nuevo-articulo-kb");
        if (btnNuevoKb && modalKbEditor && formKbEditor) {
            btnNuevoKb.addEventListener("click", () => {
                const tituloModal = document.getElementById("kb-editor-titulo-modal");
                if (tituloModal) tituloModal.textContent = "Nuevo Artículo de Conocimiento";
                if (routes.conocimientoStore) formKbEditor.action = routes.conocimientoStore;
                formKbEditor.reset();
                modalKbEditor.showModal();
            });
        }
    }

    // =========================================================================
    // FASE 4: MÓDULO DE EXPERIMENTACIÓN CONTROLADA (50 CASOS SIN RAG VS CON RAG)
    // =========================================================================
    const tbodyExpCasos = document.getElementById("tabla-exp-casos");
    const modalExpComparar = document.getElementById("modal-exp-comparar");
    const expCasosMapa = window.HELPDESK_EXPERIMENTO_CASOS || {};
    let expCasoModalActivoId = null;

    if (tbodyExpCasos) {
        const expErrorGlobal = document.getElementById("exp-error-global");
        const expModalError = document.getElementById("exp-modal-error");
        const expFiltroServ = document.getElementById("exp-filtro-servicio");
        const expFiltroTxt = document.getElementById("exp-filtro-texto");
        const expContador = document.getElementById("exp-contador-casos");
        const chipsExpEstado = document.querySelectorAll("[data-exp-estado]");
        let expEstadoFiltro = "todos";

        const fmtPct = (v) => (v === null || v === undefined ? "—" : `${Number(v).toFixed(1)}%`);
        const fmtMs = (v) => (Number(v) > 0 ? `${Math.round(Number(v))} ms` : "—");
        const setElTxt = (id, txt) => {
            const el = document.getElementById(id);
            if (el) el.textContent = txt;
        };

        const filtrarCasosExp = () => {
            const srv = expFiltroServ ? expFiltroServ.value : "";
            const q = normalizarTexto(expFiltroTxt ? expFiltroTxt.value : "");
            const filas = Array.from(tbodyExpCasos.querySelectorAll("tr[data-exp-row]"));
            let visibles = 0;

            filas.forEach((tr) => {
                const okEst = expEstadoFiltro === "todos" || tr.getAttribute("data-exp-estado-fila") === expEstadoFiltro;
                const okSrv = !srv || tr.getAttribute("data-servicio-id") === srv;
                const okTxt = q === "" || normalizarTexto(tr.textContent).includes(q);
                const show = okEst && okSrv && okTxt;
                tr.classList.toggle("oculto", !show);
                if (show) visibles++;
            });

            if (expContador) expContador.textContent = `${visibles} de ${filas.length}`;
        };

        chipsExpEstado.forEach((chip) => {
            chip.addEventListener("click", () => {
                chipsExpEstado.forEach((c) => c.classList.remove("activo"));
                chip.classList.add("activo");
                expEstadoFiltro = chip.getAttribute("data-exp-estado") || "todos";
                filtrarCasosExp();
            });
        });
        if (expFiltroServ) expFiltroServ.addEventListener("change", filtrarCasosExp);
        if (expFiltroTxt) expFiltroTxt.addEventListener("input", filtrarCasosExp);

        const actualizarMetricasExpUI = (m) => {
            if (!m) return;
            const total = m.total_casos || 50;
            const ej = m.casos_ambos_ejecutados || 0;
            const cal = m.casos_ambos_calificados || 0;
            setElTxt("exp-cnt-ejecutados", `${ej} / ${total}`);
            setElTxt("exp-cnt-calificados", `${cal} / ${total}`);
            const fill = document.getElementById("exp-progreso-fill");
            if (fill) fill.style.width = `${total > 0 ? Math.round((ej / total) * 100) : 0}%`;

            const sin = m.sin_rag || {};
            const con = m.con_rag || {};
            setElTxt("exp-kpi-exact-sin", fmtPct(sin.exactitud_global_pct));
            setElTxt("exp-kpi-exact-sin-sub", `Cat ${fmtPct(sin.exactitud_categoria_pct)} · Prio ${fmtPct(sin.exactitud_prioridad_pct)}`);
            setElTxt("exp-kpi-exact-con", fmtPct(con.exactitud_global_pct));
            setElTxt("exp-kpi-exact-con-sub", `Cat ${fmtPct(con.exactitud_categoria_pct)} · Prio ${fmtPct(con.exactitud_prioridad_pct)}`);

            setElTxt("exp-kpi-fid-sin", fmtPct(sin.fidelidad_pct));
            setElTxt("exp-kpi-alu-sin", `Alucinación: ${fmtPct(sin.alucinacion_pct)}`);
            setElTxt("exp-kpi-fid-con", fmtPct(con.fidelidad_pct));
            setElTxt("exp-kpi-alu-con", `Alucinación: ${fmtPct(con.alucinacion_pct)}`);

            const dSin = sin.decisiones || {};
            const dCon = con.decisiones || {};
            setElTxt("exp-kpi-acep-sin", fmtPct(sin.tasa_aceptacion_pct));
            setElTxt("exp-kpi-acep-sin-sub", `${dSin.aceptada || 0} acep · ${dSin.modificada || 0} mod · ${dSin.descartada || 0} desc`);
            setElTxt("exp-kpi-acep-con", fmtPct(con.tasa_aceptacion_pct));
            setElTxt("exp-kpi-acep-con-sub", `${dCon.aceptada || 0} acep · ${dCon.modificada || 0} mod · ${dCon.descartada || 0} desc`);

            setElTxt("exp-kpi-lat-sin", fmtMs(sin.latencia?.promedio));
            setElTxt("exp-kpi-lat-sin-sub", `Med ${fmtMs(sin.latencia?.mediana)}`);
            setElTxt("exp-kpi-lat-con", fmtMs(con.latencia?.promedio));
            setElTxt("exp-kpi-lat-con-sub", `Med ${fmtMs(con.latencia?.mediana)}`);

            const tbodySrv = document.getElementById("tabla-exp-servicios");
            if (tbodySrv && Array.isArray(m.por_servicio)) {
                tbodySrv.textContent = "";
                m.por_servicio.forEach((s) => {
                    const tr = document.createElement("tr");
                    const tdNom = document.createElement("td");
                    const st = document.createElement("strong");
                    st.textContent = s.servicio;
                    tdNom.appendChild(st);
                    tr.appendChild(tdNom);

                    const celdas = [
                        String(s.total_casos),
                        `${s.sin_rag?.ejecutados || 0} / ${s.con_rag?.ejecutados || 0}`,
                        `${fmtPct(s.sin_rag?.exactitud_global_pct)} / ${fmtPct(s.con_rag?.exactitud_global_pct)}`,
                        `${fmtPct(s.sin_rag?.fidelidad_pct)} / ${fmtPct(s.con_rag?.fidelidad_pct)}`,
                        `${fmtMs(s.sin_rag?.latencia?.promedio)} / ${fmtMs(s.con_rag?.latencia?.promedio)}`
                    ];
                    celdas.forEach((val) => {
                        const td = document.createElement("td");
                        td.className = "celda-nowrap";
                        td.textContent = val;
                        tr.appendChild(td);
                    });
                    tbodySrv.appendChild(tr);
                });
            }
        };

        const actualizarFilaExpUI = (casoId) => {
            const caso = expCasosMapa[casoId];
            const fila = tbodyExpCasos.querySelector(`tr[data-caso-id="${casoId}"]`);
            if (!caso || !fila) return;

            const renderCeldaModo = (selector, ev) => {
                const td = fila.querySelector(selector);
                if (!td) return;
                td.textContent = "";
                const span = document.createElement("span");
                if (ev) {
                    span.className = `badge-estado ${ev.clasificacion_correcta ? "badge-estado--resuelto" : "badge-estado--proceso"}`;
                    span.textContent = `${ev.latencia_ms} ms`;
                } else {
                    span.className = "tarjeta-meta";
                    span.textContent = "Pendiente";
                }
                td.appendChild(span);
            };

            renderCeldaModo("[data-col-sin-rag]", caso.sin_rag);
            renderCeldaModo("[data-col-con-rag]", caso.con_rag);

            const tieneAmbos = Boolean(caso.sin_rag && caso.con_rag);
            const calificadosAmbos = tieneAmbos && caso.sin_rag.es_fiel !== null && caso.con_rag.es_fiel !== null;
            const nuevoEstado = calificadosAmbos ? "calificado" : ((caso.sin_rag || caso.con_rag) ? "ejecutado" : "pendiente");
            fila.setAttribute("data-exp-estado-fila", nuevoEstado);

            const tdRub = fila.querySelector("[data-col-rubrica]");
            if (tdRub) {
                tdRub.textContent = "";
                const sp = document.createElement("span");
                if (calificadosAmbos) {
                    sp.className = "badge-estado badge-estado--resuelto";
                    sp.textContent = "Calificado";
                } else if (caso.sin_rag || caso.con_rag) {
                    sp.className = "badge-estado badge-estado--proceso";
                    sp.textContent = "Por calificar";
                } else {
                    sp.className = "tarjeta-meta";
                    sp.textContent = "—";
                }
                tdRub.appendChild(sp);
            }

            const btnEj = fila.querySelector(".btn-exp-ejecutar");
            if (btnEj && !btnEj.disabled) {
                btnEj.textContent = tieneAmbos ? "Re-ejecutar" : "Ejecutar caso";
            }
            filtrarCasosExp();
        };

        const renderColumnaModalExp = (modo, ev) => {
            const vacioEl = document.getElementById(`exp-${modo}-vacio`);
            const bodyEl = document.getElementById(`exp-${modo}-body`);
            const metaEl = document.getElementById(`exp-${modo}-meta`);

            if (!ev) {
                if (metaEl) metaEl.textContent = "Sin ejecutar";
                if (vacioEl) vacioEl.classList.remove("oculto");
                if (bodyEl) bodyEl.classList.add("oculto");
                return;
            }

            if (metaEl) metaEl.textContent = `${ev.modelo_ia || "gemini"} · ${ev.latencia_ms || 0} ms`;
            if (vacioEl) vacioEl.classList.add("oculto");
            if (bodyEl) bodyEl.classList.remove("oculto");

            setElTxt(`exp-${modo}-cat`, ev.categoria_sugerida || "—");
            setElTxt(`exp-${modo}-prio`, ev.prioridad_sugerida || "—");

            const clfBadge = document.getElementById(`exp-${modo}-clf-badge`);
            if (clfBadge) {
                clfBadge.className = `badge-estado ${ev.clasificacion_correcta ? "badge-estado--resuelto" : "badge-estado--abierto"}`;
                clfBadge.textContent = ev.clasificacion_correcta ? "Clasificación exacta" : "Clasificación parcial/distinta";
            }

            setElTxt(`exp-${modo}-causa`, ev.posible_causa || "—");

            const listaPasos = document.getElementById(`exp-${modo}-pasos`);
            if (listaPasos) {
                listaPasos.textContent = "";
                const pasos = Array.isArray(ev.pasos_solucion) ? ev.pasos_solucion : [];
                pasos.forEach((p) => {
                    const li = document.createElement("li");
                    li.textContent = String(p);
                    listaPasos.appendChild(li);
                });
            }

            if (modo === "con_rag") {
                renderFuentesChips(
                    document.getElementById("exp-con_rag-fuentes"),
                    ev.fuentes_citadas,
                    ev.fuentes_recuperadas
                );
            }

            const chkCumple = document.getElementById(`exp-${modo}-cumple`);
            const chkSinAlu = document.getElementById(`exp-${modo}-sinalu`);
            const chkRes = document.getElementById(`exp-${modo}-resuelve`);
            const selDec = document.getElementById(`exp-${modo}-decision`);
            const inpCom = document.getElementById(`exp-${modo}-comentario`);
            const stEl = document.getElementById(`exp-${modo}-status`);

            if (chkCumple) chkCumple.checked = Boolean(ev.cumple_manual);
            if (chkSinAlu) chkSinAlu.checked = Boolean(ev.sin_alucinacion);
            if (chkRes) chkRes.checked = Boolean(ev.resuelve_caso);
            if (selDec) {
                selDec.value = ["aceptada", "modificada", "descartada"].includes(ev.decision_tecnico)
                    ? ev.decision_tecnico
                    : "aceptada";
            }
            if (inpCom) inpCom.value = ev.comentario_evaluador || "";

            if (stEl) {
                if (ev.es_fiel !== null && ev.es_fiel !== undefined) {
                    stEl.textContent = ev.es_fiel
                        ? `Calificado: FIEL ✓ (${(ev.decision_tecnico || "").toUpperCase()})`
                        : `Calificado: NO FIEL / ALUCINACIÓN (${(ev.decision_tecnico || "").toUpperCase()})`;
                    stEl.classList.remove("oculto");
                } else {
                    stEl.textContent = "";
                    stEl.classList.add("oculto");
                }
            }
        };

        const abrirModalCompararExp = (casoId) => {
            const caso = expCasosMapa[casoId];
            if (!caso || !modalExpComparar) return;
            expCasoModalActivoId = casoId;

            if (expModalError) {
                expModalError.textContent = "";
                expModalError.classList.add("oculto");
            }
            setElTxt("exp-modal-codigo", caso.codigo_caso);
            setElTxt("exp-modal-servicio", caso.servicio_esperado);
            setElTxt("exp-modal-kb", caso.articulo_esperado);
            setElTxt("exp-modal-titulo", caso.titulo);
            setElTxt("exp-modal-descripcion", caso.descripcion);
            setElTxt("exp-modal-cat-esp", caso.categoria_esperada);
            setElTxt("exp-modal-prio-esp", caso.prioridad_esperada);
            setElTxt("exp-modal-sol-esp", caso.solucion_esperada);

            renderColumnaModalExp("sin_rag", caso.sin_rag);
            renderColumnaModalExp("con_rag", caso.con_rag);
            modalExpComparar.showModal();
        };

        const ejecutarCasoExperimental = async (casoId, botonTrigger, bannerError) => {
            if (!routes.expEjecutarTemplate) return;
            const textoOrig = botonTrigger ? botonTrigger.textContent : "";
            if (botonTrigger) {
                botonTrigger.disabled = true;
                botonTrigger.textContent = "Ejecutando Sin RAG + Con RAG...";
            }
            if (bannerError) {
                bannerError.textContent = "";
                bannerError.classList.add("oculto");
            }

            try {
                const url = routes.expEjecutarTemplate.replace("__ID__", encodeURIComponent(String(casoId)));
                const res = await fetch(url, {
                    method: "POST",
                    headers: {
                        "Content-Type": "application/json",
                        "Accept": "application/json",
                        "X-CSRF-TOKEN": csrfToken,
                        "X-Requested-With": "XMLHttpRequest"
                    },
                    body: JSON.stringify({ modo: "ambos" })
                });

                const json = await res.json().catch(() => null);
                if (!res.ok || !json || !json.ok) {
                    const msg = (json && json.mensaje) ? json.mensaje : `Error al ejecutar caso experimental (HTTP ${res.status}).`;
                    if (bannerError) {
                        bannerError.textContent = msg;
                        bannerError.classList.remove("oculto");
                    }
                    return;
                }

                if (expCasosMapa[casoId] && json.evaluaciones) {
                    if (json.evaluaciones.sin_rag) expCasosMapa[casoId].sin_rag = json.evaluaciones.sin_rag;
                    if (json.evaluaciones.con_rag) expCasosMapa[casoId].con_rag = json.evaluaciones.con_rag;
                }

                actualizarFilaExpUI(casoId);
                if (json.metricas) actualizarMetricasExpUI(json.metricas);

                if (modalExpComparar && modalExpComparar.open && String(expCasoModalActivoId) === String(casoId)) {
                    renderColumnaModalExp("sin_rag", expCasosMapa[casoId].sin_rag);
                    renderColumnaModalExp("con_rag", expCasosMapa[casoId].con_rag);
                }
            } catch {
                if (bannerError) {
                    bannerError.textContent = "Error de conexión con el servidor al ejecutar el caso experimental.";
                    bannerError.classList.remove("oculto");
                }
            } finally {
                if (botonTrigger) {
                    botonTrigger.disabled = false;
                    botonTrigger.textContent = textoOrig;
                }
            }
        };

        tbodyExpCasos.addEventListener("click", (e) => {
            const btnEj = e.target.closest(".btn-exp-ejecutar");
            if (btnEj) {
                const casoId = btnEj.getAttribute("data-caso-id");
                if (casoId) ejecutarCasoExperimental(casoId, btnEj, expErrorGlobal);
                return;
            }
            const btnComp = e.target.closest(".btn-exp-comparar");
            if (btnComp) {
                const casoId = btnComp.getAttribute("data-caso-id");
                if (casoId) abrirModalCompararExp(casoId);
            }
        });

        const btnModalEjecutar = document.getElementById("btn-exp-modal-ejecutar");
        if (btnModalEjecutar) {
            btnModalEjecutar.addEventListener("click", () => {
                if (expCasoModalActivoId) {
                    ejecutarCasoExperimental(expCasoModalActivoId, btnModalEjecutar, expModalError);
                }
            });
        }

        if (modalExpComparar) {
            modalExpComparar.querySelectorAll(".exp-rubrica-form").forEach((form) => {
                form.addEventListener("submit", async (e) => {
                    e.preventDefault();
                    const modo = form.getAttribute("data-rubrica-modo");
                    const caso = expCasosMapa[expCasoModalActivoId];
                    const ev = caso ? caso[modo] : null;
                    if (!ev || !ev.id || !routes.expCalificarTemplate) return;

                    const btnGuardar = form.querySelector('button[type="submit"]');
                    const txtOrig = btnGuardar ? btnGuardar.textContent : "Guardar calificación";
                    if (btnGuardar) {
                        btnGuardar.disabled = true;
                        btnGuardar.textContent = "Guardando...";
                    }
                    if (expModalError) {
                        expModalError.textContent = "";
                        expModalError.classList.add("oculto");
                    }

                    try {
                        const url = routes.expCalificarTemplate.replace("__ID__", encodeURIComponent(String(ev.id)));
                        const res = await fetch(url, {
                            method: "POST",
                            headers: {
                                "Content-Type": "application/json",
                                "Accept": "application/json",
                                "X-CSRF-TOKEN": csrfToken,
                                "X-Requested-With": "XMLHttpRequest"
                            },
                            body: JSON.stringify({
                                cumple_manual: Boolean(document.getElementById(`exp-${modo}-cumple`)?.checked),
                                sin_alucinacion: Boolean(document.getElementById(`exp-${modo}-sinalu`)?.checked),
                                resuelve_caso: Boolean(document.getElementById(`exp-${modo}-resuelve`)?.checked),
                                decision_tecnico: document.getElementById(`exp-${modo}-decision`)?.value || "aceptada",
                                comentario_evaluador: document.getElementById(`exp-${modo}-comentario`)?.value?.trim() || ""
                            })
                        });

                        const json = await res.json().catch(() => null);
                        if (!res.ok || !json || !json.ok || !json.evaluacion) {
                            const msg = (json && json.mensaje) ? json.mensaje : `No se pudo guardar la calificación (HTTP ${res.status}).`;
                            if (expModalError) {
                                expModalError.textContent = msg;
                                expModalError.classList.remove("oculto");
                            }
                            return;
                        }

                        caso[modo] = json.evaluacion;
                        renderColumnaModalExp(modo, json.evaluacion);
                        actualizarFilaExpUI(expCasoModalActivoId);
                        if (json.metricas) actualizarMetricasExpUI(json.metricas);
                    } catch {
                        if (expModalError) {
                            expModalError.textContent = "Error de conexión al guardar la calificación.";
                            expModalError.classList.remove("oculto");
                        }
                    } finally {
                        if (btnGuardar) {
                            btnGuardar.disabled = false;
                            btnGuardar.textContent = txtOrig;
                        }
                    }
                });
            });
        }
    }

    // Modales de edición CRUD (Usuarios, Servicios, Categorías, Prioridades) y devolución de tickets
    document.addEventListener("click", (e) => {
        const btnDevolver = e.target.closest(".btn-devolver-ticket");
        if (btnDevolver) {
            const modalDev = document.getElementById("modal-devolver-ticket");
            const inpId = document.getElementById("devolver-ticket-id");
            const spanCod = document.getElementById("devolver-tck-codigo");
            const inpCom = document.getElementById("devolver-comentario");
            if (inpId) inpId.value = btnDevolver.getAttribute("data-ticket-id") || "";
            if (spanCod) spanCod.textContent = btnDevolver.getAttribute("data-ticket-codigo") || "";
            if (inpCom) inpCom.value = "";
            if (modalDev) modalDev.showModal();
            return;
        }

        const btnEditUsu = e.target.closest(".btn-editar-usuario");
        if (btnEditUsu) {
            const modalUsu = document.getElementById("modal-usuario-editor");
            const formUsu = document.getElementById("form-usuario-editor");
            const id = btnEditUsu.getAttribute("data-usuario-id") || "";
            if (formUsu && routes.usuarioUpdateTemplate) {
                formUsu.action = routes.usuarioUpdateTemplate.replace("__ID__", encodeURIComponent(id));
            }
            const setVal = (elId, v) => {
                const el = document.getElementById(elId);
                if (el) el.value = v || "";
            };
            const emailEl = document.getElementById("modal-usuario-email");
            if (emailEl) emailEl.textContent = btnEditUsu.getAttribute("data-usuario-email") || "";
            setVal("edit-usu-nombre", btnEditUsu.getAttribute("data-usuario-nombre"));
            setVal("edit-usu-apellido", btnEditUsu.getAttribute("data-usuario-apellido"));
            setVal("edit-usu-telefono", btnEditUsu.getAttribute("data-usuario-telefono"));
            setVal("edit-usu-rol", btnEditUsu.getAttribute("data-usuario-rol-id"));
            setVal("edit-usu-password", "");
            if (modalUsu) modalUsu.showModal();
            return;
        }

        const btnEditSrv = e.target.closest(".btn-editar-servicio");
        if (btnEditSrv) {
            const modalSrv = document.getElementById("modal-servicio-editor");
            const formSrv = document.getElementById("form-servicio-editor");
            const id = btnEditSrv.getAttribute("data-servicio-id") || "";
            if (formSrv && routes.servicioUpdateTemplate) {
                formSrv.action = routes.servicioUpdateTemplate.replace("__ID__", encodeURIComponent(id));
            }
            const inpNom = document.getElementById("edit-srv-nombre");
            const inpDesc = document.getElementById("edit-srv-desc");
            if (inpNom) inpNom.value = btnEditSrv.getAttribute("data-servicio-nombre") || "";
            if (inpDesc) inpDesc.value = btnEditSrv.getAttribute("data-servicio-descripcion") || "";
            if (modalSrv) modalSrv.showModal();
            return;
        }

        const btnEditCat = e.target.closest(".btn-editar-categoria");
        if (btnEditCat) {
            const modalCat = document.getElementById("modal-categoria-editor");
            const formCat = document.getElementById("form-categoria-editor");
            const id = btnEditCat.getAttribute("data-categoria-id") || "";
            if (formCat && routes.categoriaUpdateTemplate) {
                formCat.action = routes.categoriaUpdateTemplate.replace("__ID__", encodeURIComponent(id));
            }
            const selSrv = document.getElementById("edit-cat-servicio");
            const inpNom = document.getElementById("edit-cat-nombre");
            const inpDesc = document.getElementById("edit-cat-desc");
            if (selSrv) selSrv.value = btnEditCat.getAttribute("data-categoria-servicio-id") || "";
            if (inpNom) inpNom.value = btnEditCat.getAttribute("data-categoria-nombre") || "";
            if (inpDesc) inpDesc.value = btnEditCat.getAttribute("data-categoria-descripcion") || "";
            if (modalCat) modalCat.showModal();
            return;
        }

        const btnEditPrio = e.target.closest(".btn-editar-prioridad");
        if (btnEditPrio) {
            const modalPrio = document.getElementById("modal-prioridad-editor");
            const formPrio = document.getElementById("form-prioridad-editor");
            const id = btnEditPrio.getAttribute("data-prioridad-id") || "";
            if (formPrio && routes.prioridadUpdateTemplate) {
                formPrio.action = routes.prioridadUpdateTemplate.replace("__ID__", encodeURIComponent(id));
            }
            const inpNiv = document.getElementById("edit-prio-nivel");
            const inpHrs = document.getElementById("edit-prio-horas");
            const inpCol = document.getElementById("edit-prio-color");
            if (inpNiv) inpNiv.value = btnEditPrio.getAttribute("data-prioridad-nivel") || "";
            if (inpHrs) inpHrs.value = btnEditPrio.getAttribute("data-prioridad-horas") || "24";
            if (inpCol) inpCol.value = btnEditPrio.getAttribute("data-prioridad-color") || "#2563EB";
            if (modalPrio) modalPrio.showModal();
        }
    });

    // Inicializar vista activa según hash
    if (vistas.length) {
        const idInicial = window.location.hash.slice(1);
        const vistaInicial = document.getElementById(idInicial);
        mostrarVista(vistaInicial ? idInicial : vistas[0].id);
    }
});
