<?php

namespace App\Http\Controllers;

use App\Models\Observacion;
use App\Services\BrowserlessService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Storage;

class ObservacionController extends Controller
{
    /**
     * Exporta el listado filtrado de observaciones a PDF (vía Browserless).
     */
    public function pdf(Request $request, BrowserlessService $browserless)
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

        $filas = $query->get()->map(fn ($o) => [
            'estudiante' => $o->estudiante ? trim($o->estudiante->nombres.' '.$o->estudiante->apellidos) : '—',
            'docente' => $o->docente ? trim($o->docente->nombres.' '.$o->docente->apellidos) : '—',
            'tipo' => ucfirst($o->tipo),
            'prioridad' => ucfirst($o->prioridad),
            'descripcion' => $o->descripcion,
            'fecha' => $o->fecha ? $o->fecha->format('d/m/Y') : '—',
        ]);

        $html = view('pdf.lista-observaciones', [
            'filas' => $filas,
            'total' => $filas->count(),
            'filtros' => array_filter([
                'Tipo' => $request->query('tipo'),
                'Prioridad' => $request->query('prioridad'),
            ]),
            'emitido' => Carbon::now()->format('d/m/Y H:i'),
        ])->render();

        $pdf = $browserless->generatePDF($html, ['format' => 'A4', 'printBackground' => true]);
        if ($pdf === false) {
            return response()->json(['error' => 'No se pudo generar el reporte.'], 500);
        }

        Storage::put('reportes/observaciones-' . Carbon::now()->format('Ymd_His') . '.pdf', $pdf);

        return response($pdf, 200)
            ->header('Content-Type', 'application/pdf')
            ->header('Content-Disposition', 'inline; filename="observaciones.pdf"');
    }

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
