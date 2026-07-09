<?php

namespace App\Http\Controllers;

use App\Models\Curso;
use App\Models\Matricula;
use App\Models\Notificacion;
use App\Models\NotificacionUsuario;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

class MatriculaController extends Controller
{
    public function index(): JsonResponse
    {
        $matriculas = Matricula::with(['estudiante:id,dni,nombres,apellidos,grado,seccion', 'curso:id,codigo,nombre'])
            ->latest()
            ->get()
            ->map(fn ($m) => [
                'id' => $m->id,
                'estudiante' => [
                    'id' => $m->estudiante->id,
                    'dni' => $m->estudiante->dni,
                    'nombres' => $m->estudiante->nombres,
                    'apellidos' => $m->estudiante->apellidos,
                    'grado' => $m->estudiante->grado,
                    'seccion' => $m->estudiante->seccion,
                ],
                'curso' => [
                    'id' => $m->curso->id,
                    'codigo' => $m->curso->codigo,
                    'nombre' => $m->curso->nombre,
                ],
                'fecha_matricula' => $m->fecha_matricula?->toDateString(),
                'estado' => $m->estado,
            ]);

        return response()->json(['matriculas' => $matriculas]);
    }

    public function destroy(int $id): JsonResponse
    {
        Matricula::findOrFail($id)->delete();
        return response()->json(['message' => 'Matrícula eliminada.']);
    }

    /**
     * Genera la constancia de matrícula en PDF vía Browserless.
     */
    public function constancia(int $id, \App\Services\BrowserlessService $browserless)
    {
        $m = Matricula::with(['estudiante:id,dni,nombres,apellidos,grado,seccion', 'curso:id,codigo,nombre'])
            ->findOrFail($id);

        $est = $m->estudiante;
        $html = view('pdf.constancia-matricula', [
            'nombre' => trim("{$est->nombres} {$est->apellidos}"),
            'dni' => $est->dni,
            'grado' => $est->grado ?? '—',
            'seccion' => $est->seccion ?? '—',
            'curso' => "{$m->curso->codigo} · {$m->curso->nombre}",
            'estado' => ucfirst($m->estado),
            'fecha' => optional($m->fecha_matricula)->format('d/m/Y') ?? '—',
            'emitido' => Carbon::now()->format('d/m/Y H:i'),
        ])->render();

        $pdf = $browserless->generatePDF($html, ['format' => 'A4', 'printBackground' => true]);

        if ($pdf === false) {
            return response()->json(['error' => 'No se pudo generar la constancia.'], 500);
        }

        // Guarda una copia archivada en storage/app/reportes/.
        Storage::put("reportes/constancia-matricula-{$id}-" . Carbon::now()->format('Ymd_His') . '.pdf', $pdf);

        return response($pdf, 200)
            ->header('Content-Type', 'application/pdf')
            ->header('Content-Disposition', 'inline; filename="constancia-matricula-' . $id . '.pdf"');
    }

    /**
     * Reporte 03 — Nómina de estudiantes matriculados por grado y sección (PDF).
     */
    public function reporteMatriculados(Request $request, \App\Services\BrowserlessService $browserless)
    {
        $data = $request->validate([
            'grado' => ['required', 'string'],
            'seccion' => ['required', 'string'],
        ]);

        // Estudiantes con al menos una matrícula en ese grado-sección.
        $estudiantes = Matricula::with('estudiante:id,dni,nombres,apellidos,grado,seccion')
            ->get()
            ->filter(fn ($m) => $m->estudiante
                && $m->estudiante->grado === $data['grado']
                && $m->estudiante->seccion === $data['seccion'])
            ->groupBy('estudiante_id')
            ->map(fn ($ms) => [
                'dni' => $ms->first()->estudiante->dni,
                'nombre' => trim("{$ms->first()->estudiante->apellidos}, {$ms->first()->estudiante->nombres}"),
                'cursos' => $ms->count(),
                'fecha' => optional($ms->min('fecha_matricula'))->format('d/m/Y') ?? '—',
                'activa' => $ms->contains(fn ($m) => $m->estado === 'activa'),
            ])
            ->sortBy('nombre')
            ->values();

        $total = $estudiantes->count();
        $activos = $estudiantes->where('activa', true)->count();

        $html = view('pdf.reporte-matriculados', [
            'grado' => $data['grado'],
            'seccion' => $data['seccion'],
            'estudiantes' => $estudiantes,
            'total' => $total,
            'activos' => $activos,
            'inactivos' => $total - $activos,
            'emitido' => Carbon::now()->format('d/m/Y H:i'),
        ])->render();

        $pdf = $browserless->generatePDF($html, ['format' => 'A4', 'printBackground' => true]);

        if ($pdf === false) {
            return response()->json(['error' => 'No se pudo generar el reporte.'], 500);
        }

        Storage::put("reportes/matriculados-{$data['grado']}-{$data['seccion']}-" . Carbon::now()->format('Ymd_His') . '.pdf', $pdf);

        return response($pdf, 200)
            ->header('Content-Type', 'application/pdf')
            ->header('Content-Disposition', 'inline; filename="matriculados-' . $data['grado'] . '-' . $data['seccion'] . '.pdf"');
    }

