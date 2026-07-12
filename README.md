# INEI 46 LMS — Backend (Laravel API)

Backend del Sistema de Gestión Educativa Integral del **Colegio INEI 46** (Vitarte, Lima). Proyecto integrador — UTP, Escuela Profesional de Ingeniería de Sistemas, Sección 32470. Docente asesor: Dr. David Huber Lazo Neira.

> Frontend correspondiente: **[inei46-lms-frontend](https://github.com/<usuario>/inei46-lms-frontend)** (React + TypeScript + Vite).

## Stack

- PHP 8.2
- Laravel 11
- MySQL / MariaDB 10.4 (XAMPP)
- API REST con JSON, CORS habilitado para el frontend Vite (`http://localhost:5173`)

## Equipo

| Rol | Integrante |
|---|---|
| Project Manager | Gonzáles del Valle Vargas, Marco |
| Architecture DB | Huincho Villanueva, Fabrizio |
| Web Master | Venegas Pacheco, Dorcas Medalit |
| Programming · Backend | Gordillo Vallejos, Bernny |
| Programming · Frontend | Huillca Loco, Andre |
| Programming · QA | Quispe Barja, Davis |

## Requisitos previos

- PHP ≥ 8.2 con extensiones `pdo_mysql`, `mbstring`, `openssl`, `xml`, `curl`, `fileinfo`
- Composer 2.x
- MySQL/MariaDB en ejecución (puerto 3306). En Windows recomendado vía **XAMPP** o **Laragon**.

## Setup desde cero

```bash
# 1. Clonar
git clone https://github.com/<usuario>/inei46-lms-backend.git
cd inei46-lms-backend

# 2. Dependencias
composer install

# 3. Variables de entorno
cp .env.example .env
php artisan key:generate

# 4. Crear la BD en MySQL (vía phpMyAdmin o CLI)
#    CREATE DATABASE inei46_lms CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;

# 5. Ajustar .env con tus credenciales locales
#    DB_DATABASE=inei46_lms
#    DB_USERNAME=root
#    DB_PASSWORD=

# 6. Ejecutar migraciones + seeders
php artisan migrate --seed

# 7. Levantar el servidor
php artisan serve
# → http://localhost:8000
```

## Comandos útiles

```bash
php artisan migrate:fresh --seed   # rehacer BD desde cero
php artisan route:list             # listar endpoints
php artisan tinker                 # REPL para probar modelos
php artisan db:seed                # re-ejecutar seeders
```

## Estructura

```
lms-backend/
├── app/
│   ├── Http/Controllers/      ← controladores API
│   └── Models/                ← modelos Eloquent
├── database/
│   ├── migrations/            ← esquema de BD
│   └── seeders/               ← datos de prueba
├── routes/
│   ├── api.php                ← rutas API REST
│   └── web.php
└── config/
```

## Generación de PDF (Browserless.io)

Los PDF se generan con **Browserless.io** (Chrome headless en la nube). El frontend **nunca** llama a Browserless directamente: pide el PDF a nuestra API y la API key queda oculta en el backend.

```
Front (botón) ──► GET /api/matriculas/{id}/constancia ──► BrowserlessService ──► Browserless ──► PDF
```

Variables en `.env`:

```
BROWSERLESS_API_KEY=...                        # token de la cuenta browserless.io
BROWSERLESS_BASE_URL=https://chrome.browserless.io
BROWSERLESS_TIMEOUT=30
```

- Servicio: [`app/Services/BrowserlessService.php`](app/Services/BrowserlessService.php) — `generatePDF($html, $options)`, screenshots, stats.
  > Las opciones (`format`, `margin`, `printBackground`) van **anidadas bajo `options`** en el payload; al nivel raíz la API responde `400 must NOT have additional properties`.
- Plantillas Blade del PDF: [`resources/views/pdf/`](resources/views/pdf/) (p. ej. `constancia-matricula.blade.php`).
- Reportes/salidas de datos implementados (Capítulo VI del informe):
  - **Reporte 01 — Constancia de matrícula** → `GET /api/matriculas/{id}/constancia`. Front: botón "PDF" en página **Matrícula**.
  - **Reporte 02 — Boleta de notas** → `GET /api/estudiantes/{id}/boleta`. Front: panel "Generar reportes PDF" en **Reportes**.
  - **Reporte 03 — Nómina de matriculados por grado** → `GET /api/reportes/matriculados?grado=&seccion=`. Front: panel "Generar reportes PDF" en **Reportes**.
  - **Exportar listados filtrados** (botón "PDF" junto a "Aplicar filtro" en **Reportes**): Observaciones `GET /api/observaciones/pdf`, Citaciones `GET /api/citaciones/pdf`, Pagos `GET /api/pagos/pdf` — respetan los mismos filtros que la tabla. Front: `api.exportarListadoPdf(recurso, filtros)`.
- Métodos de descarga en el frontend: `api.descargarConstancia(id)`, `api.descargarBoleta(id)`, `api.descargarReporteMatriculados(grado, seccion)` ([src/lib/api.ts](../proyecto-integrador/src/lib/api.ts)).

## Seguridad (RNF02)

### Autenticación y autorización (Laravel Sanctum)
- `POST /api/login` valida credenciales y emite un **token Bearer** (`{ user, token }`). Un token vigente por sesión (el login renueva y revoca el anterior). `POST /api/logout` lo revoca.
- **91 rutas protegidas** con `auth:sanctum`; solo son públicas `login`, `register` y el webhook de pagos (con rate-limit `throttle`).
- **Control por rol** con middleware propio [`EnsureRole`](app/Http/Middleware/EnsureRole.php) (`role:admin`, `role:docente,admin`, etc.): usuarios/cursos/matrículas/reportes → admin; contenidos/tareas/calificaciones/asistencia → docente+admin; entregas/rendir evaluación → estudiante; hijos/solicitudes/pagos → padre.
- **Anti-IDOR**: la identidad sale del token, no de parámetros. `?user_id=` ajeno → 403 salvo admin. Un padre solo ve datos de **sus hijos vinculados**; un estudiante solo los suyos (trait [`VerificaAcceso`](app/Http/Controllers/Concerns/VerificaAcceso.php)).
- **RF03 garantizado a nivel API**: contenido de curso, tareas, entregas y evaluaciones verifican matrícula del estudiante (403 si no está matriculado).

### Otras medidas
- **Webhook de pagos firmado**: `iniciar-transaccion` devuelve una `firma` HMAC-SHA256 (secreto = `APP_KEY`); el webhook la exige y valida con `hash_equals` → sin firma válida no se puede marcar un pago como aprobado.
- **Uploads con lista blanca** (`mimes:`) en contenidos, entregas y documentos de matrícula — no se pueden subir ejecutables al disco público.
- Passwords **hasheados** (bcrypt vía cast `hashed`); la contraseña temporal del estudiante ya **no viaja en notificaciones**.
- Rate-limit en `login` (10/min) y `register` (5/min).
- **NUNCA** comitear `.env` (contiene credenciales). Ya está en `.gitignore`.
- Para producción: poner `APP_DEBUG=false`, restringir `allowed_origins` en `config/cors.php` y regenerar `APP_KEY`.

## Datos de prueba

`php artisan migrate:fresh --seed` reconstruye todo. El seeder [`Poblar50Seeder`](database/seeders/Poblar50Seeder.php) (idempotente, incluido en `DatabaseSeeder`) puebla **≥50 registros por tabla** de datos (users 190, matrículas 561, cursos 114, etc.). Credenciales demo: `admin@inei46.edu.pe/admin1234`, docentes `docente1234`, estudiantes `estud1234`, padres `padre1234`.
