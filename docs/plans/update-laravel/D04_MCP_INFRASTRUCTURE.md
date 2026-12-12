# D04 — Install independent MCP infrastructure

## Objective
Install independent MCP infrastructure.

## Prerequisites
Complete D03.

## Tasks
- [ ] D04-01 — Install compatible official SDK
  - Depends on: phase prerequisites
  - Required reading: `docs/architecture/MCP.md`.
  - Acceptance: Composer resolves SDK without bypasses.
  - Evidence: pending
- [ ] D04-02 — Configure server and modular registration
  - Depends on: D04-01
  - Required reading: `docs/architecture/MCP.md`, `docs/architecture/artifacts/presentation/MCP_SERVER.md`, `docs/architecture/artifacts/infrastructure/PROVIDER.md`.
  - Acceptance: Standard transport and discovery work.
  - Evidence: pending
- [ ] D04-03 — Configure errors and logs
  - Depends on: D04-02
  - Required reading: `docs/architecture/MCP.md`, `docs/architecture/DEPENDENCY_RULES.md`.
  - Acceptance: Safe errors and correlation verified.
  - Evidence: pending
- [ ] D04-04 — Create harmless test tool
  - Depends on: D04-03
  - Required reading: `docs/architecture/MCP.md`, `docs/architecture/artifacts/presentation/TOOL.md`, `docs/architecture/DEPENDENCY_INJECTION.md`.
  - Acceptance: Tool executes in isolation.
  - Evidence: pending
- [ ] D04-05 — Verify with Inspector
  - Depends on: D04-04
  - Required reading: `docs/architecture/MCP.md`, `docs/architecture/artifacts/testing/TEST.md`.
  - Acceptance: Initialization, discovery and execution evidenced.
  - Evidence: pending

## Acceptance
All required tasks verified and evidence recorded; approved exclusions documented.

## Blockers
None recorded.
