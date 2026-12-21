@php
    use App\Support\UiHelper;
@endphp
<section id="modulo-historial" class="vista-modulo vista-modulo--superficie oculto">
    <div class="modulo-header-centrado">
        <h2>Historial y Auditoría del Sistema</h2>
        <p class="modulo-subtitulo">Bitácora inmutable de cambios de estado y trazabilidad de consultas al Asistente IA.</p>
    </div>

    <div class="catalogo-tabs" role="tablist" aria-label="Tipo de auditoría">
        <button type="button" class="chip-filtro activo" data-auditoria-tab="auditoria-estados">Historial de Estados ({{ $historial->count() }})</button>
        <button type="button" class="chip-filtro" data-auditoria-tab="auditoria-ia">Auditoría de Evaluaciones IA ({{ $evaluacionesIa->count() }})</button>
    </div>

    <!-- PESTAÑA 1: HISTORIAL DE ESTADOS -->
    <div id="auditoria-estados" class="paso-vista">
        <div class="filtros-auditoria">
            <form id="form-filtros-auditoria" onsubmit="return false;" class="filtros-auditoria-grid">
                <input type="search" id="auditoria-texto" placeholder="Buscar por código, usuario o acción..." aria-label="Buscar en historial">
                <input type="date" id="auditoria-fecha-inicio" name="fecha_inicio" aria-label="Fecha inicio">
                <input type="date" id="auditoria-fecha-fin" name="fecha_fin" aria-label="Fecha fin">
                <button type="submit">Filtrar</button>
                <button type="button" class="btn-secundario" id="btn-limpiar-auditoria">Limpiar</button>
            </form>
        </div>

        <p class="tabla-scroll-hint" aria-hidden="true">← Desliza la tabla para ver más columnas →</p>

        <div class="tabla-contenedor">
            <table class="tabla-datos">
                <thead>
                    <tr>
                        <th>Fecha / Hora</th>
                        <th>Usuario / Técnico</th>
                        <th>Ticket</th>
                        <th>Acción Realizada</th>
                        <th>Transición de Estado</th>
                    </tr>
                </thead>
                <tbody id="tabla-auditoria">
                    @forelse ($historial as $h)
                        @php
                            $estAnt = $h->estadoAnterior?->nombre ?? 'Inicio';
                            $estNue = $h->estadoNuevo?->nombre ?? '';
                        @endphp
                        <tr>
                            <td class="celda-nowrap">{{ $h->hora_creacion?->format('Y-m-d H:i:s') ?? '' }}</td>
                            <td>{{ $h->usuarioAccion?->nombre_completo ?? 'Sistema' }}</td>
                            <td class="celda-nowrap"><strong>{{ $h->ticket?->codigo_ticket ?? '' }}</strong></td>
                            <td>{{ $h->comentario_cambio }}</td>
                            <td class="celda-nowrap">
                                <span class="badge-estado {{ UiHelper::claseEstado($estAnt) }}">{{ $estAnt }}</span>
                                <span aria-hidden="true"> → </span>
                                <span class="badge-estado {{ UiHelper::claseEstado($estNue) }}">{{ $estNue }}</span>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="5">Sin registros de historial recientes.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    <!-- PESTAÑA 2: AUDITORÍA DE EVALUACIONES IA (SOLO LECTURA, APPEND-ONLY) -->
    <div id="auditoria-ia" class="paso-vista oculto">
        <div class="mini-stats-strip">
            <span class="mini-stat-pill">Total consultas IA: <strong>{{ $iaTotalConsultas }}</strong></span>
            <span class="mini-stat-pill mini-stat-pill--info">Evaluadas: <strong>{{ $iaEvaluadas }}</strong></span>
            <span class="mini-stat-pill mini-stat-pill--ok">Aceptación técnica: <strong>{{ $iaTasaAceptacion !== null ? $iaTasaAceptacion . '%' : 'N/A' }}</strong></span>
            <span class="mini-stat-pill">Latencia prom.: <strong>{{ $iaLatenciaPromedioMs }} ms</strong></span>
        </div>

        <p class="tabla-scroll-hint" aria-hidden="true">← Desliza la tabla para ver más columnas →</p>

        <div class="tabla-contenedor">
            <table class="tabla-datos">
                <thead>
                    <tr>
                        <th>Fecha / Hora</th>
                        <th>Ticket / Caso</th>
                        <th>Usuario</th>
                        <th>Modo</th>
                        <th>Modelo</th>
                        <th>Latencia</th>
                        <th>Fuentes Citadas</th>
                        <th>Veredicto Humano</th>
                    </tr>
                </thead>
                <tbody id="tabla-auditoria-ia">
                    @forelse ($evaluacionesIa as $ev)
                        @php
                            $respJson = json_decode((string) $ev->respuesta_generada, true);
                            $citadas = is_array($respJson['fuentes_citadas'] ?? null) ? $respJson['fuentes_citadas'] : [];
                            $decision = (string) $ev->decision_tecnico;
                            $claseVeredicto = match ($decision) {
                                'aceptada' => 'badge-estado--resuelto',
                                'modificada' => 'badge-estado--proceso',
                                'descartada' => 'badge-estado--abierto',
                                default => 'badge-rol-tabla',
                            };
                        @endphp
                        <tr>
                            <td class="celda-nowrap">{{ $ev->horaCreacion?->format('Y-m-d H:i:s') ?? '' }}</td>
                            <td class="celda-nowrap">
                                <strong>{{ $ev->ticket?->codigo_ticket ?? ($ev->id_caso_experimento ? 'EXP-' . str_pad((string) $ev->id_caso_experimento, 3, '0', STR_PAD_LEFT) : '—') }}</strong>
                            </td>
                            <td>{{ $ev->tecnico?->nombre_completo ?? 'Experimento' }}</td>
                            <td class="celda-nowrap"><span class="badge-rol-tabla">{{ $ev->modo_evaluacion }}</span></td>
                            <td class="celda-nowrap"><code>{{ $ev->modelo_ia }}</code></td>
                            <td class="celda-nowrap">{{ (int) $ev->latencia_ms }} ms</td>
                            <td>
                                @if (! empty($citadas))
                                    {{ implode(', ', $citadas) }}
                                @else
                                    <span class="tarjeta-meta">Sin citas</span>
                                @endif
                            </td>
                            <td class="celda-nowrap">
                                <span class="badge-estado {{ $claseVeredicto }}">{{ ucfirst($decision) }}</span>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="8">Aún no existen evaluaciones IA registradas.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</section>
