<?php

namespace App\Http\Controllers;

use App\Models\Citacion;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class CitacionController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $query = Citacion::with(['padre:id,nombres,apellidos', 'docente:id,nombres,apellidos', 'estudiante:id,dni,nombres,apellidos'])
            ->orderByDesc('fecha');
        if ($padreId = $request->query('padre_id')) {
            $query->where('id_padre', $padreId);
        }
        if ($docId = $request->query('docente_id')) {
            $query->where('id_docente', $docId);
        }
        if ($estado = $request->query('estado')) {
            $query->where('estado', $estado);
        }
        if ($motivo = $request->query('motivo')) {
            $query->where('motivo', 'LIKE', '%'.$motivo.'%');
        }
        $citaciones = $query->get()->map(fn ($c) => [
            'id' => $c->id_citacion,
            'padre' => $c->padre ? trim($c->padre->nombres.' '.$c->padre->apellidos) : null,
            'docente' => $c->docente ? trim($c->docente->nombres.' '.$c->docente->apellidos) : null,
            'estudiante' => $c->estudiante ? trim($c->estudiante->nombres.' '.$c->estudiante->apellidos) : null,
            'motivo' => $c->motivo,
            'fecha' => $c->fecha?->toDateString(),
            'hora' => $c->hora,
            'estado' => $c->estado,
        ]);

        return response()->json(['citaciones' => $citaciones]);
    }

    public function store(Request $request): JsonResponse
    {
        $data = $request->validate([
            'id_padre' => ['required', 'exists:users,id'],
            'id_docente' => ['required', 'exists:users,id'],
            'id_estudiante' => ['nullable', 'exists:users,id'],
            'motivo' => ['required', 'string', 'max:255'],
            'fecha' => ['required', 'date'],
            'hora' => ['required'],
            'estado' => ['nullable', 'in:programada,confirmada,cancelada,completada'],
        ]);

        $cita = Citacion::create($data + ['estado' => $data['estado'] ?? 'programada']);
        return response()->json(['citacion' => $cita], 201);
    }
}
