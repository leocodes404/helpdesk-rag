@php
    use App\Support\UiHelper;

    if ($esSolicitante) {
        $cfg = [
            'subtitulo'       => 'Resumen de tus solicitudes registradas.',
            'cta_texto'       => 'Ver Mis Tickets',
            'label_abiertos'  => 'Pendientes / Abiertos',
            'label_proceso'   => 'En Atención',
            'label_resueltos' => 'Resueltos',
            'incluir_ia'      => false,
            'ids_admin'       => false,
        ];
    } elseif ($esSupervisor) {
        $cfg = [
            'subtitulo'       => 'Resumen de carga operativa y asignación de soporte.',
            'cta_texto'       => 'Ir a Bandeja',
            'label_abiertos'  => 'Por Asignar / Abiertos',
            'label_proceso'   => 'En Proceso',
            'label_resueltos' => 'Resueltos',
            'incluir_ia'      => true,
            'ids_admin'       => false,
        ];
    } elseif ($esTecnico) {
        $cfg = [
            'subtitulo'       => 'Resumen de incidencias asignadas para atención.',
            'cta_texto'       => 'Atender Tickets',
            'label_abiertos'  => 'Asignados Pendientes',
            'label_proceso'   => 'En Proceso',
            'label_resueltos' => 'Resueltos',
            'incluir_ia'      => true,
            'ids_admin'       => false,
        ];
    } else {
        $cfg = [
            'subtitulo'       => 'Resumen general del sistema de soporte (Laravel 12 MVC + RAG).',
            'cta_texto'       => 'Gestionar Bandeja',
            'label_abiertos'  => 'Tickets Abiertos',
            'label_proceso'   => 'En Proceso',
            'label_resueltos' => 'Resueltos',
            'incluir_ia'      => true,
            'ids_admin'       => true,
        ];
    }

    $recientes = $tickets->take(4);
    $moduloDestinoIa = ($esAdmin || $esSupervisor) ? 'modulo-historial' : 'modulo-tecnico';
@endphp

