<?php

namespace App\Http\Controllers;

use App\Http\Controllers\ExperimentoController;
use App\Models\BaseConocimiento;
use App\Models\CasoExperimento;
use App\Models\Categoria;
use App\Models\Estado;
use App\Models\EvaluacionIa;
use App\Models\HistorialEstado;
use App\Models\Prioridad;
use App\Models\Rol;
use App\Models\Servicio;
use App\Models\Ticket;
use App\Models\Usuario;
use App\Services\Ia\ExperimentoRagService;
use App\Support\UiHelper;
use Illuminate\Http\Request;
use Illuminate\View\View;

class PanelController extends Controller
{
    public function index(Request $request, ExperimentoRagService $experimentoService): View
    {
        /** @var Usuario $usuario */
        $usuario = $request->user()->load('rol');

        $esAdmin = $usuario->esAdmin();
        $esSupervisor = $usuario->esSupervisor();
        $esTecnico = $usuario->esTecnico();
        $esSolicitante = $usuario->esSolicitante();

        $rolNombre = $usuario->rol?->nombre ?? 'Usuario';
        $rolNorm = mb_strtolower(trim($rolNombre));

        $tickets = collect();
        $tecnicos = collect();
        $usuarios = collect();
        $historial = collect();
        $roles = collect();
        $servicios = collect();
        $categorias = collect();
        $prioridades = collect();
        $estados = collect();
        $articulosConocimiento = collect();
        $evaluacionesIa = collect();
        $casosExperimento = collect();
        $metricasExperimento = null;
        $casosExperimentoJs = [];

        if ($esAdmin || $esSupervisor) {
            $servicios = Servicio::orderBy('id')->get();
            $categorias = Categoria::with('servicio')->orderBy('id')->get();
            $prioridades = Prioridad::orderBy('id')->get();
            $estados = Estado::orderBy('id')->get();

            $tickets = Ticket::with([
                'solicitante',
                'tecnicoAsignado',
                'servicio',
                'categoria',
                'prioridad',
                'estado',
                'diagnosticoSolucion',
                'evidencias',
                'evaluacionesIa.tecnico',
                'historialEstados.estadoAnterior',
                'historialEstados.estadoNuevo',
                'historialEstados.usuarioAccion',
            ])->orderByDesc('horaCreacion')->get();

            $tecnicos = Usuario::where('estado', 'Activo')
                ->where('id_Rol', Rol::TECNICO)
                ->orderBy('nombre')
                ->orderBy('apellido')
                ->get();

            $historial = HistorialEstado::with([
                'ticket',
                'usuarioAccion',
                'estadoAnterior',
                'estadoNuevo',
            ])->orderByDesc('hora_creacion')->limit(50)->get();

            $articulosConocimiento = BaseConocimiento::with(['categoria.servicio', 'creador'])
                ->orderByDesc('horaCreacion')
                ->orderByDesc('id')
                ->get();

            $evaluacionesIa = EvaluacionIa::with(['ticket', 'tecnico'])
                ->orderByDesc('horaCreacion')
                ->limit(50)
                ->get();

            $casosExperimento = CasoExperimento::with([
                'servicioEsperado',
                'categoriaEsperada',
                'prioridadEsperada',
                'articuloEsperado',
            ])->activos()->orderBy('codigo_caso')->get();

            $ultimasExp = $experimentoService->ultimasEvaluacionesPorCaso();
            $metricasExperimento = $experimentoService->calcularMetricasComparativas();

            foreach ($casosExperimento as $caso) {
                $evSin = $ultimasExp->get($caso->id . '|sin_rag');
                $evCon = $ultimasExp->get($caso->id . '|con_rag');

                $casosExperimentoJs[(int) $caso->id] = [
                    'id' => (int) $caso->id,
                    'codigo_caso' => (string) $caso->codigo_caso,
                    'titulo' => (string) $caso->titulo,
                    'descripcion' => (string) $caso->descripcion,
                    'servicio_esperado' => (string) ($caso->servicioEsperado?->nombre ?? ''),
                    'categoria_esperada' => (string) ($caso->categoriaEsperada?->nombre ?? ''),
                    'prioridad_esperada' => (string) ($caso->prioridadEsperada?->nivel ?? ''),
                    'articulo_esperado' => $caso->articuloEsperado
                        ? sprintf('KB-%02d · %s', (int) $caso->articuloEsperado->id, (string) $caso->articuloEsperado->titulo)
                        : 'Sin artículo específico',
                    'solucion_esperada' => (string) $caso->solucion_esperada,
                    'sin_rag' => $evSin ? ExperimentoController::formatearEvaluacion($evSin) : null,
                    'con_rag' => $evCon ? ExperimentoController::formatearEvaluacion($evCon) : null,
                ];
            }

            if ($esAdmin) {
                $usuarios = Usuario::with('rol')->orderBy('id')->get();
                $roles = Rol::orderBy('id')->get();
            }
        } elseif ($esTecnico) {
            $estados = Estado::orderBy('id')->get();
            $categorias = Categoria::with('servicio')->where('estado', 'Activo')->orderBy('id')->get();

            $tickets = Ticket::with([
                'solicitante',
                'tecnicoAsignado',
                'servicio',
                'categoria',
                'prioridad',
                'estado',
                'diagnosticoSolucion',
                'evidencias',
                'evaluacionesIa.tecnico',
                'historialEstados.estadoAnterior',
                'historialEstados.estadoNuevo',
                'historialEstados.usuarioAccion',
            ])
                ->where('id_tecnico_asignado', $usuario->id)
                ->orderByDesc('horaCreacion')
                ->get();

            $articulosConocimiento = BaseConocimiento::with(['categoria.servicio', 'creador'])
                ->activos()
                ->orderByDesc('horaCreacion')
                ->orderByDesc('id')
                ->get();
        } else {
            $tickets = Ticket::with([
                'servicio',
                'categoria',
                'prioridad',
                'estado',
                'evidencias',
            ])
                ->where('id_Solicitante', $usuario->id)
                ->orderByDesc('horaCreacion')
                ->get();
        }

        // KPIs reales de tickets
        $abiertos = 0;
        $enProceso = 0;
        $resueltos = 0;
        $sinAsignarCount = 0;
        $conteoPrioridad = [];

        foreach ($tickets as $t) {
            $estNorm = mb_strtolower(trim((string) ($t->estado?->nombre ?? '')));
            if (in_array($estNorm, ['registrado', 'abierto', 'pendiente'], true)) {
                $abiertos++;
            } elseif (in_array($estNorm, ['en atencion', 'en atención', 'en proceso'], true)) {
                $enProceso++;
            } elseif (in_array($estNorm, ['resuelto', 'cerrado'], true)) {
                $resueltos++;
            }

            if (empty($t->id_tecnico_asignado) && ! in_array($estNorm, ['resuelto', 'cerrado'], true)) {
                $sinAsignarCount++;
            }

            $prioNom = trim((string) ($t->prioridad?->nivel ?? ''));
            if ($prioNom !== '') {
                $conteoPrioridad[$prioNom] = ($conteoPrioridad[$prioNom] ?? 0) + 1;
            }
        }

        $totalTickets = $abiertos + $enProceso + $resueltos;
        $pctAbiertos = $totalTickets > 0 ? (int) round(($abiertos / $totalTickets) * 100) : 0;
        $pctProceso = $totalTickets > 0 ? (int) round(($enProceso / $totalTickets) * 100) : 0;
        $pctResueltos = $totalTickets > 0 ? max(0, 100 - $pctAbiertos - $pctProceso) : 0;
        $tasaResolucion = $totalTickets > 0 ? (int) round(($resueltos / $totalTickets) * 100) : 0;
        $usuariosActivosCount = $usuarios->where('estado', 'Activo')->count();

        // KPIs reales de EvaluacionesIA
        $iaTotalConsultas = 0;
        $iaEvaluadas = 0;
        $iaAceptadas = 0;
        $iaTasaAceptacion = null;
        $iaLatenciaPromedioMs = 0;

        if ($esAdmin || $esSupervisor || $esTecnico) {
            $iaQuery = EvaluacionIa::query();
            if ($esTecnico && ! $esAdmin && ! $esSupervisor) {
                $iaQuery->where('id_usuario_tecnico', $usuario->id);
            }
            $iaTotalConsultas = (int) (clone $iaQuery)->count();
            if ($iaTotalConsultas > 0) {
                $iaEvaluadas = (int) (clone $iaQuery)->where('decision_tecnico', '!=', 'pendiente')->count();
                $iaAceptadas = (int) (clone $iaQuery)->whereIn('decision_tecnico', ['aceptada', 'modificada'])->count();
                $iaTasaAceptacion = $iaEvaluadas > 0
                    ? (int) round(($iaAceptadas / $iaEvaluadas) * 100)
                    : null;
                $iaLatenciaPromedioMs = (int) round((float) ((clone $iaQuery)->avg('latencia_ms') ?? 0));
            }
        }

        $nombreUsuario = $usuario->nombre_completo ?: 'Usuario Conectado';
        $partesNombre = preg_split('/\s+/', $nombreUsuario) ?: ['Usuario'];
        $primerNombre = $partesNombre[0] ?? 'Usuario';
        $iniciales = UiHelper::iniciales($nombreUsuario);

        $moduloTicketsPrincipal = $esSolicitante
            ? 'modulo-mis-tickets'
            : (($esAdmin || $esSupervisor) ? 'modulo-supervisor' : 'modulo-tecnico');

        $ticketsJs = $tickets->map(function (Ticket $t): array {
            return [
                'id' => $t->id,
                'codigo_ticket' => $t->codigo_ticket,
                'titulo' => $t->titulo,
                'servicio' => $t->servicio?->nombre ?? '',
                'estado' => $t->estado?->nombre ?? '',
                'email_solicitante' => $t->solicitante?->email ?? '',
            ];
        })->values()->all();

        return view('erp.panel', [
            'usuario' => $usuario,
            'rolNombre' => $rolNombre,
            'rolNorm' => $rolNorm,
            'esAdmin' => $esAdmin,
            'esSupervisor' => $esSupervisor,
            'esTecnico' => $esTecnico,
            'esSolicitante' => $esSolicitante,
            'nombreUsuario' => $nombreUsuario,
            'primerNombre' => $primerNombre,
            'iniciales' => $iniciales,
            'moduloTicketsPrincipal' => $moduloTicketsPrincipal,
            'tickets' => $tickets,
            'ticketsJs' => $ticketsJs,
            'tecnicos' => $tecnicos,
            'usuarios' => $usuarios,
            'historial' => $historial,
            'roles' => $roles,
            'servicios' => $servicios,
            'categorias' => $categorias,
            'prioridades' => $prioridades,
            'estados' => $estados,
            'articulosConocimiento' => $articulosConocimiento,
            'evaluacionesIa' => $evaluacionesIa,
            'casosExperimento' => $casosExperimento,
            'casosExperimentoJs' => $casosExperimentoJs,
            'metricasExperimento' => $metricasExperimento,
            'abiertos' => $abiertos,
            'enProceso' => $enProceso,
            'resueltos' => $resueltos,
            'totalTickets' => $totalTickets,
            'sinAsignarCount' => $sinAsignarCount,
            'pctAbiertos' => $pctAbiertos,
            'pctProceso' => $pctProceso,
            'pctResueltos' => $pctResueltos,
            'tasaResolucion' => $tasaResolucion,
            'conteoPrioridad' => $conteoPrioridad,
            'usuariosActivosCount' => $usuariosActivosCount,
            'iaTotalConsultas' => $iaTotalConsultas,
            'iaEvaluadas' => $iaEvaluadas,
            'iaAceptadas' => $iaAceptadas,
            'iaTasaAceptacion' => $iaTasaAceptacion,
            'iaLatenciaPromedioMs' => $iaLatenciaPromedioMs,
        ]);
    }
}
