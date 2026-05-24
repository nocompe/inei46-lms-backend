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

## Seguridad

- **NUNCA** comitear `.env` (contiene credenciales). Ya está en `.gitignore`.
- Cada integrante usa su propio `.env` copiado de `.env.example`.
- Cambiar `APP_KEY` en cada entorno con `php artisan key:generate`.
