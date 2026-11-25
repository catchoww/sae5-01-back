#!/bin/sh
set -e

if [ "$1" = 'apache2-foreground' ]; then
    # The prod image carries its dependencies; in development, they are installed in the mounted sources,
    # again when composer.lock is newer than the last install (pull, branch switch).
    if [ "${APP_ENV:-dev}" != prod ]; then
        if [ ! -f vendor/autoload_runtime.php ] || [ composer.lock -nt vendor/composer/installed.json ]; then
            composer install --no-interaction --prefer-dist --no-progress
        fi
    fi

    # On an empty database, the migrations table does not exist yet:
    # the test dataset is then loaded right after the migrations.
    fresh_database=false
    if ! php bin/console dbal:run-sql 'SELECT 1 FROM doctrine_migration_versions LIMIT 1' > /dev/null 2>&1; then
        fresh_database=true
    fi

    php bin/console doctrine:migrations:migrate --no-interaction --allow-no-migration

    # The demo accounts, whose passwords are in the README, only in development.
    if [ "$fresh_database" = true ] && [ "${APP_ENV:-dev}" != prod ]; then
        php bin/console doctrine:fixtures:load --no-interaction
    fi

    php bin/console lexik:jwt:generate-keypair --skip-if-exists

    # Apache writes the cache, the logs and the uploaded images.
    # Docker Desktop on Windows mounts the sources without ACL support: fall back to open permissions.
    mkdir -p var/cache var/log public/creator/uploads
    for dir in var public/creator/uploads; do
        if ! setfacl -R -m u:www-data:rwX -m u:"$(whoami)":rwX "$dir" 2> /dev/null \
            || ! setfacl -dR -m u:www-data:rwX -m u:"$(whoami)":rwX "$dir" 2> /dev/null; then
            chmod -R a+rwX "$dir"
        fi
    done
fi

exec docker-php-entrypoint "$@"
