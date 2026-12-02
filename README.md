# Sistema Web de Gestión de Préstamos de Equipo Tecnológico

Aplicación web local desarrollada con arquitectura MVC sobre **CodeIgniter 4.7.6 (PHP 8.4)**, **Vue.js 3 (Vite, Vue Router, Pinia, Bootstrap 5)** y **MySQL 8.4** (instancia aislada en `runtime/` sobre el puerto `3307`).

## Requisitos verificados
- PHP 8.4 con extensiones `mysqli`, `mbstring`, `intl`, `zip`, `gd`, `curl`, `fileinfo`
- Composer 2.11+
- Node.js 24+ y npm 11+
- MySQL 8.4 aislado incluido en `runtime/mysql-8.4.13.1-winx64` (puerto `3307`, `127.0.0.1`)

## Ejecución local
Iniciar servicios (MySQL 8, Backend CodeIgniter y Frontend Vite):
```bat
iniciar_sistema.bat
```
O mediante Node.js:
```bash
node scripts/control.mjs start
```

Consultar estado:
```bash
node scripts/control.mjs status
```

Detener servicios:
```bat
detener_sistema.bat
```
O mediante Node.js:
```bash
node scripts/control.mjs stop
```

## Direcciones locales
- **Frontend (desarrollo Vite):** http://localhost:5173
- **Backend / Aplicación unificada (CodeIgniter + compilación Vue):** http://localhost:8080
- **Base de datos MySQL 8:** `127.0.0.1:3307` (`prestamos_equipos`)

## Instalación de base de datos (solo sobre una base vacía)
Procedimiento principal (migraciones + seeder):
```bash
cd backend
php -d extension=gd -d extension=fileinfo -d extension=curl spark migrate
php -d extension=gd -d extension=fileinfo -d extension=curl spark db:seed DemoSeeder
```
No ejecutes los scripts SQL manuales (`database/prestamos_equipos.sql` y `database/datos_prueba.sql`) sobre una base ya migrada con `spark`.

## Pruebas automatizadas
- **Backend (PHPUnit):**
  ```bash
  cd backend
  php -d extension=gd -d extension=fileinfo -d extension=curl vendor/bin/phpunit
  ```
- **Frontend (Vitest):**
  ```bash
  cd frontend
  npm.cmd test
  ```
- **End-to-End (Playwright):**
  ```bash
  cd frontend
  npm.cmd run test:e2e
  ```
