# DV01 — Technical integration identity, secrets and admin authorization
Parent: [README](../README.md). Status: pending. Requires DV00 and contract, schema and roadmap approval. Stage 1: DV01-01/03/04. Stage 2: DV01-02 after Stage 1. Complexity: high. Worker: medium, serial security implementation.

## Objective
Make one Gateway service able to authenticate to Dios Vivo REST/MCP without impersonating end users; establish scoped, auditable two-way service credentials while resolving end-user identity separately through the signed actor assertion.

## Tasks
- [ ] **DV01-01 — Integration model and manager authorization.** Depends DV00-04 and explicit approval of the [base WhatsApp migration](../references/CONTRACT_SCHEMA_AND_VERIFICATION.md#delivery-1--create-gateway_integrations-dv01-01). Create only `gateway_integrations` with the approved WhatsApp columns; apply the server-side gate and directly relevant legacy account protections in CONTRACT §2. Acceptance: singleton/encryption verified; no unauthorized access or privilege changes. Tests: isolated MySQL migration/repository, Pest web/API denial and CSRF.
- [ ] **DV01-02 — Gateway→Dios Vivo service identity.** Depends DV01-01/04, verified project and assistant selection from the first DV02-02 delivery, and separate authorization for the technical MCP schema extension. Does not depend on QR renewal or reconnect. Reuse Sanctum non-human principal, scoped PAT and contract states. Enforce type/project/connection/abilities, including with first-party sessions. Acceptance: technical discovery tested; no financial call without verified actor; human/revoked/expired/wrong-scope tokens denied. Apply per-integration MCP limits. Tests: valid, missing, revoked, wrong project, abilities and cross-connection.
- [ ] **DV01-03 — Dios Vivo→Gateway admin client credentials.** Depends DV00-04 and DV01-01. Keep canonical URL in operator configuration and the admin Bearer encrypted; transfer credentials server-to-server only. Constrain URL scheme, host, DNS/IP, redirects, size, timeout and TLS per contract. Acceptance: no credentials in logs or browser; safe failure/revocation. Tests: fake Gateway HTTP, SSRF, redirects, authorization and rotation.
- [ ] **DV01-04 — Audit and service rate limits.** Depends DV01-03. Implement admin rate limits, safe integration audit (actor, action, timestamp, connection, correlation, status) and credential lifecycle hooks. Technical MCP limits in DV01-02 and actor replay/rate limits in DV04-04. Acceptance: admin abuse bounded and no passwords, QR, proofs, assertions or finance payload in audit. Tests: rate limit, rotation concurrency and redaction.

## Proposed touched areas
Use a separate `app/Modules/Gateway` module with constructor-injected Actions, contracts and REST infrastructure under the [directory standards](../../../architecture/DIRECTORY_STRUCTURE.md). Keep the native MCP server outside that module. Unit tests + Pest integration.

## Rollback
Disable integration and revoke both direction credentials; remove UI access, stop Gateway calls; data migration rollback only in synthetic/approved environment.
