<?php

namespace App\Http\Controllers;

use App\Models\EntregaTarea;
use App\Models\Tarea;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

class EntregaController extends Controller
{
    public function porTarea(int $tareaId): JsonResponse
    {
        $tarea = Tarea::with('curso.docente')->findOrFail($tareaId);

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
            'estudiante_id' => ['required', 'exists:users,id'],
            'contenido' => ['nullable', 'string', 'max:5000'],
            'archivo_url' => ['nullable', 'string', 'max:255'],
            'archivo' => ['nullable', 'file', 'max:20480', 'mimes:pdf,doc,docx,jpg,jpeg,png,zip'],
        ]);

        $tarea = Tarea::findOrFail($data['tarea_id']);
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
