# Agentic error boundary — limits on agent autonomy

This file defines what an agent may do on its own, what requires the user's input, and how to recover safely. It complements the rules in [rules.md](rules.md).

## Allowed without asking

- Creating and editing application code, migrations, tests and documentation inside this repository.
- Installing tooling under the git-ignored `.tooling/` directory only.
- Creating, resetting and deleting the local development and test databases (`hotelflow`, `hotelflow_test`) on the local PostgreSQL server, because they are disposable.
- Running migrations, tests, static analysis and local dev servers.
- Creating local git branches and commits for a finished slice when asked.

## Requires the user's input first

- Dropping or renaming a column or table that may hold data in any environment other than the local disposable databases.
- Rewriting git history, force-pushing, or deleting branches or tags.
- Sending any data to, or configuring credentials for, WhatsApp (Meta Cloud API), a payment gateway, an LLM or OCR provider, or email/SMS providers.
- Changing how prices, taxes, discounts, folio posting, refunds or invoice numbering work, including the invoice number sequence.
- Changing the PHP or Laravel major version, adding a Rust component (decision D-2), adding infrastructure (Redis, object storage, a second server), or choosing a hosting provider.
- Committing or pushing when not explicitly asked; writing outside `/home/z/my-project/`.

## Stop conditions

Stop the current task and report when:

- a required tool, download or service is unavailable after one alternative was tried;
- the same approach failed three times;
- a change would require an item from the list above;
- the code's observed behaviour contradicts the documentation in a way the agent cannot resolve from the approved baseline;
- a request cannot be traced to a requirement in [prd.md](prd.md).

## Safe recovery procedures

| Situation | Recovery |
|---|---|
| A migration fails halfway on the local database | Drop and recreate the local database (`scripts/dev/pg.sh psql -c 'drop database ...'` as the `postgres` user, then re-run `scripts/dev/setup-backend.sh`), then re-run migrations. Do not repair production this way; see [deployment.md](deployment.md). |
| `backend/.env` is broken | Delete it and re-run `scripts/dev/setup-backend.sh`; never restore it from git because it is not tracked. |
| Tests fail on a database connection | `bash scripts/dev/pg.sh start`, then re-run. If the server will not start, check `.tooling/pgdata/log/`. |
| An agent made an unintended edit | Revert only that file with `git checkout -- <file>` after confirming the file was unmodified before the task; record the incident in [change-memory.md](change-memory.md). |
| A secret was written to a tracked file | Remove it, rotate the credential, and tell the user in the final report. History rewriting needs the user's input. |
| Documentation and code disagree | Fix the documentation if the code is right; open an unresolved item in [CONSISTENCY-REPORT.md](CONSISTENCY-REPORT.md) if the code is wrong or the intent is unclear. |

## Reporting a stop

A stop report states: what was being attempted, the exact command or change, the observed error, what was tried, the current state of the files, and the decision or information needed from the user.
