# DV04 — Verify Gateway signed actor assertion per MCP request

Parent: [README](../README.md). Status: pending. Stage 7 after DV01 and DV03. Complexity high. Worker medium; serial with auth code. Local security prerequisite for DV05-04 and DV06-05.

## Objective
Use Gateway's existing HMAC actor assertion on every MCP tools/call, with technical Bearer authenticating the service and a stable externalSubject identifying the actual Dios Vivo user. The assertion's current sub remains the Gateway internal user UUID; it must never be treated as a Laravel user ID. Do not introduce a second opaque grant/header unless interoperability proves it necessary.

## Tasks
- [ ] **DV04-01 — Verify Gateway assertion contract and SDK metadata transport.** Depends DV01-02 and DV03-07. Reuse audited assertion and SDK component evidence. Verify raw HTTP/MCP on the authenticated Laravel route with synthetic signed `tools/call.params._meta["gateway/actor-assertion"]`, byte-for-byte canonicalization and negotiated contract protocol. Tests: wire fixture and invalid signature/metadata; Gateway parity in DV07.
- [ ] **DV04-02 — Verify signed assertion and derive Laravel actor.** Depends DV04-01, DV03-04. Implement CONTRACT §5 bindings with synthetic fixtures, including `externalSubject`, `jti` and atomic replay protection; resolve the enabled Laravel user. Acceptance: never use Gateway `sub` or caller-selected actor fields; invalid/missing assertion denies execution. Tests: tampered/expired claims, duplicate assertion, disabled user and wrong audience. Gateway parity in DV07.
- [ ] **DV04-03 — Request-scoped actor context.** Depends DV04-02. Inject resolved Laravel user into Tools/Actions through per-request context, not static/global singleton. Same technical token may serve many WhatsApp users; concurrent calls cannot share identity. Acceptance: books.user_id is resolved Laravel user; no cross-request leakage. Tests: parallel calls with different external subjects.
- [ ] **DV04-04 — Negative security, safe errors, limits and architecture docs.** Depends DV04-02/03. Reject forged claims, wrong project/connection, replayed `jti`, missing/expired assertion, disabled user and unsafe payload. A fresh assertion may reuse the original write execution key only under the financial idempotency contract. Keep D04 correlation/redaction and add per-integration/user throttles. Acceptance: safe 401/403/429, no secrets or assertions in logs. Tests: Pest negative matrix, log listener, SDK protocol.
- [ ] **DV04-05 — Revocation and bounded assertion lifetime.** Depends DV04-02. Ensure disabled/revoked Dios Vivo user is rejected on each tool call; define Gateway session revocation propagation and document maximum residual validity of already-issued 60-second assertions. Acceptance: no new assertion after Gateway session revocation and no stale financial authorization beyond agreed bound. Tests: revocation during queue delay and assertion expiry boundary.

## Compatibility note
The previous draft proposed X-DV-Delegated-Session and a 256-bit grant issued by Dios Vivo. This is superseded by observed Gateway signed actor assertion in tools/call.params._meta["gateway/actor-assertion"]. Reintroduce another mechanism only after a failing compatibility test and explicit approval.

## Rollback
Reject user tool calls if assertion validation fails; keep only technical service authentication for initialize/tools/list. No fallback to trusting Gateway technical token owner, Gateway internal sub as Laravel ID, or caller-supplied user IDs. Do not add an opaque delegated-grant token/header unless a failing SDK interoperability test and explicit approval justify it.
