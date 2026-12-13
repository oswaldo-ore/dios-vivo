# DV02 — Laravel Gateway identity adapter

Scope: Dios Vivo Laravel only. Gateway is assumed to have already authenticated the WhatsApp sender and to issue the signed actor assertion defined in CONTRACT.md. This is not the WhatsApp login/link/code/session implementation.
Objective: establish the minimum secure identity boundary required before finance Tools so every MCP call resolves to the correct existing enabled Dios Vivo user.

## Tasks

- [ ] **DV04-01 — Technical MCP service principal.** Create/reuse the dedicated non-human Sanctum principal and narrowly scoped abilities for discovery/call. Keep it separate from all human users. Use the existing Sanctum token store; no wildcard ability and no token-owner-as-actor fallback. Test missing, revoked, expired, human and wrong-ability tokens.
- [ ] **DV04-02 — Verify Gateway actor assertion.** Read the assertion from the exact SDK `tools/call.params._meta["gateway/actor-assertion"]` location. Verify original signed bytes, HMAC key version, issuer, audience, project, connection, session, tool, scope, arguments hash, `iat`, `exp` and `jti`. Apply bounded clock skew and fail closed. Do not trust Gemini arguments or caller-supplied identity.
- [ ] **DV04-03 — Resolve the existing Laravel user.** Accept only canonical `externalSubject = dios-vivo:user:<positive decimal users.id>`; parse losslessly, query the existing User by primary key, and reject missing, deleted or disabled accounts. Do not create an external-subject mapping table, infer by phone, use Gateway's internal `sub`, or change `books.user_id`.
- [ ] **DV04-04 — Atomic replay protection.** Persist/claim `(integration_id,jti)` atomically in the dedicated replay table. Reject duplicate assertions and database failures. A legitimate retry must carry a fresh assertion/jti and the same financial idempotency key/arguments.
- [ ] **DV04-05 — Request-scoped actor context.** Attach the resolved User to the current MCP request and explicitly pass it through Tool → DTO → Action. Never mutate global Laravel Auth, static state, singleton properties or session state. Verify simultaneous requests for different users cannot leak identity.

## Tests and acceptance

Unit tests for claim parsing, signature, canonical bytes, audience/scope/arguments hash, expiry and subject parsing. Feature tests against the actual MCP HTTP route and installed SDK using synthetic fixed HMAC keys, technical PATs and enabled/disabled users. Cover two users under one service token, wrong project/connection/tool, missing or forged assertion, expired/future assertion, replay, DB failure and concurrent requests. No live Gateway dependency is required for these tests.

## Explicit exclusions

No WhatsApp link/code UI, phone verification, challenge creation/verification, 10-minute expiry implementation, 24-hour session implementation, Gateway callback/issuer changes, Gemini orchestration, user mapping table, null `books.user_id`, fake/default actor or finance Tools in this phase.

## Exit criteria

The normal MCP call path can authenticate the Gateway service, verify a valid signed actor, resolve the existing enabled Laravel user and provide an isolated request-scoped user context. All invalid or ambiguous cases fail closed. The adapter is ready for the five finance Tools.
