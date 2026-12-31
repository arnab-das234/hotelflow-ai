# Error handling

## Categories

| Category | Examples | HTTP status | Retried? | Logged |
|---|---|---|---|---|
| Validation error | Missing or malformed input; unknown fields | 422 | no | no (expected client behaviour) |
| Authentication error | Missing or expired token | 401 | no | yes (login failures, token reuse) |
| Authorization error | Authenticated user lacks the role or the guest is not the stay's owner | 403 | no | yes (attempts to reach other hotels' or guests' data) |
| Not found | Unknown or out-of-scope resource ID | 404 | no | no |
| Conflict | Duplicate billable event, invalid state transition, version mismatch | 409 | no | yes |
| Rate limited | Too many requests | 429 | client may retry after `Retry-After` | no |
| External provider error | WhatsApp, payment, OCR or LLM provider timeout or 5xx | 502 or 503 for synchronous calls; queued retry otherwise | yes, with backoff | yes |
| Internal error | Unexpected exception | 500 | no for web requests; yes for queued jobs up to their limit | yes, at error level with stack trace in the log only |

## API error responses

All API errors return JSON. Validation errors keep Laravel's format:

```json
{"message": "The name field is required.", "errors": {"name": ["The name field is required."]}}
```

Other errors use a single shape:

```json
{"message": "Human-readable explanation safe to show to staff.", "error_code": "FOLIO_EVENT_ALREADY_POSTED"}
```

`error_code` is a stable machine-readable string that clients can branch on; the HTTP status is the primary signal. Internal errors return a generic message; details go to the log, never to the response. Laravel 13's application skeleton is configured so that exceptions render as JSON for `api/*` requests (`bootstrap/app.php`). The `error_code` field is not implemented yet; it will be added with the first endpoint that needs it, through exception rendering in `bootstrap/app.php`.

## User-facing behaviour

- Dashboard: show a clear message, keep the user's input, and offer the next action. Confirm before sensitive operations (baseline UX principles).
- Guest on WhatsApp: the agent explains that the request could not be completed in plain language and offers a handover to reception; it never shows stack traces, codes or internal identifiers.
- Bill portal: statements that fail to load show a retry option and a way to report the problem.

## Logging

- Channel `stack` (single log file locally); production centralization is an open decision.
- Levels: expected client errors at `info` or not at all; authorization failures at `warning`; provider failures at `warning` with retry; unexpected exceptions at `error`.
- Context includes request IDs, the hotel ID and relevant resource IDs — never credentials, full document numbers or payment details ([data-scope-boundaries.md](data-scope-boundaries.md)).

## Retries

- Web requests are not retried by the server. Clients may retry idempotent requests; POST requests that create financial effects carry an idempotency key once the folio module exists.
- Background jobs follow [background-jobs.md](background-jobs.md).
- Calls to external providers set timeouts and treat a timeout as "outcome unknown": payment and billing calls are resolved by reconciliation, never by blind repetition.

## Currently implemented

