<?php
// index.php - Front Controller principal de HelpDesk RAG

if (session_status() === PHP_SESSION_NONE) {
    @session_start();
}

require_once __DIR__ . '/config/conexion.php';
require_once __DIR__ . '/app/controllers/TicketController.php';
require_once __DIR__ . '/app/controllers/AuthController.php';
require_once __DIR__ . '/app/controllers/PanelController.php';
require_once __DIR__ . '/app/controllers/UsuarioController.php';
require_once __DIR__ . '/app/controllers/CatalogoController.php';

$ruta = trim($_GET['ruta'] ?? 'inicio');

switch ($ruta) {
    case 'inicio':
        require __DIR__ . '/views/publico/index.php';
        break;

    case 'ticket':
        require __DIR__ . '/views/publico/ticket.php';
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

    default:
        http_response_code(404);
        ?>
        <!DOCTYPE html>
        <html lang="es">
        <head>
            <meta charset="UTF-8">
            <meta name="viewport" content="width=device-width, initial-scale=1.0">
            <title>Página no encontrada - 404</title>
            <link rel="stylesheet" href="assets/css/estilos.css">
        </head>
        <body class="pagina-publica">
            <main class="contenedor-publico" style="text-align: center;">
                <div class="form-publico">
                    <h1 style="font-size: 64px; color: #1a73e8; margin: 0 0 10px;">404</h1>
                    <h2 style="margin: 0 0 12px; color: #202124;">Página no encontrada</h2>
                    <p style="color: #5f6368; margin-bottom: 24px;">La ruta solicitada (<code><?= htmlspecialchars($ruta) ?></code>) no existe en la plataforma.</p>
                    <a href="index.php?ruta=inicio" class="btn-google" style="display: inline-block; text-decoration: none;">Volver al Inicio</a>
                </div>
            </main>
        </body>
        </html>
        <?php
        break;
}