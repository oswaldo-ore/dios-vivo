# Gateway ↔ Dios Vivo integration contract

**Proposed contract v0.2 — user-selected authentication UX (link + six-digit code).** Static Gateway source inspection confirms the existing signed-callback route and URL challenge. The separate numeric code and 24-hour session target are not yet implemented. DV00/GW00 must jointly approve v1.0 after contract tests; do not treat planned extensions as existing endpoints.

## 1. System ownership
| Boundary | Dios Vivo (Laravel) | Gateway (NestJS) |
| --- | --- | --- |
| WhatsApp assistant settings UI | Owns admin UI, authorizes administrator | Owns channel/instance lifecycle and provider configuration |
| Evolution API / QR / webhook | Does not call Evolution directly | Creates instance, retrieves QR/status, receives verified webhooks |
| User credentials / account status | Authority; authenticates existing enabled users and signs callback | Never stores Dios Vivo password; maintains verified channel identity link and Gateway session |
| WhatsApp link challenge + code | Login page and callback client; receives user-entered code after login | Generates URL challenge + six-digit code, validates both, stores channel link and fixed 24h session |
| MCP server / financial data | Server, actor validation, application use cases | Authenticated MCP client, tools/list, tools/call |
| Gemini / conversation | No model credentials or prompts | Model interaction, batching/context, tool proposal |
| Write confirmation | Enforces valid session and idempotency | Owns confirmation UX and pending operation state |

**MVP administration boundary:** Dios Vivo exposes only assistant WhatsApp connection and MCP integration administration. A per-user binding/session list and individual revoke controls are outside the MVP. Keep revocation as an internal security/operations capability; do not add a user-management screen or per-user administration API for this purpose.

## 2. Separate credentials, actors and lifetimes
**A. Dios Vivo → Gateway admin API:** project-scoped service credential, stored encrypted by Dios Vivo, validated by Gateway; used ONLY for channel/connection administration. Rotate/revoke independently.

**B. Gateway → Dios Vivo REST + MCP:** dedicated non-human Gateway integration identity with a narrowly scoped Sanctum personal access token, scoped to the project/connection; never reuse a human administrator's token or web session. This technical Bearer authenticates the service only and may authorize initialize/tools/list; it never supplies the financial actor. Every user tools/call also requires the signed actor assertion in section C. Verify the actual Sanctum guard, token abilities and whether a service identity can be safely represented with the current schema. New identity/schema requires explicit approval.

**C. End-user WhatsApp access:** Gateway owns the WhatsApp channel identity link and fixed 24-hour authenticated session. Dios Vivo remains the IdP: it authenticates an existing active user and sends a signed server-to-server callback. No opaque per-user grant is required by the selected design. The Gateway session expires at authenticated_at + 24h (fixed), with no sliding or message-based renewal. The link can remain after session expiry until revoked.

**MCP authentication:** Gateway uses its project-scoped technical MCP Bearer and existing signed actor assertion in `tools/call.params._meta["gateway/actor-assertion"]` for each `tools/call`. The current assertion is HMAC-signed and expires after 60 seconds; it binds audience, project, connection, Gateway session, tool, execution key and arguments hash. Its current `sub` is Gateway's internal user UUID, not a Laravel user ID. Extend the signed assertion with a stable `externalSubject` claim derived from verified Dios Vivo external identity (e.g. `dios-vivo:user:<stable-user-id>`). Dios Vivo verifies signature and claims, resolves `(issuer, externalSubject)` to its existing user, checks that account remains enabled and creates request-scoped actor context. Technical token principal is never the finance actor. Untrusted user_id/actor_id/business_id/role/tool arguments never set identity. The actor-assertion HMAC secret is distinct from the callback HMAC secret and the technical Bearer; provision and rotate each independently. Verify metadata transport through the installed Laravel MCP SDK before implementation. Do not add a custom X-DV-Delegated-Session header or opaque user grant unless the existing signed assertion fails a documented interoperability test and the user approves a replacement.

## 3. Selected sequence: link + code and 24-hour session

