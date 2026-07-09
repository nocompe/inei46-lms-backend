<?php

namespace App\Examples;

use App\Services\BrowserlessService;
use Illuminate\Support\Facades\Storage;

/**
 * EJEMPLOS DE USO DE BROWSERLESS.IO EN LMS
 * 
 * Este archivo contiene ejemplos prácticos de cómo usar
 * Browserless.io para generar PDFs y screenshots en el LMS
 */

class BrowserlessExamples
{
    protected $browserless;

    public function __construct(BrowserlessService $browserless)
    {
        $this->browserless = $browserless;
    }

    /**
     * EJEMPLO 1: Generar Certificado de Finalización en PDF
     * 
     * Generar un certificado para un estudiante que completó un curso
     */
    public function generarCertificadoFinalizacion($estudiante, $curso)
    {
        // Renderizar el template del certificado
        $html = view('certificados.finalizacion', [
            'estudiante' => $estudiante,
            'curso' => $curso,
            'fecha' => now()->format('d/m/Y'),
            'firmaDigital' => base64_encode('firma'),
        ])->render();

        // Generar el PDF
        $pdf = $this->browserless->generatePDF($html, [
            'format' => 'A4',
            'printBackground' => true,
            'margin' => [
                'top' => '0.5in',
                'right' => '0.5in',
                'bottom' => '0.5in',
                'left' => '0.5in'
            ]
        ]);

        if ($pdf === false) {
            return null;
        }

        // Guardar en storage
        $filename = "certificados/{$estudiante->id}_{$curso->id}.pdf";
        Storage::disk('public')->put($filename, $pdf);

        return $filename;
    }

    /**
     * EJEMPLO 2: Generar Reporte de Calificaciones en PDF
     * 
     * Crear un reporte con todas las calificaciones del período
     */
    public function generarReporteCalificaciones($estudiante, $periodo)
    {
        $calificaciones = $estudiante->calificaciones()
            ->where('periodo', $periodo)
            ->with('tarea', 'curso')
            ->get();

        $html = view('reportes.calificaciones', [
            'estudiante' => $estudiante,
            'calificaciones' => $calificaciones,
            'periodo' => $periodo,
            'promedio' => $calificaciones->avg('nota'),
        ])->render();

        $pdf = $this->browserless->generatePDF($html, [
            'format' => 'A4',
            'printBackground' => true,
        ]);

        if ($pdf === false) {
            return null;
        }

        $filename = "reportes/calificaciones_{$estudiante->id}_{$periodo}.pdf";
        Storage::disk('public')->put($filename, $pdf);

        return $filename;
    }

    /**
     * EJEMPLO 3: Generar Boleta de Pago en PDF
     * 
     * Crear una boleta de pago para descargar
     */
    public function generarBoletaPago($pago)
    {
        $html = view('pagos.boleta', [
            'pago' => $pago,
            'estudiante' => $pago->estudiante,
            'fechaPago' => now()->format('d/m/Y H:i'),
            'referencia' => $pago->id,
        ])->render();

        $pdf = $this->browserless->generatePDF($html, [
            'format' => 'A4',
            'printBackground' => true,
        ]);

        return $pdf;
    }

    /**
     * EJEMPLO 4: Generar Constancia de Asistencia en PDF
     * 
     * Crear una constancia con el reporte de asistencia
     */
    public function generarConstanciaAsistencia($estudiante, $curso)
    {
        $asistencias = $estudiante->asistencias()
            ->where('curso_id', $curso->id)
            ->get();

        $porcentaje = ($asistencias->where('presente', true)->count() / $asistencias->count()) * 100;

        $html = view('constancias.asistencia', [
            'estudiante' => $estudiante,
            'curso' => $curso,
            'totalClases' => $asistencias->count(),
            'presencias' => $asistencias->where('presente', true)->count(),
            'porcentaje' => round($porcentaje, 2),
        ])->render();

        $pdf = $this->browserless->generatePDF($html);

        if ($pdf === false) {
            return null;
        }

        $filename = "constancias/asistencia_{$estudiante->id}_{$curso->id}.pdf";
        Storage::disk('public')->put($filename, $pdf);

        return $filename;
    }

    /**
     * EJEMPLO 5: Capturar Screenshot de Contenido como Imagen
     * 
     * Generar una vista previa visual del contenido
     */
    public function capturarVistaContenido($contenido)
    {
        $html = view('contenidos.preview', [
            'contenido' => $contenido,
        ])->render();

        $screenshot = $this->browserless->takeScreenshot($html, [
            'type' => 'png',
            'fullPage' => true,
            'quality' => 95,
            'width' => 1200,
            'height' => 800,
        ]);

        if ($screenshot === false) {
            return null;
        }

        $filename = "previews/contenido_{$contenido->id}.png";
        Storage::disk('public')->put($filename, $screenshot);

        return $filename;
    }

