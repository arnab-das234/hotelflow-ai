# Consistency report

Documentation-versus-code check performed on 2026-12-17 at the end of the foundation stage. Method: each factual claim in `docs/` was checked against the file, command output or database state named in the row. Commands were run from `backend/` after `source scripts/dev/env.sh`.

## Agreements (documented and observed)

| Document claim | Evidence |
|---|---|
| Laravel 13.48.0 installed, constraint `^13.17` | `backend/composer.lock`, `backend/composer.json` |
| PHP 8.5.8 used locally | `php --version` |
| PostgreSQL 16.2, connection over Unix socket | `scripts/dev/db-probe.php`, `.tooling/pg-connection.env` |
| API base path `/api/v1` | `apiPrefix: 'api/v1'` in `backend/bootstrap/app.php` |
| `GET /api/v1/health` registered | `php artisan route:list --path=api/v1/health` |
| `GET /up` registered (framework health check) | `php artisan route:list --path=up` |
| `hotels` columns as documented | migration `2026_12_17_000001_create_hotels_table.php` and `information_schema.columns` on `hotelflow` |
| Model `App\Domain\Hotel\Models\Hotel` uses `HasUuids` | `backend/app/Domain/Hotel/Models/Hotel.php` |
| Tests use `pgsql` / `hotelflow_test` | `backend/phpunit.xml` |
| Queue driver is `database` | `QUEUE_CONNECTION=database` in `backend/.env` |
| Application timezone is UTC | `'timezone' => 'UTC'` in `backend/config/app.php` |
| `backend/.env` not tracked; `.tooling/` ignored | `git ls-files`, `git check-ignore` |
| Tests pass (4 tests, 12 assertions); Pint passes (31 files) | `php artisan test`, `vendor/bin/pint --test` |
| No Rust, frontend or Redis component exists | directory listing; `which redis-server` |
| Skeleton agent guidance present at `backend/AGENTS.md`, `backend/CLAUDE.md` | file listing |

## Discrepancies found

| ID | Document | Discrepancy | Resolution |
|---|---|---|---|
| C-1 | `architecture.md` D-3, `CONVENTIONS.md` | Documentation recommends PHP 8.5; `backend/composer.json` still requires `^8.3` (the skeleton default). | Open. Changing the platform constraint is a version decision reserved for the user ([agentic-error-boundary.md](agentic-error-boundary.md)). Recommended command when approved: set `"php": "^8.5"` in `backend/composer.json` and run `composer update --lock`. |
| C-2 | `configuration-management.md` | Described `backend/.env.example` as the template for a PostgreSQL setup, while the shipped template still defaulted to `sqlite` with the host lines commented out. | Fixed: the template now shows `pgsql` with placeholder connection values and no real credentials. |
| C-3 | `architecture.md`, `assumptions.md` (A-8) | First draft stated that queues run on the `sync` driver locally. Laravel 13's default is `database`. | Fixed in both documents. |
| C-4 | `AGENTS.md` | Listed `php artisan pint --test` as a required check; the skeleton defines no `artisan pint` command. | Fixed: the required check is `vendor/bin/pint --test`. |
| C-5 | `prd.md` section 7 and the baseline | The baseline names PHP 8.4; the build uses 8.5. | Accepted difference, recorded as assumption A-3 and decision D-3 until the product owner confirms. |
| C-6 | `deployment.md`, `architecture.md` | `php artisan route:list` shows `storage.local` upload/download routes that come from the framework skeleton's routing configuration; no document mentioned them. | Noted for review before deployment: local-disk upload routes must not be exposed publicly in production. To be resolved in the deployment stage. |

## Unresolved items summary

| Item | Owner | Next step |
|---|---|---|
| C-1 PHP constraint `^8.3` → `^8.5` | user | Approve the constraint change |
| C-5 PHP 8.5 versus the baseline's 8.4 | user | Confirm, and update the baseline wording |
| C-6 Local disk upload routes in production | implementation agent | Review `bootstrap/app.php` routing before the deployment stage |
| Redis for queues | user / infrastructure | Decide when Redis is provisioned (assumption A-8); the Podman compose file already provides a Redis container |
| Rust workload | user | Name a measured need, or keep decision D-2 (no Rust) |

## Second check — end of Slice 2 (2026-12-18)

Method: commands run from `backend/` after `source scripts/dev/env.sh`; each claim below was observed directly.

### Agreements

| Document claim | Evidence |
|---|---|
| Sanctum 4.5 installed | `backend/composer.lock` (`laravel/sanctum ^4.5`) |
| Staff fields on `users` (uuid, hotel_id, role, is_active) | migration `2026_12_18_000001_add_staff_fields_to_users_table.php`; verified against `information_schema.columns` on `hotelflow` |
| StaffRole enum values | `backend/tests/Unit/Domain/Staff/StaffRoleTest.php` asserts the five documented values |
| Routes `login`, `me`, `logout`, `health` under `/api/v1` | `php artisan route:list --path=api` |
| Login rate limiting (5/min per email+IP, 429) | `AppServiceProvider::boot` and `LoginTest::test_login_requests_are_rate_limited_after_repeated_failures` |
| `STAFF_ACCOUNT_DISABLED` error code | `LoginController` and `LoginTest` |
| Integer user id never exposed; `uuid` returned instead | `StaffResource` + `LoginTest::test_the_internal_integer_id_is_never_exposed` |
| Tests pass (16 tests, 62 assertions); Pint clean (45 files) | `php artisan test`, `vendor/bin/pint --test` |
| Auth smoke test passes end to end | `php ../scripts/dev/smoke-auth.php` — 7/7 checks OK against the `hotelflow` database |

### Discrepancies found

| ID | Document | Discrepancy | Resolution |
|---|---|---|---|
| C-7 | `CONVENTIONS.md` | Stated tests live in `tests/Feature` and `tests/Unit` — PHPUnit 12 fails when the `tests/Unit` directory is missing entirely (a sandbox recycle removed the empty directory and the suite errored with "Test directory not found"). | Directory restored; a first real unit test (`StaffRoleTest`) now occupies it. Lesson recorded in [memory.md](memory.md). |
| C-8 | `database.md` | Documented "Primary keys: uuid" before the auth tables existed; Slice 2 introduced the framework-key decision D-7, so the blanket statement was inaccurate. | Fixed: business tables use UUID keys; framework auth tables keep integer keys with the external `uuid` column. |
| C-9 | `configuration-management.md` | Did not list `SANCTUM_STATEFUL_DOMAINS` or the database cache store that the rate limiter now depends on. | Open: add both to the key table when the SPA integration is designed; the rate limiter's persistence across restarts was observed in the smoke test. |
| C-10 | `database.md` | The first version of the staff-fields migration declared `uuid`, `hotel_id` and `role` as NOT NULL. That worked only on empty tables: re-applying it to the development database (which had one fixture user row) failed with a not-null violation. Found by the rollback/re-migrate verification plus the smoke fixture. | Fixed: columns are added nullable, existing rows are backfilled (`gen_random_uuid()` for `uuid`), `is_active` uses a default. Verified: migrate on a non-empty table, rollback and re-migrate all succeed, and the full check suite is green. |

