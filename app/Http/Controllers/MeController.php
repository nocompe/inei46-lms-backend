<?php

namespace App\Http\Controllers;

use App\Models\Asistencia;
use App\Models\Curso;
use App\Models\EntregaTarea;
use App\Models\Tarea;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rule;

class MeController extends Controller
{
    /**
     * Resuelve la identidad desde el token. Se acepta ?user_id= solo si coincide
     * con el usuario autenticado o si quien consulta es admin (anti-IDOR).
     */
    private function resolveUser(Request $request): ?User
    {
        $auth = $request->user()?->loadMissing('rol');
        if (!$auth) {
            return null;
        }

        $id = (int) $request->query('user_id');
        if (!$id || $id === $auth->id) {
            return $auth;
        }

        // Solo el admin puede consultar el "me" de otro usuario.
        if ($auth->rol?->nombre === 'admin') {
            return User::with('rol')->find($id);
        }

        abort(403, 'No puedes consultar datos de otro usuario.');
    }

    public function cursos(Request $request): JsonResponse
    {
        $user = $this->resolveUser($request);
        if (!$user) {
            return response()->json(['message' => 'Falta user_id'], 422);
        }

        $rol = $user->rol->nombre;

        if ($rol === 'docente') {
            $cursos = Curso::with('docente')
                ->withCount('matriculas')
                ->where('docente_id', $user->id)
                ->orderBy('codigo')
                ->get()
                ->map(fn ($c) => [
                    'id' => $c->id,
                    'codigo' => $c->codigo,
                    'nombre' => $c->nombre,
                    'descripcion' => $c->descripcion,
                    'grado' => $c->grado,
                    'seccion' => $c->seccion,
                    'periodo' => $c->periodo,
                    'estudiantes' => $c->matriculas_count,
                    'estado' => (bool) $c->estado,
                ]);

            return response()->json(['cursos' => $cursos]);
        }

        // estudiante: cursos en los que está matriculado
        $cursos = Curso::with('docente')
            ->whereHas('matriculas', fn ($q) => $q->where('estudiante_id', $user->id))
            ->orderBy('codigo')
            ->get()
            ->map(fn ($c) => [
                'id' => $c->id,
                'codigo' => $c->codigo,
                'nombre' => $c->nombre,
                'descripcion' => $c->descripcion,
                'grado' => $c->grado,
                'seccion' => $c->seccion,
                'periodo' => $c->periodo,
                'docente' => trim($c->docente->nombres.' '.$c->docente->apellidos),
                'estado' => (bool) $c->estado,
            ]);

        return response()->json(['cursos' => $cursos]);
    }

    public function tareas(Request $request): JsonResponse
    {
        $user = $this->resolveUser($request);
        if (!$user) {
            return response()->json(['message' => 'Falta user_id'], 422);
        }

        $rol = $user->rol->nombre;
        $cursoIds = $rol === 'docente'
            ? Curso::where('docente_id', $user->id)->pluck('id')
            : $user->matriculas()->pluck('curso_id');

        $query = Tarea::with('curso.docente')
            ->whereIn('curso_id', $cursoIds)
            ->where('publicada', true)
            ->orderBy('fecha_limite');

        if ($rol === 'docente') {
            $query->withCount(['entregas', 'entregas as entregas_pendientes_count' => function ($q) {
                $q->whereDoesntHave('calificacion');
            }]);
        } else {
            $query->with(['entregas' => function ($q) use ($user) {
                $q->where('estudiante_id', $user->id)->with('calificacion');
            }]);
        }

        $tareas = $query->get()->map(function ($t) use ($rol) {
            $base = [
                'id' => $t->id,
                'tipo' => $t->tipo,
                'titulo' => $t->titulo,
                'descripcion' => $t->descripcion,
                'fecha_limite' => $t->fecha_limite->toIso8601String(),
                'puntaje_maximo' => (float) $t->puntaje_maximo,
                'curso' => [
                    'id' => $t->curso->id,
                    'codigo' => $t->curso->codigo,
                    'nombre' => $t->curso->nombre,
                    'docente' => trim($t->curso->docente->nombres.' '.$t->curso->docente->apellidos),
                ],
            ];

            if ($rol === 'docente') {
                $base['entregas'] = $t->entregas_count;
                $base['entregas_pendientes'] = $t->entregas_pendientes_count;
            } else {
                $entrega = $t->entregas->first();
                $base['mi_entrega'] = $entrega ? [
                    'id' => $entrega->id,
                    'fecha_entrega' => $entrega->fecha_entrega->toIso8601String(),
                    'estado' => $entrega->estado,
                    'contenido' => $entrega->contenido,
                    'calificacion' => $entrega->calificacion ? [
                        'puntaje' => (float) $entrega->calificacion->puntaje,
                        'observacion' => $entrega->calificacion->observacion,
                    ] : null,
                ] : null;
            }

            return $base;
        });

        return response()->json(['tareas' => $tareas]);
    }

    public function perfil(Request $request): JsonResponse
    {
        $user = $this->resolveUser($request);
        if (!$user) {
            return response()->json(['message' => 'Falta user_id'], 422);
        }

        return response()->json([
            'user' => [
                'id' => $user->id,
                'dni' => $user->dni,
                'nombres' => $user->nombres,
                'apellidos' => $user->apellidos,
                'email' => $user->email,
                'telefono' => $user->telefono,
                'rol' => $user->rol->nombre,
                'grado' => $user->grado,
                'seccion' => $user->seccion,
                'fecha_registro' => $user->created_at?->toIso8601String(),
            ],
        ]);
    }

