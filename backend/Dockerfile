# Production image for Render. FrankenPHP is a web server with PHP built in that handles requests in parallel.
FROM dunglas/frankenphp:1-php8.5-alpine

# setcap -r: the image's server binary carries a file capability (to open port 80), and Render refuses
# to run such binaries (frankenphp issues #335 and #991). We use a high port, so it is not needed.
# expose_php=Off stops responses from announcing the PHP version.
RUN install-php-extensions pdo_pgsql \
    && cp "$PHP_INI_DIR/php.ini-production" "$PHP_INI_DIR/php.ini" \
    && echo "expose_php=Off" > "$PHP_INI_DIR/conf.d/app.ini" \
    && setcap -r /usr/local/bin/frankenphp

COPY --from=composer:2 /usr/bin/composer /usr/bin/composer

WORKDIR /app

# Packages are installed before the code is copied, so Docker can reuse this step when only code changes.
COPY composer.json composer.lock ./
RUN composer install --no-dev --no-interaction --prefer-dist --no-scripts --no-autoloader

COPY . .
RUN composer dump-autoload --no-dev --optimize

# Run as an ordinary user, which can write only where Laravel and the web server need to.
RUN chown -R www-data:www-data storage bootstrap/cache /data/caddy /config/caddy
USER www-data

# Each thread can hold one database connection, and Aiven's free plan allows only 20.
ENV FRANKENPHP_CONFIG="num_threads 8"

# Runs on every start, because the environment variables do not exist while the image is built.
# db:seed fills an empty database and only adds what a seeded one is still missing.
# SERVER_NAME=":port" makes the server speak plain HTTP, as Render handles HTTPS itself.
CMD php artisan config:cache \
    && php artisan route:cache \
    && php artisan migrate --force \
    && php artisan db:seed --force \
    && SERVER_NAME=":${PORT:-10000}" exec frankenphp run --config /etc/frankenphp/Caddyfile
