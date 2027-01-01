#!/usr/bin/env sh
# Start a portable local SQLite demo without MySQL.
set -eu
cd "$(dirname "$0")"
PHP_BIN="${PHP_BIN:-php}"
PORT="${PORT:-8767}"
if ! command -v "$PHP_BIN" >/dev/null 2>&1; then
    echo 'PHP 8.2+ is required. On macOS: brew install php' >&2
    exit 1
fi
"$PHP_BIN" -r 'if(PHP_VERSION_ID<80200 || !extension_loaded("pdo_sqlite") || !extension_loaded("mbstring")){fwrite(STDERR,"PHP 8.2+, pdo_sqlite and mbstring are required.\n");exit(1);}'
mkdir -p data/sessions
chmod 700 data data/sessions
export DB_DSN="sqlite:$PWD/data/sillage.sqlite"
"$PHP_BIN" setup.php --demo
printf 'Sillage: http://127.0.0.1:%s/\n' "$PORT"
printf 'Demo: admin@example.test / Sillage-demo1\n'
exec "$PHP_BIN" -d "session.save_path=$PWD/data/sessions" -S "127.0.0.1:$PORT" -t public
