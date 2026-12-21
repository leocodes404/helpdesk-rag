<?php

namespace App\Http\Controllers;

use App\Models\Categoria;
use App\Models\Estado;
use App\Models\Prioridad;
use App\Models\Servicio;
use App\Models\Usuario;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;

class AdminController extends Controller
{
    public function storeUsuario(Request $request): RedirectResponse
    {
        $nombreCompleto = trim((string) $request->input('nombre_completo', ''));
        $nombre = trim((string) $request->input('nombre', ''));
        $apellido = trim((string) $request->input('apellido', ''));

        if ($nombre === '' && $nombreCompleto !== '') {
            $partes = preg_split('/\s+/', $nombreCompleto, 2) ?: [$nombreCompleto];
            $nombre = $partes[0] ?? '';
            $apellido = $partes[1] ?? 'Institucional';
        }

        $correo = strtolower(trim((string) $request->input('correo', $request->input('email', ''))));
        $idRol = $request->input('id_rol', $request->input('id_Rol'));

        $validator = Validator::make([
            'nombre' => $nombre,
            'apellido' => $apellido,
            'email' => $correo,
            'password' => (string) $request->input('password', ''),
            'id_Rol' => $idRol,
            'telefono' => trim((string) $request->input('telefono', '')),
        ], [
            'nombre' => ['required', 'string', 'min:2', 'max:100'],
            'apellido' => ['required', 'string', 'min:2', 'max:100'],
            'email' => ['required', 'email', 'max:150', 'unique:Usuarios,email'],
            'password' => ['required', 'string', 'min:8', 'max:100'],
            'id_Rol' => ['required', 'integer', 'exists:Roles,id'],
            'telefono' => ['nullable', 'string', 'max:20'],
        ], [
            'nombre.required' => 'Ingresa el nombre del usuario.',
            'email.required' => 'Ingresa el correo electrónico.',
            'email.email' => 'El formato del correo electrónico no es válido.',
            'email.unique' => 'Ya existe un usuario registrado con ese correo.',
            'password.min' => 'La contraseña debe tener al menos 8 caracteres.',
            'id_Rol.exists' => 'El rol seleccionado no es válido.',
        ]);

        if ($validator->fails()) {
            return $this->redirigirError('modulo-usuarios', 'No se pudo registrar el usuario', $validator->errors()->first());
        }

        $datos = $validator->validated();

        Usuario::create([
            'id_Rol' => (int) $datos['id_Rol'],
            'nombre' => $datos['nombre'],
            'apellido' => $datos['apellido'],
            'email' => $datos['email'],
            'password_hash' => Hash::make($datos['password']),
            'telefono' => $datos['telefono'] !== '' ? $datos['telefono'] : null,
            'estado' => 'Activo',
        ]);

        return redirect(route('panel') . '#modulo-usuarios')
            ->with('panel_exito', 'Usuario registrado correctamente.');
    }

    public function toggleUsuario(Request $request, Usuario $usuario): RedirectResponse
    {
        if ((int) $usuario->id === (int) $request->user()->id) {
            return $this->redirigirError(
                'modulo-usuarios',
                'Acción bloqueada',
                'No puedes desactivar tu propia cuenta de administrador mientras tienes sesión activa.'
            );
        }

        $nuevoEstado = $usuario->estado === 'Activo' ? 'Inactivo' : 'Activo';
        $usuario->estado = $nuevoEstado;
        $usuario->save();

        return redirect(route('panel') . '#modulo-usuarios')
            ->with('panel_exito', "Estado de {$usuario->nombre_completo} actualizado a {$nuevoEstado}.");
    }

