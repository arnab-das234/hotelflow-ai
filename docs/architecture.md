# Architecture — HotelFlow AI

## Verified facts and sources (checked 2026-12-17)

| Fact | Value | Source |
|---|---|---|
| Latest stable Laravel | v13.48.0 (2026-12-16) | `https://repo.packagist.org/p2/laravel/framework.json` |
| Laravel 13 PHP support | PHP 8.3 – 8.6; bug fixes to Q3 2027, security fixes to 2028-03-17 | `https://raw.githubusercontent.com/laravel/docs/13.x/releases.md` |
| PHP support windows | 8.4 security ends 2026-12-31; 8.5 ends 2027-12-31; 8.6 (released 2026-11-19) ends 2028-12-31 | `https://www.php.net/supported-versions.php` |
| Databases supported by Laravel | PostgreSQL 10.0+ among others | `https://raw.githubusercontent.com/laravel/docs/13.x/database.md` |
| Rust toolchain | stable 1.100.1 via rustup | installed locally |
| Rust crates reviewed for integration | `ext-php-rs` 0.17.3 (PHP extension in Rust), `sqlx` 0.9.1, `diesel` 2.4.1` | `https://crates.io/api/v1/crates/<name>` |
| Laravel package reviewed | `hammerstone/sidecar` 0.8.1 (runs AWS Lambda functions from Laravel) | `https://repo.packagist.org/p2/hammerstone/sidecar.json` |

Versions actually installed in this workspace are recorded in [memory.md](memory.md).

## System shape

HotelFlow AI is an **API-first modular monolith**. One Laravel application owns every business rule and is the only writer of the PostgreSQL database. Staff use a React dashboard that calls the REST API. Guests talk to one WhatsApp Business number; Meta's Cloud API delivers messages to a webhook endpoint, and the AI assistant acts only through the same application services that the dashboard uses.

```
Guest ──WhatsApp──▶ Meta Cloud API ──webhook──▶ Laravel app ◀──REST── React dashboard
                                                   │  ▲
                                         AI agent ─┘  │ controlled tool calls
                                                   │
                    PostgreSQL (authoritative data) │ Redis (queues, cache)
```

### Components

| Component | Responsibility | Status |
|---|---|---|
| Laravel 13 application (`backend/`) | REST API, authorization, validation, domain rules, transactions, migrations, queue workers | Exists — foundation only |
| PostgreSQL 16 | System of record for all business data | Running locally |
| Redis | Queue backend and cache | Not installed yet; the `database` queue driver is used meanwhile |
| React + TypeScript dashboard (`frontend/`) | Staff interface | Not started |
| WhatsApp Cloud API integration | Guest messaging | Not started |
| AI agent and tool gateway | Interprets guest requests, calls approved application services | Not started |
| Staff authentication (Laravel Sanctum 4.5) | Token login for staff, rate limiting, logout token revocation | Exists — `POST /api/v1/auth/login`, `GET /api/v1/auth/me`, `POST /api/v1/auth/logout` |
| Hotel configuration API | Read and update the hotel profile (FR-01); rooms, tariffs, taxes and services follow in their own slices | Exists — `GET /api/v1/hotels/current`, `PATCH /api/v1/hotels/current` with `App\Policies\HotelPolicy` and the `App\Application\Actions\Tenant\ResolveCurrentHotel` scoping action |
| Guest registry API | List, search and register guest profiles (FR-02); returning-guest lookup, documents and stay history follow in their own slices | Exists — `GET /api/v1/guests`, `POST /api/v1/guests`, `GET /api/v1/guests/{guest}` with `App\Policies\GuestPolicy`, reusing `ResolveCurrentHotel` |
| Room inventory API | List and create room categories and physical rooms (FR-04 groundwork); the inventory the reservation flow books against | Exists — `GET`/`POST /api/v1/room-types`, `GET`/`POST /api/v1/rooms` with `RoomTypePolicy`/`RoomPolicy` |
| Reservations API | Record bookings and walk-ins (FR-04 groundwork); availability, allocation, check-in and transfers follow with the stay module | Exists — `GET`/`POST /api/v1/reservations`, `GET /api/v1/reservations/{reservation}` with `App\Policies\ReservationPolicy`, reusing `ResolveCurrentHotel` |
| Rust component | See decision D-2 | Deliberately not created |

### Module layout (target, per the baseline)

Domain code lives under `backend/app/Domain/<Module>/` and owns its rules. Other code reaches a module only through its application services (`backend/app/Application/...`), never by writing its tables directly. Today: `App\Domain\Hotel\Models\Hotel`, `App\Domain\Staff\StaffRole`, `App\Domain\Guest\Models\Guest`, `App\Domain\Room\Models\RoomType` and `App\Domain\Room\Models\Room` with the `RoomStatus` enum, `App\Domain\Reservation\Models\Reservation` with the `ReservationStatus`/`ReservationSource` enums, the staff authentication endpoints, the hotel profile endpoints (`HotelPolicy`, the tenant-scoping `ResolveCurrentHotel` action), the guest registry endpoints (`GuestPolicy`, including the single-profile `guests.show`), the room inventory endpoints (`RoomTypePolicy`, `RoomPolicy`) and the reservation endpoints (`ReservationPolicy`). Planned modules, in delivery order: Hotel, Guest, Registration, Reservation (groundwork exists; transitions, availability and cancellation pending), Stay, Room (groundwork exists; housekeeping and blocking flows pending), Catalogue, Orders, Staff, Folio, Billing, Invoices, Payments, Messaging, AI, Reports, Compliance.

