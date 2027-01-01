#!/usr/bin/env bash
# Local MySQL launcher for macOS/Linux. Create the database before running.
set -euo pipefail
cd "$(dirname "$0")"
PHP_BIN="${PHP_BIN:-php}"
PORT="${PORT:-8767}"
if ! command -v "$PHP_BIN" >/dev/null 2>&1; then
  echo 'PHP 8.2+ is required.' >&2
  exit 1
fi
"$PHP_BIN" -r 'if(PHP_VERSION_ID<80200 || !extension_loaded("pdo_mysql") || !extension_loaded("mbstring")){fwrite(STDERR,"PHP 8.2+, pdo_mysql and mbstring are required.\n");exit(1);}'
export DB_DSN="${DB_DSN:-mysql:host=127.0.0.1;port=3306;dbname=sillage_crm_646fbe65;charset=utf8mb4}"
case "$DB_DSN" in mysql:*) ;; *) echo 'A MySQL DSN is required.' >&2; exit 1;; esac
export DB_USER="${DB_USER:-root}"
if [[ ! ${DB_PASS+x} ]]; then
  read -r -s -p "MySQL password for $DB_USER: " DB_PASS
  printf '\n'
fi
export DB_PASS
mkdir -p data/sessions
chmod 700 data data/sessions
case "${1:-}" in
  --demo) "$PHP_BIN" setup.php --demo ;;
  --init)
    if [[ ! ${ADMIN_PASSWORD+x} ]]; then
      read -r -s -p 'Initial Sillage admin password (12–72 characters): ' ADMIN_PASSWORD
      printf '\n'
    fi
    export ADMIN_PASSWORD
    "$PHP_BIN" setup.php
    unset ADMIN_PASSWORD ;;
  '') "$PHP_BIN" setup.php ;;
  *) echo 'Usage: bash start-mysql.sh [--demo | --init]' >&2; exit 1 ;;
esac
printf 'Sillage (MySQL): http://127.0.0.1:%s/\n' "$PORT"
exec "$PHP_BIN" -d "session.save_path=$PWD/data/sessions" -S "127.0.0.1:$PORT" -t public
