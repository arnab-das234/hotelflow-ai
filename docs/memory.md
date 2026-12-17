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
- D-5 Money is `numeric(14,2)`; UUID primary keys; posted folio transactions are immutable and exactly-once by unique constraint.
- D-6 `/up` for liveness, `/api/v1/health` (database check) for readiness.

## Lessons

- Check the real configuration before documenting it: the first draft of the queue documentation said `sync` while Laravel 13's default is `database`.
- Verify the PHP build against the actual database driver list, not `extension_loaded()`, for statically compiled extensions.
- Quote values with spaces in `.env` (`APP_NAME="HotelFlow AI"`); unquoted spaces make the file unparsable.
- Resolving versions from primary sources (Packagist metadata, the docs repository, php.net) avoids relying on remembered version numbers, which were out of date here.

## Open questions for the product owner

See [assumptions.md](assumptions.md) (A-1 to A-10) and the open business decisions in [prd.md](prd.md).
