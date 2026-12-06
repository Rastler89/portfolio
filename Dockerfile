# syntax=docker/dockerfile:1

############################################
# 1) Assets: Vite (cliente) + bundle SSR de Inertia
############################################
FROM node:24-alpine AS assets
WORKDIR /app

COPY package.json package-lock.json ./
RUN npm ci --no-audit --no-fund

COPY vite.config.ts tsconfig.json ./
COPY resources ./resources
COPY public ./public
RUN npm run build

############################################
# 2) Servidor SSR de Inertia (Node, puerto 13714)
#    El bundle lleva sus dependencias dentro (ssr.noExternal), así que no
#    necesita node_modules.
############################################
FROM node:24-alpine AS ssr
ENV NODE_ENV=production
WORKDIR /app

COPY --from=assets --chown=node:node /app/bootstrap/ssr ./bootstrap/ssr
RUN echo '{"type":"module"}' > bootstrap/ssr/package.json

USER node
EXPOSE 13714
HEALTHCHECK --interval=10s --timeout=3s --start-period=10s --retries=3 \
    CMD wget -qO- http://127.0.0.1:13714/health || exit 1
CMD ["node", "bootstrap/ssr/ssr.js"]

############################################
# 3) Imagen base PHP 8.4 + nginx (serversideup/php v5)
############################################
FROM serversideup/php:8.4-fpm-nginx-v5.2.4 AS base

USER root
# intl: validación de email/locale · bcmath: cálculos de importes sin float
RUN install-php-extensions intl bcmath
USER www-data

WORKDIR /var/www/html

############################################
# 4) Producción: web pública + panel (lo que construye Dokploy)
############################################
FROM base AS production

ENV PHP_OPCACHE_ENABLE=1 \
    HEALTHCHECK_PATH=/up

# Dependencias primero para aprovechar la caché de capas
COPY --chown=www-data:www-data composer.json composer.lock ./
RUN composer install --no-dev --no-interaction --no-progress --prefer-dist \
    --no-scripts --no-autoloader

COPY --chown=www-data:www-data . .
COPY --from=assets --chown=www-data:www-data /app/public/build ./public/build
COPY --from=assets --chown=www-data:www-data /app/bootstrap/ssr ./bootstrap/ssr

RUN composer dump-autoload --no-dev --optimize --classmap-authoritative \
    && php artisan package:discover --ansi \
    && rm -rf storage/logs/*.log bootstrap/cache/*.php
