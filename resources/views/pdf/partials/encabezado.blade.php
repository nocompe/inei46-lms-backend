{{-- Encabezado institucional compartido por todos los PDF.
     El logo se embebe en base64 porque Browserless renderiza en la nube
     y no puede acceder a archivos/URLs locales del servidor. --}}
@php
    $logoPath = public_path('images/logo-colegio.png');
    $logoData = is_file($logoPath) ? 'data:image/png;base64,'.base64_encode(file_get_contents($logoPath)) : null;
@endphp
<div class="header" style="display:flex; align-items:center; justify-content:space-between; border-bottom:3px solid #C8102E; padding-bottom:12px;">
    <div style="display:flex; align-items:center; gap:12px;">
        @if ($logoData)
            <img src="{{ $logoData }}" alt="Logo Colegio INEI 46" style="height:52px; width:auto;">
        @endif
        <div>
            <div style="font-size:20px; font-weight:800; color:#C8102E;">Colegio INEI 46</div>
            <div style="font-size:11px; color:#666;">Sistema de Gestión de Aprendizaje · LMS UTP</div>
        </div>
    </div>
    <div style="font-size:11px; color:#666; text-align:right;">
        Periodo académico 2026-I<br>
        <span style="color:#999;">Vitarte · Lima, Perú</span>
    </div>
</div>
