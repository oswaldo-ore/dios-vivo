# D07 — Verify independent MCP MVP

## Objective
Prove Dios Vivo MCP is independently usable, authenticated and safe before Gateway integration.

## Prerequisites
D06 accepted; use isolated D02 runtime and synthetic database.

## Tasks
- [ ] D07-01 — Verify protocol and native discovery
  - Authenticated Streamable HTTP initialize, tools/list and tools/call.
  - Exactly the approved MVP catalogue is exposed; no custom registry divergence.
- [ ] D07-02 — Verify read Tools
  - Categories, balance and movements; schema, bounds, filters and business isolation.
- [ ] D07-03 — Verify write Tools
  - Income and expense, decimal correctness, atomicity, retry and concurrent idempotency.
- [ ] D07-04 — Verify security and regressions
  - Unauthorized, forged identity, cross-business, invalid input, safe errors and rate limits.
  - Run full D02 HTTP/Blade regression; MCP Inspector evidence and client setup handoff recorded.

## Acceptance
Independent authenticated MCP client discovers and invokes all approved MVP Tools; security and regression tests pass; no Gateway dependency. Fixes reopen the owning task.
