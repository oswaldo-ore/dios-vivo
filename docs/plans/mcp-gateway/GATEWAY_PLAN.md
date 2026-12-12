# Gateway companion plan — export to separate project

Status: proposed planning handoff only. This file lives in Dios Vivo for cross-project coordination; **do not implement Gateway from within this repository**. Gateway's own code and existing F00–F08 must be inspected before creating an authoritative Gateway-local checklist. Duplicate work is prohibited.

## Mandatory preflight for Gateway agent
Ask the user whether to link the Dios Vivo project directory in read-only mode to inspect the actual routes/ai.php, official MCP Server, identity contract, proposed REST routes and active plan. Ask before reading any local foreign directory; if access unavailable use exported docs. Verify own NestJS and Evolution implementation, existing debounce/inbox/outbox, provider webhooks, Gemini tools, generic MCP discovery/client, QR and REST flows. Reconcile previous Gateway F00–F08 and regressions; do not mark tasks complete based on prior conversation.

## Target flow
WhatsApp sender -> Evolution API -> Gateway verified channel identity -> Gateway sends login link + six-digit code -> Dios Vivo existing web login -> authenticated code entry -> HMAC signed callback -> Gateway creates fixed 24h session -> Gemini tool proposal -> Gateway validation + confirmation -> Gateway MCP client with technical token + 60-second signed actor assertion carrying stable Dios Vivo externalSubject -> Dios Vivo tools/call verifies assertion and active user -> structured response -> Gemini explanation -> WhatsApp delivery.

## Proposed phases and atomic task IDs
### GW00 — Inventory, compatibility and approved joint contract
- [ ] GW00-01 Inspect actual existing Gateway modules, F00–F08 status, provider docs, APIs, QR/session, Gemini integration, MCP client and storage. Depends: access authorization. Acceptance: evidence-linked reuse/change matrix. Verification: read-only trace and existing tests; no code change. Scope: Gateway docs only; serial discovery.
- [ ] GW00-02 Compare observed APIs/DTOs/auth against Dios Vivo CONTRACT v0.2. Decide final endpoint names, callback code/idempotency semantics, actor-assertion claim and metadata transport, sender canonicalization, operational hostnames and cross-project tests. Depends GW00-01 and Dios Vivo DV00. Acceptance: jointly approved CONTRACT v1.0 mirrored identically; unresolved mismatches recorded. No speculative endpoints.

### GW01 — Project integration and assistant connection
- [ ] GW01-01 Reuse or minimally extend existing project connection CRUD/activation for Dios Vivo, provider selection and encrypted credentials; SSRF and project isolation. Depends GW00-02. Acceptance: connect, reconnect, revoke and test without rebuild; no unsafe URL, tokens never displayed in responses/logs. Verification: REST/E2E with fake providers.
- [ ] GW01-02 Expose existing or minimal admin REST operations to connect Evolution instance, obtain short-lived QR, status, disconnect/reconnect. Depends GW01-01. Acceptance: Dios Vivo panel can administer own connection; provider state transitions/expired QR verified. Tests: provider fake, API authorization and failure cases.

### GW02 — Verified WhatsApp sender and conversation routing
- [ ] GW02-01 Verify Evolution webhook origin, dedupe inbound events, canonicalize sender JID and avoid confusing groups/broadcasts/assistant number; bind to project+instance+sender. Depends GW00-01, GW01-01. Acceptance: forged/replayed/cross-project events cannot impersonate user. Tests: webhook integrations, fake provider.
- [ ] GW02-02 Reuse conversation context/debounce and project routing; suppress financial execution for unauthenticated senders. Depends GW02-01. Acceptance: non-financial authentication prompt; no MCP tool call without a valid Gateway session. Tests: isolated multi-user sessions.

