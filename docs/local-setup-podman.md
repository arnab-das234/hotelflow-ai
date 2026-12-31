# Local setup on your machine with Podman

This guide sets up HotelFlow AI on your own computer using **Podman** as the container runtime. Podman runs PostgreSQL and Redis as containers; the Laravel application runs directly on your host with PHP and Composer. There is no Docker dependency anywhere.

| Component | Runs where | Why |
|---|---|---|
| PostgreSQL 16 | Podman container | The application's database, with a persistent named volume |
| Redis 7 | Podman container | Queue and cache backend (optional until queue work starts) |
| Laravel backend (`backend/`) | Host PHP 8.5 + Composer | Fast edit/test cycles; `php artisan test` and `php artisan serve` |
| React dashboard (`frontend/`) | Not yet built | See [prd.md](prd.md) |

The commands were written for Podman 4.x or later. Every Podman-specific pitfall is marked **Podman note**.

## 1. Prerequisites

### Podman and a compose provider

- **Linux:** install `podman` from your distribution. Rootless mode is the default and is enough: all ports used here are above 1024.
- **macOS / Windows:** install Podman Desktop or `podman`, then start the virtual machine once: `podman machine init` and `podman machine start`. Published container ports are forwarded to your localhost automatically.

A compose provider is needed for `podman compose` (Podman 4.7+ delegates the `compose` subcommand to a provider):

```bash
# One of:
pip install podman-compose        # the Podman-native provider
sudo dnf install podman-compose   # Fedora/RHEL
sudo apt install podman-compose   # Debian/Ubuntu (if packaged)
```

**Podman note:** images must be fully qualified (`docker.io/library/postgres:16-alpine`, not `postgres:16`); the compose file in this repository already uses full names, so `podman pull` works without extra registry configuration.

**Podman note (Fedora/RHEL/SELinux):** the compose file uses *named volumes* instead of bind mounts on purpose — named volumes avoid SELinux labeling problems entirely. If you later add a bind mount, append `:Z` to its path (for example `./pgdata:/var/lib/postgresql/data:Z`).

### PHP 8.5 and Composer on the host

Any of these gives you PHP 8.5 with the extensions Laravel needs (also check `pdo_pgsql`):

