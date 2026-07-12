<?php

namespace App\Http\Controllers;

use App\Models\Pregunta;
use App\Models\RespuestaEvaluacion;
use App\Models\Tarea;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class EvaluacionController extends Controller
{
    /**
     * RF03: el estudiante solo accede a evaluaciones de cursos donde está matriculado.
     */
    private function verificarMatricula(Request $request, Tarea $tarea): ?JsonResponse
    {
        $user = $request->user();
        $matriculado = \App\Models\Matricula::where('estudiante_id', $user->id)
            ->where('curso_id', $tarea->curso_id)
            ->exists();

        if (!$matriculado) {
            return response()->json([
                'message' => 'No estás matriculado en el curso de esta evaluación.',
            ], 403);
        }

        return null;
    }

    public function rendir(int $tareaId, Request $request): JsonResponse
    {
        // La identidad sale del token, no de parámetros manipulables.
        $userId = $request->user()->id;
        $tarea = Tarea::with(['preguntas', 'curso'])->findOrFail($tareaId);

        if ($bloqueo = $this->verificarMatricula($request, $tarea)) {
            return $bloqueo;
        }

        $previas = RespuestaEvaluacion::where('tarea_id', $tareaId)
            ->where('estudiante_id', $userId)->get()->keyBy('pregunta_id');

        return response()->json([
            'tarea' => [
                'id' => $tarea->id,
                'titulo' => $tarea->titulo,
                'descripcion' => $tarea->descripcion,
                'tipo' => $tarea->tipo,
                'puntaje_maximo' => (float) $tarea->puntaje_maximo,
                'curso' => $tarea->curso->nombre,
                'ya_respondida' => $previas->isNotEmpty(),
                'puntaje_obtenido' => $previas->sum('puntaje_obtenido'),
            ],
            'preguntas' => $tarea->preguntas->map(fn ($p) => [
                'id' => $p->id,
                'numero' => $p->numero,
                'enunciado' => $p->enunciado,
                'tipo' => $p->tipo,
                'opciones' => $p->opciones,
                'puntaje' => (float) $p->puntaje,
                'respuesta_previa' => $previas->get($p->id)?->respuesta,
                'correcta_previa' => $previas->get($p->id)?->correcta,
            ]),
        ]);
    }

    public function entregar(int $tareaId, Request $request): JsonResponse
    {
        $data = $request->validate([
            'respuestas' => ['required', 'array', 'min:1'],
            'respuestas.*.pregunta_id' => ['required', 'exists:preguntas,id'],
            'respuestas.*.respuesta' => ['nullable', 'string'],
        ]);
        // La identidad sale del token: nadie puede entregar a nombre de otro.
        $data['estudiante_id'] = $request->user()->id;

        $tarea = Tarea::with('preguntas')->findOrFail($tareaId);

        if ($bloqueo = $this->verificarMatricula($request, $tarea)) {
            return $bloqueo;
        }

        $preguntas = $tarea->preguntas->keyBy('id');

        return DB::transaction(function () use ($data, $tareaId, $preguntas) {
            $puntajeTotal = 0;
            $correctas = 0;
            foreach ($data['respuestas'] as $r) {
                $p = $preguntas->get($r['pregunta_id']);
                if (!$p) continue;
                $respuesta = trim($r['respuesta'] ?? '');
                $correcta = null;
                $puntaje = 0;
                // Autocalificación solo para opcion_multiple si hay respuesta_correcta guardada
                if ($p->tipo === 'opcion_multiple' && $p->respuesta_correcta) {
                    $correcta = strcasecmp($respuesta, $p->respuesta_correcta) === 0;
                    $puntaje = $correcta ? (float) $p->puntaje : 0;
                } elseif ($p->tipo === 'respuesta_corta' && $p->respuesta_correcta) {
                    $correcta = strcasecmp(trim($respuesta), trim($p->respuesta_correcta)) === 0;
                    $puntaje = $correcta ? (float) $p->puntaje : 0;
                }
                $puntajeTotal += $puntaje;
                if ($correcta) $correctas++;

                RespuestaEvaluacion::updateOrCreate(
                    ['pregunta_id' => $p->id, 'estudiante_id' => $data['estudiante_id']],
                    [
                        'tarea_id' => $tareaId,
                        'respuesta' => $respuesta,
                        'correcta' => $correcta,
                        'puntaje_obtenido' => $puntaje,
                    ]
                );
            }

            // Registrar también como entrega_tarea para que aparezca en el flujo del docente
            \App\Models\EntregaTarea::updateOrCreate(
                ['tarea_id' => $tareaId, 'estudiante_id' => $data['estudiante_id']],
                [
                    'contenido' => "Evaluación rendida ($correctas de {$preguntas->count()} correctas)",
                    'fecha_entrega' => now(),
                    'estado' => 'entregada',
                ]
            );

            return response()->json([
                'message' => 'Evaluación enviada.',
                'puntaje_obtenido' => round($puntajeTotal, 2),
                'puntaje_maximo' => (float) $preguntas->sum('puntaje'),
                'correctas' => $correctas,
                'total_preguntas' => $preguntas->count(),
            ]);
        });
    }

    /**
     * Calificación manual de una respuesta (preguntas de desarrollo).
     * El docente asigna el puntaje obtenido, acotado al puntaje de la pregunta.
     */
    public function calificarRespuesta(int $respuestaId, Request $request): JsonResponse
    {
        $respuesta = RespuestaEvaluacion::with('pregunta')->findOrFail($respuestaId);

        $data = $request->validate([
            'puntaje_obtenido' => ['required', 'numeric', 'min:0'],
            'correcta' => ['nullable', 'boolean'],
        ]);

        $max = (float) $respuesta->pregunta->puntaje;
        if ((float) $data['puntaje_obtenido'] > $max) {
            return response()->json([
                'message' => "El puntaje supera el máximo de la pregunta ({$max}).",
            ], 422);
        }

        $respuesta->update([
            'puntaje_obtenido' => $data['puntaje_obtenido'],
            'correcta' => $data['correcta'] ?? ((float) $data['puntaje_obtenido'] >= $max / 2),
        ]);

        return response()->json([
            'message' => 'Respuesta calificada.',
            'respuesta' => $respuesta->fresh(),
        ]);
    }
}
