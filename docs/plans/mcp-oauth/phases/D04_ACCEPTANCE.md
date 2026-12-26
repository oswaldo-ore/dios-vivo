# D04 — Final acceptance and handoff

## Tasks

- [ ] **DV-OAUTH-04 — Verify final protected MCP release candidate**
  - Depends on: DV-OAUTH-03 accepted; Gateway F07 joined proof available.
  - Complexity: medium; orchestrator review; serial.
  - Allowed scope: acceptance documentation, targeted corrections within approved reservation, repeat relevant isolated regressions; no production/live deployment.
  - Affected flows: login/consent, protected discovery and calls, token expiry/refresh/revoke, finance/idempotency, WhatsApp administration, obsolete protocol denial and isolation.
  - Acceptance: run existing Pest suite once with dedicated test DB, verify final OAuth path from MCP client, two independent users (no cross-user data), enabled/disabled/revoked, token scope/resource, read plus explicitly confirmed write and no replay on uncertain calls; verify unaffected ordinary web/API/WhatsApp. Record exact command/results and rollback/runbook, tested version/registration configuration and remaining limits. Live WhatsApp E2E requires separate user authorization; no false production-ready claim.
  - Evidence: pending.
