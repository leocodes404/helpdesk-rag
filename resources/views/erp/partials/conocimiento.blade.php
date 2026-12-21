@php
    $puedeEditarKb = $esAdmin || $esSupervisor;
    $kbVigentes = $articulosConocimiento->where('estado', 1)->count();
    $kbInactivos = $articulosConocimiento->count() - $kbVigentes;
    $etiquetasTipo = [
        'manual' => 'Manual',
        'procedimiento' => 'Procedimiento',
        'faq' => 'FAQ',
        'solucion_previa' => 'Solución previa',
    ];
@endphp

<section id="modulo-conocimiento" class="vista-modulo vista-modulo--superficie oculto">
    <div class="modulo-header-centrado">
        <h2>Base de Conocimiento Institucional</h2>
        <p class="modulo-subtitulo">
            {{ $puedeEditarKb
                ? 'Gestiona manuales, procedimientos y FAQs versionados que alimentan al Asistente RAG.'
                : 'Consulta manuales, procedimientos y guías técnicas vigentes de soporte TI (solo lectura).' }}
        </p>
    </div>

    <div class="paso-acciones-top">
        <div class="mini-stats-strip" style="margin-bottom: 0;">
            <span class="mini-stat-pill">Total: <strong>{{ $articulosConocimiento->count() }}</strong></span>
            <span class="mini-stat-pill mini-stat-pill--ok">Vigentes: <strong>{{ $kbVigentes }}</strong></span>
            @if ($puedeEditarKb)
                <span class="mini-stat-pill mini-stat-pill--warn">Inactivos: <strong>{{ $kbInactivos }}</strong></span>
            @endif
        </div>

        @if ($puedeEditarKb)
            <button type="button" class="btn-primario" id="btn-nuevo-articulo-kb">+ Nuevo Artículo</button>
        @endif
    </div>

    <div class="kb-filtros-barra" id="kb-filtros-barra">
        <input type="search" id="kb-filtro-texto" class="input-filtro-tabla" placeholder="Buscar por código KB, título, palabras clave o contenido...">
        <select id="kb-filtro-categoria" aria-label="Filtrar por categoría">
            <option value="">Todas las categorías</option>
            @foreach ($categorias as $cat)
                <option value="{{ $cat->id }}">{{ $cat->nombre }}</option>
            @endforeach
        </select>
        <select id="kb-filtro-tipo" aria-label="Filtrar por tipo de recurso">
            <option value="">Todos los tipos</option>
            @foreach ($etiquetasTipo as $tipoVal => $tipoTxt)
                <option value="{{ $tipoVal }}">{{ $tipoTxt }}</option>
            @endforeach
        </select>
        @if ($puedeEditarKb)
            <select id="kb-filtro-estado" aria-label="Filtrar por estado">
                <option value="">Todos los estados</option>
                <option value="1">Vigentes</option>
                <option value="0">Inactivos</option>
            </select>
        @endif
        <span class="contador-filas" id="kb-contador-filas">{{ $articulosConocimiento->count() }} de {{ $articulosConocimiento->count() }}</span>
    </div>

    <p class="tabla-scroll-hint" aria-hidden="true">← Desliza la tabla para ver más columnas →</p>

    <div class="tabla-contenedor">
        <table class="tabla-datos">
            <thead>
                <tr>
                    <th>Código</th>
                    <th>Artículo y Palabras Clave</th>
                    <th>Categoría</th>
                    <th>Tipo</th>
                    <th>Versión</th>
                    <th>Autor</th>
                    <th>Estado</th>
                    <th>Acciones</th>
                </tr>
            </thead>
            <tbody id="tabla-conocimiento">
                @forelse ($articulosConocimiento as $art)
                    @php
                        $codigoKb = sprintf('KB-%02d', (int) $art->id);
                        $vigente = (int) $art->estado === 1;
                        $tipoLbl = $etiquetasTipo[$art->tipo_recurso] ?? ucfirst((string) $art->tipo_recurso);
                    @endphp
                    <tr data-kb-row
                        data-kb-id="{{ $art->id }}"
                        data-kb-codigo="{{ $codigoKb }}"
                        data-kb-titulo="{{ $art->titulo }}"
                        data-kb-categoria-id="{{ (int) $art->id_categoria }}"
                        data-kb-categoria-nombre="{{ $art->categoria?->nombre ?? '' }}"
                        data-kb-tipo="{{ $art->tipo_recurso }}"
                        data-kb-tipo-label="{{ $tipoLbl }}"
                        data-kb-version="v{{ (int) ($art->version ?? 1) }}"
                        data-kb-autor="{{ $art->creador?->nombre_completo ?? 'Equipo TI' }}"
                        data-kb-estado="{{ $vigente ? '1' : '0' }}"
                        data-kb-palabras="{{ $art->palabras_clave ?? '' }}"
                        data-kb-contenido="{{ $art->contenido }}"
                        data-kb-fecha="{{ ($art->horaModificar ?? $art->horaCreacion)?->format('Y-m-d H:i') ?? '' }}">
                        <td class="celda-nowrap"><strong>{{ $codigoKb }}</strong></td>
                        <td>
                            <div class="celda-titulo">{{ $art->titulo }}</div>
                            @if ($art->palabras_clave)
                                <div class="celda-sub">{{ \Illuminate\Support\Str::limit($art->palabras_clave, 85) }}</div>
                            @endif
                        </td>
                        <td>{{ $art->categoria?->nombre ?? '—' }}</td>
                        <td class="celda-nowrap"><span class="badge-rol-tabla">{{ $tipoLbl }}</span></td>
                        <td class="celda-nowrap"><span class="kb-version-pill">v{{ (int) ($art->version ?? 1) }}</span></td>
                        <td>{{ $art->creador?->nombre_completo ?? 'Equipo TI' }}</td>
                        <td class="celda-nowrap">
                            <span class="badge-estado {{ $vigente ? 'badge-estado--resuelto' : 'badge-estado--abierto' }}">
                                {{ $vigente ? 'Vigente' : 'Inactivo' }}
                            </span>
                        </td>
                        <td class="celda-nowrap">
                            <div class="kb-acciones-cell">
                                <button type="button" class="btn-secundario btn-sm-inline btn-ver-kb">Ver</button>
                                @if ($puedeEditarKb)
                                    <button type="button" class="btn-abrir-asignacion btn-sm-inline btn-editar-kb">Editar</button>
                                    <form action="{{ route('panel.conocimiento.toggle', $art) }}" method="POST" style="display: inline;">
                                        @csrf
                                        <button type="submit" class="{{ $vigente ? 'btn-tabla-desactivar' : 'btn-tabla-activar' }}">
                                            {{ $vigente ? 'Desactivar' : 'Activar' }}
                                        </button>
                                    </form>
                                @endif
                            </div>
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="8">No hay artículos registrados en la Base de Conocimiento.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
</section>

