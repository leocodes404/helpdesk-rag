<?php
// app/controllers/PanelController.php - Controlador del panel ERP dividido por roles

require_once __DIR__ . '/../../config/conexion.php';
require_once __DIR__ . '/../models/TicketModel.php';
require_once __DIR__ . '/../models/UsuarioModel.php';
require_once __DIR__ . '/../models/HistorialModel.php';

class PanelController {
    public static function mostrar(): void {
        if (empty($_SESSION['usuario_id'])) {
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

        $tickets   = [];
        $tecnicos  = [];
        $usuarios  = [];
        $historial = [];
        $roles     = [];
        $metricas  = ['abiertos' => 0, 'en_proceso' => 0, 'resueltos' => 0];

        try {
            $pdo            = Conexion::getConexion();
            $ticketModel    = new TicketModel($pdo);
            $usuarioModel   = new UsuarioModel($pdo);
            $historialModel = new HistorialModel($pdo);

            if ($esAdmin) {
                $tickets   = $ticketModel->listarTodosParaGestion();
                $tecnicos  = $usuarioModel->listarTecnicosActivos();
                $usuarios  = $usuarioModel->listarTodos();
                $roles     = $usuarioModel->obtenerRoles();
                $historial = $historialModel->listarRecientes(50);
            } elseif ($esSupervisor) {
                $tickets   = $ticketModel->listarTodosParaGestion();
                $tecnicos  = $usuarioModel->listarTecnicosActivos();
                $historial = $historialModel->listarRecientes(50);
            } elseif ($esTecnico) {
                // El técnico solo ve los tickets asignados a él
                $tickets = $ticketModel->listarPorTecnicoAsignado($idUsuario);
            } else {
                // El solicitante solo ve los tickets que ha registrado
                $tickets = $ticketModel->listarPorSolicitante($idUsuario);
            }

            $metricas = self::calcularMetricas($tickets);
        } catch (Throwable $e) {
            $panelError = "Error al cargar los datos del panel: " . $e->getMessage();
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