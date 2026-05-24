<?php

namespace App\Http\Controllers;

use App\Models\Notificacion;
use App\Models\NotificacionUsuario;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class NotificacionController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $userId = (int) $request->query('user_id');
        if (!$userId) return response()->json(['message' => 'Falta user_id'], 422);

        $items = NotificacionUsuario::with('notificacion')
            ->where('id_usuario', $userId)
            ->orderByDesc('id_notificacion_usuario')
            ->get()
            ->map(fn ($n) => [
                'id' => $n->id_notificacion_usuario,
                'titulo' => $n->notificacion->titulo,
                'mensaje' => $n->notificacion->mensaje,
                'tipo' => $n->notificacion->tipo,
                'fecha_envio' => $n->notificacion->fecha_envio->toIso8601String(),
                'leido' => (bool) $n->leido,
            ]);

        $noLeidas = $items->where('leido', false)->count();
        return response()->json(['notificaciones' => $items, 'no_leidas' => $noLeidas]);
    }

    public function emitir(Request $request): JsonResponse
    {
        $data = $request->validate([
            'titulo' => ['required', 'string', 'max:150'],
            'mensaje' => ['required', 'string'],
            'tipo' => ['nullable', 'string', 'max:50'],
            'destinatarios' => ['required', 'array', 'min:1'],
            'destinatarios.*' => ['integer', 'exists:users,id'],
        ]);

        return DB::transaction(function () use ($data) {
            $notif = Notificacion::create([
                'titulo' => $data['titulo'],
                'mensaje' => $data['mensaje'],
                'tipo' => $data['tipo'] ?? 'general',
                'fecha_envio' => now(),
            ]);
            foreach (array_unique($data['destinatarios']) as $uid) {
                NotificacionUsuario::create([
                    'id_notificacion' => $notif->id_notificacion,
                    'id_usuario' => $uid,
                    'leido' => false,
                ]);
            }
            return response()->json(['notificacion' => $notif], 201);
        });
    }

    public function marcarLeida(int $id): JsonResponse
    {
        $n = NotificacionUsuario::findOrFail($id);
        $n->leido = true;
        $n->fecha_lectura = now();
        $n->save();
        return response()->json(['message' => 'Notificación marcada como leída']);
    }
}
