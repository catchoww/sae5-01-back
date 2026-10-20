FROM php:8.4-apache

# acl: gives Apache (www-data) write access to var/ whoever owns the bind-mounted files.
# libpq-dev, libicu-dev, libzip-dev: build dependencies of pdo_pgsql, intl and zip.
RUN apt-get update \
    && apt-get install -y --no-install-recommends acl git unzip libpq-dev libicu-dev libzip-dev \
    && docker-php-ext-install -j"$(nproc)" pdo_pgsql intl zip opcache \
    && rm -rf /var/lib/apt/lists/*

COPY --from=composer:2 /usr/bin/composer /usr/bin/composer

# The mounted sources belong to the host user: without this, Git (Composer, GrumPHP) refuses the repository.
RUN git config --system --add safe.directory /var/www/html

# Serve public/ instead of the project root.
ENV APACHE_DOCUMENT_ROOT=/var/www/html/public
RUN sed -ri 's!/var/www/html!${APACHE_DOCUMENT_ROOT}!g' /etc/apache2/sites-available/*.conf
COPY docker/php/symfony.conf /etc/apache2/conf-enabled/symfony.conf

COPY --chmod=755 docker/php/docker-entrypoint.sh /usr/local/bin/docker-entrypoint
ENTRYPOINT ["docker-entrypoint"]
CMD ["apache2-foreground"]
