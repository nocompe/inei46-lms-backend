<?php

use App\Http\Controllers\AsignacionController;
use App\Http\Controllers\AsistenciaController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\BrowserlessController;
use App\Http\Controllers\CalificacionController;
use App\Http\Controllers\CitacionController;
use App\Http\Controllers\ContenidoController;
use App\Http\Controllers\CursoController;
use App\Http\Controllers\EntregaController;
use App\Http\Controllers\EvaluacionController;
use App\Http\Controllers\MatriculaController;
use App\Http\Controllers\MeController;
use App\Http\Controllers\MensajeController;
use App\Http\Controllers\NotificacionController;
use App\Http\Controllers\ObservacionController;
use App\Http\Controllers\PadreController;
use App\Http\Controllers\PagoController;
use App\Http\Controllers\SolicitudMatriculaController;
use App\Http\Controllers\TareaController;
use App\Http\Controllers\UserController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Rutas públicas (con rate-limit)
|--------------------------------------------------------------------------
*/
Route::post('/login', [AuthController::class, 'login'])->middleware('throttle:10,1');
Route::post('/register', [AuthController::class, 'register'])->middleware('throttle:5,1');

// Webhook de la pasarela: público por naturaleza, protegido por firma HMAC (ver PagoController).
Route::post('/pagos/webhook', [PagoController::class, 'confirmarWebhook'])->middleware('throttle:30,1');