    public function actualizarPerfil(Request $request): JsonResponse
    {
        $user = $this->resolveUser($request);
        if (!$user) {
            return response()->json(['message' => 'Falta user_id'], 422);
        }

        $data = $request->validate([
            'nombres' => ['required', 'string', 'max:80'],
            'apellidos' => ['required', 'string', 'max:80'],
            'email' => ['required', 'email', 'max:120', Rule::unique('users', 'email')->ignore($user->id)],
            'telefono' => ['nullable', 'string', 'max:20'],
            'grado' => ['nullable', 'string', 'max:8'],
            'seccion' => ['nullable', 'string', 'max:4'],
            'password' => ['nullable', 'string', 'min:8', 'confirmed'],
        ]);

        $user->nombres = $data['nombres'];
        $user->apellidos = $data['apellidos'];
        $user->email = $data['email'];
        $user->telefono = $data['telefono'] ?? null;

        if ($user->rol->nombre === 'estudiante') {
            $user->grado = $data['grado'] ?? null;
            $user->seccion = $data['seccion'] ?? null;
        }

        if (!empty($data['password'])) {
            $user->password = Hash::make($data['password']);
        }

        $user->save();

        return response()->json([
            'message' => 'Perfil actualizado correctamente.',
            'user' => [
                'id' => $user->id,
                'dni' => $user->dni,
                'nombres' => $user->nombres,
                'apellidos' => $user->apellidos,
                'email' => $user->email,
                'telefono' => $user->telefono,
                'rol' => $user->rol->nombre,
                'grado' => $user->grado,
                'seccion' => $user->seccion,
            ],
        ]);
    }

    public function estudiantes(Request $request): JsonResponse
    {
        $user = $this->resolveUser($request);
        if (!$user || $user->rol->nombre !== 'docente') {
            return response()->json(['message' => 'Solo disponible para docentes'], 422);
        }

        $cursoIds = Curso::where('docente_id', $user->id)->pluck('id');

        $estudiantes = User::whereHas('matriculas', fn ($q) => $q->whereIn('curso_id', $cursoIds))
            ->withCount(['matriculas as cursos_count' => fn ($q) => $q->whereIn('curso_id', $cursoIds)])
            ->orderBy('apellidos')
            ->get()
            ->map(fn ($e) => [
                'id' => $e->id,
                'dni' => $e->dni,
                'nombres' => $e->nombres,
                'apellidos' => $e->apellidos,
                'email' => $e->email,
                'grado' => $e->grado,
                'seccion' => $e->seccion,
                'cursos' => $e->cursos_count,
            ]);

        return response()->json(['estudiantes' => $estudiantes]);
    }

    public function resumen(Request $request): JsonResponse
    {
        $user = $this->resolveUser($request);
        if (!$user) {
            return response()->json(['message' => 'Falta user_id'], 422);
        }

        $rol = $user->rol->nombre;

        if ($rol === 'docente') {
            $cursoIds = Curso::where('docente_id', $user->id)->pluck('id');
            $tareaIds = Tarea::whereIn('curso_id', $cursoIds)->pluck('id');
            $estudiantes = \DB::table('matriculas')->whereIn('curso_id', $cursoIds)->distinct('estudiante_id')->count('estudiante_id');
            // Solo publicadas, para que el stat cuadre con la lista de "Mis tareas".
            $tareas = Tarea::whereIn('curso_id', $cursoIds)->where('publicada', true)->count();
            $entregasPendientes = EntregaTarea::whereIn('tarea_id', $tareaIds)->whereDoesntHave('calificacion')->count();
            return response()->json([
                'cursos' => $cursoIds->count(),
                'estudiantes' => $estudiantes,
                'tareas' => $tareas,
                'entregas_pendientes' => $entregasPendientes,
            ]);
        }

        if ($rol === 'estudiante') {
            $cursoIds = $user->matriculas()->pluck('curso_id');
            $tareasPendientes = Tarea::whereIn('curso_id', $cursoIds)
                ->where('publicada', true)
                ->where('fecha_limite', '>=', Carbon::now())
                ->count();
            $totalAsistencias = Asistencia::where('estudiante_id', $user->id)->count();
            $presentes = Asistencia::where('estudiante_id', $user->id)->where('estado', 'presente')->count();
            $asistenciaPct = $totalAsistencias > 0 ? round(($presentes / $totalAsistencias) * 100) : null;

            return response()->json([
                'cursos' => $cursoIds->count(),
                'tareas_pendientes' => $tareasPendientes,
                'asistencia_pct' => $asistenciaPct,
            ]);
        }

        if ($rol === 'padre') {
            $hijoIds = $user->hijos()->pluck('users.id');
            $pendientes = \App\Models\Pago::whereIn('id_estudiante', $hijoIds)
                ->where('estado', 'pendiente')->count();
            $observaciones = \App\Models\Observacion::whereIn('id_estudiante', $hijoIds)->count();
            $citacionesPendientes = \App\Models\Citacion::where('id_padre', $user->id)
                ->whereIn('estado', ['programada', 'pendiente'])->count();

            return response()->json([
                'hijos' => $hijoIds->count(),
                'pagos_pendientes' => $pendientes,
                'observaciones' => $observaciones,
                'citaciones_pendientes' => $citacionesPendientes,
            ]);
        }

        if ($rol === 'admin') {
            return response()->json([
                'usuarios' => User::count(),
                'cursos' => Curso::count(),
                'matriculas' => \App\Models\Matricula::count(),
                'solicitudes_pendientes' => \App\Models\SolicitudMatricula::where('estado', 'pendiente')->count(),
            ]);
        }

        return response()->json(['message' => 'Rol no soportado todavía'], 422);
    }
}