    public function updateUsuario(Request $request, Usuario $usuario): RedirectResponse
    {
        $nombre = trim((string) $request->input('nombre', ''));
        $apellido = trim((string) $request->input('apellido', ''));
        $telefono = trim((string) $request->input('telefono', ''));
        $idRol = $request->input('id_rol', $request->input('id_Rol'));
        $password = (string) $request->input('password', '');

        $validator = Validator::make([
            'nombre' => $nombre,
            'apellido' => $apellido,
            'telefono' => $telefono,
            'id_Rol' => $idRol,
            'password' => $password !== '' ? $password : null,
        ], [
            'nombre' => ['required', 'string', 'min:2', 'max:100'],
            'apellido' => ['required', 'string', 'min:2', 'max:100'],
            'telefono' => ['nullable', 'string', 'max:20'],
            'id_Rol' => ['required', 'integer', 'exists:Roles,id'],
            'password' => ['nullable', 'string', 'min:8', 'max:100'],
        ], [
            'nombre.required' => 'Ingresa el nombre del usuario.',
            'apellido.required' => 'Ingresa el apellido del usuario.',
            'id_Rol.exists' => 'El rol seleccionado no es válido.',
            'password.min' => 'La nueva contraseña debe tener al menos 8 caracteres.',
        ]);

        if ($validator->fails()) {
            return $this->redirigirError('modulo-usuarios', 'No se pudo actualizar el usuario', $validator->errors()->first());
        }

        if ((int) $usuario->id === (int) $request->user()->id && (int) $idRol !== (int) $usuario->id_Rol) {
            return $this->redirigirError(
                'modulo-usuarios',
                'Acción bloqueada',
                'No puedes cambiar tu propio rol de administrador mientras tienes sesión activa.'
            );
        }

        $usuario->nombre = $nombre;
        $usuario->apellido = $apellido;
        $usuario->telefono = $telefono !== '' ? $telefono : null;
        $usuario->id_Rol = (int) $idRol;
        if ($password !== '') {
            $usuario->password_hash = Hash::make($password);
        }
        $usuario->save();

        return redirect(route('panel') . '#modulo-usuarios')
            ->with('panel_exito', "Usuario {$usuario->nombre_completo} actualizado correctamente.");
    }

    public function storeServicio(Request $request): RedirectResponse
    {
        $nombre = trim((string) $request->input('nombre_servicio', $request->input('nombre', '')));
        $descripcion = trim((string) $request->input('descripcion_servicio', $request->input('descripcion', '')));

        $validator = Validator::make([
            'nombre' => $nombre,
            'descripcion' => $descripcion,
        ], [
            'nombre' => ['required', 'string', 'min:3', 'max:100', 'unique:Servicios,nombre'],
            'descripcion' => ['nullable', 'string', 'max:500'],
        ], [
            'nombre.required' => 'Ingresa el nombre del servicio TI.',
            'nombre.unique' => 'Ya existe un servicio registrado con ese nombre.',
        ]);

        if ($validator->fails()) {
            return $this->redirigirError('modulo-catalogos', 'Error al crear servicio', $validator->errors()->first());
        }

        Servicio::create([
            'nombre' => $nombre,
            'descripcion' => $descripcion !== '' ? $descripcion : null,
            'estado' => 'Activo',
        ]);

        return redirect(route('panel') . '#modulo-catalogos')
            ->with('panel_exito', 'Servicio TI agregado correctamente.');
    }

    public function toggleServicio(Servicio $servicio): RedirectResponse
    {
        $servicio->estado = $servicio->estado === 'Activo' ? 'Inactivo' : 'Activo';
        $servicio->save();

        return redirect(route('panel') . '#modulo-catalogos')
            ->with('panel_exito', "Servicio '{$servicio->nombre}' actualizado a {$servicio->estado}.");
    }

    public function updateServicio(Request $request, Servicio $servicio): RedirectResponse
    {
        $nombre = trim((string) $request->input('nombre_servicio', $request->input('nombre', '')));
        $descripcion = trim((string) $request->input('descripcion_servicio', $request->input('descripcion', '')));

        $validator = Validator::make([
            'nombre' => $nombre,
            'descripcion' => $descripcion,
        ], [
            'nombre' => ['required', 'string', 'min:3', 'max:100', Rule::unique('Servicios', 'nombre')->ignore($servicio->id)],
            'descripcion' => ['nullable', 'string', 'max:500'],
        ], [
            'nombre.required' => 'Ingresa el nombre del servicio TI.',
            'nombre.unique' => 'Ya existe otro servicio registrado con ese nombre.',
        ]);

        if ($validator->fails()) {
            return $this->redirigirError('modulo-catalogos', 'Error al actualizar servicio', $validator->errors()->first());
        }

        $servicio->nombre = $nombre;
        $servicio->descripcion = $descripcion !== '' ? $descripcion : null;
        $servicio->save();

        return redirect(route('panel') . '#modulo-catalogos')
            ->with('panel_exito', "Servicio TI '{$servicio->nombre}' actualizado correctamente.");
    }

