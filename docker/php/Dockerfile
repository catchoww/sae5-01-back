FROM composer:2.11.3 AS composer

# What development and production share: PHP, its extensions, Apache serving public/.
FROM php:8.4.28-apache-trixie AS base

# acl: gives Apache (www-data) write access to var/ whoever owns the bind-mounted files.
# libpq-dev, libicu-dev, libzip-dev: build dependencies of pdo_pgsql, intl and zip.
RUN apt-get update \
    && apt-get install -y --no-install-recommends acl git unzip libpq-dev libicu-dev libzip-dev \
    && docker-php-ext-install -j"$(nproc)" pdo_pgsql intl zip opcache \
    && rm -rf /var/lib/apt/lists/*

COPY --from=composer /usr/bin/composer /usr/bin/composer

# Serve public/ instead of the project root.
ENV APACHE_DOCUMENT_ROOT=/var/www/html/public
RUN sed -ri 's!/var/www/html!${APACHE_DOCUMENT_ROOT}!g' /etc/apache2/sites-available/*.conf
COPY docker/php/symfony.conf /etc/apache2/conf-enabled/symfony.conf

COPY --chmod=755 docker/php/docker-entrypoint.sh /usr/local/bin/docker-entrypoint
ENTRYPOINT ["docker-entrypoint"]
CMD ["apache2-foreground"]

# Development: compose.override.yaml mounts the sources, and the entrypoint runs Composer.
FROM base AS dev

# The mounted sources belong to the host user: without this, Git (Composer, GrumPHP) refuses the repository.
RUN git config --system --add safe.directory /var/www/html

# Production: the sources, the prod dependencies and the compiled assets are in the image.
FROM base AS prod

ENV APP_ENV=prod \
    APP_DEBUG=0
# php.ini-production leaves the environment out of $_ENV: Symfony would then miss
# APP_ENV, APP_SECRET and the others, and read the .env's dev values instead.
RUN mv "$PHP_INI_DIR/php.ini-production" "$PHP_INI_DIR/php.ini" \
    && echo 'variables_order = "EGPCS"' > "$PHP_INI_DIR/conf.d/zz-symfony.ini"
# The dependencies first: this layer is rebuilt only when composer.lock changes.
COPY composer.json composer.lock symfony.lock ./
RUN composer install --no-dev --no-scripts --no-autoloader --prefer-dist --no-interaction --no-progress

COPY . .
# --no-scripts above: the post-install scripts run Codeception, a dev dependency.
# AssetMapper only serves the back office's files on the fly in dev: in prod, they are compiled.
RUN composer dump-autoload --no-dev --optimize \
    && php bin/console importmap:install \
    && php bin/console assets:install public \
    && php bin/console asset-map:compile \
    && php bin/console cache:warmup
