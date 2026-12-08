# Rastler

Una sola aplicación Laravel 13 + Inertia (React 19, TypeScript) con dos partes:

- **Web pública** (`/`, `/about-me`, `/services`, `/portfolio`, `/project/{slug}`): la antigua web Next.js, ahora renderizada con Inertia SSR y con el contenido en base de datos.
- **Panel privado** (`/panel`, pendiente): CMS, Impresión 3D, Desarrollo Web y Facturación (Rastler emite las facturas).
- **Portal de clientes** (`/clientes`): los clientes hacen pedidos de impresión 3D y aceptan presupuestos, siguen sus proyectos web y envían solicitudes que se convierten en tareas.

La única API HTTP es la de gestoría: `/api/office/v1`, autenticada con `X-Api-Key`.

## Stack

| Pieza | Elección |
|---|---|
| PHP | 8.4 sobre `serversideup/php:8.4-fpm-nginx` (nginx + PHP-FPM, usuario `www-data`, puerto 8080) |
| Frontend | Inertia 3 + React 19 + Tailwind 4, compilado con Vite |
| SSR | Servicio `ssr` (Node 24) con el bundle de Inertia, puerto 13714 |
| Base de datos | MySQL 8.4 |
| Caché, colas y sesiones | Redis 8 |
| Procesos | `app` (web), `ssr`, `queue` (`queue:work`), `scheduler` (`schedule:work`) |
| Healthcheck | `GET /up`: arranque de Laravel + `select 1` en MySQL + `PING` a Redis |

## Código

```
app/Http/Controllers/Public/   controladores de la web pública (Inertia::render)
app/Http/Resources/Public/     forma de las props (tipos en resources/js/types/public.d.ts)
app/Models/Cms*.php            contenido del CMS (cms_projects, cms_services, ...)
resources/js/pages/Public/     páginas React (Home, About, Services, Portfolio, Project)
resources/js/components/       componentes portados de la web Next.js
database/seeders/ImportDataTsxSeeder.php   contenido original de data.tsx
```

La migración `import_data_tsx_content` carga ese contenido una sola vez en el primer despliegue; después se edita desde el panel.

## Portal de clientes

- Login propio con el guard `client` (tabla `client_users`), separado del panel (`auth:web`). Sin registro: el acceso se da en Panel → Clientes → «Dar acceso», que envía una invitación con enlace firmado para elegir contraseña.
- **Pedidos 3D**: el cliente pide y se crea un pedido en «Presupuesto» con canal «Portal». Desde el pedido en el panel se envía el presupuesto; el cliente lo acepta («Pendiente») o lo rechaza («Cancelado»).
- **Solicitudes** (`client_requests`, SOL-AAAA-0001): Panel → Desarrollo web → Solicitudes. Desde cada una se crean tareas del kanban (`dev_tasks.client_request_id`). La solicitud pasa sola a «En curso» al crear tareas y a «Completada» cuando todas están hechas. Hay una conversación por solicitud.
- El cliente solo ve tareas con «Visible para el cliente», sin horas ni importes.
- Avisos por email (`App\Services\Portal\PortalNotifier`): necesitan `MAIL_*` configurado; la invitación también se muestra en el panel para copiarla.

## Desarrollo en local

Con Herd (sin Docker):

```bash
composer install && npm install
cp .env.example .env    # DB_HOST y REDIS_HOST a 127.0.0.1, APP_ENV=local, APP_DEBUG=true
php artisan key:generate
php artisan migrate
composer run dev
```

Con la misma imagen que producción:

```bash
cp .env.example .env.docker   # rellena APP_KEY, DB_PASSWORD, DB_ROOT_PASSWORD, REDIS_PASSWORD
docker compose --env-file .env.docker -f docker-compose.yml -f compose.local.yml up -d --build
# http://localhost:8080  ·  MySQL en localhost:33060
```

Tests: `php artisan test` · Tipos: `npm run types` · Estilo PHP: `vendor/bin/pint`

## Despliegue en Dokploy

1. **Create Service → Compose** (tipo *Docker Compose*), proveedor GitHub, repo `Rastler89/portfolio`, rama `main`, *Compose Path* `./docker-compose.yml`.
2. **Environment**: pega `.env.example` con valores reales. Obligatorias: `APP_KEY`, `APP_URL`, `DB_PASSWORD`, `DB_ROOT_PASSWORD`, `REDIS_PASSWORD`.
3. **Domains**: el dominio de la web sobre el servicio `app`, puerto `8080`, con HTTPS. Dokploy añade las labels de Traefik y la red `dokploy-network`.
4. **Deploy**. En cada arranque `app` ejecuta `storage:link`, `migrate --force` y `optimize` antes de servir tráfico; si una migración falla, el contenedor no arranca y el error queda en sus logs.
5. **Auto Deploy**: actívalo en la pestaña *General* para redesplegar con cada push a `main`.

Volúmenes persistentes: `mysql-data`, `redis-data` y `storage-app` (subidas, PDFs de facturas, tickets). Configura las copias de seguridad de MySQL en Dokploy.
