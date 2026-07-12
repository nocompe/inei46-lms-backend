<?php

namespace App\Http\Controllers;

use App\Models\Pago;
use App\Models\User;
use App\Services\BrowserlessService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class PagoController extends Controller
{
    private const GATEWAYS_PERMITIDOS = ['culqi', 'mercadopago', 'niubiz', 'izipay', 'manual'];

    /**
     * Exporta el listado filtrado de pagos a PDF (vía Browserless).
     */
    public function pdf(Request $request, BrowserlessService $browserless)
    {
        $query = Pago::orderByDesc('fecha_vencimiento');
        if ($estudianteId = (int) $request->query('estudiante_id')) {
            $query->where('id_estudiante', $estudianteId);
        }
        if ($estado = $request->query('estado')) {
            $query->where('estado', $estado);
        }
        if ($concepto = $request->query('concepto')) {
            $query->where('concepto', 'LIKE', '%'.$concepto.'%');
        }
        $pagos = $query->get();

        // Nombres de estudiantes en un solo query.
        $nombres = User::whereIn('id', $pagos->pluck('id_estudiante')->unique()->filter())
            ->get()->keyBy('id')
            ->map(fn ($u) => trim($u->nombres.' '.$u->apellidos));

        $filas = $pagos->map(fn ($p) => [
            'estudiante' => $nombres[$p->id_estudiante] ?? 'Estudiante',
            'concepto' => $p->concepto,
            'monto' => number_format((float) $p->monto, 2),
            'moneda' => $p->moneda ?? 'PEN',
            'vencimiento' => $p->fecha_vencimiento ? $p->fecha_vencimiento->format('d/m/Y') : '—',
            'estado' => ucfirst($p->estado),
        ]);

        $totalPagado = $pagos->where('estado', 'pagado')->sum('monto');
        $totalPendiente = $pagos->where('estado', 'pendiente')->sum('monto');

        $html = view('pdf.lista-pagos', [
            'filas' => $filas,
            'total' => $filas->count(),
            'totalPagado' => number_format($totalPagado, 2),
            'totalPendiente' => number_format($totalPendiente, 2),
            'filtros' => array_filter([
                'Estado' => $request->query('estado'),
                'Concepto contiene' => $request->query('concepto'),
            ]),
            'emitido' => Carbon::now()->format('d/m/Y H:i'),
        ])->render();

        $pdf = $browserless->generatePDF($html, ['format' => 'A4', 'printBackground' => true]);
        if ($pdf === false) {
            return response()->json(['error' => 'No se pudo generar el reporte.'], 500);
        }

        Storage::put('reportes/pagos-' . Carbon::now()->format('Ymd_His') . '.pdf', $pdf);

        return response($pdf, 200)
            ->header('Content-Type', 'application/pdf')
            ->header('Content-Disposition', 'inline; filename="pagos.pdf"');
    }

    public function porEstudiante(Request $request): JsonResponse
    {
        $query = Pago::orderByDesc('fecha_vencimiento');

        // Anti-IDOR por rol: padre → solo pagos de sus hijos; estudiante → solo los propios.
        $auth = $request->user()?->loadMissing('rol');
        $rol = $auth?->rol?->nombre;
        if ($rol === 'padre') {
            $query->whereIn('id_estudiante', $auth->hijos()->pluck('users.id'));
        } elseif ($rol === 'estudiante') {
            $query->where('id_estudiante', $auth->id);
        }

        if ($estudianteId = (int) $request->query('estudiante_id')) {
            $query->where('id_estudiante', $estudianteId);
        }
        if ($estado = $request->query('estado')) {
            $query->where('estado', $estado);
        }
        if ($concepto = $request->query('concepto')) {
            $query->where('concepto', 'LIKE', '%'.$concepto.'%');
        }

        $pagos = $query->get()
            ->map(fn ($p) => [
                'id' => $p->id_pago,
                'id_estudiante' => $p->id_estudiante,
                'concepto' => $p->concepto,
                'monto' => (float) $p->monto,
                'moneda' => $p->moneda ?? 'PEN',
                'fecha_pago' => $p->fecha_pago?->toDateString(),
                'fecha_vencimiento' => $p->fecha_vencimiento?->toDateString(),
                'metodo_pago' => $p->metodo_pago,
                'estado' => $p->estado,
                'referencia' => $p->referencia,
                'gateway' => $p->gateway,
                'transaction_id' => $p->transaction_id,
            ]);

        $totalPagado = $pagos->where('estado', 'pagado')->sum('monto');
        $totalPendiente = $pagos->where('estado', 'pendiente')->sum('monto');
        $totalVencido = $pagos->where('estado', 'vencido')->sum('monto');
        $siguiente = $pagos->where('estado', 'pendiente')->first();

        return response()->json([
            'pagos' => $pagos,
            'resumen' => [
                'total_pagado' => $totalPagado,
                'total_pendiente' => $totalPendiente,
                'total_vencido' => $totalVencido,
                'siguiente_vencimiento' => $siguiente['fecha_vencimiento'] ?? null,
            ],
        ]);
    }

    public function store(Request $request): JsonResponse
    {
        $data = $request->validate([
            'id_estudiante' => ['required', 'exists:users,id'],
            'id_matricula' => ['nullable', 'exists:matriculas,id'],
            'concepto' => ['required', 'string', 'max:100'],
            'monto' => ['required', 'numeric', 'min:0'],
            'moneda' => ['nullable', 'string', 'size:3'],
            'fecha_pago' => ['nullable', 'date'],
            'fecha_vencimiento' => ['required', 'date'],
            'metodo_pago' => ['nullable', 'string', 'max:50'],
            'estado' => ['nullable', 'in:pendiente,pagado,vencido,anulado'],
        ]);

        $pago = Pago::create($data + [
            'estado' => $data['estado'] ?? 'pendiente',
            'moneda' => $data['moneda'] ?? 'PEN',
            'referencia' => 'INEI-'.strtoupper(Str::random(10)),
        ]);

        return response()->json(['pago' => $pago], 201);
    }

    /**
     * Anti-IDOR: un padre solo puede operar pagos de sus propios hijos.
     */
    private function verificarPertenenciaPago(Request $request, Pago $pago): ?JsonResponse
    {
        $auth = $request->user()?->loadMissing('rol');
        if ($auth && $auth->rol?->nombre === 'padre') {
            $esHijo = $auth->hijos()->where('users.id', $pago->id_estudiante)->exists();
            if (!$esHijo) {
                return response()->json(['message' => 'Este pago no corresponde a tus hijos.'], 403);
            }
        }
        return null;
    }

    public function marcarPagado(int $id, Request $request): JsonResponse
    {
        $pago = Pago::findOrFail($id);
        if ($bloqueo = $this->verificarPertenenciaPago($request, $pago)) {
            return $bloqueo;
        }
        $pago->estado = 'pagado';
        $pago->fecha_pago = now()->toDateString();
        $pago->metodo_pago = $request->input('metodo_pago', 'transferencia');
        $pago->save();
        return response()->json(['pago' => $pago]);
    }

    public function iniciarTransaccion(int $id, Request $request): JsonResponse
    {
        $pago = Pago::findOrFail($id);

        if ($bloqueo = $this->verificarPertenenciaPago($request, $pago)) {
            return $bloqueo;
        }

        if ($pago->estado === 'pagado') {
            return response()->json(['message' => 'Este pago ya fue cancelado.'], 422);
        }
        if ($pago->estado === 'anulado') {
            return response()->json(['message' => 'Este pago está anulado.'], 422);
        }

        $data = $request->validate([
            'gateway' => ['required', 'string', 'in:'.implode(',', self::GATEWAYS_PERMITIDOS)],
            'return_url' => ['nullable', 'url'],
        ]);

        if (!$pago->referencia) {
            $pago->referencia = 'INEI-'.strtoupper(Str::random(10));
        }
        $pago->gateway = $data['gateway'];
        $pago->transaction_id = 'TXN-'.strtoupper(Str::random(16));
        $pago->save();

        // Estructura de respuesta lista para integrar con cualquier gateway real:
        // - checkout_url: a dónde redirigir al padre para pagar
        // - public_key: clave pública del gateway (vacía mientras no haya credenciales)
        // - amount/currency: monto a cobrar tal cual lo recibirá el gateway
        return response()->json([
            'transaction' => [
                'id' => $pago->transaction_id,
                'referencia' => $pago->referencia,
                'gateway' => $pago->gateway,
                'pago_id' => $pago->id_pago,
                'amount' => (float) $pago->monto,
                'currency' => $pago->moneda ?? 'PEN',
                'concepto' => $pago->concepto,
                'checkout_url' => sprintf(
                    '%s/checkout/%s/%s',
                    config('app.url'),
                    $pago->gateway,
                    $pago->transaction_id,
                ),
                'public_key' => config('services.'.$pago->gateway.'.public_key', ''),
                'estado' => $pago->estado,
            ],
            // Firma HMAC que el gateway (o el simulador de la demo) debe devolver
            // en el webhook para probar la autenticidad de la confirmación.
            'firma' => $this->firmarTransaccion($pago->transaction_id),
        ]);
    }

    /**
     * Firma HMAC-SHA256 de la transacción usando la APP_KEY como secreto.
     */
    private function firmarTransaccion(string $transactionId): string
    {
        return hash_hmac('sha256', $transactionId, config('app.key'));
    }

    public function confirmarWebhook(Request $request): JsonResponse
    {
        $payload = $request->validate([
            'transaction_id' => ['required', 'string'],
            'gateway' => ['required', 'string', 'in:'.implode(',', self::GATEWAYS_PERMITIDOS)],
            'status' => ['required', 'string', 'in:approved,rejected,pending'],
            'firma' => ['required', 'string'],
            'gateway_payload' => ['nullable', 'array'],
        ]);

        // Verificación de autenticidad: la firma debe coincidir con el HMAC
        // emitido al iniciar la transacción. Sin esto, cualquiera podría
        // marcar pagos como aprobados con un simple POST.
        $esperada = $this->firmarTransaccion($payload['transaction_id']);
        if (!hash_equals($esperada, $payload['firma'])) {
            Log::warning('Webhook con firma inválida', ['transaction_id' => $payload['transaction_id']]);
            return response()->json(['message' => 'Firma inválida.'], 401);
        }

        $pago = Pago::where('transaction_id', $payload['transaction_id'])
            ->where('gateway', $payload['gateway'])
            ->first();

        if (!$pago) {
            return response()->json(['message' => 'Transacción no encontrada'], 404);
        }

        $pago->gateway_response = $payload['gateway_payload'] ?? null;

        if ($payload['status'] === 'approved') {
            $pago->estado = 'pagado';
            $pago->fecha_pago = now()->toDateString();
            $pago->metodo_pago = $pago->metodo_pago ?? $payload['gateway'];
        } elseif ($payload['status'] === 'rejected') {
            $pago->estado = 'pendiente';
        }

        $pago->save();

        Log::info('Webhook pasarela recibido', [
            'gateway' => $payload['gateway'],
            'transaction_id' => $payload['transaction_id'],
            'status' => $payload['status'],
        ]);

        return response()->json([
            'message' => 'Webhook procesado',
            'pago' => $pago,
        ]);
    }

    public function consultarTransaccion(string $transactionId): JsonResponse
    {
        $pago = Pago::where('transaction_id', $transactionId)->firstOrFail();
        return response()->json([
            'transaction' => [
                'id' => $pago->transaction_id,
                'referencia' => $pago->referencia,
                'gateway' => $pago->gateway,
                'pago_id' => $pago->id_pago,
                'amount' => (float) $pago->monto,
                'currency' => $pago->moneda ?? 'PEN',
                'estado' => $pago->estado,
                'fecha_pago' => $pago->fecha_pago?->toDateString(),
            ],
        ]);
    }

    public function anular(int $id): JsonResponse
    {
        $pago = Pago::findOrFail($id);
        if ($pago->estado === 'pagado') {
            return response()->json(['message' => 'No se puede anular un pago ya cancelado.'], 422);
        }
        $pago->estado = 'anulado';
        $pago->save();
        return response()->json(['pago' => $pago]);
    }
}
