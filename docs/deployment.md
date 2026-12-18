# Deployment guide

**Status: nothing has been deployed.** This guide describes the intended production setup for the baseline's "Linux VPS" architecture and the steps that are verified locally. Commands marked "verified" were run in this workspace on 2026-12-17.

## Supported environments

| Environment | Purpose | Database | Notes |
|---|---|---|---|
| Local | Development | `hotelflow` and `hotelflow_test` on the developer's PostgreSQL | On a developer machine: Podman containers ([docs/local-setup-podman.md](local-setup-podman.md)); in the coding sandbox: user-local toolchain (below) |
| Staging | Integration and acceptance tests | Separate PostgreSQL instance | Not created yet |
| Production | Live hotel | PostgreSQL with automated backups | Not created yet; hosting provider is an open decision |

Local setup (verified in the sandbox): `scripts/dev/bootstrap-toolchain.sh` → `scripts/dev/pg.sh start` → `scripts/dev/setup-backend.sh` → `source scripts/dev/env.sh` → `cd backend && php artisan migrate --force`. On a developer machine with Podman: `podman compose -f deploy/dev/compose.yaml up -d`, then configure `backend/.env` per the guide.

## Build and release steps (planned)

1. **Build artifact:** `composer install --no-dev --optimize-autoloader`, build the dashboard assets, commit the compiled artifact or image.
2. **Configuration:** provide the environment variables listed in [configuration-management.md](configuration-management.md) from the secret store. `APP_ENV=production`, `APP_DEBUG=false`.
3. **Release:** put the new release in a new directory and switch the symlink, so the previous release stays intact for rollback.
4. **Migrations:** run `php artisan migrate --force` as part of the release. Migrations must be backward compatible with the previous release for the duration of a rolling switch (add columns as nullable first; remove them in a later release).
5. **Queues:** restart workers after a release with `php artisan queue:restart` so they load new code.
6. **Cache:** `php artisan config:cache`, `route:cache`, `view:cache` after the environment is in place.
7. **Health check:** confirm `/up` returns 200 and `/api/v1/health` reports `"database":"connected"` before routing traffic.

A scripted release pipeline will be added under `scripts/release/` when a hosting environment exists.

## Server layout (planned)

- Nginx: HTTPS termination; `public/` as the web root; PHP through PHP-FPM (PHP 8.5, decision D-3).
- Queue workers under a process supervisor (systemd or similar), one or more workers with `queue:work`.
- Scheduler: a cron entry running `php artisan schedule:run` every minute once scheduled tasks exist.
- Private file storage: S3-compatible bucket, not under the web root.
- Backups: nightly `pg_dump` of the database and object-storage versioning or replication, restored in a test at least quarterly.

## Health checks

| Check | Path | Meaning |
|---|---|---|
| Liveness | `GET /up` | The application booted (Laravel's built-in route). |
| Readiness | `GET /api/v1/health` | The application can query PostgreSQL; returns 503 otherwise. |

Both exist and the second is covered by tests. Load balancers should use `/up` for liveness and `/api/v1/health` for readiness.

## Rollback guidance

1. **Application rollback:** point the release symlink back to the previous release and run `php artisan queue:restart`. Safe when migrations are backward compatible (step 4 above).
2. **Migration rollback:** run `php artisan migrate:rollback --step=1` only for migrations written to be reversible and only when the data loss is accepted by the user. Dropping columns or tables that hold production data requires the user's explicit decision ([agentic-error-boundary.md](agentic-error-boundary.md)).
3. **Data recovery:** restore the latest `pg_dump` taken before the faulty release into a new database, verify it, then switch the connection. Point-in-time recovery should be enabled on the production server.
4. **After any rollback:** record what happened in [change-memory.md](change-memory.md) and in the incident notes of the deployment.

## What remains to be decided

Hosting provider and budget, staging environment, how releases are delivered (image vs. artifact), monitoring and log centralization, and backup location — all listed as open decisions in [prd.md](prd.md).
