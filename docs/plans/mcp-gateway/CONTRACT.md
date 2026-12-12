# Gateway ↔ Dios Vivo integration contract

**Proposed contract v0.1 — NOT yet confirmed against Gateway source.** DV00/GW00 must inspect real Gateway routes, DTOs, provider configuration, deployment/networking and MCP client, then publish a joint approved v1.0; do not implement guessed endpoint paths.

## 1. System ownership
| Boundary | Dios Vivo (Laravel) | Gateway (NestJS) |
| --- | --- | --- |
| Users / passwords / account status | Authority | Never stores password; stores temporary binding/session reference |
| WhatsApp assistant settings UI | Owns admin UI, authorizes administrator | Owns channel/instance lifecycle and provider configuration |
| Evolution API / QR / webhook | Does not call Evolution directly | Creates instance, retrieves QR/status, receives verified webhooks |
| User binding/challenges | Authority and persistence | Sends challenges via real sender channel; requests status |
| 24h authorization | Issues, verifies, expires, revokes | Stores session handle securely; discards upon expiration |
| MCP server / financial data | Server, actor validation, application use cases | Authenticated MCP client, tools/list, tools/call |
| Gemini / conversation | No model credentials or prompts | Model interaction, batching/context, tool proposal |
| Write confirmation | Enforces valid session and idempotency | Owns confirmation UX and pending operation state |

## 2. Separate credentials, actors and lifetimes
**A. Dios Vivo → Gateway admin API:** project-scoped service credential, stored encrypted by Dios Vivo, validated by Gateway; used ONLY for channel/connection administration. Rotate/revoke independently.

**B. Gateway → Dios Vivo REST + MCP:** dedicated non-human gateway integration identity with narrowly scoped Sanctum personal access token, scoped to project/connection; never reuse a human administrator's token or web session. Implementation must verify the actual Sanctum guard, token abilities and whether a service identity can be safely represented with current schema. New identity/schema requires explicit approval.

**C. End-user WhatsApp access:** random opaque grant at least 256 bits entropy, hashed at rest in Dios Vivo, encrypted in Gateway. Bound to gateway integration, project, WhatsApp connection, **canonical verified sender identity** and existing user ID. Expires at authenticated_at + 24h (fixed); new messages do not extend it. No direct presentation to WhatsApp or Gemini; revoke immediately by account disabling, binding revocation, logout or administrator revocation. An account link can remain after expiration; the grant does not.

**MCP authentication:** /mcp/dios-vivo validates the technical integration Bearer and, **on each user Tool call**, an independent delegated-grant header, provisionally X-DV-Delegated-Session. Middleware resolves user ID server-side from hashed grant plus trusted integration; verifies active user, binding, channel and unexpired grant; stores request-scoped actor context. The technical token principal is not the finance actor. Untrusted user_id/actor_id/business_id/role/tool arguments never set identity. MCP initialize and tools/list may use only the technical identity, while tools/call always requires a valid user grant.

**Important:** adding custom auth headers must be tested against laravel/mcp 1.4.0 actual HTTP middleware and the Gateway MCP client; if not feasible use a reviewed equivalent transport binding with the same properties, not a plain user ID or a forged tool argument. Statefulness of MCP must not cache an actor across concurrent user requests.

## 3. Example sequence: first login / reauthentication
1. A genuine Evolution webhook arrives at Gateway; Gateway verifies provider origin, deduplicates, extracts canonical sender (prefer stable JID; phone number alone is not authority) and identifies project/assistant connection.
2. No valid stored 24h grant. Gateway sends "authenticate" response and initiates a rate-limited challenge with Dios Vivo through its service API.
3. Dios Vivo issues single-use high-entropy challenge ID and separate short code, proposed 5-minute TTL, bound to project + connection + sender. No account is attached yet and no financial Tool can execute.
4. Gateway delivers the short code or secure URL solely to the originating verified WhatsApp sender. User opens Dios Vivo's real HTTPS web application and signs in using existing authentication. A code/link by itself must never grant an account session.
5. In an authenticated Dios Vivo web page the user confirms the specific WhatsApp sender/assistant connection and proves possession using the challenge/code. Consume challenge atomically; bind phone/JID to user, disallow collision with another user, handle already-linked and re-link cases safely.
6. Dios Vivo creates one fixed 24h user grant (hashed in DB). Gateway, authenticated as the registered integration, receives the opaque grant through a protected server-to-server completion/status exchange associated with that exact challenge/sender. The web UI never leaks grant to WhatsApp or JS.
7. Gateway stores encrypted grant with expiry, acknowledges successful authentication, resumes or asks user to repeat the pending query safely; no mutation is automatically replayed.
8. Subsequent Tool calls carry both technical credential and grant. Dios Vivo revalidates both on **each call**, including after a queued delay. At expiration require fresh login; no sliding extension or automatic refresh.

**Binding versus session:** a user can remain bound to WhatsApp after expiration, but must reauthenticate every 24 hours.