## Decisions

### D-1 — Modular monolith on Laravel 13, API-first

One deployable application with enforced module boundaries. Chosen because a single hotel has modest load, the team is small, and financial correctness depends on one transaction boundary around folio posting. Splitting services now would force distributed transactions for money movement. `hotel_id` on every hotel-owned table and tenant scoping in application services keep a later move to multi-property or services possible without a schema rewrite.

### D-2 — Rust has no role yet; it will be added only for a measured need

The request names Laravel, Rust and PostgreSQL, but the approved baseline does not identify work that PHP cannot do well. Adding a Rust process now would add a second runtime, a second deployment, a second test suite and a network boundary with no requirement behind it. **Decision: no Rust code is written until a concrete, measured need appears.** The two candidates most likely to justify it, and the bar each must clear:

| Candidate | Why it might fit Rust | Bar to clear |
|---|---|---|
| OCR image preparation (deskew, crop, compress before the OCR provider) | CPU-bound image work per upload | Measured latency or memory cost in PHP that hurts registration time; the baseline's FR-03 target of a fast registration cannot be met with PHP's GD/Imagick |
| Invoice PDF rendering at volume | Deterministic, CPU-bound rendering | PDF generation is too slow or memory-hungry inside PHP queue workers |

**Integration pattern when the need is proven** (so the choice does not have to be revisited): a separate Rust binary deployed beside the workers, called by Laravel over a queue job or a local HTTP call, owning **no database tables**. Laravel hands it a typed input (for example a private object-storage path and options) and receives a typed result it validates before using; the Rust side has no Laravel credentials and cannot reach PostgreSQL. It is covered by a contract test on both sides. Rejected alternatives: a PHP extension written with `ext-php-rs` (couples the PHP build and upgrade path to the extension) and inline FFI (unsafe in long-lived workers); `hammerstone/sidecar` is tied to AWS Lambda, which does not match the planned VPS deployment.

### D-3 — PHP 8.5, not 8.4

The baseline says "PHP 8.4 or supported compatible version". php.net lists PHP 8.4 as receiving security fixes only until 2026-12-31, two weeks from this check. PHP 8.5 is actively supported until 2027-12-31 and is inside Laravel 13's supported range. The Composer constraint in `backend/composer.json` is the skeleton's `^8.3`; a lock to `^8.5` is recommended before the first release and is listed in [CONSISTENCY-REPORT.md](CONSISTENCY-REPORT.md).

### D-4 — Tests run on PostgreSQL, not SQLite

The skeleton defaults tests to an in-memory SQLite database. The application depends on PostgreSQL behaviour for money (`numeric`), `jsonb`, partial unique indexes and UUID keys. Tests therefore use a separate `hotelflow_test` database on the same server (configured in `backend/phpunit.xml`), so a passing test reflects production behaviour.

### D-5 — Money and identifiers

Money columns are `numeric(14,2)` (Indian rupee, two decimals) and are never stored or calculated as floating point. Primary keys are UUIDs generated by the application (`HasUuids`). Posted folio transactions are append-only; corrections are new entries. Full rules are in [database.md](database.md).

### D-6 — Health endpoints

`/up` is Laravel's built-in liveness route (the application booted). `/api/v1/health` additionally confirms the database answers. Both exist and are tested. Future checks (queue lag, Redis, WhatsApp reachability) will be added to the API health endpoint as those components arrive.

### D-7 — Authentication identity tables keep the framework's integer key; a UUID is the external identifier

Converting the skeleton's `users` (and its dependants: `sessions`, `password_reset_tokens`, `personal_access_tokens`) to UUID primary keys would require rebuilding four framework tables in a migration and fighting Laravel's default key assumptions. Decision: the framework-managed auth tables keep their integer keys; the API never exposes them. `users` gained a `uuid` column (`HasUniqueIds` with `uniqueIds() => ['uuid']`) that the application generates and `StaffResource` returns instead of the integer id. Business tables continue to use UUID primary keys, per [database.md](database.md).

### D-8 — Resources are returned unwrapped; the business table's UUID primary key is the external identifier

Laravel wraps a `JsonResource` in a `data` key when the resource is returned from a controller. HotelFlow's API returns resources at the top level instead — `GET /api/v1/hotels/current` returns the hotel object itself, and `StaffResource` is embedded under `user` by its controller. `HotelResource` sets `public static $wrap = false` to keep that shape; new resources do the same or are embedded manually. Related identity rule: business tables have no separate `uuid` column — their UUID primary key `id` is the external identifier, and `HotelResource` exposes it as `uuid`. (`users` is the exception with its own `uuid` column because of D-7.) The first hotel tests exposed both facts as a latent bug: `HotelResource` returned `$this->uuid` on a table without that column, which serialized as `null`.

## Data flow rules

1. External input (webhook, dashboard request, AI tool call) is validated and authorized at the boundary, then handed to an application service.
2. A financial change happens inside one database transaction: validate eligibility, insert the folio transaction, update the balance, record the outbox event.
3. Every billable event carries a unique reference; a database unique constraint, not application logic alone, prevents a second posting.
4. AI agents and integrations never write tables directly and never receive database credentials beyond the application's own.

## Deployment view (planned)

Linux VPS: Nginx terminates HTTPS and serves the built dashboard as static files and the Laravel API through PHP-FPM; queue workers run under a process supervisor; private files live in S3-compatible storage; nightly database and object backups. Details and rollback steps are in [deployment.md](deployment.md). Nothing has been deployed yet.
