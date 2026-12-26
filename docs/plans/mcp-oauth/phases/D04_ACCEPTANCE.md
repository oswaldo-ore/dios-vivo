# D04 — Final acceptance and handoff

## Tasks

- [ ] **DV-OAUTH-04 — Verify final protected MCP release candidate**
  - Depends on: DV-OAUTH-03 accepted; no consumer project task or deployment prerequisite.
  - Complexity: medium; orchestrator review; serial.
  - Allowed scope: acceptance documentation, targeted corrections within approved reservation, repeat relevant isolated regressions; no production/live deployment.
  - Affected flows: login/consent, protected discovery and calls, token expiry/refresh/revoke, finance/idempotency, WhatsApp administration, obsolete protocol denial and isolation.
  - Acceptance: run existing Pest suite once with dedicated test DB, verify final OAuth path from the generic isolated MCP test client, two independent users (no cross-user data), enabled/disabled/revoked, token scope/resource, authorized read/write, idempotent duplicate requests and no duplicate business mutation; verify unaffected ordinary web/API/WhatsApp. Record exact command/results and rollback/runbook, tested version/registration configuration and remaining limits. Independent release-candidate acceptance requires no real consumer integration or live WhatsApp. Verify affected-consumer readiness and approve real credential revocation and deployment separately before production cutover; no false production-ready claim.
  - Evidence: pending.
