@php
    use App\Support\UiHelper;
@endphp
<section id="modulo-supervisor" class="vista-modulo vista-modulo--superficie oculto">
    <div class="modulo-header-centrado">
        <h2>Gestión y Asignación de Incidencias</h2>
        <p class="modulo-subtitulo">Selecciona un ticket de la bandeja para asignar técnico, solicitar sugerencia IA de triaje o cerrar casos resueltos.</p>
    </div>

    <div id="supervisor-paso-lista" class="paso-vista">
        <div class="mini-stats-strip">
            <span class="mini-stat-pill">Total: <strong>{{ $totalTickets }}</strong></span>
            <span class="mini-stat-pill mini-stat-pill--warn">Sin asignar: <strong>{{ $sinAsignarCount }}</strong></span>
            <span class="mini-stat-pill mini-stat-pill--info">En atención: <strong>{{ $enProceso }}</strong></span>
            <span class="mini-stat-pill mini-stat-pill--ok">Resueltos/Cerrados: <strong>{{ $resueltos }}</strong></span>
        </div>

        <div class="barra-filtros-tabla" data-tabla-filtro="lista-tickets-pendientes">
            <div class="chips-filtro" role="group" aria-label="Filtrar por estado">
                <button type="button" class="chip-filtro activo" data-estado="todos">Todos</button>
                <button type="button" class="chip-filtro" data-estado="abierto">Abiertos</button>
                <button type="button" class="chip-filtro" data-estado="proceso">En Proceso</button>
                <button type="button" class="chip-filtro" data-estado="resuelto">Resueltos</button>
            </div>
            <div class="buscador-tabla-wrap">
                <input type="search" class="input-filtro-tabla" placeholder="Buscar código, asunto, solicitante o técnico...">
                <span class="contador-filas">0 de 0</span>
            </div>
        </div>
        <p class="tabla-scroll-hint" aria-hidden="true">← Desliza la tabla para ver más columnas →</p>

        <div class="tabla-contenedor">
            <table class="tabla-datos">
                <thead>
                    <tr>
                        <th>Código</th>
                        <th>Asunto y Servicio</th>
                        <th>Solicitante</th>
                        <th>Técnico Asignado</th>
                        <th>Prioridad</th>
                        <th>Estado</th>
                        <th>Acción</th>
                    </tr>
                </thead>
                <tbody id="lista-tickets-pendientes">
                    @forelse ($tickets as $t)
                        @php
                            $estadoTxt = (string) ($t->estado?->nombre ?? '');
                            $prioTxt = (string) ($t->prioridad?->nivel ?? '');
                            $tecNom = trim((string) ($t->tecnicoAsignado?->nombre_completo ?? ''));
                            $slaHoras = (int) ($t->prioridad?->tiempoResolucionHoras ?? 0);
                            $estadoIdRow = (int) $t->id_estado;
                        @endphp
                        <tr data-ticket-row data-estado="{{ $estadoTxt }}">
                            <td class="celda-nowrap">
                                <strong>{{ $t->codigo_ticket }}</strong>
                                <div class="celda-subfecha">{{ $t->horaCreacion?->format('Y-m-d H:i') ?? '' }}</div>
                            </td>
                            <td>
                                <div class="celda-titulo">{{ $t->titulo ?: ($t->servicio?->nombre ?? '') }}</div>
                                <div class="celda-sub">{{ $t->servicio?->nombre ?? '' }} · {{ $t->categoria?->nombre ?? '' }}</div>
                            </td>
                            <td>{{ $t->solicitante?->email ?? '' }}</td>
                            <td>
                                @if ($tecNom !== '')
                                    <span class="badge-tecnico">{{ $tecNom }}</span>
                                @else
                                    <span class="badge-sin-asignar">Sin asignar</span>
                                @endif
                            </td>
                            <td>
                                <span class="badge-prio {{ UiHelper::clasePrioridad($prioTxt) }}">
                                    {{ $prioTxt }}@if ($slaHoras > 0) · {{ $slaHoras }}h @endif
                                </span>
                            </td>
                            <td><span class="badge-estado {{ UiHelper::claseEstado($estadoTxt) }}">{{ $estadoTxt }}</span></td>
                            <td>
                                @if ($estadoIdRow === 3)
                                    <div class="kb-acciones-cell">
                                        <form action="{{ route('panel.tickets.cerrar') }}" method="POST" style="display: inline;">
                                            @csrf
                                            <input type="hidden" name="ticket_id" value="{{ $t->id }}">
                                            <input type="hidden" name="accion" value="cerrar">
                                            <button type="submit" class="btn-abrir-asignacion btn-cerrar-caso">Cerrar Ticket</button>
                                        </form>
                                        <button type="button"
                                                class="btn-secundario btn-sm-inline btn-devolver-ticket"
                                                data-ticket-id="{{ $t->id }}"
                                                data-ticket-codigo="{{ $t->codigo_ticket }}">
                                            Devolver
                                        </button>
                                    </div>
                                @elseif ($estadoIdRow === 4)
                                    <span class="tarjeta-meta">Cerrado</span>
                                @else
                                    <button type="button"
                                            class="btn-abrir-asignacion"
                                            data-ticket-id="{{ $t->id }}"
                                            data-ticket-codigo="{{ $t->codigo_ticket }}"
                                            data-ticket-titulo="{{ $t->titulo }}"
                                            data-ticket-solicitante="{{ $t->solicitante?->email ?? '' }}"
                                            data-ticket-servicio="{{ $t->servicio?->nombre ?? '' }}"
                                            data-ticket-categoria="{{ $t->categoria?->nombre ?? '' }}"
                                            data-ticket-descripcion="{{ $t->descripcion }}"
                                            data-ticket-tecnico="{{ $tecNom !== '' ? $tecNom : 'Sin asignar' }}"
                                            data-ticket-tecnico-id="{{ (int) ($t->id_tecnico_asignado ?? 0) }}"
                                            data-ticket-prioridad-id="{{ (int) $t->id_prioridad }}"
                                            data-ticket-estado-id="{{ $estadoIdRow }}">
                                        {{ $tecNom !== '' ? 'Reasignar →' : 'Asignar →' }}
                                    </button>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="7">No hay tickets registrados todavía.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    <div id="supervisor-paso-asignar" class="paso-vista oculto">
        <div class="paso-acciones-top">
            <button type="button" class="btn-secundario" id="btn-volver-bandeja">← Volver a bandeja</button>
            <button type="button" class="btn-ia-sutil oculto" id="btn-sup-sugerir-ia">
                <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                    <path d="m12 3-1.9 5.8a2 2 0 0 1-1.3 1.3L3 12l5.8 1.9a2 2 0 0 1 1.3 1.3L12 21l1.9-5.8a2 2 0 0 1 1.3-1.3L21 12l-5.8-1.9a2 2 0 0 1-1.3-1.3L12 3Z"></path>
                </svg>
                <span>Sugerir con IA</span>
            </button>
        </div>

        <div class="tarjeta-centrada-form">
            <h3>Asignar Ticket <span id="sup-tck-codigo">TCK-0001</span></h3>
            <div class="caja-texto-lectura caja-resumen-asignacion">
                <div class="meta-asignacion-grid">
                    <div><strong>Asunto:</strong> <span id="sup-tck-titulo">-</span></div>
                    <div><strong>Solicitante:</strong> <span id="sup-tck-solicitante">-</span></div>
                    <div><strong>Servicio:</strong> <span id="sup-tck-servicio">-</span></div>
                    <div><strong>Categoría:</strong> <span id="sup-tck-categoria">-</span></div>
                    <div><strong>Técnico actual:</strong> <span id="sup-tck-tecnico">-</span></div>
                </div>
                <div class="desc-asignacion-wrap">
                    <strong>Descripción:</strong>
                    <p id="sup-tck-descripcion">-</p>
                </div>
            </div>

            <!-- Panel de sugerencia asistida de triaje IA (solo bajo solicitud y confirmación humana) -->
            <div id="sup-ia-error" class="ia-error-banner oculto" role="alert"></div>
            <div id="sup-ia-sugerencia-box" class="ia-sugerencia-triaje oculto" aria-live="polite">
                <div class="ia-sugerencia-head">
                    <strong>Sugerencia de Triaje IA (TOTO)</strong>
                    <span class="ia-meta-chip" id="sup-ia-meta">-</span>
                </div>
                <div class="ia-sugerencia-grid">
                    <div><span class="meta-label">Servicio sugerido</span><strong id="sup-ia-servicio">-</strong></div>
                    <div><span class="meta-label">Categoría sugerida</span><strong id="sup-ia-categoria">-</strong></div>
                    <div><span class="meta-label">Prioridad sugerida</span><strong id="sup-ia-prioridad">-</strong></div>
                </div>
                <p class="ia-sugerencia-causa"><strong>Posible causa:</strong> <span id="sup-ia-causa">-</span></p>
                <div class="ia-fuentes-chips" id="sup-ia-fuentes"></div>
                <div class="ia-sugerencia-actions">
                    <button type="button" class="btn-secundario btn-sm-inline" id="btn-sup-aplicar-ia">Aplicar prioridad sugerida</button>
                    <span class="tarjeta-meta">La asignación solo se guarda cuando confirmes abajo.</span>
                </div>
            </div>

            <form action="{{ route('panel.tickets.asignar') }}" method="POST">
                @csrf
                <input type="hidden" name="ticket_id" id="sup-input-ticket-id" value="">

                <div class="grupo-input">
                    <label for="sup-id-tecnico">Técnico Asignado</label>
                    <select id="sup-id-tecnico" name="id_tecnico" required>
                        <option value="">Seleccionar técnico...</option>
                        @foreach ($tecnicos as $tec)
                            <option value="{{ $tec->id }}">{{ $tec->nombre_completo }}</option>
                        @endforeach
                    </select>
                </div>

                <div class="grupo-input">
                    <label for="sup-id-prioridad">Nivel de Prioridad</label>
                    <select id="sup-id-prioridad" name="id_prioridad" required>
                        @foreach ($prioridades->where('estado', 'Activo') as $prio)
                            <option value="{{ $prio->id }}" @selected((int) $prio->id === 2)>
                                {{ $prio->nivel }} (SLA {{ (int) $prio->tiempoResolucionHoras }}h)
                            </option>
                        @endforeach
                    </select>
                </div>

                <button type="submit" class="btn-primario">Confirmar Asignación</button>
            </form>
        </div>
    </div>

    <!-- Modal para devolver un ticket Resuelto -> En Atención con comentario obligatorio -->
    <dialog id="modal-devolver-ticket" class="panel-dialog">
        <h3>Devolver Ticket <span id="devolver-tck-codigo">TCK-0000</span> a Atención</h3>
        <p class="tarjeta-meta" style="margin-bottom: 12px;">Indica el motivo por el cual el ticket requiere revisión adicional del técnico asignado.</p>
        <form action="{{ route('panel.tickets.cerrar') }}" method="POST" id="form-devolver-ticket">
            @csrf
            <input type="hidden" name="ticket_id" id="devolver-ticket-id" value="">
            <input type="hidden" name="accion" value="devolver">
            <div class="grupo-input">
                <label for="devolver-comentario">Observación obligatoria (mín. 5 caracteres)</label>
                <textarea id="devolver-comentario" name="comentario" rows="3" minlength="5" maxlength="1000" required placeholder="Describe qué validación o ajuste falta antes de cerrar..."></textarea>
            </div>
            <div class="kb-acciones-cell" style="justify-content: flex-end; margin-top: 12px;">
                <button type="button" class="btn-secundario" onclick="document.getElementById('modal-devolver-ticket').close();">Cancelar</button>
                <button type="submit" class="btn-primario">Confirmar Devolución</button>
            </div>
        </form>
    </dialog>
</section>
