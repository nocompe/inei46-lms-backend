<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body { font-family: 'Helvetica Neue', Arial, sans-serif; color: #1A1A1A; padding: 40px 46px; font-size: 12px; }
        .header { display: flex; align-items: center; justify-content: space-between; border-bottom: 3px solid #C8102E; padding-bottom: 12px; }
        .brand { font-size: 20px; font-weight: 800; color: #C8102E; }
        .sub { font-size: 11px; color: #666; }
        .title { text-align: center; margin: 22px 0 4px; font-size: 16px; font-weight: 700; text-transform: uppercase; letter-spacing: 1px; }
        .meta { display: flex; gap: 20px; margin: 12px 0; font-size: 11px; color: #444; }
        .meta b { color: #C8102E; }
        table { width: 100%; border-collapse: collapse; margin-top: 4px; }
        th, td { border: 1px solid #ddd; padding: 7px 9px; text-align: left; font-size: 11px; vertical-align: top; }
        th { background: #C8102E; color: #fff; font-weight: 700; }
        td.c { text-align: center; }
        .badge { display: inline-block; padding: 1px 8px; border-radius: 8px; font-size: 10px; font-weight: 700; }
        .alta { background: #FEE2E2; color: #C8102E; } .media { background: #FEF3C7; color: #92400E; } .baja { background: #DCFCE7; color: #15803D; }
        .footer { margin-top: 40px; display: flex; justify-content: space-between; align-items: flex-end; }
        .firma { text-align: center; width: 210px; }
        .firma .line { border-top: 1px solid #333; margin-bottom: 6px; }
        .firma .role { font-size: 11px; color: #666; }
        .emitido { font-size: 10px; color: #999; }
        .vacio { text-align: center; color: #999; padding: 16px; }
    </style>
</head>
<body>
    <div class="header">
        <div><div class="brand">LMS UTP</div><div class="sub">Sistema de Gestión de Aprendizaje · INEI 46</div></div>
        <div class="sub">Periodo académico 2026-I</div>
    </div>

    <div class="title">Reporte de Observaciones</div>

    <div class="meta">
        <div>Total de registros: <b>{{ $total }}</b></div>
        @foreach ($filtros as $k => $v)<div>{{ $k }}: <b>{{ ucfirst($v) }}</b></div>@endforeach
    </div>

    <table>
        <thead>
            <tr>
                <th style="width:30px">N.°</th>
                <th>Estudiante</th>
                <th>Docente</th>
                <th style="width:80px">Tipo</th>
                <th style="width:75px" class="c">Prioridad</th>
                <th style="width:70px" class="c">Fecha</th>
            </tr>
        </thead>
        <tbody>
            @forelse ($filas as $i => $f)
                <tr>
                    <td class="c">{{ $i + 1 }}</td>
                    <td>{{ $f['estudiante'] }}</td>
                    <td>{{ $f['docente'] }}</td>
                    <td>{{ $f['tipo'] }}</td>
                    <td class="c"><span class="badge {{ strtolower($f['prioridad']) }}">{{ $f['prioridad'] }}</span></td>
                    <td class="c">{{ $f['fecha'] }}</td>
                </tr>
            @empty
                <tr><td colspan="6" class="vacio">No hay observaciones para los filtros aplicados.</td></tr>
            @endforelse
        </tbody>
    </table>

    <div class="footer">
        <div class="emitido">Emitido el {{ $emitido }}<br>Documento generado electrónicamente.</div>
        <div class="firma"><div class="line"></div><div><strong>Dirección Académica</strong></div><div class="role">LMS UTP · INEI 46</div></div>
    </div>
</body>
</html>
