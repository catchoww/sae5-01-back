#!/bin/sh
set -e

runuser -u postgres -- "$PGBIN/pg_ctl" -w -l /tmp/pg.log \
    -o "-c listen_addresses=127.0.0.1 -c shared_buffers=32MB -c max_connections=20" start

reset_demo() {
    psql -U postgres -h 127.0.0.1 -d postgres -v ON_ERROR_STOP=1 -q -f /srv/reset.sql
    find public/creator/uploads -mindepth 1 -delete
}

reset_demo

# New keys at each start: the players sign in again after a restart, which the demo can afford.
php bin/console lexik:jwt:generate-keypair --skip-if-exists
chown -R www-data config/jwt

while sleep 3600; do
    reset_demo || echo "demo reset failed" >&2
done &

exec apache2-foreground