    public function update(int $id, Request $request): JsonResponse
    {
        $m = Matricula::findOrFail($id);
        $data = $request->validate([
            'estado' => ['sometimes', 'in:activa,suspendida,retirada,finalizada'],
            'fecha_matricula' => ['sometimes', 'date'],
        ]);
        $m->update($data);
        return response()->json(['matricula' => $m]);
    }

    public function store(Request $request): JsonResponse
    {
        $data = $request->validate([
            'estudiante_id' => ['required', 'exists:users,id'],
            'cursos' => ['required', 'array', 'min:1'],
            'cursos.*' => ['integer', 'exists:cursos,id'],
            'fecha_matricula' => ['nullable', 'date'],
        ]);

        $fecha = isset($data['fecha_matricula'])
            ? Carbon::parse($data['fecha_matricula'])
            : Carbon::today();

        $creadas = collect($data['cursos'])->map(fn ($cursoId) => Matricula::firstOrCreate(
            ['estudiante_id' => $data['estudiante_id'], 'curso_id' => $cursoId],
            ['fecha_matricula' => $fecha, 'estado' => 'activa']
        ));

        return response()->json([
            'matriculas' => $creadas,
            'message' => 'Matrículas registradas correctamente.',
        ], 201);
    }

    /**
     * Matricula automáticamente al estudiante en todos los cursos activos
     * de su grado y sección. Idempotente: no duplica matrículas existentes.
     */
    public function autoMatricular(int $id): JsonResponse
    {
        $estudiante = User::findOrFail($id);
        if (!$estudiante->grado || !$estudiante->seccion) {
            return response()->json([
                'message' => 'El estudiante no tiene grado/sección asignados.',
            ], 422);
        }

        $resultado = self::autoMatricularEstudiante($estudiante);

        return response()->json([
            'message' => $resultado['creadas'] > 0
                ? "Se matriculó al estudiante en {$resultado['creadas']} curso(s)."
                : 'El estudiante ya estaba matriculado en todos los cursos disponibles.',
            'creadas' => $resultado['creadas'],
            'ya_existian' => $resultado['ya_existian'],
            'cursos' => $resultado['cursos'],
        ]);
    }

    /**
     * Recorre todos los estudiantes con grado/sección y los matricula en los
     * cursos vigentes de su sección. Útil cuando el admin agrega nuevos cursos
     * al plan de estudios y necesita inscribir a los estudiantes ya existentes.
     */
    public function autoMatricularTodos(): JsonResponse
    {
        $estudiantes = User::whereHas('rol', fn ($q) => $q->where('nombre', 'estudiante'))
            ->whereNotNull('grado')
            ->whereNotNull('seccion')
            ->get();

        $resumen = [];
        $totalCreadas = 0;
        $totalEstudiantes = 0;

        foreach ($estudiantes as $est) {
            $r = self::autoMatricularEstudiante($est);
            if ($r['creadas'] > 0) {
                $resumen[] = [
                    'estudiante_id' => $est->id,
                    'estudiante' => trim("{$est->nombres} {$est->apellidos}"),
                    'grado_seccion' => "{$est->grado}-{$est->seccion}",
                    'creadas' => $r['creadas'],
                ];
                $totalCreadas += $r['creadas'];
                $totalEstudiantes++;
            }
        }

        return response()->json([
            'message' => $totalCreadas > 0
                ? "Se crearon {$totalCreadas} matrículas nuevas para {$totalEstudiantes} estudiante(s)."
                : 'Todos los estudiantes ya estaban matriculados en sus cursos.',
            'estudiantes_actualizados' => $totalEstudiantes,
            'total_matriculas_creadas' => $totalCreadas,
            'detalle' => $resumen,
        ]);
    }

