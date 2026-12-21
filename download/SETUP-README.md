# HotelFlow AI — download and localhost setup (Podman)

You are receiving the complete project snapshot as of 2026-12-18. Two identical archives are provided — pick one:

| File | Extract with |
|---|---|
| `hotelflow-ai-2026-12-18.tar.gz` | `tar -xzf hotelflow-ai-2026-12-18.tar.gz` (Linux / macOS / Windows 11 shell) |
| `hotelflow-ai-2026-12-18.zip` | unzip, or Windows Explorer "Extract All" |

Both extract to a folder `hotelflow-ai/` containing the full repository: `backend/` (Laravel 13 API), `deploy/dev/compose.yaml` (Podman PostgreSQL 16 + Redis 7), `docs/` (all project documentation), `scripts/` (setup helpers), and the git history.

What is deliberately **not** inside: `backend/vendor/` (installed by Composer), `backend/.env` (you create it — never ship credentials), `.tooling/` (sandbox-only binaries), uploads and generated downloads.

## What was verified from this exact archive

An automated check (`scripts/dev/verify-archive.sh`) installed this archive from scratch into an empty directory and a fresh database: Composer install, all migrations, **16 tests / 62 assertions passing**, the end-to-end auth smoke test (login → me → logout → revoked token) **7/7 checks OK**, and code style (Pint) clean. The same steps below will reproduce this on your machine.

## Prerequisites on your machine

1. **Podman** (4.x+). macOS/Windows: also run `podman machine init && podman machine start` once.
2. **A compose provider** for `podman compose`: `pip install podman-compose` (or your distro's package). Alternative command name: `podman-compose`.
3. **PHP 8.5 + Composer on the host** (with `pdo_pgsql`). Options for every OS — Homebrew/Herd/php.new/Sury — are in the full guide, section 1: `docs/local-setup-podman.md`. If you would rather not install PHP at all, the guide's section 6 shows how to run every command inside a PHP container.

## Quick start

```bash
cd hotelflow-ai

# 1. Start PostgreSQL 16 + Redis 7 in Podman (first run pulls the images)
podman compose -f deploy/dev/compose.yaml up -d
podman ps                    # hotelflow-postgres and hotelflow-redis should be "healthy"

# 2. Configure the application
cd backend
cp .env.example .env
#   set the database block in .env to:
#   DB_CONNECTION=pgsql, DB_HOST=127.0.0.1, DB_PORT=5432,
#   DB_DATABASE=hotelflow, DB_USERNAME=hotelflow, DB_PASSWORD=hotelflow_dev

composer install
php artisan key:generate
php artisan migrate

# 3. Verify
php artisan test             # 16 tests should pass
php artisan serve            # then: curl http://127.0.0.1:8000/api/v1/health
```

Then log in: `POST /api/v1/auth/login` with `{"email": "...", "password": "..."}` — staff accounts come from the `users` table (`App\Domain\Staff\StaffRole` roles: administrator, manager, receptionist, department_staff, accountant). The development database credentials are the ones in `deploy/dev/compose.yaml` and are for local development only.

## Where to go from here

- Full guide with troubleshooting, port conflicts, SELinux notes and the PHP-in-container option: **`docs/local-setup-podman.md`** inside the extracted folder.
- Project overview and documentation map: **`README.md`** at the archive root.
- Product scope and current status: `docs/prd.md`; decisions: `docs/architecture.md`.
- The auth smoke test can be re-run any time: `php ../scripts/dev/smoke-auth.php` from `backend/`.
