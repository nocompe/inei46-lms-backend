#!/bin/bash

# ============================================
# PRUEBAS DE BROWSERLESS.IO EN LMS
# ============================================
# 
# Este archivo contiene ejemplos de cómo probar
# los endpoints de Browserless.io usando cURL
#
# Uso: bash test_browserless.sh
# ============================================

API_URL="http://localhost:8000/api"

echo "🧪 Iniciando pruebas de Browserless.io..."
echo ""

# 1. Probar Conexión
echo "1️⃣  Probando conexión con Browserless..."
echo "━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━"
curl -X GET "$API_URL/browserless/test-connection" \
  -H "Content-Type: application/json" \
  | jq '.'
echo ""
echo ""

# 2. Obtener Estadísticas de Uso
echo "2️⃣  Obteniendo estadísticas de uso..."
echo "━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━"
curl -X GET "$API_URL/browserless/usage-stats" \
  -H "Content-Type: application/json" \
  | jq '.'
echo ""
echo ""

# 3. Generar PDF desde HTML
echo "3️⃣  Generando PDF desde HTML..."
echo "━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━"

HTML_CONTENT='<html>
  <head>
    <style>
      body { font-family: Arial; margin: 20px; }
      h1 { color: #333; }
      .content { line-height: 1.6; }
    </style>
  </head>
  <body>
    <h1>Certificado de Participación</h1>
    <div class="content">
      <p>Se certifica que el estudiante ha completado el curso con éxito.</p>
      <p><strong>Curso:</strong> Programación Avanzada</p>
      <p><strong>Fecha:</strong> 17 de Junio de 2024</p>
    </div>
  </body>
</html>'

curl -X POST "$API_URL/browserless/pdf" \
  -H "Content-Type: application/json" \
  -d "{
    \"html\": \"$HTML_CONTENT\",
    \"format\": \"A4\",
    \"printBackground\": true
  }" \
  -o test_output.pdf

if [ $? -eq 0 ]; then
  echo "✅ PDF generado exitosamente: test_output.pdf"
else
  echo "❌ Error generando PDF"
fi
echo ""
echo ""

# 4. Generar Screenshot desde HTML
echo "4️⃣  Generando screenshot desde HTML..."
echo "━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━"

SCREENSHOT_HTML='<html>
  <body style="background: linear-gradient(135deg, #667eea 0%, #764ba2 100%); color: white; text-align: center; padding: 50px;">
    <h1>LMS - Learning Management System</h1>
    <p>Captura de pantalla generada con Browserless</p>
  </body>
</html>'

curl -X POST "$API_URL/browserless/screenshot" \
  -H "Content-Type: application/json" \
  -d "{
    \"html\": \"$SCREENSHOT_HTML\",
    \"type\": \"png\",
    \"fullPage\": true,
    \"quality\": 90
  }" \
  -o test_screenshot.png

if [ $? -eq 0 ]; then
  echo "✅ Screenshot generado exitosamente: test_screenshot.png"
else
  echo "❌ Error generando screenshot"
fi
echo ""
echo ""

# 5. Generar PDF desde URL
echo "5️⃣  Generando PDF desde URL..."
echo "━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━"
echo "⚠️  Esta prueba requiere una URL válida"
echo "Ejemplo:"
echo "curl -X POST \"$API_URL/browserless/pdf-url\" \\"
echo "  -H \"Content-Type: application/json\" \\"
echo "  -d '{"
echo "    \"url\": \"https://example.com\","
echo "    \"format\": \"A4\""
echo "  }' \\"
echo "  -o url_document.pdf"
echo ""
echo ""

# 6. Generar Screenshot desde URL
echo "6️⃣  Generando screenshot desde URL..."
echo "━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━"
echo "⚠️  Esta prueba requiere una URL válida"
echo "Ejemplo:"
echo "curl -X POST \"$API_URL/browserless/screenshot-url\" \\"
echo "  -H \"Content-Type: application/json\" \\"
echo "  -d '{"
echo "    \"url\": \"https://example.com\","
echo "    \"type\": \"png\""
echo "  }' \\"
echo "  -o url_screenshot.png"
echo ""
echo ""

echo "✅ Pruebas completadas!"
echo "📁 Archivos generados:"
ls -lh test_output.pdf test_screenshot.png 2>/dev/null || echo "   (No se generaron archivos exitosamente)"
