<?php
// app/controllers/PanelController.php - Controlador del panel ERP dividido por roles

require_once __DIR__ . '/../../config/conexion.php';
require_once __DIR__ . '/../models/TicketModel.php';
require_once __DIR__ . '/../models/UsuarioModel.php';
require_once __DIR__ . '/../models/HistorialModel.php';
require_once __DIR__ . '/../models/CatalogoModel.php';
require_once __DIR__ . '/../models/ConocimientoModel.php';
require_once __DIR__ . '/../models/EvaluacionIaModel.php';
require_once __DIR__ . '/../services/SecurityHelper.php';

class PanelController {
    public static function mostrar(): void {
        if (empty($_SESSION['usuario_id'])) {
            $_SESSION['auth_error'] = 'Tu sesión expiró o debes iniciar sesión para acceder al panel.';
            header('Location: index.php?ruta=login');
            exit;
        }

        $idUsuario = (int)$_SESSION['usuario_id'];
        $rolId     = (int)($_SESSION['usuario_rol_id'] ?? 1);
        $rolNombre = $_SESSION['usuario_rol_nombre'] ?? 'Solicitante';
        $rolNorm   = strtolower(trim($rolNombre));

        $esAdmin       = ($rolId === 4) || in_array($rolNorm, ['administrador', 'admin'], true);
        $esSupervisor  = ($rolId === 2) || in_array($rolNorm, ['supervisor', 'supervisor de soporte'], true);
        $esTecnico     = ($rolId === 3) || in_array($rolNorm, ['tecnico', 'técnico', 'tecnico ti', 'técnico ti'], true);
        $esSolicitante = ($rolId === 1) || in_array($rolNorm, ['solicitante'], true);

        if (!$esAdmin && !$esSupervisor && !$esTecnico && !$esSolicitante) {
            $esSolicitante = true;
        }

        // Mensajes flash del panel
        $panelExito = $_SESSION['panel_exito'] ?? null;
        $panelError = $_SESSION['panel_error'] ?? null;
        unset($_SESSION['panel_exito'], $_SESSION['panel_error']);

        $tickets     = [];
        $tecnicos    = [];
        $usuarios    = [];
        $historial   = [];
        $roles       = [];
        $servicios             = [];
        $categorias            = [];
        $prioridades           = [];
        $estados               = [];
        $articulosConocimiento = [];
        $evaluacionesIa        = [];
        $metricasIa            = [
            'total'                => 0,
            'evaluadas'            => 0,
            'aceptada'             => 0,
            'modificada'           => 0,
            'descartada'           => 0,
            'pendiente'            => 0,
            'tasa_aceptacion'      => null,
            'tasa_adopcion_total'  => null,
            'latencia_promedio_ms' => null,
            'total_con_rag'        => 0,
            'total_sin_rag'        => 0,
            'latencia_con_rag_ms'  => null,
            'latencia_sin_rag_ms'  => null,
        ];
        $metricas              = ['abiertos' => 0, 'en_proceso' => 0, 'resueltos' => 0];

        try {
            $pdo               = Conexion::getConexion();
            $ticketModel       = new TicketModel($pdo);
            $usuarioModel      = new UsuarioModel($pdo);
            $historialModel    = new HistorialModel($pdo);
            $catalogoModel     = new CatalogoModel($pdo);
            $conocimientoModel = new ConocimientoModel($pdo);
            $evaluacionIaModel = new EvaluacionIaModel($pdo);

            // Catálogos dinámicos desde MySQL (reemplazan selects hardcodeados)
            $servicios   = $catalogoModel->listarServicios();
            $categorias  = $catalogoModel->listarCategorias();
            $prioridades = $catalogoModel->listarPrioridades();
            $estados     = $catalogoModel->listarEstados();

            if ($esAdmin) {
                $tickets               = $ticketModel->listarTodosParaGestion();
                $tecnicos              = $usuarioModel->listarTecnicosActivos();
                $usuarios              = $usuarioModel->listarTodos();
                $roles                 = $usuarioModel->obtenerRoles();
                $historial             = $historialModel->listarRecientes(50);
                $articulosConocimiento = $conocimientoModel->listarTodos();
                $evaluacionesIa        = $evaluacionIaModel->listarRecientes(30);
                $metricasIa            = $evaluacionIaModel->obtenerMetricas();
            } elseif ($esSupervisor) {
                $tickets               = $ticketModel->listarTodosParaGestion();
                $tecnicos              = $usuarioModel->listarTecnicosActivos();
                $historial             = $historialModel->listarRecientes(50);
                $articulosConocimiento = $conocimientoModel->listarTodos();
                $evaluacionesIa        = $evaluacionIaModel->listarRecientes(30);
                $metricasIa            = $evaluacionIaModel->obtenerMetricas();
            } elseif ($esTecnico) {
                // El técnico ve sus tickets asignados y la Base de Conocimiento activa en modo lectura
                $tickets               = $ticketModel->listarPorTecnicoAsignado($idUsuario);
                $articulosConocimiento = $conocimientoModel->listarActivos();
                $metricasIa            = $evaluacionIaModel->obtenerMetricas();
            } else {
                // El solicitante solo ve los tickets que ha registrado
                $tickets = $ticketModel->listarPorSolicitante($idUsuario);
            }

            // Adjuntar evidencias reales por ticket sin consultas N+1
            if (!empty($tickets)) {
                $idsTickets = array_column($tickets, 'id');
                $evidenciasMapa = $ticketModel->listarEvidenciasPorTickets($idsTickets);
                foreach ($tickets as &$t) {
                    $tid = (int)($t['id'] ?? 0);
                    $t['evidencias'] = $evidenciasMapa[$tid] ?? [];
                }
                unset($t);
            }

            $metricas = self::calcularMetricas($tickets);
        } catch (Throwable $e) {
            if (SecurityHelper::esErrorConexionBd($e)) {
                throw $e;
            }
            SecurityHelper::registrarError('PanelController::mostrar', $e);
            $panelError = "No fue posible cargar completamente los datos del panel. Intenta recargar en unos momentos.";
        }

        require __DIR__ . '/../../views/erp/panel.php';
    }

    private static function calcularMetricas(array $tickets): array {
        $abiertos  = 0;
        $enProceso = 0;
        $resueltos = 0;

        foreach ($tickets as $t) {
            $estado = strtolower(trim($t['estado'] ?? ''));

            if (in_array($estado, ['registrado', 'abierto', 'pendiente'], true)) {
                $abiertos++;
            } elseif (in_array($estado, ['en atencion', 'en atención', 'en proceso', 'asignado', 'en espera de usuario'], true)) {
                $enProceso++;
            } elseif (in_array($estado, ['resuelto', 'cerrado'], true)) {
                $resueltos++;
            }
        }

        return [
            'abiertos'   => $abiertos,
            'en_proceso' => $enProceso,
            'resueltos'  => $resueltos
        ];
    }
}
