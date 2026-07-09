# 📋 BROWSERLESS.IO - REFERENCIA RÁPIDA

## 🚀 Uso Rápido

### En un Controlador

```php
use App\Services\BrowserlessService;

public function descargarPDF(BrowserlessService $browserless)
{
    $html = '<h1>Mi PDF</h1>';
    $pdf = $browserless->generatePDF($html);
    
    return response($pdf, 200)
        ->header('Content-Type', 'application/pdf');
}
```

---

## 📝 Métodos Disponibles

### 1. Generar PDF desde HTML
```php
$pdf = $browserless->generatePDF($html, $options);
```

**Opciones:**
```php
[
    'format' => 'A4', // A0-A6, Letter, Legal, etc.
    'margin' => ['top' => '0.5in', 'right' => '0.5in', ...],
    'printBackground' => true,
    'landscape' => false,
]
```

**Ejemplo:**
```php
$html = '<h1>Certificado</h1>';
$pdf = $browserless->generatePDF($html, [
    'format' => 'A4',
    'printBackground' => true,
]);

return response($pdf)->header('Content-Type', 'application/pdf');
```

---

### 2. Generar PDF desde URL
```php
$pdf = $browserless->generatePDFFromUrl($url, $options);
```

**Ejemplo:**
```php
$pdf = $browserless->generatePDFFromUrl('https://example.com', [
    'format' => 'A4',
]);
```

---

### 3. Tomar Screenshot desde HTML
```php
$image = $browserless->takeScreenshot($html, $options);
```

**Opciones:**
```php
[
    'type' => 'png', // png, jpeg, webp
    'fullPage' => true,
    'quality' => 90,
    'width' => 1920,
    'height' => 1080,
]
```

**Ejemplo:**
```php
$screenshot = $browserless->takeScreenshot($html, [
    'type' => 'png',
    'fullPage' => true,
    'quality' => 95,
]);

Storage::disk('public')->put('preview.png', $screenshot);
```

---

### 4. Screenshot desde URL
```php
$image = $browserless->takeScreenshotFromUrl($url, $options);
```

---

### 5. Obtener Estadísticas
```php
$stats = $browserless->getUsageStats();
// Retorna: ['queued' => 0, 'running' => 0, 'successful' => 100, ...]
```

---

### 6. Validar API Key
```php
$isValid = $browserless->isValid(); // true/false
```

---

## 🌐 API Endpoints (HTTP)

### Generar PDF
```bash
POST /api/browserless/pdf
Content-Type: application/json

{
  "html": "<h1>Hello</h1>",
  "format": "A4"
}
```

### PDF desde URL
```bash
POST /api/browserless/pdf-url
Content-Type: application/json

{
  "url": "https://example.com",
  "format": "A4"
}
```

### Screenshot
```bash
POST /api/browserless/screenshot
Content-Type: application/json

{
  "html": "<h1>Hello</h1>",
  "type": "png",
  "fullPage": true
}
```

### Screenshot URL
```bash
POST /api/browserless/screenshot-url
Content-Type: application/json

{
  "url": "https://example.com",
  "type": "png"
}
```

### Estadísticas
```bash
GET /api/browserless/usage-stats
```

### Prueba de Conexión
```bash
GET /api/browserless/test-connection
```

---

## 💾 Guardar Archivos

### Guardar PDF
```php
$pdf = $browserless->generatePDF($html);

// En storage
Storage::disk('public')->put('documentos/reporte.pdf', $pdf);

// O descargar directamente
return response($pdf, 200)
    ->header('Content-Type', 'application/pdf')
    ->header('Content-Disposition', 'attachment; filename="reporte.pdf"');
```

### Guardar Imagen
```php
$screenshot = $browserless->takeScreenshot($html);

Storage::disk('public')->put('imagenes/preview.png', $screenshot);
```

---

## 🎨 Ejemplos Prácticos

### Certificado
```php
$html = view('certificados.template', [
    'nombre' => 'Juan Pérez',
    'curso' => 'Programación'
])->render();

$pdf = $browserless->generatePDF($html);
```

### Reporte
```php
$html = view('reportes.calificaciones', [
    'datos' => $calificaciones
])->render();

$pdf = $browserless->generatePDF($html, [
    'format' => 'A4',
    'printBackground' => true,
]);
```

### Vista Previa
```php
$screenshot = $browserless->takeScreenshot($html, [
    'type' => 'png',
    'quality' => 90,
]);

Storage::disk('public')->put('preview.png', $screenshot);
```

---

## 🔧 Configuración

### .env
```env
BROWSERLESS_API_KEY=2UiwsOgPkZc1KWAd57e34c35a996460165d0f25008d2d6339
BROWSERLESS_BASE_URL=https://api.browserless.io
BROWSERLESS_TIMEOUT=30
```

### config/browserless.php
```php
config('browserless.api_key')       // Tu API key
config('browserless.base_url')      // URL base
config('browserless.timeout')       // Timeout en segundos
config('browserless.pdf')           // Opciones PDF por defecto
config('browserless.screenshot')    // Opciones screenshot por defecto
```

---

## ⚠️ Errores Comunes

| Error | Solución |
|-------|----------|
| API key not provided | Verifica `.env` |
| Timeout | Aumenta `BROWSERLESS_TIMEOUT` |
| Invalid HTML | Valida HTML en https://validator.w3.org/ |
| Unauthorized (401) | Tu API key está inválida |
| Connection refused | Verifica internet |

---

## 📊 Límites de Uso

- **Free**: 1,000 peticiones/mes
- **Pro**: Ilimitado
- Consulta: `GET /api/browserless/usage-stats`

---

## 💡 Tips

1. **Reutiliza vistas**: Crea templates Blade para PDFs
2. **Cachea resultados**: No regeneres el mismo PDF siempre
3. **Usa colas**: Para PDFs pesados usa `queue`
4. **HTML limpio**: Usa CSS simple y evita JavaScript pesado
5. **Monitorea uso**: Revisa `usage-stats` regularmente

---

## 📚 Más Información

- Docs Completa: [BROWSERLESS_README.md](BROWSERLESS_README.md)
- Ejemplos: [app/Examples/BrowserlessExamples.php](app/Examples/BrowserlessExamples.php)
- Guía Setup: [BROWSERLESS_SETUP.md](BROWSERLESS_SETUP.md)
- Web: https://www.browserless.io/docs

---

## ✅ Verificación Rápida

```bash
# Probar endpoint
curl http://localhost:8000/api/browserless/test-connection

# Ver logs
tail -f storage/logs/laravel.log

# Ver estadísticas
curl http://localhost:8000/api/browserless/usage-stats
```

---

**¡Listo para usar!** 🚀
