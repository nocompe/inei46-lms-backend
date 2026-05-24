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
    public function rendir(int $tareaId, Request $request): JsonResponse
    {
        $userId = (int) $request->query('user_id');
        $tarea = Tarea::with(['preguntas', 'curso'])->findOrFail($tareaId);

        $previas = $userId
            ? RespuestaEvaluacion::where('tarea_id', $tareaId)->where('estudiante_id', $userId)->get()->keyBy('pregunta_id')
            : collect();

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
            'estudiante_id' => ['required', 'exists:users,id'],
            'respuestas' => ['required', 'array', 'min:1'],
            'respuestas.*.pregunta_id' => ['required', 'exists:preguntas,id'],
            'respuestas.*.respuesta' => ['nullable', 'string'],
        ]);

        $tarea = Tarea::with('preguntas')->findOrFail($tareaId);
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
}
