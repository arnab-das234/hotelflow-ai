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

## 2026-12-18 — Entry 2: sandbox recovery, Podman setup guide, Slice 2 (staff authentication)

**Task and requirement.** Execute the next planned slice and provide a localhost setup guide for a machine with Podman (no Docker). Requirement basis: FR-08 (staff registry, authentication), sections 15 and 17 of the baseline for hotel configuration groundwork.

**State at start.** The sandbox had been recycled: `.tooling/` was wiped (it is git-ignored), and git-ignored files inside `backend/` (`vendor/`, `.env`) were gone. All tracked source and documentation survived. Recovery used the persisted scripts: `scripts/dev/bootstrap-toolchain.sh` (reinstalled PHP 8.5.8, Composer 2.11.4, Rust 1.100.1, PostgreSQL 16.2), `scripts/dev/pg.sh start`, and `scripts/dev/setup-backend.sh`. The last script initially failed with `role "hotelflow" does not exist` because the wiped PostgreSQL data directory had also removed the role; the script now creates the role itself, making full recovery a three-command procedure.

**What changed.**
- `deploy/dev/compose.yaml` — Podman/Docker compose file: PostgreSQL 16 + Redis 7 containers, named volumes, healthchecks, fully qualified image names.
- `docs/local-setup-podman.md` — localhost setup guide for Podman (machine setup, compose provider, `.env` values, migrations, tests, optional PHP-in-container path, troubleshooting table).
- `backend/` — Sanctum 4.5 installed (`composer require laravel/sanctum`, `php artisan install:api`); migration `2026_12_18_000001_add_staff_fields_to_users_table` (uuid, hotel_id FK, role, is_active, `(hotel_id, role)` index); `App\Domain\Staff\StaffRole` enum; `User` model with `HasApiTokens`, `HasUniqueIds` for the external `uuid`, role/active casts; `HotelFactory` and `UserFactory` updates; `LoginRequest` (validation, failed-attempt lockout via RateLimiter, `auth()->once()`); `LoginController`, `LogoutController`, `MeController`; `StaffResource`, `HotelResource`; routes under `/api/v1/auth/*`; auth rate limiter in `AppServiceProvider`.
- `backend/tests/` — `LoginTest` (7 cases), `SessionTest` (3 cases), `StaffRoleTest` (2 cases); skeleton example tests were already removed in Entry 1.
- `scripts/dev/smoke-auth.php` — end-to-end auth smoke test through the real HTTP kernel.
- Docs updated: `database.md` (users staff fields, personal_access_tokens, D-7), `error-handling.md` (implemented auth behaviours and error codes), `architecture.md` (D-7, component table), `CONSISTENCY-REPORT.md` (second check, C-7 to C-9), `AGENTS.md`, `deployment.md`, `SKILL.md` (Podman guide links), `assumptions.md`, `memory.md` (lessons).

**What was verified.**
- `php artisan test` → 16 passed, 62 assertions (runs on PostgreSQL `hotelflow_test`).
- `vendor/bin/pint --test` → PASS, 45 files.
- `php artisan migrate:rollback --step=1` and re-`migrate` for the staff-fields migration → both clean.
- `php ../scripts/dev/smoke-auth.php` → 7/7 checks OK (wrong password 422, login 200 with role/uuid/hotel in the payload, me 200, logout 200, me with revoked token 401, health 200).
- `php artisan route:list --path=api` → the four documented routes.
- Not verified: Podman itself (no Podman in this sandbox — the guide's commands follow Podman documentation conventions and must be run on the user's machine); Redis is not used by any code yet.

**Decisions.** D-7 in [architecture.md](architecture.md): framework-managed auth tables keep integer keys; `users.uuid` is the external identifier; no auto-increment id is exposed in API responses. Login uses `auth()->once()` (no session write) because the API is token-based. `LogoutController` only revokes database-backed tokens (defensive against `TransientToken`).

**Problems and resolutions.**
- Factory resolution: `Hotel` lives in `App\Domain\Hotel\Models`, so Laravel's guessed factory name was wrong twice (`Database\Factories\Domain\Hotel\Models\HotelFactory`, then `App\Hotel`). Fixed with `newFactory()` on the model and `protected $model` on the factory.
- `HasUniqueIds` does nothing until `$usesUniqueIds = true`; plain `HasUuids` sets it through its own initializer, but a custom `uniqueIds()` needs `initializeHasUniqueIds()`. Diagnosed by reading the framework source, not by trial and error.
- Logout returned 500 in-process (`TransientToken::delete()`) and `/me` still succeeded after token deletion: `RequestGuard` caches both the resolved user and the request it was created with, so multiple requests in one PHP process reuse the first result. Under PHP-FPM each request is a fresh process, so this is a test-harness artifact — but the smoke script and any long-running runtime must call `Auth::forgetGuards()` per request. The smoke script flushes guards before every request; the test comments explain it.
- The login rate limiter persists counters in the database cache store across process restarts; the smoke script clears its own key before running so repeated runs are independent.
- PHPUnit 12 fails when a configured test directory is missing; the empty `tests/Unit/` was lost in the recycle and recreated (now occupied by a real test).
- Forward-migration defect found and fixed during final verification: the staff-fields migration first declared `uuid`, `hotel_id` and `role` as NOT NULL, which works only on an empty `users` table — re-applying it to the development database (one fixture row) failed with a not-null violation, and a `tail -1` in the verification chain had swallowed that failure earlier. The migration now adds the columns nullable and backfills `uuid` with `gen_random_uuid()`; `StaffResource` handles a null hotel. Verified: migrate on the non-empty table, rollback and re-migrate, all 16 tests, the 7/7 smoke run and Pint.

