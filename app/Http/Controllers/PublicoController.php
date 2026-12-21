<?php

namespace App\Http\Controllers;

use App\Models\Categoria;
use App\Models\Estado;
use App\Models\EvidenciaTicket;
use App\Models\HistorialEstado;
use App\Models\Prioridad;
use App\Models\Rol;
use App\Models\Servicio;
use App\Models\Ticket;
use App\Models\Usuario;
use App\Services\GeneradorCodigoTicket;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;
use Illuminate\View\View;
use Throwable;

class PublicoController extends Controller
{
    public function index(): View
    {
        return view('publico.index');
    }

    public function create(): View
    {
        $servicios = Servicio::where('estado', 'Activo')
            ->with(['categorias' => function ($q) {
                $q->where('estado', 'Activo')->orderBy('id');
            }])
            ->orderBy('id')
            ->get();

        return view('publico.ticket', [
            'servicios' => $servicios,
        ]);
    }

    public function store(Request $request, GeneradorCodigoTicket $generadorCodigo): RedirectResponse
    {
        $idServicioRaw = $request->input('servicio', $request->input('id_servicio'));
        $idCategoriaRaw = $request->input('id_categoria');

        $validator = Validator::make([
            'nombre' => trim((string) $request->input('nombre', '')),
            'correo' => strtolower(trim((string) $request->input('correo', ''))),
            'servicio' => $idServicioRaw,
            'id_categoria' => $idCategoriaRaw,
            'titulo' => trim((string) $request->input('titulo', '')),
            'descripcion' => trim((string) $request->input('descripcion', '')),
            'archivo' => $request->file('archivo'),
        ], [
            'nombre' => ['required', 'string', 'min:2', 'max:120'],
            'correo' => ['required', 'email', 'max:150'],
            'servicio' => ['required', 'integer', 'exists:Servicios,id'],
            'id_categoria' => ['nullable', 'integer', 'exists:Categorias,id'],
            'titulo' => ['nullable', 'string', 'max:200'],
            'descripcion' => ['required', 'string', 'min:10', 'max:1000'],
            'archivo' => ['nullable', 'file', 'max:5120', 'mimes:jpg,jpeg,png,webp,pdf'],
        ], [
            'nombre.required' => 'Ingresa tu nombre completo.',
            'correo.required' => 'Ingresa tu correo institucional.',
            'correo.email' => 'Ingresa un correo electrónico válido.',
            'servicio.required' => 'Selecciona el servicio afectado.',
            'servicio.exists' => 'El servicio seleccionado no es válido.',
            'id_categoria.exists' => 'La categoría seleccionada no es válida.',
            'descripcion.required' => 'Describe el problema presentado.',
            'descripcion.min' => 'La descripción debe tener al menos 10 caracteres.',
            'archivo.max' => 'El archivo adjunto no debe superar los 5 MB.',
            'archivo.mimes' => 'Formato de evidencia no permitido. Usa JPG, PNG, WEBP o PDF.',
        ]);

        if ($validator->fails()) {
            return redirect()->route('ticket.create')->withInput()->with([
                'flash_error_tipo' => 'validacion',
                'flash_error_titulo' => 'Revisa los datos del ticket',
                'flash_error_badge' => 'Error HTTP 400 · Validación',
                'flash_error' => $validator->errors()->first(),
            ]);
        }

        $datos = $validator->validated();
        $idServicio = (int) $datos['servicio'];

        // Verificar que el servicio esté activo
        $servicio = Servicio::where('id', $idServicio)->where('estado', 'Activo')->first();
        if (! $servicio) {
            return redirect()->route('ticket.create')->withInput()->with([
                'flash_error_tipo' => 'validacion',
                'flash_error_titulo' => 'Servicio no disponible',
                'flash_error_badge' => 'Error HTTP 400 · Validación',
                'flash_error' => 'El servicio seleccionado ya no se encuentra activo.',
            ]);
        }

        // Validar relación servicio-categoría o seleccionar categoría activa por defecto del servicio
        if (! empty($datos['id_categoria'])) {
            $categoria = Categoria::where('id', (int) $datos['id_categoria'])
                ->where('id_servicios', $idServicio)
                ->where('estado', 'Activo')
                ->first();
            if (! $categoria) {
                return redirect()->route('ticket.create')->withInput()->with([
                    'flash_error_tipo' => 'validacion',
                    'flash_error_titulo' => 'Categoría incompatible',
                    'flash_error_badge' => 'Error HTTP 400 · Validación',
                    'flash_error' => 'La categoría seleccionada no pertenece al servicio elegido.',
                ]);
            }
        } else {
            $categoria = Categoria::where('id_servicios', $idServicio)
                ->where('estado', 'Activo')
                ->orderBy('id')
                ->first();
            if (! $categoria) {
                return redirect()->route('ticket.create')->withInput()->with([
                    'flash_error_tipo' => 'validacion',
                    'flash_error_titulo' => 'Servicio sin categorías activas',
                    'flash_error_badge' => 'Error HTTP 400 · Validación',
                    'flash_error' => 'El servicio seleccionado no tiene categorías habilitadas en este momento.',
                ]);
            }
        }

        // Validación real de MIME para el archivo opcional
        $archivoSubido = $request->file('archivo');
        $rutaGuardada = null;
        $mimeReal = null;
        $pesoKb = null;

        if ($archivoSubido) {
            $mimesPermitidos = [
                'image/jpeg' => 'jpg',
                'image/png' => 'png',
                'image/webp' => 'webp',
                'application/pdf' => 'pdf',
            ];

            $finfo = new \finfo(FILEINFO_MIME_TYPE);
            $mimeReal = (string) ($finfo->file($archivoSubido->getRealPath()) ?: $archivoSubido->getMimeType());

            if (! array_key_exists($mimeReal, $mimesPermitidos)) {
                return redirect()->route('ticket.create')->withInput()->with([
                    'flash_error_tipo' => 'validacion',
                    'flash_error_titulo' => 'Archivo no permitido',
                    'flash_error_badge' => 'Error HTTP 400 · Validación',
                    'flash_error' => 'El archivo adjunto no corresponde a un formato válido (JPG, PNG, WEBP o PDF).',
                ]);
            }

            $extensionSegura = $mimesPermitidos[$mimeReal];
            $nombreSeguro = 'ev_' . date('Ymd_His') . '_' . Str::random(12) . '.' . $extensionSegura;
            $rutaGuardada = Storage::disk('local')->putFileAs('evidencias', $archivoSubido, $nombreSeguro);

            if (! $rutaGuardada) {
                return redirect()->route('ticket.create')->withInput()->with([
                    'flash_error_tipo' => 'servidor',
                    'flash_error_titulo' => 'No se pudo guardar la evidencia',
                    'flash_error_badge' => 'Error HTTP 500',
                    'flash_error' => 'Ocurrió un inconveniente al almacenar el archivo adjunto. Intenta nuevamente.',
                ]);
            }

            $pesoKb = max(1, (int) ceil(($archivoSubido->getSize() ?: 1024) / 1024));
        }

        try {
            $resultado = DB::transaction(function () use (
                $datos,
                $servicio,
                $categoria,
                $generadorCodigo,
                $rutaGuardada,
                $mimeReal,
                $pesoKb
            ): array {
                $correo = $datos['correo'];
                $nombreCompleto = $datos['nombre'];
                $solicitante = Usuario::where('email', $correo)->first();

                if (! $solicitante) {
                    $partes = preg_split('/\s+/', $nombreCompleto, 2) ?: [$nombreCompleto];
                    $nombre = mb_substr($partes[0] ?? 'Usuario', 0, 100);
                    $apellido = mb_substr($partes[1] ?? 'Solicitante', 0, 100);

                    $solicitante = Usuario::create([
                        'id_Rol' => Rol::SOLICITANTE,
                        'nombre' => $nombre,
                        'apellido' => $apellido,
                        'email' => $correo,
                        'password_hash' => Hash::make(Str::random(40)),
                        'estado' => 'Activo',
                    ]);
                }

                $prioridadDefault = Prioridad::where('id', 2)->value('id')
                    ?? Prioridad::where('estado', 'Activo')->orderBy('id')->value('id')
                    ?? 1;

                $codigoTicket = $generadorCodigo->siguienteCodigo();
                $titulo = $datos['titulo'] !== ''
                    ? $datos['titulo']
                    : mb_substr($datos['descripcion'], 0, 120);

                $ticket = Ticket::create([
                    'codigo_ticket' => $codigoTicket,
                    'id_Solicitante' => $solicitante->id,
                    'id_tecnico_asignado' => null,
                    'id_servicio' => $servicio->id,
                    'id_categoria' => $categoria->id,
                    'id_prioridad' => (int) $prioridadDefault,
                    'id_estado' => Estado::REGISTRADO,
                    'titulo' => $titulo,
                    'descripcion' => $datos['descripcion'],
                ]);

                if ($rutaGuardada !== null) {
                    EvidenciaTicket::create([
                        'id_ticket' => $ticket->id,
                        'ruta_archivo' => basename($rutaGuardada),
                        'tipo_archivo' => (string) $mimeReal,
                        'peso_kb' => (int) $pesoKb,
                    ]);
                }

                HistorialEstado::create([
                    'id_ticket' => $ticket->id,
                    'id_usuario_accion' => $solicitante->id,
                    'id_estado_anterior' => null,
                    'id_estado_nuevo' => Estado::REGISTRADO,
                    'comentario_cambio' => 'Registro inicial de la incidencia desde el portal web',
                ]);

                return [
                    'exito' => true,
                    'codigo_ticket' => $codigoTicket,
                    'nombre' => $nombreCompleto,
                    'correo' => $correo,
                    'estado' => 'Registrado',
                ];
            });

            return redirect()->route('ticket.confirmacion')->with('ticket_confirmacion', $resultado);
        } catch (Throwable $e) {
            if ($rutaGuardada !== null) {
                Storage::disk('local')->delete($rutaGuardada);
            }
            Log::error('[HelpDesk][PublicoController::store] ' . $e->getMessage(), ['exception' => $e]);

            return redirect()->route('ticket.create')->withInput()->with([
                'flash_error_tipo' => 'servidor',
                'flash_error_titulo' => 'No se pudo registrar el ticket',
                'flash_error_badge' => 'Error HTTP 500',
                'flash_error' => 'Ocurrió un inconveniente al guardar tu solicitud. Intenta nuevamente en unos momentos.',
            ]);
        }
    }

