@php
    use App\Support\UiHelper;
@endphp
<section id="modulo-usuarios" class="vista-modulo vista-modulo--superficie oculto">
    <div class="modulo-header-centrado">
        <h2>Gestión de Usuarios y Roles</h2>
        <p class="modulo-subtitulo">Administra el personal registrado o crea una nueva cuenta.</p>
    </div>

    <div id="usuarios-paso-lista" class="paso-vista">
        <div class="paso-acciones-top">
            <div class="mini-stats-strip" style="margin-bottom: 0;">
                <span class="mini-stat-pill">Total: <strong>{{ $usuarios->count() }}</strong></span>
                <span class="mini-stat-pill mini-stat-pill--ok">Activos: <strong>{{ $usuariosActivosCount }}</strong></span>
                <span class="mini-stat-pill mini-stat-pill--warn">Inactivos: <strong>{{ max(0, $usuarios->count() - $usuariosActivosCount) }}</strong></span>
            </div>
            <button type="button" class="btn-primario" id="btn-nuevo-usuario">+ Nuevo Usuario</button>
        </div>

        <div class="barra-filtros-tabla" id="barra-filtros-usuarios">
            <div class="chips-filtro" role="group" aria-label="Filtrar usuarios por rol">
                <button type="button" class="chip-filtro activo" data-rol-filtro="todos">Todos</button>
                @foreach ($roles as $rolItem)
                    <button type="button" class="chip-filtro" data-rol-filtro="{{ mb_strtolower(trim((string) $rolItem->nombre)) }}">{{ $rolItem->nombre }}</button>
                @endforeach
            </div>
            <div class="buscador-tabla-wrap">
                <input type="search" id="filtro-usuarios-input" class="input-filtro-tabla" placeholder="Buscar nombre o correo...">
                <span class="contador-filas" id="contador-usuarios">{{ $usuarios->count() }} de {{ $usuarios->count() }}</span>
            </div>
        </div>

        <p class="tabla-scroll-hint" aria-hidden="true">← Desliza la tabla para ver más columnas →</p>

        <div class="tabla-contenedor">
            <table class="tabla-datos">
                <thead>
                    <tr>
                        <th>ID</th>
                        <th>Usuario</th>
                        <th>Correo</th>
                        <th>Rol</th>
                        <th>Estado</th>
                        <th>Acción</th>
                    </tr>
                </thead>
                <tbody id="tabla-personal">
                    @forelse ($usuarios as $u)
                        @php
                            $uNom = $u->nombre_completo;
                            $uIni = UiHelper::iniciales($uNom);
                            $uActivo = $u->estado === 'Activo';
                            $uRolNombre = $u->rol?->nombre ?? 'Sin rol';
                        @endphp
                        <tr data-usuario-row data-rol-nombre="{{ mb_strtolower(trim($uRolNombre)) }}">
                            <td>{{ $u->id }}</td>
                            <td>
                                <div class="usuario-celda">
                                    <span class="usuario-avatar-mini" aria-hidden="true">{{ $uIni }}</span>
                                    <span>{{ $uNom }}</span>
                                </div>
                            </td>
                            <td>{{ $u->email }}</td>
                            <td><span class="badge-rol-tabla">{{ $uRolNombre }}</span></td>
                            <td>
                                <span class="badge-estado {{ $uActivo ? 'badge-estado--resuelto' : 'badge-estado--abierto' }}">
                                    {{ $u->estado }}
                                </span>
                            </td>
                            <td>
                                <div class="kb-acciones-cell">
                                    <button type="button"
                                            class="btn-secundario btn-sm-inline btn-editar-usuario"
                                            data-usuario-id="{{ $u->id }}"
                                            data-usuario-nombre="{{ $u->nombre }}"
                                            data-usuario-apellido="{{ $u->apellido }}"
                                            data-usuario-email="{{ $u->email }}"
                                            data-usuario-telefono="{{ $u->telefono ?? '' }}"
                                            data-usuario-rol-id="{{ (int) $u->id_Rol }}">
                                        Editar
                                    </button>
                                    <form action="{{ route('panel.usuarios.toggle', $u) }}" method="POST">
                                        @csrf
                                        <button type="submit" class="{{ $uActivo ? 'btn-tabla-desactivar' : 'btn-tabla-activar' }}">
                                            {{ $uActivo ? 'Desactivar' : 'Activar' }}
                                        </button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="6">No hay usuarios registrados.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    <div id="usuarios-paso-form" class="paso-vista oculto">
        <div class="paso-acciones-top">
            <button type="button" class="btn-secundario" id="btn-volver-usuarios">← Volver a usuarios</button>
        </div>

        <div class="tarjeta-centrada-form">
            <h3>Registrar Nuevo Usuario</h3>
            <form action="{{ route('panel.usuarios.store') }}" method="POST">
                @csrf
                <div class="fila-campos">
                    <div class="grupo-input">
                        <label for="usu_nombre">Nombre Completo</label>
                        <input type="text" id="usu_nombre" name="nombre_completo" required>
                    </div>
                    <div class="grupo-input">
                        <label for="usu_correo">Correo Electrónico</label>
                        <input type="email" id="usu_correo" name="correo" required>
                    </div>
                    <div class="grupo-input">
                        <label for="usu_clave">Contraseña (mín. 8 caracteres)</label>
                        <input type="password" id="usu_clave" name="password" minlength="8" required>
                    </div>
                    <div class="grupo-input">
                        <label for="usu_rol">Rol en el Sistema</label>
                        <select id="usu_rol" name="id_rol" required>
                            @foreach ($roles as $rolItem)
                                <option value="{{ $rolItem->id }}">{{ $rolItem->nombre }}</option>
                            @endforeach
                        </select>
                    </div>
                </div>
                <button type="submit" class="btn-primario">Registrar Usuario</button>
            </form>
        </div>
    </div>

    <!-- Modal de edición de usuario -->
    <dialog id="modal-usuario-editor" class="panel-dialog">
        <h3 id="modal-usuario-titulo">Editar Usuario</h3>
        <p class="tarjeta-meta" id="modal-usuario-email" style="margin-bottom: 12px;"></p>
        <form action="#" method="POST" id="form-usuario-editor">
            @csrf
            @method('PUT')
            <div class="grupo-input">
                <label for="edit-usu-nombre">Nombre</label>
                <input type="text" id="edit-usu-nombre" name="nombre" maxlength="100" required>
            </div>
            <div class="grupo-input">
                <label for="edit-usu-apellido">Apellido</label>
                <input type="text" id="edit-usu-apellido" name="apellido" maxlength="100" required>
            </div>
            <div class="grupo-input">
                <label for="edit-usu-telefono">Teléfono (opcional)</label>
                <input type="text" id="edit-usu-telefono" name="telefono" maxlength="20">
            </div>
            <div class="grupo-input">
                <label for="edit-usu-rol">Rol en el Sistema</label>
                <select id="edit-usu-rol" name="id_rol" required>
                    @foreach ($roles as $rolItem)
                        <option value="{{ $rolItem->id }}">{{ $rolItem->nombre }}</option>
                    @endforeach
                </select>
            </div>
            <div class="grupo-input">
                <label for="edit-usu-password">Nueva Contraseña <span class="tarjeta-meta">(opcional, mín. 8 caracteres)</span></label>
                <input type="password" id="edit-usu-password" name="password" minlength="8" placeholder="Dejar vacío para conservar actual">
            </div>
            <div class="kb-acciones-cell" style="justify-content: flex-end; margin-top: 12px;">
                <button type="button" class="btn-secundario" onclick="document.getElementById('modal-usuario-editor').close();">Cancelar</button>
                <button type="submit" class="btn-primario">Guardar Cambios</button>
            </div>
        </form>
    </dialog>
</section>
