# DV01 — Technical integration identity, secrets and admin authorization
Parent: [README](../README.md). Status: pending. Depends: DV00 accepted + CONTRACT v1.0. Complexity: high. Worker: medium, serial security implementation.

## Objective
Make one Gateway service able to authenticate to Dios Vivo REST/MCP without impersonating end users; establish scoped, auditable two-way service credentials while resolving end-user identity separately through the signed actor assertion.

## Tasks
- [ ] **DV01-01 — Integration model and manager authorization.** Depends DV00-04. Allowed scope: minimal Integration config/repository/migration and server-side admin guard; no global RBAC. Determine approved administrator/owner rule from existing auth or explicitly approve minimal owner setting. Acceptance: ordinary active user cannot configure QR, tokens or URLs; unauthorized direct REST requests denied. Tests: Pest web/API 401/403, CSRF, privilege misuse and isolated DB. Schema approval required.
- [ ] **DV01-02 — Gateway→Dios Vivo service identity.** Depends DV01-01. Reuse Sanctum with an approved non-human identity, a real personal access token with integration-only abilities; no regular user token. Route guards enforce credential type, project/connection scope, active integration and token ability even with first-party session behavior; protect against arbitrary user token. Acceptance: service initialize/tools-list authorized; regular-user token cannot act as gateway integration; revoked/expired service token denied. Tests: valid, missing, revoked, wrong project, wrong abilities and cross-connection.
- [ ] **DV01-03 — Dios Vivo→Gateway admin client credentials.** Depends DV00-04 and DV01-01. Store gateway URL and credential encrypted; mask after issuance; show secrets once only; support rotation and safe connectivity test. All outbound calls constrain URL scheme, host/redirects, DNS/IP, size, timeout and TLS, using contract-approved allowlist. Acceptance: no token/QR in logs/API/HTML; safe failure/revocation. Tests: fake Gateway HTTP, SSRF, redirect, auth failures, key rotation.
- [ ] **DV01-04 — Audit and service rate limits.** Depends DV01-02/03. Safe integration log (actor, action, timestamp, connection id, correlation id, status), per-service limits, deletion/rotation hooks. Acceptance: replay/abuse bounded; audit cannot leak passwords, URL challenges, numeric codes, actor assertions or financial payload. Tests: rate limit, concurrent rotations, redaction.

## Proposed touched areas
app/Modules/Integrations/{Application,Domain,Infrastructure}, middleware and config, optional migration; specific names/fields approved in DV00. No duplicate MCP Server class or OAuth/Passport. Unit tests + Pest integration.

## Rollback
Disable integration and revoke both direction credentials; remove UI access, stop Gateway calls; data migration rollback only in synthetic/approved environment.
