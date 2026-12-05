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

        if (!id) return;

        const tckNum = document.getElementById("tck-numero");
        const tckNumForm = document.getElementById("tck-numero-form");
        const tckSol = document.getElementById("tck-solicitante");
        const tckSrv = document.getElementById("tck-servicio");
        const tckDesc = document.getElementById("tck-descripcion");
        const inputId = document.getElementById("input-ticket-id");

        if (tckNum && codigo) tckNum.textContent = codigo;
        if (tckNumForm && codigo) tckNumForm.textContent = codigo;
        if (tckSol && solicitante) tckSol.textContent = solicitante;
        if (tckSrv && servicio) tckSrv.textContent = servicio;
        if (tckDesc) tckDesc.textContent = descripcion || "Sin descripción adicional registrada.";
        if (inputId) inputId.value = id;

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

        const btnAsignar = evento.target.closest(".btn-abrir-asignacion");
        if (btnAsignar) {
            const id = btnAsignar.getAttribute("data-ticket-id") || "";
            const codigo = btnAsignar.getAttribute("data-ticket-codigo") || "";
            const solicitante = btnAsignar.getAttribute("data-ticket-solicitante") || "-";
            const servicio = btnAsignar.getAttribute("data-ticket-servicio") || "-";

            const supCodigo = document.getElementById("sup-tck-codigo");
            const supSol = document.getElementById("sup-tck-solicitante");
            const supSrv = document.getElementById("sup-tck-servicio");
            const supInput = document.getElementById("sup-input-ticket-id");

            if (supCodigo) supCodigo.textContent = codigo;
            if (supSol) supSol.textContent = solicitante;
            if (supSrv) supSrv.textContent = servicio;
            if (supInput) supInput.value = id;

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

        const btnEliminarDoc = evento.target.closest(".btn-eliminar-doc");
        if (btnEliminarDoc) {
            const filaDoc = btnEliminarDoc.closest("tr");
            if (filaDoc) filaDoc.remove();
            mostrarModalOperacion("Documento eliminado de la lista de conocimiento.");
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
    if (btnNuevoDoc) btnNuevoDoc.addEventListener("click", () => toggleSubVista("conocimiento-paso-form", "conocimiento-paso-lista"));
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

            if (listaResultados) listaResultados.innerHTML = "";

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
                        item.innerHTML = `
                            <div class="item-reciente-info">
                                <span class="item-reciente-codigo">${t.codigo_ticket || "Ticket"}</span>
                                <span class="item-reciente-titulo">${t.titulo || t.servicio || "Incidencia"}</span>
                                <span class="item-reciente-sub">${t.servicio || ""} · ${t.estado || ""}</span>
                            </div>
                        `;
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

    // Asistente TOTO (RAG): generar propuesta dinámica acorde al ticket/consulta
    const formRag = document.getElementById("form-rag");
    if (formRag) {
        formRag.addEventListener("submit", (evento) => {
            evento.preventDefault();
            const consulta = (document.getElementById("consulta_rag")?.value || "").trim();
            const servicio = (document.getElementById("tck-servicio")?.textContent || "Servicio TI").trim();
            const codigo = (document.getElementById("tck-numero")?.textContent || "0001").trim();

            setTotoRagState("curioso", consulta ? `Buscando sobre "${consulta}"...` : `Consultando base de conocimiento para ${codigo}...`);

            setTimeout(() => {
                const iaCat = document.getElementById("ia-categoria");
                const iaPrio = document.getElementById("ia-prioridad");
                const iaCausa = document.getElementById("ia-causa");
                const iaPropuesta = document.getElementById("ia-propuesta-texto");

                if (iaCat) iaCat.textContent = servicio;
                if (iaPrio) iaPrio.textContent = consulta ? "Alta (Consulta dirigida)" : "Alta";
                if (iaCausa) {
                    iaCausa.textContent = consulta
                        ? `Incidencia asociada a "${consulta}" en ${servicio}.`
                        : `Falla operativa reportada en ${servicio} para el ticket ${codigo}.`;
                }
                if (iaPropuesta) {
                    iaPropuesta.textContent =
                        `1. Validar estado y configuración del servicio "${servicio}" para el ticket ${codigo}.\n` +
                        (consulta
                            ? `2. Aplicar procedimiento específico relacionado con: ${consulta}.\n`
                            : `2. Ejecutar restablecimiento o verificación de credenciales/conectividad según manual vigente.\n`) +
                        `3. Confirmar con el usuario que el acceso opera con normalidad antes de cerrar el caso.`;
                }

                setTotoRagState("feliz", "¡Propuesta lista! Puedes aplicarla al ticket.");
            }, 550);
        });
    }

    // Copiar propuesta IA al formulario (pasa al paso 3 automáticamente)
    const botonCopiar = document.getElementById("btn-copiar-solucion");
    const propuesta = document.getElementById("ia-propuesta-texto");
    const solucion = document.getElementById("solucion");

    if (botonCopiar && propuesta && solucion) {
        botonCopiar.addEventListener("click", async () => {
            setPasoTecnico(3);
            const texto = propuesta.innerText.trim();
            solucion.value = texto;
            solucion.focus();

            try {
                await navigator.clipboard.writeText(texto);
            } catch {
                solucion.select();
                document.execCommand("copy");
                solucion.setSelectionRange(solucion.value.length, solucion.value.length);
            }

            setTotoRagState("feliz", "¡Solución aplicada al formulario de atención!");
            const textoOriginal = botonCopiar.textContent;
            botonCopiar.textContent = "✓ Solución aplicada";
            setTimeout(() => {
                botonCopiar.textContent = textoOriginal;
            }, 1800);
        });
    }

    // Base de Conocimiento: añadir documento a la tabla y volver a la lista
    const formConocimiento = document.getElementById("form-conocimiento");
    const tablaConocimiento = document.getElementById("tabla-conocimiento");
    if (formConocimiento && tablaConocimiento) {
        formConocimiento.addEventListener("submit", (evento) => {
            evento.preventDefault();
            const titulo = (document.getElementById("titulo_doc")?.value || "").trim();
            const tipoSel = document.getElementById("tipo_doc");
            const catSel = document.getElementById("cat_doc");
            const tipoTxt = tipoSel ? tipoSel.options[tipoSel.selectedIndex].text : "Documento";
            const catTxt = catSel ? catSel.options[catSel.selectedIndex].text : "General";
            const hoy = new Date().toISOString().slice(0, 10);
            const nuevoId = `DOC-${String(tablaConocimiento.querySelectorAll("tr").length + 1).padStart(2, "0")}`;

            const tr = document.createElement("tr");
            tr.innerHTML = `
                <td></td>
                <td></td>
                <td></td>
                <td></td>
                <td></td>
                <td><button type="button" class="btn-eliminar-doc">Eliminar</button></td>
            `;
            const celdas = tr.querySelectorAll("td");
            celdas[0].textContent = nuevoId;
            celdas[1].textContent = titulo || "Nuevo documento";
            celdas[2].textContent = tipoTxt;
            celdas[3].textContent = catTxt;
            celdas[4].textContent = hoy;
            tablaConocimiento.appendChild(tr);

            formConocimiento.reset();
            toggleSubVista("conocimiento-paso-lista", "conocimiento-paso-form");
            mostrarModalOperacion(`Documento "${titulo || nuevoId}" agregado a la Base de Conocimiento.`);
        });
    }

    // Catálogos: feedback claro, animación de celebración de TOTO SVG y limpieza de formulario
    document.querySelectorAll(".catalogo-panel-centrado .caja-catalogo").forEach((form) => {
        form.addEventListener("submit", (evento) => {
            evento.preventDefault();
            const label = form.getAttribute("data-catalogo-label") || "Catálogo";
            const primerInput = form.querySelector('input[type="text"]');
            const nombre = primerInput ? primerInput.value.trim() : "";
            const totoCatTxt = document.getElementById("toto-catalogo-texto");
            if (totoCatTxt) {
                totoCatTxt.textContent = `¡${label}${nombre ? ` "${nombre}"` : ""} agregado con éxito!`;
            }
            setTotoCatalogoEstado("exito");
            if (totoCatTimer) clearTimeout(totoCatTimer);
            totoCatTimer = setTimeout(() => setTotoCatalogoEstado("robot-estado-bienvenida"), 2800);
            form.reset();
            mostrarModalOperacion(`${label}${nombre ? ` "${nombre}"` : ""} registrado correctamente.`);
        });
    });

    // Historial y Auditoría: filtrado en vivo por rango de fechas
    const formAuditoria = document.getElementById("form-filtros-auditoria");
    const tablaAuditoria = document.getElementById("tabla-auditoria");
    if (formAuditoria && tablaAuditoria) {
        formAuditoria.addEventListener("submit", (evento) => {
            evento.preventDefault();
            const inicio = document.getElementById("auditoria-fecha-inicio")?.value || "";
            const fin = document.getElementById("auditoria-fecha-fin")?.value || "";
            const filtroIa = normalizarTexto(document.getElementById("auditoria-filtro-ia")?.value || "");

            const filas = Array.from(tablaAuditoria.querySelectorAll("tr"));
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
