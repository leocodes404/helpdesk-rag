<?php

use App\Http\Controllers\AdminController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\ConocimientoController;
use App\Http\Controllers\ExperimentoController;
use App\Http\Controllers\IaController;
use App\Http\Controllers\PanelController;
use App\Http\Controllers\PublicoController;
use App\Http\Controllers\TicketGestionController;
use App\Http\Controllers\TotoChatController;
use Illuminate\Support\Facades\Route;

// ====================================================================
// ZONA PÚBLICA
// ====================================================================
Route::get('/', [PublicoController::class, 'index'])->name('inicio');
Route::get('/ticket', [PublicoController::class, 'create'])->name('ticket.create');
Route::post('/ticket', [PublicoController::class, 'store'])->name('ticket.store');
Route::get('/confirmacion', [PublicoController::class, 'confirmacion'])->name('ticket.confirmacion');
Route::get('/seguimiento', [PublicoController::class, 'seguimiento'])->name('ticket.seguimiento');
Route::get('/api/tickets/consultar', [PublicoController::class, 'consultarApi'])->name('api.ticket.consultar');
Route::post('/api/toto/chat', [TotoChatController::class, 'chat'])->name('api.toto.chat');

// ====================================================================
// AUTENTICACIÓN
// ====================================================================
Route::get('/login', [AuthController::class, 'showLogin'])->name('login');
Route::post('/login', [AuthController::class, 'login'])->name('login.store');
Route::post('/registro', [AuthController::class, 'register'])->name('registro.store');
Route::post('/logout', [AuthController::class, 'logout'])->middleware('auth')->name('logout');

// ====================================================================
// PANEL INTERNO (AUTENTICADO + VERIFICACIÓN DE USUARIO ACTIVO Y RBAC)
// ====================================================================
Route::middleware(['auth', 'rol'])->prefix('panel')->group(function () {
    Route::get('/', [PanelController::class, 'index'])->name('panel');

    Route::get('/evidencias/{evidencia}', [TicketGestionController::class, 'verEvidencia'])
        ->name('panel.evidencias.ver');

    // Supervisión y Administración
    Route::middleware('rol:Supervisor,Administrador')->group(function () {
        Route::post('/tickets/asignar', [TicketGestionController::class, 'asignar'])
            ->name('panel.tickets.asignar');
        Route::post('/tickets/cerrar', [TicketGestionController::class, 'cerrar'])
            ->name('panel.tickets.cerrar');

        // Base de Conocimiento (CRUD + Versionado RF-18)
        Route::post('/conocimiento', [ConocimientoController::class, 'store'])
            ->name('panel.conocimiento.store');
        Route::match(['put', 'post'], '/conocimiento/{articulo}', [ConocimientoController::class, 'update'])
            ->name('panel.conocimiento.update');
        Route::post('/conocimiento/{articulo}/estado', [ConocimientoController::class, 'toggle'])
            ->name('panel.conocimiento.toggle');

        // Clasificación asistida IA en triaje
        Route::post('/ia/clasificar', [IaController::class, 'clasificar'])
            ->name('panel.ia.clasificar');

        // Módulo de Experimentación Controlada (50 casos sin_rag vs. con_rag)
        Route::post('/experimento/casos/{caso}/ejecutar', [ExperimentoController::class, 'ejecutar'])
            ->name('panel.experimento.ejecutar');
        Route::post('/experimento/evaluaciones/{evaluacion}/calificar', [ExperimentoController::class, 'calificar'])
            ->name('panel.experimento.calificar');
        Route::get('/experimento/exportar-csv', [ExperimentoController::class, 'exportarCsv'])
            ->name('panel.experimento.csv');
    });

    // Seguimiento y comentarios operativos (sin cerrar el ticket)
    Route::middleware('rol:Tecnico,Supervisor,Administrador')->group(function () {
        Route::post('/tickets/comentar', [TicketGestionController::class, 'comentar'])
            ->name('panel.tickets.comentar');
    });

    // Atención técnica y Administración
    Route::middleware('rol:Tecnico,Administrador')->group(function () {
        Route::post('/tickets/resolver', [TicketGestionController::class, 'resolver'])
            ->name('panel.tickets.resolver');

        // Asistente RAG TOTO + Veredicto humano inmutable (CU-13)
        Route::post('/ia/recomendar', [IaController::class, 'recomendar'])
            ->name('panel.ia.recomendar');
        Route::post('/ia/evaluaciones/{evaluacion}/decision', [IaController::class, 'registrarDecision'])
            ->name('panel.ia.decision');
    });

    // Administración integral (usuarios y catálogos)
    Route::middleware('rol:Administrador')->group(function () {
        Route::post('/usuarios', [AdminController::class, 'storeUsuario'])
            ->name('panel.usuarios.store');
        Route::match(['put', 'post'], '/usuarios/{usuario}', [AdminController::class, 'updateUsuario'])
            ->name('panel.usuarios.update');
        Route::post('/usuarios/{usuario}/estado', [AdminController::class, 'toggleUsuario'])
            ->name('panel.usuarios.toggle');

        Route::post('/catalogos/servicios', [AdminController::class, 'storeServicio'])
            ->name('panel.servicios.store');
        Route::match(['put', 'post'], '/catalogos/servicios/{servicio}', [AdminController::class, 'updateServicio'])
            ->name('panel.servicios.update');
        Route::post('/catalogos/servicios/{servicio}/estado', [AdminController::class, 'toggleServicio'])
            ->name('panel.servicios.toggle');

        Route::post('/catalogos/categorias', [AdminController::class, 'storeCategoria'])
            ->name('panel.categorias.store');
        Route::match(['put', 'post'], '/catalogos/categorias/{categoria}', [AdminController::class, 'updateCategoria'])
            ->name('panel.categorias.update');
        Route::post('/catalogos/categorias/{categoria}/estado', [AdminController::class, 'toggleCategoria'])
            ->name('panel.categorias.toggle');

        Route::post('/catalogos/prioridades', [AdminController::class, 'storePrioridad'])
            ->name('panel.prioridades.store');
        Route::match(['put', 'post'], '/catalogos/prioridades/{prioridad}', [AdminController::class, 'updatePrioridad'])
            ->name('panel.prioridades.update');
        Route::post('/catalogos/prioridades/{prioridad}/estado', [AdminController::class, 'togglePrioridad'])
            ->name('panel.prioridades.toggle');

        Route::post('/catalogos/estados', [AdminController::class, 'storeEstado'])
            ->name('panel.estados.store');
    });
});
