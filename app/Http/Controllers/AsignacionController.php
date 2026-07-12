<?php

namespace App\Http\Controllers;

use App\Models\AsignacionDocente;
use App\Models\Horario;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class AsignacionController extends Controller
{
    public function index(): JsonResponse
    {
        $asignaciones = AsignacionDocente::with(['docente:id,nombres,apellidos', 'curso:id,codigo,nombre,grado,seccion', 'horarios'])
            ->orderByDesc('fecha_asignacion')
            ->get()
            ->map(fn ($a) => [
                'id' => $a->id_asignacion,
                'docente' => [
                    'id' => $a->docente->id,
                    'nombre' => trim($a->docente->nombres.' '.$a->docente->apellidos),
                ],
                'curso' => [
                    'id' => $a->curso->id,
                    'codigo' => $a->curso->codigo,
                    'nombre' => $a->curso->nombre,
                    'grado' => $a->curso->grado,
                    'seccion' => $a->curso->seccion,
                ],
                'aula' => $a->aula,
                'periodo' => $a->periodo,
                'fecha_asignacion' => $a->fecha_asignacion?->toDateString(),
                'estado' => $a->estado,
                'horarios' => $a->horarios->map(fn ($h) => [
                    'id' => $h->id_horario,
                    'dia_semana' => $h->dia_semana,
                    'hora_inicio' => $h->hora_inicio,
                    'hora_fin' => $h->hora_fin,
                    'aula' => $h->aula,
                ]),
            ]);

        return response()->json(['asignaciones' => $asignaciones]);
    }

    public function store(Request $request): JsonResponse
    {
        $data = $request->validate([
            'id_docente' => ['required', 'exists:users,id'],
            'id_curso' => ['required', 'exists:cursos,id'],
            'aula' => ['nullable', 'string', 'max:50'],
            'periodo' => ['nullable', 'string', 'max:20'],
            'horarios' => ['nullable', 'array'],
            'horarios.*.dia_semana' => ['required_with:horarios', 'string'],
            'horarios.*.hora_inicio' => ['required_with:horarios'],
            'horarios.*.hora_fin' => ['required_with:horarios'],
        ]);

        return DB::transaction(function () use ($data) {
            $horarios = $data['horarios'] ?? [];
            $asig = AsignacionDocente::create([
                'id_docente' => $data['id_docente'],
                'id_curso' => $data['id_curso'],
                'aula' => $data['aula'] ?? null,
                'periodo' => $data['periodo'] ?? '2026-I',
                'fecha_asignacion' => now()->toDateString(),
                'estado' => 'activa',
            ]);

            foreach ($horarios as $h) {
                Horario::create([
                    'id_asignacion' => $asig->id_asignacion,
                    'dia_semana' => $h['dia_semana'],
                    'hora_inicio' => $h['hora_inicio'],
                    'hora_fin' => $h['hora_fin'],
                    'aula' => $h['aula'] ?? $data['aula'] ?? null,
                ]);
            }

            return response()->json(['asignacion' => $asig->load('horarios')], 201);
        });
    }

    public function destroy(int $id): JsonResponse
    {
        AsignacionDocente::findOrFail($id)->delete();
        return response()->json(['message' => 'Asignación eliminada']);
    }

    public function horarioEstudiante(Request $request): JsonResponse
    {
        // Anti-IDOR: la identidad sale del token; ?user_id= ajeno solo lo puede usar el admin.
        $auth = $request->user()->loadMissing('rol');
        $userId = (int) $request->query('user_id') ?: $auth->id;
        if ($userId !== $auth->id && $auth->rol?->nombre !== 'admin') {
            return response()->json(['message' => 'No puedes consultar el horario de otro usuario.'], 403);
        }

        // Cursos donde el estudiante está matriculado → buscar asignaciones de esos cursos → traer horarios
        $cursoIds = \App\Models\Matricula::where('estudiante_id', $userId)->pluck('curso_id');
        $horarios = Horario::with(['asignacion.curso', 'asignacion.docente'])
            ->whereHas('asignacion', fn ($q) => $q->whereIn('id_curso', $cursoIds))
            ->orderByRaw("FIELD(dia_semana,'lunes','martes','miercoles','jueves','viernes','sabado')")
            ->orderBy('hora_inicio')
            ->get()
            ->map(fn ($h) => [
                'dia_semana' => $h->dia_semana,
                'hora_inicio' => $h->hora_inicio,
                'hora_fin' => $h->hora_fin,
                'aula' => $h->aula,
                'curso' => $h->asignacion->curso->nombre,
                'codigo' => $h->asignacion->curso->codigo,
                'docente' => trim($h->asignacion->docente->nombres.' '.$h->asignacion->docente->apellidos),
            ]);

        return response()->json(['horarios' => $horarios]);
    }
}
