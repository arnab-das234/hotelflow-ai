# Conventions

These conventions describe how code in this repository is written. They follow the Laravel framework's defaults so that framework documentation and the skeleton's own `backend/AGENTS.md` guidance apply without translation.

## Language and versions

| Layer | Choice | Constraint / note |
|---|---|---|
| Backend framework | Laravel | `laravel/framework` `^13.17` in `composer.json` (installed 13.48.0) |
| PHP | 8.5 | `composer.json` currently `^8.3`; see decision D-3 in [architecture.md](architecture.md) |
| Database | PostgreSQL | 16.2 in local development; Laravel supports 10.0+ |
| Style | Laravel Pint | run `vendor/bin/pint` from `backend/` |
| Tests | PHPUnit through `php artisan test` | tests use the Pest-style expectations already present in the skeleton |

## Naming

| Thing | Convention | Example |
|---|---|---|
| Database tables | snake_case, plural | `hotels`, `folio_transactions` |
| Columns | snake_case | `whatsapp_number`, `posted_at` |
| Primary keys | `id`, UUID, application-generated | `HasUuids` on the model |
| Foreign keys | `<singular_table>_id`, UUID | `hotel_id`, `stay_id` |
| Migrations | `YYYY_MM_DD_HHMMSS_<action>_<table>_table.php` | `2026_12_17_000001_create_hotels_table.php` |
| Models | Singular StudlyCase | `Hotel`, `GuestStay` |
| Controllers | Plural or role-based StudlyCase + `Controller` | `HealthController`, `InvoicesController` |
| Routes | kebab-case resource paths under `/api/v1` | `/api/v1/guest-folios/{id}/statement` |

## Code organization

```
backend/
├── app/
│   ├── Domain/<Module>/        business rules and Eloquent models owned by one module
│   │   ├── Models/
│   │   ├── Actions/            single-purpose business operations
│   │   └── Events/
│   ├── Application/            use-case services that cross modules (Actions, DTOs, Services, Workflows)
│   ├── Http/                   Controllers, Requests (validation/authorization), Resources, Middleware
│   └── Infrastructure/         adapters for WhatsApp, payments, OCR, AI, storage
├── database/migrations/
├── routes/api.php              everything under /api/v1
└── tests/
    ├── Feature/Api/V1/         HTTP tests, one file per endpoint group
    └── Feature/Domain/<Module>/ persistence and model behaviour
```

Implemented today: `App\Domain\Hotel\Models\Hotel`, `App\Domain\Guest\Models\Guest`, `App\Domain\Room\Models\RoomType` and `App\Domain\Room\Models\Room` (with the `App\Domain\Room\RoomStatus` enum), `App\Domain\Staff\StaffRole`, `App\Models\User`, the auth, hotel-profile, guest-registry (including `guests.show`) and room-inventory endpoints, the `HotelPolicy`, `GuestPolicy`, `RoomTypePolicy` and `RoomPolicy` authorization classes, and the `hotels`, `users`-extensions, `guests`, `room_types`, `rooms` and Sanctum migrations; the rest of the layout is the target.

Rules: a controller validates input, authorizes the request and calls one application service or action; it holds no business logic. Code outside a module does not query that module's tables with raw SQL or `DB::table`.

## API

- Base path `/api/v1`, set by `apiPrefix` in `backend/bootstrap/app.php`.
- JSON only. Success responses return the resource; errors follow the shape in [error-handling.md](error-handling.md).
- Validation lives in Form Request classes under `app/Http/Requests`; authorization in the same class or in Laravel policies.
- List endpoints paginate and accept `filter`/`sort` query parameters defined per endpoint.
- Version by path (`/api/v1`); breaking changes require a new prefix.

## Environment configuration

Configuration is read from `backend/.env`, which is never committed. New keys are added to `backend/.env.example` with an empty or clearly local value and documented in [configuration-management.md](configuration-management.md). Access configuration through Laravel's `config()` files in `backend/config/`, not by calling `env()` outside configuration files.

## Testing

- Tests run against the `hotelflow_test` PostgreSQL database (decision D-4). Start PostgreSQL with `scripts/dev/pg.sh start` before running them.
- Use `RefreshDatabase` for anything that touches the database.
- One test method per behaviour, named `test_<behaviour>`; assertions use the specific Laravel assertion (`assertDatabaseHas`, `assertJsonPath`, `assertForbidden`) rather than generic `assertTrue`.
- Every endpoint has at least: the success case, the validation-failure case and, once authorization exists, the unauthenticated case.
- Every financial rule has a test that proves the duplicate posting is rejected.

## Git

- Branch names: `slice/<short-description>` (for example `slice/guest-registry`).
- Commit messages: imperative, one line summarizing the slice, body listing the requirement ID and the checks that were run.
- Commits contain one slice: migration, code, tests and the documentation update together.
