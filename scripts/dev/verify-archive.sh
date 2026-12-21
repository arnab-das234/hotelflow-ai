#!/usr/bin/env bash
# Verifies the shipped archive end to end: extracts download/hotelflow-ai-*.tar.gz
# into a clean directory, installs it the way a new machine would (own database,
# own .env), and runs migrations, the test suite and the auth smoke test.
# Usage: bash scripts/dev/verify-archive.sh   (run from anywhere; toolchain must exist)
set -euo pipefail
ROOT="/home/z/my-project"
source "$ROOT/scripts/dev/env.sh"

STAGE="$ROOT/.verify-tmp/src"
DB="hotelflow_verify"
ARCHIVE="$ROOT/download/hotelflow-ai-2026-12-18.tar.gz"
PGADMIN="$ROOT/.tooling/pg-venv/lib/python3.12/site-packages/pgserver/pginstall/bin/psql"
CONN="$ROOT/.tooling/pg-connection.env"

cleanup() {
  set +a; . "$CONN" 2>/dev/null || true
  "$PGADMIN" -h "$PGHOST" -p "$PGPORT" -U postgres -d postgres -Atc "drop database if exists $DB" >/dev/null 2>&1 || true
}
trap cleanup EXIT

rm -rf "$STAGE" && mkdir -p "$STAGE"
echo "== 1. extract archive =="
tar -xzf "$ARCHIVE" -C "$STAGE"
ls "$STAGE/hotelflow-ai" | tr '\n' ' '; echo

echo "== 2. create fresh database '$DB' =="
set -a; . "$CONN"; set +a
"$PGADMIN" -h "$PGHOST" -p "$PGPORT" -U postgres -d postgres -Atc "drop database if exists $DB"
"$PGADMIN" -h "$PGHOST" -p "$PGPORT" -U postgres -d postgres -Atc "create database $DB owner hotelflow"

cd "$STAGE/hotelflow-ai/backend"
echo "== 3. .env from example (DB block; socket here — with Podman use 127.0.0.1 as the guide says) =="
cp .env.example .env
sed -i -E '/^#?[[:space:]]*DB_(CONNECTION|HOST|PORT|DATABASE|USERNAME|PASSWORD|URL)=/d' .env
cat >> .env <<EOF

DB_CONNECTION=pgsql
DB_HOST=$PGHOST
DB_PORT=$PGPORT
DB_DATABASE=$DB
DB_USERNAME=hotelflow
DB_PASSWORD=hotelflow_dev
EOF

echo "== 3b. composer install =="
composer install --no-interaction --prefer-dist 2>&1 | tail -1

php artisan key:generate --ansi >/dev/null
echo "key generated"

echo "== 4. composer install =="
composer install --no-interaction --prefer-dist 2>&1 | tail -1

echo "== 5. migrate =="
php artisan migrate --force 2>&1 | tail -3

echo "== 6. tests =="
php artisan test 2>&1 | grep "Tests:"

echo "== 7. auth smoke test =="
php ../scripts/dev/smoke-auth.php
echo "smoke exit=$?"

echo "== 8. pint =="
vendor/bin/pint --test 2>&1 | grep -E "PASS|FAIL" | tr -s ' '
echo "VERIFY OK"