    public function storeCategoria(Request $request): RedirectResponse
    {
        $idServicio = (int) $request->input('id_servicio', $request->input('id_servicios', 0));
        $nombre = trim((string) $request->input('nombre_categoria', $request->input('nombre', '')));
        $descripcion = trim((string) $request->input('descripcion_categoria', $request->input('descripcion', '')));

        $validator = Validator::make([
            'id_servicios' => $idServicio,
            'nombre' => $nombre,
            'descripcion' => $descripcion,
        ], [
            'id_servicios' => ['required', 'integer', 'exists:Servicios,id'],
            'nombre' => [
                'required',
                'string',
                'min:3',
                'max:100',
                Rule::unique('Categorias', 'nombre')->where(fn ($q) => $q->where('id_servicios', $idServicio)),
            ],
            'descripcion' => ['nullable', 'string', 'max:500'],
        ], [
            'id_servicios.exists' => 'Selecciona un servicio asociado válido.',
            'nombre.required' => 'Ingresa el nombre de la categoría.',
            'nombre.unique' => 'Ya existe una categoría con ese nombre en el servicio seleccionado.',
        ]);

        if ($validator->fails()) {
            return $this->redirigirError('modulo-catalogos', 'Error al crear categoría', $validator->errors()->first());
        }

        Categoria::create([
            'id_servicios' => $idServicio,
            'nombre' => $nombre,
            'descripcion' => $descripcion !== '' ? $descripcion : null,
            'estado' => 'Activo',
        ]);

        return redirect(route('panel') . '#modulo-catalogos')
            ->with('panel_exito', 'Categoría agregada correctamente.');
    }

    public function toggleCategoria(Categoria $categoria): RedirectResponse
    {
        $categoria->estado = $categoria->estado === 'Activo' ? 'Inactivo' : 'Activo';
        $categoria->save();

        return redirect(route('panel') . '#modulo-catalogos')
            ->with('panel_exito', "Categoría '{$categoria->nombre}' actualizada a {$categoria->estado}.");
    }

    public function updateCategoria(Request $request, Categoria $categoria): RedirectResponse
    {
        $idServicio = (int) $request->input('id_servicio', $request->input('id_servicios', 0));
        $nombre = trim((string) $request->input('nombre_categoria', $request->input('nombre', '')));
        $descripcion = trim((string) $request->input('descripcion_categoria', $request->input('descripcion', '')));

        $validator = Validator::make([
            'id_servicios' => $idServicio,
            'nombre' => $nombre,
            'descripcion' => $descripcion,
        ], [
            'id_servicios' => ['required', 'integer', 'exists:Servicios,id'],
            'nombre' => [
                'required',
                'string',
                'min:3',
                'max:100',
                Rule::unique('Categorias', 'nombre')
                    ->where(fn ($q) => $q->where('id_servicios', $idServicio))
                    ->ignore($categoria->id),
            ],
            'descripcion' => ['nullable', 'string', 'max:500'],
        ], [
            'id_servicios.exists' => 'Selecciona un servicio asociado válido.',
            'nombre.required' => 'Ingresa el nombre de la categoría.',
            'nombre.unique' => 'Ya existe otra categoría con ese nombre en el servicio seleccionado.',
        ]);

        if ($validator->fails()) {
            return $this->redirigirError('modulo-catalogos', 'Error al actualizar categoría', $validator->errors()->first());
        }

        $categoria->id_servicios = $idServicio;
        $categoria->nombre = $nombre;
        $categoria->descripcion = $descripcion !== '' ? $descripcion : null;
        $categoria->save();

        return redirect(route('panel') . '#modulo-catalogos')
            ->with('panel_exito', "Categoría '{$categoria->nombre}' actualizada correctamente.");
    }

