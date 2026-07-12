<?php

namespace App\Http\Controllers;

use App\Models\Rol;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rule;

class AuthController extends Controller
{
    public function login(Request $request): JsonResponse
    {
        $data = $request->validate([
            'email' => ['required', 'email'],
            'password' => ['required', 'string'],
        ]);

        $user = User::with('rol')->where('email', $data['email'])->first();

        if (!$user || !Hash::check($data['password'], $user->password)) {
            return response()->json([
                'message' => 'Credenciales inválidas.',
            ], 401);
        }

        if (!$user->estado) {
            return response()->json([
                'message' => 'La cuenta está deshabilitada.',
            ], 403);
        }

        // Un solo token vigente por sesión web: renovamos en cada login.
        $user->tokens()->where('name', 'lms-web')->delete();
        $token = $user->createToken('lms-web')->plainTextToken;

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
            'token' => $token,
        ]);
    }

    public function logout(Request $request): JsonResponse
    {
        $request->user()?->currentAccessToken()?->delete();

        return response()->json(['message' => 'Sesión cerrada.']);
    }

    /**
     * Registro público: solo permite crear cuentas de tipo "padre".
     *
     * Estudiantes y docentes NO pueden auto-registrarse:
     *  - Los estudiantes son creados por el admin al aprobar una solicitud de
     *    matrícula que el padre envió desde su portal.
     *  - Los docentes son creados manualmente por el admin desde /usuarios.
     */
    public function register(Request $request): JsonResponse
    {
        // Forzamos rol = padre, ignorando cualquier valor enviado por el cliente.
        $data = $request->validate([
            'dni' => ['required', 'string', 'size:8', 'unique:users,dni'],
            'nombres' => ['required', 'string', 'max:80'],
            'apellidos' => ['required', 'string', 'max:80'],
            'email' => ['required', 'email', 'max:120', 'unique:users,email'],
            'telefono' => ['nullable', 'string', 'max:20'],
            'password' => ['required', 'string', 'min:8', 'confirmed'],
            'rol' => ['nullable', Rule::in(['padre'])],
        ]);

        $rol = Rol::where('nombre', 'padre')->firstOrFail();

        $user = User::create([
            'dni' => $data['dni'],
            'nombres' => $data['nombres'],
            'apellidos' => $data['apellidos'],
            'email' => $data['email'],
            'telefono' => $data['telefono'] ?? null,
            'password' => $data['password'],
            'rol_id' => $rol->id,
            'estado' => true,
        ]);

        return response()->json([
            'user' => [
                'id' => $user->id,
                'email' => $user->email,
                'rol' => $rol->nombre,
            ],
            'message' => 'Cuenta creada. Inicia sesión y solicita la matrícula de tu hijo(a).',
        ], 201);
    }
}