1. Evolution delivers an inbound message. Gateway verifies webhook origin, resolves project/assistant connection and canonical sender identity.
2. If no active Gateway session exists, Gateway creates a single-use login challenge bound to project + connection + channel identity: high-entropy URL secret (existing 32-byte random challenge, stored as a hash), separate six-digit verification code (new requirement, stored as a keyed verifier/HMAC using a server-held pepper, not a bare six-digit hash), ten-minute absolute expiry (target), and maximum five attempts (target).
3. Gateway sends one WhatsApp message containing the Dios Vivo HTTPS login link and six-digit code. Neither value is passed to Gemini or conversation context.
4. The user opens the link. Dios Vivo moves the challenge secret into server-side session state and redirects to a clean URL; the secret must not leak to logs, referrers, analytics or third-party resources.
5. The user signs in using Dios Vivo's existing web login. Dios Vivo verifies the account already exists and is enabled, then shows the code-entry screen identifying the WhatsApp assistant/sender. Link alone or login alone is insufficient.
6. The user enters the six-digit code. Dios Vivo backend sends the existing Gateway signed callback with both server-held challenge_code and user-entered verification_code, plus stable external_subject, phone_e164 and account_active:true.
7. Gateway verifies HMAC headers, issuer, timestamp, nonce and idempotency; atomically validates URL challenge + code + project + connection + observed sender + external subject + active flag. Wrong codes increment attempts; fifth failure locks the challenge. Each distinct code submission has a unique Idempotency-Key; transport retries reuse that same key. Success consumes it once and creates/updates Gateway external identity link and authenticated session.
8. Gateway session expires absolutely at authenticated_at + 24 hours. Messages do not extend expiry; renew_automatically:false; inactivity timeout is 1440 minutes. After expiry the user repeats link + code + login. Assistant QR pairing is unrelated and not repeated.
9. Gateway success message reports configured 24-hour duration. Pending financial writes are not resumed automatically; they must be revalidated and reconfirmed.
10. For each MCP tools/call, Gateway sends technical Bearer plus short-lived signed actor assertion in tools/call.params._meta["gateway/actor-assertion"]. Extend it with verified stable Dios Vivo externalSubject; Dios Vivo validates HMAC, audience, expiry, project, connection, session, tool, execution key and argument hash, maps subject to its own user, checks account enabled and executes under request-scoped actor context.
11. Disabling/revoking a Dios Vivo account immediately blocks new MCP calls at Dios Vivo even if Gateway session has not yet expired. Session-revocation notification can invalidate Gateway UX session; financial authorization never depends only on Gateway session.

**Binding versus session:** verified WhatsApp identity link may persist until revoked; authenticated session is fixed at 24 hours and does not slide.

## 4. Candidate REST contract — route names provisional
| Direction | Operation | Minimum input/response | Rules |
| --- | --- | --- | --- |
| Dios Vivo → Gateway | Create/select assistant connection | project, provider, instance intent → id/status | no provider credentials in browser; idempotent |
| Dios Vivo → Gateway | Get QR/status | connection id → QR short-lived payload/status | never persist QR as permanent data |
| Dios Vivo → Gateway | Disconnect/reconnect | connection id + admin intent → state | explicit admin action, authorization and audit |
| Dios Vivo → Gateway | Configure MCP endpoint | project, URL, secret reference → safe status | validate URL/SSRF; no secret echo |
| Gateway internal | Initiate login | existing channel identity → challenge URL + six-digit code sent to that WhatsApp sender | Gateway-owned challenge, 10-minute TTL, five attempts; not a Dios Vivo REST endpoint |
| Dios Vivo web | Existing login + code entry | authenticated active user + server-held URL challenge + six-digit code | CSRF, rate limit, no secret leakage |
| Dios Vivo backend → Gateway | `POST /internal/v1/auth/authorize-channel` | HMAC body: `project_key`, `challenge_code`, `verification_code`, `external_subject`, `phone_e164`, `account_active` | Existing endpoint; `verification_code` is a planned extension, not currently accepted |
| Gateway → Dios Vivo MCP | `tools/call` | technical Bearer + `tools/call.params._meta["gateway/actor-assertion"]` | Existing assertion mechanism; extend with stable `externalSubject`; 60-second expiry |
| Gateway → Dios Vivo | MCP initialize/tools/list | service credential | no end-user access implied |
| Gateway → Dios Vivo MCP | MCP tools/call | technical Bearer + signed actor assertion in tools/call.params._meta["gateway/actor-assertion"] + tool args | actor resolved from signed externalSubject; writes require idempotency key |

DV00/GW00 must decide if Gateway stores the MCP URL/token by UI API or operator configuration; neither secret shall be returned to Gemini. Avoid an unauthenticated introspection endpoint. Use HTTPS, explicit timeouts, correlation IDs, consistent safe errors and secret rotation. The callback currently requires `X-Gateway-Issuer`, `X-Gateway-Timestamp`, `X-Gateway-Nonce`, `X-Gateway-Signature` and `Idempotency-Key`; canonical input is method, path, timestamp, nonce and SHA-256 of raw body. Add `verification_code` to the signed raw body and Gateway's strict schema. Every distinct code submission uses a new `Idempotency-Key`; reuse the same key only for transport retries of that identical callback.