<section id="modulo-principal" class="vista-modulo">
    <div class="modulo-header-centrado">
        <h2><span id="saludo-dinamico">Bienvenido</span>, {{ $primerNombre }}</h2>
        <p class="modulo-subtitulo">{{ $cfg['subtitulo'] }}</p>
    </div>

    <div class="tarjetas-metricas" data-sortable-group="metricas">
        <div class="tarjeta tarjeta--abiertos tarjeta-interactiva" role="button" tabindex="0"
             draggable="true" data-card-key="abiertos" title="Clic para ver o arrastra para mover"
             data-goto-module="{{ $moduloTicketsPrincipal }}"
             data-filter-estado="abierto">
            <span class="drag-grip" aria-hidden="true">⋮⋮</span>
            <span class="tarjeta-icono" aria-hidden="true">
                <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                    <circle cx="12" cy="12" r="10"></circle>
                    <polyline points="12 6 12 12 16 14"></polyline>
                </svg>
            </span>
            <h3>{{ $cfg['label_abiertos'] }}</h3>
            <p class="cifra" @if ($cfg['ids_admin']) id="total-abiertos" @endif data-count="{{ $abiertos }}">{{ $abiertos }}</p>
            <span class="tarjeta-meta">{{ $pctAbiertos }}% · Ver lista →</span>
        </div>

        <div class="tarjeta tarjeta--proceso tarjeta-interactiva" role="button" tabindex="0"
             draggable="true" data-card-key="proceso" title="Clic para ver o arrastra para mover"
             data-goto-module="{{ $moduloTicketsPrincipal }}"
             data-filter-estado="proceso">
            <span class="drag-grip" aria-hidden="true">⋮⋮</span>
            <span class="tarjeta-icono" aria-hidden="true">
                <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                    <path d="M12 2v4M12 18v4M4.93 4.93l2.83 2.83M16.24 16.24l2.83 2.83M2 12h4M18 12h4M4.93 19.07l2.83-2.83M16.24 7.76l2.83-2.83"></path>
                </svg>
            </span>
            <h3>{{ $cfg['label_proceso'] }}</h3>
            <p class="cifra" @if ($cfg['ids_admin']) id="total-proceso" @endif data-count="{{ $enProceso }}">{{ $enProceso }}</p>
            <span class="tarjeta-meta">{{ $pctProceso }}% · Ver lista →</span>
        </div>

        <div class="tarjeta tarjeta--resueltos tarjeta-interactiva" role="button" tabindex="0"
             draggable="true" data-card-key="resueltos" title="Clic para ver o arrastra para mover"
             data-goto-module="{{ $moduloTicketsPrincipal }}"
             data-filter-estado="resuelto">
            <span class="drag-grip" aria-hidden="true">⋮⋮</span>
            <span class="tarjeta-icono" aria-hidden="true">
                <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                    <path d="M22 11.08V12a10 10 0 1 1-5.93-9.14"></path>
                    <polyline points="22 4 12 14.01 9 11.01"></polyline>
                </svg>
            </span>
            <h3>{{ $cfg['label_resueltos'] }}</h3>
            <p class="cifra" @if ($cfg['ids_admin']) id="total-resueltos" @endif data-count="{{ $resueltos }}">{{ $resueltos }}</p>
            <span class="tarjeta-meta">{{ $pctResueltos }}% · Ver lista →</span>
        </div>

        @if ($cfg['incluir_ia'])
        <div class="tarjeta tarjeta--ia tarjeta-interactiva" role="button" tabindex="0"
             draggable="true" data-card-key="ia" title="Métricas reales de Evaluaciones IA"
             data-goto-module="{{ $moduloDestinoIa }}">
            <span class="drag-grip" aria-hidden="true">⋮⋮</span>
            <span class="tarjeta-icono" aria-hidden="true">
                <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                    <path d="m12 3-1.9 5.8a2 2 0 0 1-1.3 1.3L3 12l5.8 1.9a2 2 0 0 1 1.3 1.3L12 21l1.9-5.8a2 2 0 0 1 1.3-1.3L21 12l-5.8-1.9a2 2 0 0 1-1.3-1.3L12 3Z"></path>
                </svg>
            </span>
            <h3>Asistente RAG</h3>
            @if ($iaTasaAceptacion !== null)
                <p class="cifra" id="metrica-ia" data-count="{{ $iaTasaAceptacion }}" data-suffix="%">{{ $iaTasaAceptacion }}%</p>
                <span class="tarjeta-meta">{{ $iaTotalConsultas }} consultas · {{ $iaLatenciaPromedioMs }} ms prom.</span>
            @elseif ($iaTotalConsultas > 0)
                <p class="cifra" id="metrica-ia" data-count="{{ $iaTotalConsultas }}">{{ $iaTotalConsultas }}</p>
                <span class="tarjeta-meta">consultas · {{ $iaLatenciaPromedioMs }} ms prom.</span>
            @else
                <p class="cifra" id="metrica-ia" style="font-size: 1.25rem;">0 consultas</p>
                <span class="tarjeta-meta">Sin evaluaciones IA aún</span>
            @endif
        </div>
        @endif
    </div>

    <div class="principal-dashboard-grid">
        <div class="principal-resumen-card">
            <div class="principal-resumen-top">
                <div>
                    <h3>Actividad Reciente ({{ $totalTickets }} total)</h3>
                    <p class="resumen-subtitulo">Distribución en vivo y últimos tickets registrados</p>
                </div>
                <button type="button" class="btn-secundario" data-goto-module="{{ $moduloTicketsPrincipal }}">
                    {{ $cfg['cta_texto'] }} →
                </button>
            </div>

            <div class="barra-distribucion" aria-label="Proporción de tickets por estado">
                @if ($totalTickets > 0)
                    <div class="barra-seg barra-seg--abiertos" style="width: {{ $pctAbiertos }}%;" title="Abiertos: {{ $pctAbiertos }}%"></div>
                    <div class="barra-seg barra-seg--proceso" style="width: {{ $pctProceso }}%;" title="En Proceso: {{ $pctProceso }}%"></div>
                    <div class="barra-seg barra-seg--resueltos" style="width: {{ $pctResueltos }}%;" title="Resueltos: {{ $pctResueltos }}%"></div>
                @else
                    <div class="barra-seg barra-seg--proceso" style="width: 100%; opacity: 0.2;"></div>
                @endif
            </div>

            <div class="leyenda-distribucion">
                <span><i class="dot-leyenda dot-abiertos"></i>Abiertos: <strong>{{ $abiertos }}</strong> ({{ $pctAbiertos }}%)</span>
                <span><i class="dot-leyenda dot-proceso"></i>En Proceso: <strong>{{ $enProceso }}</strong> ({{ $pctProceso }}%)</span>
                <span><i class="dot-leyenda dot-resueltos"></i>Resueltos: <strong>{{ $resueltos }}</strong> ({{ $pctResueltos }}%)</span>
            </div>

            @if ($recientes->isNotEmpty())
                <div class="lista-recientes">
                    @foreach ($recientes as $t)
                        @php
                            $estadoTxt = (string) ($t->estado?->nombre ?? 'Registrado');
                            $prioTxt = (string) ($t->prioridad?->nivel ?? '');
                        @endphp
                        <div class="item-reciente" role="button" tabindex="0"
                             data-goto-module="{{ $moduloTicketsPrincipal }}">
                            <div class="item-reciente-info">
                                <div class="item-reciente-top-row">
                                    <span class="item-reciente-codigo">{{ $t->codigo_ticket }}</span>
                                    @if ($prioTxt !== '')
                                        <span class="badge-prio {{ UiHelper::clasePrioridad($prioTxt) }}">{{ $prioTxt }}</span>
                                    @endif
                                </div>
                                <span class="item-reciente-titulo">{{ $t->titulo ?: ($t->servicio?->nombre ?? 'Incidencia') }}</span>
                                <span class="item-reciente-sub">{{ $t->servicio?->nombre ?? '' }} · {{ $t->horaCreacion?->format('Y-m-d H:i:s') ?? '' }}</span>
                            </div>
                            <span class="badge-estado {{ UiHelper::claseEstado($estadoTxt) }}">
                                {{ $estadoTxt }}
                            </span>
                        </div>
                    @endforeach
                </div>
            @else
                <div class="estado-vacio-recientes">
                    <img src="{{ UiHelper::asset('assets/img/robot-cuerpo-completo.png') }}" alt="TOTO esperando tickets" class="empty-mascot">
                    No hay tickets registrados todavía para mostrar actividad reciente.
                </div>
            @endif
        </div>

        <aside class="principal-panel-lateral">
            <div class="panel-lateral-card">
                <h3>Estado Operativo</h3>
                <div class="mini-kpi-grid">
                    <div class="mini-kpi-item">
                        <span class="mini-kpi-label">Tasa de resolución</span>
                        <strong class="mini-kpi-val">{{ $tasaResolucion }}%</strong>
                    </div>
                    @if ($esAdmin || $esSupervisor)
                        <div class="mini-kpi-item">
                            <span class="mini-kpi-label">Sin asignar</span>
                            <strong class="mini-kpi-val">{{ $sinAsignarCount }}</strong>
                        </div>
                        <div class="mini-kpi-item">
                            <span class="mini-kpi-label">Artículos KB</span>
                            <strong class="mini-kpi-val">{{ $articulosConocimiento->where('estado', 1)->count() }}</strong>
                        </div>
                        <div class="mini-kpi-item">
                            <span class="mini-kpi-label">{{ $esAdmin ? 'Usuarios activos' : 'Técnicos activos' }}</span>
                            <strong class="mini-kpi-val">{{ $esAdmin ? $usuariosActivosCount : $tecnicos->count() }}</strong>
                        </div>
                    @else
                        <div class="mini-kpi-item">
                            <span class="mini-kpi-label">Total asignados</span>
                            <strong class="mini-kpi-val">{{ $totalTickets }}</strong>
                        </div>
                    @endif
                </div>
            </div>

            @if (! empty($conteoPrioridad))
                <div class="panel-lateral-card">
                    <h3>Tickets por Prioridad</h3>
                    <div class="prio-barras-lista">
                        @foreach ($conteoPrioridad as $pNombre => $pCant)
                            @php $pPct = $totalTickets > 0 ? round(($pCant / $totalTickets) * 100) : 0; @endphp
                            <div class="prio-barra-item">
                                <div class="prio-barra-head">
                                    <span class="badge-prio {{ UiHelper::clasePrioridad((string) $pNombre) }}">{{ $pNombre }}</span>
                                    <span class="prio-barra-num">{{ (int) $pCant }} ({{ $pPct }}%)</span>
                                </div>
                                <div class="prio-barra-track">
                                    <div class="prio-barra-fill {{ UiHelper::clasePrioridad((string) $pNombre) }}" style="width: {{ $pPct }}%;"></div>
                                </div>
                            </div>
                        @endforeach
                    </div>
                </div>
            @endif

            <div class="panel-lateral-card">
                <h3>Accesos Rápidos</h3>
                <div class="accesos-rapidos-grid">
                    @if ($esAdmin)
                        <button type="button" class="btn-acceso-rapido" data-goto-module="modulo-supervisor">Asignar Tickets</button>
                        <button type="button" class="btn-acceso-rapido" data-goto-module="modulo-tecnico">Atender con RAG</button>
                        <button type="button" class="btn-acceso-rapido" data-goto-module="modulo-conocimiento">Base Conocimiento</button>
                        <button type="button" class="btn-acceso-rapido" data-goto-module="modulo-usuarios">Usuarios y Roles</button>
                    @elseif ($esTecnico)
                        <button type="button" class="btn-acceso-rapido" data-goto-module="modulo-tecnico" data-filter-estado="abierto">Pendientes</button>
                        <button type="button" class="btn-acceso-rapido" data-goto-module="modulo-tecnico" data-filter-estado="proceso">En Atención</button>
                        <button type="button" class="btn-acceso-rapido" data-goto-module="modulo-conocimiento">Base Conocimiento</button>
                        <a href="{{ route('ticket.seguimiento') }}" class="btn-acceso-rapido">Seguimiento Público</a>
                    @elseif ($esSupervisor)
                        <button type="button" class="btn-acceso-rapido" data-goto-module="modulo-supervisor">Bandeja Global</button>
                        <button type="button" class="btn-acceso-rapido" data-goto-module="modulo-conocimiento">Base Conocimiento</button>
                        <button type="button" class="btn-acceso-rapido" data-goto-module="modulo-historial">Auditoría IA</button>
                    @else
                        <a href="{{ route('ticket.create') }}" class="btn-acceso-rapido">Nuevo Ticket</a>
                        <a href="{{ route('ticket.seguimiento') }}" class="btn-acceso-rapido">Consultar Ticket</a>
                    @endif
                </div>
            </div>
        </aside>
    </div>

    <div class="principal-footer-links">
        <a href="{{ route('ticket.create') }}" class="btn-secundario">Registrar Ticket</a>
        <a href="{{ route('ticket.seguimiento') }}" class="btn-secundario">Seguimiento Público</a>
    </div>
