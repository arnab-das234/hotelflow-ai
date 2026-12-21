#!/usr/bin/env bash
# Writes backend/.env from backend/.env.example using the local PostgreSQL
# settings from .tooling/pg-connection.env, creates the test database and
# generates the app key. Safe to re-run. Local development values only.
set -euo pipefail
ROOT="$(cd "$(dirname "${BASH_SOURCE[0]}")/../.." && pwd)"
source "$ROOT/scripts/dev/env.sh"
CONN="$ROOT/.tooling/pg-connection.env"
[ -f "$CONN" ] || { echo "PostgreSQL is not started. Run: scripts/dev/pg.sh start"; exit 1; }
set -a; . "$CONN"; set +a

psql_as_admin() { "$ROOT/.tooling/pg-venv/lib/python3.12/site-packages/pgserver/pginstall/bin/psql" -h "$PGHOST" -p "$PGPORT" -U postgres -d postgres -Atc "$1"; }

psql_as_admin "select 1 from pg_roles where rolname='hotelflow'" | grep -q 1 || psql_as_admin "create role hotelflow login password 'hotelflow_dev'"
psql_as_admin "select 1 from pg_database where datname='hotelflow'" | grep -q 1 || psql_as_admin "create database hotelflow owner hotelflow"
psql_as_admin "select 1 from pg_database where datname='hotelflow_test'" | grep -q 1 || psql_as_admin "create database hotelflow_test owner hotelflow"

cd "$ROOT/backend"
# A fresh clone or a recycled workspace can be missing vendor/ entirely;
# composer install is idempotent and fast when vendor already exists.
[ -d vendor ] || composer install --no-interaction --prefer-dist
[ -f .env ] || cp .env.example .env
# Replace whatever database block is present (Laravel 13's skeleton ships the
# host/port/... lines commented out) with an explicit PostgreSQL block.
sed -i -E '/^#?[[:space:]]*DB_(CONNECTION|HOST|PORT|DATABASE|USERNAME|PASSWORD|URL)=/d' .env
sed -i 's#^APP_NAME=.*#APP_NAME="HotelFlow AI"#' .env
cat >> .env <<EOF

DB_CONNECTION=pgsql
DB_HOST=$PGHOST
DB_PORT=$PGPORT
DB_DATABASE=hotelflow
DB_USERNAME=hotelflow
DB_PASSWORD=hotelflow_dev
DB_URL=
EOF

php artisan key:generate --ansi
echo "backend/.env now points at PostgreSQL (socket $PGHOST, db hotelflow)."
