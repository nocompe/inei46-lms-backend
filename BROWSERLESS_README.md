# Integración de Browserless.io en LMS

Esta documentación describe cómo usar Browserless.io en tu proyecto LMS para generar PDFs y screenshots.

## 📋 Configuración

### 1. Variables de Entorno

Las siguientes variables deben estar configuradas en tu archivo `.env`:

```env
BROWSERLESS_API_KEY=2UiwsOgPkZc1KWAd57e34c35a996460165d0f25008d2d6339
BROWSERLESS_BASE_URL=https://api.browserless.io
BROWSERLESS_TIMEOUT=30
```

**Nota:** Estas variables ya están configuradas en `.env.example`.

### 2. Archivos Creados

- **`config/browserless.php`** - Configuración centralizada de Browserless
- **`app/Services/BrowserlessService.php`** - Servicio para manejar peticiones a Browserless
- **`app/Http/Controllers/BrowserlessController.php`** - Controller con endpoints públicos
- **`routes/api.php`** - Rutas para los endpoints de Browserless

## 🚀 Uso

### Endpoints Disponibles

Todos los endpoints están bajo el prefijo `/api/browserless/`

#### 1. Generar PDF desde HTML

**POST** `/api/browserless/pdf`

```json
{
  "html": "<h1>Mi Documento</h1><p>Contenido aquí</p>",
  "format": "A4",
  "printBackground": true,
  "margin": {
    "top": "0.5in",
    "right": "0.5in",
    "bottom": "0.5in",
    "left": "0.5in"
  }
}
```

**Respuesta:** Archivo PDF descargable

#### 2. Generar PDF desde URL

**POST** `/api/browserless/pdf-url`

```json
{
  "url": "https://example.com/documento",
  "format": "A4",
  "printBackground": true
}
```

**Respuesta:** Archivo PDF descargable

#### 3. Tomar Screenshot desde HTML

**POST** `/api/browserless/screenshot`

```json
{
  "html": "<h1>Mi Página</h1>",
  "type": "png",
  "fullPage": true,
  "quality": 90,
  "width": 1920,
  "height": 1080
}
```

**Respuesta:** Imagen descargable (PNG, JPEG, WEBP)

#### 4. Tomar Screenshot desde URL

**POST** `/api/browserless/screenshot-url`

```json
{
  "url": "https://example.com",
  "type": "png",
  "fullPage": true,
  "quality": 90
}
```

**Respuesta:** Imagen descargable

#### 5. Obtener Estadísticas de Uso

**GET** `/api/browserless/usage-stats`

**Respuesta:**
```json
{
  "queued": 0,
  "running": 0,
  "successful": 100,
  "failed": 5,
  "timeout": 0,
  "memory": "512MB"
}
```

#### 6. Probar Conexión

**GET** `/api/browserless/test-connection`

**Respuesta:**
```json
{
  "status": "success",
  "message": "Browserless API connection is valid"
}
```

## 💻 Uso en Controladores

### Inyectar el Servicio

```php
<?php

namespace App\Http\Controllers;

use App\Services\BrowserlessService;

class MiController extends Controller
{
    protected $browserless;

    public function __construct(BrowserlessService $browserless)
    {
        $this->browserless = $browserless;
    }

    public function generarReporte()
    {
        $html = view('reportes.template')->render();
        
        $pdf = $this->browserless->generatePDF($html, [
            'format' => 'A4',
            'printBackground' => true,
        ]);

        if ($pdf === false) {
            return response()->json(['error' => 'Error generando PDF'], 500);
        }

        return response($pdf, 200)
            ->header('Content-Type', 'application/pdf')
            ->header('Content-Disposition', 'attachment; filename="reporte.pdf"');
    }
}
```

## 📝 Casos de Uso Comunes

### 1. Generar Certificados en PDF

```php
$html = view('certificados.template', [
    'estudiante' => $estudiante,
    'curso' => $curso,
    'fecha' => now(),
])->render();

$pdf = $this->browserless->generatePDF($html);

// Guardar o descargar
```

### 2. Generar Reportes de Calificaciones

```php
$html = view('reportes.calificaciones', [
    'estudiante' => $estudiante,
    'calificaciones' => $calificaciones,
])->render();

$pdf = $this->browserless->generatePDF($html, [
    'format' => 'A3',
    'printBackground' => true,
]);
```

### 3. Capturar Screenshots de Contenido

```php
$screenshot = $this->browserless->takeScreenshot($html, [
    'type' => 'png',
    'fullPage' => true,
    'quality' => 95,
]);

// Guardar imagen
Storage::disk('public')->put('screenshots/preview.png', $screenshot);
```

### 4. Generar Vista Previa de URLs

```php
$screenshot = $this->browserless->takeScreenshotFromUrl(
    'https://mi-contenido.com',
    ['type' => 'webp']
);
```

## ⚙️ Opciones de Configuración

### Formato de Papel (PDF)

- `A0`, `A1`, `A2`, `A3`, `A4`, `A5`, `A6`
- `Letter`, `Legal`, `Tabloid`, `Ledger`

### Márgenes (PDF)

```php
'margin' => [
    'top' => '0.5in',      // en pulgadas (in), cm, mm, px
    'right' => '0.5in',
    'bottom' => '0.5in',
    'left' => '0.5in'
]
```

### Tipos de Imagen (Screenshot)

- `png` - PNG (por defecto)
- `jpeg` - JPEG
- `webp` - WebP

## 🔍 Monitoreo y Logs

Todos los errores se registran en los logs de Laravel. Revisa:

```bash
tail -f storage/logs/laravel.log
```

### Ejemplo de Log de Error

```
[2024-06-17 10:30:15] local.ERROR: Browserless PDF Error {"status":401,"body":"Unauthorized"}
```

## 🛡️ Seguridad

- La API key está protegida por variables de entorno
- No se expone en el cliente
- Todas las peticiones van por HTTPS
- Se recomienda limitar el acceso a los endpoints de Browserless a usuarios autenticados

### Agregar Middleware de Autenticación

```php
Route::prefix('/browserless')->middleware('auth:api')->group(function () {
    Route::post('/pdf', [BrowserlessController::class, 'generatePDF']);
    // ... más rutas
});
```

## 📊 Límites y Cuotas

Consulta tu plan en [browserless.io](https://browserless.io/account):

- **Free**: 1,000 peticiones/mes
- **Pro**: Peticiones ilimitadas
- **Enterprise**: Soporte dedicado

Monitorea tu uso con el endpoint `/api/browserless/usage-stats`

## 🐛 Troubleshooting

### Error: "API key not provided"

```
Asegúrate de que BROWSERLESS_API_KEY esté configurada en .env
```

### Error: "Timeout"

```
Incrementa BROWSERLESS_TIMEOUT si las páginas son complejas
BROWSERLESS_TIMEOUT=60
```

### Error: "Failed to generate PDF"

```
- Verifica que el HTML sea válido
- Revisa los logs: tail -f storage/logs/laravel.log
- Prueba la conexión: GET /api/browserless/test-connection
```

## 📚 Documentación Oficial

- [Browserless.io Docs](https://www.browserless.io/docs)
- [API Reference](https://www.browserless.io/docs/api)

## 📦 Próximas Mejoras

- [ ] Queue jobs para procesamiento asíncrono
- [ ] Cachear PDFs/screenshots
- [ ] Soporte para múltiples idiomas en certificados
- [ ] Integración con webhooks

---

¿Preguntas? Revisa los logs o contacta al equipo de soporte.
