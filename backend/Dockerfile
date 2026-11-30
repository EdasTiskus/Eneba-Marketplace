# Production image for Render. Same PHP version as local dev (Herd PHP 8.5).
FROM php:8.5-apache

# System libraries + PHP extensions Laravel needs:
#   pdo_pgsql -> talk to Postgres (Neon)
#   zip/unzip -> Composer downloads packages as zip files
RUN apt-get update \
    && apt-get install -y --no-install-recommends libpq-dev libzip-dev unzip \
    && docker-php-ext-install pdo_pgsql zip \
    && rm -rf /var/lib/apt/lists/*

# Apache: enable URL rewriting (Laravel routes everything through public/index.php)
# and serve from public/ so files like .env are never reachable from the web.
RUN a2enmod rewrite
COPY docker/apache-vhost.conf /etc/apache2/sites-available/000-default.conf

# Copy the Composer binary from the official Composer image.
COPY --from=composer:2 /usr/bin/composer /usr/bin/composer

WORKDIR /var/www/html

# Install dependencies first, in their own layer: Docker caches this step,
# so rebuilds are fast when only our code changed (not composer.json/lock).
COPY composer.json composer.lock ./
RUN composer install --no-dev --no-scripts --no-autoloader --prefer-dist --no-interaction

# Now copy the application code and build the optimized class autoloader.
COPY . .
RUN composer dump-autoload --optimize --no-dev \
    && chown -R www-data:www-data storage bootstrap/cache

COPY docker/entrypoint.sh /usr/local/bin/entrypoint.sh
RUN chmod +x /usr/local/bin/entrypoint.sh

ENTRYPOINT ["/usr/local/bin/entrypoint.sh"]
