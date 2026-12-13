# DV02 — WhatsApp assistant administration from Dios Vivo
Parent: [README](../README.md). Status: pending. Stage 1: DV02-01/02 after admin baseline; Stage 2: DV02-03 after technical PAT; Stage 4: DV02-05 consumption fixture. Joint Gateway verification in DV07. Complexity medium. Worker medium.

## Objective
Admin can attach and manage **assistant WhatsApp number** through Gateway REST → Evolution API; this does not log in end users.

## Tasks
- [ ] **DV02-01 — Configuration view and server-side guard.** Depends DV01-01/03/04. Scope: assistant UI, dedicated controller/request/resource/action and REST client contracts. Acceptance: authorized manager can configure the assistant and see connection state; ordinary users rejected server-side. Tests: feature auth/CSRF validation. MCP configuration belongs to DV02-03.
- [ ] **DV02-02 — Lifecycle REST calls.** Depends DV02-01. First delivery: start one configured assistant connection via Gateway REST, request/show a transient QR and poll status. Tests: Unit mappings, Pest Feature with HTTP fakes for contract, timeout, duplicate and exception paths. QR renewal and disconnect/reconnect remain requirements of this task for a later delivery; do not mark it complete on the first slice. Joint Gateway GW01-02 verification in DV07. No MCP configuration, end-user binding or finance work in the first delivery.
- [ ] **DV02-03 — MCP URL/token settings and connection health.** Depends DV01-02/03. Display canonical URL and safe expiry/rotation/revocation metadata; use Gateway configuration, test and activation APIs from Laravel. Acceptance: fail safely on uncertain provisioning; never expose raw credentials in browser or logs. Tests: status endpoints, key rotation, negative security.
**DV02-04 — Deferred (post-MVP; outside the approved MVP scope).** Do not build a per-user binding/session listing, individual session details, or UI/API controls to revoke a user's link/session. Keep only internal security/operations revocation and Dios Vivo's per-call account-enabled check. Revisit this capability only through a separately approved future plan. Tests: authorization, revocation and privacy.

- [ ] **DV02-05 — Simulate Gateway consumption of the read catalog.** Depends DV02-03 and DV05-01–03. Publish shared synthetic catalog/argument/result/error vectors. Verify native discovery, structured proposal validation, fake query/result, correlation, timeout and safe retry with fixtures. No runtime Gemini clone, model-chosen credentials or normal-route finance calls. Gateway owns implementation in GW02/GW04 and joint verification in DV07.

## Layering
Controller invokes one Action, each Request/Resource independent. Gateway calls only through infrastructure adapter; no HTTP calls from Blade/controllers/Actions directly. Do not store Evolution sessions in Dios Vivo or duplicate Gateway channel provider storage.

## MVP exclusions
Per-user binding/session administration, user-specific session listings and individual revoke controls are deferred. Internal security/operations revocation remains available.

## Rollback
Disable admin integration and Gateway connection, retain/revoke bindings as explicit operator decision; QR never persisted.
