# DV01 — WhatsApp administration in Dios Vivo

Scope: Dios Vivo Laravel only. Gateway provides the external REST API and manages Evolution. Do not modify Gateway.
Objective: deliver exactly the six administrator functions below. This phase does not implement MCP configuration, finance Tools, Gemini, WhatsApp user login or user sessions.

## Tasks

- [ ] **DV01-01 — Persist the minimum Gateway administration configuration.** Store only the project/server identifiers and encrypted Gateway admin credential needed for this WhatsApp integration. One configured project, one Evolution server and one assistant account. Keep schema limited to this delivery; do not add MCP PAT, actor replay or finance idempotency columns here. Test migration apply/rollback/reapply in isolated MySQL, encryption, empty initial state and singleton constraint. Obtain approval for this exact migration before DDL.
- [ ] **DV01-02 — Implement the Gateway REST client.** Inject a dedicated client/contract for the audited assistant endpoints. Canonical URL and project key come from server configuration/persistence, never browser input. HTTPS, host/IP allowlist, no redirects, TLS verification, bounded timeouts/responses, correlation ID, safe errors and secret redaction. Test with Laravel HTTP fakes and blocked unexpected traffic.
- [ ] **DV01-03 — Build the Dios Vivo administrator panel.** Dedicated module slice with thin controllers, one Request/Resource/Action per use case, application/client contracts and infrastructure adapters. Server-side enabled-admin authorization; Blade visibility is not authorization. CSRF and recent password confirmation for destructive/reconnect operations. Do not build a second panel in Gateway.
- [ ] **DV01-04 — Complete the six WhatsApp lifecycle functions.** (1) Show panel; (2) start connection; (3) display Gateway-returned QR transiently with `no-store`; (4) poll and display actual connection status; (5) renew QR; (6) disconnect and reconnect after explicit confirmation. Reconcile uncertain create/reconnect outcomes by durable idempotency key/status; never blindly repeat mutations. Unit-test state/error mapping; Feature-test authorization, CSRF, QR no-cache, polling, renew, disconnect, reconnect, timeout and duplicate submissions.

## Architecture boundary

Create the Gateway integration module incrementally only when each artifact is needed. Keep Controllers thin (one Action call), Requests separate, Resources separate, one Action per use case, repository contracts separate from Eloquent repositories, and the REST client separate from business Actions. No monolithic GatewayService, direct HTTP in controllers, Eloquent in Actions, or unrelated legacy refactor.

## Explicit exclusions

No MCP connection panel/provisioning, Sanctum technical principal, actor assertion, finance Tools, Gemini runtime, webhook receiver, WhatsApp sender linking, challenge/code, 24-hour session or Gateway code/plan changes.

## Exit criteria

An authorized Dios Vivo administrator can perform all six functions through the panel using the external Gateway API. The QR and state shown come from Gateway responses, credentials never reach the browser/logs, and isolated Unit/Feature tests pass. This phase does not require a real WhatsApp E2E; the owner performs it separately.
