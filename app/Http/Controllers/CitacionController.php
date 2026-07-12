<?php

namespace App\Http\Controllers;

use App\Models\Citacion;
use App\Services\BrowserlessService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Storage;

class CitacionController extends Controller
{
    /**
     * Exporta el listado filtrado de citaciones a PDF (vía Browserless).
     */
    public function pdf(Request $request, BrowserlessService $browserless)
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

        $filas = $query->get()->map(fn ($c) => [
            'padre' => $c->padre ? trim($c->padre->nombres.' '.$c->padre->apellidos) : '—',
            'estudiante' => $c->estudiante ? trim($c->estudiante->nombres.' '.$c->estudiante->apellidos) : '—',
            'docente' => $c->docente ? trim($c->docente->nombres.' '.$c->docente->apellidos) : '—',
            'motivo' => $c->motivo,
            'fecha' => $c->fecha ? $c->fecha->format('d/m/Y') : '—',
            'estado' => ucfirst($c->estado),
        ]);

        $html = view('pdf.lista-citaciones', [
            'filas' => $filas,
            'total' => $filas->count(),
            'filtros' => array_filter([
                'Estado' => $request->query('estado'),
                'Motivo contiene' => $request->query('motivo'),
            ]),
            'emitido' => Carbon::now()->format('d/m/Y H:i'),
        ])->render();

        $pdf = $browserless->generatePDF($html, ['format' => 'A4', 'printBackground' => true]);
        if ($pdf === false) {
            return response()->json(['error' => 'No se pudo generar el reporte.'], 500);
        }

        Storage::put('reportes/citaciones-' . Carbon::now()->format('Ymd_His') . '.pdf', $pdf);

        return response($pdf, 200)
            ->header('Content-Type', 'application/pdf')
            ->header('Content-Disposition', 'inline; filename="citaciones.pdf"');
    }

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
