document.addEventListener("DOMContentLoaded", () => {
    const enlaces = document.querySelectorAll(".menu-navegacion a");
    const vistas = document.querySelectorAll(".vista-modulo");
    const barraLateral = document.getElementById("barra-lateral");
    const backdrop = document.getElementById("sidebar-backdrop");
    const btnMenuMovil = document.getElementById("btn-menu-movil");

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

    if (btnMenuMovil && barraLateral && backdrop) {
        btnMenuMovil.addEventListener("click", () => {
            const abierto = barraLateral.classList.toggle("abierta");
            backdrop.classList.toggle("visible", abierto);
        });
        backdrop.addEventListener("click", cerrarDrawerMovil);
    }

    // Saludo dinámico según la hora local
    const saludoEl = document.getElementById("saludo-dinamico");
    if (saludoEl) {
        const hora = new Date().getHours();
        const saludo = hora < 12 ? "Buenos días" : hora < 19 ? "Buenas tardes" : "Buenas noches";
        saludoEl.textContent = saludo;
    }

    // Animación de contadores numéricos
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

        if (id === "modulo-tecnico" && typeof setPasoTecnico === "function") {
            setPasoTecnico(1);
        }
        if (id === "modulo-supervisor" && typeof setPasoSupervisor === "function") {
            setPasoSupervisor(1);
        }
        if (id === "modulo-conocimiento" && typeof toggleSubVista === "function") {
            toggleSubVista("conocimiento-paso-lista", "conocimiento-paso-form");
        }
        if (id === "modulo-usuarios" && typeof toggleSubVista === "function") {
            toggleSubVista("usuarios-paso-lista", "usuarios-paso-form");
        }

        animarContadores(vista);
        cerrarDrawerMovil();
    };

    enlaces.forEach((enlace) => {
        enlace.addEventListener("click", (evento) => {
            evento.preventDefault();
            const id = enlace.getAttribute("href").slice(1);
            mostrarVista(id);
            window.history.replaceState(null, "", "#" + id);
        });
    });

    // Navegación desde tarjetas del dashboard, botones rápidos y lista de recientes
    document.querySelectorAll("[data-goto-module]").forEach((el) => {
        el.addEventListener("click", (evento) => {
            const id = el.getAttribute("data-goto-module");
            if (!id || !document.getElementById(id)) return;
            evento.preventDefault();
            const filtro = el.getAttribute("data-filter-estado");
            mostrarVista(id, filtro);
            window.history.replaceState(null, "", "#" + id);
        });

        if (el.getAttribute("role") === "button") {
            el.addEventListener("keydown", (evento) => {
                if (evento.key === "Enter" || evento.key === " ") {
                    evento.preventDefault();
                    el.click();
                }
            });
        }
    });

    if (vistas.length) {
        const idInicial = window.location.hash.slice(1);
        const vistaInicial = document.getElementById(idInicial);
        mostrarVista(vistaInicial ? idInicial : vistas[0].id);
    }

    // Cerrar alertas flash
    document.querySelectorAll(".panel-alerta-cerrar").forEach((btn) => {
        btn.addEventListener("click", () => {
            const alerta = btn.closest(".panel-alerta");
            if (alerta) alerta.remove();
        });
    });

    // Filtros dinámicos en vivo para cada tabla con barra de filtros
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

        if (input) {
            input.addEventListener("input", filtrar);
        }

        filtrar();
    });

    // Helper genérico para alternar pantallas de lista <-> formulario
    function toggleSubVista(mostrarId, ocultarId) {
        const mostrarEl = document.getElementById(mostrarId);
        const ocultarEl = document.getElementById(ocultarId);
        if (mostrarEl) mostrarEl.classList.remove("oculto");
        if (ocultarEl) ocultarEl.classList.add("oculto");
    }

    // Flujo por pasos: Bandeja Supervisor (1: Lista -> 2: Asignar Técnico)
    const supPasoLista = document.getElementById("supervisor-paso-lista");
    const supPasoAsignar = document.getElementById("supervisor-paso-asignar");
    const btnVolverBandeja = document.getElementById("btn-volver-bandeja");

    function setPasoSupervisor(paso) {
        if (!supPasoLista || !supPasoAsignar) return;
        supPasoLista.classList.toggle("oculto", paso !== 1);
        supPasoAsignar.classList.toggle("oculto", paso !== 2);
    }

    document.querySelectorAll(".btn-abrir-asignacion").forEach((btn) => {
        btn.addEventListener("click", () => {
            const id = btn.getAttribute("data-ticket-id") || "";
            const codigo = btn.getAttribute("data-ticket-codigo") || "";
            const solicitante = btn.getAttribute("data-ticket-solicitante") || "-";
            const servicio = btn.getAttribute("data-ticket-servicio") || "-";

            const supCodigo = document.getElementById("sup-tck-codigo");
            const supSol = document.getElementById("sup-tck-solicitante");
            const supSrv = document.getElementById("sup-tck-servicio");
            const supInput = document.getElementById("sup-input-ticket-id");

            if (supCodigo) supCodigo.textContent = codigo;
            if (supSol) supSol.textContent = solicitante;
            if (supSrv) supSrv.textContent = servicio;
            if (supInput) supInput.value = id;

            setPasoSupervisor(2);
        });
    });

    if (btnVolverBandeja) {
        btnVolverBandeja.addEventListener("click", () => setPasoSupervisor(1));
    }

    // Flujo por pasos: Atención Técnica (1: Lista -> 2: Detalle + TOTO -> 3: Formulario Modificar)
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

    function setPasoTecnico(paso) {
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
    }

    // Selección dinámica de ticket para el panel de atención del técnico/admin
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

        if (typeof setTotoRagState === "function") {
            setTotoRagState("curioso", `Analizando ticket ${codigo || "#" + id}...`);
            setTimeout(() => {
                setTotoRagState("normal", `Listo para asistirte con ${codigo || "este ticket"}.`);
            }, 950);
        }
    };

    document.querySelectorAll(".fila-ticket-seleccionable").forEach((fila) => {
        fila.addEventListener("click", () => cargarTicketEnDetalle(fila));
    });

    if (btnAbrirDetalleDemo) {
        btnAbrirDetalleDemo.addEventListener("click", () => setPasoTecnico(2));
    }
    if (btnVolverListaTickets) {
        btnVolverListaTickets.addEventListener("click", () => setPasoTecnico(1));
    }
    if (btnIrModificarTicket) {
        btnIrModificarTicket.addEventListener("click", () => setPasoTecnico(3));
    }
    if (btnVolverSoloDetalle) {
        btnVolverSoloDetalle.addEventListener("click", () => setPasoTecnico(2));
    }

    // Flujo por pasos: Base de Conocimiento, Usuarios y Catálogos
    const btnNuevoDoc = document.getElementById("btn-nuevo-documento");
    const btnVolverDocs = document.getElementById("btn-volver-documentos");
    if (btnNuevoDoc) btnNuevoDoc.addEventListener("click", () => toggleSubVista("conocimiento-paso-form", "conocimiento-paso-lista"));
    if (btnVolverDocs) btnVolverDocs.addEventListener("click", () => toggleSubVista("conocimiento-paso-lista", "conocimiento-paso-form"));

    const btnNuevoUsu = document.getElementById("btn-nuevo-usuario");
    const btnVolverUsu = document.getElementById("btn-volver-usuarios");
    if (btnNuevoUsu) btnNuevoUsu.addEventListener("click", () => toggleSubVista("usuarios-paso-form", "usuarios-paso-lista"));
    if (btnVolverUsu) btnVolverUsu.addEventListener("click", () => toggleSubVista("usuarios-paso-lista", "usuarios-paso-form"));

    const catalogoTabs = document.querySelectorAll("[data-catalogo-target]");
    catalogoTabs.forEach((tab) => {
        tab.addEventListener("click", () => {
            const targetId = tab.getAttribute("data-catalogo-target");
            catalogoTabs.forEach((t) => t.classList.remove("activo"));
            tab.classList.add("activo");
            document.querySelectorAll(".catalogo-panel-centrado .caja-catalogo").forEach((panel) => {
                panel.classList.toggle("oculto", panel.id !== targetId);
            });
        });
    });

    // Buscador rápido en cabecera con resultados reales sobre tickets cargados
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

    // Estados dinámicos de TOTO en el Asistente RAG
    const totoRagImg = document.getElementById("toto-rag-img");
    const totoRagAvatar = document.getElementById("toto-rag-avatar");
    const totoRagEstado = document.getElementById("toto-rag-estado");
    const TOTO_POSES = {
        normal: "assets/img/toto-asistente.png",
        curioso: "assets/img/robot-cuerpo-completo.png",
        feliz: "assets/img/toto-feliz.png",
        info: "assets/img/ayuda-bot.png"
    };

    function setTotoRagState(pose, mensaje) {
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
    }

    const formRag = document.getElementById("form-rag");
    if (formRag) {
        formRag.addEventListener("submit", () => {
            const consulta = (document.getElementById("consulta_rag")?.value || "").trim();
            setTotoRagState("curioso", consulta ? `Buscando sobre "${consulta}"...` : "Consultando base de conocimiento...");
            setTimeout(() => {
                setTotoRagState("feliz", "¡Propuesta lista! Puedes aplicarla al ticket.");
            }, 650);
        });
    }

    // Asistente flotante TOTO en el panel
    const btnTotoFab = document.getElementById("btn-toto-fab");
    const totoPopover = document.getElementById("toto-panel-popover");
    const btnCerrarToto = document.getElementById("btn-cerrar-toto");
    const btnTotoIr = document.getElementById("btn-toto-ir");

    const toggleTotoPopover = (abrir) => {
        if (!totoPopover || !btnTotoFab) return;
        const mostrar = typeof abrir === "boolean" ? abrir : totoPopover.classList.contains("oculto");
        totoPopover.classList.toggle("oculto", !mostrar);
        btnTotoFab.setAttribute("aria-expanded", mostrar ? "true" : "false");
    };

    if (btnTotoFab && totoPopover) {
        btnTotoFab.addEventListener("click", () => toggleTotoPopover());
        if (btnCerrarToto) {
            btnCerrarToto.addEventListener("click", () => toggleTotoPopover(false));
        }
        if (btnTotoIr) {
            btnTotoIr.addEventListener("click", () => toggleTotoPopover(false));
        }
    }

    // Copiar propuesta IA al formulario (preservando comportamiento existente + feedback visual)
    const botonCopiar = document.getElementById("btn-copiar-solucion");
    const propuesta = document.getElementById("ia-propuesta-texto");
    const solucion = document.getElementById("solucion");

    if (botonCopiar && propuesta && solucion) {
        botonCopiar.addEventListener("click", async () => {
            if (typeof setPasoTecnico === "function") {
                setPasoTecnico(3);
            }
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
});
