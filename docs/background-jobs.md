# Background jobs

## Current state

No application jobs exist yet. The queue connection defaults to `database` (Laravel 13's skeleton default, tables `jobs`, `job_batches`, `failed_jobs` are migrated). The baseline requires Redis queues in production; Redis is not installed in this sandbox and the switch is one environment variable (`QUEUE_CONNECTION=redis`), tracked as assumption A-8 in [assumptions.md](assumptions.md).

## Principles

- **One responsibility per job.** A job performs one unit of work that can be described in its name (`PostFolioChargeForCompletedOrder`, `SendWhatsAppMessage`).
- **Idempotency is mandatory.** A job may be delivered more than once (worker crash, retry, redelivery). Each job identifies its work with a unique key — the billable event reference, the webhook event ID, the message ID — and either a database unique constraint or an explicit "already done" check makes the second run a no-op.
- **No side effects before the state change.** Send the WhatsApp message or email only after the related state is committed, in the job itself, never inside the database transaction.
- **Time-bounded work.** Jobs set `$tries`, `backoff()` and a `retryUntil()` where a deadline matters. External calls set explicit timeouts.

## Job register

| Job | Responsibility | Trigger | Idempotency key | Retries | On final failure | Status |
|---|---|---|---|---|---|---|
| — | — | — | — | — | — | none implemented yet |

Planned jobs from the baseline (to be entered here as each is built): post folio charge on service completion; send WhatsApp completion notification; notify assigned staff; verify and reconcile payment gateway transactions; generate invoice PDF; OCR extraction after document capture; AI reply generation for an inbound guest message.

## Retry and failure handling

| Failure kind | Behaviour |
|---|---|
| Transient external failure (provider timeout, HTTP 5xx, rate limit) | Retry with exponential backoff; respect `Retry-After` when the provider sends it. |
| Permanent business failure (invalid data, order cancelled before billing) | Do not retry. Mark the work as failed with a reason, record an audit entry, alert staff through the dashboard. |
| Unexpected exception | Retry up to the job's `$tries`, then move to `failed_jobs` with the exception. |

Dead-letter handling: anything in `failed_jobs` needs a human decision. An administrator can retry or discard it from a future dashboard screen; until that screen exists, use `php artisan queue:failed` to list and `php artisan queue:retry <id>` to retry one job. Retrying a job must be safe because of idempotency.

## Outbox pattern for billing events

The baseline requires reliable publication of business events and exactly-once folio posting. When the folio module is built, the folio transaction and its event record will be written in the same database transaction (an outbox row), and a worker delivers the event to the queue. This prevents a committed charge from being silently lost if the process dies between commit and dispatch. The design will be recorded here and in [database.md](database.md) when implemented.

## Webhooks and external events

Incoming webhooks (WhatsApp, payment gateway) are stored once in their own tables keyed by the provider's event ID with a unique constraint, acknowledged quickly, and processed by a queued job. Signature verification happens before storage. See [error-handling.md](error-handling.md) for how invalid webhooks are answered.

## Running workers

Local development: `php artisan queue:work --tries=3` from `backend/`. For quick manual testing `php artisan queue:work --once` processes a single job. Production worker supervision is described in [deployment.md](deployment.md).

## Monitoring

Until monitoring tooling is chosen, the minimum signals are: the length of the `jobs` table, the count of `failed_jobs` rows newer than the last shift, and the oldest unprocessed job's age. The API health endpoint will expose queue lag once jobs exist.
