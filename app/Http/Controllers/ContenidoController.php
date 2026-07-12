<?php

namespace App\Http\Controllers;

use App\Models\Contenido;
use App\Models\Curso;
use App\Models\Unidad;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

class ContenidoController extends Controller
{
    use \App\Http\Controllers\Concerns\VerificaAcceso;

    public function porCurso(int $cursoId, Request $request): JsonResponse
    {
        // RF03: un estudiante solo ve el contenido de cursos donde está matriculado.
        if ($bloqueo = $this->bloquearSiEstudianteNoMatriculado($request, $cursoId)) {
            return $bloqueo;
        }

        $curso = Curso::with(['docente', 'unidades.contenidos.autor'])->findOrFail($cursoId);

        $unidades = $curso->unidades->sortBy('numero')->map(fn ($u) => [
            'id' => $u->id,
            'numero' => $u->numero,
            'titulo' => $u->titulo,
            'descripcion' => $u->descripcion,
            'temas' => $u->contenidos->count(),
            'contenidos' => $u->contenidos->map(fn ($c) => [
                'id' => $c->id,
                'titulo' => $c->titulo,
                'tipo' => $c->tipo,
                'descripcion' => $c->descripcion,
                'url' => $c->url,
                'recursos' => $c->recursos,
                'fecha' => $c->created_at?->toIso8601String(),
            ])->values(),
        ])->values();

        $recientes = Contenido::with('unidad.curso')
            ->whereIn('unidad_id', $curso->unidades->pluck('id'))
            ->orderByDesc('created_at')
            ->limit(6)
            ->get()
            ->map(fn ($c) => [
                'id' => $c->id,
                'titulo' => $c->titulo,
                'tipo' => $c->tipo,
                'unidad' => $c->unidad->titulo,
                'fecha' => $c->created_at?->toIso8601String(),
            ]);

        return response()->json([
            'curso' => [
                'id' => $curso->id,
                'codigo' => $curso->codigo,
                'nombre' => $curso->nombre,
                'grado' => $curso->grado,
                'seccion' => $curso->seccion,
                'docente' => trim($curso->docente->nombres.' '.$curso->docente->apellidos),
            ],
            'unidades' => $unidades,
            'recientes' => $recientes,
        ]);
    }

    /**
     * Ownership vía unidad: el docente solo opera unidades/contenidos de SUS cursos.
     */
    private function bloquearSiUnidadAjena(Request $request, int $unidadId): ?JsonResponse
    {
        $cursoId = (int) Unidad::where('id', $unidadId)->value('curso_id');
        return $this->bloquearSiCursoNoDelDocente($request, $cursoId);
    }

    public function crearUnidad(Request $request): JsonResponse
    {
        $data = $request->validate([
            'curso_id' => ['required', 'exists:cursos,id'],
            'numero' => ['required', 'integer', 'min:1', 'max:50'],
            'titulo' => ['required', 'string', 'max:120'],
            'descripcion' => ['nullable', 'string'],
        ]);

        if ($bloqueo = $this->bloquearSiCursoNoDelDocente($request, (int) $data['curso_id'])) {
            return $bloqueo;
        }

        $unidad = Unidad::create($data);

        return response()->json(['unidad' => $unidad], 201);
    }

    public function crearContenido(Request $request): JsonResponse
    {
        $data = $request->validate([
            'unidad_id' => ['required', 'exists:unidades,id'],
            'titulo' => ['required', 'string', 'max:160'],
            'tipo' => ['required', 'in:texto,video,presentacion,ejercicio,pdf,cuestionario,enlace'],
            'descripcion' => ['nullable', 'string'],
            'url' => ['nullable', 'string', 'max:500'],
            'recursos' => ['nullable', 'integer', 'min:1', 'max:99'],
            'subido_por' => ['nullable', 'exists:users,id'],
            // Lista blanca de formatos: evita subir ejecutables (.php, .exe...) al disco público.
            'archivo' => ['nullable', 'file', 'mimes:pdf,doc,docx,ppt,pptx,xls,xlsx,jpg,jpeg,png,gif,mp4,webm,mp3,zip', 'max:20480'], // 20 MB
        ]);

        if ($bloqueo = $this->bloquearSiUnidadAjena($request, (int) $data['unidad_id'])) {
            return $bloqueo;
        }

        if ($request->hasFile('archivo')) {
            $path = $request->file('archivo')->store('contenidos', 'public');
            $data['url'] = Storage::url($path);
        }
        unset($data['archivo']);

        $contenido = Contenido::create($data);

        return response()->json(['contenido' => $contenido], 201);
    }

    public function mostrar(int $id): JsonResponse
    {
        $c = Contenido::findOrFail($id);
        return response()->json([
            'contenido' => [
                'id' => $c->id,
                'unidad_id' => $c->unidad_id,
                'titulo' => $c->titulo,
                'tipo' => $c->tipo,
                'descripcion' => $c->descripcion,
                'url' => $c->url,
                'recursos' => $c->recursos,
            ],
        ]);
    }

    public function actualizar(int $id, Request $request): JsonResponse
    {
        $c = Contenido::findOrFail($id);

        if ($bloqueo = $this->bloquearSiUnidadAjena($request, $c->unidad_id)) {
            return $bloqueo;
        }

        $data = $request->validate([
            'titulo' => ['sometimes', 'string', 'max:160'],
            'tipo' => ['sometimes', 'in:texto,video,presentacion,ejercicio,pdf,cuestionario,enlace'],
            'descripcion' => ['nullable', 'string'],
            'url' => ['nullable', 'string', 'max:500'],
            'recursos' => ['nullable', 'integer', 'min:1', 'max:99'],
            'archivo' => ['nullable', 'file', 'mimes:pdf,doc,docx,ppt,pptx,xls,xlsx,jpg,jpeg,png,gif,mp4,webm,mp3,zip', 'max:20480'],
        ]);

        if ($request->hasFile('archivo')) {
            $path = $request->file('archivo')->store('contenidos', 'public');
            $data['url'] = Storage::url($path);
        }
        unset($data['archivo']);

        $c->update($data);

        return response()->json(['contenido' => $c]);
    }

    public function actualizarUnidad(int $id, Request $request): JsonResponse
    {
        $u = Unidad::findOrFail($id);

        if ($bloqueo = $this->bloquearSiCursoNoDelDocente($request, $u->curso_id)) {
            return $bloqueo;
        }

        $data = $request->validate([
            'numero' => ['sometimes', 'integer', 'min:1', 'max:50'],
            'titulo' => ['sometimes', 'string', 'max:120'],
            'descripcion' => ['nullable', 'string'],
        ]);

        $u->update($data);

        return response()->json(['unidad' => $u]);
    }

    public function eliminar(int $id, Request $request): JsonResponse
    {
        $c = Contenido::findOrFail($id);
        if ($bloqueo = $this->bloquearSiUnidadAjena($request, $c->unidad_id)) {
            return $bloqueo;
        }
        $c->delete();
        return response()->json(['message' => 'Contenido eliminado']);
    }

    public function eliminarUnidad(int $id, Request $request): JsonResponse
    {
        $u = Unidad::findOrFail($id);
        if ($bloqueo = $this->bloquearSiCursoNoDelDocente($request, $u->curso_id)) {
            return $bloqueo;
        }
        $u->delete();
        return response()->json(['message' => 'Unidad eliminada']);
    }
}
