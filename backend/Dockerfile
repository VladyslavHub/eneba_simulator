# Production image for Render. FrankenPHP is a web server with PHP built in that handles requests in parallel.
FROM dunglas/frankenphp:1-php8.5-alpine

RUN install-php-extensions pdo_pgsql \
    && cp "$PHP_INI_DIR/php.ini-production" "$PHP_INI_DIR/php.ini"

COPY --from=composer:2 /usr/bin/composer /usr/bin/composer

WORKDIR /app

# Packages are installed before the code is copied, so Docker can reuse this step when only code changes.
COPY composer.json composer.lock ./
RUN composer install --no-dev --no-interaction --prefer-dist --no-scripts --no-autoloader

COPY . .
RUN composer dump-autoload --no-dev --optimize

# Each thread can hold one database connection, and Aiven's free plan allows only 20.
ENV FRANKENPHP_CONFIG="num_threads 8"

# Runs on every start, because the environment variables do not exist while the image is built.
# No seeding here: the current seeder would create a test account and fail on the second start.
# SERVER_NAME=":port" makes the server speak plain HTTP, as Render handles HTTPS itself.
CMD php artisan config:cache \
    && php artisan route:cache \
    && php artisan migrate --force \
    && SERVER_NAME=":${PORT:-10000}" exec frankenphp run --config /etc/frankenphp/Caddyfile
