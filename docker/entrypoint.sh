#!/bin/bash
set -e

cd /var/www/html

# --- Adatbázis alapértelmezés: önálló demó mód sqlite-tal ---
export DB_CONNECTION="${DB_CONNECTION:-sqlite}"

if [ "$DB_CONNECTION" = "sqlite" ]; then
    export DB_DATABASE="${DB_DATABASE:-/var/www/html/database/database.sqlite}"
    mkdir -p "$(dirname "$DB_DATABASE")"
    if [ ! -f "$DB_DATABASE" ]; then
        touch "$DB_DATABASE"
    fi
    chown www-data:www-data "$DB_DATABASE"
fi

# --- APP_KEY: ha nincs megadva, ideiglenes generálása (csak memóriában) ---
if [ -z "$APP_KEY" ]; then
    echo "FIGYELMEZTETES: APP_KEY nincs beallitva - ideiglenes kulcs generlasa." >&2
    echo "                Productionben add meg az APP_KEY kornyezeti valtozot," >&2
    echo "                kulonben ujrainditaskor a munkamenetek/suti-k ervenytelenulnek!" >&2
    export APP_KEY="base64:$(php -r 'echo base64_encode(random_bytes(32));')"
fi

# --- MySQL/MariaDB: varakozas, amig elerheto ---
if [ "$DB_CONNECTION" = "mysql" ]; then
    host="${DB_HOST:-127.0.0.1}"
    port="${DB_PORT:-3306}"
    echo "Varakozas az adatbazisra ($host:$port)..."
    for i in $(seq 1 60); do
        if (echo > "/dev/tcp/$host/$port") 2>/dev/null; then
            break
        fi
        if [ "$i" -eq 60 ]; then
            echo "HIBA: az adatbazis 60 mp alatt nem lett elerheto" >&2
            exit 1
        fi
        sleep 1
    done
fi

# --- Laravel cache-ek a runtime kornyezeti valtozok alapjan ---
runuser -u www-data -- php artisan package:discover --ansi
runuser -u www-data -- php artisan config:cache
runuser -u www-data -- php artisan route:cache
runuser -u www-data -- php artisan view:cache

# --- Migraciok ---
runuser -u www-data -- php artisan migrate --force --no-interaction

# --- Alap admin felhasznalo (mindig, idempotens) ---
runuser -u www-data -- php artisan db:seed --class=AdminUserSeeder --force --no-interaction

# --- Opcionalis demo adatok (SEED_DEMO=true) ---
if [ "$SEED_DEMO" = "true" ]; then
    runuser -u www-data -- php artisan db:seed --force --no-interaction
fi

exec apache2-foreground "$@"
