# D08 — Integrate Gateway after separate approval

## Objective
Integrate Gateway after separate approval.

## Prerequisites
Complete D07. Separate integration approval required.

## Tasks
- [ ] D08-01 — Register MCP endpoint and credentials
  - Depends on: phase prerequisites
  - Required reading: `docs/architecture/MCP.md`, `docs/architecture/artifacts/testing/TEST.md`.
  - Acceptance: Authenticated connection works.
  - Evidence: pending
- [ ] D08-02 — Verify discovery and identity binding
  - Depends on: D08-01
  - Required reading: `docs/architecture/MCP.md`, `docs/architecture/artifacts/testing/TEST.md`.
  - Acceptance: Automatic discovery and trusted identity verified.
  - Evidence: pending
- [ ] D08-03 — Integrate WhatsApp administration
  - Depends on: D08-02
  - Required reading: `docs/architecture/MCP.md`, `docs/architecture/artifacts/testing/TEST.md`.
  - Acceptance: Gateway owns channel administration.
  - Evidence: pending
- [ ] D08-04 — Verify end-to-end conversation
  - Depends on: D08-03
  - Required reading: `docs/architecture/MCP.md`, `docs/architecture/artifacts/testing/TEST.md`.
  - Acceptance: Confirmation and execution pass without duplicated financial logic.
  - Evidence: pending

## Acceptance
All required tasks verified and evidence recorded; approved exclusions documented.

## Blockers
None recorded.
