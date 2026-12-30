# Stage 1: Compilación local de activos Vite (cero CDNs externos)
FROM node:20-alpine AS frontend
WORKDIR /app/sistema
COPY sistema/package.json sistema/package-lock.json ./
RUN npm ci --no-audit --no-fund
COPY sistema/resources ./resources
COPY sistema/public ./public
COPY sistema/vite.config.js sistema/tailwind.config.js sistema/postcss.config.js ./
RUN npm run build

# Stage 2: Runtime PHP 8.3-FPM + Nginx + MariaDB 10.11 (Debian Bookworm)
FROM php:8.3-fpm-bookworm

RUN apt-get update && apt-get install -y --no-install-recommends \
    nginx \
    gettext-base \
    mariadb-server \
    mariadb-client \
    git \
    unzip \
    libicu-dev \
    libonig-dev \
    libzip-dev \
    && docker-php-ext-install pdo_mysql mbstring intl bcmath zip \
    && echo "expose_php = Off" > /usr/local/etc/php/conf.d/99-security.ini \
    && apt-get clean && rm -rf /var/lib/apt/lists/*

COPY --from=composer:2 /usr/bin/composer /usr/bin/composer

WORKDIR /var/www/html

# Copiar aplicación, documentación autorizada para RAG y scripts de permisos
COPY sistema /var/www/html/sistema
COPY docs /var/www/html/docs
COPY scripts/ajustar_permisos.php /var/www/html/scripts/ajustar_permisos.php
COPY docker /var/www/html/docker
COPY --from=frontend /app/sistema/public/build /var/www/html/sistema/public/build

# Instalar dependencias PHP de producción
WORKDIR /var/www/html/sistema
RUN composer install --no-dev --optimize-autoloader --no-interaction --prefer-dist \
    && mkdir -p storage/framework/cache/data storage/framework/sessions storage/framework/views storage/logs bootstrap/cache /var/www/html/docs/fuentes/rag_admin \
    && chown -R www-data:www-data storage bootstrap/cache /var/www/html/docs/fuentes

# Configurar Nginx y script de arranque (normalizar CRLF -> LF por si se construye desde Windows)
RUN mkdir -p /etc/nginx/templates \
    && cp /var/www/html/docker/nginx.conf.template /etc/nginx/templates/sigelectro.conf.template \
    && sed -i 's/\r$//' /var/www/html/docker/entrypoint.sh \
    && chmod +x /var/www/html/docker/entrypoint.sh

EXPOSE 10000
ENTRYPOINT ["/var/www/html/docker/entrypoint.sh"]
