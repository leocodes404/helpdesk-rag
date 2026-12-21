@php
    $m = $metricasExperimento ?? [];
    $mSin = $m['sin_rag'] ?? [];
    $mCon = $m['con_rag'] ?? [];
    $totalCasosExp = (int) ($m['total_casos'] ?? $casosExperimento->count());
    $ambosEjecutados = (int) ($m['casos_ambos_ejecutados'] ?? 0);
    $ambosCalificados = (int) ($m['casos_ambos_calificados'] ?? 0);
    $pctProgreso = $totalCasosExp > 0 ? (int) round(($ambosEjecutados / $totalCasosExp) * 100) : 0;

    $fmtPct = static fn ($val): string => $val === null ? '—' : number_format((float) $val, 1) . '%';
    $fmtMs = static fn ($val): string => ((int) $val) > 0 ? ((int) $val) . ' ms' : '—';
@endphp

<section id="modulo-experimento" class="vista-modulo vista-modulo--superficie oculto">
    <div class="modulo-header-centrado">
        <h2>Experimento Controlado RAG (50 Casos)</h2>
        <p class="modulo-subtitulo">
            Evaluación comparativa entre <strong>Enfoque A (Línea Base <code>sin_rag</code>)</strong> y <strong>Enfoque B (HelpDesk RAG <code>con_rag</code>)</strong> bajo el mismo modelo y rúbrica humana.
        </p>
    </div>

    <!-- BLOQUE 1: PROGRESO + EXPORTACIÓN + 4 TARJETAS COMPARATIVAS -->
    <div class="exp-barra-progreso-card">
        <div class="exp-progreso-top">
            <div>
                <strong>Avance del banco experimental</strong>
                <p class="resumen-subtitulo" id="exp-resumen-progreso">
                    Ejecutados (ambos modos): <strong id="exp-cnt-ejecutados">{{ $ambosEjecutados }} / {{ $totalCasosExp }}</strong> ·
                    Calificados con rúbrica: <strong id="exp-cnt-calificados">{{ $ambosCalificados }} / {{ $totalCasosExp }}</strong>
                </p>
            </div>
            <div style="display: flex; gap: 8px; flex-wrap: wrap; align-items: center;">
                <a href="{{ route('panel.experimento.csv') }}" class="btn-primario btn-sm-inline">Exportar resultados (CSV)</a>
            </div>
        </div>
        <div class="barra-distribucion" aria-label="Progreso de casos ejecutados">
            <div class="barra-seg barra-seg--resueltos" id="exp-progreso-fill" style="width: {{ $pctProgreso }}%;"></div>
        </div>
        <p class="tarjeta-meta" style="margin: 8px 0 0;">
            Tip para lote completo sin timeout: ejecuta en consola <code>php artisan experimento:ejecutar --modo=ambos --pausa=4 --solo-pendientes</code>.
        </p>
    </div>

    <div class="exp-kpi-grid">
        <div class="exp-kpi-card">
            <span class="meta-label">Exactitud de Clasificación</span>
            <div class="exp-kpi-compare">
                <div class="exp-kpi-col">
                    <small>Sin RAG</small>
                    <strong id="exp-kpi-exact-sin">{{ $fmtPct($mSin['exactitud_global_pct'] ?? null) }}</strong>
                    <span class="tarjeta-meta" id="exp-kpi-exact-sin-sub">Cat {{ $fmtPct($mSin['exactitud_categoria_pct'] ?? null) }} · Prio {{ $fmtPct($mSin['exactitud_prioridad_pct'] ?? null) }}</span>
                </div>
                <div class="exp-kpi-col exp-kpi-col--rag">
                    <small>Con RAG</small>
                    <strong id="exp-kpi-exact-con">{{ $fmtPct($mCon['exactitud_global_pct'] ?? null) }}</strong>
                    <span class="tarjeta-meta" id="exp-kpi-exact-con-sub">Cat {{ $fmtPct($mCon['exactitud_categoria_pct'] ?? null) }} · Prio {{ $fmtPct($mCon['exactitud_prioridad_pct'] ?? null) }}</span>
                </div>
            </div>
        </div>

        <div class="exp-kpi-card">
            <span class="meta-label">Fidelidad / Alucinación</span>
            <div class="exp-kpi-compare">
                <div class="exp-kpi-col">
                    <small>Sin RAG</small>
                    <strong id="exp-kpi-fid-sin">{{ $fmtPct($mSin['fidelidad_pct'] ?? null) }}</strong>
                    <span class="tarjeta-meta" id="exp-kpi-alu-sin">Alucinación: {{ $fmtPct($mSin['alucinacion_pct'] ?? null) }}</span>
                </div>
                <div class="exp-kpi-col exp-kpi-col--rag">
                    <small>Con RAG</small>
                    <strong id="exp-kpi-fid-con">{{ $fmtPct($mCon['fidelidad_pct'] ?? null) }}</strong>
                    <span class="tarjeta-meta" id="exp-kpi-alu-con">Alucinación: {{ $fmtPct($mCon['alucinacion_pct'] ?? null) }}</span>
                </div>
            </div>
        </div>

        <div class="exp-kpi-card">
            <span class="meta-label">Tasa de Aceptación Técnica</span>
            <div class="exp-kpi-compare">
                <div class="exp-kpi-col">
                    <small>Sin RAG</small>
                    <strong id="exp-kpi-acep-sin">{{ $fmtPct($mSin['tasa_aceptacion_pct'] ?? null) }}</strong>
                    <span class="tarjeta-meta" id="exp-kpi-acep-sin-sub">{{ ($mSin['decisiones']['aceptada'] ?? 0) }} acep · {{ ($mSin['decisiones']['modificada'] ?? 0) }} mod · {{ ($mSin['decisiones']['descartada'] ?? 0) }} desc</span>
                </div>
                <div class="exp-kpi-col exp-kpi-col--rag">
                    <small>Con RAG</small>
                    <strong id="exp-kpi-acep-con">{{ $fmtPct($mCon['tasa_aceptacion_pct'] ?? null) }}</strong>
                    <span class="tarjeta-meta" id="exp-kpi-acep-con-sub">{{ ($mCon['decisiones']['aceptada'] ?? 0) }} acep · {{ ($mCon['decisiones']['modificada'] ?? 0) }} mod · {{ ($mCon['decisiones']['descartada'] ?? 0) }} desc</span>
                </div>
            </div>
        </div>

        <div class="exp-kpi-card">
            <span class="meta-label">Latencia Promedio (ms)</span>
            <div class="exp-kpi-compare">
                <div class="exp-kpi-col">
                    <small>Sin RAG</small>
                    <strong id="exp-kpi-lat-sin">{{ $fmtMs($mSin['latencia']['promedio'] ?? 0) }}</strong>
                    <span class="tarjeta-meta" id="exp-kpi-lat-sin-sub">Med {{ $fmtMs($mSin['latencia']['mediana'] ?? 0) }}</span>
                </div>
                <div class="exp-kpi-col exp-kpi-col--rag">
                    <small>Con RAG</small>
                    <strong id="exp-kpi-lat-con">{{ $fmtMs($mCon['latencia']['promedio'] ?? 0) }}</strong>
                    <span class="tarjeta-meta" id="exp-kpi-lat-con-sub">Med {{ $fmtMs($mCon['latencia']['mediana'] ?? 0) }}</span>
                </div>
            </div>
        </div>
    </div>

    <!-- BLOQUE 2: COMPARATIVA POR SERVICIO -->
    <div class="exp-bloque-card">
        <div class="catalogo-lista-head">
            <h3>Comparativa de Desempeño por Servicio</h3>
            <span class="mini-stat-pill">{{ count($m['por_servicio'] ?? []) }} servicios evaluados</span>
        </div>
        <div class="tabla-contenedor">
            <table class="tabla-datos">
                <thead>
                    <tr>
                        <th>Servicio</th>
                        <th>Casos</th>
                        <th>Ejecutados (Sin / Con)</th>
                        <th>Exactitud (Sin / Con)</th>
                        <th>Fidelidad (Sin / Con)</th>
                        <th>Latencia Prom. (Sin / Con)</th>
                    </tr>
                </thead>
                <tbody id="tabla-exp-servicios">
                    @foreach (($m['por_servicio'] ?? []) as $filaSrv)
                        <tr>
                            <td><strong>{{ $filaSrv['servicio'] }}</strong></td>
                            <td class="celda-nowrap">{{ $filaSrv['total_casos'] }}</td>
                            <td class="celda-nowrap">{{ $filaSrv['sin_rag']['ejecutados'] }} / {{ $filaSrv['con_rag']['ejecutados'] }}</td>
                            <td class="celda-nowrap">{{ $fmtPct($filaSrv['sin_rag']['exactitud_global_pct']) }} / <strong>{{ $fmtPct($filaSrv['con_rag']['exactitud_global_pct']) }}</strong></td>
                            <td class="celda-nowrap">{{ $fmtPct($filaSrv['sin_rag']['fidelidad_pct']) }} / <strong>{{ $fmtPct($filaSrv['con_rag']['fidelidad_pct']) }}</strong></td>
                            <td class="celda-nowrap">{{ $fmtMs($filaSrv['sin_rag']['latencia']['promedio']) }} / {{ $fmtMs($filaSrv['con_rag']['latencia']['promedio']) }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </div>

    <!-- BLOQUE 3: BANCO DE 50 CASOS SINTÉTICOS -->
    <div class="exp-bloque-card">
        <div class="catalogo-lista-head">
            <h3>Banco de Casos Sintéticos (EXP-001 a EXP-050)</h3>
            <span class="contador-filas" id="exp-contador-casos">{{ $casosExperimento->count() }} de {{ $casosExperimento->count() }}</span>
        </div>

        <div id="exp-error-global" class="ia-error-banner oculto" role="alert"></div>

        <div class="exp-filtros-barra" id="exp-filtros-barra">
            <div class="chips-filtro" role="group" aria-label="Filtrar casos por estado">
                <button type="button" class="chip-filtro activo" data-exp-estado="todos">Todos</button>
                <button type="button" class="chip-filtro" data-exp-estado="pendiente">Pendientes</button>
                <button type="button" class="chip-filtro" data-exp-estado="ejecutado">Ejecutados</button>
                <button type="button" class="chip-filtro" data-exp-estado="calificado">Calificados</button>
            </div>
            <select id="exp-filtro-servicio" aria-label="Filtrar casos por servicio">
                <option value="">Todos los servicios</option>
                @foreach (($m['por_servicio'] ?? []) as $filaSrv)
                    <option value="{{ $filaSrv['id_servicio'] }}">{{ $filaSrv['servicio'] }} ({{ $filaSrv['total_casos'] }})</option>
                @endforeach
            </select>
            <input type="search" id="exp-filtro-texto" class="input-filtro-tabla" placeholder="Buscar código EXP o título...">
        </div>

        <p class="tabla-scroll-hint" aria-hidden="true">← Desliza la tabla para ver más columnas →</p>

        <div class="tabla-contenedor">
            <table class="tabla-datos">
                <thead>
                    <tr>
                        <th>Código</th>
                        <th>Caso y Clasificación Esperada</th>
                        <th>Sin RAG</th>
                        <th>Con RAG</th>
                        <th>Rúbrica</th>
                        <th>Acciones</th>
                    </tr>
                </thead>
                <tbody id="tabla-exp-casos">
                    @foreach ($casosExperimento as $caso)
                        @php
                            $cJs = $casosExperimentoJs[(int) $caso->id] ?? [];
                            $evS = $cJs['sin_rag'] ?? null;
                            $evC = $cJs['con_rag'] ?? null;
                            $tieneAmbos = $evS && $evC;
                            $calificadosAmbos = $tieneAmbos && $evS['es_fiel'] !== null && $evC['es_fiel'] !== null;
                            $estadoFila = $calificadosAmbos ? 'calificado' : (($evS || $evC) ? 'ejecutado' : 'pendiente');
                        @endphp
                        <tr data-exp-row
                            data-caso-id="{{ $caso->id }}"
                            data-servicio-id="{{ (int) $caso->id_servicio_esperado }}"
                            data-exp-estado-fila="{{ $estadoFila }}">
                            <td class="celda-nowrap"><strong>{{ $caso->codigo_caso }}</strong></td>
                            <td>
                                <div class="celda-titulo">{{ $caso->titulo }}</div>
                                <div class="celda-sub">
                                    {{ $caso->servicioEsperado?->nombre ?? '' }} · {{ $caso->categoriaEsperada?->nombre ?? '' }} ·
                                    <strong>{{ $caso->prioridadEsperada?->nivel ?? '' }}</strong>
                                    @if ($caso->articuloEsperado)
                                        · <code>KB-{{ str_pad((string) $caso->articuloEsperado->id, 2, '0', STR_PAD_LEFT) }}</code>
                                    @endif
                                </div>
                            </td>
                            <td class="celda-nowrap" data-col-sin-rag>
                                @if ($evS)
                                    <span class="badge-estado {{ $evS['clasificacion_correcta'] ? 'badge-estado--resuelto' : 'badge-estado--proceso' }}">
                                        {{ $evS['latencia_ms'] }} ms
                                    </span>
                                @else
                                    <span class="tarjeta-meta">Pendiente</span>
                                @endif
                            </td>
                            <td class="celda-nowrap" data-col-con-rag>
                                @if ($evC)
                                    <span class="badge-estado {{ $evC['clasificacion_correcta'] ? 'badge-estado--resuelto' : 'badge-estado--proceso' }}">
                                        {{ $evC['latencia_ms'] }} ms
                                    </span>
                                @else
                                    <span class="tarjeta-meta">Pendiente</span>
                                @endif
                            </td>
                            <td class="celda-nowrap" data-col-rubrica>
                                @if ($calificadosAmbos)
                                    <span class="badge-estado badge-estado--resuelto">Calificado</span>
                                @elseif ($evS || $evC)
                                    <span class="badge-estado badge-estado--proceso">Por calificar</span>
                                @else
                                    <span class="tarjeta-meta">—</span>
                                @endif
                            </td>
                            <td class="celda-nowrap">
                                <div class="kb-acciones-cell">
                                    <button type="button" class="btn-abrir-asignacion btn-sm-inline btn-exp-ejecutar" data-caso-id="{{ $caso->id }}">
                                        {{ $tieneAmbos ? 'Re-ejecutar' : 'Ejecutar caso' }}
                                    </button>
                                    <button type="button" class="btn-secundario btn-sm-inline btn-exp-comparar" data-caso-id="{{ $caso->id }}">
                                        Comparar y calificar
                                    </button>
                                </div>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </div>
</section>

<!-- MODAL COMPARATIVO LADO A LADO (ENFOQUE A sin_rag VS ENFOQUE B con_rag) -->
<dialog id="modal-exp-comparar" class="panel-dialog panel-dialog--xl">
    <div class="kb-modal-head">
        <div>
            <span class="ticket-codigo-pill" id="exp-modal-codigo">EXP-001</span>
            <span class="badge-rol-tabla" id="exp-modal-servicio">Servicio</span>
            <span class="kb-version-pill" id="exp-modal-kb">KB-01</span>
        </div>
        <button type="button" class="panel-alerta-cerrar" onclick="document.getElementById('modal-exp-comparar').close();" aria-label="Cerrar comparativa">&times;</button>
    </div>

    <h3 id="exp-modal-titulo" style="margin: 10px 0 6px;">Título del caso</h3>
    <p id="exp-modal-descripcion" class="exp-modal-desc"></p>

    <div class="exp-patron-esperado">
        <div class="exp-patron-meta">
            <span><strong>Categoría esperada:</strong> <span id="exp-modal-cat-esp">-</span></span>
            <span><strong>Prioridad esperada:</strong> <span id="exp-modal-prio-esp">-</span></span>
        </div>
        <p style="margin: 6px 0 0; font-size: 0.85rem;"><strong>Solución patrón esperada:</strong> <span id="exp-modal-sol-esp">-</span></p>
    </div>

    <div id="exp-modal-error" class="ia-error-banner oculto" role="alert"></div>

    <div style="display: flex; justify-content: flex-end; margin-bottom: 12px;">
        <button type="button" class="btn-primario btn-sm-inline" id="btn-exp-modal-ejecutar">Ejecutar ambos modos ahora (Sin RAG + Con RAG)</button>
    </div>

    <div class="exp-compare-grid">
        @foreach (['sin_rag' => 'Enfoque A: Línea Base (sin_rag)', 'con_rag' => 'Enfoque B: HelpDesk RAG (con_rag)'] as $modoKey => $modoTitulo)
            <div class="exp-compare-col {{ $modoKey === 'con_rag' ? 'exp-compare-col--rag' : '' }}" data-exp-col="{{ $modoKey }}">
                <div class="exp-compare-col-head">
                    <h4>{{ $modoTitulo }}</h4>
                    <span class="ia-meta-chip" id="exp-{{ $modoKey }}-meta">Sin ejecutar</span>
                </div>

                <div id="exp-{{ $modoKey }}-vacio" class="tarjeta-meta" style="padding: 16px 0;">
                    Aún no se ha ejecutado este modo para el caso seleccionado.
                </div>

                <div id="exp-{{ $modoKey }}-body" class="oculto">
                    <div class="exp-sug-row">
                        <span><strong>Categoría:</strong> <span id="exp-{{ $modoKey }}-cat">-</span></span>
                        <span><strong>Prioridad:</strong> <span id="exp-{{ $modoKey }}-prio">-</span></span>
                        <span class="badge-estado" id="exp-{{ $modoKey }}-clf-badge">-</span>
                    </div>

                    <p class="exp-lbl-mini">Posible causa</p>
                    <div class="caja-propuesta" id="exp-{{ $modoKey }}-causa"></div>

                    <p class="exp-lbl-mini">Pasos propuestos</p>
                    <ol class="ia-pasos-lista" id="exp-{{ $modoKey }}-pasos"></ol>

                    @if ($modoKey === 'con_rag')
                        <p class="exp-lbl-mini">Fuentes citadas (Base de Conocimiento)</p>
                        <div class="ia-fuentes-chips" id="exp-con_rag-fuentes" style="margin-bottom: 10px;"></div>
                    @endif

                    <form class="exp-rubrica-form" data-rubrica-modo="{{ $modoKey }}">
                        <p class="exp-lbl-mini" style="margin-top: 10px;">Rúbrica de evaluación humana</p>
                        <div class="exp-checks-grid">
                            <label class="exp-check-item">
                                <input type="checkbox" name="cumple_manual" id="exp-{{ $modoKey }}-cumple">
                                <span>Cumple manual institucional</span>
                            </label>
                            <label class="exp-check-item">
                                <input type="checkbox" name="sin_alucinacion" id="exp-{{ $modoKey }}-sinalu">
                                <span>Sin alucinación</span>
                            </label>
                            <label class="exp-check-item">
                                <input type="checkbox" name="resuelve_caso" id="exp-{{ $modoKey }}-resuelve">
                                <span>Resuelve el caso</span>
                            </label>
                        </div>

                        <div class="grupo-input" style="margin-top: 10px;">
                            <label for="exp-{{ $modoKey }}-decision">Veredicto técnico</label>
                            <select name="decision_tecnico" id="exp-{{ $modoKey }}-decision" required>
                                <option value="aceptada">Aceptada</option>
                                <option value="modificada">Modificada</option>
                                <option value="descartada">Descartada</option>
                            </select>
                        </div>

                        <div class="grupo-input">
                            <label for="exp-{{ $modoKey }}-comentario">Comentario evaluador (opcional)</label>
                            <input type="text" name="comentario_evaluador" id="exp-{{ $modoKey }}-comentario" maxlength="1000" placeholder="Observación breve de la rúbrica...">
                        </div>

                        <button type="submit" class="btn-primario btn-sm-inline" style="width: 100%;">Guardar calificación</button>
                        <div class="ia-veredicto-pill oculto" id="exp-{{ $modoKey }}-status"></div>
                    </form>
                </div>
            </div>
        @endforeach
    </div>
</dialog>
