# AGENTS.md — HotelFlow AI

Instructions for coding agents working in this repository. Read this first, then the documents it links to.

## What this project is

HotelFlow AI is a hotel management and guest-service automation platform for a single independent hotel in India. Staff use a web dashboard; guests interact through one WhatsApp Business number with an AI assistant; every charge flows into an immutable guest folio and a final invoice at checkout. The authoritative product definition is [docs/prd.md](docs/prd.md).

## Repository orientation

| Path | Purpose |
|---|---|
| `backend/` | Laravel 13 application — REST API, domain modules, queues, migrations, tests. The only writer of business data. It ships its own `backend/AGENTS.md` and `backend/CLAUDE.md` (Laravel usage guidelines from the framework skeleton); follow them for framework-specific code inside `backend/`. |
| `docs/` | Project documentation (product, architecture, rules, conventions, runbooks). |
| `scripts/dev/` | Developer bootstrap and helper scripts (no-root toolchain install). |
| `.tooling/` | Git-ignored, user-local binaries (PHP, Composer, Rust, PostgreSQL). Never commit it. |
| `docs/change-memory.md` | Append-only log of meaningful changes, discoveries, decisions and fixes. |

The React/TypeScript dashboard (`frontend/`), WhatsApp integration and any Rust component do not exist yet. Do not describe them as implemented.

## Project rules — where to find them

- Implementation and collaboration rules: [docs/rules.md](docs/rules.md)
- Naming, formatting, code organization, API and testing conventions: [docs/CONVENTIONS.md](docs/CONVENTIONS.md)
- Architecture, module boundaries and decision records: [docs/architecture.md](docs/architecture.md)
- Database and migration practice: [docs/database.md](docs/database.md)
- Environment variables and secrets: [docs/configuration-management.md](docs/configuration-management.md)
- Queues, retries and idempotency: [docs/background-jobs.md](docs/background-jobs.md)
- Error categories and API error responses: [docs/error-handling.md](docs/error-handling.md)
- Data ownership, privacy and retention: [docs/data-scope-boundaries.md](docs/data-scope-boundaries.md)
- Limits on agent autonomy: [docs/agentic-error-boundary.md](docs/agentic-error-boundary.md)
- Assumptions and how to validate them: [docs/assumptions.md](docs/assumptions.md)

## Local development

The sandbox has no system PHP, Composer, Rust or PostgreSQL and no root access. Everything is installed user-locally by `scripts/dev/bootstrap-toolchain.sh` into `.tooling/`. Source the environment file before running anything:

```bash
source scripts/dev/env.sh       # adds .tooling/bin to PATH, sets CARGO_HOME/RUSTUP_HOME
cd backend
php artisan --version
```

PostgreSQL runs from a pip-bundled server in `.tooling/pg-venv` with its data directory in `.tooling/pgdata`. Start and stop it with `scripts/dev/pg.sh start|stop|status`. The Laravel app reads its configuration from `backend/.env` (copied from `backend/.env.example`); never edit `.env.example` to hold real values.

For a developer's own machine, see [docs/local-setup-podman.md](docs/local-setup-podman.md): Podman runs PostgreSQL and Redis as containers while PHP and Composer run on the host. The compose file is `deploy/dev/compose.yaml`.

## Safe workflow

1. Inspect before editing: read the files you will touch and check `git status`. Do not overwrite or reformat unrelated work.
2. Work in small vertical slices — one migration, one endpoint, one job at a time — and say which files the slice touches and why.
3. Add or change a migration only when a requirement in `docs/prd.md` justifies it.
4. Run the checks for the code you changed (see "Required checks") and report the real output. Never claim a check passed unless you ran it and observed the result.
5. Update documentation in the same change when the implementation makes it inaccurate, and record the change in [docs/change-memory.md](docs/change-memory.md).
6. Never commit secrets, tokens or credentials. Use `.env` (git-ignored) and add new keys to `.env.example` with empty or placeholder values.

## Required checks

Run from `backend/` after `source scripts/dev/env.sh`:

```bash
php artisan test                 # Pest-style tests (PHPUnit runner) against hotelflow_test on PostgreSQL
vendor/bin/pint --test           # code style (there is no `artisan pint` command in this skeleton)
php artisan route:list --path=api   # confirm registered routes when you change routing
```

Database changes additionally require `php artisan migrate:fresh` to succeed against the local PostgreSQL and `php artisan migrate:rollback` to work cleanly.

## Actions that require the user's input

See [docs/agentic-error-boundary.md](docs/agentic-error-boundary.md). In short: anything that is hard to reverse (dropping columns or tables with data, force-pushing, deleting migrations that have run elsewhere), anything that contacts an external service with real credentials (WhatsApp, payment gateway, LLM provider), and any change to prices, taxes, folio posting rules or invoice numbering.

## Documentation upkeep

- `docs/CONSISTENCY-REPORT.md` is updated at the end of each stage by comparing documentation to the actual code; list discrepancies rather than silently fixing or hiding them.
- `docs/memory.md` holds durable decisions and lessons; `docs/change-memory.md` holds the chronological log. Append to the log, revise the memory file.
- Keep guidance in one place and link to it. Do not copy rules between documents.
- `docs/SKILL.md` describes repeatable project workflows (adding a domain module, adding an endpoint, adding a job, adding a background task).

## Handing work to another agent

Follow [docs/ai-propagation-skill.md](docs/ai-propagation-skill.md): state what was done, what was verified with real output, which decisions were made and why, what is unfinished, and the exact next step.
