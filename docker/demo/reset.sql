-- A fresh copy of the dataset built with the image. The fixtures date everything from the moment
-- they were loaded ("started 12 minutes ago"), so every date moves forward by the time since then.

SET client_min_messages = warning;
DROP DATABASE IF EXISTS app WITH (FORCE);
CREATE DATABASE app TEMPLATE demo_seed;

\connect app

DO $$
DECLARE
    shift interval := date_trunc('minute', now() - (SELECT loaded_at FROM demo_seed_time));
    col record;
BEGIN
    FOR col IN
        SELECT table_name, column_name
        FROM information_schema.columns
        WHERE table_schema = 'public' AND data_type LIKE 'timestamp%' AND table_name <> 'demo_seed_time'
    LOOP
        EXECUTE format('UPDATE %I SET %I = %I + $1', col.table_name, col.column_name, col.column_name) USING shift;
    END LOOP;
END $$;