/*
|--------------------------------------------------------------------------
| Rutas autenticadas (token Sanctum)
|--------------------------------------------------------------------------
*/
Route::middleware('auth:sanctum')->group(function () {

    Route::post('/logout', [AuthController::class, 'logout']);

    // ---- Lecturas generales (cualquier rol autenticado) ----
    Route::get('/cursos', [CursoController::class, 'index']);
    Route::get('/matriculas', [MatriculaController::class, 'index']);
    Route::get('/matriculas/{id}/constancia', [MatriculaController::class, 'constancia']);
    Route::get('/horarios/grado-seccion', [MatriculaController::class, 'horarioMaestro']);
    Route::get('/tareas', [TareaController::class, 'index']);
    Route::get('/tareas/{id}', [TareaController::class, 'show']);
    Route::get('/cursos/{id}/contenido', [ContenidoController::class, 'porCurso']);
    Route::get('/contenidos/{id}', [ContenidoController::class, 'mostrar']);
    Route::get('/asignaciones', [AsignacionController::class, 'index']);
    Route::get('/asistencias', [AsistenciaController::class, 'porCursoFecha']);
    Route::get('/observaciones', [ObservacionController::class, 'index']);
    Route::get('/citaciones', [CitacionController::class, 'index']);
    Route::get('/pagos', [PagoController::class, 'porEstudiante']);
    Route::get('/pagos/transaccion/{transactionId}', [PagoController::class, 'consultarTransaccion']);
    Route::get('/estudiantes/{id}/calificaciones', [CalificacionController::class, 'porEstudiante']);
    Route::get('/estudiantes/{id}/asistencias', [AsistenciaController::class, 'porEstudiante']);
    Route::get('/estudiantes/{id}/boleta', [CalificacionController::class, 'boleta']);

    // ---- Me (identidad verificada contra el token en MeController) ----
    Route::get('/me/cursos', [MeController::class, 'cursos']);
    Route::get('/me/tareas', [MeController::class, 'tareas']);
    Route::get('/me/resumen', [MeController::class, 'resumen']);
    Route::get('/me/estudiantes', [MeController::class, 'estudiantes']);
    Route::get('/me/perfil', [MeController::class, 'perfil']);
    Route::put('/me/perfil', [MeController::class, 'actualizarPerfil']);
    Route::get('/me/horario', [AsignacionController::class, 'horarioEstudiante']);

    // ---- Mensajes y notificaciones ----
    Route::get('/mensajes/bandeja', [MensajeController::class, 'bandeja']);
    Route::get('/mensajes/enviados', [MensajeController::class, 'enviados']);
    Route::post('/mensajes', [MensajeController::class, 'enviar']);
    Route::patch('/mensajes/{id}/leido', [MensajeController::class, 'marcarLeido']);
    Route::get('/notificaciones', [NotificacionController::class, 'index']);
    Route::patch('/notificaciones/{id}/leida', [NotificacionController::class, 'marcarLeida']);

    // ---- Estudiante ----
    Route::middleware('role:estudiante')->group(function () {
        Route::post('/entregas', [EntregaController::class, 'store']);
        Route::get('/evaluaciones/{id}/rendir', [EvaluacionController::class, 'rendir']);
        Route::post('/evaluaciones/{id}/entregar', [EvaluacionController::class, 'entregar']);
    });

    // ---- Padre ----
    Route::middleware('role:padre,admin')->group(function () {
        Route::get('/padre/hijos', [PadreController::class, 'hijos']);
        Route::post('/solicitudes-matricula', [SolicitudMatriculaController::class, 'store']);
        Route::post('/solicitudes-matricula/{id}/documentos', [SolicitudMatriculaController::class, 'agregarDocumentos']);
        Route::post('/pagos/{id}/iniciar-transaccion', [PagoController::class, 'iniciarTransaccion']);
        Route::patch('/pagos/{id}/pagar', [PagoController::class, 'marcarPagado']);
    });
    Route::get('/solicitudes-matricula', [SolicitudMatriculaController::class, 'index']);
    Route::get('/solicitudes-matricula/{id}', [SolicitudMatriculaController::class, 'show']);

    // ---- Docente y Admin ----
    Route::middleware('role:docente,admin')->group(function () {
        Route::post('/tareas', [TareaController::class, 'store']);
        Route::put('/tareas/{id}', [TareaController::class, 'update']);
        Route::delete('/tareas/{id}', [TareaController::class, 'destroy']);
        Route::get('/tareas/{id}/entregas', [EntregaController::class, 'porTarea']);
        Route::post('/calificaciones', [CalificacionController::class, 'store']);
        Route::get('/evaluaciones/{tareaId}/respuestas/{estudianteId}', [EvaluacionController::class, 'respuestasDeEstudiante']);
        Route::post('/evaluaciones/respuestas/{id}/calificar', [EvaluacionController::class, 'calificarRespuesta']);
        Route::post('/asistencias', [AsistenciaController::class, 'guardar']);
        Route::post('/unidades', [ContenidoController::class, 'crearUnidad']);
        Route::put('/unidades/{id}', [ContenidoController::class, 'actualizarUnidad']);
        Route::delete('/unidades/{id}', [ContenidoController::class, 'eliminarUnidad']);
        Route::post('/contenidos', [ContenidoController::class, 'crearContenido']);
        Route::put('/contenidos/{id}', [ContenidoController::class, 'actualizar']);
        Route::delete('/contenidos/{id}', [ContenidoController::class, 'eliminar']);
        Route::post('/observaciones', [ObservacionController::class, 'store']);
        Route::post('/citaciones', [CitacionController::class, 'store']);
    });

    // ---- Solo Admin ----
    Route::middleware('role:admin')->group(function () {
        // Usuarios
        Route::get('/usuarios', [UserController::class, 'porRol']);
        Route::get('/usuarios/dni/{dni}', [UserController::class, 'findByDni']);
        Route::get('/usuarios/{id}', [UserController::class, 'show']);
        Route::post('/usuarios', [UserController::class, 'store']);
        Route::put('/usuarios/{id}', [UserController::class, 'update']);
        Route::delete('/usuarios/{id}', [UserController::class, 'destroy']);

        // Cursos y matrículas
        Route::post('/cursos', [CursoController::class, 'store']);
        Route::put('/cursos/{id}', [CursoController::class, 'update']);
        Route::delete('/cursos/{id}', [CursoController::class, 'destroy']);
        Route::post('/matriculas', [MatriculaController::class, 'store']);
        Route::put('/matriculas/{id}', [MatriculaController::class, 'update']);
        Route::delete('/matriculas/{id}', [MatriculaController::class, 'destroy']);
        Route::post('/estudiantes/{id}/auto-matricular', [MatriculaController::class, 'autoMatricular']);
        Route::post('/estudiantes/auto-matricular-todos', [MatriculaController::class, 'autoMatricularTodos']);

        // Asignaciones
        Route::post('/asignaciones', [AsignacionController::class, 'store']);
        Route::delete('/asignaciones/{id}', [AsignacionController::class, 'destroy']);

        // Vínculos padre-estudiante
        Route::get('/padre-estudiante', [PadreController::class, 'vinculosAdmin']);
        Route::post('/padre-estudiante', [PadreController::class, 'vincular']);
        Route::delete('/padre-estudiante/{padreId}/{estudianteId}', [PadreController::class, 'desvincular']);

        // Revisión de solicitudes de matrícula
        Route::patch('/solicitudes-matricula/{id}/aprobar', [SolicitudMatriculaController::class, 'aprobar']);
        Route::patch('/solicitudes-matricula/{id}/rechazar', [SolicitudMatriculaController::class, 'rechazar']);
        Route::patch('/solicitudes-matricula/{id}/observar', [SolicitudMatriculaController::class, 'observar']);

        // Pagos (gestión)
        Route::post('/pagos', [PagoController::class, 'store']);
        Route::patch('/pagos/{id}/anular', [PagoController::class, 'anular']);

        // Notificaciones masivas
        Route::post('/notificaciones', [NotificacionController::class, 'emitir']);

        // Reportes PDF de listados
        Route::get('/observaciones/pdf', [ObservacionController::class, 'pdf']);
        Route::get('/citaciones/pdf', [CitacionController::class, 'pdf']);
        Route::get('/pagos/pdf', [PagoController::class, 'pdf']);
        Route::get('/reportes/matriculados', [MatriculaController::class, 'reporteMatriculados']);

        // Browserless.io (utilidades PDF/screenshot)
        Route::prefix('/browserless')->group(function () {
            Route::post('/pdf', [BrowserlessController::class, 'generatePDF']);
            Route::post('/pdf-url', [BrowserlessController::class, 'generatePDFFromUrl']);
            Route::post('/screenshot', [BrowserlessController::class, 'takeScreenshot']);
            Route::post('/screenshot-url', [BrowserlessController::class, 'takeScreenshotFromUrl']);
            Route::get('/usage-stats', [BrowserlessController::class, 'getUsageStats']);
            Route::get('/test-connection', [BrowserlessController::class, 'testConnection']);
        });
    });
});
