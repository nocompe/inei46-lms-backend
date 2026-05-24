<?php

namespace App\Http\Controllers;

use App\Models\Curso;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class CursoController extends Controller
{
    public function index(): JsonResponse
    {
        $cursos = Curso::with('docente:id,nombres,apellidos')
            ->withCount('matriculas')
            ->orderBy('codigo')
            ->get()
            ->map(fn ($c) => [
                'id' => $c->id,
                'codigo' => $c->codigo,
                'nombre' => $c->nombre,
                'descripcion' => $c->descripcion,
                'grado' => $c->grado,
                'seccion' => $c->seccion,
                'docente' => $c->docente->nombres.' '.$c->docente->apellidos,
                'estudiantes' => $c->matriculas_count,
                'periodo' => $c->periodo,
                'estado' => (bool) $c->estado,
            ]);

        return response()->json([
            'cursos' => $cursos,
            'totales' => [
                'cursos' => Curso::count(),
                'activos' => Curso::where('estado', true)->count(),
                'estudiantes_matriculados' => \App\Models\Matricula::where('estado', 'activa')->distinct('estudiante_id')->count('estudiante_id'),
            ],
        ]);
    }

    public function store(Request $request): JsonResponse
    {
        $data = $request->validate([
            'codigo' => ['required', 'string', 'max:12', 'unique:cursos,codigo'],
            'nombre' => ['required', 'string', 'max:80'],
            'descripcion' => ['nullable', 'string', 'max:160'],
            'grado' => ['required', 'string', 'max:24'],
            'seccion' => ['required', 'string', 'max:4'],
            'docente_id' => ['required', 'exists:users,id'],
            'periodo' => ['nullable', 'string', 'max:16'],
        ]);

        $curso = Curso::create($data);

        return response()->json(['curso' => $curso], 201);
    }

    public function update(int $id, Request $request): JsonResponse
    {
        $curso = Curso::findOrFail($id);
        $data = $request->validate([
            'codigo' => ['sometimes', 'string', 'max:12', 'unique:cursos,codigo,'.$id],
            'nombre' => ['sometimes', 'string', 'max:80'],
            'descripcion' => ['nullable', 'string', 'max:160'],
            'grado' => ['sometimes', 'string', 'max:24'],
            'seccion' => ['sometimes', 'string', 'max:4'],
            'docente_id' => ['sometimes', 'exists:users,id'],
            'periodo' => ['nullable', 'string', 'max:16'],
            'estado' => ['nullable', 'boolean'],
        ]);
        $curso->update($data);
        return response()->json(['curso' => $curso]);
    }

    public function destroy(int $id): JsonResponse
    {
        $curso = Curso::findOrFail($id);
        if ($curso->matriculas()->exists()) {
            return response()->json(['message' => 'No se puede eliminar: el curso tiene matrículas activas.'], 422);
        }
        $curso->delete();
        return response()->json(['message' => 'Curso eliminado.']);
    }
}
