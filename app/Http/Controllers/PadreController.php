<?php

namespace App\Http\Controllers;

use App\Models\Asistencia;
use App\Models\Calificacion;
use App\Models\EntregaTarea;
use App\Models\Rol;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

class PadreController extends Controller
{
    public function hijos(Request $request): JsonResponse
    {
        $auth = $request->user();
        $padreId = (int) $request->query('padre_id') ?: $auth->id;

        // Anti-IDOR: un padre solo puede consultar SUS hijos; el admin puede consultar cualquiera.
        if ($auth->rol?->nombre !== 'admin' && $padreId !== $auth->id) {
            return response()->json(['message' => 'No puedes consultar hijos de otro usuario.'], 403);
        }

        $padre = User::find($padreId);
        if (!$padre) {
            return response()->json(['message' => 'Padre no encontrado'], 404);
        }

        $hijos = $padre->hijos()->with('rol')->get()->map(function ($h) {
            $cursoIds = $h->matriculas()->pluck('curso_id');

            $totalAsist = Asistencia::where('estudiante_id', $h->id)->count();
            $presentes = Asistencia::where('estudiante_id', $h->id)->whereIn('estado', ['presente', 'tarde'])->count();
            $asistPct = $totalAsist > 0 ? round(($presentes / $totalAsist) * 100) : null;

            $promedio = Calificacion::whereIn('entrega_id',
                EntregaTarea::where('estudiante_id', $h->id)->pluck('id')
            )->avg('puntaje');

            $obsCount = \App\Models\Observacion::where('id_estudiante', $h->id)->count();

            return [
                'id' => $h->id,
                'dni' => $h->dni,
                'nombres' => $h->nombres,
                'apellidos' => $h->apellidos,
                'grado' => $h->grado,
                'seccion' => $h->seccion,
                'cursos' => $cursoIds->count(),
                'promedio' => $promedio !== null ? round($promedio, 1) : null,
                'asistencia_pct' => $asistPct,
                'observaciones' => $obsCount,
                'parentesco' => $h->pivot->parentesco,
            ];
        })->values();

        return response()->json([
            'padre' => [
                'id' => $padre->id,
                'nombres' => $padre->nombres,
                'apellidos' => $padre->apellidos,
            ],
            'hijos' => $hijos,
        ]);
    }

    public function vinculosAdmin(): JsonResponse
    {
        $vinculos = DB::table('padre_estudiante as pe')
            ->join('users as p', 'p.id', '=', 'pe.padre_id')
            ->join('users as e', 'e.id', '=', 'pe.estudiante_id')
            ->select(
                'pe.padre_id',
                'pe.estudiante_id',
                'pe.parentesco',
                'pe.created_at',
                'p.dni as padre_dni',
                'p.nombres as padre_nombres',
                'p.apellidos as padre_apellidos',
                'p.email as padre_email',
                'e.dni as estudiante_dni',
                'e.nombres as estudiante_nombres',
                'e.apellidos as estudiante_apellidos',
                'e.grado as estudiante_grado',
                'e.seccion as estudiante_seccion'
            )
            ->orderBy('p.apellidos')
            ->get()
            ->map(fn ($v) => [
                'padre' => [
                    'id' => $v->padre_id,
                    'dni' => $v->padre_dni,
                    'nombres' => $v->padre_nombres,
                    'apellidos' => $v->padre_apellidos,
                    'email' => $v->padre_email,
                ],
                'estudiante' => [
                    'id' => $v->estudiante_id,
                    'dni' => $v->estudiante_dni,
                    'nombres' => $v->estudiante_nombres,
                    'apellidos' => $v->estudiante_apellidos,
                    'grado' => $v->estudiante_grado,
                    'seccion' => $v->estudiante_seccion,
                ],
                'parentesco' => $v->parentesco,
                'fecha' => $v->created_at,
            ]);

        return response()->json(['vinculos' => $vinculos]);
    }

    public function vincular(Request $request): JsonResponse
    {
        $data = $request->validate([
            'padre_id' => ['required', 'exists:users,id'],
            'estudiante_id' => ['required', 'exists:users,id', 'different:padre_id'],
            'parentesco' => ['required', 'string', 'in:padre,madre,tutor,apoderado'],
        ]);

        $padre = User::with('rol')->findOrFail($data['padre_id']);
        $estudiante = User::with('rol')->findOrFail($data['estudiante_id']);

        if ($padre->rol?->nombre !== 'padre') {
            return response()->json(['message' => 'El usuario padre_id no tiene rol "padre".'], 422);
        }
        if ($estudiante->rol?->nombre !== 'estudiante') {
            return response()->json(['message' => 'El usuario estudiante_id no tiene rol "estudiante".'], 422);
        }

        $existe = DB::table('padre_estudiante')
            ->where('padre_id', $data['padre_id'])
            ->where('estudiante_id', $data['estudiante_id'])
            ->exists();

        if ($existe) {
            return response()->json(['message' => 'Este vínculo ya existe.'], 409);
        }

        $padre->hijos()->attach($data['estudiante_id'], ['parentesco' => $data['parentesco']]);

        return response()->json([
            'message' => 'Vínculo creado.',
            'vinculo' => [
                'padre_id' => $padre->id,
                'estudiante_id' => $estudiante->id,
                'parentesco' => $data['parentesco'],
            ],
        ], 201);
    }

    public function desvincular(int $padreId, int $estudianteId): JsonResponse
    {
        $padre = User::findOrFail($padreId);
        $padre->hijos()->detach($estudianteId);

        return response()->json(['message' => 'Vínculo eliminado.']);
    }
}
