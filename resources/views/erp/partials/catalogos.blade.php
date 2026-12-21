@php
    use App\Support\UiHelper;
@endphp
<section id="modulo-catalogos" class="vista-modulo vista-modulo--superficie oculto">
    <div class="modulo-header-centrado">
        <h2>Configuración de Catálogos</h2>
        <p class="modulo-subtitulo">Elige el catálogo que deseas registrar o administrar.</p>
    </div>

    <div class="catalogo-tabs" role="tablist" aria-label="Tipo de catálogo">
        <button type="button" class="chip-filtro activo" data-catalogo-target="cat-servicio">Servicio TI</button>
        <button type="button" class="chip-filtro" data-catalogo-target="cat-categoria">Categoría</button>
        <button type="button" class="chip-filtro" data-catalogo-target="cat-prioridad">Prioridad</button>
        <button type="button" class="chip-filtro" data-catalogo-target="cat-estado">Estado</button>
    </div>

    <div class="catalogo-layout" data-sortable-group="catalogo-cols">
        <div class="catalogo-visual-panel is-draggable" draggable="true" data-card-key="cat-toto">
            <span class="drag-grip" aria-hidden="true">⋮⋮</span>
            <div id="toto-catalogo-bubble" class="toto-speech-bubble oculto-colapsado" role="status" aria-live="polite" aria-hidden="true">
                <span class="toto-speech-icon" aria-hidden="true">
                    <svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="10"></circle><line x1="12" y1="16" x2="12" y2="12"></line><line x1="12" y1="8" x2="12.01" y2="8"></line></svg>
                </span>
                <p class="toto-speech-text" id="toto-catalogo-bubble-text">¿Aún sin llenar? Empieza escribiendo el nombre en el formulario.</p>
                <button type="button" class="toto-speech-close" id="btn-cerrar-toto-cat-bubble" aria-label="Cerrar aviso">&times;</button>
            </div>
            <svg id="toto-catalogo-svg" class="robot-svg robot-exito robot-estado-bienvenida catalogo-mascot-svg" viewBox="0 0 360 480" xmlns="http://www.w3.org/2000/svg" role="img" aria-label="TOTO asistente animado de catálogos">
                <defs>
                    <clipPath id="clip-cabeza-cat"><rect x="118" y="136" width="124" height="118" rx="38" /></clipPath>
                    <clipPath id="clip-cuerpo-cat"><path d="M 126 276 Q 180 272 234 276 C 238 330 228 422 180 422 C 132 422 122 330 126 276 Z" /></clipPath>
                </defs>
                <g class="robot-sombra">
                    <ellipse cx="180" cy="450" rx="64" ry="9" fill="rgba(30, 90, 156, 0.14)" />
                    <ellipse cx="180" cy="450" rx="34" ry="5" fill="rgba(30, 90, 156, 0.22)" />
                </g>
                <g class="check-grupo">
                    <path class="check-trazo" d="M 155 56 L 175 76 L 217 33" fill="none" stroke="#2864e8" stroke-width="14" stroke-linecap="round" stroke-linejoin="round" />
                </g>
                <g class="robot-cuerpo-total">
                    <g class="brazo-izq">
                        <path d="M 112 284 C 96 304 88 352 94 396 C 106 372 115 332 116 293 Z" fill="#ffffff" stroke="#b8cae6" stroke-width="3" stroke-linejoin="round" />
                        <path d="M 102 316 Q 95 350 97 380" fill="none" stroke="#4682eb" stroke-width="4" stroke-linecap="round" />
                    </g>
                    <g class="brazo-der">
                        <path d="M 248 284 C 264 304 272 352 266 396 C 254 372 245 332 244 293 Z" fill="#ffffff" stroke="#b8cae6" stroke-width="3" stroke-linejoin="round" />
                        <path d="M 258 316 Q 265 350 263 380" fill="none" stroke="#4682eb" stroke-width="4" stroke-linecap="round" />
                    </g>
                    <g class="robot-cuerpo">
                        <path d="M 126 276 Q 180 272 234 276 C 238 330 228 422 180 422 C 132 422 122 330 126 276 Z" fill="#ffffff" stroke="#b8cae6" stroke-width="3" />
                        <path d="M 225 280 C 230 340 218 410 175 414 C 215 426 244 365 242 278 Z" fill="#dbe6f7" opacity="0.7" clip-path="url(#clip-cuerpo-cat)" />
                        <path d="M 164 323 H 196 A 6 6 0 0 1 202 329 V 332 A 4 4 0 0 0 202 340 V 343 A 6 6 0 0 1 196 349 H 164 A 6 6 0 0 1 158 343 V 340 A 4 4 0 0 0 158 332 V 329 A 6 6 0 0 1 164 323 Z" fill="#0d1015" />
                        <rect x="168" y="330" width="24" height="4.5" rx="2.25" fill="#6aa2f8" />
                        <rect x="168" y="338" width="16" height="4.5" rx="2.25" fill="#6aa2f8" />
                    </g>
                    <g class="robot-cabeza">
                        <rect x="118" y="136" width="124" height="118" rx="38" fill="#ffffff" stroke="#b8cae6" stroke-width="3" />
                        <path d="M 232 145 C 238 205 224 244 150 248 L 245 258 L 245 140 Z" fill="#dbe6f7" opacity="0.65" clip-path="url(#clip-cabeza-cat)" />
                        <rect x="136" y="166" width="88" height="58" rx="26" fill="#0d1015" />
                        <g class="ojos-normal">
                            <ellipse cx="162" cy="193" rx="9" ry="12" fill="#9bc3ff" />
                            <ellipse cx="159" cy="188" rx="3" ry="4" fill="#ffffff" />
                            <ellipse cx="198" cy="192" rx="9" ry="12" fill="#9bc3ff" />
                            <ellipse cx="195" cy="187" rx="3" ry="4" fill="#ffffff" />
                        </g>
                        <g class="ojos-feliz">
                            <path d="M 151 196 A 10 10 0 0 1 171 196" fill="none" stroke="#9bc3ff" stroke-width="5.5" stroke-linecap="round" />
                            <path d="M 189 195 A 10 10 0 0 1 209 195" fill="none" stroke="#9bc3ff" stroke-width="5.5" stroke-linecap="round" />
                        </g>
                        <path d="M 173 206 Q 180 213 187 206" fill="none" stroke="#6aa2f8" stroke-width="3.5" stroke-linecap="round" />
                        <path d="M 104 186 C 102 102 258 102 256 186" fill="none" stroke="#4682eb" stroke-width="8" stroke-linecap="round" />
                        <rect x="92" y="170" width="20" height="52" rx="10" fill="#4682eb" transform="rotate(-4 102 196)" />
                        <rect x="248" y="170" width="20" height="52" rx="10" fill="#4682eb" transform="rotate(4 258 196)" />
                        <path d="M 102 218 C 106 254 134 260 156 256" fill="none" stroke="#4682eb" stroke-width="5.5" stroke-linecap="round" />
                        <rect x="148" y="249" width="24" height="12" rx="6" fill="#4682eb" transform="rotate(-4 160 255)" />
                    </g>
                </g>
            </svg>
            <p class="catalogo-mascot-caption" id="toto-catalogo-texto">Agrega nuevos servicios TI para organizar los tickets desde el primer paso.</p>
        </div>

        <div class="catalogo-panel-centrado is-draggable" draggable="true" data-card-key="cat-form">
            <span class="drag-grip" aria-hidden="true">⋮⋮</span>
            <form id="cat-servicio" action="{{ route('panel.servicios.store') }}" method="POST" class="caja-catalogo paso-vista" data-catalogo-label="Servicio TI">
                @csrf
                <h3>Nuevo Servicio TI</h3>
                <div class="grupo-input">
                    <label for="nom_servicio">Nombre del Servicio</label>
                    <input type="text" id="nom_servicio" name="nombre_servicio" maxlength="100" required>
                </div>
                <div class="grupo-input">
                    <label for="desc_servicio">Descripción</label>
                    <input type="text" id="desc_servicio" name="descripcion_servicio">
                </div>
                <button type="submit">Agregar Servicio</button>
            </form>

            <form id="cat-categoria" action="{{ route('panel.categorias.store') }}" method="POST" class="caja-catalogo paso-vista oculto" data-catalogo-label="Categoría">
                @csrf
                <h3>Nueva Categoría de Incidencia</h3>
                <div class="grupo-input">
                    <label for="cat_id_servicio">Servicio Asociado</label>
                    <select id="cat_id_servicio" name="id_servicio" required>
                        <option value="" disabled selected>Seleccionar servicio...</option>
                        @foreach ($servicios as $srv)
                            <option value="{{ $srv->id }}">{{ $srv->nombre }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="grupo-input">
                    <label for="nom_categoria">Nombre de Categoría</label>
                    <input type="text" id="nom_categoria" name="nombre_categoria" maxlength="100" required>
                </div>
                <button type="submit">Agregar Categoría</button>
            </form>

            <form id="cat-prioridad" action="{{ route('panel.prioridades.store') }}" method="POST" class="caja-catalogo paso-vista oculto" data-catalogo-label="Prioridad">
                @csrf
                <h3>Nivel de Prioridad</h3>
                <div class="grupo-input">
                    <label for="nom_prioridad">Nombre (Ej. Crítica, Alta)</label>
                    <input type="text" id="nom_prioridad" name="nombre_prioridad" maxlength="30" required>
                </div>
                <div class="grupo-input">
                    <label for="tiempo_sla">Tiempo de Respuesta (Horas)</label>
                    <input type="number" id="tiempo_sla" name="horas_sla" min="1" max="720" required>
                </div>
                <div class="grupo-input">
                    <label for="color_prioridad">Color Identificador</label>
                    <input type="color" id="color_prioridad" name="color_prioridad" value="#2563EB" required>
                </div>
                <button type="submit">Agregar Prioridad</button>
            </form>

            <form id="cat-estado" action="{{ route('panel.estados.store') }}" method="POST" class="caja-catalogo paso-vista oculto" data-catalogo-label="Estado">
                @csrf
                <h3>Estado de Ticket</h3>
                <div class="grupo-input">
                    <label for="nom_estado">Nombre del Estado</label>
                    <input type="text" id="nom_estado" name="nombre_estado" maxlength="50" required>
                </div>
                <button type="submit">Agregar Estado</button>
            </form>
        </div>
    </div>

    <div class="catalogos-existentes-wrap">
        <div class="catalogo-lista-card paso-vista" id="cat-list-servicio" data-catalogo-list="cat-servicio">
            <div class="catalogo-lista-head">
                <h3>Servicios TI Registrados</h3>
                <span class="mini-stat-pill">{{ $servicios->count() }} registro(s)</span>
            </div>
            <div class="tabla-contenedor">
                <table class="tabla-datos">
                    <thead>
                        <tr>
                            <th>ID</th>
                            <th>Servicio</th>
                            <th>Descripción</th>
                            <th>Estado</th>
                            <th>Acción</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($servicios as $srv)
                            @php $srvActivo = $srv->estado === 'Activo'; @endphp
                            <tr>
                                <td>{{ $srv->id }}</td>
                                <td><strong>{{ $srv->nombre }}</strong></td>
                                <td>{{ $srv->descripcion ?: '—' }}</td>
                                <td><span class="badge-estado {{ $srvActivo ? 'badge-estado--resuelto' : 'badge-estado--abierto' }}">{{ $srv->estado }}</span></td>
                                <td>
                                    <div class="kb-acciones-cell">
                                        <button type="button"
                                                class="btn-secundario btn-sm-inline btn-editar-servicio"
                                                data-servicio-id="{{ $srv->id }}"
                                                data-servicio-nombre="{{ $srv->nombre }}"
                                                data-servicio-descripcion="{{ $srv->descripcion ?? '' }}">
                                            Editar
                                        </button>
                                        <form action="{{ route('panel.servicios.toggle', $srv) }}" method="POST">
                                            @csrf
                                            <button type="submit" class="{{ $srvActivo ? 'btn-tabla-desactivar' : 'btn-tabla-activar' }}">
                                                {{ $srvActivo ? 'Desactivar' : 'Activar' }}
                                            </button>
                                        </form>
                                    </div>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>

        <div class="catalogo-lista-card paso-vista oculto" id="cat-list-categoria" data-catalogo-list="cat-categoria">
            <div class="catalogo-lista-head">
                <h3>Categorías Registradas</h3>
                <span class="mini-stat-pill">{{ $categorias->count() }} registro(s)</span>
            </div>
            <div class="tabla-contenedor">
                <table class="tabla-datos">
                    <thead>
                        <tr>
                            <th>ID</th>
                            <th>Categoría</th>
                            <th>Servicio Asociado</th>
                            <th>Estado</th>
                            <th>Acción</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($categorias as $cat)
                            @php $catActiva = $cat->estado === 'Activo'; @endphp
                            <tr>
                                <td>{{ $cat->id }}</td>
                                <td><strong>{{ $cat->nombre }}</strong></td>
                                <td>{{ $cat->servicio?->nombre ?? '' }}</td>
                                <td><span class="badge-estado {{ $catActiva ? 'badge-estado--resuelto' : 'badge-estado--abierto' }}">{{ $cat->estado }}</span></td>
                                <td>
                                    <div class="kb-acciones-cell">
                                        <button type="button"
                                                class="btn-secundario btn-sm-inline btn-editar-categoria"
                                                data-categoria-id="{{ $cat->id }}"
                                                data-categoria-servicio-id="{{ (int) $cat->id_servicios }}"
                                                data-categoria-nombre="{{ $cat->nombre }}"
                                                data-categoria-descripcion="{{ $cat->descripcion ?? '' }}">
                                            Editar
                                        </button>
                                        <form action="{{ route('panel.categorias.toggle', $cat) }}" method="POST">
                                            @csrf
                                            <button type="submit" class="{{ $catActiva ? 'btn-tabla-desactivar' : 'btn-tabla-activar' }}">
                                                {{ $catActiva ? 'Desactivar' : 'Activar' }}
                                            </button>
                                        </form>
                                    </div>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>

        <div class="catalogo-lista-card paso-vista oculto" id="cat-list-prioridad" data-catalogo-list="cat-prioridad">
            <div class="catalogo-lista-head">
                <h3>Niveles de Prioridad y SLA</h3>
                <span class="mini-stat-pill">{{ $prioridades->count() }} registro(s)</span>
            </div>
            <div class="tabla-contenedor">
                <table class="tabla-datos">
                    <thead>
                        <tr>
                            <th>ID</th>
                            <th>Nivel</th>
                            <th>Tiempo SLA</th>
                            <th>Color</th>
                            <th>Estado</th>
                            <th>Acción</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($prioridades as $prio)
                            @php $prioActiva = $prio->estado === 'Activo'; @endphp
                            <tr>
                                <td>{{ $prio->id }}</td>
                                <td><strong>{{ $prio->nivel }}</strong></td>
                                <td>{{ (int) $prio->tiempoResolucionHoras }} horas</td>
                                <td>
                                    <span class="color-swatch-pill">
                                        <span class="color-swatch-dot" style="background: {{ $prio->color ?: '#2563EB' }};"></span>
                                        <code>{{ $prio->color }}</code>
                                    </span>
                                </td>
                                <td><span class="badge-estado {{ $prioActiva ? 'badge-estado--resuelto' : 'badge-estado--abierto' }}">{{ $prio->estado }}</span></td>
                                <td>
                                    <div class="kb-acciones-cell">
                                        <button type="button"
                                                class="btn-secundario btn-sm-inline btn-editar-prioridad"
                                                data-prioridad-id="{{ $prio->id }}"
                                                data-prioridad-nivel="{{ $prio->nivel }}"
                                                data-prioridad-horas="{{ (int) $prio->tiempoResolucionHoras }}"
                                                data-prioridad-color="{{ $prio->color ?: '#2563EB' }}">
                                            Editar
                                        </button>
                                        <form action="{{ route('panel.prioridades.toggle', $prio) }}" method="POST">
                                            @csrf
                                            <button type="submit" class="{{ $prioActiva ? 'btn-tabla-desactivar' : 'btn-tabla-activar' }}">
                                                {{ $prioActiva ? 'Desactivar' : 'Activar' }}
                                            </button>
                                        </form>
                                    </div>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>

        <div class="catalogo-lista-card paso-vista oculto" id="cat-list-estado" data-catalogo-list="cat-estado">
            <div class="catalogo-lista-head">
                <h3>Estados del Ciclo de Ticket</h3>
                <span class="mini-stat-pill">{{ $estados->count() }} registro(s)</span>
            </div>
            <div class="tabla-contenedor">
                <table class="tabla-datos">
                    <thead>
                        <tr>
                            <th>ID</th>
                            <th>Nombre del Estado</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($estados as $est)
                            <tr>
                                <td>{{ $est->id }}</td>
                                <td><span class="badge-estado {{ UiHelper::claseEstado((string) $est->nombre) }}">{{ $est->nombre }}</span></td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <!-- Modales de edición de catálogos -->
    <dialog id="modal-servicio-editor" class="panel-dialog">
        <h3>Editar Servicio TI</h3>
        <form action="#" method="POST" id="form-servicio-editor">
            @csrf
            @method('PUT')
            <div class="grupo-input">
                <label for="edit-srv-nombre">Nombre del Servicio</label>
                <input type="text" id="edit-srv-nombre" name="nombre_servicio" maxlength="100" required>
            </div>
            <div class="grupo-input">
                <label for="edit-srv-desc">Descripción</label>
                <input type="text" id="edit-srv-desc" name="descripcion_servicio" maxlength="500">
            </div>
            <div class="kb-acciones-cell" style="justify-content: flex-end; margin-top: 12px;">
                <button type="button" class="btn-secundario" onclick="document.getElementById('modal-servicio-editor').close();">Cancelar</button>
                <button type="submit" class="btn-primario">Guardar Cambios</button>
            </div>
        </form>
    </dialog>

    <dialog id="modal-categoria-editor" class="panel-dialog">
        <h3>Editar Categoría</h3>
        <form action="#" method="POST" id="form-categoria-editor">
            @csrf
            @method('PUT')
            <div class="grupo-input">
                <label for="edit-cat-servicio">Servicio Asociado</label>
                <select id="edit-cat-servicio" name="id_servicio" required>
                    @foreach ($servicios as $srv)
                        <option value="{{ $srv->id }}">{{ $srv->nombre }}</option>
                    @endforeach
                </select>
            </div>
            <div class="grupo-input">
                <label for="edit-cat-nombre">Nombre de Categoría</label>
                <input type="text" id="edit-cat-nombre" name="nombre_categoria" maxlength="100" required>
            </div>
            <div class="grupo-input">
                <label for="edit-cat-desc">Descripción</label>
                <input type="text" id="edit-cat-desc" name="descripcion_categoria" maxlength="500">
            </div>
            <div class="kb-acciones-cell" style="justify-content: flex-end; margin-top: 12px;">
                <button type="button" class="btn-secundario" onclick="document.getElementById('modal-categoria-editor').close();">Cancelar</button>
                <button type="submit" class="btn-primario">Guardar Cambios</button>
            </div>
        </form>
    </dialog>

    <dialog id="modal-prioridad-editor" class="panel-dialog">
        <h3>Editar Nivel de Prioridad</h3>
        <form action="#" method="POST" id="form-prioridad-editor">
            @csrf
            @method('PUT')
            <div class="grupo-input">
                <label for="edit-prio-nivel">Nombre del Nivel</label>
                <input type="text" id="edit-prio-nivel" name="nombre_prioridad" maxlength="30" required>
            </div>
            <div class="grupo-input">
                <label for="edit-prio-horas">Tiempo de Respuesta SLA (Horas)</label>
                <input type="number" id="edit-prio-horas" name="horas_sla" min="1" max="720" required>
            </div>
            <div class="grupo-input">
                <label for="edit-prio-color">Color Identificador</label>
                <input type="color" id="edit-prio-color" name="color_prioridad" value="#2563EB" required>
            </div>
            <div class="kb-acciones-cell" style="justify-content: flex-end; margin-top: 12px;">
                <button type="button" class="btn-secundario" onclick="document.getElementById('modal-prioridad-editor').close();">Cancelar</button>
                <button type="submit" class="btn-primario">Guardar Cambios</button>
            </div>
        </form>
    </dialog>
</section>
