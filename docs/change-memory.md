# Change memory

Append-only log. Newest entries at the end. Format is defined in [ai-propagation-skill.md](ai-propagation-skill.md).

## 2026-12-17 — Entry 1: project foundation and slice 1 (hotels + health)

**Task and requirement.** Act as lead architect and implementation agent for HotelFlow AI using Laravel, Rust and PostgreSQL: inspect the workspace, establish facts from primary sources, document the plan and rules, create the project structure, and implement the first small vertical slice. Requirement basis: FR-01 (hotel configuration) from [prd.md](prd.md).

**State at start.** The repository contained only sandbox tooling (`skills/`, `scripts/` for the PRD document generator, `download/`, `upload/`), a root `.env` with `DATABASE_URL=file:.../db/custom.db` (sandbox setting, untouched) and no project code. No PHP, Composer, Rust, PostgreSQL server or Docker was installed and the user has no root access.

**Facts verified (sources listed in [architecture.md](architecture.md)).** Laravel v13.48.0 is the latest stable and supports PHP 8.3–8.6; PHP 8.4 leaves security support on 2026-12-31; Laravel supports PostgreSQL 10+.

**What changed.**
- `AGENTS.md` (root) — agent orientation, safe workflow, required checks, documentation upkeep.
- `docs/*.md` — 16 documents: product, architecture, rules, conventions, skills, propagation, assumptions, jobs, configuration, consistency, data scope, database, deployment, error handling, memory, autonomy limits.
- `scripts/dev/bootstrap-toolchain.sh` — user-local install of PHP, Composer, Rust, PostgreSQL.
- `scripts/dev/env.sh` — environment for the toolchain.
- `scripts/dev/pg.sh` — start/stop/status/psql for the bundled PostgreSQL.
- `scripts/dev/setup-backend.sh` — creates databases, writes `backend/.env`, generates the app key.
- `scripts/dev/db-probe.php` — proves the PHP build can connect to PostgreSQL.
- `backend/` — Laravel 13 application created with `composer create-project`.
- `backend/bootstrap/app.php` — API routing under `/api/v1`.
- `backend/routes/api.php` — `GET /api/v1/health`.
- `backend/app/Http/Controllers/Api/V1/Controller.php`, `HealthController.php`.
- `backend/app/Domain/Hotel/Models/Hotel.php`.
- `backend/database/migrations/2026_12_17_000001_create_hotels_table.php`.
- `backend/phpunit.xml` — tests run on PostgreSQL `hotelflow_test`.
- `backend/.env.example` — PostgreSQL template with placeholder values.
- `backend/tests/Feature/Api/V1/HealthTest.php`, `backend/tests/Feature/Domain/Hotel/HotelTest.php`; skeleton example tests removed.
- `.gitignore` — added `.tooling/`.

**What was verified.**
- `php --version` → PHP 8.5.8; `composer --version` → 2.11.4; `cargo --version` → 1.100.1; `postgres --version` → 16.2.
- `scripts/dev/db-probe.php` → `PDO pgsql OK`, server PostgreSQL 16.2.
- `php artisan migrate:fresh --force` and `php artisan migrate` succeeded on PostgreSQL; `hotels` table columns confirmed through `information_schema`.
- `php artisan migrate:rollback` then `migrate` succeeded.
- `php artisan test` → 4 passed, 12 assertions.
- `vendor/bin/pint --test` → PASS, 31 files.
- `php artisan route:list` → `/up` and `GET|HEAD api/v1/health` registered.
- `curl http://127.0.0.1:8099/api/v1/health` (with `php artisan serve`) → HTTP 200, `{"status":"ok","database":"connected",...}`.
- Not verified: anything on another machine, any deployment, Redis, WhatsApp, payment or AI integrations, the React dashboard.

**Decisions.** D-1 to D-6 in [architecture.md](architecture.md). Most significant: no Rust code is written until a measured need exists (D-2), because no requirement in the approved baseline calls for it and the task instructions forbid adding Rust without a concrete reason. PHP 8.5 instead of the baseline's 8.4 (D-3). Tests on PostgreSQL instead of SQLite (D-4).

**Problems and resolutions.**
- `laravel.com/docs/releases.json` returned 404; resolved versions from Packagist metadata and the official docs repository instead.
- `extension_loaded('pdo_pgsql')` reports false for the static PHP build, although the driver is compiled in; confirmed the driver through `PDO::getAvailableDrivers()` and a real connection.
- `pip download postgresql-wheel` found no distribution; used the `pgserver` package instead.
- pgserver has no `__main__` and its URI form is `postgresql://postgres:@/postgres?host=<dir>`; the start script was adjusted.
- `composer create-project` was first run with the target path in the version argument (operator error); re-run with the correct arguments.
- Laravel 13's `.env.example` has the database lines commented out, so `sed` substitution did nothing and the first migration attempt targeted `127.0.0.1`; the setup script now rewrites the database block.
- `APP_NAME=HotelFlow AI` without quotes made `.env` unparsable; quoted.
- `php artisan pint` does not exist in this skeleton; use `vendor/bin/pint`.
- Two typos in the `psql` wrapper (passing its own subcommand through to the binary; wrong binary path) were fixed.

**Open items and assumptions.** A-1 to A-10 in [assumptions.md](assumptions.md); C-1, C-5 and C-6 in [CONSISTENCY-REPORT.md](CONSISTENCY-REPORT.md). Nothing has been committed to git; all changes are in the working tree.

**Next step.** Slice 2 — staff authentication and roles: install Laravel Sanctum, add `hotel_id`, `role` and name columns to the `users` migration set (new migration), create `LoginController`/`MeController` under `App\Http\Controllers\Api\V1`, routes `POST /api/v1/auth/login`, `POST /api/v1/auth/logout`, `GET /api/v1/auth/me`, with feature tests for success, wrong credentials and unauthenticated access. After that, the first authorized endpoint: `GET /api/v1/hotels/{hotel}` for the administrator role.
