<?php

namespace App\Http\Controllers;

use App\Models\Observacion;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class ObservacionController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $query = Observacion::with(['estudiante:id,dni,nombres,apellidos', 'docente:id,nombres,apellidos'])
            ->orderByDesc('fecha');
        if ($estId = $request->query('estudiante_id')) {
            $query->where('id_estudiante', $estId);
        }
        if ($docId = $request->query('docente_id')) {
            $query->where('id_docente', $docId);
        }
        if ($tipo = $request->query('tipo')) {
            $query->where('tipo', $tipo);
        }
        if ($prioridad = $request->query('prioridad')) {
            $query->where('prioridad', $prioridad);
        }
        $observaciones = $query->get()->map(fn ($o) => [
            'id' => $o->id_observacion,
            'estudiante' => $o->estudiante ? [
                'id' => $o->estudiante->id,
                'dni' => $o->estudiante->dni,
                'nombre' => trim($o->estudiante->nombres.' '.$o->estudiante->apellidos),
            ] : null,
            'docente' => $o->docente ? trim($o->docente->nombres.' '.$o->docente->apellidos) : null,
            'descripcion' => $o->descripcion,
            'tipo' => $o->tipo,
            'prioridad' => $o->prioridad,
            'fecha' => $o->fecha?->toDateString(),
        ]);

        return response()->json(['observaciones' => $observaciones]);
    }

    public function store(Request $request): JsonResponse
    {
        $data = $request->validate([
            'id_estudiante' => ['required', 'exists:users,id'],
            'id_docente' => ['required', 'exists:users,id'],
            'descripcion' => ['required', 'string', 'max:1000'],
            'tipo' => ['required', 'in:academica,conducta,asistencia,otra'],
            'prioridad' => ['required', 'in:baja,media,alta'],
            'fecha' => ['nullable', 'date'],
        ]);

        $obs = Observacion::create([
            ...$data,
            'fecha' => $data['fecha'] ?? now()->toDateString(),
        ]);

        return response()->json(['observacion' => $obs], 201);
    }
}
