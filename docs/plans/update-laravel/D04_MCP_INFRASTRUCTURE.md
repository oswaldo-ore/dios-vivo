# D04 — Laravel MCP MVP foundation

## Objective
Install the compatible official SDK and expose one authenticated remote Streamable HTTP Server.

## Prerequisites
D03 accepted; execution authorized. Read MCP_SERVER_PLAN.md and official Laravel MCP documentation.

## Tasks
- [ ] D04-01 — Verify SDK compatibility and install
  - Check PHP/Laravel constraints against target and Composer lock.
  - Install laravel/mcp without platform bypasses; record exact version and API source.
  - Acceptance: Composer checks and SDK boot tests pass.
- [ ] D04-02 — Register central Server and HTTP route
  - Publish official routes/ai.php; configure one Streamable HTTP endpoint and McpServer (extending Laravel\\Mcp\\Server).
  - Verify app/Mcp/Presentation/Servers custom location against PSR-4, SDK discovery and generator. Laravel generator defaults to app/Mcp/Servers; do not create duplicate Servers.
  - Acceptance: authenticated initialize and tools/list work; registration documented.
- [ ] D04-03 — Define metadata and safe errors
  - Server name/instructions, safe error mapping and redacted correlation logs.
  - Acceptance: purpose is clear; no secrets or internal traces exposed.
- [ ] D04-04 — Add harmless smoke Tool
  - One Tool file in app/Mcp/Presentation/Tools; remove or replace during D06.
  - Acceptance: tools/call works without database mutation.
- [ ] D04-05 — Verify SDK tests and Inspector
  - Acceptance: initialization, discovery and execution evidence recorded.

## Exclusions
No custom catalog, ToolSearch, Resources, Prompts, Apps, Skills, streaming, local STDIO, Gateway or production exposure.

## Acceptance
All tasks verified; endpoint remains authenticated and isolated.
