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
        // La identidad sale del token; solo el admin puede consultar por otro user_id.
        $auth = $request->user()->loadMissing('rol');
        $userId = (int) $request->query('user_id') ?: $auth->id;
        if ($userId !== $auth->id && $auth->rol?->nombre !== 'admin') {
            return response()->json(['message' => 'No puedes ver notificaciones de otro usuario.'], 403);
        }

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

    public function marcarLeida(int $id, Request $request): JsonResponse
    {
        $n = NotificacionUsuario::findOrFail($id);

        // Pertenencia: solo el destinatario puede marcar como leída su notificación.
        if ($n->id_usuario !== $request->user()->id) {
            return response()->json(['message' => 'Esta notificación no te pertenece.'], 403);
        }

        $n->leido = true;
        $n->fecha_lectura = now();
        $n->save();
        return response()->json(['message' => 'Notificación marcada como leída']);
    }
}
