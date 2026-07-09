<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body { font-family: 'Helvetica Neue', Arial, sans-serif; color: #1A1A1A; padding: 44px 52px; font-size: 13px; }
        .header { display: flex; align-items: center; justify-content: space-between; border-bottom: 3px solid #C8102E; padding-bottom: 14px; }
        .brand { font-size: 21px; font-weight: 800; color: #C8102E; }
        .sub { font-size: 11px; color: #666; }
        .title { text-align: center; margin: 30px 0 6px; font-size: 17px; font-weight: 700; text-transform: uppercase; letter-spacing: 1px; }
        .periodo { text-align: center; color: #666; font-size: 12px; margin-bottom: 22px; }
        .datos { width: 100%; border-collapse: collapse; margin-bottom: 18px; }
        .datos td { padding: 4px 0; font-size: 12px; }
        .datos .lbl { color: #666; width: 130px; }
        table.notas { width: 100%; border-collapse: collapse; margin-top: 4px; }
        table.notas th, table.notas td { border: 1px solid #ddd; padding: 9px 11px; text-align: left; }
        table.notas th { background: #C8102E; color: #fff; font-weight: 700; font-size: 12px; }
        table.notas td.num { text-align: center; }
        .nota { font-weight: 700; }
        .aprob { color: #15803D; }
        .desaprob { color: #C8102E; }
        .resumen { margin-top: 18px; display: flex; justify-content: flex-end; }
        .resumen .box { border: 2px solid #C8102E; border-radius: 8px; padding: 10px 18px; text-align: center; }
        .resumen .box .lbl { font-size: 11px; color: #666; }
        .resumen .box .val { font-size: 24px; font-weight: 800; color: #C8102E; }
        .footer { margin-top: 50px; display: flex; justify-content: space-between; align-items: flex-end; }
        .firma { text-align: center; width: 220px; }
        .firma .line { border-top: 1px solid #333; margin-bottom: 6px; }
        .firma .role { font-size: 11px; color: #666; }
        .emitido { font-size: 10px; color: #999; }
        .vacio { text-align: center; color: #999; padding: 16px; font-size: 12px; }
    </style>
</head>
<body>
    <div class="header">
        <div>
            <div class="brand">LMS UTP</div>
            <div class="sub">Sistema de Gestión de Aprendizaje · INEI 46</div>
        </div>
        <div class="sub">Periodo académico 2026-I</div>
    </div>

    <div class="title">Boleta de Notas</div>
    <div class="periodo">Registro de calificaciones del estudiante</div>

    <table class="datos">
        <tr><td class="lbl">Estudiante:</td><td><strong>{{ $nombre }}</strong></td>
            <td class="lbl">DNI:</td><td>{{ $dni }}</td></tr>
        <tr><td class="lbl">Grado y sección:</td><td>{{ $grado }} - {{ $seccion }}</td>
            <td class="lbl">Promedio general:</td><td><strong>{{ $promedio }}</strong></td></tr>
    </table>

    <table class="notas">
        <thead>
            <tr>
                <th style="width:40px">N.°</th>
                <th>Curso</th>
                <th style="width:90px" class="num">Evaluac.</th>
                <th style="width:90px" class="num">Promedio</th>
                <th style="width:110px" class="num">Condición</th>
            </tr>
        </thead>
        <tbody>
            @forelse ($cursos as $i => $c)
                <tr>
                    <td class="num">{{ $i + 1 }}</td>
                    <td><strong>{{ $c['codigo'] }}</strong> · {{ $c['nombre'] }}</td>
                    <td class="num">{{ $c['evaluaciones'] }}</td>
                    <td class="num nota">{{ $c['promedio'] !== null ? number_format($c['promedio'], 2) : '—' }}</td>
                    <td class="num">
                        @if ($c['promedio'] === null)
                            <span style="color:#999">Sin nota</span>
                        @elseif ($c['promedio'] >= 11)
                            <span class="aprob">Aprobado</span>
                        @else
                            <span class="desaprob">Desaprobado</span>
                        @endif
                    </td>
                </tr>
            @empty
                <tr><td colspan="5" class="vacio">El estudiante no registra evaluaciones calificadas en el periodo.</td></tr>
            @endforelse
        </tbody>
    </table>

    <div class="resumen">
        <div class="box">
            <div class="lbl">PROMEDIO GENERAL</div>
            <div class="val">{{ $promedio }}</div>
        </div>
    </div>

    <div class="footer">
        <div class="emitido">Emitido el {{ $emitido }}<br>Documento generado electrónicamente.</div>
        <div class="firma">
            <div class="line"></div>
            <div><strong>Dirección Académica</strong></div>
            <div class="role">LMS UTP · INEI 46</div>
        </div>
    </div>
</body>
</html>