- `GET /api/v1/health` returns 200 with `{"status":"ok","database":"connected","time":...}` or 503 with `{"status":"error","database":"unreachable"}` when the database does not answer. Both cases are tested in `backend/tests/Feature/Api/V1/HealthTest.php`.
- `POST /api/v1/auth/login`: 422 with `errors.email` for wrong credentials or an unknown email; 429 when more than 5 failed attempts occur within a minute for the same email/IP pair (route middleware `throttle:auth` and the login rate limiter); 403 with `error_code` `STAFF_ACCOUNT_DISABLED` for a disabled account. Tested in `backend/tests/Feature/Api/V1/Auth/LoginTest.php`.
- `GET /api/v1/auth/me` and `POST /api/v1/auth/logout` require a Sanctum token: without one they return 401. Tested in `backend/tests/Feature/Api/V1/Auth/SessionTest.php`.
- `GET /api/v1/hotels/current`: 200 with the hotel profile for any staff member of that hotel; 401 without a token; 403 for a staff account that is not assigned to a hotel. Tested in `backend/tests/Feature/Api/V1/Hotels/CurrentHotelTest.php`.
- `PATCH /api/v1/hotels/current`: 200 with the updated profile for administrators and managers; 403 for receptionist, department staff and accountant roles (and unassigned accounts); 422 with Laravel's validation shape for a bad GSTIN shape, a currency that is not 3 uppercase characters, an unknown timezone, a malformed email or values beyond the column length limits. Tested in the same file.
- `GET /api/v1/guests`: 200 with a paginator (`data`, `meta`, `links`) of the caller's hotel's guests for administrator, manager and receptionist roles; 401 without a token; 403 for department staff, accountant and unassigned accounts. Accepts `per_page` (1-100, default 15) and `filter[search]` (case-insensitive partial match on name, phone, email — the returning-guest lookup). Tested in `backend/tests/Feature/Api/V1/Guests/GuestsTest.php`.
- `POST /api/v1/guests`: 201 with the created guest for administrator, manager and receptionist roles; 401 without a token; 403 for department staff, accountant and unassigned accounts; 422 with Laravel's validation shape for a missing name, a phone that is not a plausible number string, a malformed email or values beyond the column length limits. The guest always lands in the caller's hotel and records `created_by` from the authenticated staff member — request input cannot set either. Tested in the same file.
- `GET /api/v1/guests/{guest}`: 200 with the guest profile for administrator, manager and receptionist roles of the guest's hotel; 404 for unknown ids and for guests of another hotel (out-of-scope identifiers do not reveal existence); 403 for department staff, accountant and unassigned accounts. Tested in `backend/tests/Feature/Api/V1/Guests/GuestsShowTest.php`.
- `GET /api/v1/room-types` and `GET /api/v1/rooms`: 200 with a paginator (`data`, `meta`, `links`) of the caller's hotel's categories and rooms for administrator, manager and receptionist roles; 401 without a token; 403 for department staff, accountant and unassigned accounts. Rooms accept `per_page` (1-100, default 15), `filter[status]` (an `App\Domain\Room\RoomStatus` value; unknown values are ignored, not erroring) and `filter[room_type]` (a category uuid of the hotel). Tested in `backend/tests/Feature/Api/V1/Rooms/RoomTypesTest.php` and `RoomsTest.php`.
- `POST /api/v1/room-types` and `POST /api/v1/rooms`: 201 with the created record for administrators and managers (room setup is hotel configuration, matching the hotel-profile update roles); 403 for receptionist, department staff, accountant and unassigned accounts; 422 for validation failures — a duplicate category name or room number within the same hotel (the database unique indexes are the hard guarantee), a `room_type_id` that belongs to another hotel or does not exist, a non-positive `base_rate`, or a `status` outside the `RoomStatus` values. The room/category always lands in the caller's hotel. Tested in the same files.
- `GET /api/v1/reservations`: 200 with a paginator (`data`, `meta`, `links`) of the caller's hotel's reservations, soonest arrivals first, for administrator, manager and receptionist roles; 401 without a token; 403 for department staff, accountant and unassigned accounts. Accepts `per_page` (1-100, default 15), `filter[status]` (a `ReservationStatus` value; unknown values are ignored, not erroring), `filter[guest]` and `filter[room_type]`. Tested in `backend/tests/Feature/Api/V1/Reservations/ReservationsTest.php`.
- `POST /api/v1/reservations`: 201 with the created reservation for administrator, manager and receptionist roles; 403 for department staff, accountant and unassigned accounts; 422 for validation failures — an out-of-hotel or unknown `guest_id`/`room_type_id`, a `check_out_date` that is not after `check_in_date` (a stay spans at least one night), a past `check_in_date`, an occupancy above the category's `max_occupancy` (error on `adults`), an unknown `source`/`status` value or a negative `nightly_rate`. `hotel_id`, `created_by`, and the `source`/`status`/`nightly_rate` defaults (booking, confirmed, the category's `base_rate`) are stamped server-side; request input cannot set the tenant or the audit trail. Tested in the same file.
- `GET /api/v1/reservations/{reservation}`: 200 with the reservation (guest and category summaries inline) for front-office roles of the reservation's hotel; 404 for unknown ids and for reservations of another hotel (out-of-scope identifiers do not reveal existence); 403 for department staff, accountant and unassigned accounts. Tested in `backend/tests/Feature/Api/V1/Reservations/ReservationsShowTest.php`.
- The `error_code` field is in use (`STAFF_ACCOUNT_DISABLED`); new endpoints add their codes here and in `backend/app/Http/Controllers/Api/V1/*` responses.
- JSON rendering of exceptions for `api/*` requests (framework default configuration).
- The remaining behaviour on this page is the target design.
