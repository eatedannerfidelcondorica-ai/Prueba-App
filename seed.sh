#!/bin/sh
# Crea la base de datos inicial dentro de la imagen (se ejecuta al construir)
set -e
SEED=${SEED_DIR:-/opt/seed}
APP=${APP_DIR:-/app/vet_v1}
mkdir -p "$SEED"
mariadb-install-db --user=root --datadir="$SEED" --auth-root-authentication-method=normal --skip-test-db --force > /dev/null
mariadbd --user=root --datadir="$SEED" --socket=/tmp/seed.sock --skip-networking --skip-log-bin --default-time-zone=-04:00 --pid-file=/tmp/seed.pid &
i=0
until mariadb-admin --socket=/tmp/seed.sock ping > /dev/null 2>&1; do i=$((i+1)); [ $i -gt 60 ] && exit 1; sleep 1; done
mariadb --socket=/tmp/seed.sock < "$APP/db/clinica_veterinaria.sql"
mariadb --socket=/tmp/seed.sock -N -e "SELECT CONCAT('tablas: ', COUNT(*)) FROM information_schema.tables WHERE table_schema='clinica_veterinaria'"
mariadb-admin --socket=/tmp/seed.sock shutdown
sleep 2
