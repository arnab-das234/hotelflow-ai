# Rules

Project-wide rules for implementation and collaboration. Conventions for naming and layout live in [CONVENTIONS.md](CONVENTIONS.md); this file states the rules and the reason behind each.

## Scope and requirements

- R1. Implement only what [prd.md](prd.md) justifies. A table, endpoint or job needs a requirement ID behind it; say which one when you add it.
- R2. Do not invent product behaviour. When a requirement is silent, record the gap in [assumptions.md](assumptions.md) and choose the smallest reversible interpretation.
- R3. The approved baseline document is the tie-breaker when sources disagree. Update `prd.md` to match it.

## Money and financial data

- R4. Never store or compute money with floating point. Use `numeric` columns and exact arithmetic.
- R5. Posted folio transactions are immutable. Corrections are new reversal or adjustment entries that reference the original.
- R6. Each billable event posts at most once. Enforce this with a database unique constraint on the event reference in addition to any application check.
- R7. Discounts, adjustments, refunds and exceptional charges require an authorized staff approval record. The AI agent never performs them.

## Data ownership and tenancy

- R8. The Laravel application is the only writer of business data.
- R9. Every hotel-owned table carries `hotel_id`. Reads and writes go through code that scopes by the current hotel; code must not assume a single hotel.
- R10. Identity documents and other guest personal data are stored privately, served only through short-lived signed URLs, and every access is logged.

## Code change practice

- R11. Small vertical slices: one migration, one endpoint or one job at a time, each with tests, style checks passing and documentation updated in the same change.
- R12. Inspect before editing. Do not reformat, rename or overwrite code you were not asked to change.
- R13. Never commit secrets or real credentials. `.env` files are git-ignored; `.env.example` holds keys with empty or obviously local values only.
- R14. Migrations must run forward on PostgreSQL and roll back cleanly. Never edit a migration that has run in a shared or production environment; add a new one.
- R15. Report results truthfully. State what was run and what was observed; if something could not be verified, say why.

## Agent autonomy

- R16. Follow [agentic-error-boundary.md](agentic-error-boundary.md). Stop and ask before irreversible actions, before contacting external services with real credentials, and before changing prices, taxes, folio posting or invoice numbering.
- R17. After three failed attempts at the same approach, stop repeating it, record what was tried in [change-memory.md](change-memory.md) and choose a different approach or report the blocker.

## Documentation

- R18. Documentation describes the code as it is. Mark planned components as planned; never describe them as implemented.
- R19. Each rule lives in one document. Link to it elsewhere instead of copying it.
- R20. Record every meaningful change, discovery, decision and fix in [change-memory.md](change-memory.md); record durable decisions in [memory.md](memory.md).
