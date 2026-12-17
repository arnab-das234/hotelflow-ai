# AI propagation skill — passing context between agents and tasks

Use this whenever handing work to another agent, starting a new session, or resuming after a break. The goal is that the next agent can continue without rediscovering or undoing anything. The receiving agent's first step is always to read [../AGENTS.md](../AGENTS.md), then this file's handover, then [change-memory.md](change-memory.md) for the most recent entries.

## What the handing-off agent records

Write the handover as a new entry at the end of [change-memory.md](change-memory.md) using this structure:

1. **Task and requirement** — what was requested and the requirement ID in [prd.md](prd.md).
2. **State at start** — relevant git state and anything found that differed from the documentation.
3. **What changed** — every file created, modified or deleted, with a one-line reason for each.
4. **What was verified** — the exact commands run and their observed results (test counts, exit codes, HTTP responses). Anything not verified is listed under "Not verified" with the reason.
5. **Decisions** — each choice, the alternatives considered and why this one was chosen. Link the decision record in [architecture.md](architecture.md) when it is architectural.
6. **Problems and resolutions** — failures encountered, what caused them and how they were fixed, including approaches that did not work.
7. **Open items and assumptions** — anything unresolved, with the matching entry in [assumptions.md](assumptions.md).
8. **Next step** — one concrete, small next action and the files it is expected to touch.

## What the receiving agent does

1. Read the handover and the files it lists before making changes.
2. Run `git status` and the required checks to confirm the state described in the handover; if the observed state differs, stop and record the difference rather than continuing as if it matched.
3. Treat the handover as a description of a past state, not as permission: rules in [rules.md](rules.md) and the limits in [agentic-error-boundary.md](agentic-error-boundary.md) still apply.
4. Carry forward every open item and assumption; never silently drop one.

## Durable knowledge

A handover is chronological. Decisions that future work must respect are also written to [memory.md](memory.md) (decisions, lessons, environment facts) and [assumptions.md](assumptions.md) (unverified beliefs and how to validate them). If a discovery contradicts a documented decision, update the decision record and say in the change-memory entry that it changed.
