<?php

namespace App\Http\Controllers\Concerns;

use App\Models\Matricula;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * Reglas de acceso compartidas (anti-IDOR y RF03).
 */
trait VerificaAcceso
{
    /**
     * ¿El usuario autenticado puede ver los datos del estudiante indicado?
     *  - admin y docente: sí.
     *  - estudiante: solo sus propios datos.
     *  - padre: solo los de sus hijos vinculados.
     */
    protected function bloquearSiNoPuedeVerEstudiante(Request $request, int $estudianteId): ?JsonResponse
    {
        $auth = $request->user()?->loadMissing('rol');
        $rol = $auth?->rol?->nombre;

        if (in_array($rol, ['admin', 'docente'], true)) {
            return null;
        }

        if ($rol === 'estudiante' && $auth->id === $estudianteId) {
            return null;
        }

        if ($rol === 'padre' && $auth->hijos()->where('users.id', $estudianteId)->exists()) {
            return null;
        }

        return response()->json(['message' => 'No tienes acceso a los datos de este estudiante.'], 403);
    }

    /**
     * Ownership docente: si quien opera es docente, el curso debe estar
     * asignado a él (curso.docente_id). Admin pasa sin restricción.
     */
    protected function bloquearSiCursoNoDelDocente(Request $request, int $cursoId): ?JsonResponse
    {
        $auth = $request->user()?->loadMissing('rol');

        if ($auth?->rol?->nombre !== 'docente') {
            return null;
        }

        $esSuyo = \App\Models\Curso::where('id', $cursoId)
            ->where('docente_id', $auth->id)
            ->exists();

        if (!$esSuyo) {
            return response()->json(['message' => 'Este curso no está asignado a ti.'], 403);
        }

        return null;
    }

    /**
     * RF03: si quien consulta es estudiante, debe estar matriculado en el curso.
     * (admin, docente y padre de un alumno del curso pasan sin esta restricción.)
     */
    protected function bloquearSiEstudianteNoMatriculado(Request $request, int $cursoId): ?JsonResponse
    {
        $auth = $request->user()?->loadMissing('rol');

        if ($auth?->rol?->nombre !== 'estudiante') {
            return null;
        }

        $matriculado = Matricula::where('estudiante_id', $auth->id)
            ->where('curso_id', $cursoId)
            ->exists();

        if (!$matriculado) {
            return response()->json(['message' => 'Solo puedes acceder a cursos donde estás matriculado.'], 403);
        }

        return null;
    }
}
