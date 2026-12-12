# DV02 — WhatsApp assistant administration from Dios Vivo
Parent: [README](../README.md). Status: pending. Depends DV01; Gateway GW01 contract verified. Complexity medium. Worker medium; may run in parallel with DV03 only after shared config/schema ownership separated.

## Objective
Admin can attach and manage **assistant WhatsApp number** through Gateway REST → Evolution API; this does not log in end users.

## Tasks
- [ ] **DV02-01 — Configuration view and server-side guard.** Depends DV01-01, DV00-04. Scope: integrations/assistant UI, dedicated controller/request/resource/action/client contracts. Acceptance: manager can configure known Gateway project/assistant connection, service status and MCP endpoint metadata; ordinary users rejected server-side. Tests: feature auth/CSRF validation.
- [ ] **DV02-02 — Lifecycle REST calls.** Depends DV02-01, Gateway GW01-02. Implement gateway adapter to create/find instance, get QR, poll/refresh status, disconnect/reconnect and select provider where supported by real API. QR is transient and never treated as user account binding. Acceptance: scan-needed, connected, expired QR, disconnected, provider failure, offline, duplicate clicks shown accurately; no false "connected" statuses. Tests: HTTP fake with actual contract fixtures, timeout, duplicate and exception paths.
- [ ] **DV02-03 — MCP URL/token settings and connection health.** Depends DV01-02/03. Display configured MCP URL (/mcp/dios-vivo), masked technical credential metadata, expiry/rotation/revocation; call real Gateway connection-test operation once agreed; never expose token raw except at creation. Acceptance: endpoint/provider URL errors are actionable and safe; no secrets in browser/logs. Tests: status endpoints, key rotation, negative security.
- [ ] **DV02-04 — Admin visibility of user bindings/sessions.** Depends DV03-03. Read-only list with masked sender, user, binding state, grant issued/expires and revoke action. Acceptance: revoke propagates to MCP immediately; account data minimized; no permission bypass. Tests: authorization, revocation and privacy.

## Layering
Controller invokes one Action, each Request/Resource independent. Gateway calls only through infrastructure adapter; no HTTP calls from Blade/controllers/Actions directly. Do not store Evolution sessions in Dios Vivo or duplicate Gateway channel provider storage.

## Rollback
Disable admin integration and Gateway connection, retain/revoke bindings as explicit operator decision; QR never persisted.
