# Assumptions

Assumptions are beliefs this codebase relies on that the product owner has not confirmed. Each has a rationale and a way to validate or replace it. When one is confirmed, move the fact into [prd.md](prd.md) or [memory.md](memory.md) and remove it here.

| ID | Assumption | Rationale | How to validate / replace |
|---|---|---|---|
| A-1 | The approved baseline ("HotelFlow AI — PRD & Software Architecture Blueprint v1.0") is the product definition for this build. | It was supplied as the project baseline and its status is "Approved Business Direction". | Product owner confirms; changes go through an update to `prd.md`. |
| A-2 | "Laravel-rust" in the baseline summary does not mandate a Rust component. | No requirement in the baseline needs Rust; the implementation prompt itself says not to add Rust without a concrete reason. | Product owner names a workload for Rust; decision D-2 in `architecture.md` then applies. |
| A-3 | PHP 8.5 is acceptable even though the baseline names PHP 8.4. | PHP 8.4 leaves active security support on 2026-12-31; Laravel 13 supports 8.3–8.6. | Confirm with the production host's supported PHP versions before deployment. |
| A-4 | The local development environment is this Linux sandbox without root access; developers on other machines will use their own PHP/Composer/PostgreSQL installs. | Nothing can be installed system-wide here. | The `scripts/dev/` toolchain is a convenience, not a requirement; `backend/` is a standard Laravel application. |
| A-5 | PostgreSQL 16 in development is representative of production. | Laravel supports PostgreSQL 10+; no version-specific feature beyond `jsonb` is used so far. | Confirm the production PostgreSQL version before relying on newer features. |
| A-6 | Money is stored in Indian rupees with two decimals (`numeric(14,2)`). | Single hotel in India; GST invoices use two decimals. | Product owner confirms the currency and whether paise rounding rules need more precision. |
| A-7 | Tests may run against a PostgreSQL server instead of the framework's default in-memory SQLite. | Financial correctness depends on PostgreSQL behaviour. | Revisit only if a CI environment cannot provide PostgreSQL. |
| A-8 | Queue jobs will run on Redis in production but on Laravel's `database` queue driver locally until Redis is switched on. | Baseline specifies Redis queues; a Redis 7 container is defined in `deploy/dev/compose.yaml` but no code uses it yet. | Confirm when queue work starts; switch `QUEUE_CONNECTION=redis` in `.env` (host) and document the connection in [configuration-management.md](configuration-management.md). |
| A-9 | The hotel operates in the `Asia/Kolkata` timezone and the application stores timestamps in UTC. | Single hotel located in India (baseline examples reference Kolkata and Bengali-speaking guests). | Confirm the hotel's location; the value is per hotel in `hotels.timezone`. |
| A-10 | The section-15 table list in the baseline is the target schema; tables are created only when their requirement is implemented. | Building all tables up front would add unused structure. | Product owner may re-prioritize; update `database.md` accordingly. |
| A-11 | GSTIN input is validated by shape only (two-digit state code followed by thirteen uppercase alphanumeric characters); the checksum digit is not verified. | Shape validation is input hygiene, not product behaviour; checksum verification belongs with the tax and invoicing modules that consume the GSTIN. | Confirm with the product owner and validate against GST portal logic when the tax module (FR-01, FR-09) is built. |
| A-12 | `hotels.settings` (jsonb) is not writable through `PATCH /api/v1/hotels/current` until the features it will back define their own validated endpoints. | Free-form JSON writes from the dashboard would bypass per-feature validation and the approval rules (R7). | Each FR-01 sub-feature (floors, room categories, taxes, service hours, payment methods) gets an endpoint that validates and writes its own settings key. |

## Validation status

None of these assumptions has been confirmed by the product owner yet (as of 2026-12-17).
