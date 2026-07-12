<?php

namespace App\Http\Controllers;

use App\Models\EntregaTarea;
use App\Models\Tarea;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

class EntregaController extends Controller
{
    use \App\Http\Controllers\Concerns\VerificaAcceso;

    public function porTarea(int $tareaId, Request $request): JsonResponse
    {
        $tarea = Tarea::with('curso.docente')->findOrFail($tareaId);

        // Ownership: un docente solo ve entregas de tareas de SUS cursos.
        if ($bloqueo = $this->bloquearSiCursoNoDelDocente($request, $tarea->curso_id)) {
            return $bloqueo;
        }

        $entregas = EntregaTarea::with(['estudiante', 'calificacion'])
            ->where('tarea_id', $tareaId)
            ->get()
            ->map(fn ($e) => [
                'id' => $e->id,
                'estudiante' => [
                    'id' => $e->estudiante->id,
                    'dni' => $e->estudiante->dni,
                    'nombres' => $e->estudiante->nombres,
                    'apellidos' => $e->estudiante->apellidos,
                ],
                'contenido' => $e->contenido,
                'archivo_url' => $e->archivo_url,
                'fecha_entrega' => $e->fecha_entrega->toIso8601String(),
                'estado' => $e->estado,
                'calificacion' => $e->calificacion ? [
                    'puntaje' => (float) $e->calificacion->puntaje,
                    'observacion' => $e->calificacion->observacion,
                    'fecha_registro' => $e->calificacion->fecha_registro->toIso8601String(),
                ] : null,
            ]);

        return response()->json([
            'tarea' => [
                'id' => $tarea->id,
                'tipo' => $tarea->tipo,
                'titulo' => $tarea->titulo,
                'puntaje_maximo' => (float) $tarea->puntaje_maximo,
                'curso' => [
                    'codigo' => $tarea->curso->codigo,
                    'nombre' => $tarea->curso->nombre,
                    'docente' => trim($tarea->curso->docente->nombres.' '.$tarea->curso->docente->apellidos),
                ],
            ],
            'entregas' => $entregas,
        ]);
    }

    public function store(Request $request): JsonResponse
    {
        $data = $request->validate([
            'tarea_id' => ['required', 'exists:tareas,id'],
            'contenido' => ['nullable', 'string', 'max:5000'],
            'archivo_url' => ['nullable', 'string', 'max:255'],
            'archivo' => ['nullable', 'file', 'max:20480', 'mimes:pdf,doc,docx,jpg,jpeg,png,zip'],
        ]);
        // La identidad sale del token: nadie entrega a nombre de otro estudiante.
        $data['estudiante_id'] = $request->user()->id;

        $tarea = Tarea::findOrFail($data['tarea_id']);

        // RF03: solo se entregan tareas de cursos donde el estudiante está matriculado.
        $matriculado = \App\Models\Matricula::where('estudiante_id', $data['estudiante_id'])
            ->where('curso_id', $tarea->curso_id)
            ->exists();
        if (!$matriculado) {
            return response()->json(['message' => 'No estás matriculado en el curso de esta tarea.'], 403);
        }

        $atrasada = now()->greaterThan($tarea->fecha_limite);

        $archivoUrl = $data['archivo_url'] ?? null;
        if ($request->hasFile('archivo')) {
            $path = $request->file('archivo')->store('entregas', 'public');
            $archivoUrl = Storage::url($path);
        }

        $entrega = EntregaTarea::updateOrCreate(
            [
                'tarea_id' => $data['tarea_id'],
                'estudiante_id' => $data['estudiante_id'],
            ],
            [
                'contenido' => $data['contenido'] ?? null,
                'archivo_url' => $archivoUrl,
                'fecha_entrega' => now(),
                'estado' => $atrasada ? 'atrasada' : 'entregada',
            ]
        );

        return response()->json(['entrega' => $entrega], 201);
    }
}
