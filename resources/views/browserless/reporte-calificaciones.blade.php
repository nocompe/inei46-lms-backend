<div style="font-family: Arial, sans-serif; max-width: 900px; margin: 0 auto; padding: 20px; color: #333;">
    
    <!-- ENCABEZADO -->
    <div style="text-align: center; margin-bottom: 30px; border-bottom: 3px solid #2c3e50; padding-bottom: 20px;">
        <h1 style="margin: 0; font-size: 24px; color: #2c3e50;">REPORTE DE CALIFICACIONES</h1>
        <p style="margin: 10px 0 0 0; color: #666; font-size: 14px;">Período: {{ $periodo }}</p>
    </div>

    <!-- INFORMACIÓN DEL ESTUDIANTE -->
    <div style="background-color: #ecf0f1; padding: 15px; margin-bottom: 30px; border-radius: 4px;">
        <table style="width: 100%; font-size: 13px;">
            <tr>
                <td style="padding: 5px;"><strong>Nombre:</strong> {{ $estudiante->nombre }} {{ $estudiante->apellido }}</td>
                <td style="padding: 5px;"><strong>ID:</strong> {{ $estudiante->id }}</td>
            </tr>
            <tr>
                <td style="padding: 5px;"><strong>Email:</strong> {{ $estudiante->email }}</td>
                <td style="padding: 5px;"><strong>Fecha:</strong> {{ now()->format('d/m/Y') }}</td>
            </tr>
        </table>
    </div>

    <!-- TABLA DE CALIFICACIONES -->
    <table style="width: 100%; border-collapse: collapse; margin-bottom: 30px;">
        <thead>
            <tr style="background-color: #3498db; color: white;">
                <th style="border: 1px solid #bdc3c7; padding: 10px; text-align: left; font-weight: bold;">Curso</th>
                <th style="border: 1px solid #bdc3c7; padding: 10px; text-align: center; font-weight: bold;">Evaluación</th>
                <th style="border: 1px solid #bdc3c7; padding: 10px; text-align: center; font-weight: bold;">Participación</th>
                <th style="border: 1px solid #bdc3c7; padding: 10px; text-align: center; font-weight: bold;">Tareas</th>
                <th style="border: 1px solid #bdc3c7; padding: 10px; text-align: center; font-weight: bold;">Promedio</th>
            </tr>
        </thead>
        <tbody>
            @forelse ($calificaciones as $calificacion)
            <tr style="background-color: {{ $loop->even ? '#f8f9fa' : 'white' }};">
                <td style="border: 1px solid #bdc3c7; padding: 10px;">{{ $calificacion->curso->nombre ?? 'N/A' }}</td>
                <td style="border: 1px solid #bdc3c7; padding: 10px; text-align: center;">{{ $calificacion->evaluacion ?? '-' }}</td>
                <td style="border: 1px solid #bdc3c7; padding: 10px; text-align: center;">{{ $calificacion->participacion ?? '-' }}</td>
                <td style="border: 1px solid #bdc3c7; padding: 10px; text-align: center;">{{ $calificacion->tareas ?? '-' }}</td>
                <td style="border: 1px solid #bdc3c7; padding: 10px; text-align: center; font-weight: bold; color: #2c3e50;">
                    {{ number_format($calificacion->nota, 2) }}
                </td>
            </tr>
            @empty
            <tr>
                <td colspan="5" style="border: 1px solid #bdc3c7; padding: 10px; text-align: center; color: #7f8c8d;">
                    No hay calificaciones registradas
                </td>
            </tr>
            @endforelse
        </tbody>
    </table>

    <!-- RESUMEN -->
    <div style="background-color: #e8f4f8; padding: 15px; border-left: 4px solid #3498db; margin-bottom: 30px;">
        <p style="margin: 0; font-size: 14px;">
            <strong>Promedio General:</strong> 
            <span style="font-size: 18px; color: #2c3e50; font-weight: bold;">
                {{ number_format($promedio ?? 0, 2) }}/10
            </span>
        </p>
        <p style="margin: 10px 0 0 0; font-size: 12px; color: #666;">
            Total de cursos: {{ count($calificaciones) }}
        </p>
    </div>

    <!-- NOTAS -->
    <div style="font-size: 12px; color: #666; padding: 15px; background-color: #f8f9fa; border-radius: 4px;">
        <strong>Notas:</strong>
        <ul style="margin: 5px 0; padding-left: 20px;">
            <li>Este reporte es confidencial y de uso exclusivo del estudiante</li>
            <li>Las calificaciones están sujetas a cambios según lo determinen los docentes</li>
            <li>Para consultas, contactar con la coordinación académica</li>
        </ul>
    </div>

    <!-- PIE DE PÁGINA -->
    <div style="text-align: center; margin-top: 30px; padding-top: 20px; border-top: 1px solid #bdc3c7;">
        <p style="font-size: 11px; color: #95a5a6; margin: 0;">
            Generado automáticamente por el Sistema LMS - {{ now()->format('d/m/Y H:i:s') }}
        </p>
    </div>

</div>

{{-- 
    INSTRUCCIONES DE USO:
    
    En tu controlador:
    
    $calificaciones = $estudiante->calificaciones()
        ->where('periodo', $periodo)
        ->with('curso')
        ->get();
    
    $html = view('browserless.reporte-calificaciones', [
        'estudiante' => $estudiante,
        'calificaciones' => $calificaciones,
        'periodo' => '2024-I',
        'promedio' => $calificaciones->avg('nota'),
    ])->render();
    
    $pdf = app(BrowserlessService::class)->generatePDF($html);
--}}
