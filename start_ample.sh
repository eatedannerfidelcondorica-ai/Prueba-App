#!/bin/sh
# Arranque en un servidor con disco persistente (Ample): la base de datos se guarda en /srv/dbdata
APP=/srv/dm/vet_v1
DATA=/srv/dbdata
mkdir -p /srv/uploads/ia /srv/uploads/mascotas /srv/uploads/whatsapp /srv/sesiones
[ -L "$APP/uploads" ] || { rm -rf "$APP/uploads"; ln -s /srv/uploads "$APP/uploads"; }
if [ ! -d "$DATA/clinica_veterinaria" ]; then rm -rf "$DATA"; SEED_DIR="$DATA" APP_DIR="$APP" sh /srv/dm/seed.sh; fi
if ! mariadb-admin --socket=/tmp/mysql.sock ping >/dev/null 2>&1; then
  mariadbd --user=root --datadir="$DATA" --socket=/tmp/mysql.sock --bind-address=127.0.0.1 --port=3306 \
    --skip-name-resolve --skip-log-bin --innodb-buffer-pool-size=64M --innodb-log-file-size=8M --pid-file=/tmp/mysqld.pid \
    --log-error=/srv/mysqld.err --default-time-zone=-04:00 &
  i=0; until mariadb-admin --socket=/tmp/mysql.sock ping >/dev/null 2>&1; do i=$((i+1)); [ $i -gt 120 ] && break; sleep 0.25; done
fi
export PHP_CLI_SERVER_WORKERS=4
exec php -c /srv/dm/php_ample.ini -S 0.0.0.0:${PORT:-8080} -t "$APP" /srv/dm/router.php
