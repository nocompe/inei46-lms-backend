<?php

namespace App\Http\Controllers;

use App\Http\Controllers\MatriculaController;
use App\Models\Rol;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rule;

class UserController extends Controller
{
    public function findByDni(string $dni): JsonResponse
    {
        $user = User::with('rol')->where('dni', $dni)->first();

        if (!$user) {
            return response()->json(['message' => 'No se encontró un usuario con ese DNI.'], 404);
        }

        return response()->json([
            'user' => [
                'id' => $user->id,
                'dni' => $user->dni,
                'nombres' => $user->nombres,
                'apellidos' => $user->apellidos,
                'email' => $user->email,
                'rol' => $user->rol->nombre,
                'grado' => $user->grado,
                'seccion' => $user->seccion,
            ],
        ]);
    }

    public function porRol(Request $request): JsonResponse
    {
        $rol = $request->query('rol');
        $query = User::with('rol');

        if ($rol) {
            $query->whereHas('rol', fn ($q) => $q->where('nombre', $rol));
        }

        $users = $query->orderBy('nombres')->get()->map(fn ($u) => [
            'id' => $u->id,
            'dni' => $u->dni,
            'nombres' => $u->nombres,
            'apellidos' => $u->apellidos,
            'email' => $u->email,
            'telefono' => $u->telefono,
            'rol' => $u->rol->nombre,
            'grado' => $u->grado,
            'seccion' => $u->seccion,
            'estado' => (bool) $u->estado,
        ]);

        return response()->json(['users' => $users]);
    }

    public function show(int $id): JsonResponse
    {
        $u = User::with('rol')->findOrFail($id);
        return response()->json([
            'user' => [
                'id' => $u->id,
                'dni' => $u->dni,
                'nombres' => $u->nombres,
                'apellidos' => $u->apellidos,
                'email' => $u->email,
                'telefono' => $u->telefono,
                'rol' => $u->rol->nombre,
                'rol_id' => $u->rol_id,
                'grado' => $u->grado,
                'seccion' => $u->seccion,
                'estado' => (bool) $u->estado,
            ],
        ]);
    }

    /**
     * Genera un email institucional único (nombre.apellido@inei46.edu.pe).
     */
    private function emailInstitucional(string $nombres, string $apellidos): string
    {
        $primerApellido = explode(' ', trim($apellidos))[0];
        // mb_strtolower baja también Á/Ñ/É (strtolower normal no soporta multibyte)
        $base = mb_strtolower(str_replace(' ', '.', trim($nombres)).'.'.$primerApellido, 'UTF-8');
        $base = strtr($base, ['á' => 'a', 'é' => 'e', 'í' => 'i', 'ó' => 'o', 'ú' => 'u', 'ñ' => 'n', 'ü' => 'u']);
        // Elimina cualquier carácter restante no válido para email
        $base = preg_replace('/[^a-z0-9.]/', '', $base) ?: 'usuario';
        $email = $base.'@inei46.edu.pe';
        $sufijo = 1;
        while (User::where('email', $email)->exists()) {
            $email = $base.$sufijo.'@inei46.edu.pe';
            $sufijo++;
        }
        return $email;
    }

