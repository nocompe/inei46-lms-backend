@extends('layouts.app')

@section('content')
<div style="font-family: Arial, sans-serif; max-width: 800px; margin: 0 auto; padding: 20px;">
    
    <!-- ENCABEZADO -->
    <div style="text-align: center; border-bottom: 2px solid #333; padding-bottom: 20px; margin-bottom: 30px;">
        <h1 style="color: #333; margin: 0; font-size: 28px;">CERTIFICADO DE FINALIZACIÓN</h1>
        <p style="color: #666; margin: 10px 0 0 0; font-size: 14px;">Certificado Oficial de Participación</p>
    </div>

    <!-- CONTENIDO PRINCIPAL -->
    <div style="text-align: center; margin: 40px 0;">
        <p style="font-size: 16px; color: #333; line-height: 1.8;">
            Se certifica que el estudiante
        </p>
        
        <h2 style="font-size: 24px; color: #2c3e50; text-transform: uppercase; margin: 20px 0; letter-spacing: 1px;">
            {{ $estudiante->nombre }} {{ $estudiante->apellido }}
        </h2>
        
        <p style="font-size: 16px; color: #333; line-height: 1.8;">
            Ha completado satisfactoriamente el curso de
        </p>
        
        <h3 style="font-size: 20px; color: #3498db; margin: 20px 0;">
            {{ $curso->nombre }}
        </h3>
        
        <p style="font-size: 14px; color: #666; margin: 20px 0;">
            Con una calificación final de <strong>{{ number_format($calificacion, 2) }}/10</strong>
        </p>
    </div>

    <!-- DETALLES -->
    <div style="margin: 40px 0; padding: 15px; background-color: #f8f9fa; border-left: 4px solid #3498db;">
        <table style="width: 100%; font-size: 14px; color: #333;">
            <tr>
                <td style="width: 50%; padding: 8px;"><strong>Estudiante:</strong></td>
                <td style="width: 50%; padding: 8px;">{{ $estudiante->email }}</td>
            </tr>
            <tr>
                <td style="padding: 8px;"><strong>Curso:</strong></td>
                <td style="padding: 8px;">{{ $curso->nombre }}</td>
            </tr>
            <tr>
                <td style="padding: 8px;"><strong>Período:</strong></td>
                <td style="padding: 8px;">{{ $periodo }}</td>
            </tr>
            <tr>
                <td style="padding: 8px;"><strong>Fecha de Emisión:</strong></td>
                <td style="padding: 8px;">{{ now()->format('d/m/Y') }}</td>
            </tr>
        </table>
    </div>

    <!-- TEXTO FINAL -->
    <div style="text-align: center; margin: 40px 0 20px 0;">
        <p style="font-size: 13px; color: #666; font-style: italic;">
            Este certificado es válido como constancia de participación en el programa de capacitación.
        </p>
    </div>

    <!-- PIE DE PÁGINA -->
    <div style="text-align: center; margin-top: 50px; padding-top: 30px; border-top: 1px solid #ddd;">
        <p style="font-size: 12px; color: #999;">
            Documento generado automáticamente por el Sistema de Gestión de Aprendizaje (LMS)
            <br>
            Fecha: {{ now()->format('d/m/Y H:i:s') }}
        </p>
    </div>

</div>
@endsection

{{-- 
    INSTRUCCIONES DE USO:
    
    En tu controlador:
    
    $html = view('browserless.certificado', [
        'estudiante' => $estudiante,
        'curso' => $curso,
        'calificacion' => $calificacion,
        'periodo' => '2024-I',
    ])->render();
    
    $pdf = app(BrowserlessService::class)->generatePDF($html, [
        'format' => 'A4',
        'printBackground' => true,
    ]);
    
    return response($pdf)->header('Content-Type', 'application/pdf');
--}}
