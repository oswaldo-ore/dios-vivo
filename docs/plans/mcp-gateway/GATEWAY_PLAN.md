# Gateway companion plan — export to separate project

Status: proposed planning handoff only. This file lives in Dios Vivo for cross-project coordination; **do not implement Gateway from within this repository**. Gateway's own code and existing F00–F08 must be inspected before creating an authoritative Gateway-local checklist. Duplicate work is prohibited.

## Mandatory preflight for Gateway agent
Ask the user whether to link the Dios Vivo project directory in read-only mode to inspect the actual routes/ai.php, official MCP Server, identity contract, proposed REST routes and active plan. Ask before reading any local foreign directory; if access unavailable use exported docs. Verify own NestJS and Evolution implementation, existing debounce/inbox/outbox, provider webhooks, Gemini tools, generic MCP discovery/client, QR and REST flows. Reconcile previous Gateway F00–F08 and regressions; do not mark tasks complete based on prior conversation.

## Target flow
WhatsApp sender -> Evolution API -> Gateway channel ownership -> resolve 24h Dios Vivo grant -> Gemini tool proposal -> Gateway validation + confirmation -> Gateway MCP client with technical token AND delegated user grant -> Dios Vivo tools/call -> structured response -> Gemini explanation -> WhatsApp delivery.

## Proposed phases and atomic task IDs
### GW00 — Inventory, compatibility and approved joint contract
- [ ] GW00-01 Inspect actual existing Gateway modules, F00–F08 status, provider docs, APIs, QR/session, Gemini integration, MCP client and storage. Depends: access authorization. Acceptance: evidence-linked reuse/change matrix. Verification: read-only trace and existing tests; no code change. Scope: Gateway docs only; serial discovery.
- [ ] GW00-02 Compare observed APIs/DTOs/auth against Dios Vivo CONTRACT v0.1. Decide final endpoint names, token exchange, idempotency, sender canonicalization, operational hostnames and cross-project tests. Depends GW00-01 and Dios Vivo DV00. Acceptance: signed-off CONTRACT v1.0 mirrored identically; unresolved mismatches recorded. No speculative endpoints.

### GW01 — Project integration and assistant connection
- [ ] GW01-01 Reuse or minimally extend existing project connection CRUD/activation for Dios Vivo, provider selection and encrypted credentials; SSRF and project isolation. Depends GW00-02. Acceptance: connect, reconnect, revoke and test without rebuild; no unsafe URL, tokens never displayed in responses/logs. Verification: REST/E2E with fake providers.
- [ ] GW01-02 Expose existing or minimal admin REST operations to connect Evolution instance, obtain short-lived QR, status, disconnect/reconnect. Depends GW01-01. Acceptance: Dios Vivo panel can administer own connection; provider state transitions/expired QR verified. Tests: provider fake, API authorization and failure cases.

### GW02 — Verified WhatsApp sender and conversation routing
- [ ] GW02-01 Verify Evolution webhook origin, dedupe inbound events, canonicalize sender JID and avoid confusing groups/broadcasts/assistant number; bind to project+instance+sender. Depends GW00-01, GW01-01. Acceptance: forged/replayed/cross-project events cannot impersonate user. Tests: webhook integrations, fake provider.
- [ ] GW02-02 Reuse conversation context/debounce and project routing; suppress financial execution for unauthenticated senders. Depends GW02-01. Acceptance: non-financial authentication prompt; no MCP tool call without valid grant. Tests: isolated multi-user sessions.

### GW03 — Login challenge, 24h grant and revocation
- [ ] GW03-01 Implement challenge client to Dios Vivo REST, safe WhatsApp login message and pending state; never capture passwords/OTP in Gemini. Depends GW00-02, GW02-01, Dios Vivo DV03. Acceptance: user receives challenge; pending/expired/replay safe; rate limited. Tests: fake Dios Vivo REST.
- [ ] GW03-02 Receive verified completion via polling/secured callback (as signed contract); encrypt/store grant per project+connection+sender, fixed 24h expiry. Depends GW03-01. Acceptance: grant not exposed in chat/log; two users coexist. Tests: key swap, invalid sender, status retries.
- [ ] GW03-03 Invalidate local grants on expiry/401, account revocation and disconnection; never auto-refresh session or resume a previously unconfirmed write. Depends GW03-02. Acceptance: at 24h exactly, prompt new login; previous pending action cannot execute. Tests with clock control.

### GW04 — Native MCP client and Gemini
- [ ] GW04-01 Reuse generic MCP client and connect with stored technical credential to /mcp/dios-vivo. Depends GW00-02, GW01-01. Acceptance: initialize/tools/list dynamic, safe re-discovery/server switch without recompilation; native protocol negotiation. Tests: mock MCP transport and actual disposable endpoint separately.
- [ ] GW04-02 Convert native Tool JSON schema into Gemini function calls, validate requests and strip caller-selected actor fields. Depends GW04-01, GW03-02. Acceptance: no manual tool approval/catalog; Gemini cannot choose actor/project/MCP URL; safe response mapping. Tests: tool schema drift and malicious prompts.
- [ ] GW04-03 Attach correct delegated grant per individual tools/call (no shared cached actor). Depends GW04-02, Dios Vivo DV04. Acceptance: interleaved users share technical MCP client without identity leaks; session expiry checked before each call. Tests: concurrent actor swap and rejection.

### GW05 — Confirmation, idempotency and reliable delivery
- [ ] GW05-01 Reuse existing structured decision/confirmation state for register_income and register_expense; bind proposal to actor+sender+project+tool+args+expiry. Depends GW04-02. Acceptance: immutable confirmation and no model-only authorization. Tests: cancel, changed amount, replay, cross-user.
- [ ] GW05-02 Generate persistent immutable idempotency key per approved operation and preserve across retries; no double mutation after retry/restart. Depends GW05-01, DV06. Acceptance: uncertain result is reconciled safely; no invented success message. Tests: worker retries, queue crash, timeouts and duplicate event.
- [ ] GW05-03 Send structured result to Gemini for explanation and WhatsApp output; preserve privacy, bounded context and delivery retry. Depends GW05-02. Acceptance: user-specific results never cross conversations; no secret prompts. Tests: fake Gemini and Evolution provider.

### GW06 — End-to-end acceptance and deployment handoff
- [ ] GW06-01 Run joint cross-service contract suite with two users, one shared MCP technical connection, 24h fixed expiry, revocation, QR failure, sender impersonation, concurrent writes and all five tools. Depends GW01–GW05 + Dios Vivo DV07. Acceptance: automated suite and correlation evidence; external transports mocked.
- [ ] GW06-02 Validate real WhatsApp QR scan/sending and live network separately **only upon specific authorization**. Acceptance: verified provider session and delivery; no production financial writes. Deployment separately gated; capture rollback and secret rotation.

## Scope restrictions
Gateway never stores Dios Vivo user passwords, never owns finance ledger or a duplicate ACL. Avoid new tool catalog, per-tool approval, duplicate idempotency business store, external MCP auth provider client or direct DB connection. The user must approve edits to any other repo. Gateway may use its own database for encrypted temporary grants, conversations and queue safety, not financial state.

## Proposed Gateway destination
docs/plans/dios-vivo-integration/README.md + CONTRACT.md + execution/historical notes. After GW00, split tasks into bounded phase files using Gateway's own plan skill/template and preserve existing F task IDs/history. This handoff is not a replacement for its current execution plan.
