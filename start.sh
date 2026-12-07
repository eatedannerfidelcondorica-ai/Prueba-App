#!/bin/sh
# Arranque del contenedor: copia la base de datos inicial a /tmp, inicia MariaDB y luego PHP
APP=${APP_DIR:-/app/vet_v1}
mkdir -p /tmp/uploads/ia /tmp/uploads/mascotas /tmp/uploads/whatsapp /tmp/sesiones
[ -d /tmp/mysql ] || cp -a ${SEED_DIR:-/opt/seed} /tmp/mysql
mariadbd --user=root --datadir=/tmp/mysql --socket=/tmp/mysql.sock --bind-address=127.0.0.1 --port=3306 \
  --skip-name-resolve --skip-log-bin --innodb-buffer-pool-size=48M --pid-file=/tmp/mysqld.pid \
  --log-error=/tmp/mysqld.err --default-time-zone=-04:00 &
i=0; until mariadb-admin --socket=/tmp/mysql.sock ping >/dev/null 2>&1; do i=$((i+1)); [ $i -gt 120 ] && break; sleep 0.25; done
export PHP_CLI_SERVER_WORKERS=${PHP_CLI_SERVER_WORKERS:-4}
exec php -c ${PHP_INI:-/usr/local/etc/php/php.ini} -S 0.0.0.0:${PORT:-80} -t "$APP" ${ROUTER:-/app/router.php}
