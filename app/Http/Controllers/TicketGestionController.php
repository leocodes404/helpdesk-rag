<?php

namespace App\Http\Controllers;

use App\Models\DiagnosticoSolucion;
use App\Models\Estado;
use App\Models\EvidenciaTicket;
use App\Models\HistorialEstado;
use App\Models\Prioridad;
use App\Models\Rol;
use App\Models\Ticket;
use App\Models\Usuario;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Validator;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class TicketGestionController extends Controller
{
    public function asignar(Request $request): RedirectResponse
    {
        $validator = Validator::make($request->all(), [
            'ticket_id' => ['required', 'integer', 'exists:Tickets,id'],
            'id_tecnico' => ['required', 'integer', 'exists:Usuarios,id'],
            'id_prioridad' => ['required', 'integer', 'exists:Prioridades,id'],
        ], [
            'ticket_id.required' => 'Selecciona un ticket válido.',
            'id_tecnico.required' => 'Selecciona un técnico activo.',
            'id_prioridad.required' => 'Selecciona un nivel de prioridad.',
        ]);

        if ($validator->fails()) {
            return $this->redirigirError('modulo-supervisor', 'Datos de asignación inválidos', $validator->errors()->first());
        }

        $datos = $validator->validated();

        $tecnico = Usuario::where('id', (int) $datos['id_tecnico'])
            ->where('id_Rol', Rol::TECNICO)
            ->where('estado', 'Activo')
            ->first();

        if (! $tecnico) {
            return $this->redirigirError(
                'modulo-supervisor',
                'Técnico no válido',
                'Solo se puede asignar tickets a técnicos TI que se encuentren activos.'
            );
        }

        $prioridad = Prioridad::find((int) $datos['id_prioridad']);
        $actor = $request->user();

        $errorNegocio = null;

        DB::transaction(function () use ($datos, $tecnico, $prioridad, $actor, &$errorNegocio): void {
            $ticket = Ticket::where('id', (int) $datos['ticket_id'])->lockForUpdate()->first();

            if (! $ticket) {
                $errorNegocio = 'El ticket indicado no existe.';
                return;
            }

            if (in_array((int) $ticket->id_estado, [Estado::RESUELTO, Estado::CERRADO], true)) {
                $errorNegocio = 'No se puede asignar o reasignar un ticket que ya está Resuelto o Cerrado.';
                return;
            }

            $estadoAnterior = (int) $ticket->id_estado;
            $estadoNuevo = ($estadoAnterior === Estado::REGISTRADO) ? Estado::EN_ATENCION : $estadoAnterior;

            $ticket->id_tecnico_asignado = $tecnico->id;
            $ticket->id_prioridad = (int) $datos['id_prioridad'];
            $ticket->id_estado = $estadoNuevo;
            $ticket->save();

            HistorialEstado::create([
                'id_ticket' => $ticket->id,
                'id_usuario_accion' => $actor->id,
                'id_estado_anterior' => $estadoAnterior,
                'id_estado_nuevo' => $estadoNuevo,
                'comentario_cambio' => sprintf(
                    'Ticket asignado al técnico %s (ID #%d) con prioridad %s',
                    $tecnico->nombre_completo,
                    $tecnico->id,
                    $prioridad?->nivel ?? 'Media'
                ),
            ]);
        });

        if ($errorNegocio !== null) {
            return $this->redirigirError('modulo-supervisor', 'Operación no permitida', $errorNegocio);
        }

        return redirect(route('panel') . '#modulo-supervisor')
            ->with('panel_exito', 'Ticket asignado correctamente y enviado a atención técnica.');
    }

    public function resolver(Request $request): RedirectResponse
    {
        $diagnostico = trim((string) $request->input('diagnostico', $request->input('diagnostico_tecnico', '')));
        $solucion = trim((string) $request->input('solucion_aplicada', $request->input('solucionAplicada', '')));
        $comentario = trim((string) $request->input('comentario', ''));
        $idEstadoSolicitado = (int) $request->input('id_estado', Estado::RESUELTO);

        $validator = Validator::make([
            'ticket_id' => $request->input('ticket_id'),
            'diagnostico' => $diagnostico,
            'solucion_aplicada' => $solucion,
            'comentario' => $comentario,
            'id_estado' => $idEstadoSolicitado,
        ], [
            'ticket_id' => ['required', 'integer', 'exists:Tickets,id'],
            'diagnostico' => ['required', 'string', 'min:5', 'max:4000'],
            'solucion_aplicada' => ['required', 'string', 'min:5', 'max:4000'],
            'comentario' => ['nullable', 'string', 'max:1000'],
            'id_estado' => ['required', 'integer', 'in:' . Estado::EN_ATENCION . ',' . Estado::RESUELTO],
        ], [
            'ticket_id.required' => 'Selecciona un ticket válido antes de guardar.',
            'diagnostico.required' => 'El diagnóstico técnico es obligatorio para resolver el ticket.',
            'diagnostico.min' => 'El diagnóstico técnico debe tener al menos 5 caracteres.',
            'solucion_aplicada.required' => 'La solución aplicada es obligatoria para resolver el ticket.',
            'solucion_aplicada.min' => 'La solución aplicada debe tener al menos 5 caracteres.',
            'id_estado.in' => 'El estado seleccionado no es válido para la resolución técnica.',
        ]);

        if ($validator->fails()) {
            return $this->redirigirError('modulo-tecnico', 'Faltan datos de resolución', $validator->errors()->first());
        }

        $actor = $request->user();
        $ticketId = (int) $request->input('ticket_id');
        $errorNegocio = null;
        $prohibido = false;

        DB::transaction(function () use (
            $ticketId,
            $actor,
            $diagnostico,
            $solucion,
            $comentario,
            $idEstadoSolicitado,
            &$errorNegocio,
            &$prohibido
        ): void {
            $ticket = Ticket::where('id', $ticketId)->lockForUpdate()->first();

            if (! $ticket) {
                $errorNegocio = 'El ticket indicado no existe.';
                return;
            }

            // Un técnico solo puede resolver tickets asignados a su cuenta
            if ($actor->esTecnico() && ! $actor->esAdmin()) {
                if ((int) $ticket->id_tecnico_asignado !== (int) $actor->id) {
                    $prohibido = true;
                    return;
                }
            }

            if ((int) $ticket->id_estado === Estado::CERRADO) {
                $errorNegocio = 'Este ticket ya se encuentra Cerrado y no puede modificarse.';
                return;
            }

            if ((int) $ticket->id_estado === Estado::REGISTRADO) {
                $errorNegocio = 'El ticket debe estar asignado (En Atención) antes de registrar su resolución.';
                return;
            }

            $estadoAnterior = (int) $ticket->id_estado;

            DiagnosticoSolucion::updateOrCreate(
                ['id_ticket' => $ticket->id],
                [
                    'id_tecnico' => $actor->id,
                    'diagnostico_tecnico' => $diagnostico,
                    'solucionAplicada' => $solucion,
                ]
            );

            $ticket->id_estado = $idEstadoSolicitado;
            $ticket->save();

            $resumenDiag = mb_substr($diagnostico, 0, 140);
            $detalleComentario = $comentario !== ''
                ? "Diagnóstico: {$resumenDiag} | Nota: {$comentario}"
                : "Diagnóstico: {$resumenDiag}";

            HistorialEstado::create([
                'id_ticket' => $ticket->id,
                'id_usuario_accion' => $actor->id,
                'id_estado_anterior' => $estadoAnterior,
                'id_estado_nuevo' => $idEstadoSolicitado,
                'comentario_cambio' => $detalleComentario,
            ]);
        });

        if ($prohibido) {
            abort(403, 'Solo puedes atender y resolver tickets asignados a tu cuenta.');
        }

        if ($errorNegocio !== null) {
            return $this->redirigirError('modulo-tecnico', 'No se pudo actualizar el ticket', $errorNegocio);
        }

        return redirect(route('panel') . '#modulo-tecnico')
            ->with('panel_exito', 'Diagnóstico, solución y estado del ticket actualizados correctamente.');
    }

    public function comentar(Request $request): RedirectResponse
    {
        $comentario = trim((string) $request->input('comentario', ''));
        $actor = $request->user();
        $hashDestino = ($actor->esSupervisor() && ! $actor->esAdmin()) ? 'modulo-supervisor' : 'modulo-tecnico';

        $validator = Validator::make([
            'ticket_id' => $request->input('ticket_id'),
            'comentario' => $comentario,
        ], [
            'ticket_id' => ['required', 'integer', 'exists:Tickets,id'],
            'comentario' => ['required', 'string', 'min:3', 'max:1000'],
        ], [
            'ticket_id.required' => 'Selecciona un ticket válido antes de comentar.',
            'comentario.required' => 'Escribe un comentario de seguimiento.',
            'comentario.min' => 'El comentario debe tener al menos 3 caracteres.',
            'comentario.max' => 'El comentario no debe superar los 1000 caracteres.',
        ]);

        if ($validator->fails()) {
            return $this->redirigirError($hashDestino, 'Comentario inválido', $validator->errors()->first());
        }

        $ticketId = (int) $request->input('ticket_id');
        $errorNegocio = null;
        $prohibido = false;

        DB::transaction(function () use ($ticketId, $actor, $comentario, &$errorNegocio, &$prohibido): void {
            $ticket = Ticket::where('id', $ticketId)->lockForUpdate()->first();

            if (! $ticket) {
                $errorNegocio = 'El ticket indicado no existe.';
                return;
            }

            if ($actor->esTecnico() && ! $actor->esAdmin() && ! $actor->esSupervisor()) {
                if ((int) $ticket->id_tecnico_asignado !== (int) $actor->id) {
                    $prohibido = true;
                    return;
                }
            }

            if ((int) $ticket->id_estado === Estado::CERRADO) {
                $errorNegocio = 'Este ticket ya se encuentra Cerrado y no admite nuevos comentarios.';
                return;
            }

            $estadoActual = (int) $ticket->id_estado;

            HistorialEstado::create([
                'id_ticket' => $ticket->id,
                'id_usuario_accion' => $actor->id,
                'id_estado_anterior' => $estadoActual,
                'id_estado_nuevo' => $estadoActual,
                'comentario_cambio' => $comentario,
            ]);

            $ticket->horaModificar = now();
            $ticket->save();
        });

        if ($prohibido) {
            abort(403, 'Solo puedes registrar comentarios en tickets asignados a tu cuenta.');
        }

        if ($errorNegocio !== null) {
            return $this->redirigirError($hashDestino, 'Operación no permitida', $errorNegocio);
        }

        return redirect(route('panel') . '#' . $hashDestino)
            ->with('panel_exito', 'Comentario de seguimiento registrado en el historial sin modificar el estado del ticket.');
    }

    public function cerrar(Request $request): RedirectResponse
    {
        $accion = strtolower(trim((string) $request->input('accion', 'cerrar')));
        $comentario = trim((string) $request->input('comentario', ''));

        $validator = Validator::make([
            'ticket_id' => $request->input('ticket_id'),
            'accion' => $accion,
            'comentario' => $comentario,
        ], [
            'ticket_id' => ['required', 'integer', 'exists:Tickets,id'],
            'accion' => ['required', 'in:cerrar,devolver'],
            'comentario' => ['required_if:accion,devolver', 'nullable', 'string', 'max:1000'],
        ], [
            'ticket_id.required' => 'Selecciona un ticket válido.',
            'comentario.required_if' => 'Debes indicar un comentario obligatorio al devolver un ticket a En Atención.',
        ]);

        if ($validator->fails()) {
            return $this->redirigirError('modulo-supervisor', 'Datos inválidos', $validator->errors()->first());
        }

        if ($accion === 'devolver' && mb_strlen($comentario) < 5) {
            return $this->redirigirError(
                'modulo-supervisor',
                'Comentario obligatorio',
                'Indica un motivo de al menos 5 caracteres para devolver el ticket al técnico.'
            );
        }

        $actor = $request->user();
        $ticketId = (int) $request->input('ticket_id');
        $errorNegocio = null;

        DB::transaction(function () use ($ticketId, $accion, $comentario, $actor, &$errorNegocio): void {
            $ticket = Ticket::where('id', $ticketId)->lockForUpdate()->first();

            if (! $ticket) {
                $errorNegocio = 'El ticket indicado no existe.';
                return;
            }

            if ((int) $ticket->id_estado !== Estado::RESUELTO) {
                $errorNegocio = 'Solo se pueden cerrar o devolver tickets que se encuentren en estado Resuelto.';
                return;
            }

            if ($accion === 'devolver') {
                $ticket->id_estado = Estado::EN_ATENCION;
                $ticket->fechaCierre = null;
                $ticket->save();

                HistorialEstado::create([
                    'id_ticket' => $ticket->id,
                    'id_usuario_accion' => $actor->id,
                    'id_estado_anterior' => Estado::RESUELTO,
                    'id_estado_nuevo' => Estado::EN_ATENCION,
                    'comentario_cambio' => 'Devuelto a atención por supervisión: ' . $comentario,
                ]);
            } else {
                $ticket->id_estado = Estado::CERRADO;
                $ticket->fechaCierre = now();
                $ticket->save();

                HistorialEstado::create([
                    'id_ticket' => $ticket->id,
                    'id_usuario_accion' => $actor->id,
                    'id_estado_anterior' => Estado::RESUELTO,
                    'id_estado_nuevo' => Estado::CERRADO,
                    'comentario_cambio' => $comentario !== ''
                        ? $comentario
                        : 'Cierre definitivo validado por supervisión',
                ]);
            }
        });

        if ($errorNegocio !== null) {
            return $this->redirigirError('modulo-supervisor', 'Transición no permitida', $errorNegocio);
        }

        $mensajeExito = $accion === 'devolver'
            ? 'El ticket fue devuelto a En Atención con las observaciones registradas.'
            : 'Ticket cerrado definitivamente y registrado en el historial.';

        return redirect(route('panel') . '#modulo-supervisor')
            ->with('panel_exito', $mensajeExito);
    }

    public function verEvidencia(Request $request, EvidenciaTicket $evidencia): BinaryFileResponse
    {
        $usuario = $request->user();
        $ticket = $evidencia->ticket;

        if (! $ticket) {
            abort(404);
        }

        $autorizado = $usuario->esAdmin()
            || $usuario->esSupervisor()
            || ((int) $ticket->id_tecnico_asignado === (int) $usuario->id)
            || ((int) $ticket->id_Solicitante === (int) $usuario->id);

        if (! $autorizado) {
            abort(403, 'No tienes permisos para visualizar esta evidencia.');
        }

        $archivoNombre = basename((string) $evidencia->ruta_archivo);
        $rutaRelativa = 'evidencias/' . $archivoNombre;

        if (! Storage::disk('local')->exists($rutaRelativa)) {
            abort(404, 'El archivo de evidencia no se encuentra disponible.');
        }

        $rutaAbsoluta = Storage::disk('local')->path($rutaRelativa);

        return response()->file($rutaAbsoluta, [
            'Content-Type' => $evidencia->tipo_archivo ?: 'application/octet-stream',
            'X-Content-Type-Options' => 'nosniff',
            'Content-Disposition' => 'inline; filename="' . $archivoNombre . '"',
        ]);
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
