# Memory — durable project knowledge

Short, stable facts and decisions that future agents must respect. Chronological detail is in [change-memory.md](change-memory.md); reasoning behind architectural decisions is in [architecture.md](architecture.md).

## Environment facts (2026-12-17)

- The sandbox has no system PHP, Composer, Rust, PostgreSQL server or Docker, and no root access. Everything lives under `.tooling/` (git-ignored): PHP 8.5.8 static CLI build (static-php-cli), Composer 2.11.4, Rust stable 1.100.1 (rustup), PostgreSQL 16.2 (pip package `pgserver` 0.1.4).
- Run `source scripts/dev/env.sh` before any `php`, `composer` or `cargo` command.
- PostgreSQL listens on a Unix socket inside `.tooling/pgdata` on port 5432; there is no TCP listener, so `DB_HOST` must be the socket directory, not `127.0.0.1`.
- The static PHP build lists `pdo_pgsql` as absent in `extension_loaded()`, yet the PDO `pgsql` driver works (`PDO::getAvailableDrivers()` includes `pgsql`; connection verified by `scripts/dev/db-probe.php`).
- Laravel 13's `.env.example` ships the `DB_HOST`…`DB_PASSWORD` lines commented out, so substituting them with `sed` silently does nothing; `scripts/dev/setup-backend.sh` rewrites the database block instead.
- Laravel 13's skeleton has no `artisan pint` command; use `vendor/bin/pint`.
- Tests use the `hotelflow_test` PostgreSQL database (`backend/phpunit.xml`), not in-memory SQLite.

## Versions chosen

| Component | Version | Reason |
|---|---|---|
| Laravel framework | 13.48.0 (constraint `^13.17`) | Latest stable at creation; security fixes until 2028-03-17 |
| PHP | 8.5.8 | Actively supported to 2027-12-31; PHP 8.4 ends security support 2026-12-31 |
| PostgreSQL | 16.2 (dev) | Bundled server; Laravel supports PostgreSQL 10+ |
| Rust | stable 1.100.1 | Toolchain only; no Rust code in the project |

## Decisions

- D-1 Modular monolith on Laravel 13, API-first, one writer of PostgreSQL.
- D-2 No Rust component until a measured need exists (candidates: OCR image preparation, invoice PDF rendering); when added it is a side process without database access.
- D-3 PHP 8.5 rather than the 8.4 named in the baseline.
- D-4 Tests run on PostgreSQL.
- D-5 Money is `numeric(14,2)`; posted folio transactions are immutable and exactly-once by unique constraint. Business tables use UUID primary keys; framework auth tables keep integer keys that are never exposed (D-7).
- D-6 `/up` for liveness, `/api/v1/health` (database check) for readiness.
- D-7 Authentication identity tables keep the framework's integer key; `users.uuid` is the external identifier.
- D-8 API responses return resources unwrapped (no `data` key); a business table's UUID primary key is its external identifier — `HotelResource` exposes `hotels.id` as `uuid` (`users` keeps its own `uuid` column, D-7).

## Lessons

- Check the real configuration before documenting it: the first draft of the queue documentation said `sync` while Laravel 13's default is `database`.
- Verify the PHP build against the actual database driver list, not `extension_loaded()`, for statically compiled extensions.
- Quote values with spaces in `.env` (`APP_NAME="HotelFlow AI"`); unquoted spaces make the file unparsable.
- Resolving versions from primary sources (Packagist metadata, the docs repository, php.net) avoids relying on remembered version numbers, which were out of date here.
- `HasUniqueIds` must be switched on (`$usesUniqueIds = true` via a trait initializer such as `initializeHasUniqueIds()`) before a custom `uniqueIds()` has any effect; `HasUuids`/`HasUlids` do this themselves.
- A namespaced model (`App\Domain\...`) breaks Laravel's factory-name guessing; pin it with `newFactory()` on the model and `protected $model` on the factory.
- `RequestGuard` (and therefore `auth:sanctum`) caches the resolved user and the request it was built with for the lifetime of the process. Multiple requests in one process (PHPUnit tests, the smoke script, Octane) must call `Auth::forgetGuards()` between requests; under PHP-FPM each request is a fresh process and this never appears.
- The login rate limiter's counters live in the configured cache store (database locally), so they survive restarts; scripts that drive login repeatedly must clear their own key.
- A sandbox recycle wipes git-ignored paths: `.tooling/`, `backend/vendor/`, `backend/.env` and the PostgreSQL data directory. Full recovery is `bootstrap-toolchain.sh` → `pg.sh start` → `setup-backend.sh` → `php artisan migrate --force`; `setup-backend.sh` recreates the `hotelflow` role too.
- PHPUnit 12 errors on a configured-but-missing test directory; never rely on empty (git-untracked) directories, and give every suite at least one real test.
- Adding columns to a table that may already contain rows: declare them nullable, backfill, then (if needed) tighten the constraint. A plain NOT NULL add-on fails on any non-empty table — the smoke fixture caught exactly this on `users`.
- Never trim verification output with `tail` when the command may fail: a swallowed `migrate` exception left the development database half-migrated while the command chain exited 0. Check `migrate:status` (or let failures stop the chain) when verifying migrations.
- A `JsonResource` returned directly from a controller is wrapped in a `data` key by Laravel; set `public static $wrap = false` on the resource (done for `HotelResource`) or embed it manually with `response()->json([...])`.
- An assertion can pass while hiding a bug when both sides are `null` (here: `hotel.uuid` on a table without a `uuid` column). Assert against a known non-null value so the expectation itself proves the attribute exists.
- `Model::create()` drops non-fillable attributes silently: an audit column deliberately kept out of `$fillable` (so request input cannot set it) is also dropped when the controller stamps it through `create()`. Stamp such columns by direct assignment (`$model->column = ...; $model->save()`) or `forceFill()`. Factories are the opposite: they instantiate under `Model::unguarded()`, so factory definitions set any attribute.

## Open questions for the product owner

See [assumptions.md](assumptions.md) (A-1 to A-13) and the open business decisions in [prd.md](prd.md).