## 4. Candidate REST contract — route names provisional
| Direction | Operation | Minimum input/response | Rules |
| --- | --- | --- | --- |
| Dios Vivo → Gateway | Create/select assistant connection | project, provider, instance intent → id/status | no provider credentials in browser; idempotent |
| Dios Vivo → Gateway | Get QR/status | connection id → QR short-lived payload/status | never persist QR as permanent data |
| Dios Vivo → Gateway | Disconnect/reconnect | connection id + admin intent → state | explicit admin action, authorization and audit |
| Dios Vivo → Gateway | Configure MCP endpoint | project, URL, secret reference → safe status | validate URL/SSRF; no secret echo |
| Gateway → Dios Vivo | Start auth challenge | project, connection, verified sender, request id → challenge id, expiry | service-auth only, bounded, dedupe |
| Gateway → Dios Vivo | Read challenge result | challenge id + verified sender → pending/approved/denied, one-time grant | integration/channel/sender match and one-time claim |
| Dios Vivo web | Confirm binding/login | authenticated web user + challenge + proof → success | CSRF, one-time, brute-force throttles |
| Gateway → Dios Vivo | Revoke/inspect grant | delegated grant reference → active/expired/revoked | no raw grants in logs or UI |
| Gateway → Dios Vivo | MCP initialize/tools/list | service credential | no end-user access implied |
| Gateway → Dios Vivo | MCP tools/call | service credential + delegated grant + tool args | actor derived server-side; writes require idempotency key |

DV00/GW00 must decide if Gateway stores the MCP URL/token by UI API or operator configuration; neither secret shall be returned to Gemini. Avoid an unauthenticated introspection endpoint. Use HTTPS, explicit timeouts, correlation IDs, consistent safe errors and secret rotation.

## 5. Error semantics
REST: stable machine code, HTTP status, safe user message, correlation ID, no raw credentials or financial descriptions. Proposed codes: auth_required, auth_expired, challenge_expired, challenge_consumed, account_disabled, sender_mismatch, integration_revoked, gateway_unavailable, conflict, rate_limited.
MCP: retain JSON-RPC protocol, official SDK error conventions and safe response; expected tool/domain errors use structured isError=true; never disguise an authorization failure as financial data. 401 technical credential; 403/401 on invalid/expired delegated grant as verified against SDK transport; rate limits 429 with Retry-After.
Unknown completion of a write: do not tell Gemini or user success until the authoritative result or safe idempotent re-query is available.

## 6. Five Tool contracts: retained MVP
- list_categories(include_disabled?:boolean=false): bounded one-level hierarchy, deterministic, 500 total maximum; no mutation.
- get_balance({}): current singleton business balance as decimal string, no side effects. **Conflict to resolve:** legacy Business::getBusiness() creates the singleton if missing; pure read Tools must not create it. Initialize business during onboarding or return explicit uninitialized error.
- list_movements(date_start?,date_end?,category_id=0,type?,page=1,per_page=25): inclusive dates, at most 366 days, per_page 1..100, deterministic date/id descending, soft-deletes as existing behavior. **Conflict to resolve:** legacy omitted-date default (from start of month 12 months ago through tomorrow) may exceed 366 days. Select a bounded MCP default (proposed last 30 days) without changing the HTTP legacy behavior.
- register_income(idempotency_key,date,amount,description,category_id): 1 movement; adds balance; actor from delegated context. Decimal string amount 0.01..999999.99.
- register_expense(same fields): 1 movement; subtracts balance, may go negative per legacy. Writes must commit movement, business balance and idempotency record in one transaction.
No other tools, external actor/user selector, custom registry, prompts or resources in MVP. Gateway discovers official native tools/list; tool metadata may be cached with refresh, never manual per-tool approval.

## 7. Write confirmation and retry
- Gateway creates immutable proposed operation (project, sender, actor session, tool, canonical arguments, tool version, nonce, expiry). Show user exact amount, date, category and type before requesting explicit confirmation.
- Confirmation is bound to original sender/conversation/active 24h session and to a deterministic operation/idempotency key. A changed argument requires new confirmation.
- A pending confirmation does not grant financial execution after session expiry; reject and reauthenticate then reconfirm. No execution based only on Gemini-generated "confirmed" text.
- Dios Vivo enforces unique (business, resolved actor, tool, key), canonical payload hash, same-key same-payload original result, changed payload conflict, transaction rollback, balance row lock/atomic update for **distinct concurrent keys**, request rate limits.
- Queue retries reuse exact key; never issue a new key for an uncertain previous execution; no automatic replay after worker recovery without authoritative deduplication.

## 8. Required isolation and verification
- Same shared business ledger for all active authenticated users; records books.user_id reflect **actual WhatsApp user**, not integration principal.
- Two users interleaving MCP calls cannot leak request-scoped identities; tests include same technical token for different grants.
- Forged sender headers, swapped grants, missing/wrong integration, cross-channel replay, expired grant, disabled user, revocation, login code brute force, same/different write retries and concurrent distinct writes all denied or processed exactly once as appropriate.
- Gateway must not allow arbitrary remote MCP URL from an untrusted WhatsApp message; protect SSRF, allowed schemes/hosts, redirects, credentials and response sizes.
- Confirm observed SDK protocol version from installed package; existing D04 tests send 2025-11-25 while archived D07 proposes negotiating 2026-07-28. Do not assume one hard-coded value.
- Offline tests fake Gateway/Evolution/Gemini transport; full external E2E and deployment require separate approval.

## 9. Versioning and sign-off
Contract owner: Dios Vivo for user/finance/auth; Gateway for channel/MCP client. Every API change: ADR or contract revision, contract test on both sides, change log, coordinated deployment/rollback. No assertion that Gateway endpoints presently exist until GW00 evidence.
