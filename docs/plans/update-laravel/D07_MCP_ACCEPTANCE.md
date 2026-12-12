# D07 — Verify independent MCP

## Objective
Verify independent MCP.

## Prerequisites
Complete D06. Follow [MCP_SERVER_PLAN.md](MCP_SERVER_PLAN.md).

## Tasks
- [ ] D07-01 — Verify protocol and schemas
  - Depends on: phase prerequisites
  - Required reading: `docs/architecture/MCP.md`, `docs/architecture/artifacts/testing/TEST.md`.
  - Acceptance: Initialization and discovery pass.
  - Evidence: pending
- [ ] D07-02 — Verify authorized operations
  - Depends on: D07-01
  - Required reading: `docs/architecture/MCP.md`, `docs/architecture/artifacts/testing/TEST.md`.
  - Acceptance: Read and write contracts pass.
  - Evidence: pending
- [ ] D07-03 — Verify negative cases
  - Depends on: D07-02
  - Required reading: `docs/architecture/MCP.md`, `docs/architecture/artifacts/testing/TEST.md`.
  - Acceptance: Errors, isolation and idempotency pass.
  - Evidence: pending
- [ ] D07-04 — Run Inspector and regression
  - Depends on: D07-03
  - Required reading: `docs/architecture/MCP.md`, `docs/architecture/artifacts/testing/TEST.md`.
  - Acceptance: Independent authenticated Streamable HTTP client and Inspector evidence, complete regression, negative security tests, clean install and client handoff recorded; no Gateway dependency.
  - Evidence: pending

## Acceptance
All required tasks verified and evidence recorded; approved exclusions documented.

## Blockers
None recorded.