    public function store(Request $request): JsonResponse
    {
        $data = $request->validate([
            'dni' => ['required', 'string', 'size:8', 'unique:users,dni'],
            'nombres' => ['required', 'string', 'max:80'],
            'apellidos' => ['required', 'string', 'max:80'],
            // Opcional: si no se envía, se genera el email institucional automáticamente.
            'email' => ['nullable', 'email', 'max:120', 'unique:users,email'],
            'telefono' => ['nullable', 'string', 'max:20'],
            'password' => ['required', 'string', 'min:8', 'confirmed'],
            'rol' => ['required', Rule::in(['admin', 'docente', 'estudiante', 'padre'])],
            'grado' => ['nullable', 'string', 'max:8'],
            'seccion' => ['nullable', 'string', 'max:4'],
            'especialidad' => ['nullable', 'string', 'max:120'],
        ]);

        $rol = Rol::where('nombre', $data['rol'])->firstOrFail();

        $user = User::create([
            'dni' => $data['dni'],
            'nombres' => $data['nombres'],
            'apellidos' => $data['apellidos'],
            'email' => $data['email'] ?? $this->emailInstitucional($data['nombres'], $data['apellidos']),
            'telefono' => $data['telefono'] ?? null,
            'password' => $data['password'], // Auto-hashed por cast
            'rol_id' => $rol->id,
            'grado' => $data['rol'] === 'estudiante' ? ($data['grado'] ?? null) : null,
            'seccion' => $data['rol'] === 'estudiante' ? ($data['seccion'] ?? null) : null,
            'estado' => true,
        ]);

        // Perfil de docente (tabla `docentes` del modelo lógico): código + especialidad.
        $perfilDocente = null;
        if ($data['rol'] === 'docente') {
            $perfilDocente = \App\Models\Docente::create([
                'user_id' => $user->id,
                'codigo_docente' => 'DOC'.str_pad((string) $user->id, 5, '0', STR_PAD_LEFT),
                'especialidad' => $data['especialidad'] ?? null,
                'profesion' => null,
                'fecha_ingreso' => now()->toDateString(),
                'estado' => true,
            ]);
        }

        // Auto-matrícula si es estudiante con grado+sección
        $autoMatricula = null;
        if ($data['rol'] === 'estudiante' && !empty($data['grado']) && !empty($data['seccion'])) {
            $autoMatricula = MatriculaController::autoMatricularEstudiante($user);
        }

        return response()->json([
            'user' => $user->load('rol'),
            'perfil_docente' => $perfilDocente,
            'auto_matricula' => $autoMatricula,
        ], 201);
    }

    public function update(int $id, Request $request): JsonResponse
    {
        $user = User::with('rol')->findOrFail($id);

        $data = $request->validate([
            'nombres' => ['sometimes', 'string', 'max:80'],
            'apellidos' => ['sometimes', 'string', 'max:80'],
            'email' => ['sometimes', 'email', 'max:120', Rule::unique('users', 'email')->ignore($id)],
            'telefono' => ['nullable', 'string', 'max:20'],
            'rol' => ['sometimes', Rule::in(['admin', 'docente', 'estudiante', 'padre'])],
            'grado' => ['nullable', 'string', 'max:8'],
            'seccion' => ['nullable', 'string', 'max:4'],
            'estado' => ['nullable', 'boolean'],
            'password' => ['nullable', 'string', 'min:8'],
        ]);

        if (isset($data['rol'])) {
            $rol = Rol::where('nombre', $data['rol'])->firstOrFail();
            $user->rol_id = $rol->id;
            if ($data['rol'] !== 'estudiante') {
                $user->grado = null;
                $user->seccion = null;
            }
        }
        if (isset($data['nombres'])) $user->nombres = $data['nombres'];
        if (isset($data['apellidos'])) $user->apellidos = $data['apellidos'];
        if (isset($data['email'])) $user->email = $data['email'];
        if (array_key_exists('telefono', $data)) $user->telefono = $data['telefono'];
        if (array_key_exists('grado', $data)) $user->grado = $data['grado'];
        if (array_key_exists('seccion', $data)) $user->seccion = $data['seccion'];
        if (isset($data['estado'])) $user->estado = $data['estado'];
        if (!empty($data['password'])) $user->password = Hash::make($data['password']);

        $cambioGradoSeccion = $user->isDirty(['grado', 'seccion']);
        $user->save();

        // Si cambió grado/sección de un estudiante, re-matricular en los cursos del nuevo grado
        $autoMatricula = null;
        if ($cambioGradoSeccion && $user->rol?->nombre === 'estudiante' && $user->grado && $user->seccion) {
            $autoMatricula = MatriculaController::autoMatricularEstudiante($user);
        }

        return response()->json([
            'user' => $user->load('rol'),
            'auto_matricula' => $autoMatricula,
        ]);
    }

    public function destroy(int $id): JsonResponse
    {
        $user = User::findOrFail($id);
        // No eliminar admin principal
        if ($user->id === 1) {
            return response()->json(['message' => 'No se puede eliminar el usuario administrador raíz.'], 422);
        }
        $user->delete();
        return response()->json(['message' => 'Usuario eliminado.']);
    }
}