    /**
     * EJEMPLO 6: Generar Hoja de Tareas Pendientes en PDF
     * 
     * Crear un documento con todas las tareas pendientes del estudiante
     */
    public function generarHojaTareasPendientes($estudiante)
    {
        $tareas = $estudiante->tareasPendientes()
            ->with('curso', 'contenido')
            ->orderBy('fecha_entrega')
            ->get();

        $html = view('tareas.pendientes', [
            'estudiante' => $estudiante,
            'tareas' => $tareas,
            'total' => $tareas->count(),
        ])->render();

        $pdf = $this->browserless->generatePDF($html);

        return $pdf;
    }

    /**
     * EJEMPLO 7: Generar Reporte de Desempeño Docente
     * 
     * Crear un análisis del desempeño académico del docente
     */
    public function generarReporteDesempenoDocente($docente, $periodo)
    {
        $cursos = $docente->cursos()
            ->where('periodo', $periodo)
            ->with('estudiantes', 'calificaciones')
            ->get();

        $estadisticas = [
            'totalEstudiantes' => $cursos->sum(fn($c) => $c->estudiantes->count()),
            'promedioCalificaciones' => $cursos->avg(fn($c) => $c->calificaciones->avg('nota')),
            'cursos' => $cursos->count(),
        ];

        $html = view('reportes.desempenoDocente', [
            'docente' => $docente,
            'cursos' => $cursos,
            'estadisticas' => $estadisticas,
            'periodo' => $periodo,
        ])->render();

        $pdf = $this->browserless->generatePDF($html, [
            'format' => 'A4',
            'printBackground' => true,
        ]);

        return $pdf;
    }

    /**
     * EJEMPLO 8: Generar Horario en PDF
     * 
     * Crear un documento PDF con el horario de un estudiante o docente
     */
    public function generarHorarioPDF($usuario, $semana = null)
    {
        $horarios = $usuario->horarios()
            ->when($semana, fn($q) => $q->where('semana', $semana))
            ->with('curso')
            ->orderBy('dia')
            ->orderBy('hora_inicio')
            ->get();

        $html = view('horarios.pdf', [
            'usuario' => $usuario,
            'horarios' => $horarios,
            'titulo' => $usuario->rol === 'docente' ? 'Horario Docente' : 'Horario Académico',
        ])->render();

        $pdf = $this->browserless->generatePDF($html, [
            'format' => 'A4',
            'printBackground' => true,
            'landscape' => true, // Paisaje para mejor visibilidad
        ]);

        return $pdf;
    }

    /**
     * EJEMPLO 9: Generar Noticia/Comunicado en PDF
     * 
     * Convertir un comunicado a PDF para archivarlo o distribuir
     */
    public function generarComunicadoPDF($noticia)
    {
        $html = view('noticias.pdf', [
            'titulo' => $noticia->titulo,
            'contenido' => $noticia->contenido,
            'autor' => $noticia->autor,
            'fecha' => $noticia->created_at->format('d/m/Y'),
            'imagen' => $noticia->imagen_url,
        ])->render();

        $pdf = $this->browserless->generatePDF($html);

        return $pdf;
    }

    /**
     * EJEMPLO 10: Generar Matriz de Evaluación en PDF
     * 
     * Crear un documento con la matriz de calificaciones de un curso
     */
    public function generarMatrizEvaluacion($curso)
    {
        $estudiantes = $curso->estudiantes()
            ->with(['calificaciones' => fn($q) => $q->where('curso_id', $curso->id)])
            ->get();

        $tareas = $curso->tareas;

        $html = view('evaluaciones.matriz', [
            'curso' => $curso,
            'estudiantes' => $estudiantes,
            'tareas' => $tareas,
            'fechaGeneracion' => now()->format('d/m/Y H:i'),
        ])->render();

        $pdf = $this->browserless->generatePDF($html, [
            'format' => 'A3', // Tamaño más grande para matriz
            'landscape' => true,
            'printBackground' => true,
        ]);

        return $pdf;
    }

    /**
     * INTEGRACIÓN EN UN CONTROLADOR
     * 
     * Ejemplo de cómo usar estos métodos en un controlador real:
     * 
     * namespace App\Http\Controllers;
     * 
     * class CertificadoController extends Controller
     * {
     *     protected $examples;
     *     
     *     public function __construct(BrowserlessExamples $examples)
     *     {
     *         $this->examples = $examples;
     *     }
     *     
     *     public function descargarCertificado($estudianteId, $cursoId)
     *     {
     *         $estudiante = Estudiante::find($estudianteId);
     *         $curso = Curso::find($cursoId);
     *         
     *         $filename = $this->examples->generarCertificadoFinalizacion($estudiante, $curso);
     *         
     *         if (!$filename) {
     *             return response()->json(['error' => 'Error generando certificado'], 500);
     *         }
     *         
     *         return response()->download(
     *             Storage::disk('public')->path($filename),
     *             "certificado_{$estudiante->id}.pdf"
     *         );
     *     }
     * }
     */
}
