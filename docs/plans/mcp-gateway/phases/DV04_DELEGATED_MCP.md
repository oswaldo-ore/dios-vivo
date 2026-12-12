# DV04 — Secure per-request delegated actor on one MCP connection
Parent: [README](../README.md). Status: pending. Depends DV01, DV03. Complexity high. Worker medium; serial with auth code.

## Objective
One technical Gateway MCP client serves many concurrent WhatsApp users while Dios Vivo derives the **actual existing user** from a verified independent 24h grant.

## Tasks
- [ ] **DV04-01 — Verify laravel/mcp and Sanctum transport behavior.** Depends DV00-04, DV01-02. Inspect locked laravel/mcp 1.4.0 protocol, HTTP middleware, streaming/stateless scope, Request::user(), headers and supported protocol negotiation. Write minimal isolated authentication tests before modifying production middleware. Acceptance: documented real implementation hook, not assumed SDK API. Tests: SDK/Pest and raw authenticated HTTP.
- [ ] **DV04-02 — Integration + delegated session middleware.** Depends DV04-01, DV03-04. On every tools/call validate technical integration and independent opaque grant (provisional X-DV-Delegated-Session), compare integration/project/connection/sender binding and expire/revoke state; derive actor server-side. Do not trust Tool args or Gemini. Keep initialize/tools/list service-only; no actor leakage across same MCP transport. Acceptance: two interleaved users use same service token and receive correctly attributed results; no grant means no user Tool execution. Tests: parallel HTTP requests and invalid cross-sender, grant swap, disabled user.
- [ ] **DV04-03 — Request-scoped actor and finance module port.** Depends DV04-02. Introduce minimal UserContext contract resolved per request and injected into Tools/Actions, not static/global singleton. Resolve business server-side via existing singleton; no business selector. Preserve authenticated user origin for audit; never treat technical token's user_id as finance actor. Acceptance: books.user_id ultimately equals delegated actor; no direct Eloquent in Tools. Tests: actor context injection/unit and integration.
- [ ] **DV04-04 — Negative security, safe errors, limits and architecture docs.** Depends DV04-02/03. Reject forged user_id/actor_id/business_id/role, user-scoped args, missing/expired/revoked grant, wrong integration, unsafe payload. Keep D04 correlation/redaction and add per-integration + per-user throttles. Reconcile docs/architecture/MCP.md and artifact docs with final model; no second server or custom MCP protocol. Acceptance: correct safe 401/403/429 and no sensitive logs; D04 protocol tests updated without losing coverage. Tests: Pest negative matrix, log listener, SDK protocol.

## Compatibility note
Old D05 asserted token owner was actor; this is **superseded for Gateway mode**. Do not silently preserve that assumption. A distinct direct MCP end-user mode is out of scope unless separately approved.

## Rollback
Block user tools, leave service-only discovery; invalidate delegated grants and restore prior D04 smoke-only operation if needed. No anonymous fallback.
