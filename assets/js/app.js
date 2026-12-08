// assets/js/app.js - Interacciones del panel operativo (Versión 2.0.0 - Arquitectura Cliente-Servidor)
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
        if (["en atencion", "en proceso", "asignado", "en espera de usuario"].includes(estado)) return "proceso";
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
                    link.href = `acciones/ver_evidencia.php?id=${encodeURIComponent(String(ev.id || ""))}`;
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

    // Inicializar vista activa según hash
    if (vistas.length) {
        const idInicial = window.location.hash.slice(1);
        const vistaInicial = document.getElementById(idInicial);
        mostrarVista(vistaInicial ? idInicial : vistas[0].id);
    }
});
