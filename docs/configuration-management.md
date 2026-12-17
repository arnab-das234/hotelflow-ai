# Configuration management

## Where configuration lives

| Location | Contents | Committed? |
|---|---|---|
| `backend/config/*.php` | Laravel configuration files; they read values with `env()` and define defaults | yes |
| `backend/.env.example` | Template listing every key the application reads, with empty or obviously local values | yes |
| `backend/.env` | Real local values | **no** (git-ignored) |
| `.tooling/pg-connection.env` | Generated local PostgreSQL socket and port for the dev scripts | **no** (`.tooling/` is git-ignored) |

Rule: `env()` is called only inside `config/*.php`. Application code uses `config('...')`.

## Environment variables

### Current

| Key | Local value (dev only) | Production guidance |
|---|---|---|
| `APP_NAME` | `HotelFlow AI` | same |
| `APP_ENV` | `local` | `production` |
| `APP_DEBUG` | `true` | **`false`**; never enable in production |
| `APP_URL` | `http://localhost:8000` | public HTTPS URL |
| `APP_KEY` | generated | generated per environment; never shared or committed |
| `DB_CONNECTION` | `pgsql` | `pgsql` |
| `DB_HOST`, `DB_PORT` | local Unix socket directory, `5432` | database host and port on the private network |
| `DB_DATABASE` | `hotelflow` | `hotelflow` |
| `DB_USERNAME`, `DB_PASSWORD` | `hotelflow` / local-only password | a dedicated role with a strong password from the secret store |
| `QUEUE_CONNECTION` | `database` | `redis` (assumption A-8) |
| `CACHE_STORE` | `database` | `redis` or another shared store once workers run on more than one server |
| `SESSION_DRIVER` | `database` | `database` or `redis` |
| `FILESYSTEM_DISK` | `local` | a private S3-compatible bucket |
| `MAIL_MAILER` | `log` | a real provider |
| `LOG_CHANNEL` / `LOG_LEVEL` | `stack` / `debug` | `stack` / `info` or stricter, shipped to a central log store |

### Planned (keys will be added to `.env.example` when the integration is built)

WhatsApp Business Cloud API (phone number ID, business account ID, webhook verification token, access token), OCR provider, LLM provider, payment gateway (key ID and secret), and object storage credentials. Each will be stored as a secret, documented here with its purpose, and never written into source files, migrations, tests fixtures with real values, or logs.

## Secrets handling

- Secrets exist only in the environment of the running process: `backend/.env` locally, the secret store or protected environment variables in production.
- Never paste a real token into code, tests, documentation, the change-memory log or a chat message. If a secret is exposed accidentally, rotate it and tell the user.
- Logs must not contain credentials, full identity-document numbers or payment details. Mask such fields in log context.
- The only passwords in the repository are local-only development defaults written by `scripts/dev/setup-backend.sh` (`hotelflow_dev` for the local PostgreSQL role); they grant access to nothing outside the disposable local database.

## Changing configuration

1. Add the key to `backend/.env.example` with an empty or placeholder value.
2. Read it in the relevant `backend/config/*.php` file with a safe default.
3. Add the key to the table above and to [deployment.md](deployment.md) if production needs a specific value.
4. If a new key is required for the application to boot, fail fast with a clear message rather than silently using an insecure default.