    /**
     * Helper estático reutilizable desde otros controllers (aprobación de
     * solicitudes, alta de usuario admin, etc.). Devuelve cuántas matrículas
     * se crearon y cuáles ya existían.
     */
    public static function autoMatricularEstudiante(User $estudiante): array
    {
        $cursos = Curso::where('grado', $estudiante->grado)
            ->where('seccion', $estudiante->seccion)
            ->where('estado', true)
            ->get();

        $creadas = 0;
        $yaExistian = 0;
        $cursosResultado = [];

        foreach ($cursos as $curso) {
            $existia = Matricula::where('estudiante_id', $estudiante->id)
                ->where('curso_id', $curso->id)
                ->exists();

            if ($existia) {
                $yaExistian++;
            } else {
                Matricula::create([
                    'estudiante_id' => $estudiante->id,
                    'curso_id' => $curso->id,
                    'fecha_matricula' => Carbon::today(),
                    'estado' => 'activa',
                ]);
                $creadas++;
            }

            $cursosResultado[] = [
                'id' => $curso->id,
                'codigo' => $curso->codigo,
                'nombre' => $curso->nombre,
                'nuevo' => !$existia,
            ];
        }

        // Si se creó al menos una matrícula, notificar al estudiante (si existe)
        if ($creadas > 0) {
            $titulo = 'Matrícula completada';
            $mensaje = "Has sido matriculado en {$creadas} curso(s) del {$estudiante->grado}-{$estudiante->seccion}.";

            $n = Notificacion::create([
                'titulo' => $titulo,
                'mensaje' => $mensaje,
                'tipo' => 'matricula',
                'fecha_envio' => now(),
            ]);
            NotificacionUsuario::create([
                'id_notificacion' => $n->id_notificacion,
                'id_usuario' => $estudiante->id,
                'leido' => false,
            ]);

            // También notificar a los padres vinculados
            $padresIds = DB::table('padre_estudiante')
                ->where('estudiante_id', $estudiante->id)
                ->pluck('padre_id');
            foreach ($padresIds as $padreId) {
                NotificacionUsuario::create([
                    'id_notificacion' => $n->id_notificacion,
                    'id_usuario' => $padreId,
                    'leido' => false,
                ]);
            }
        }

        return [
            'creadas' => $creadas,
            'ya_existian' => $yaExistian,
            'cursos' => $cursosResultado,
        ];
    }

    /**
     * Devuelve el "horario maestro" para un grado-sección: cursos del año
     * con sus bloques semanales (lunes-viernes), basado en asignaciones_docente + horarios.
     */
    public function horarioMaestro(Request $request): JsonResponse
    {
        $request->validate([
            'grado' => ['required', 'string', 'max:8'],
            'seccion' => ['required', 'string', 'max:4'],
        ]);

        $grado = $request->query('grado');
        $seccion = $request->query('seccion');

        $cursos = Curso::with(['docente:id,nombres,apellidos'])
            ->where('grado', $grado)
            ->where('seccion', $seccion)
            ->where('estado', true)
            ->get();

        $cursoIds = $cursos->pluck('id');

        $asignaciones = DB::table('asignaciones_docente as a')
            ->join('horarios as h', 'h.id_asignacion', '=', 'a.id_asignacion')
            ->whereIn('a.id_curso', $cursoIds)
            ->select(
                'a.id_curso', 'a.aula as aula_default',
                'h.dia_semana', 'h.hora_inicio', 'h.hora_fin', 'h.aula'
            )
            ->get()
            ->groupBy('id_curso');

        $cursosResultado = $cursos->map(function ($curso) use ($asignaciones) {
            $bloques = ($asignaciones[$curso->id] ?? collect())
                ->map(fn ($a) => [
                    'dia_semana' => $a->dia_semana,
                    'hora_inicio' => $a->hora_inicio,
                    'hora_fin' => $a->hora_fin,
                    'aula' => $a->aula ?? $a->aula_default,
                ])->values();
            return [
                'id' => $curso->id,
                'codigo' => $curso->codigo,
                'nombre' => $curso->nombre,
                'docente' => $curso->docente
                    ? trim($curso->docente->nombres.' '.$curso->docente->apellidos)
                    : null,
                'horarios' => $bloques,
            ];
        });

        $totalEstudiantes = DB::table('users')
            ->where('grado', $grado)
            ->where('seccion', $seccion)
            ->whereExists(function ($q) {
                $q->select(DB::raw(1))
                  ->from('roles')
                  ->whereColumn('roles.id', 'users.rol_id')
                  ->where('roles.nombre', 'estudiante');
            })
            ->count();

        return response()->json([
            'grado' => $grado,
            'seccion' => $seccion,
            'cursos' => $cursosResultado,
            'estudiantes' => $totalEstudiantes,
        ]);
    }
}
