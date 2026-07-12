<?php

namespace App\Http\Controllers;

use App\Models\Asistencia;
use App\Models\Matricula;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class AsistenciaController extends Controller
{
    use \App\Http\Controllers\Concerns\VerificaAcceso;

    /**
     * Un docente solo puede operar la asistencia de SUS cursos asignados.
     */
    private function bloquearSiCursoAjeno(Request $request, int $cursoId): ?JsonResponse
    {
        $auth = $request->user()?->loadMissing('rol');
        if ($auth?->rol?->nombre === 'docente') {
            $esSuyo = \App\Models\Curso::where('id', $cursoId)
                ->where('docente_id', $auth->id)
                ->exists();
            if (!$esSuyo) {
                return response()->json(['message' => 'Este curso no está asignado a ti.'], 403);
            }
        }
        return null;
    }

    public function porCursoFecha(Request $request): JsonResponse
    {
        $data = $request->validate([
            'curso_id' => ['required', 'exists:cursos,id'],
            'fecha' => ['required', 'date'],
        ]);

        if ($bloqueo = $this->bloquearSiCursoAjeno($request, (int) $data['curso_id'])) {
            return $bloqueo;
        }

        $estudiantes = Matricula::with('estudiante')
            ->where('curso_id', $data['curso_id'])
            ->where('estado', 'activa')
            ->get()
            ->map(fn ($m) => [
                'id' => $m->estudiante->id,
                'dni' => $m->estudiante->dni,
                'nombres' => $m->estudiante->nombres,
                'apellidos' => $m->estudiante->apellidos,
                'grado' => $m->estudiante->grado,
                'seccion' => $m->estudiante->seccion,
            ])
            ->values();

        $asistencias = Asistencia::where('curso_id', $data['curso_id'])
            ->whereDate('fecha', $data['fecha'])
            ->get()
            ->keyBy('estudiante_id')
            ->map(fn ($a) => [
                'estado' => $a->estado,
                'observacion' => $a->observacion,
            ]);

        $items = $estudiantes->map(fn ($e) => [
            'estudiante' => $e,
            'estado' => $asistencias[$e['id']]['estado'] ?? null,
            'observacion' => $asistencias[$e['id']]['observacion'] ?? null,
        ]);

        return response()->json([
            'curso_id' => (int) $data['curso_id'],
            'fecha' => $data['fecha'],
            'items' => $items,
        ]);
    }

    public function guardar(Request $request): JsonResponse
    {
        $data = $request->validate([
            'curso_id' => ['required', 'exists:cursos,id'],
            'fecha' => ['required', 'date'],
            'registrado_por' => ['nullable', 'exists:users,id'],
            'items' => ['required', 'array', 'min:1'],
            'items.*.estudiante_id' => ['required', 'exists:users,id'],
            'items.*.estado' => ['required', 'in:presente,ausente,tarde,justificado'],
            'items.*.observacion' => ['nullable', 'string', 'max:200'],
        ]);

        if ($bloqueo = $this->bloquearSiCursoAjeno($request, (int) $data['curso_id'])) {
            return $bloqueo;
        }

        $registros = 0;

        DB::transaction(function () use ($data, &$registros) {
            foreach ($data['items'] as $item) {
                Asistencia::updateOrCreate(
                    [
                        'estudiante_id' => $item['estudiante_id'],
                        'curso_id' => $data['curso_id'],
                        'fecha' => $data['fecha'],
                    ],
                    [
                        'estado' => $item['estado'],
                        'observacion' => $item['observacion'] ?? null,
                        'registrado_por' => $data['registrado_por'] ?? null,
                    ]
                );
                $registros++;
            }
        });

        return response()->json([
            'message' => "Asistencia registrada para {$registros} estudiante(s).",
            'registros' => $registros,
        ]);
    }

    public function porEstudiante(int $id, Request $request): JsonResponse
    {
        if ($bloqueo = $this->bloquearSiNoPuedeVerEstudiante($request, $id)) {
            return $bloqueo;
        }

        $items = Asistencia::with('curso:id,codigo,nombre')
            ->where('estudiante_id', $id)
            ->orderByDesc('fecha')
            ->limit(60)
            ->get()
            ->map(fn ($a) => [
                'fecha' => $a->fecha?->toDateString(),
                'curso' => $a->curso ? $a->curso->codigo.' · '.$a->curso->nombre : '—',
                'estado' => $a->estado,
                'observacion' => $a->observacion,
            ]);

        $total = $items->count();
        $presentes = $items->where('estado', 'presente')->count();
        $tardes = $items->where('estado', 'tarde')->count();
        $ausentes = $items->where('estado', 'ausente')->count();
        $justificadas = $items->where('estado', 'justificado')->count();

        return response()->json([
            'items' => $items,
            'resumen' => [
                'total' => $total,
                'presentes' => $presentes,
                'tardes' => $tardes,
                'ausentes' => $ausentes,
                'justificadas' => $justificadas,
                'porcentaje' => $total ? round(($presentes + $tardes) / $total * 100) : null,
            ],
        ]);
    }
}
