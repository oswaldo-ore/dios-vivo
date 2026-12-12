# D04 — Install independent MCP infrastructure

## Objective
Install independent MCP infrastructure.

## Prerequisites
Complete D03 and obtain execution authorization. Read [MCP_SERVER_PLAN.md](MCP_SERVER_PLAN.md). Keep any initial smoke endpoint isolated until D05 security passes.

## Tasks
- [ ] D04-01 — Install compatible official SDK
  - Depends on: phase prerequisites
  - Required reading: `docs/architecture/MCP.md`.
  - Acceptance: Composer resolves SDK without bypasses.
  - Evidence: pending
- [ ] D04-02 — Configure centralized server and registration
  - Depends on: D04-01
  - Required reading: `docs/architecture/MCP.md`, `docs/architecture/artifacts/presentation/MCP_SERVER.md`, `docs/architecture/artifacts/infrastructure/PROVIDER.md`.
  - Allowed scope: app/Mcp/Presentation/Servers, SDK route registration and required providers; no business code.
  - Complexity: medium; worker-medium; serial.
  - Acceptance: Official SDK Streamable HTTP initialization, tools/list and tools/call work in isolated testing; centralized registration and route documented; all MCP presentation files follow app/Mcp/Presentation; no distributed MCP tools.
  - Evidence: pending
- [ ] D04-03 — Configure errors and logs
  - Depends on: D04-02
  - Required reading: `docs/architecture/MCP.md`, `docs/architecture/DEPENDENCY_RULES.md`.
  - Acceptance: Safe errors and correlation verified.
  - Evidence: pending
- [ ] D04-04 — Create harmless test tool
  - Depends on: D04-03
  - Required reading: `docs/architecture/MCP.md`, `docs/architecture/artifacts/presentation/TOOL.md`, `docs/architecture/DEPENDENCY_INJECTION.md`.
  - Allowed scope: app/Mcp/Presentation/Tools and central server registration, isolated tests.
  - Complexity: low; worker-low; serial.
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