<!-- Modal de lectura completa de artículo KB -->
<dialog id="modal-kb-lectura" class="panel-dialog panel-dialog--lg">
    <div class="kb-modal-head">
        <div>
            <span class="ticket-codigo-pill" id="kb-ver-codigo">KB-01</span>
            <span class="kb-version-pill" id="kb-ver-version">v1</span>
            <span class="badge-rol-tabla" id="kb-ver-tipo">Manual</span>
        </div>
        <button type="button" class="panel-alerta-cerrar" onclick="document.getElementById('modal-kb-lectura').close();" aria-label="Cerrar lectura">&times;</button>
    </div>
    <h3 id="kb-ver-titulo" style="margin-top: 10px;">Título del artículo</h3>
    <p class="kb-modal-meta">
        <strong>Categoría:</strong> <span id="kb-ver-categoria">-</span> ·
        <strong>Autor:</strong> <span id="kb-ver-autor">-</span> ·
        <strong>Actualizado:</strong> <span id="kb-ver-fecha">-</span>
    </p>
    <div class="kb-contenido-lectura" id="kb-ver-contenido"></div>
    <p class="kb-modal-palabras"><strong>Palabras clave:</strong> <span id="kb-ver-palabras">—</span></p>
    <button type="button" class="btn-primario" onclick="document.getElementById('modal-kb-lectura').close();" style="width: 100%; margin-top: 12px;">Cerrar</button>
</dialog>

@if ($puedeEditarKb)
<!-- Modal de creación / edición de artículo KB -->
<dialog id="modal-kb-editor" class="panel-dialog panel-dialog--lg">
    <div class="kb-modal-head">
        <h3 id="kb-editor-titulo-modal" style="margin: 0;">Nuevo Artículo de Conocimiento</h3>
        <button type="button" class="panel-alerta-cerrar" onclick="document.getElementById('modal-kb-editor').close();" aria-label="Cerrar editor">&times;</button>
    </div>
    <p id="kb-editor-subtitulo" class="modulo-subtitulo" style="text-align: left; margin: 6px 0 14px;">
        Al guardar una edición, el sistema incrementará automáticamente la versión del documento (RF-18).
    </p>

    <form id="form-kb-editor" action="{{ route('panel.conocimiento.store') }}" method="POST">
        @csrf
        <div class="grupo-input">
            <label for="kb-inp-titulo">Título del artículo</label>
            <input type="text" id="kb-inp-titulo" name="titulo" minlength="5" maxlength="200" required placeholder="Ej: Protocolo de reconexión Wi-Fi eduroam">
        </div>

        <div class="fila-campos">
            <div class="grupo-input">
                <label for="kb-inp-categoria">Categoría asociada</label>
                <select id="kb-inp-categoria" name="id_categoria" required>
                    <option value="" disabled selected>Seleccionar categoría...</option>
                    @foreach ($categorias as $cat)
                        <option value="{{ $cat->id }}">{{ $cat->nombre }} ({{ $cat->servicio?->nombre ?? '' }})</option>
                    @endforeach
                </select>
            </div>

            <div class="grupo-input">
                <label for="kb-inp-tipo">Tipo de recurso</label>
                <select id="kb-inp-tipo" name="tipo_recurso" required>
                    <option value="manual">Manual</option>
                    <option value="procedimiento" selected>Procedimiento</option>
                    <option value="faq">FAQ</option>
                    <option value="solucion_previa">Solución previa</option>
                </select>
            </div>
        </div>

        <div class="grupo-input">
            <label for="kb-inp-palabras">Palabras clave para búsqueda FULLTEXT</label>
            <input type="text" id="kb-inp-palabras" name="palabras_clave" maxlength="255" placeholder="Ej: wifi, eduroam, dhcp, 169.254, 802.1x">
        </div>

        <div class="grupo-input">
            <label for="kb-inp-contenido">Contenido técnico (pasos, parámetros y políticas oficiales)</label>
            <textarea id="kb-inp-contenido" name="contenido" rows="7" minlength="20" required placeholder="Redacta los pasos concretos y verificados..."></textarea>
        </div>

        <div style="display: flex; gap: 10px; justify-content: flex-end; margin-top: 14px;">
            <button type="button" class="btn-secundario" onclick="document.getElementById('modal-kb-editor').close();">Cancelar</button>
            <button type="submit" class="btn-primario" id="kb-editor-btn-guardar">Guardar Artículo</button>
        </div>
    </form>
</dialog>
@endif
