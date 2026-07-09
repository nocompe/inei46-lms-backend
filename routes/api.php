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

// Auth
Route::post('/login', [AuthController::class, 'login']);
Route::post('/register', [AuthController::class, 'register']);

// Browserless.io (PDF & Screenshots)
Route::prefix('/browserless')->group(function () {
    Route::post('/pdf', [BrowserlessController::class, 'generatePDF']);
    Route::post('/pdf-url', [BrowserlessController::class, 'generatePDFFromUrl']);
    Route::post('/screenshot', [BrowserlessController::class, 'takeScreenshot']);
    Route::post('/screenshot-url', [BrowserlessController::class, 'takeScreenshotFromUrl']);
    Route::get('/usage-stats', [BrowserlessController::class, 'getUsageStats']);
    Route::get('/test-connection', [BrowserlessController::class, 'testConnection']);
});

// Cursos (CRUD)
Route::get('/cursos', [CursoController::class, 'index']);
Route::post('/cursos', [CursoController::class, 'store']);
Route::put('/cursos/{id}', [CursoController::class, 'update']);
Route::delete('/cursos/{id}', [CursoController::class, 'destroy']);

// Matriculas (CRUD)
Route::get('/matriculas', [MatriculaController::class, 'index']);
Route::post('/matriculas', [MatriculaController::class, 'store']);
Route::put('/matriculas/{id}', [MatriculaController::class, 'update']);
Route::delete('/matriculas/{id}', [MatriculaController::class, 'destroy']);
Route::get('/matriculas/{id}/constancia', [MatriculaController::class, 'constancia']);
Route::get('/reportes/matriculados', [MatriculaController::class, 'reporteMatriculados']);
Route::get('/estudiantes/{id}/boleta', [App\Http\Controllers\CalificacionController::class, 'boleta']);
Route::post('/estudiantes/{id}/auto-matricular', [MatriculaController::class, 'autoMatricular']);
Route::post('/estudiantes/auto-matricular-todos', [MatriculaController::class, 'autoMatricularTodos']);
Route::get('/horarios/grado-seccion', [MatriculaController::class, 'horarioMaestro']);

// Tareas (CRUD)
Route::get('/tareas', [TareaController::class, 'index']);
Route::post('/tareas', [TareaController::class, 'store']);
Route::get('/tareas/{id}', [TareaController::class, 'show']);
Route::put('/tareas/{id}', [TareaController::class, 'update']);
Route::delete('/tareas/{id}', [TareaController::class, 'destroy']);
Route::get('/tareas/{id}/entregas', [EntregaController::class, 'porTarea']);

// Contenidos
Route::get('/cursos/{id}/contenido', [ContenidoController::class, 'porCurso']);
Route::post('/unidades', [ContenidoController::class, 'crearUnidad']);
Route::put('/unidades/{id}', [ContenidoController::class, 'actualizarUnidad']);
Route::delete('/unidades/{id}', [ContenidoController::class, 'eliminarUnidad']);
Route::post('/contenidos', [ContenidoController::class, 'crearContenido']);
Route::get('/contenidos/{id}', [ContenidoController::class, 'mostrar']);
Route::put('/contenidos/{id}', [ContenidoController::class, 'actualizar']);
Route::delete('/contenidos/{id}', [ContenidoController::class, 'eliminar']);

// Entregas y calificaciones
Route::post('/entregas', [EntregaController::class, 'store']);
Route::post('/calificaciones', [CalificacionController::class, 'store']);
Route::get('/estudiantes/{id}/calificaciones', [CalificacionController::class, 'porEstudiante']);

// Asignaciones docente
Route::get('/asignaciones', [AsignacionController::class, 'index']);
Route::post('/asignaciones', [AsignacionController::class, 'store']);
Route::delete('/asignaciones/{id}', [AsignacionController::class, 'destroy']);
Route::get('/me/horario', [AsignacionController::class, 'horarioEstudiante']);

