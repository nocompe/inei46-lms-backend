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
        .title { text-align: center; margin: 28px 0 4px; font-size: 17px; font-weight: 700; text-transform: uppercase; letter-spacing: 1px; }
        .periodo { text-align: center; color: #666; font-size: 12px; margin-bottom: 18px; }
        .meta { display: flex; gap: 24px; margin-bottom: 14px; font-size: 12px; }
        .meta b { color: #C8102E; }
        table { width: 100%; border-collapse: collapse; margin-top: 4px; }
        th, td { border: 1px solid #ddd; padding: 8px 10px; text-align: left; font-size: 12px; }
        th { background: #C8102E; color: #fff; font-weight: 700; }
        td.c { text-align: center; }
        .badge { display: inline-block; padding: 1px 9px; border-radius: 9px; font-size: 11px; font-weight: 700; }
        .act { background: #DCFCE7; color: #15803D; }
        .ina { background: #F3F4F6; color: #6B7280; }
        .totales { margin-top: 18px; display: flex; gap: 14px; }
        .tbox { border: 1px solid #ddd; border-radius: 8px; padding: 10px 16px; text-align: center; }
        .tbox .lbl { font-size: 11px; color: #666; }
        .tbox .val { font-size: 22px; font-weight: 800; color: #1A1A1A; }
        .footer { margin-top: 44px; display: flex; justify-content: space-between; align-items: flex-end; }
        .firma { text-align: center; width: 220px; }
        .firma .line { border-top: 1px solid #333; margin-bottom: 6px; }
        .firma .role { font-size: 11px; color: #666; }
        .emitido { font-size: 10px; color: #999; }
        .vacio { text-align: center; color: #999; padding: 16px; }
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

    <div class="title">Nómina de Estudiantes Matriculados</div>
    <div class="periodo">Reporte consolidado por grado y sección</div>

    <div class="meta">
        <div>Grado y sección: <b>{{ $grado }} - {{ $seccion }}</b></div>
        <div>Total de estudiantes: <b>{{ $total }}</b></div>
    </div>

    <table>
        <thead>
            <tr>
                <th style="width:40px">N.°</th>
                <th style="width:90px">DNI</th>
                <th>Apellidos y Nombres</th>
                <th style="width:80px" class="c">Cursos</th>
                <th style="width:90px" class="c">Matrícula</th>
                <th style="width:90px" class="c">Estado</th>
            </tr>
        </thead>
        <tbody>
            @forelse ($estudiantes as $i => $e)
                <tr>
                    <td class="c">{{ $i + 1 }}</td>
                    <td>{{ $e['dni'] }}</td>
                    <td>{{ $e['nombre'] }}</td>
                    <td class="c">{{ $e['cursos'] }}</td>
                    <td class="c">{{ $e['fecha'] }}</td>
                    <td class="c">
                        <span class="badge {{ $e['activa'] ? 'act' : 'ina' }}">{{ $e['activa'] ? 'Activa' : 'Inactiva' }}</span>
                    </td>
                </tr>
            @empty
                <tr><td colspan="6" class="vacio">No hay estudiantes matriculados en {{ $grado }}-{{ $seccion }}.</td></tr>
            @endforelse
        </tbody>
    </table>

    <div class="totales">
        <div class="tbox"><div class="lbl">TOTAL</div><div class="val">{{ $total }}</div></div>
        <div class="tbox"><div class="lbl">ACTIVAS</div><div class="val" style="color:#15803D">{{ $activos }}</div></div>
        <div class="tbox"><div class="lbl">INACTIVAS</div><div class="val" style="color:#6B7280">{{ $inactivos }}</div></div>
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
