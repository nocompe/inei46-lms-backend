<?php

namespace App\Http\Controllers;

use App\Models\Pago;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;

class PagoController extends Controller
{
    private const GATEWAYS_PERMITIDOS = ['culqi', 'mercadopago', 'niubiz', 'izipay', 'manual'];

    public function porEstudiante(Request $request): JsonResponse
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

    public function marcarPagado(int $id, Request $request): JsonResponse
    {
        $pago = Pago::findOrFail($id);
        $pago->estado = 'pagado';
        $pago->fecha_pago = now()->toDateString();
        $pago->metodo_pago = $request->input('metodo_pago', 'transferencia');
        $pago->save();
        return response()->json(['pago' => $pago]);
    }

    public function iniciarTransaccion(int $id, Request $request): JsonResponse
    {
        $pago = Pago::findOrFail($id);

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
        ]);
    }

    public function confirmarWebhook(Request $request): JsonResponse
    {
        $payload = $request->validate([
            'transaction_id' => ['required', 'string'],
            'gateway' => ['required', 'string', 'in:'.implode(',', self::GATEWAYS_PERMITIDOS)],
            'status' => ['required', 'string', 'in:approved,rejected,pending'],
            'gateway_payload' => ['nullable', 'array'],
        ]);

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
