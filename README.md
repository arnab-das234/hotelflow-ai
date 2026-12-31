# HotelFlow AI

Hotel management and guest-service automation platform for a single independent hotel in India. Staff use a web dashboard; guests interact through one WhatsApp Business number with an AI assistant; every charge flows into an immutable guest folio and a final invoice at checkout. The authoritative product definition is [docs/prd.md](docs/prd.md).

## Current status

- **Backend (Laravel 13, PHP 8.5, PostgreSQL 16):** exists and is tested. Health endpoints, the `hotels` table, staff authentication (Laravel Sanctum) with `login` / `me` / `logout`, staff roles, rate limiting, the hotel profile endpoints (`GET`/`PATCH /api/v1/hotels/current` with role-based authorization), the guest registry (`GET`/`POST /api/v1/guests`, FR-02) with pagination and returning-guest search plus the single-profile endpoint (`GET /api/v1/guests/{guest}`), and the room inventory groundwork (`GET`/`POST /api/v1/room-types`, `GET`/`POST /api/v1/rooms` with `filter[status]`/`filter[room_type]`, FR-04). 83 automated tests pass; `scripts/dev/smoke-auth.php` verifies the auth flow end to end.
- **React/TypeScript dashboard (`frontend/`), WhatsApp integration, AI agent, Rust component:** not started — see [docs/prd.md](docs/prd.md) and [docs/architecture.md](docs/architecture.md).

## Quick start on your machine (Podman)

Podman runs PostgreSQL and Redis as containers; PHP and Composer run on the host:

```bash
podman compose -f deploy/dev/compose.yaml up -d     # or: podman-compose -f deploy/dev/compose.yaml up -d
cd backend
cp .env.example .env                                # set the DB block per the guide
composer install
php artisan key:generate
php artisan migrate
php artisan test                                    # 41 tests should pass
php artisan serve                                   # http://127.0.0.1:8000/api/v1/health
```

Full guide including Podman prerequisites, troubleshooting and a PHP-in-container alternative: **[docs/local-setup-podman.md](docs/local-setup-podman.md)**.

## Documentation map

| Document | Purpose |
|---|---|
| [docs/prd.md](docs/prd.md) | Product requirements — the source of truth for scope |
| [docs/architecture.md](docs/architecture.md) | Architecture, module boundaries, decisions (D-1…D-7) |
| [docs/rules.md](docs/rules.md) | Implementation and collaboration rules |
| [docs/CONVENTIONS.md](docs/CONVENTIONS.md) | Naming, formatting, API and testing conventions |
| [docs/database.md](docs/database.md) | Current schema and migration practice |
| [docs/local-setup-podman.md](docs/local-setup-podman.md) | Localhost setup with Podman |
| [docs/deployment.md](docs/deployment.md) | Environments and planned release steps |
| [docs/error-handling.md](docs/error-handling.md) | Error categories and API error responses |
| [docs/change-memory.md](docs/change-memory.md) | Chronological log of changes, decisions and fixes |
| [docs/SKILL.md](docs/SKILL.md) | Repeatable workflows (add a module, endpoint, job) |

## Repository layout

| Path | Purpose |
|---|---|
| `backend/` | Laravel 13 REST API — the only writer of business data |
| `deploy/dev/compose.yaml` | Podman/Docker compose file for PostgreSQL 16 + Redis 7 |
| `docs/` | Project documentation |
| `scripts/dev/` | Bootstrap and helper scripts (`bootstrap-toolchain.sh`, `pg.sh`, `setup-backend.sh`, `smoke-auth.php`) |

`.tooling/` (user-local binaries), `backend/vendor/` and `backend/.env` are never shipped or committed; the archive you received excludes them on purpose. Configure your own `backend/.env` from `backend/.env.example`.
