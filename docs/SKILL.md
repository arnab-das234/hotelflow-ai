# Project skills — repeatable workflows for agents

Each skill is a fixed sequence that has been used or defined for this repository. Follow the steps in order and report the real output of every command. General rules are in [rules.md](rules.md); conventions in [CONVENTIONS.md](CONVENTIONS.md).

## Skill 1 — Set up or repair the local environment

Use when tests fail to connect, `php` or `composer` is not found, or the repository was freshly cloned into a machine without root access.

1. `bash scripts/dev/bootstrap-toolchain.sh` — installs PHP, Composer, Rust and PostgreSQL under `.tooling/` (skips what already exists).
2. `bash scripts/dev/pg.sh start` — starts PostgreSQL and writes `.tooling/pg-connection.env`.
3. `bash scripts/dev/setup-backend.sh` — creates the `hotelflow` role and both databases, writes `backend/.env` and generates the app key. On a developer machine with Podman instead of this toolchain, follow [local-setup-podman.md](local-setup-podman.md).
4. `source scripts/dev/env.sh && cd backend && php artisan migrate --force`.
5. Verify: `php artisan test` passes and `php ../scripts/dev/smoke-auth.php` (the end-to-end auth smoke test) reports all checks OK; `curl http://127.0.0.1:8000/api/v1/health` (with `php artisan serve` running) returns `"status":"ok"`.

Stop conditions: a download fails (check network access to `dl.static-php.dev`, `getcomposer.org`, `static.rust-lang.org`, `pypi.org`) or port 5432's socket directory is unavailable. Record the failure in [change-memory.md](change-memory.md) and report; do not install software outside `.tooling/`.

## Skill 2 — Add a domain module

1. Name the requirement in [prd.md](prd.md) that needs the module and the tables it needs from the baseline's section 15.
2. Create the migration(s) in `backend/database/migrations/` following [database.md](database.md): UUID `id`, `hotel_id`, `numeric` for money, `down()` reversing `up()`.
3. Create `backend/app/Domain/<Module>/Models/<Model>.php` with `HasUuids`, an explicit `$fillable` list and `casts()`.
4. Add a persistence test under `backend/tests/Feature/Domain/<Module>/` using `RefreshDatabase`.
5. Run `php artisan migrate`, `php artisan migrate:rollback`, `php artisan migrate`, then `php artisan test` and `vendor/bin/pint --test`.
6. Update the "Current schema" section of [database.md](database.md) and add a change-memory entry.

## Skill 3 — Add an API endpoint

1. Decide the requirement, the route under `/api/v1`, and the authorization rule. If authorization depends on authentication that does not exist yet, stop and say so rather than shipping an open endpoint for non-public data.
2. Add the route to `backend/routes/api.php` with a named route.
3. Create a Form Request under `backend/app/Http/Requests/` for validation (and authorization).
4. Create the controller under `backend/app/Http/Controllers/Api/V1/`; it calls one application service or domain action and returns a JSON resource.
5. Add tests under `backend/tests/Feature/Api/V1/`: success, validation failure, and the authorization cases.
6. Run `php artisan route:list --path=api`, `php artisan test`, `vendor/bin/pint --test`.
7. Document the endpoint in [architecture.md](architecture.md) or the module's section when an API reference is added, update [error-handling.md](error-handling.md) if a new error category is introduced, and add a change-memory entry.

## Skill 4 — Add a background job

Follow [background-jobs.md](background-jobs.md): define the job's single responsibility, make it idempotent, decide the retry policy and the failure path, test both the success and the failure path, then document it in the job table of that file.

## Skill 5 — Add a migration to an existing table

1. Create a new migration; never edit one that has already been merged.
2. Keep `down()` exact. Dropping a column or table that may hold data in a shared environment is an action that requires the user's input ([agentic-error-boundary.md](agentic-error-boundary.md)).
3. Run rollback and re-migrate, run the tests, update [database.md](database.md) and the change-memory log.

## Skill 6 — Finish a stage: consistency review

1. Compare every statement in the `docs/` files with the code: file paths, table and column names, routes, commands, versions.
2. Record each agreement and each discrepancy in [CONSISTENCY-REPORT.md](CONSISTENCY-REPORT.md); fix what you can in the same change and list the rest as unresolved with an owner and a next step.
3. Append the stage summary to [change-memory.md](change-memory.md) and move durable decisions into [memory.md](memory.md).
