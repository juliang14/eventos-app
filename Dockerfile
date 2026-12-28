# ---------- 1) Dependencias de PHP (sin las de desarrollo) ----------
FROM composer:2 AS vendor
WORKDIR /app
COPY composer.json composer.lock ./
RUN composer install --no-dev --no-scripts --no-autoloader --prefer-dist \
      --no-interaction --no-progress --ignore-platform-reqs
COPY . .
RUN composer dump-autoload --no-dev --optimize --no-scripts

# ---------- 2) CSS y JS compilados con Vite ----------
FROM node:22-bookworm-slim AS assets
WORKDIR /app
COPY package.json package-lock.json ./
RUN npm ci --no-audit --no-fund
COPY . .
RUN npm run build

# ---------- 3) Imagen final: PHP 8.3 + Apache ----------
FROM php:8.3-apache

# gd y zip: los pide la importación de invitados desde Excel. pdo_mysql: la base.
# pcntl: deja que la cola termine el envío en curso antes de apagarse.
RUN apt-get update && apt-get install -y --no-install-recommends \
      libzip-dev libpng-dev libjpeg62-turbo-dev libfreetype-dev \
    && docker-php-ext-configure gd --with-freetype --with-jpeg \
    && docker-php-ext-install -j"$(nproc)" pdo_mysql zip gd bcmath opcache pcntl \
    && a2enmod rewrite headers \
    && rm -rf /var/lib/apt/lists/*

RUN mv "$PHP_INI_DIR/php.ini-production" "$PHP_INI_DIR/php.ini" \
 && printf 'ServerTokens Prod\nServerSignature Off\n' > /etc/apache2/conf-enabled/seguridad.conf

COPY docker/php.ini "$PHP_INI_DIR/conf.d/app.ini"
COPY docker/vhost.conf /etc/apache2/sites-available/000-default.conf
COPY docker/entrypoint.sh /usr/local/bin/entrypoint.sh

WORKDIR /var/www/app
COPY --from=vendor /app /var/www/app
COPY --from=assets /app/public/build /var/www/app/public/build

# public/storage -> storage/app/public (imágenes de regalos, que viven en un volumen).
# package:discover registra solo los paquetes de producción.
RUN chmod +x /usr/local/bin/entrypoint.sh \
 && rm -f public/hot public/storage \
 && ln -s ../storage/app/public public/storage \
 && mkdir -p bootstrap/cache storage/app/public storage/app/private \
      storage/framework/cache/data storage/framework/sessions storage/framework/views storage/logs \
 && php artisan package:discover --ansi \
 && chown -R www-data:www-data storage bootstrap/cache

EXPOSE 80
ENTRYPOINT ["entrypoint.sh"]
CMD ["apache2-foreground"]
