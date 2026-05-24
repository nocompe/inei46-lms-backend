<?php

namespace App\Http\Controllers;

use App\Models\Mensaje;
use App\Models\MensajeDestinatario;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class MensajeController extends Controller
{
    public function bandeja(Request $request): JsonResponse
    {
        $userId = (int) $request->query('user_id');
        if (!$userId) {
            return response()->json(['message' => 'Falta user_id'], 422);
        }

        $recibidos = MensajeDestinatario::with(['mensaje.emisor'])
            ->where('id_usuario_destinatario', $userId)
            ->orderByDesc('id_mensaje_destinatario')
            ->get()
            ->map(fn ($d) => [
                'id' => $d->id_mensaje_destinatario,
                'mensaje_id' => $d->id_mensaje,
                'leido' => (bool) $d->leido,
                'fecha_lectura' => $d->fecha_lectura?->toIso8601String(),
                'asunto' => $d->mensaje->asunto,
                'contenido' => $d->mensaje->contenido,
                'fecha_envio' => $d->mensaje->fecha_envio->toIso8601String(),
                'emisor' => $d->mensaje->emisor ? trim($d->mensaje->emisor->nombres.' '.$d->mensaje->emisor->apellidos) : 'Sistema',
            ]);

        return response()->json(['mensajes' => $recibidos]);
    }

    public function enviados(Request $request): JsonResponse
    {
        $userId = (int) $request->query('user_id');
        if (!$userId) return response()->json(['message' => 'Falta user_id'], 422);

        $mensajes = Mensaje::with(['destinatarios.destinatario:id,nombres,apellidos'])
            ->where('id_usuario_emisor', $userId)
            ->orderByDesc('fecha_envio')
            ->get()
            ->map(fn ($m) => [
                'id' => $m->id_mensaje,
                'asunto' => $m->asunto,
                'contenido' => $m->contenido,
                'fecha_envio' => $m->fecha_envio->toIso8601String(),
                'destinatarios' => $m->destinatarios->map(fn ($d) => [
                    'nombre' => trim($d->destinatario->nombres.' '.$d->destinatario->apellidos),
                    'leido' => (bool) $d->leido,
                ]),
            ]);

        return response()->json(['mensajes' => $mensajes]);
    }

    public function enviar(Request $request): JsonResponse
    {
        $data = $request->validate([
            'id_usuario_emisor' => ['required', 'exists:users,id'],
            'asunto' => ['required', 'string', 'max:150'],
            'contenido' => ['required', 'string'],
            'destinatarios' => ['required', 'array', 'min:1'],
            'destinatarios.*' => ['integer', 'exists:users,id'],
            'rol_destino' => ['nullable', 'in:estudiante,docente,padre,admin,todos'],
        ]);

        return DB::transaction(function () use ($data) {
            $mensaje = Mensaje::create([
                'id_usuario_emisor' => $data['id_usuario_emisor'],
                'asunto' => $data['asunto'],
                'contenido' => $data['contenido'],
                'fecha_envio' => now(),
                'estado' => 'enviado',
            ]);
            foreach (array_unique($data['destinatarios']) as $uid) {
                MensajeDestinatario::create([
                    'id_mensaje' => $mensaje->id_mensaje,
                    'id_usuario_destinatario' => $uid,
                    'leido' => false,
                ]);
            }
            return response()->json(['mensaje' => $mensaje->load('destinatarios')], 201);
        });
    }

    public function marcarLeido(int $id): JsonResponse
    {
        $reg = MensajeDestinatario::findOrFail($id);
        $reg->leido = true;
        $reg->fecha_lectura = now();
        $reg->save();
        return response()->json(['message' => 'Marcado como leído']);
    }
}