## 5. Error semantics
REST: stable machine code, HTTP status, safe user message, correlation ID, no raw credentials or financial descriptions. Proposed codes: auth_required, auth_expired, challenge_expired, challenge_consumed, account_disabled, sender_mismatch, integration_revoked, gateway_unavailable, conflict, rate_limited.
MCP: retain JSON-RPC protocol, official SDK error conventions and safe response; expected tool/domain errors use structured isError=true; never disguise an authorization failure as financial data. 401 technical credential; 401/403 on invalid, expired or mismatched actor assertion as verified against SDK transport; rate limits 429 with Retry-After.
Unknown completion of a write: do not tell Gemini or user success until the authoritative result or safe idempotent re-query is available.

## 6. Five Tool contracts: retained MVP
- list_categories(include_disabled?:boolean=false): bounded one-level hierarchy, deterministic, 500 total maximum; no mutation.
- get_balance({}): current singleton business balance as decimal string, no side effects. **Conflict to resolve:** legacy Business::getBusiness() creates the singleton if missing; pure read Tools must not create it. Initialize business during onboarding or return explicit uninitialized error.
- list_movements(date_start?,date_end?,category_id=0,type?,page=1,per_page=25): inclusive dates, at most 366 days, per_page 1..100, deterministic date/id descending, soft-deletes as existing behavior. **Conflict to resolve:** legacy omitted-date default (from start of month 12 months ago through tomorrow) may exceed 366 days. Select a bounded MCP default (proposed last 30 days) without changing the HTTP legacy behavior.
- register_income(idempotency_key,date,amount,description,category_id): 1 movement; adds balance; actor from verified request-scoped Laravel user resolved from the signed actor assertion. Decimal string amount 0.01..999999.99.
- register_expense(same fields): 1 movement; subtracts balance, may go negative per legacy. Writes must commit movement, business balance and idempotency record in one transaction.
No other tools, external actor/user selector, custom registry, prompts or resources in MVP. Gateway discovers official native tools/list; tool metadata may be cached with refresh, never manual per-tool approval.

## 7. Write confirmation and retry
- Gateway creates immutable proposed operation (project, sender, actor session, tool, canonical arguments, tool version, nonce, expiry). Show user exact amount, date, category and type before requesting explicit confirmation.
- Confirmation is bound to original sender/conversation/active 24h session and to a deterministic operation/idempotency key. A changed argument requires new confirmation.
- A pending confirmation does not grant financial execution after session expiry; reject and reauthenticate then reconfirm. No execution based only on Gemini-generated "confirmed" text.
- Dios Vivo enforces unique (business, resolved actor, tool, key), canonical payload hash, same-key same-payload original result, changed payload conflict, transaction rollback, balance row lock/atomic update for **distinct concurrent keys**, request rate limits.
- Queue retries reuse exact key; never issue a new key for an uncertain previous execution; no automatic replay after worker recovery without authoritative deduplication.

## 8. Required isolation and verification
- Same shared business ledger for all active authenticated users; records books.user_id reflects the **actual WhatsApp user resolved to its existing Laravel User**, not the Gateway integration principal.
- Two users interleaving MCP calls cannot leak request-scoped identities; tests include same technical token with different signed actor assertions.
- Forged sender headers, altered actor assertions, missing/wrong integration, cross-channel replay, expired 24h session, disabled user, revocation, link-only login, login-only, wrong/expired/replayed six-digit code, five failed attempts, same/different write retries and concurrent distinct writes all denied or processed exactly once as appropriate.
- Gateway must not allow arbitrary remote MCP URL from an untrusted WhatsApp message; protect SSRF, allowed schemes/hosts, redirects, credentials and response sizes.
- Confirm observed SDK protocol version from installed package; existing D04 tests send 2025-11-25 while archived D07 proposes negotiating 2026-07-28. Do not assume one hard-coded value.
- Offline tests fake Gateway/Evolution/Gemini transport; full external E2E and deployment require separate approval.

## 9. Versioning and sign-off
Contract owner: Dios Vivo for user/finance/auth; Gateway for channel/MCP client. Every API change: ADR or contract revision, contract test on both sides, change log, coordinated deployment/rollback. The signed callback endpoint exists in Gateway source; the separate numeric code and `externalSubject` assertion claim are planned extensions and are not implemented yet.
