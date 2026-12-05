<?php
// index.php - Front Controller principal de HelpDesk RAG

require_once __DIR__ . '/app/services/SecurityHelper.php';
SecurityHelper::registrarManejadoresGlobales();
SecurityHelper::iniciarSesionSegura();

require_once __DIR__ . '/config/conexion.php';
require_once __DIR__ . '/app/controllers/TicketController.php';
require_once __DIR__ . '/app/controllers/AuthController.php';
require_once __DIR__ . '/app/controllers/PanelController.php';
require_once __DIR__ . '/app/controllers/UsuarioController.php';
require_once __DIR__ . '/app/controllers/CatalogoController.php';
require_once __DIR__ . '/app/controllers/ConocimientoController.php';
require_once __DIR__ . '/app/controllers/IaController.php';

$ruta = trim($_GET['ruta'] ?? 'inicio');

switch ($ruta) {
    case 'inicio':
        require __DIR__ . '/views/publico/index.php';
        break;

    case 'ticket':
        TicketController::formulario();
        break;

    case 'seguimiento':
        require __DIR__ . '/views/publico/seguimiento.php';
        break;

    case 'login':
        AuthController::mostrarLogin();
        break;

    case 'autenticar':
        AuthController::autenticar();
        break;

    case 'registrar':
    case 'registrar-usuario':
        AuthController::registrar();
        break;

    case 'logout':
        AuthController::logout();
        break;

    case 'panel':
        PanelController::mostrar();
        break;

    case 'guardar-ticket':
        TicketController::guardar();
        break;

    case 'asignar-ticket':
        TicketController::asignarTecnico();
        break;

    case 'resolver-ticket':
        TicketController::resolver();
        break;

    case 'cerrar-ticket':
        TicketController::cerrar();
        break;

    case 'ver-evidencia':
        TicketController::verEvidencia();
        break;

    case 'api-consultar-ticket':
    case 'consultar-ticket':
        TicketController::consultarPublico();
        break;

    case 'crear-usuario':
        UsuarioController::crear();
        break;

    case 'cambiar-estado-usuario':
        UsuarioController::cambiarEstado();
        break;

    case 'crear-servicio':
        CatalogoController::crearServicio();
        break;

    case 'crear-categoria':
        CatalogoController::crearCategoria();
        break;

    case 'crear-prioridad':
        CatalogoController::crearPrioridad();
        break;

    case 'crear-estado':
        CatalogoController::crearEstado();
        break;

    case 'crear-conocimiento':
        ConocimientoController::crear();
        break;

    case 'editar-conocimiento':
        ConocimientoController::actualizar();
        break;

    case 'cambiar-estado-conocimiento':
        ConocimientoController::cambiarEstado();
        break;

    case 'api-consultar-rag':
        IaController::consultarRag();
        break;

    case 'api-decision-ia':
        IaController::registrarDecision();
        break;

    default:
        SecurityHelper::responderError(
            404,
            'La página o recurso solicitado no existe en la plataforma HelpDesk RAG.'
        );
        break;
}
