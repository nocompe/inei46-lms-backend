<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body { font-family: 'Helvetica Neue', Arial, sans-serif; color: #1A1A1A; padding: 48px 56px; font-size: 13px; }
        .header { display: flex; align-items: center; justify-content: space-between; border-bottom: 3px solid #C8102E; padding-bottom: 16px; }
        .header .brand { font-size: 22px; font-weight: 800; color: #C8102E; }
        .header .sub { font-size: 11px; color: #666; }
        .title { text-align: center; margin: 36px 0 8px; font-size: 18px; font-weight: 700; text-transform: uppercase; letter-spacing: 1px; }
        .periodo { text-align: center; color: #666; font-size: 12px; margin-bottom: 28px; }
        .intro { line-height: 1.7; text-align: justify; margin-bottom: 24px; }
        table { width: 100%; border-collapse: collapse; margin: 8px 0 28px; }
        th, td { border: 1px solid #ddd; padding: 10px 12px; text-align: left; }
        th { background: #F8F8F8; width: 32%; font-weight: 700; color: #444; }
        .badge { display: inline-block; background: #DCFCE7; color: #15803D; padding: 2px 10px; border-radius: 10px; font-weight: 700; font-size: 12px; }
        .footer { margin-top: 56px; display: flex; justify-content: space-between; align-items: flex-end; }
        .firma { text-align: center; width: 220px; }
        .firma .line { border-top: 1px solid #333; margin-bottom: 6px; }
        .firma .role { font-size: 11px; color: #666; }
        .emitido { font-size: 10px; color: #999; }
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

    <div class="title">Constancia de Matrícula</div>
    <div class="periodo">Documento oficial de registro académico</div>

    <p class="intro">
        Por medio del presente documento se deja constancia que el(la) estudiante
        <strong>{{ $nombre }}</strong>, identificado(a) con DNI <strong>{{ $dni }}</strong>,
        se encuentra debidamente matriculado(a) en la institución educativa para el periodo académico vigente,
        según el detalle que se presenta a continuación.
    </p>

    <table>
        <tr><th>Estudiante</th><td>{{ $nombre }}</td></tr>
        <tr><th>DNI</th><td>{{ $dni }}</td></tr>
        <tr><th>Grado y sección</th><td>{{ $grado }} - {{ $seccion }}</td></tr>
        <tr><th>Curso matriculado</th><td>{{ $curso }}</td></tr>
        <tr><th>Fecha de matrícula</th><td>{{ $fecha }}</td></tr>
        <tr><th>Estado</th><td><span class="badge">{{ $estado }}</span></td></tr>
    </table>

    <p class="intro">
        Se expide la presente constancia a solicitud del interesado para los fines que estime convenientes.
    </p>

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
