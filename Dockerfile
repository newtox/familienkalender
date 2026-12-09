FROM composer:2 AS vendor
WORKDIR /app
COPY composer.json composer.lock* ./
RUN composer install --no-dev --no-scripts --no-autoloader --prefer-dist --no-interaction --ignore-platform-req=ext-*
COPY . .
RUN composer dump-autoload --optimize --no-dev --classmap-authoritative --no-scripts

FROM node:24-alpine AS assets
WORKDIR /app
COPY package.json package-lock.json ./
RUN npm ci --ignore-scripts
COPY vite.config.js ./
COPY resources ./resources
COPY --from=vendor /app/vendor/livewire ./vendor/livewire
RUN npm run build

FROM serversideup/php:8.5-fpm-nginx
USER root
RUN install-php-extensions gmp
USER www-data
ENV AUTORUN_ENABLED=true \
    PHP_OPCACHE_ENABLE=1 \
    PHP_UPLOAD_MAX_FILE_SIZE=8M \
    PHP_POST_MAX_SIZE=8M \
    NGINX_CLIENT_MAX_BODY_SIZE=8M \
    PHP_DATE_TIMEZONE=Europe/Berlin \
    LOG_CHANNEL=stderr \
    APP_ENV=production \
    APP_DEBUG=false \
    DB_CONNECTION=sqlite \
    DB_DATABASE=/var/www/html/storage/database/database.sqlite \
    APP_LOCALE=de \
    APP_FALLBACK_LOCALE=en \
    APP_TIMEZONE=Europe/Berlin \
    SESSION_LIFETIME=43200
COPY --chown=www-data:www-data --from=vendor /app /var/www/html
COPY --chown=www-data:www-data --from=assets /app/public/build /var/www/html/public/build
COPY --chown=www-data:www-data docker/entrypoint.d/ /etc/entrypoint.d/
RUN rm -rf .env tests node_modules docker
