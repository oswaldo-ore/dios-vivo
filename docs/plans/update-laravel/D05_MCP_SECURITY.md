# D05 — Secure MCP

## Objective
Secure MCP.

## Prerequisites
Complete D04. Follow [MCP_SERVER_PLAN.md](MCP_SERVER_PLAN.md). Middleware belongs in app/Mcp/Presentation/Middleware; business authorization and persistent write guarantees remain in module Application/Infrastructure. Serial medium-risk or high-risk assignments; scope each task to its security responsibility and tests.

## Tasks
- [ ] D05-01 — Implement authentication and identity binding
  - Depends on: phase prerequisites
  - Required reading: `docs/architecture/MCP.md`, `docs/architecture/artifacts/testing/TEST.md`, `docs/architecture/artifacts/application/ACTION.md`, `docs/architecture/artifacts/infrastructure/AUTHORIZATION_ADAPTER.md`.
  - Acceptance: Untrusted identity rejected.
  - Evidence: pending
- [ ] D05-02 — Reuse authorization and isolation
  - Depends on: D05-01
  - Required reading: `docs/architecture/MCP.md`, `docs/architecture/artifacts/testing/TEST.md`, `docs/architecture/artifacts/application/ACTION.md`, `docs/architecture/artifacts/infrastructure/AUTHORIZATION_ADAPTER.md`.
  - Acceptance: Cross-user access denied.
  - Evidence: pending
- [ ] D05-03 — Implement persistent write idempotency
  - Depends on: D05-02
  - Required reading: `docs/architecture/MCP.md`, `docs/architecture/artifacts/testing/TEST.md`, `docs/architecture/artifacts/application/ACTION.md`, `docs/architecture/artifacts/infrastructure/AUTHORIZATION_ADAPTER.md`.
  - Acceptance: Persistent principal/tool/key-scoped idempotency, atomic financial write and result, concurrent duplicate and changed-payload conflict tests pass.
  - Evidence: pending
- [ ] D05-04 — Configure limits and secrets
  - Depends on: D05-03
  - Required reading: `docs/architecture/MCP.md`, `docs/architecture/artifacts/testing/TEST.md`.
  - Acceptance: Limits and redaction verified.
  - Evidence: pending
- [ ] D05-05 — Run negative security tests
  - Depends on: D05-04
  - Required reading: `docs/architecture/MCP.md`, `docs/architecture/artifacts/testing/TEST.md`.
  - Acceptance: Security suite passes.
  - Evidence: pending

## Acceptance
All required tasks verified and evidence recorded; approved exclusions documented.

## Blockers
None recorded.
