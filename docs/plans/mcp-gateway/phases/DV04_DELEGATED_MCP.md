# DV04 — Verify Gateway signed actor assertion per MCP request

Parent: [README](../README.md). Status: pending. Depends DV01, DV03. Complexity high. Worker medium; serial with auth code.

## Objective
Use Gateway's existing HMAC actor assertion on every MCP tool invocation, with technical Bearer authenticating the service and a stable external subject identifying the actual Dios Vivo user. Do not introduce a second opaque grant/header unless interoperability proves it necessary.

## Tasks
- [ ] **DV04-01 — Verify Gateway assertion contract and SDK metadata transport.** Depends DV00-04, DV01-02. Inspect Gateway HmacMcpActorAssertion, _meta.gateway/actor-assertion, key provisioning, canonical JSON/HMAC, audience, expiry, argument hash and laravel/mcp 1.4.0 metadata handling. Acceptance: raw HTTP/MCP fixture proves exact signed metadata arrives unchanged at Laravel middleware; documented cryptographic contract. Tests: protocol fixture and invalid signature/metadata.
- [ ] **DV04-02 — Verify signed assertion and derive Laravel actor.** Depends DV04-01, DV03-04, Gateway F07-12. Verify HMAC, issuer, audience, iat/exp, project, connection, session, tool, execution key and canonical arguments hash. Resolve signed externalSubject through issuer mapping to an existing Laravel user and check is_enabled on every tool call. Acceptance: Gateway internal sub/user UUID is never used as Laravel user ID; user_id/actor_id/business_id/tool fields from Gemini are ignored/rejected; no valid assertion means no user tool execution. Tests: invalid/expired/tampered claims, disabled user and wrong audience.
- [ ] **DV04-03 — Request-scoped actor context.** Depends DV04-02. Inject resolved Laravel user into Tools/Actions through per-request context, not static/global singleton. Same technical token may serve many WhatsApp users; concurrent calls cannot share identity. Acceptance: books.user_id is resolved Laravel user; no cross-request leakage. Tests: parallel calls with different external subjects.
- [ ] **DV04-04 — Negative security, safe errors, limits and architecture docs.** Depends DV04-02/03. Reject forged claims, wrong project/connection, replayed execution key, missing/expired session assertion, disabled user and unsafe payload. Keep D04 correlation/redaction and add per-integration + per-user throttles. Acceptance: safe 401/403/429; no secrets or full assertions in logs. Tests: Pest negative matrix, log listener, SDK protocol.
- [ ] **DV04-05 — Revocation and bounded assertion lifetime.** Depends DV04-02. Ensure disabled/revoked Dios Vivo user is rejected on each tool call; define Gateway session revocation propagation and document maximum residual validity of already-issued 60-second assertions. Acceptance: no new assertion after Gateway session revocation and no stale financial authorization beyond agreed bound. Tests: revocation during queue delay and assertion expiry boundary.

## Compatibility note
The previous draft proposed X-DV-Delegated-Session and a 256-bit grant issued by Dios Vivo. This is superseded by observed Gateway signed actor assertion in _meta.gateway/actor-assertion. Reintroduce another mechanism only after a failing compatibility test and explicit approval.

## Rollback
Reject user tool calls if assertion validation fails; keep only technical service authentication for initialize/tools/list. No fallback to trusting Gateway technical token owner or caller-supplied user IDs.
