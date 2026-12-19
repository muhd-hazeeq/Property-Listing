# The whole app in one container: website and queue worker.
# Built in three steps, so the result holds no Composer, Node or node_modules.

# 1. PHP packages
FROM composer:2 AS packages
WORKDIR /app
# Copied before the code: Docker reuses this step until these files change.
COPY composer.json composer.lock ./
# This image lacks gd and exif; the last step has them and checks.
RUN composer install --no-dev --no-scripts --no-autoloader --prefer-dist \
    --no-interaction --no-progress --ignore-platform-req=ext-gd --ignore-platform-req=ext-exif

# 2. CSS and JavaScript
FROM node:22-slim AS assets
WORKDIR /app
COPY package.json package-lock.json ./
RUN npm ci
COPY . .
# Ziggy's JavaScript and Laravel's pagination views come from here.
COPY --from=packages /app/vendor ./vendor
ENV VITE_APP_NAME=ProperLy
RUN npm run build

# 3. What runs on the server
FROM php:8.4-apache
SHELL ["/bin/bash", "-o", "pipefail", "-c"]

COPY --from=mlocati/php-extension-installer:2 /usr/bin/install-php-extensions /usr/local/bin/
# pcntl lets the queue worker stop jobs that take too long.
RUN install-php-extensions exif gd opcache pcntl pdo_pgsql

COPY docker/php.ini "$PHP_INI_DIR/conf.d/properly.ini"
COPY docker/apache.conf /etc/apache2/sites-available/000-default.conf
RUN mv "$PHP_INI_DIR/php.ini-production" "$PHP_INI_DIR/php.ini" \
    && a2enmod headers rewrite \
    && echo 'Listen ${PORT}' > /etc/apache2/ports.conf

WORKDIR /var/www/html
COPY --chown=www-data:www-data . .
COPY --from=packages --chown=www-data:www-data /app/vendor ./vendor
COPY --from=assets --chown=www-data:www-data /app/public/build ./public/build
COPY --from=composer:2 /usr/bin/composer /usr/local/bin/composer

# Not root, so a break-in could do less. (Apache then needs a port over 1024.)
RUN mkdir -p bootstrap/cache storage/app/public storage/logs storage/framework/{cache/data,sessions,views} \
    && chown -R www-data:www-data bootstrap/cache storage public \
    && chown www-data:www-data /var/www/html
USER www-data
# These caches don't depend on settings. The settings are only known when the
# container starts, see docker/start.sh.
ENV COMPOSER_HOME=/tmp/composer
RUN composer check-platform-reqs --no-dev \
    && composer dump-autoload --no-dev --optimize \
    && php artisan storage:link \
    && php artisan route:cache \
    && php artisan event:cache \
    && php artisan view:cache

# Render's default port. Hosts can set another.
ENV PORT=10000
EXPOSE 10000
CMD ["bash", "docker/start.sh"]
