<?php

namespace App\Http\Controllers;

use App\Models\BaseConocimiento;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;

class ConocimientoController extends Controller
{
    public function store(Request $request): RedirectResponse
    {
        $validator = $this->validarDatos($request);
        if ($validator->fails()) {
            return $this->redirigirError('No se pudo crear el artículo', $validator->errors()->first());
        }

        $datos = $validator->validated();

        BaseConocimiento::create([
            'id_categoria' => (int) $datos['id_categoria'],
            'id_usuario_creador' => (int) $request->user()->id,
            'titulo' => trim($datos['titulo']),
            'tipo_recurso' => $datos['tipo_recurso'],
            'contenido' => trim($datos['contenido']),
            'palabras_clave' => trim((string) ($datos['palabras_clave'] ?? '')) !== ''
                ? trim((string) $datos['palabras_clave'])
                : null,
            'version' => 1,
            'estado' => 1,
        ]);

        return redirect(route('panel') . '#modulo-conocimiento')
            ->with('panel_exito', 'Artículo publicado en la Base de Conocimiento (v1).');
    }

    public function update(Request $request, BaseConocimiento $articulo): RedirectResponse
    {
        $validator = $this->validarDatos($request);
        if ($validator->fails()) {
            return $this->redirigirError('No se pudo actualizar el artículo', $validator->errors()->first());
        }

        $datos = $validator->validated();
        $nuevaVersion = max(1, (int) $articulo->version) + 1;

        $articulo->id_categoria = (int) $datos['id_categoria'];
        $articulo->titulo = trim($datos['titulo']);
        $articulo->tipo_recurso = $datos['tipo_recurso'];
        $articulo->contenido = trim($datos['contenido']);
        $articulo->palabras_clave = trim((string) ($datos['palabras_clave'] ?? '')) !== ''
            ? trim((string) $datos['palabras_clave'])
            : null;
        $articulo->version = $nuevaVersion;
        $articulo->horaModificar = now();
        $articulo->save();

        return redirect(route('panel') . '#modulo-conocimiento')
            ->with('panel_exito', sprintf('Artículo KB-%02d actualizado correctamente (ahora v%d).', $articulo->id, $nuevaVersion));
    }

    public function toggle(BaseConocimiento $articulo): RedirectResponse
    {
        $articulo->estado = ((int) $articulo->estado === 1) ? 0 : 1;
        $articulo->horaModificar = now();
        $articulo->save();

        $estadoTxt = ((int) $articulo->estado === 1) ? 'Vigente' : 'Inactivo';

        return redirect(route('panel') . '#modulo-conocimiento')
            ->with('panel_exito', sprintf('Estado de KB-%02d actualizado a %s.', $articulo->id, $estadoTxt));
    }

    private function validarDatos(Request $request): \Illuminate\Validation\Validator
    {
        return Validator::make([
            'titulo' => trim((string) $request->input('titulo', '')),
            'id_categoria' => $request->input('id_categoria'),
            'tipo_recurso' => strtolower(trim((string) $request->input('tipo_recurso', 'procedimiento'))),
            'contenido' => trim((string) $request->input('contenido', '')),
            'palabras_clave' => trim((string) $request->input('palabras_clave', '')),
        ], [
            'titulo' => ['required', 'string', 'min:5', 'max:200'],
            'id_categoria' => ['required', 'integer', 'exists:Categorias,id'],
            'tipo_recurso' => ['required', 'in:manual,procedimiento,faq,solucion_previa'],
            'contenido' => ['required', 'string', 'min:20', 'max:60000'],
            'palabras_clave' => ['nullable', 'string', 'max:255'],
        ], [
            'titulo.required' => 'El título del artículo es obligatorio.',
            'titulo.min' => 'El título debe tener al menos 5 caracteres.',
            'id_categoria.required' => 'Selecciona una categoría asociada.',
            'id_categoria.exists' => 'La categoría seleccionada no es válida.',
            'tipo_recurso.in' => 'El tipo de recurso debe ser manual, procedimiento, faq o solucion_previa.',
            'contenido.required' => 'El contenido técnico es obligatorio.',
            'contenido.min' => 'El contenido técnico debe tener al menos 20 caracteres.',
        ]);
    }

    private function redirigirError(string $titulo, string $mensaje): RedirectResponse
    {
        return redirect(route('panel') . '#modulo-conocimiento')->with([
            'flash_error_tipo' => 'validacion',
            'flash_error_titulo' => $titulo,
            'flash_error_badge' => 'Validación',
            'flash_error' => $mensaje,
        ]);
    }
}