    public function storePrioridad(Request $request): RedirectResponse
    {
        $nivel = trim((string) $request->input('nombre_prioridad', $request->input('nivel', '')));
        $horas = $request->input('horas_sla', $request->input('tiempoResolucionHoras'));
        $color = trim((string) $request->input('color_prioridad', $request->input('color', '#2563EB')));

        $validator = Validator::make([
            'nivel' => $nivel,
            'tiempoResolucionHoras' => $horas,
            'color' => $color,
        ], [
            'nivel' => ['required', 'string', 'min:2', 'max:30', 'unique:Prioridades,nivel'],
            'tiempoResolucionHoras' => ['required', 'integer', 'min:1', 'max:720'],
            'color' => ['required', 'regex:/^#[0-9A-Fa-f]{6}$/'],
        ], [
            'nivel.required' => 'Ingresa el nombre del nivel de prioridad.',
            'nivel.unique' => 'Ya existe un nivel de prioridad con ese nombre.',
            'tiempoResolucionHoras.required' => 'Ingresa el tiempo de respuesta SLA en horas.',
            'color.regex' => 'El color debe ser un código hexadecimal válido (ej. #2563EB).',
        ]);

        if ($validator->fails()) {
            return $this->redirigirError('modulo-catalogos', 'Error al crear prioridad', $validator->errors()->first());
        }

        Prioridad::create([
            'nivel' => $nivel,
            'tiempoResolucionHoras' => (int) $horas,
            'color' => strtoupper($color),
            'estado' => 'Activo',
        ]);

        return redirect(route('panel') . '#modulo-catalogos')
            ->with('panel_exito', 'Nivel de prioridad agregado correctamente.');
    }

    public function togglePrioridad(Prioridad $prioridad): RedirectResponse
    {
        $prioridad->estado = $prioridad->estado === 'Activo' ? 'Inactivo' : 'Activo';
        $prioridad->save();

        return redirect(route('panel') . '#modulo-catalogos')
            ->with('panel_exito', "Prioridad '{$prioridad->nivel}' actualizada a {$prioridad->estado}.");
    }

    public function updatePrioridad(Request $request, Prioridad $prioridad): RedirectResponse
    {
        $nivel = trim((string) $request->input('nombre_prioridad', $request->input('nivel', '')));
        $horas = $request->input('horas_sla', $request->input('tiempoResolucionHoras'));
        $color = trim((string) $request->input('color_prioridad', $request->input('color', '#2563EB')));

        $validator = Validator::make([
            'nivel' => $nivel,
            'tiempoResolucionHoras' => $horas,
            'color' => $color,
        ], [
            'nivel' => ['required', 'string', 'min:2', 'max:30', Rule::unique('Prioridades', 'nivel')->ignore($prioridad->id)],
            'tiempoResolucionHoras' => ['required', 'integer', 'min:1', 'max:720'],
            'color' => ['required', 'regex:/^#[0-9A-Fa-f]{6}$/'],
        ], [
            'nivel.required' => 'Ingresa el nombre del nivel de prioridad.',
            'nivel.unique' => 'Ya existe otro nivel de prioridad con ese nombre.',
            'tiempoResolucionHoras.required' => 'Ingresa el tiempo de respuesta SLA en horas.',
            'color.regex' => 'El color debe ser un código hexadecimal válido (ej. #2563EB).',
        ]);

        if ($validator->fails()) {
            return $this->redirigirError('modulo-catalogos', 'Error al actualizar prioridad', $validator->errors()->first());
        }

        $prioridad->nivel = $nivel;
        $prioridad->tiempoResolucionHoras = (int) $horas;
        $prioridad->color = strtoupper($color);
        $prioridad->save();

        return redirect(route('panel') . '#modulo-catalogos')
            ->with('panel_exito', "Prioridad '{$prioridad->nivel}' actualizada correctamente.");
    }

    public function storeEstado(Request $request): RedirectResponse
    {
        $nombre = trim((string) $request->input('nombre_estado', $request->input('nombre', '')));

        $validator = Validator::make([
            'nombre' => $nombre,
        ], [
            'nombre' => ['required', 'string', 'min:2', 'max:50', 'unique:Estados,nombre'],
        ], [
            'nombre.required' => 'Ingresa el nombre del estado.',
            'nombre.unique' => 'Ya existe un estado registrado con ese nombre.',
        ]);

        if ($validator->fails()) {
            return $this->redirigirError('modulo-catalogos', 'Error al crear estado', $validator->errors()->first());
        }

        Estado::create([
            'nombre' => $nombre,
        ]);

        return redirect(route('panel') . '#modulo-catalogos')
            ->with('panel_exito', 'Estado de ticket agregado correctamente.');
    }

    private function redirigirError(string $hash, string $titulo, string $mensaje): RedirectResponse
    {
        return redirect(route('panel') . '#' . $hash)->with([
            'flash_error_tipo' => 'validacion',
            'flash_error_titulo' => $titulo,
            'flash_error_badge' => 'Validación',
            'flash_error' => $mensaje,
        ]);
    }
}
