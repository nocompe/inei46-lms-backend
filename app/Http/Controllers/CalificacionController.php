<?php

namespace App\Http\Controllers;

use App\Models\Calificacion;
use App\Models\EntregaTarea;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class CalificacionController extends Controller
{
    public function store(Request $request): JsonResponse
    {
        $data = $request->validate([
            'entrega_id' => ['required', 'exists:entregas_tarea,id'],
            'puntaje' => ['required', 'numeric', 'min:0', 'max:100'],
            'observacion' => ['nullable', 'string', 'max:500'],
            'docente_id' => ['required', 'exists:users,id'],
        ]);

        $entrega = EntregaTarea::with('tarea')->findOrFail($data['entrega_id']);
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
                'docente_id' => $data['docente_id'],
                'fecha_registro' => now(),
            ]
        );

        return response()->json(['calificacion' => $calificacion]);
    }

    public function porEstudiante(int $estudianteId): JsonResponse
    {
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
