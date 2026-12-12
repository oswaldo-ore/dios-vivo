# DV03 — WhatsApp sender linking and fixed 24-hour login

Parent: [README](../README.md). Status: pending. Depends DV01 and approved joint auth contract v0.2. Complexity high. Worker medium; serial for authentication implementation.

## Objective
Allow an existing, enabled Dios Vivo user to authenticate the WhatsApp sender through **Option A: a login link plus a separate six-digit one-time code**. Dios Vivo authenticates the account and signs a callback; Gateway validates both challenge proofs and owns the WhatsApp identity link and fixed 24-hour session.

## Tasks
- [ ] **DV03-01 — Confirm identity ownership and minimal persistence.** Depends DV00-04, DV01-01. Confirm Gateway owns ChannelIdentity, LoginChallenge, IdentityLink and AuthenticatedSession; Dios Vivo does not create a duplicate Gateway session or opaque 24h grant. Dios Vivo maps stable external_subject to an existing Laravel user and may persist only minimal callback audit/replay evidence if required. Acceptance: schema ownership and privacy/retention documented; no redundant user-binding/grant tables. Any schema change requires explicit approval.
- [ ] **DV03-02 — Receive the Gateway login link safely.** Depends DV03-01 and Gateway F07-09. Reuse existing Dios Vivo web login route with the high-entropy challenge query parameter. Move secret into server-side session state and redirect to a clean URL; prevent leakage in access logs, analytics, Referer headers and third-party scripts. Acceptance: challenge is not retained in browser storage, application logs or referrer; unauthenticated user is redirected to existing login without losing server-side challenge state. Tests: HTTP feature, redirect, session isolation and log redaction.
- [ ] **DV03-03 — Authenticated six-digit code-entry step.** Depends DV03-02. After existing login, verify Laravel user already exists and is enabled; show which WhatsApp assistant/sender is being linked; render a six-character numeric code field preserving leading zeroes. Require CSRF, rate limit and explicit user confirmation. Acceptance: link alone, login alone or code alone cannot link; user cannot replace challenged sender from browser input. Tests: guest, wrong account, disabled account, missing/invalid code, cross-session challenge and CSRF.
- [ ] **DV03-04 — HMAC signed Gateway callback.** Depends DV03-03 and Gateway F07-10. Laravel backend—not browser—posts to POST /internal/v1/auth/authorize-channel using X-Gateway-Issuer, X-Gateway-Timestamp, X-Gateway-Nonce, X-Gateway-Signature and Idempotency-Key; use one key per distinct code submission and reuse it only for a transport retry. Signed raw body contains project_key, server-held challenge_code, submitted verification_code, external_subject (stable dios-vivo:user:<id>), phone_e164 and account_active:true. Acceptance: exact canonical signature and timestamp/nonce/replay rules verified; no HMAC secret, URL challenge or callback token exposed to browser/WhatsApp/Gemini/logs. Tests: signature fixture, altered body, stale timestamp, replay, timeout and idempotent retry.
- [ ] **DV03-05 — Fixed 24-hour Gateway session contract.** Depends DV03-04 and Gateway F07-11. Gateway consumes URL challenge and numeric code atomically, then creates its own session with absolute expiry at successful authentication + 24 hours, no sliding renewal. Dios Vivo does not issue a second user session/grant for Gateway. Acceptance: configuration and confirmation message show 24 hours; messages do not extend expiry; re-login required at 24h; no Dios Vivo opaque user grant is created. Tests: clock at 23:59:59 and 24:00:00.
- [ ] **DV03-06 — Account disablement, sender collision and revocation.** Depends DV03-04. Ensure only existing enabled users can authorize; Gateway checks callback phone against verified sender bound to challenge; prevent one WhatsApp identity from linking to another account without explicit unlink/recovery. Every MCP call is still checked by Dios Vivo against current user status. Define optional signed session-revocation notification in joint contract. Acceptance: disabled user cannot login or execute; sender mismatch/collision/revocation denied; no password stored in Gateway. Tests: collision, disabled, revoked, race and concurrent challenge.
- [ ] **DV03-07 — Cross-project auth contract fixtures.** Depends DV03-04, DV04-02 and Gateway F07-12. Maintain shared fixtures for callback headers/body, HMAC canonicalization, external subject, actor assertion and error outcomes. Acceptance: same fixtures pass on Laravel and Gateway without real secrets; contract version pinned by both projects.

## User experience
1. WhatsApp assistant sends a Dios Vivo login link and separate six-digit code.
2. User opens link and signs in with existing Dios Vivo account.
3. Dios Vivo asks for code and displays WhatsApp identity being linked.
4. User enters code and confirms; Laravel sends signed callback server-to-server.
5. Gateway confirms link and starts a fixed 24-hour session.
6. After 24 hours user repeats link + code + login; no QR scan is required again.

Never collect passwords in WhatsApp, never ask Gemini to handle the code, never put secrets in query logs or browser storage, and never allow user-supplied actor IDs.

## Rollback
Disable callback issuance and revoke Gateway sessions through authorized identity-access controls; retain or revoke channel link only under approved privacy policy. No anonymous financial access.