### GW03 — Login link + code, 24-hour session and revocation
- [ ] GW03-01 Reuse the existing login flow to create a URL challenge plus separate six-digit code, both single-use with a 10-minute expiry and five-attempt code limit, and send both to the originating WhatsApp sender; never capture passwords/code in Gemini. Depends GW00-02, GW02-01, Dios Vivo DV03. Acceptance: user receives challenge; pending/expired/replay safe; rate limited. Tests: fake Dios Vivo REST.
- [ ] GW03-02 Receive Dios Vivo's HMAC authorize-channel callback containing URL challenge secret + six-digit verification_code; verify both atomically and create Gateway's own fixed 24h session. Do not issue a separate opaque user grant. Depends GW03-01. Acceptance: URL challenge/code never enter Gemini, logs or callback responses; both proofs are consumed once; two users coexist. Tests: key swap, invalid sender, status retries.
- [ ] GW03-03 Expire/revoke the local Gateway authenticated session on its fixed 24h deadline, account revocation and disconnection; never auto-refresh or resume a previously unconfirmed write. Depends GW03-02. Acceptance: at 24h exactly, prompt new login; previous pending action cannot execute. Tests with clock control.

### GW04 — Native MCP client and Gemini
- [ ] GW04-01 Reuse generic MCP client and connect with stored technical credential to /mcp/dios-vivo. Depends GW00-02, GW01-01. Acceptance: initialize/tools/list dynamic, safe re-discovery/server switch without recompilation; native protocol negotiation. Tests: mock MCP transport and actual disposable endpoint separately.
- [ ] GW04-02 Convert native Tool JSON schema into Gemini function calls, validate requests and strip caller-selected actor fields. Depends GW04-01, GW03-02. Acceptance: no manual tool approval/catalog; Gemini cannot choose actor/project/MCP URL; safe response mapping. Tests: tool schema drift and malicious prompts.
- [ ] GW04-03 Attach project technical Bearer plus signed actor assertion per tools/call; include stable Dios Vivo externalSubject and never cache actor context across users. Depends GW04-02, Dios Vivo DV04. Acceptance: interleaved users share technical MCP client without identity leaks; session expiry checked before each call. Tests: concurrent actor swap and rejection.

### GW05 — Confirmation, idempotency and reliable delivery
- [ ] GW05-01 Reuse existing structured decision/confirmation state for register_income and register_expense; bind proposal to actor+sender+project+tool+args+expiry. Depends GW04-02. Acceptance: immutable confirmation and no model-only authorization. Tests: cancel, changed amount, replay, cross-user.
- [ ] GW05-02 Generate persistent immutable idempotency key per approved operation and preserve across retries; no double mutation after retry/restart. Depends GW05-01, DV06. Acceptance: uncertain result is reconciled safely; no invented success message. Tests: worker retries, queue crash, timeouts and duplicate event.
- [ ] GW05-03 Send structured result to Gemini for explanation and WhatsApp output; preserve privacy, bounded context and delivery retry. Depends GW05-02. Acceptance: user-specific results never cross conversations; no secret prompts. Tests: fake Gemini and Evolution provider.

### GW06 — End-to-end acceptance and deployment handoff
- [ ] GW06-01 Run joint cross-service contract suite with two users, one shared MCP technical connection, 24h fixed session expiry, 10-minute challenge expiry, security revocation, QR failure, sender impersonation, link-only/login-only/code failure, assertion subject mapping, concurrent writes and all five tools. Depends GW01–GW05 + Dios Vivo DV07. Acceptance: automated suite and correlation evidence; external transports mocked.
- [ ] GW06-02 Validate real WhatsApp QR scan/sending and live network separately **only upon specific authorization**. Acceptance: verified provider session and delivery; no production financial writes. Deployment separately gated; capture rollback and secret rotation.

## Scope restrictions
Gateway never stores Dios Vivo user passwords, never owns finance ledger or a duplicate ACL. Avoid new tool catalog, per-tool approval, duplicate idempotency business store, external MCP auth provider client or direct DB connection. The user must approve edits to any other repo. Gateway may use its own database for channel identity links, protected login challenge/code verifiers, fixed 24-hour authenticated sessions, conversations and queue safety, not financial state. No separate opaque per-user grant is issued by Dios Vivo. Per-user binding/session administration screens and individual revoke UI are outside the MVP; retain internal security/operations revocation.

## Proposed Gateway destination
docs/plans/dios-vivo-integration/README.md + CONTRACT.md + execution/historical notes. After GW00, split tasks into bounded phase files using Gateway's own plan skill/template and preserve existing F task IDs/history. This handoff is not a replacement for its current execution plan.
