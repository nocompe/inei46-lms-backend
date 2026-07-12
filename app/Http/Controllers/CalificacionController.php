<?php

namespace App\Http\Controllers;

use App\Models\Calificacion;
use App\Models\EntregaTarea;
use App\Models\User;
use App\Services\BrowserlessService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Storage;

class CalificacionController extends Controller
{
    use \App\Http\Controllers\Concerns\VerificaAcceso;

    /**
     * Reporte 02 — Boleta de Notas del estudiante en PDF (vía Browserless).
     */
    public function boleta(int $estudianteId, Request $request, BrowserlessService $browserless)
    {
        if ($bloqueo = $this->bloquearSiNoPuedeVerEstudiante($request, $estudianteId)) {
            return $bloqueo;
        }

        $est = User::findOrFail($estudianteId);

        // Notas agrupadas por curso (promedio de las entregas calificadas).
        $entregas = EntregaTarea::with(['tarea.curso', 'calificacion'])
            ->where('estudiante_id', $estudianteId)
            ->get();

        $cursos = $entregas
            ->filter(fn ($e) => $e->tarea && $e->tarea->curso)
            ->groupBy(fn ($e) => $e->tarea->curso->id)
            ->map(function ($items) {
                $curso = $items->first()->tarea->curso;
                $notas = $items->map(fn ($e) => $e->calificacion ? (float) $e->calificacion->puntaje : null)
                    ->filter(fn ($n) => $n !== null);
                return [
                    'codigo' => $curso->codigo,
                    'nombre' => $curso->nombre,
                    'evaluaciones' => $items->count(),
                    'promedio' => $notas->count() ? round($notas->avg(), 2) : null,
                ];
            })
            ->values();

        $conNota = $cursos->filter(fn ($c) => $c['promedio'] !== null);
        $promedioGeneral = $conNota->count() ? round($conNota->avg('promedio'), 2) : null;

        $html = view('pdf.boleta-notas', [
            'nombre' => trim("{$est->nombres} {$est->apellidos}"),
            'dni' => $est->dni,
            'grado' => $est->grado ?? '—',
            'seccion' => $est->seccion ?? '—',
            'cursos' => $cursos,
            'promedio' => $promedioGeneral !== null ? number_format($promedioGeneral, 2) : '—',
            'emitido' => Carbon::now()->format('d/m/Y H:i'),
        ])->render();

        $pdf = $browserless->generatePDF($html, ['format' => 'A4', 'printBackground' => true]);

        if ($pdf === false) {
            return response()->json(['error' => 'No se pudo generar la boleta de notas.'], 500);
        }

        Storage::put("reportes/boleta-notas-{$estudianteId}-" . Carbon::now()->format('Ymd_His') . '.pdf', $pdf);

        return response($pdf, 200)
            ->header('Content-Type', 'application/pdf')
            ->header('Content-Disposition', 'inline; filename="boleta-notas-' . $estudianteId . '.pdf"');
    }

    public function store(Request $request): JsonResponse
    {
        $data = $request->validate([
            'entrega_id' => ['required', 'exists:entregas_tarea,id'],
            'puntaje' => ['required', 'numeric', 'min:0', 'max:100'],
            'observacion' => ['nullable', 'string', 'max:500'],
        ]);

        $entrega = EntregaTarea::with('tarea')->findOrFail($data['entrega_id']);

        // Ownership: solo el docente del curso (o el admin) puede calificar la entrega.
        if ($bloqueo = $this->bloquearSiCursoNoDelDocente($request, $entrega->tarea->curso_id)) {
            return $bloqueo;
        }

        if ($data['puntaje'] > (float) $entrega->tarea->puntaje_maximo) {
            return response()->json([
                'message' => "El puntaje supera el máximo permitido ({$entrega->tarea->puntaje_maximo}).",
            ], 422);
        }

        $calificacion = Calificacion::updateOrCreate(
            ['entrega_id' => $data['entrega_id']],
            [
                'puntaje' => $data['puntaje'],
                'observacion' => $data['observacion'] ?? null,
                // El calificador es siempre el usuario autenticado (no viene del body).
                'docente_id' => $request->user()->id,
                'fecha_registro' => now(),
            ]
        );

        return response()->json(['calificacion' => $calificacion]);
    }

    public function porEstudiante(int $estudianteId, Request $request): JsonResponse
    {
        if ($bloqueo = $this->bloquearSiNoPuedeVerEstudiante($request, $estudianteId)) {
            return $bloqueo;
        }

        $entregas = EntregaTarea::with(['tarea.curso', 'calificacion'])
            ->where('estudiante_id', $estudianteId)
            ->orderByDesc('fecha_entrega')
            ->get()
            ->map(fn ($e) => [
                'curso' => $e->tarea->curso->nombre,
                'curso_codigo' => $e->tarea->curso->codigo,
                'tarea' => $e->tarea->titulo,
                'tipo' => $e->tarea->tipo,
                'fecha_entrega' => $e->fecha_entrega->toIso8601String(),
                'puntaje' => $e->calificacion ? (float) $e->calificacion->puntaje : null,
                'puntaje_maximo' => (float) $e->tarea->puntaje_maximo,
                'observacion' => $e->calificacion?->observacion,
            ]);

        return response()->json(['calificaciones' => $entregas]);
    }
}