**Open items and assumptions.** A-8 updated (Redis now available as a Podman container, not yet used by code). New: C-9 and C-10 in the consistency report (Sanctum stateful domains and cache store to document when the SPA integration is designed; migration nullability fix). Still unconfirmed by the product owner: A-1 to A-10, C-1, C-5.

**Next step.** Slice 3 — first authorized resource: `GET /api/v1/hotels/current` (and `PATCH` for administrators) built on the authenticated staff user's `hotel_id`, introducing a Hotel policy (administrator/manager can update; all staff can read) plus the tenant-scoping helper that later endpoints will reuse. Tests: read for all roles, update forbidden for receptionist, unauthenticated 401, validation failure on PATCH.

## 2026-12-18 — Entry 3: project archive for localhost delivery, verified from scratch

**Task and requirement.** "Download this full project and set it up in localhost" — package the complete repository (with Podman, not Docker, on the user's machine) into downloadable archives and prove the setup works from those exact files.

**What changed.**
- Root `README.md` added: project overview, current status, Podman quick start, documentation map, repository layout (the repository previously had no top-level entry point).
- `download/hotelflow-ai-2026-12-18.tar.gz` (819 KB, 633 entries) and `download/hotelflow-ai-2026-12-18.zip` (959 KB): full working tree including git history, excluding `.tooling/`, `backend/vendor/`, `backend/.env` and the root `.env` (sandbox artifact), `upload/`, `download/`, `skills/`, logs. Sandbox-only; `scripts/dev/verify-archive.sh` is intentionally not in the archive (it hardcodes sandbox paths).
- `download/SETUP-README.md`: what the archives contain, prerequisites (Podman, compose provider, host PHP), the seven-command quick start, and what was verified.
- `scripts/dev/verify-archive.sh`: extracts the shipped archive into a clean directory, creates a throwaway database, installs with its own `.env`, and runs migrate, tests, smoke and Pint, dropping the database on exit.

**What was verified.** The archive itself installs from scratch: extract → fresh database `hotelflow_verify` → `composer install` → `key:generate` → `migrate` (all migrations applied) → `php artisan test` (16 passed, 62 assertions) → `scripts/dev/smoke-auth.php` (7/7 checks) → `pint --test` (45 files PASS). Cleanup confirmed: the verify database was dropped afterwards. The main working tree was re-checked before packaging: 16 tests green.

**Problems and resolutions.**
- First verification run failed at `php artisan key:generate` because the script ran it before `composer install` (no vendor yet) — steps reordered; the guide's published order was already correct.
- The guide's `DB_HOST=127.0.0.1` is correct for Podman (published port) but the sandbox PostgreSQL listens only on its Unix socket, so the verify script uses the socket path with a comment explaining the difference. TCP refusal in the sandbox is environmental, not a defect.

**Open items and assumptions.** Unchanged from Entry 2. Note for the user: the Podman commands in the guide and quick start follow Podman conventions but were necessarily executed with the sandbox's socket-based PostgreSQL; run them on the Podman machine and report any deviation.

**Next step.** Slice 3 — the first authorized resource (see Entry 2's next step for the full plan).

## 2026-12-18 — Entry 4: Slice 3 — hotel profile endpoints (GET/PATCH /api/v1/hotels/current)

**Task and requirement.** The planned Slice 3: the first role-protected resource, per FR-01 — `GET /api/v1/hotels/current` (any staff role) and `PATCH /api/v1/hotels/current` (administrator and manager only), built on the tenant-scoping helper.

**What changed.**
- `app/Application/Actions/Tenant/ResolveCurrentHotel.php` — the tenant-scoping seam (R9): resolves the authenticated user's hotel (or null). Future hotel-scoped endpoints reuse it instead of assuming a single hotel.
- `app/Policies/HotelPolicy.php` — `view` requires same-hotel membership; `update` additionally requires administrator or manager. Discovered by convention for the `Hotel` model.
- `app/Http/Requests/Api/V1/Hotels/UpdateCurrentHotelRequest.php` — partial-update rules: `sometimes` everywhere, NOT NULL columns required when present, GSTIN by official shape (`\d{2}[A-Z0-9]{13}`), 3-character uppercase currency, `timezone` rule, column length limits. `settings` (jsonb) deliberately excluded (A-12).
- `app/Http/Controllers/Api/V1/Hotels/ShowCurrentHotelController.php` and `UpdateCurrentHotelController.php` — resolve current hotel, 403 when the account has none, `Gate::authorize(...)` with the policy, return `HotelResource` ($wrap = false).
- `routes/api.php` — both routes in the `auth:sanctum` group, named `hotels.current` / `hotels.current.update`.
- `tests/Feature/Api/V1/Hotels/CurrentHotelTest.php` — 9 tests: 401 for GET and PATCH, all five roles read, role matrix for update, unassigned-hotel 403, validation 422, partial update leaves untouched fields, the endpoint serves the caller's own hotel when two exist.
- `HotelResource.php` — returned `$this->uuid` although `hotels` has no uuid column; now exposes the UUID primary key `id` as `uuid`, and sets `public static $wrap = false` (D-8). `SessionTest` expectation corrected accordingly.

**Environment recovery (recycle).** This turn's sandbox recycle also wiped `backend/vendor/` and `backend/.env`, which `setup-backend.sh` did not restore — it failed at `php artisan key:generate`. The script now runs `composer install` when `vendor/` is missing. Recovery completed: 16 pre-existing tests green before the slice started.

**What was verified.** `php artisan test` — 25 passed, 127 assertions (16 pre-existing + 9 new). `vendor/bin/pint --test` — PASS, 51 files. `php artisan route:list --path=api` — both routes registered under `/api/v1` with names. Failure-first honesty: the first run had 3 failures (the `data` wrapper and the null `uuid`), fixed in the same change and re-verified.

**Open items and assumptions.** A-11 (GSTIN shape-only validation, checksum deferred) and A-12 (settings not PATCH-writable yet) added; D-8 added to architecture.md and memory.md. CONSISTENCY-REPORT will be reconciled at stage end.

**Next step.** Slice 4 — guest registry (FR-02): `guests` table (hotel_id, names, phone, email, identity-document reference, consent flags) with hotel-scoped `GET` list and `POST` create endpoints for receptionist+ roles, reusing `ResolveCurrentHotel`.

## 2026-12-30 — Entry 5: repository published to GitHub

**Task and requirement.** "Commit and push to a git repo https://github.com/arnab-das234" — publish the local working tree as a real GitHub repository under the owner's account.

**What changed.**
- Pre-publish audit: the root `.env` (sandbox-only `DATABASE_URL` line, no secrets), `upload/` scratch material and the regenerable `download/*.zip` / `download/*.tar.gz` archives were untracked (kept on disk); `.gitignore` extended accordingly. Commit `e20e671` — the repo pushed to GitHub now contains no environment files, no session scratch and no binary archives.
- `origin` remote added: `https://github.com/arnab-das234/hotelflow-ai.git`.
- `download/hotelflow-ai-main.bundle` — complete-history git bundle (2.2 MB) generated as an offline fallback before credentials were available; stays untracked.
- The GitHub repository itself was created by the owner (public, empty, default branch `main`) and is not a sandbox artifact.

**What was verified.** Push of `main` succeeded (`* [new branch] main -> main`, upstream tracking set). Local HEAD `72add561` equals the remote `refs/heads/main` SHA; working tree clean; 8 commits total. The pushed tree is GitHub-safe: 125 tracked files, `.env`/`vendor/`/archives ignored.

**Security handling.** The owner supplied a classic PAT (scopes `repo, workflow, project`) pasted in chat. It was decoded into a shell environment variable and passed to git only as a transient HTTP `Authorization` header — never written to any file, `.git/config`, the remote URL or command output. Since the token was exposed in chat, the owner should revoke it at GitHub → Settings → Developer settings after use.

**Problems and resolutions.** Shell environment variables do not persist between separate sandbox command invocations, which first produced a `Bad credentials` API response (empty token) — every authenticated command re-derives the token in the same invocation. Repo creation via API returned `name already exists` because the owner had already created the repository manually; creation was skipped in favour of verification (empty, size 0) before pushing. Unauthenticated GitHub API calls from this IP hit rate limits, so remote verification used `git ls-remote` (SHA comparison) instead.

**Open items and assumptions.** Unchanged from Entry 4 (A-1 to A-12, C-1 to C-10). New operational fact: the canonical remote is now `https://github.com/arnab-das234/hotelflow-ai.git` (public).

**Next step.** Slice 4 — guest registry (see Entry 4's next step for the full plan).

## 2026-12-30 — Entry 6: Slice 4 — guest registry (GET/POST /api/v1/guests)

**Task and requirement.** "Now do the first phase development" — continue the planned slices. Requirement basis: FR-02 (guest management: registration, returning-guest lookup, profiles, WhatsApp contact, consent); the slice planned at the end of Entries 2 and 4.

**State at start.** The sandbox had been recycled again (`.tooling/`, `backend/vendor/`, `backend/.env`, PostgreSQL data wiped). Recovery ran `bootstrap-toolchain.sh` (PHP 8.5.8, Composer 2.11.4, cargo 1.101.0), `pg.sh start` and `setup-backend.sh`; the documented three-command procedure worked as recorded in memory.md. The pre-existing baseline was re-verified first: 25 tests, 127 assertions green before any guest code was written. The repository is now also published on GitHub (Entry 5).

**What changed.**
- `backend/database/migrations/2026_12_30_000001_create_guests_table.php` — `guests`: uuid primary key, `hotel_id` FK → `hotels.id` (R9), `full_name`, required `phone` varchar(32), nullable `email` / `whatsapp_number` / `identity_document_type` (32) / `identity_document_reference` (64), `whatsapp_consent` boolean, `whatsapp_consent_at`, nullable `created_by` FK → `users.uuid` `ON DELETE SET NULL`, timestamps. Indexes `(hotel_id, phone)` and `(hotel_id, full_name)`. Phone is deliberately not unique (A-13); document types are free-form until the accepted-types configuration is confirmed.
- `backend/app/Domain/Guest/Models/Guest.php` — `HasUuids`, casts, `hotel()` and `creator()` relations; `created_by` kept out of `$fillable` (stamped by the controller, never request input).
- `backend/database/factories/GuestFactory.php` — Indian-shape phone, `withWhatsappConsent()` and `withIdentityDocument()` states.
- `backend/app/Policies/GuestPolicy.php` — `viewAny`/`create` for administrator, manager, receptionist of an assigned hotel (the front-desk registry; department staff work tasks, the accountant works folios).
- `backend/app/Http/Requests/Api/V1/Guests/CreateGuestRequest.php` — required name, phone with a loose plausibility regex (starts with digit/plus, then digits, spaces, dashes, brackets), nullable email/whatsapp/document fields, boolean `whatsapp_consent`.
- `backend/app/Http/Controllers/Api/V1/Guests/ListGuestsController.php` — paginated registry of the resolved current hotel; `per_page` clamped 1-100 (default 15), `filter[search]` as case-insensitive partial match on name/phone/email (`ilike`) serving the returning-guest lookup; 403 for unassigned accounts via `ResolveCurrentHotel` + `Gate::authorize`.
- `backend/app/Http/Controllers/Api/V1/Guests/CreateGuestController.php` — creates the guest in the caller's hotel, stamps `whatsapp_consent_at` and `created_by` server-side, returns 201.
- `backend/app/Http/Resources/Api/V1/GuestResource.php` — `$wrap = false` (D-8), exposes the UUID primary key as `uuid`, `hotel_uuid`, `created_by_uuid`.
- `backend/routes/api.php` — `GET guests` (`guests.index`) and `POST guests` (`guests.store`) inside the `auth:sanctum` group.
- Tests: `backend/tests/Feature/Api/V1/Guests/GuestsTest.php` (13 tests: 401 unauthenticated for both endpoints, role matrix for list and create, unassigned-hotel 403, validation 422, tenant scoping on create and list, search, pagination, consent timestamp stamping, `created_by` cannot be spoofed through the payload) and `backend/tests/Feature/Domain/Guest/GuestTest.php` (3 tests: uuid key, hotel/creator relations, consent cast).
- Docs updated: `database.md` (guests table section), `error-handling.md` (guest endpoint behaviours), `architecture.md` (component table + module layout), `assumptions.md` (A-13), `memory.md` (mass-assignment lesson).

**What was verified.**
- `php artisan migrate --force`, `migrate:rollback --step=1`, re-`migrate` — all clean (R14); schema inspected through `psql` (13 columns, both composite indexes, both FK constraints as designed, `created_by` → `users(uuid) ON DELETE SET NULL`).
- `php artisan test` → **41 passed, 207 assertions** (25 pre-existing + 16 new).
- `vendor/bin/pint --test` → PASS, 61 files (one auto-fixed `ordered_imports` issue in `routes/api.php`).
- `php artisan route:list --path=api` → all eight documented routes registered.
- Failure-first honesty: the first full run had 3 failures — the controller stamped `created_by` through `Guest::create()`, which silently dropped the non-fillable column (fixed with explicit attribute assignment); one list test asserted a created-at ordering that two same-microsecond inserts do not guarantee (rewritten to an order-insensitive canonical comparison); the domain relation test paired a guest and a staff member from two different factory hotels (fixed by creating the guest in the staff member's hotel). All re-verified green afterwards.
- Not verified: the WhatsApp integration, OCR, stays/folios (not built); production deployment.

**Decisions.** Registry roles for read and write are the same three (administrator, manager, receptionist) — the accountant and department staff do not use the registry; recorded in the policy docblock and error-handling.md. `created_by` references `users.uuid` (the external identifier, CONVENTIONS.md) rather than the internal integer key. Phone not unique per hotel (A-13). Soft-delete column deferred until a removal flow is specified (docs describe code as it is, R18).

**Open items and assumptions.** A-13 added. Unchanged otherwise: A-1 to A-12, C-1 to C-10 still awaiting product-owner confirmation; CONSISTENCY-REPORT reconciliation still deferred to stage end (per Entry 4).

**Next step.** Slice 5 — returning-guest resolution + reservation groundwork (FR-02/FR-05): `GET /api/v1/guests/{guest}` (single profile, same registry roles) and the `guest_consents` audit table once WhatsApp communication design starts; or, per the baseline's phase-2 order, rooms and room types (FR-05) so reservations can reference them. To be picked at the start of the next slice. *(Numbering note, corrected in Entry 7: rooms and reservations are FR-04; FR-05 is WhatsApp.)*

## 2026-12-31 — Entry 7: Slice 5 — room inventory groundwork (room-types, rooms) and the guest profile endpoint

**Task and requirement.** "Proceed" — continue the planned slices per Entry 6's next step. Requirement basis: FR-04 (reservations and rooms) groundwork — the room inventory that the reservation flow will reference — plus FR-02 completion with the single guest-profile endpoint. Entry 6's next step labeled rooms "FR-05"; the PRD numbers rooms FR-04 and WhatsApp FR-05, so the labels in that entry were corrected in place.

**State at start.** The sandbox had been recycled again (`.tooling/`, `backend/vendor/`, `backend/.env`, PostgreSQL data wiped). The documented three-command recovery (`bootstrap-toolchain.sh` → `pg.sh start` → `setup-backend.sh`) restored everything and the pre-existing baseline was re-verified first: 41 tests, 207 assertions green. Ten guest files showed mode-only diffs (`644`→`755`, zero content changes) from the sandbox restore; modes were restored before any work.

**What changed.**
- `backend/database/migrations/2026_12_31_000001_create_room_types_table.php` — `room_types`: uuid primary key, `hotel_id` FK (R9), `name` varchar(120) with `unique (hotel_id, name)` (duplicate category names are a setup error), nullable `description` text, `max_occupancy` smallint default 2 (total guests; the adults/children split belongs to the reservation flow), `base_rate` numeric(14,2) (D-5; the nightly rack rate until tariff plans arrive, assumption A-14), `is_active` boolean default true (retired categories stay visible but leave booking picks).
- `backend/database/migrations/2026_12_31_000002_create_rooms_table.php` — `rooms`: uuid primary key, `hotel_id` FK, `room_type_id` FK → `room_types.id`, `room_number` varchar(16) with `unique (hotel_id, room_number)` (database constraint as the hard guarantee), nullable `floor` varchar(32) (a label until the floors configuration feature defines its own table, assumption A-15), `status` varchar(32) default `available` validated by the `App\Domain\Room\RoomStatus` enum. Indexes `(hotel_id, status)` for dashboard lists and `(hotel_id, room_type_id)` for the availability queries reservations will run.
- `backend/app/Domain/Room/RoomStatus.php` — `available` / `cleaning` / `maintenance` (FR-04 "cleaning status, maintenance blocking"). Occupancy is deliberately not a state: it derives from an active stay once the stay module exists (assumption A-15).
- Models `RoomType` and `Room` (`App\Domain\Room\Models`, `HasUuids`, `decimal:2` on `base_rate` so money stays an exact string); factories `RoomTypeFactory` (unique category names, `inactive()` state) and `RoomFactory` (the category is created first so a room never lands in two different factory hotels — the Entry 6 lesson — plus an explicit `inHotel(Hotel)` state and `cleaning()` / `underMaintenance()` states).
- Policies `RoomTypePolicy` / `RoomPolicy`: `viewAny` for administrator, manager, receptionist (the front desk reads the inventory — the receptionist assigns rooms at check-in); `create` for administrator and manager only, matching `HotelPolicy::update` (room setup is hotel configuration). Department staff and the accountant use neither.
- Requests `CreateRoomTypeRequest` / `CreateRoomRequest`: scoped `exists` on `room_type_id` (a category of another hotel is an invalid selection → 422, not a foreign-key surprise), scoped `unique` on the category name and the room number (422, with the database indexes as the hard guarantee), `base_rate` non-negative within numeric(14,2), `status` via `Rule::enum`. For a staff account without an assigned hotel the scoped rules are skipped so that path renders as the controller's 403.
- Controllers `ListRoomTypesController`, `CreateRoomTypeController`, `ListRoomsController`, `CreateRoomController` — tenant scope via `ResolveCurrentHotel`, `Gate::authorize`, paginated lists (`per_page` clamped 1-100), room filters `filter[status]` (unknown values ignored, not erroring) and `filter[room_type]`, rooms ordered by label; `is_active` and `status` are stamped server-side so responses always reflect the defaults. `ShowGuestController` — the single guest profile (FR-02): a guest of another hotel renders 404 (out-of-scope identifiers do not reveal existence) while a same-hotel guest without the registry capability renders 403; `GuestPolicy::view` added.
- Resources `RoomTypeResource` / `RoomResource` (`$wrap = false`, D-8; `uuid`, `hotel_uuid`, `room_type_uuid`; `base_rate` as the exact decimal string, `status` as the enum value). Routes: `guests.show`, `room-types.index` / `room-types.store`, `rooms.index` / `rooms.store` inside the `auth:sanctum` group.
- Tests: `GuestsShowTest` (6: unauthenticated 401, role matrix, other-hotel 404, unknown id 404, unassigned 403), `RoomTypesTest` (14: 401s, reader roles, department staff/accountant 403, configuration roles create, receptionist 403, `is_active` default, unassigned 403, validation, per-hotel unique name — same name in another hotel allowed, tenant scoping, list scoping, pagination), `RoomsTest` (15: the same matrix plus the foreign `room_type_id` 422, duplicate room number 422, `filter[status]` incl. unknown-value behaviour, `filter[room_type]`, status spoofing 422 with a known state accepted), `Feature/Domain/Room/RoomTest` (7: uuid keys, relations both ways, enum cast round-trip, `base_rate` exact decimal string, `max_occupancy`/`is_active` casts).
- Docs updated: `database.md` (room_types/rooms sections + the stale "Today" line that still omitted `guests`), `error-handling.md` (five endpoint behaviours), `architecture.md` (module layout), `assumptions.md` (A-14, A-15), `CONVENTIONS.md` (implemented-today), `README.md` (status bullet, test count).

**What was verified.**
- `migrate` → `migrate:rollback --step=2` → re-`migrate`, all clean (R14); `pg_indexes` inspected: `room_types_hotel_id_name_unique`, `rooms_hotel_id_room_number_unique`, `rooms_hotel_id_status_index`, `rooms_hotel_id_room_type_id_index`, plus the pkey indexes; information_schema confirms the columns and nullability as designed.
- `php artisan test` → **83 passed, 385 assertions** (41 pre-existing + 42 new), green on the first full run this slice.
- `vendor/bin/pint` → one auto-fix (unused import in `RoomTypePolicy`), then `pint --test` PASS on 83 files; suite re-run green after the fix.
- `route:list` shows all 13 documented routes including `guests.show`, `room-types.index/store`, `rooms.index/store`.
- Not verified: reservations, stays, occupancy derivation, tariff plans, housekeeping flows (not built); production deployment.

**Decisions.** Room setup is configuration (administrator + manager create; receptionist read-only — the front desk consumes the inventory, it does not extend it), recorded in the policy docblocks and error-handling.md. `RoomStatus` has exactly the three FR-04 states; occupancy is derived from stays later (A-15). `base_rate` is the rack rate (A-14). Guest-show cross-tenant is 404 while same-tenant missing capability is 403. Room numbers are unique per hotel as a hard database constraint (unlike guest phones, A-13 — a room label is a physical fact, a phone is shared by people).

**Open items and assumptions.** A-14 and A-15 added. Unchanged: A-1 to A-13, C-1 to C-10 awaiting product-owner confirmation; CONSISTENCY-REPORT reconciliation still deferred to stage end (per Entry 4).

**Next step.** Slice 6 — reservations (FR-04): a `reservations` table (`hotel_id`, `guest_id` → `guests`, `room_type_id` → `room_types`, date range, status enum with walk-in and booking), `GET`/`POST /api/v1/reservations` for the front-office roles, and the room-allocation step left to the stay/check-in module. Alternatively `PATCH /api/v1/guests/{guest}` first if the dashboard needs profile editing sooner. To be picked at the start of the next slice.

## 2026-12-31 — Entry 8: demo seeders, local-run configuration and the login-guard fix

**Task and requirement.** "Proceed and make full migration and data seeding according to the progress of the project, I will run it my local, so need full configuration" — everything a fresh clone needs to go from zero to a running, seeded API on the developer's own machine (Podman path per docs/local-setup-podman.md).

**State at start.** The sandbox had been recycled again; the three-command recovery (`bootstrap-toolchain.sh` → `pg.sh start` → `setup-backend.sh`) restored the toolchain. Slice 5 was already committed and pushed (Entry 7, `f53b56a`); 32 tracked files showed mode-only diffs (`644`→`755`, zero content changes) from the sandbox restore and were restored before any work. Baseline re-verified: 83 tests, 385 assertions green.

**What changed.**
- `backend/database/seeders/HotelSeeder.php` — the demo hotel "Sea Breeze Inn" (Kolkata; same shape as the PRD persona) plus one staff account per `StaffRole` with public constants `DEMO_PASSWORD` and `RECEPTIONIST_EMAIL` so other code derives demo credentials from a single list. Re-runnable via `firstOrCreate` on hotel name+city and unique email; `email_verified_at` is force-filled (not fillable by design).
- `backend/database/seeders/RoomInventorySeeder.php` — five deterministic room categories (Standard Twin ₹3,200 → Executive Suite ₹9,500, INR strings per D-5) and 34 rooms across floors 1-4 built from `[first, last, floor]` ranges; rooms 306/402 start `cleaning`, 404 `maintenance` so the status filters and the future housekeeping board have data to show. Re-runnable on the `(hotel_id, name)` and `(hotel_id, room_number)` unique keys.
- `backend/database/seeders/GuestSeeder.php` — ten fixed guest profiles (Indian names, +91 phones), five with identity documents (Aadhaar 12-digit groups, PAN, Driving Licence), four with WhatsApp consent (`whatsapp_number` stored only when consented, per FR-02), `created_by` stamped to the demo receptionist via `forceFill` (the column is deliberately non-fillable; the API flow stamps it server-side — the seeder is the trusted author). Keyed on `(hotel_id, phone)` — phones stay non-unique per A-13.
- `backend/database/seeders/DatabaseSeeder.php` — production guard (RuntimeException when `APP_ENV=production`: a real hotel system must never contain predictable staff logins), ordered `call()`, and a closing summary (row counts, hotel uuid, a copy-pasteable login curl). Fixed a console-formatting pitfall found on the first run: a trailing backslash in an `info()` line escapes Symfony's closing style tag and prints `</info>` literally.
- `scripts/dev/smoke-seed.php` — new smoke script, same pattern as `smoke-auth.php`: boots the HTTP kernel, verifies the seeded counts (1 hotel, 5 staff, 5 categories, 34 rooms, 10 guests), logs in as the demo receptionist and walks registry search ("Arjun"), the profile endpoint (404 for an unknown uuid, audit trail present), `filter[status]` / `filter[room_type]`, and spot-checks the role matrix (accountant and department staff 403 on the registry). Exits non-zero on any mismatch so it can gate local setup.
- `backend/app/Http/Requests/Api/V1/Auth/LoginRequest.php` — **bug fix**: `authenticate()` called `auth()->once()` on the ambient default guard. The `Authenticate` middleware re-points the process-wide default at the sanctum RequestGuard (`AuthManager::shouldUse`) after any token-authenticated request, and a RequestGuard has no `once()` — so inside any long-running worker (Octane, persistent servers, the smoke script itself) the first login after a token-authenticated request died with `BadMethodCallException: Method Illuminate\Auth\RequestGuard::once does not exist` (500). The guard is now resolved by name (`auth()->guard('web')`). Found via the smoke script, not invented: the second login in one process returned 500 and the captured body showed the exception.
- `backend/tests/Feature/Api/V1/Auth/LoginTest.php` — regression test `test_login_still_works_after_a_token_authenticated_request_in_the_same_process`: `GET /api/v1/auth/me` with a bearer token, then a login must still succeed. Verified failure-first: with the old `LoginRequest` restored the test fails (500), with the fix it passes.
- `backend/database/factories/RoomTypeFactory.php` — flake fix: `fake()->unique()->randomElement()` over eight base names throws faker's `OverflowException` once a process has created more than eight categories — the cause of the intermittent "configuration roles can create room types" failure observed earlier this session (failed once in a full run, passed in isolation and in the two following full runs). Names now carry a `unique()->numerify('####')` suffix (10,000-combination pool) so the base-name element no longer carries uniqueness. `GuestFactory::withIdentityDocument` also corrected: Aadhaar references are 12 digits, not 16 (no test depended on the old shape).
- Docs updated: `README.md` (quick start gains `db:seed`, test count 84, demo-login pointer; status bullet gains the seeders and `smoke-seed.php`; scripts list), `database.md` (new "Seeding (development demo data)" section: what runs, re-runnability, deterministic records, demo logins, production refusal, seeder/factory separation), `local-setup-podman.md` (section 4 gains `db:seed`, re-seed notes and the demo-login matrix per role with what each can do today; section 5 gains both smoke scripts and the 84-test count; section 7 gains `migrate:fresh --seed` / re-seed rows).

**What was verified.**
- `php artisan migrate:fresh --seed` → clean; counts confirmed 1 hotel / 5 staff / 5 room_types / 34 rooms / 10 guests (31 available, 2 cleaning, 1 maintenance).
- `php artisan db:seed` re-run on the seeded database → identical counts, no constraint errors (idempotency proven).
- `scripts/dev/smoke-seed.php` → ALL CHECKS PASSED (19 checks: counts, login, hotel name in the login response, registry total, search, profile, unknown uuid 404, category list, inventory total, both status filters, room-type filter on the 12 demo twins, accountant and department staff 403).
- `php artisan test` → **84 passed, 385→387 assertions**, three consecutive full runs green after the factory flake fix.
- `vendor/bin/pint` → PASS on all touched files.
- Not verified: Redis-backed queue (not installed), Octane itself (not installed) — the guard fix targets the same execution model but was proven through the in-process smoke script; production deployment.

**Decisions.** Demo data is deterministic, not faker-generated, so docs can reference exact records (hotel name, room numbers, guest names/phones). Seeders are re-runnable (`firstOrCreate` on natural keys) instead of requiring `migrate:fresh` for every top-up. `DatabaseSeeder` refuses production outright — demo credentials must never reach a real hotel. `created_by`/`email_verified_at` are force-filled in seeders because the columns stay non-fillable by design (mass-assignment protection holds everywhere, including trusted code paths). The login guard fix pins `web` explicitly rather than adding `once()` support to another guard: staff login is a web-provider concern by configuration.

**Open items and assumptions.** No new A/C items. Unchanged: A-1 to A-15, C-1 to C-10 awaiting product-owner confirmation; C-1 (composer `^8.3` vs PHP 8.5) still open. CONSISTENCY-REPORT reconciliation still deferred to stage end (per Entry 4).

**Next step.** Slice 6 — reservations (FR-04): a `reservations` table (`hotel_id`, `guest_id` → `guests`, `room_type_id` → `room_types`, date range, status enum with walk-in and booking), `GET`/`POST /api/v1/reservations` for the front-office roles, and the room-allocation step left to the stay/check-in module. Alternatively `PATCH /api/v1/guests/{guest}` first if the dashboard needs profile editing sooner. To be picked at the start of the next slice.

## 2026-12-31 — Entry 9: Slice 6 — reservation groundwork (GET/POST/GET /api/v1/reservations)

**Task and requirement.** "Proceed for Next flow" — continue the planned slices per Entry 8's next step. Requirement basis: FR-04 (reservations and rooms) — the booking record that check-in, folios and invoices will attach to. Entry 8's next step offered reservations or `PATCH /api/v1/guests/{guest}`; reservations were taken because they unblock the stay module, the next stage in the baseline's phase-2 order (Guest and front office).

**State at start.** The sandbox kept `.tooling/`, `backend/vendor/` and the PostgreSQL data from Entry 8 (only the postgres *process* needed restarting — `pg.sh start` re-attaches to the existing data directory). Tree clean at Entry 8's `db35bb6`; baseline re-verified first: 84 tests, 387 assertions green.

**What changed.**
- `backend/database/migrations/2026_12_31_000003_create_reservations_table.php` — `reservations`: uuid primary key, `hotel_id` FK (R9), `guest_id` FK → `guests.id` (restrictive: deleting a guest who still has reservations fails instead of orphaning history — a reservation without its guest is not a meaningful record), `room_type_id` FK → `room_types.id` (the category, never the physical room: allocation happens at check-in, so a booking stays valid while rooms move between categories), `check_in_date`/`check_out_date` dates, `adults`/`children` smallints (the split `max_occupancy` deliberately does not carry), `source` varchar(32) default `booking` (FR-04 "Reservations, walk-ins"), `status` varchar(32) default `confirmed`, `nightly_rate` numeric(14,2) nullable, nullable `notes` text, `created_by` FK → `users.uuid` `ON DELETE SET NULL`. Indexes `(hotel_id, status)`, `(hotel_id, guest_id)`, `(hotel_id, room_type_id)`, `(hotel_id, check_in_date)`.
- `backend/app/Domain/Reservation/ReservationStatus.php` — `confirmed` / `cancelled`. Deliberately absent: checked-in, completed, no-show — those describe the stay, not the booking, and are added by the stay module (same reasoning as A-15); cancellation rules are a product decision (new assumption A-16).
- `backend/app/Domain/Reservation/ReservationSource.php` — `booking` / `walk_in`: where the reservation came from, not how it prices.
- `backend/app/Domain/Reservation/Models/Reservation.php` — `HasUuids`, casts (`date:Y-m-d` on both dates so calendar days serialize without time leakage, `decimal:2` on `nightly_rate` per D-5, enums on `source`/`status`), relations `hotel`/`guest`/`roomType`/`creator`, and `nights()` (the unit folio posting will multiply).
- `backend/database/factories/ReservationFactory.php` — the guest is the anchor: the reservation lands in the guest's hotel and the category is created in that same hotel (the Entry 6 relation-pairing lesson applied to three references at once); `check_out_date` derives from `check_in_date` so the window is always consistent; `inHotel(Hotel)` (guest + category in the given hotel), `cancelled()` and `walkIn()` states.
- `backend/app/Policies/ReservationPolicy.php` — `viewAny`/`view`/`create` for administrator, manager, receptionist of an assigned hotel (PRD role table: "Receptionist: ... manage reservations ..."); department staff and the accountant use neither.
- `backend/app/Http/Requests/Api/V1/Reservations/CreateReservationRequest.php` — required uuid references scoped to the caller's hotel (out-of-hotel guest or category → 422, not a foreign-key surprise), `check_in_date` `after_or_equal:today`, `check_out_date` `after:check_in_date` (a stay spans at least one night; custom message), `adults` >= 1, cross-field occupancy rule `adults + children <= room_types.max_occupancy` via `withValidator` `after()` hook (skipped when the references themselves failed so the 422 carries the real cause; error lands on `adults`), enum-validated `source`/`status`, non-negative `nightly_rate`, `notes` <= 2000. Documented nuance: the past-date rule compares against application UTC while the hotel works in Asia/Kolkata (A-9); because Kolkata runs ahead of UTC the rule can only be more permissive than the hotel's own today, never stricter.
- Controllers `ListReservationsController` (soonest arrivals first, order keys `check_in_date → guest_id → id` so no ordering depends on `created_at` — the Entry 6 lesson; eager-loaded guest/category summaries, no N+1; `filter[status]` unknown values ignored, `filter[guest]`, `filter[room_type]`; `per_page` clamped 1-100), `CreateReservationController` (tenant scope + `created_by` from server state; `source`/`status` default to booking/confirmed; `nightly_rate` defaults to a snapshot of the category's `base_rate` when omitted — a later rack-rate change can never re-price an existing booking, which keeps folio pricing exactly once), `ShowReservationController` (cross-hotel 404, same-hotel missing capability 403 — the guests.show pattern).
- `backend/app/Http/Resources/Api/V1/ReservationResource.php` — `$wrap = false` (D-8), `uuid`/`guest_uuid`/`room_type_uuid`/`created_by_uuid`, dates as calendar days, `nights` computed, `nightly_rate` exact string, and inline `guest`/`room_type` summaries via `whenLoaded` (list and show always load them).
- `backend/routes/api.php` — `reservations.index`, `reservations.store`, `reservations.show` inside the `auth:sanctum` group (16 routes total).
- Demo seeders extended: `ReservationSeeder` (four deterministic bookings referencing the seeded guests and categories by name: Arjun Sharma's walk-in for today, Priya Banerjee's future booking with a negotiated `4200.00` rate and note, Meera Nair's cancelled booking, Rohan Mehta's past stay; re-runnable on `(hotel_id, guest_id, check_in_date)`; `created_by` force-filled like GuestSeeder), wired into `DatabaseSeeder` (counts table gains `reservations`).
- `scripts/dev/smoke-seed.php` — counts the seeded reservations and lists them through the live endpoint (20 checks now).
- Tests: `backend/tests/Feature/Domain/Reservation/ReservationTest.php` (8: uuid key, the factory never pairs a guest and category across hotels, creator relation on `users.uuid`, enum casts, date/occupancy/money casts, `nights()`, restrictive guest FK, `created_by` `ON DELETE SET NULL`), `backend/tests/Feature/Api/V1/Reservations/ReservationsTest.php` (17: 401s, front-office role matrix for list and create, department staff/accountant 403, unassigned 403, walk-in + cancelled + explicit rate + notes creation, validation shapes incl. zero-night windows and past check-in, out-of-hotel guest/category 422, occupancy boundary (2+1=3 accepted, 2+2=4 rejected), tenant scoping, all three filters, soonest-first ordering, per_page clamping), `ReservationsShowTest` (6: 401, role matrix, department staff/accountant 403, unknown 404, other-hotel 404, unassigned 403).
- Docs updated: `database.md` (`reservations` schema section, the "Today" line, seeding section gains the fourth seeder), `error-handling.md` (three endpoint behaviours), `architecture.md` (component table gains room-inventory and reservations rows, module layout gains the Reservation domain), `assumptions.md` (A-16), `README.md` (status bullet, 117 tests), `local-setup-podman.md` (seed text, demo-login matrix roles, 117 tests).

**What was verified.**
- `php artisan migrate --force` → `migrate:rollback --step=1` → re-`migrate`, all clean (R14); all three reservation routes registered (`route:list`).
- `php artisan test` → **117 passed, 570 assertions** (84 pre-existing + 33 new), green on the first full run.
- `vendor/bin/pint` → PASS on all touched files (auto-fixed nothing this slice).
- `php artisan migrate:fresh --seed` → 4 reservations seeded (3 confirmed, 1 cancelled); `db:seed` re-run → still 4 (idempotent); `scripts/dev/smoke-seed.php` → ALL CHECKS PASSED (20 checks, including the reservations list through the live endpoint).
- Not verified: availability computation, room allocation, check-in/cancellation transitions, folio posting (not built); production deployment.

**Decisions.** Reservations reference the category, never the room (allocation at check-in; availability queries come with the stay module). The `nightly_rate` snapshot is taken at creation from the category's `base_rate` unless the desk overrides it — existing bookings never re-price (A-14 notes tariff plans may supersede the fallback chain). The guest FK is restrictive: history cannot be orphaned. `guests.created_by`-style audit trail (`users.uuid`, `ON DELETE SET NULL`). Cancellation/no-show/deposit rules deferred to the product owner as A-16 before any transition endpoint is built. Walk-in is a source, not a status.

**Open items and assumptions.** A-16 added. Unchanged: A-1 to A-15, C-1 to C-10 awaiting product-owner confirmation (C-1 composer `^8.3` vs PHP 8.5 still open); CONSISTENCY-REPORT reconciliation still deferred to stage end (per Entry 4).

**Next step.** Slice 7 — either the stay/check-in module (FR-04: `stays` table, allocation at check-in, `POST /api/v1/reservations/{reservation}/check-in`, room status transitions) or the guest profile update (`PATCH /api/v1/guests/{guest}`) if the dashboard needs editing sooner. Alternatively begin the React dashboard shell (`frontend/`) on top of the six working endpoint groups. To be picked at the start of the next slice.
