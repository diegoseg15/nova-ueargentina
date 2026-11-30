# Nova - Sistema de Gestión Académica y Financiera

Nova es una aplicación web desarrollada con **Laravel 12** y **PHP >=8.2** orientada a la administración académica y financiera de instituciones educativas en Ecuador. Integra de forma nativa la sincronización con plataformas **Moodle** vía API REST.

---

## Características Principales

- **Panel de Control (Dashboard):** Resumen general de indicadores institucionales, accesos rápidos y estadísticas.
- **Gestión de Estudiantes y Matrícula:** Directorio completo y flujos de inscripción de estudiantes con soporte para catálogos geográficos de Ecuador (países, provincias y cantones) y rutas de ingreso personalizadas.
- **Calificaciones desde Moodle:** Consulta y sincronización centralizada de calificaciones mediante la API REST de Moodle.
- **Gestión Financiera y Pagos:** Registro de conceptos de pago, comprobantes, anulación de pagos con trazabilidad y reportes detallados para administradores.
- **Roles y Permisos:** Sistema granular de control de acceso basado en roles y permisos específicos por módulo.
- **Administración de Conexiones Moodle:** Configuración y pruebas de conectividad con servidores Moodle externos.

---

## Stack Tecnológico

- **Backend:** PHP 8.2+, Laravel 12
- **Frontend:** Blade, Tailwind CSS 4, Vite 7, Axios
- **Base de Datos:** MySQL 8
- **Infraestructura / Contenedores:** Docker & Docker Compose, Nginx, PHP-FPM

---

## Requisitos del Sistema

- **PHP** >= 8.2 (si se ejecuta de forma nativa)
- **Composer** (para dependencias de PHP)
- **Node.js & NPM** (para dependencias de frontend y compilación de activos)
- **Docker y Docker Compose** (recomendado para entorno de desarrollo completo con MySQL y Nginx)

---

## Instalación y Ejecución Local

### Opción 1: Con Docker (Recomendado)

El proyecto incluye una configuración completa de Docker Compose con contenedores para la aplicación PHP, servidor Nginx y base de datos MySQL.

1. Clonar el repositorio y copiar el archivo de configuración de entorno:
   ```bash
   cp .env.example .env
   ```
2. Levantar los contenedores con Docker Compose:
   ```bash
   docker compose up -d --build
   ```
3. Instalar dependencias de PHP y Node dentro del contenedor de la aplicación:
   ```bash
   docker compose exec app composer install
   docker compose exec app php artisan key:generate
   docker compose exec app php artisan migrate --force
   docker compose exec app npm install
   docker compose exec app npm run build
   ```
4. La aplicación estará accesible a través de Nginx en el puerto configurado (ej. `http://localhost:18080`).

### Opción 2: Ejecución Nativa

1. Instalar dependencias de PHP y Node:
   ```bash
   composer install
   npm install
   ```
2. Configurar el entorno:
   ```bash
   cp .env.example .env
   php artisan key:generate
   ```
3. Configurar la conexión a la base de datos en el archivo `.env`.
4. Ejecutar migraciones:
   ```bash
   php artisan migrate
   ```
5. Iniciar los servidores de desarrollo (PHP y Vite concurrentes):
   ```bash
   composer run dev
   ```

---

## Comandos Útiles

El proyecto cuenta con scripts definidos en `composer.json`:

- **Instalación completa (Setup):** `composer setup`
- **Desarrollo (Servidor web, cola, logs y Vite):** `composer run dev`
- **Ejecución de pruebas:** `composer run test`

---

## Estructura del Proyecto

```text
nova/
├── app/                  # Lógica de la aplicación (Controllers, Models, Requests)
├── bootstrap/            # Archivos de arranque del framework
├── config/               # Archivos de configuración general
├── database/             # Migraciones, factories y seeders
├── docker/               # Configuraciones para Docker (Nginx, PHP)
├── public/               # Punto de entrada y activos públicos compilados
├── resources/            # Vistas (Blade), estilos (Tailwind CSS) y JS
├── routes/               # Definición de rutas web (web.php)
├── storage/              # Archivos generados, logs y caché
└── tests/                # Pruebas automatizadas (PHPUnit)
```

---

## Licencia

Este proyecto es software privativo / de uso interno para la institución educativa correspondiente. Todos los derechos reservados.

## Actualización DevOps
- Commit 7: Configuración de pipelines y operaciones de DevOps
- Despliegue autorizado al branch laravel-v2
