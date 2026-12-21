@php
    use App\Support\UiHelper;
@endphp
<section id="modulo-tecnico" class="vista-modulo vista-modulo--superficie oculto">
    <div class="modulo-header-centrado">
        <h2>Atención y Resolución de Tickets</h2>
        <p class="modulo-subtitulo">Elige un ticket asignado, consulta al Asistente RAG (TOTO) como apoyo y documenta la solución oficial.</p>
    </div>

    <div class="paso-barra-wrap">
        <div class="paso-barra" aria-label="Progreso de atención">
            <span class="paso-item activo" id="indicador-paso-1">1. Seleccionar ticket</span>
            <span class="paso-item" id="indicador-paso-2">2. Detalle y Asistente RAG</span>
            <span class="paso-item" id="indicador-paso-3">3. Diagnosticar y resolver</span>
        </div>
    </div>

    <!-- PANTALLA 1: LISTA DE TICKETS -->
    <div id="tecnico-paso-lista" class="paso-vista">
        @if ($tickets->isNotEmpty())
            <div class="mini-stats-strip">
                <span class="mini-stat-pill">Total: <strong>{{ $totalTickets }}</strong></span>
                <span class="mini-stat-pill mini-stat-pill--warn">Pendientes: <strong>{{ $abiertos }}</strong></span>
                <span class="mini-stat-pill mini-stat-pill--info">En atención: <strong>{{ $enProceso }}</strong></span>
                <span class="mini-stat-pill mini-stat-pill--ok">Resueltos: <strong>{{ $resueltos }}</strong></span>
            </div>

            <div class="barra-filtros-tabla" data-tabla-filtro="tabla-tickets-asignados">
                <div class="chips-filtro" role="group" aria-label="Filtrar por estado">
                    <button type="button" class="chip-filtro activo" data-estado="todos">Todos</button>
                    <button type="button" class="chip-filtro" data-estado="abierto">Abiertos</button>
                    <button type="button" class="chip-filtro" data-estado="proceso">En Proceso</button>
                    <button type="button" class="chip-filtro" data-estado="resuelto">Resueltos</button>
                </div>
                <div class="buscador-tabla-wrap">
                    <input type="search" class="input-filtro-tabla" placeholder="Filtrar ticket por código, solicitante, asunto o prioridad...">
                    <span class="contador-filas">0 de 0</span>
                </div>
            </div>
            <p class="tabla-scroll-hint" aria-hidden="true">← Desliza la tabla para ver más columnas →</p>

            <div class="tabla-contenedor">
                <table class="tabla-datos">
                    <thead>
                        <tr>
                            <th>Código</th>
                            <th>Solicitante</th>
                            <th>Servicio / Categoría</th>
                            <th>Asunto</th>
                            <th>Prioridad</th>
                            <th>Estado</th>
                            <th>Acción</th>
                        </tr>
                    </thead>
                    <tbody id="tabla-tickets-asignados">
                        @foreach ($tickets as $t)
                            @php
                                $estadoTxt = (string) ($t->estado?->nombre ?? '');
                                $prioTxt = (string) ($t->prioridad?->nivel ?? '');
                                $slaHoras = (int) ($t->prioridad?->tiempoResolucionHoras ?? 0);
                                $evJson = $t->evidencias->map(fn ($ev) => [
                                    'id' => (int) $ev->id,
                                    'ruta_archivo' => (string) $ev->ruta_archivo,
                                    'peso_kb' => (int) $ev->peso_kb,
                                ])->values()->all();
                                $evalsJson = $t->evaluacionesIa->take(5)->map(function ($ev) {
                                    $resp = json_decode((string) $ev->respuesta_generada, true);
                                    return [
                                        'id' => (int) $ev->id,
                                        'modo' => (string) $ev->modo_evaluacion,
                                        'modelo' => (string) $ev->modelo_ia,
                                        'latencia_ms' => (int) $ev->latencia_ms,
                                        'decision' => (string) $ev->decision_tecnico,
                                        'servicio_sugerido' => is_array($resp) ? (string) ($resp['servicio_sugerido'] ?? '') : '',
                                        'categoria_sugerida' => (string) ($ev->categoria_sugerida ?? ''),
                                        'prioridad_sugerida' => (string) ($ev->prioridad_sugerida ?? ''),
                                        'posible_causa' => is_array($resp) ? (string) ($resp['posible_causa'] ?? '') : '',
                                        'pasos_solucion' => is_array($resp['pasos_solucion'] ?? null) ? $resp['pasos_solucion'] : [],
                                        'fuentes_citadas' => is_array($resp['fuentes_citadas'] ?? null) ? $resp['fuentes_citadas'] : [],
                                        'fecha' => $ev->horaCreacion?->format('Y-m-d H:i') ?? '',
                                    ];
                                })->values()->all();
                                $histJson = $t->historialEstados->map(fn ($h) => [
                                    'estado_anterior' => (string) ($h->estadoAnterior?->nombre ?? 'Inicio'),
                                    'estado_nuevo' => (string) ($h->estadoNuevo?->nombre ?? ''),
                                    'comentario' => (string) ($h->comentario_cambio ?? ''),
                                    'usuario' => (string) ($h->usuarioAccion?->nombre_completo ?? 'Sistema'),
                                    'fecha' => $h->hora_creacion?->format('Y-m-d H:i') ?? '',
                                ])->values()->all();
                            @endphp
                            <tr class="fila-ticket-seleccionable"
                                data-ticket-row
                                data-estado="{{ $estadoTxt }}"
                                data-ticket-id="{{ $t->id }}"
                                data-ticket-codigo="{{ $t->codigo_ticket }}"
                                data-ticket-titulo="{{ $t->titulo }}"
                                data-ticket-solicitante="{{ $t->solicitante?->email ?? '' }}"
                                data-ticket-servicio="{{ $t->servicio?->nombre ?? '' }}"
                                data-ticket-categoria="{{ $t->categoria?->nombre ?? '' }}"
                                data-ticket-prioridad="{{ $prioTxt }}"
                                data-ticket-sla="{{ $slaHoras }}"
                                data-ticket-fecha="{{ $t->horaCreacion?->format('Y-m-d H:i:s') ?? '' }}"
                                data-ticket-estado="{{ $estadoTxt }}"
                                data-ticket-descripcion="{{ $t->descripcion }}"
                                data-ticket-diagnostico="{{ $t->diagnosticoSolucion?->diagnostico_tecnico ?? '' }}"
                                data-ticket-solucion="{{ $t->diagnosticoSolucion?->solucionAplicada ?? '' }}"
                                data-ticket-estado-id="{{ (int) $t->id_estado }}"
                                data-ticket-evidencias="{{ json_encode($evJson, JSON_UNESCAPED_UNICODE) }}"
                                data-ticket-evaluaciones="{{ json_encode($evalsJson, JSON_UNESCAPED_UNICODE) }}"
                                data-ticket-historial="{{ json_encode($histJson, JSON_UNESCAPED_UNICODE) }}">
                                <td class="celda-nowrap">
                                    <strong>{{ $t->codigo_ticket }}</strong>
                                    <div class="celda-subfecha">{{ $t->horaCreacion?->format('Y-m-d H:i') ?? '' }}</div>
                                </td>
                                <td>{{ $t->solicitante?->email ?? '' }}</td>
                                <td>
                                    <div class="celda-titulo">{{ $t->servicio?->nombre ?? '' }}</div>
                                    <div class="celda-sub">{{ $t->categoria?->nombre ?? '' }}</div>
                                </td>
                                <td>{{ $t->titulo }}</td>
                                <td>
                                    <span class="badge-prio {{ UiHelper::clasePrioridad($prioTxt) }}">
                                        {{ $prioTxt }}@if ($slaHoras > 0) · {{ $slaHoras }}h @endif
                                    </span>
                                </td>
                                <td><span class="badge-estado {{ UiHelper::claseEstado($estadoTxt) }}">{{ $estadoTxt }}</span></td>
                                <td><button type="button" class="btn-ver-detalle-ticket">Atender →</button></td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @else
            <div class="estado-vacio-recientes">
                <img src="{{ UiHelper::asset('assets/img/robot-cuerpo-completo.png') }}" alt="TOTO esperando tickets" class="empty-mascot">
                <p style="margin: 0 0 14px;">No hay tickets asignados para atender en este momento.</p>
            </div>
        @endif
    </div>

    <!-- PANTALLA 2 Y 3: DETALLE + ASISTENTE RAG ACTIVO (TOTO) -->
    <div id="tecnico-paso-detalle" class="paso-vista oculto">
        <div class="paso-acciones-top">
            <button type="button" class="btn-secundario" id="btn-volver-lista-tickets">← Volver a la lista</button>
            <button type="button" class="btn-secundario oculto" id="btn-volver-solo-detalle">← Volver al detalle</button>
        </div>

        <div class="espacio-trabajo-tecnico" data-sortable-group="tecnico-cols">
            <div class="columna-detalle-ticket is-draggable" draggable="true" data-card-key="detalle-ticket">
                <span class="drag-grip" aria-hidden="true">⋮⋮</span>

                <!-- Subpantalla 2A: Detalle de solo lectura -->
                <div id="tecnico-detalle-lectura" class="paso-vista">
                    <div class="ticket-detalle-cabecera">
                        <div>
                            <span class="ticket-codigo-pill" id="tck-numero">TCK-0001</span>
                            <h3 class="ticket-detalle-titulo" id="tck-titulo">Detalle del Ticket</h3>
                        </div>
                        <div class="ticket-detalle-badges">
                            <span class="badge-prio badge-prio--media" id="tck-prioridad-badge">Media</span>
                            <span class="badge-estado badge-estado--proceso" id="tck-estado-badge">En Atención</span>
                        </div>
                    </div>

                    <div class="ticket-meta-grid">
                        <div class="ticket-meta-item">
                            <span class="meta-label">Solicitante</span>
                            <strong id="tck-solicitante">-</strong>
                        </div>
                        <div class="ticket-meta-item">
                            <span class="meta-label">Servicio</span>
                            <strong id="tck-servicio">-</strong>
                        </div>
                        <div class="ticket-meta-item">
                            <span class="meta-label">Categoría</span>
                            <strong id="tck-categoria">-</strong>
                        </div>
                        <div class="ticket-meta-item">
                            <span class="meta-label">Fecha de registro</span>
                            <strong id="tck-fecha">-</strong>
                        </div>
                    </div>

                    <p class="detalle-bloque-label">Descripción del problema</p>
                    <div class="caja-texto-lectura" id="tck-descripcion">
                        Selecciona un ticket de la lista para visualizar su descripción.
                    </div>

                    <div id="tck-solucion-previa-wrap" class="caja-solucion-previa oculto">
                        <p class="detalle-bloque-label">Diagnóstico y solución registrada</p>
                        <div class="solucion-previa-grid">
                            <div><strong>Diagnóstico:</strong> <span id="tck-diagnostico-previo">-</span></div>
                            <div><strong>Solución aplicada:</strong> <span id="tck-solucion-previa">-</span></div>
                        </div>
                    </div>

                    <p class="detalle-bloque-label">Evidencias adjuntas</p>
                    <div class="tck-evidencias-box" id="tck-evidencias-wrap">Sin evidencias adjuntas.</div>

                    <p class="detalle-bloque-label">Bitácora de seguimiento y comentarios</p>
                    <div class="tck-historial-lista" id="tck-historial-wrap">
                        <span class="tarjeta-meta">Sin movimientos registrados.</span>
                    </div>

                    <form action="{{ route('panel.tickets.comentar') }}" method="POST" id="form-comentario-ticket" class="tck-comentario-form">
                        @csrf
                        <input type="hidden" name="ticket_id" id="comentario-ticket-id" value="">
                        <div class="grupo-input">
                            <label for="comentario-seguimiento-input">Agregar comentario de seguimiento (sin cerrar el ticket)</label>
                            <textarea id="comentario-seguimiento-input" name="comentario" rows="2" minlength="3" maxlength="1000" required placeholder="Registra un avance técnico, coordinación o nota de seguimiento..."></textarea>
                        </div>
                        <button type="submit" class="btn-secundario btn-sm-inline">Guardar Comentario</button>
                    </form>

                    <div class="detalle-acciones-cta">
                        <span class="tarjeta-meta" id="tck-cta-ayuda">¿Listo para atender o actualizar el estado?</span>
                        <button type="button" class="btn-primario" id="btn-ir-modificar-ticket">Modificar / Registrar Solución</button>
                    </div>
                </div>

                <!-- Subpantalla 3: Formulario de resolución -->
                <div id="tecnico-form-resolucion-wrap" class="paso-vista oculto">
                    <h3>Resolver Ticket <span id="tck-numero-form">TCK-0001</span></h3>
                    <form action="{{ route('panel.tickets.resolver') }}" method="POST" id="form-resolucion">
                        @csrf
                        <input type="hidden" name="ticket_id" id="input-ticket-id" value="">

                        <div class="grupo-input">
                            <label for="diagnostico">Diagnóstico Técnico</label>
                            <textarea id="diagnostico" name="diagnostico" rows="3" required placeholder="Describe el diagnóstico técnico encontrado..."></textarea>
                        </div>

                        <div class="grupo-input">
                            <label for="comentario">Comentarios / Seguimiento</label>
                            <textarea id="comentario" name="comentario" rows="2" placeholder="Observaciones adicionales para el historial..."></textarea>
                        </div>

                        <div class="grupo-input">
                            <label for="solucion">Solución Aplicada</label>
                            <textarea id="solucion" name="solucion_aplicada" rows="4" required placeholder="Detalla la solución definitiva aplicada al ticket..."></textarea>
                        </div>

                        <div class="grupo-input">
                            <label for="nuevo_estado">Cambiar Estado</label>
                            <select id="nuevo_estado" name="id_estado" required>
                                @foreach ($estados as $est)
                                    @php $estId = (int) $est->id; @endphp
                                    @if ($estId === 2 || $estId === 3)
                                        <option value="{{ $estId }}" @selected($estId === 3)>{{ $est->nombre }}</option>
                                    @endif
                                @endforeach
                            </select>
                        </div>

                        <button type="submit" class="btn-guardar">Guardar Cambios del Ticket</button>
                    </form>
                </div>
            </div>

            <!-- PANEL DERECHO: ASISTENTE RAG ACTIVO (TOTO + GEMINI API) -->
            <div class="columna-asistente-rag is-draggable" draggable="true" data-card-key="asistente-ia">
                <span class="drag-grip" aria-hidden="true">⋮⋮</span>
                <div class="rag-mascot-header">
                    <div class="rag-mascot-avatar" id="rag-mascot-avatar">
                        <img src="{{ UiHelper::asset('assets/img/toto-asistente.png') }}" alt="TOTO Asistente RAG">
                    </div>
                    <div class="rag-mascot-copy">
                        <h3>Asistente RAG (TOTO)</h3>
                        <span class="rag-mascot-estado" id="rag-estado-pill">Listo · Base de Conocimiento activa</span>
                    </div>
                </div>

                <div class="grupo-input">
                    <label for="ia-consulta-adicional">Consulta adicional para el técnico <span class="tarjeta-meta">(opcional)</span></label>
                    <input type="text" id="ia-consulta-adicional" maxlength="500" placeholder="Ej: IP 169.254 o error al imprimir...">
                </div>

                <button type="button" id="btn-consultar-rag" class="btn-primario" style="width: 100%; margin-bottom: 14px;">
                    Consultar Asistente RAG (TOTO)
                </button>

                <div id="ia-error-banner" class="ia-error-banner oculto" role="alert" aria-live="assertive"></div>

                <div id="ia-resultado-box" class="resultado-rag oculto" aria-live="polite">
                    <div class="ia-resultado-meta">
                        <span class="ia-meta-chip" id="ia-modelo-chip">gemini</span>
                        <span class="ia-meta-chip" id="ia-latencia-chip">0 ms</span>
                        <span class="badge-prio badge-prio--media" id="ia-prio-chip">Media</span>
                    </div>

                    <p class="ia-cat-sugerida">
                        <strong>Servicio sugerido:</strong> <span id="ia-srv-texto">-</span>
                        &nbsp;·&nbsp;
                        <strong>Categoría sugerida:</strong> <span id="ia-cat-texto">-</span>
                    </p>

                    <h4>Posible causa técnica</h4>
                    <div class="caja-propuesta" id="ia-posible-causa"></div>

                    <h4>Pasos recomendados</h4>
                    <ol class="ia-pasos-lista" id="ia-pasos-lista"></ol>

                    <div class="ia-fuentes-bloque">
                        <span class="meta-label">Fuentes citadas (Base de Conocimiento)</span>
                        <div class="ia-fuentes-chips" id="ia-fuentes-lista"></div>
                    </div>

                    <button type="button" id="btn-copiar-ia-solucion" class="btn-secundario" style="width: 100%; margin: 12px 0 10px;">
                        Copiar a diagnóstico y solución
                    </button>

                    <div class="ia-veredicto-wrap">
                        <span class="meta-label">Veredicto humano (inmutable)</span>
                        <div class="acciones-rag" id="ia-veredicto-botones">
                            <button type="button" class="btn-veredicto-aceptar" data-ia-decision="aceptada">Aceptar</button>
                            <button type="button" class="btn-veredicto-modificar" data-ia-decision="modificada">Modificar</button>
                            <button type="button" class="btn-veredicto-descartar" data-ia-decision="descartada">Descartar</button>
                        </div>
                        <div id="ia-veredicto-estado" class="ia-veredicto-pill oculto" role="status"></div>
                    </div>
                </div>

                <div id="ia-historial-ticket-wrap" class="ia-historial-ticket oculto">
                    <h4>Consultas IA previas de este ticket</h4>
                    <div id="ia-historial-ticket-lista" class="ia-historial-lista"></div>
                </div>
            </div>
        </div>
    </div>
</section>
