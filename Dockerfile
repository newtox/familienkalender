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

FROM php:8.5-apache
RUN apt-get update \
    && apt-get install -y --no-install-recommends libgmp-dev \
    && docker-php-ext-install gmp \
    && (php -m | grep -qi '^Zend OPcache$' || docker-php-ext-install opcache) \
    && apt-get purge -y --auto-remove libgmp-dev \
    && apt-get install -y --no-install-recommends libgmp10 \
    && rm -rf /var/lib/apt/lists/* \
    && a2enmod rewrite headers \
    && sed -ri 's!/var/www/html!/var/www/html/public!g' /etc/apache2/sites-available/000-default.conf /etc/apache2/apache2.conf \
    && echo 'ServerName localhost' > /etc/apache2/conf-enabled/servername.conf
COPY docker/php.ini /usr/local/etc/php/conf.d/familienkalender.ini
WORKDIR /var/www/html
COPY --from=vendor /app /var/www/html
COPY --from=assets /app/public/build /var/www/html/public/build
RUN rm -rf .env tests node_modules \
    && chown -R www-data:www-data storage bootstrap/cache
COPY docker/entrypoint.sh /usr/local/bin/entrypoint
RUN chmod +x /usr/local/bin/entrypoint
ENV APP_ENV=production APP_DEBUG=false LOG_CHANNEL=stderr DB_CONNECTION=sqlite DB_DATABASE=/var/www/html/storage/database/database.sqlite APP_LOCALE=de APP_FALLBACK_LOCALE=en APP_TIMEZONE=Europe/Berlin SESSION_LIFETIME=43200
VOLUME /var/www/html/storage
EXPOSE 80
ENTRYPOINT ["entrypoint"]
CMD ["apache2-foreground"]
