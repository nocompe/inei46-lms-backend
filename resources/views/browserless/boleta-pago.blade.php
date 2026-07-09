<div style="font-family: Arial, sans-serif; max-width: 600px; margin: 0 auto; padding: 20px; color: #333;">
    
    <!-- ENCABEZADO -->
    <div style="text-align: center; margin-bottom: 20px; padding-bottom: 20px; border-bottom: 3px solid #27ae60;">
        <h1 style="margin: 0; font-size: 22px; color: #27ae60;">BOLETA DE PAGO</h1>
        <p style="margin: 10px 0 0 0; color: #666; font-size: 12px;">Referencia: #{{ $pago->id }}</p>
    </div>

    <!-- INFORMACIÓN GENERAL -->
    <div style="margin-bottom: 30px;">
        <table style="width: 100%; font-size: 13px; color: #333;">
            <tr>
                <td style="padding: 5px; width: 50%;"><strong>Estudiante:</strong></td>
                <td style="padding: 5px;">{{ $estudiante->nombre }} {{ $estudiante->apellido }}</td>
            </tr>
            <tr style="background-color: #f8f9fa;">
                <td style="padding: 5px;"><strong>Identificación:</strong></td>
                <td style="padding: 5px;">{{ $estudiante->documento }}</td>
            </tr>
            <tr>
                <td style="padding: 5px;"><strong>Email:</strong></td>
                <td style="padding: 5px;">{{ $estudiante->email }}</td>
            </tr>
            <tr style="background-color: #f8f9fa;">
                <td style="padding: 5px;"><strong>Teléfono:</strong></td>
                <td style="padding: 5px;">{{ $estudiante->telefono ?? 'N/A' }}</td>
            </tr>
        </table>
    </div>

    <!-- DETALLES DE PAGO -->
    <div style="background-color: #ecf0f1; padding: 15px; margin-bottom: 30px; border-radius: 4px;">
        <table style="width: 100%; font-size: 13px;">
            <tr>
                <td style="padding: 5px;"><strong>Concepto:</strong></td>
                <td style="padding: 5px;">{{ $pago->concepto ?? 'Matrícula/Cuota' }}</td>
            </tr>
            <tr>
                <td style="padding: 5px;"><strong>Período:</strong></td>
                <td style="padding: 5px;">{{ $pago->periodo ?? now()->format('m/Y') }}</td>
            </tr>
            <tr>
                <td style="padding: 5px;"><strong>Fecha de Pago:</strong></td>
                <td style="padding: 5px;">{{ $pago->fecha_pago?->format('d/m/Y') ?? now()->format('d/m/Y') }}</td>
            </tr>
            <tr>
                <td style="padding: 5px;"><strong>Método de Pago:</strong></td>
                <td style="padding: 5px; text-transform: uppercase;">{{ $pago->metodo_pago ?? 'Transferencia' }}</td>
            </tr>
        </table>
    </div>

    <!-- DESGLOSE DE MONTOS -->
    <table style="width: 100%; border-collapse: collapse; margin-bottom: 30px;">
        <tr style="background-color: #34495e; color: white;">
            <td style="border: 1px solid #bdc3c7; padding: 10px; font-weight: bold;">Descripción</td>
            <td style="border: 1px solid #bdc3c7; padding: 10px; text-align: right; font-weight: bold;">Monto</td>
        </tr>
        <tr>
            <td style="border: 1px solid #bdc3c7; padding: 10px;">Monto Original</td>
            <td style="border: 1px solid #bdc3c7; padding: 10px; text-align: right;">
                S/. {{ number_format($pago->monto_original ?? $pago->monto, 2) }}
            </td>
        </tr>
        @if($pago->descuento > 0)
        <tr style="background-color: #e8f8f5;">
            <td style="border: 1px solid #bdc3c7; padding: 10px;">Descuento</td>
            <td style="border: 1px solid #bdc3c7; padding: 10px; text-align: right; color: #27ae60;">
                -S/. {{ number_format($pago->descuento, 2) }}
            </td>
        </tr>
        @endif
        <tr style="background-color: #d5f4e6; font-weight: bold;">
            <td style="border: 1px solid #bdc3c7; padding: 10px;">TOTAL A PAGAR</td>
            <td style="border: 1px solid #bdc3c7; padding: 10px; text-align: right; font-size: 16px; color: #27ae60;">
                S/. {{ number_format($pago->monto, 2) }}
            </td>
        </tr>
    </table>

    <!-- ESTADO DE PAGO -->
    <div style="text-align: center; margin-bottom: 30px; padding: 15px; background-color: #d5f4e6; border-radius: 4px;">
        <p style="margin: 0; font-size: 14px;">
            <strong>ESTADO: </strong>
            <span style="font-size: 16px; color: #27ae60; text-transform: uppercase; font-weight: bold;">
                @if($pago->estado === 'pagado' || $pago->pagado)
                    ✓ PAGADO
                @else
                    ✗ PENDIENTE
                @endif
            </span>
        </p>
    </div>

    <!-- NOTAS Y CONDICIONES -->
    <div style="font-size: 11px; color: #666; padding: 15px; background-color: #f8f9fa; border-left: 4px solid #95a5a6; margin-bottom: 20px;">
        <strong style="display: block; margin-bottom: 5px;">Notas Importantes:</strong>
        <ul style="margin: 5px 0; padding-left: 20px;">
            <li>Conserve este documento como comprobante de pago</li>
            <li>En caso de dudas, contacte a tesorería</li>
            <li>Los pagos realizados no son reembolsables</li>
        </ul>
    </div>

    <!-- PIE DE PÁGINA -->
    <div style="text-align: center; padding-top: 20px; border-top: 1px solid #bdc3c7;">
        <p style="font-size: 10px; color: #95a5a6; margin: 0;">
            Boleta generada el {{ $fecha_pago ?? now()->format('d/m/Y H:i:s') }}
            <br>
            Sistema de Gestión de Aprendizaje (LMS)
        </p>
    </div>

</div>

{{-- 
    INSTRUCCIONES DE USO:
    
    En tu controlador:
    
    $pago = Pago::find($pagoId);
    
    $html = view('browserless.boleta-pago', [
        'pago' => $pago,
        'estudiante' => $pago->estudiante,
        'fecha_pago' => now()->format('d/m/Y H:i:s'),
    ])->render();
    
    $pdf = app(BrowserlessService::class)->generatePDF($html);
    
    return response($pdf)->header('Content-Type', 'application/pdf');
--}}
