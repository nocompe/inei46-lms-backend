<?php

namespace App\Http\Controllers;

use App\Models\Pregunta;
use App\Models\Tarea;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class TareaController extends Controller
{
    use \App\Http\Controllers\Concerns\VerificaAcceso;

    public function index(Request $request): JsonResponse
    {
        $query = Tarea::with(['curso:id,codigo,nombre,docente_id', 'curso.docente:id,nombres,apellidos'])
            ->withCount('preguntas')
            ->orderByDesc('fecha_limite');

        // Un docente solo lista las tareas de SUS cursos; el admin ve todas.
        $auth = $request->user()?->loadMissing('rol');
        if ($auth?->rol?->nombre === 'docente') {
            $query->whereHas('curso', fn ($q) => $q->where('docente_id', $auth->id));
        }

        $tareas = $query->get()
            ->map(fn ($t) => [
                'id' => $t->id,
                'tipo' => $t->tipo,
                'titulo' => $t->titulo,
                'descripcion' => $t->descripcion,
                'fecha_limite' => $t->fecha_limite->format('Y-m-d\TH:i'),
                'puntaje_maximo' => (float) $t->puntaje_maximo,
                'publicada' => (bool) $t->publicada,
                'preguntas_count' => $t->preguntas_count,
                'curso' => [
                    'id' => $t->curso->id,
                    'codigo' => $t->curso->codigo,
                    'nombre' => $t->curso->nombre,
                    'docente' => $t->curso->docente
                        ? $t->curso->docente->nombres.' '.$t->curso->docente->apellidos
                        : null,
                ],
            ]);

        return response()->json(['tareas' => $tareas]);
    }

    public function show(int $id): JsonResponse
    {
        $tarea = Tarea::with(['curso', 'preguntas'])->findOrFail($id);
        return response()->json([
            'tarea' => [
                'id' => $tarea->id,
                'tipo' => $tarea->tipo,
                'titulo' => $tarea->titulo,
                'descripcion' => $tarea->descripcion,
                'fecha_limite' => $tarea->fecha_limite->format('Y-m-d\TH:i'),
                'puntaje_maximo' => (float) $tarea->puntaje_maximo,
                'publicada' => (bool) $tarea->publicada,
                'curso' => [
                    'id' => $tarea->curso->id,
                    'codigo' => $tarea->curso->codigo,
                    'nombre' => $tarea->curso->nombre,
                ],
                'preguntas' => $tarea->preguntas->map(fn ($p) => [
                    'id' => $p->id,
                    'numero' => $p->numero,
                    'enunciado' => $p->enunciado,
                    'tipo' => $p->tipo,
                    'opciones' => $p->opciones,
                    'puntaje' => (float) $p->puntaje,
                ]),
            ],
        ]);
    }

    public function destroy(int $id, Request $request): JsonResponse
    {
        $tarea = Tarea::findOrFail($id);
        if ($bloqueo = $this->bloquearSiCursoNoDelDocente($request, $tarea->curso_id)) {
            return $bloqueo;
        }
        $tarea->delete();
        return response()->json(['message' => 'Tarea eliminada.']);
    }

    public function update(int $id, Request $request): JsonResponse
    {
        $tarea = Tarea::findOrFail($id);
        if ($bloqueo = $this->bloquearSiCursoNoDelDocente($request, $tarea->curso_id)) {
            return $bloqueo;
        }
        $data = $request->validate([
            'titulo' => ['sometimes', 'string', 'max:120'],
            'descripcion' => ['nullable', 'string', 'max:500'],
            'fecha_limite' => ['sometimes', 'date'],
            'puntaje_maximo' => ['sometimes', 'numeric', 'min:0', 'max:100'],
            'publicada' => ['nullable', 'boolean'],
            // Si se envían preguntas, se reemplaza el set completo (edición del constructor).
            'preguntas' => ['sometimes', 'array'],
            'preguntas.*.enunciado' => ['required_with:preguntas', 'string', 'max:500'],
            'preguntas.*.tipo' => ['required_with:preguntas', Rule::in(['opcion_multiple', 'respuesta_corta', 'desarrollo'])],
            'preguntas.*.puntaje' => ['nullable', 'numeric', 'min:0'],
            'preguntas.*.opciones' => ['nullable', 'array'],
            'preguntas.*.respuesta_correcta' => ['nullable', 'string', 'max:500'],
        ]);

        return DB::transaction(function () use ($tarea, $data) {
            $preguntas = $data['preguntas'] ?? null;
            unset($data['preguntas']);
            $tarea->update($data);

            if ($preguntas !== null) {
                $tarea->preguntas()->delete();
                foreach ($preguntas as $i => $p) {
                    Pregunta::create([
                        'tarea_id' => $tarea->id,
                        'numero' => $i + 1,
                        'enunciado' => $p['enunciado'],
                        'tipo' => $p['tipo'],
                        'opciones' => $p['opciones'] ?? null,
                        'respuesta_correcta' => $p['respuesta_correcta'] ?? null,
                        'puntaje' => $p['puntaje'] ?? 1,
                    ]);
                }
            }

            return response()->json(['tarea' => $tarea->load('preguntas')]);
        });
    }

    public function store(Request $request): JsonResponse
    {
        $data = $request->validate([
            'curso_id' => ['required', 'exists:cursos,id'],
            'tipo' => ['required', Rule::in(['tarea', 'evaluacion', 'examen'])],
            'titulo' => ['required', 'string', 'max:120'],
            'descripcion' => ['nullable', 'string', 'max:500'],
            'fecha_limite' => ['required', 'date'],
            'puntaje_maximo' => ['required', 'numeric', 'min:0', 'max:100'],
            'publicada' => ['nullable', 'boolean'],
            'preguntas' => ['nullable', 'array'],
            'preguntas.*.enunciado' => ['required_with:preguntas', 'string', 'max:500'],
            'preguntas.*.tipo' => ['required_with:preguntas', Rule::in(['opcion_multiple', 'respuesta_corta', 'desarrollo'])],
            'preguntas.*.puntaje' => ['nullable', 'numeric', 'min:0'],
            'preguntas.*.opciones' => ['nullable', 'array'],
            'preguntas.*.respuesta_correcta' => ['nullable', 'string', 'max:500'],
        ]);

        // Ownership: el docente solo crea tareas en sus propios cursos.
        if ($bloqueo = $this->bloquearSiCursoNoDelDocente($request, (int) $data['curso_id'])) {
            return $bloqueo;
        }

        return DB::transaction(function () use ($data) {
            $preguntas = $data['preguntas'] ?? [];
            unset($data['preguntas']);

            $tarea = Tarea::create($data);

            foreach ($preguntas as $i => $p) {
                Pregunta::create([
                    'tarea_id' => $tarea->id,
                    'numero' => $i + 1,
                    'enunciado' => $p['enunciado'],
                    'tipo' => $p['tipo'],
                    'opciones' => $p['opciones'] ?? null,
                    'respuesta_correcta' => $p['respuesta_correcta'] ?? null,
                    'puntaje' => $p['puntaje'] ?? 1,
                ]);
            }

            return response()->json([
                'tarea' => $tarea->load(['curso:id,codigo,nombre', 'preguntas']),
            ], 201);
        });
    }
}