    public function confirmacion(Request $request): View|RedirectResponse
    {
        $flash = $request->session()->get('ticket_confirmacion');
        if (! is_array($flash)) {
            return redirect()->route('ticket.create');
        }

        return view('publico.confirmacion', [
            'exito' => ! empty($flash['exito']),
            'codigoTicket' => (string) ($flash['codigo_ticket'] ?? ''),
            'nombre' => (string) ($flash['nombre'] ?? ''),
            'correo' => (string) ($flash['correo'] ?? ''),
            'estadoInicial' => (string) ($flash['estado'] ?? 'Registrado'),
            'errorMensaje' => (string) ($flash['error'] ?? 'Ocurrió un error inesperado al procesar la solicitud.'),
        ]);
    }

    public function seguimiento(): View
    {
        return view('publico.seguimiento');
    }

    public function consultarApi(Request $request): JsonResponse
    {
        $codigo = strtoupper(trim((string) $request->query('codigo_ticket', $request->query('codigo', ''))));
        $correo = strtolower(trim((string) $request->query('correo', '')));

        if ($codigo === '' || $correo === '') {
            return response()->json([
                'ok' => false,
                'exito' => false,
                'codigo' => 400,
                'error_tipo' => 'validacion',
                'titulo' => 'Campos incompletos',
                'mensaje' => 'Por favor ingrese el código de ticket y el correo institucional.',
            ], 400);
        }

        if (! filter_var($correo, FILTER_VALIDATE_EMAIL)) {
            return response()->json([
                'ok' => false,
                'exito' => false,
                'codigo' => 400,
                'error_tipo' => 'validacion',
                'titulo' => 'Correo no válido',
                'mensaje' => 'El formato del correo electrónico ingresado no es válido.',
            ], 400);
        }

        $ticket = Ticket::query()
            ->with([
                'solicitante',
                'tecnicoAsignado',
                'servicio',
                'categoria',
                'prioridad',
                'estado',
                'diagnosticoSolucion',
                'historialEstados.estadoAnterior',
                'historialEstados.estadoNuevo',
                'historialEstados.usuarioAccion',
            ])
            ->where('codigo_ticket', $codigo)
            ->whereHas('solicitante', function ($q) use ($correo) {
                $q->where('email', $correo);
            })
            ->first();

        if (! $ticket) {
            return response()->json([
                'ok' => false,
                'exito' => false,
                'codigo' => 404,
                'error_tipo' => 'http',
                'titulo' => 'Ticket no encontrado',
                'mensaje' => 'No se encontró ningún ticket con ese código y correo institucional.',
            ], 404);
        }

        $historial = $ticket->historialEstados->map(function (HistorialEstado $h): array {
            return [
                'estado_anterior' => $h->estadoAnterior?->nombre,
                'estado_nuevo' => $h->estadoNuevo?->nombre ?? '',
                'comentario_cambio' => $h->comentario_cambio ?? '',
                'usuario' => $h->usuarioAccion?->nombre_completo ?? 'Sistema',
                'hora_creacion' => $h->hora_creacion?->format('Y-m-d H:i:s') ?? '',
            ];
        })->values()->all();

        return response()->json([
            'ok' => true,
            'exito' => true,
            'codigo' => 200,
            'ticket' => [
                'codigo_ticket' => $ticket->codigo_ticket,
                'nombre_solicitante' => $ticket->solicitante?->nombre_completo ?? '',
                'tecnico_asignado' => $ticket->tecnicoAsignado?->nombre_completo,
                'servicio_afectado' => $ticket->servicio?->nombre ?? '',
                'categoria' => $ticket->categoria?->nombre ?? '',
                'estado' => $ticket->estado?->nombre ?? '',
                'prioridad' => $ticket->prioridad?->nivel ?? 'Media',
                'titulo' => $ticket->titulo,
                'descripcion' => $ticket->descripcion,
                'created_at' => $ticket->horaCreacion?->format('Y-m-d H:i:s') ?? '',
                'fecha_cierre' => $ticket->fechaCierre?->format('Y-m-d H:i:s'),
                'diagnostico_tecnico' => $ticket->diagnosticoSolucion?->diagnostico_tecnico,
                'solucion_aplicada' => $ticket->diagnosticoSolucion?->solucionAplicada,
                'historial' => $historial,
            ],
        ], 200);
    }
}
