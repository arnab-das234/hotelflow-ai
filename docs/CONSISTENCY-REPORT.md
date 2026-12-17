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
| Redis for queues | user / infrastructure | Decide when Redis is provisioned (assumption A-8) |
| Rust workload | user | Name a measured need, or keep decision D-2 (no Rust) |
