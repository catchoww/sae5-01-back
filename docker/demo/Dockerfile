# The online demo on Render: player app, back office and API in one container, with its own
# PostgreSQL. The database is built from the fixtures here; docker/demo/entrypoint.sh copies it
# at start-up and every hour, so visitors always find the dataset described in the README.

FROM node:24-alpine AS front
ARG FRONT_REPO=https://github.com/catchoww/sae5-01-front.git
# Pinned: a cached clone would keep serving an old app. Bump it to ship a new front commit.
ARG FRONT_COMMIT=acedada2381d0b0d383731593532fa9c1e178f80
RUN apk add --no-cache git \
    && git init -q /app \
    && git -C /app fetch -q --depth 1 "$FRONT_REPO" "$FRONT_COMMIT" \
    && git -C /app checkout -q FETCH_HEAD
WORKDIR /app
ENV HUSKY=0 \
    VITE_API_URL=/api \
    VITE_DEMO_EMAIL=joueur@test.com \
    VITE_DEMO_PASSWORD=azerty
RUN npm ci && npm run build

FROM composer:2.11.3 AS composer

FROM php:8.4.28-apache-trixie AS base
RUN apt-get update \
    && apt-get install -y --no-install-recommends git unzip libpq-dev libicu-dev libzip-dev postgresql \
    && docker-php-ext-install -j"$(nproc)" pdo_pgsql intl zip opcache \
    && rm -rf /var/lib/apt/lists/*
COPY --from=composer /usr/bin/composer /usr/bin/composer
ENV PGBIN=/usr/lib/postgresql/17/bin \
    PGDATA=/srv/pgdata

# The fixtures need the dev dependencies, which stay in this stage.
FROM base AS seed
ENV APP_ENV=dev \
    DATABASE_URL="postgresql://postgres@127.0.0.1:5432/demo_seed?serverVersion=17&charset=utf8"
COPY composer.json composer.lock symfony.lock ./
RUN composer install --no-scripts --no-interaction --prefer-dist --no-progress
COPY . .
RUN mkdir -p "$PGDATA" && chown postgres "$PGDATA" \
    && runuser -u postgres -- "$PGBIN/initdb" --auth=trust --username=postgres > /dev/null \
    && runuser -u postgres -- "$PGBIN/pg_ctl" -w -l /tmp/pg.log start \
    && php bin/console doctrine:database:create --no-interaction \
    && php bin/console doctrine:migrations:migrate --no-interaction \
    && php bin/console doctrine:fixtures:load --no-interaction \
    && psql -U postgres -h 127.0.0.1 -d demo_seed -c 'CREATE TABLE demo_seed_time AS SELECT now() AS loaded_at' \
    && runuser -u postgres -- "$PGBIN/pg_ctl" -w stop

FROM base AS demo
ENV APP_ENV=prod \
    APP_DEBUG=0 \
    PORT=10000 \
    DATABASE_URL="postgresql://postgres@127.0.0.1:5432/app?serverVersion=17&charset=utf8" \
    DEMO_EMAIL=createur1@test.com \
    DEMO_PASSWORD=password
RUN mv "$PHP_INI_DIR/php.ini-production" "$PHP_INI_DIR/php.ini" \
    && echo 'variables_order = "EGPCS"' > "$PHP_INI_DIR/conf.d/zz-symfony.ini" \
    && a2enmod rewrite headers \
    && sed -ri 's/^Listen 80$/Listen ${PORT}/' /etc/apache2/ports.conf \
    && sed -ri 's/(MaxRequestWorkers\s+)[0-9]+/\18/' /etc/apache2/mods-available/mpm_prefork.conf
COPY composer.json composer.lock symfony.lock ./
RUN composer install --no-dev --no-scripts --no-autoloader --prefer-dist --no-interaction --no-progress
COPY . .
RUN composer dump-autoload --no-dev --optimize \
    && php bin/console importmap:install \
    && php bin/console assets:install public \
    && php bin/console asset-map:compile \
    && php bin/console cache:warmup \
    && mkdir -p public/creator/uploads config/jwt \
    && chown -R www-data var public/creator/uploads config/jwt
COPY --from=front /app/dist/ public/
COPY --from=seed --chown=postgres:postgres /srv/pgdata /srv/pgdata
# COPY leaves the directory at 755, which PostgreSQL refuses.
RUN chmod 700 /srv/pgdata
COPY docker/demo/apache.conf /etc/apache2/sites-available/000-default.conf
COPY docker/demo/reset.sql /srv/reset.sql
COPY --chmod=755 docker/demo/entrypoint.sh /usr/local/bin/demo-entrypoint
EXPOSE 10000
ENTRYPOINT ["demo-entrypoint"]