- **macOS:** `brew install php@8.5 composer` (or [Laravel Herd](https://herd.laravel.com)).
- **Windows:** Laravel Herd, or the installer at `https://php.new/install/windows/8.5`.
- **Linux (Debian/Ubuntu):** the Sury repository (`https://packages.sury.org/php/`) provides `php8.5-cli php8.5-pgsql php8.5-mbstring php8.5-xml php8.5-curl php8.5-zip php8.5-bcmath`, then Composer from `https://getcomposer.org/download/`.
- **Linux (x86_64, no root):** the repository's own bootstrap installs a static PHP 8.5 CLI and Composer under `.tooling/`:

```bash
bash scripts/dev/bootstrap-toolchain.sh
source scripts/dev/env.sh      # then `php` and `composer` are on PATH
```

Verify: `php -r 'var_dump(extension_loaded("pdo_pgsql"));'` must print `bool(true)`.

## 2. Start the services

```bash
podman compose -f deploy/dev/compose.yaml up -d
# If your Podman has no built-in `compose` subcommand: podman-compose -f deploy/dev/compose.yaml up -d
```

Verify (the healthchecks turn `healthy` within a few seconds):

```bash
podman ps --format "{{.Names}}\t{{.Status}}"
# hotelflow-postgres ... (healthy)
# hotelflow-redis    ... (healthy)

podman exec hotelflow-postgres pg_isready -U hotelflow -d hotelflow   # accepting connections
podman exec hotelflow-redis redis-cli ping                            # PONG
```

The first start creates two databases with the credentials from the compose file (development only):

| Database | User | Password | Published on |
|---|---|---|---|
| `hotelflow` | `hotelflow` | `hotelflow_dev` | `localhost:5432` |

If port 5432 is already taken by a local PostgreSQL, change the published port in `deploy/dev/compose.yaml` (left side only, e.g. `"5433:5432"`) and use that port in `backend/.env` below.

**Podman note:** on macOS and Windows the same `localhost` address works because `podman machine` forwards published ports. There is no special "host" hostname needed for this setup.

## 3. Configure the application

```bash
cd backend
cp .env.example .env
```

Set the database block in `.env` to the container values (replace whatever is there):

```ini
DB_CONNECTION=pgsql
DB_HOST=127.0.0.1
DB_PORT=5432
DB_DATABASE=hotelflow
DB_USERNAME=hotelflow
DB_PASSWORD=hotelflow_dev
```

Optional (needed only when you start using Redis-backed queues; the project currently runs the `database` queue driver):

```ini
QUEUE_CONNECTION=redis
REDIS_HOST=127.0.0.1
REDIS_PORT=6379
```

`.env` is git-ignored and must never be committed; real credentials go only there or into a secret store (see [configuration-management.md](configuration-management.md)).

## 4. Install and migrate

```bash
composer install
php artisan key:generate
php artisan migrate              # creates the schema in the hotelflow database
php artisan db:seed              # demo dataset: hotel, staff logins, rooms, guests, reservations
```

To start over at any time: `php artisan migrate:fresh --seed` (drops, re-migrates, re-seeds). A repeated `php artisan db:seed` is safe — the seeders fill gaps instead of duplicating.

**Demo logins (development only).** One account per staff role, all with password `password`; the seeder refuses to run when `APP_ENV=production`:

| Role | Email | Can do (today) |
|---|---|---|
| administrator | `admin@hotelflow.test` | everything, including hotel profile and room setup |
| manager | `manager@hotelflow.test` | hotel profile and room setup, guest registry, reservations |
| receptionist | `receptionist@hotelflow.test` | guest registry, reservations, room inventory (read) |
| department_staff | `housekeeping@hotelflow.test` | no registry/setup access yet (housekeeping board comes with stays) |
| accountant | `accountant@hotelflow.test` | no registry/setup access yet (folios come with stays) |

The seeded data itself: hotel "Sea Breeze Inn", five room categories (₹3,200–₹9,500/night), 34 rooms — 306/402 in `cleaning`, 404 in `maintenance` — ten guest profiles with a mix of identity documents and WhatsApp consents, and four reservations (Arjun Sharma's walk-in for today, two future bookings incl. one cancelled, one past stay).

## 5. Run the tests and the application

```bash
php artisan test                 # 117 tests; uses the hotelflow_test database on the same server
```

Tests run against PostgreSQL on purpose (see decision D-4 in [architecture.md](architecture.md)); they need the Podman PostgreSQL running. If the test database does not exist yet, create it once:

```bash
podman exec hotelflow-postgres psql -U hotelflow -d hotelflow -c "create database hotelflow_test owner hotelflow"
```

Two end-to-end smoke scripts boot the real application (no web server needed) and exit non-zero on any mismatch:

```bash
php ../scripts/dev/smoke-auth.php    # login / me / logout flow
php ../scripts/dev/smoke-seed.php    # seeded dataset: registry, inventory filters, role matrix
```

Then start the API and check the health endpoint:

```bash
php artisan serve                # http://127.0.0.1:8000
curl http://127.0.0.1:8000/api/v1/health
# {"status":"ok","database":"connected",...}
curl http://127.0.0.1:8000/up
```

## 6. Optional: run PHP inside a container instead of installing it on the host

If you would rather not install PHP at all, run it in a throwaway container attached to the compose network (the network name is `hotelflow-dev`, defined in the compose file):

```bash
cd backend
podman run --rm -it --network hotelflow-dev -v "$PWD":/app -w /app \
  docker.io/library/php:8.5-cli sh -c "php artisan migrate"
```

Prefix any artisan or composer command the same way (`composer install`, `php artisan test`, `php artisan serve --host=0.0.0.0 --port=8000` with `-p 8000:8000` added). Inside that container the database host is the service name `postgres`, not `127.0.0.1` — use a separate `.env.testing`/`.env` override or set `DB_HOST=postgres` when you run this way. This path is convenient for a quick trial; the host-PHP path in sections 4–5 is the supported daily workflow and is what the tests and scripts assume.

## 7. Day-to-day commands

| Task | Command |
|---|---|
| Start services | `podman compose -f deploy/dev/compose.yaml up -d` |
| Stop services (data is kept) | `podman compose -f deploy/dev/compose.yaml stop` |
| Remove containers (data is kept) | `podman compose -f deploy/dev/compose.yaml down` |
| Reset the database | `down`, then `podman volume rm hotelflow-pgdata`, then `up -d` and re-run `php artisan migrate` |
| Drop, re-migrate and re-seed (schema + demo data from scratch) | `php artisan migrate:fresh --seed` |
| Re-seed without dropping (fills gaps, no duplicates) | `php artisan db:seed` |
| Database shell | `podman exec -it hotelflow-postgres psql -U hotelflow -d hotelflow` |
| Queue worker (once Redis is used) | `php artisan queue:work` on the host |
| Watch logs | `podman logs -f hotelflow-postgres` |

## 8. Troubleshooting

| Symptom | Cause and fix |
|---|---|
| `podman compose` says the command is unknown | Podman older than 4.7, or no provider installed — install `podman-compose` (section 1) and use `podman-compose -f deploy/dev/compose.yaml up -d`. |
| Image pull fails or is slow | Missing full image name (Podman note in section 1) or a blocked registry; `podman pull docker.io/library/postgres:16-alpine` on its own shows the real error. |
| `could not translate host name` / `Connection refused` in Laravel | PostgreSQL container not up (`podman ps`), or the port was changed in the compose file but not in `backend/.env`. |
| `permission denied` on a bind mount (Fedora/RHEL) | SELinux labeling — prefer the named volumes from the compose file, or add `:Z` to bind mounts. |
| Port 5432 or 6379 already in use | Another local service; change the published port (left side) in the compose file and update `.env`. |
| Tests fail with `database hotelflow_test does not exist` | Create it once (section 5). |
| `podman machine` errors on macOS/Windows | Run `podman machine start`; check `podman machine list`. |

## 9. What this guide does not cover

- Production deployment — see [deployment.md](deployment.md) (hosting provider is still an open decision).
- The sandbox environment used by coding agents, which uses the user-local `.tooling/` toolchain instead of Podman — see [SKILL.md](SKILL.md), Skill 1.
- WhatsApp, payment gateway, OCR and LLM integrations — none exist yet; see [assumptions.md](assumptions.md).