</section>

@if ($esSolicitante)
<section id="modulo-mis-tickets" class="vista-modulo vista-modulo--superficie oculto">
    <div class="modulo-header-centrado">
        <h2>Mis Tickets Registrados</h2>
        <p class="modulo-subtitulo">Filtra por estado o busca por código, servicio o asunto en tiempo real.</p>
    </div>

    <div class="barra-filtros-tabla" data-tabla-filtro="tabla-tickets-solicitante">
        <div class="chips-filtro" role="group" aria-label="Filtrar por estado">
            <button type="button" class="chip-filtro activo" data-estado="todos">Todos</button>
            <button type="button" class="chip-filtro" data-estado="abierto">Abiertos</button>
            <button type="button" class="chip-filtro" data-estado="proceso">En Proceso</button>
            <button type="button" class="chip-filtro" data-estado="resuelto">Resueltos</button>
        </div>
        <div class="buscador-tabla-wrap">
            <input type="search" class="input-filtro-tabla" placeholder="Filtrar mis tickets...">
            <span class="contador-filas">0 de 0</span>
        </div>
    </div>
    <p class="tabla-scroll-hint" aria-hidden="true">← Desliza la tabla para ver más columnas →</p>

    <div class="tabla-contenedor">
        <table class="tabla-datos">
            <thead>
                <tr>
                    <th>Código</th>
                    <th>Fecha</th>
                    <th>Servicio</th>
                    <th>Categoría</th>
                    <th>Asunto</th>
                    <th>Estado</th>
                </tr>
            </thead>
            <tbody id="tabla-tickets-solicitante">
                @forelse ($tickets as $t)
                    @php $estadoTxt = (string) ($t->estado?->nombre ?? ''); @endphp
                    <tr data-ticket-row data-estado="{{ $estadoTxt }}">
                        <td><strong>{{ $t->codigo_ticket }}</strong></td>
                        <td>{{ $t->horaCreacion?->format('Y-m-d H:i') ?? '' }}</td>
                        <td>{{ $t->servicio?->nombre ?? '' }}</td>
                        <td>{{ $t->categoria?->nombre ?? '' }}</td>
                        <td>{{ $t->titulo }}</td>
                        <td><span class="badge-estado {{ UiHelper::claseEstado($estadoTxt) }}">{{ $estadoTxt }}</span></td>
                    </tr>
                @empty
                    <tr><td colspan="6">No tienes tickets registrados aún.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
</section>
@endif