// Usuarios (CRUD admin)
Route::get('/usuarios', [UserController::class, 'porRol']);
Route::get('/usuarios/dni/{dni}', [UserController::class, 'findByDni']);
Route::get('/usuarios/{id}', [UserController::class, 'show']);
Route::post('/usuarios', [UserController::class, 'store']);
Route::put('/usuarios/{id}', [UserController::class, 'update']);
Route::delete('/usuarios/{id}', [UserController::class, 'destroy']);

// Me
Route::get('/me/cursos', [MeController::class, 'cursos']);
Route::get('/me/tareas', [MeController::class, 'tareas']);
Route::get('/me/resumen', [MeController::class, 'resumen']);
Route::get('/me/estudiantes', [MeController::class, 'estudiantes']);
Route::get('/me/perfil', [MeController::class, 'perfil']);
Route::put('/me/perfil', [MeController::class, 'actualizarPerfil']);

// Asistencias
Route::get('/asistencias', [AsistenciaController::class, 'porCursoFecha']);
Route::post('/asistencias', [AsistenciaController::class, 'guardar']);
Route::get('/estudiantes/{id}/asistencias', [AsistenciaController::class, 'porEstudiante']);

// Observaciones
Route::get('/observaciones', [ObservacionController::class, 'index']);
Route::post('/observaciones', [ObservacionController::class, 'store']);

// Citaciones
Route::get('/citaciones', [CitacionController::class, 'index']);
Route::post('/citaciones', [CitacionController::class, 'store']);

// Mensajes y notificaciones
Route::get('/mensajes/bandeja', [MensajeController::class, 'bandeja']);
Route::get('/mensajes/enviados', [MensajeController::class, 'enviados']);
Route::post('/mensajes', [MensajeController::class, 'enviar']);
Route::patch('/mensajes/{id}/leido', [MensajeController::class, 'marcarLeido']);
Route::get('/notificaciones', [NotificacionController::class, 'index']);
Route::post('/notificaciones', [NotificacionController::class, 'emitir']);
Route::patch('/notificaciones/{id}/leida', [NotificacionController::class, 'marcarLeida']);

// Pagos
Route::get('/pagos', [PagoController::class, 'porEstudiante']);
Route::post('/pagos', [PagoController::class, 'store']);
Route::patch('/pagos/{id}/pagar', [PagoController::class, 'marcarPagado']);
Route::patch('/pagos/{id}/anular', [PagoController::class, 'anular']);

// Pasarela de pagos (gateway)
Route::post('/pagos/{id}/iniciar-transaccion', [PagoController::class, 'iniciarTransaccion']);
Route::post('/pagos/webhook', [PagoController::class, 'confirmarWebhook']);
Route::get('/pagos/transaccion/{transactionId}', [PagoController::class, 'consultarTransaccion']);

// Evaluación (rendir + entregar)
Route::get('/evaluaciones/{id}/rendir', [EvaluacionController::class, 'rendir']);
Route::post('/evaluaciones/{id}/entregar', [EvaluacionController::class, 'entregar']);

// Padre
Route::get('/padre/hijos', [PadreController::class, 'hijos']);
Route::get('/padre-estudiante', [PadreController::class, 'vinculosAdmin']);
Route::post('/padre-estudiante', [PadreController::class, 'vincular']);
Route::delete('/padre-estudiante/{padreId}/{estudianteId}', [PadreController::class, 'desvincular']);

// Solicitudes de matrícula (padre crea, admin revisa)
Route::get('/solicitudes-matricula', [SolicitudMatriculaController::class, 'index']);
Route::get('/solicitudes-matricula/{id}', [SolicitudMatriculaController::class, 'show']);
Route::post('/solicitudes-matricula', [SolicitudMatriculaController::class, 'store']);
Route::post('/solicitudes-matricula/{id}/documentos', [SolicitudMatriculaController::class, 'agregarDocumentos']);
Route::patch('/solicitudes-matricula/{id}/aprobar', [SolicitudMatriculaController::class, 'aprobar']);
Route::patch('/solicitudes-matricula/{id}/rechazar', [SolicitudMatriculaController::class, 'rechazar']);
Route::patch('/solicitudes-matricula/{id}/observar', [SolicitudMatriculaController::class, 'observar']);
