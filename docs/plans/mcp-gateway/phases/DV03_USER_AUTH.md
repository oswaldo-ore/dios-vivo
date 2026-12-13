# DV03 — WhatsApp sender linking and fixed 24-hour login

Parent: [README](../README.md). Status: pending. Stage 6. Depends DV01, isolated DV06-01–04 preparation and approved v1.0 contract. Implement against fixtures before joint DV07. Complexity high. Worker medium; serial for authentication.

## Objective
Allow an existing, enabled Dios Vivo user to authenticate the WhatsApp sender through **Option A: a login link plus a separate six-digit one-time code**. Dios Vivo authenticates the account and signs a callback; Gateway validates both challenge proofs and owns the WhatsApp identity link and fixed 24-hour session.

## Tasks
- [ ] **DV03-01 — Confirm identity ownership and minimal persistence.** Depends DV01 and DV06-01–04. Gateway owns ChannelIdentity, LoginChallenge, IdentityLink and AuthenticatedSession; Dios Vivo reuses its web session and approved schema budget. Acceptance: precise subject mapping, privacy/retention and no redundant user-binding/grant tables. Any schema outside the approved budget requires explicit approval.
- [ ] **DV03-02 — Receive the Gateway login link safely.** Depends DV03-01. Capture the proof in encrypted server-side session state, redirect to a clean URL, reuse existing login and obtain verified sender context through the signed Gateway fixture. Acceptance: proof absent from browser storage, logs and referrer; web login preserves scoped challenge state. Tests: feature redirect, expiry, context, session isolation and redaction.
- [ ] **DV03-03 — Authenticated six-digit code-entry step.** Depends DV03-02. After existing login, verify Laravel user already exists and is enabled; accept the paired code only within the same 10-minute challenge window; show which WhatsApp assistant/sender is being linked; render a six-character numeric code field preserving leading zeroes. Require CSRF, rate limit and explicit user confirmation. Gateway stores a keyed code verifier/HMAC using a server-held pepper, not plaintext or an unkeyed six-digit hash; five failed attempts lock the challenge. Acceptance: link alone, login alone or code alone cannot link; user cannot replace challenged sender from browser input. Tests: guest, wrong account, disabled account, missing/invalid code, cross-session challenge and CSRF.
- [ ] **DV03-04 — HMAC signed Gateway callback.** Depends DV03-03. Use CONTRACT §§3–4 for exact raw body and headers, server-held proofs/verified phone and one key per distinct code submission with a fresh nonce for transport retry. Acceptance: Laravel fixture verifies canonical input, safe outcome and retry behavior; no key or proof in logs or responses. Gateway parity in DV07.
- [ ] **DV03-05 — Fixed 24-hour Gateway session contract.** Depends DV03-04. Implement Laravel handling of Gateway's success/error contract using fixtures; Dios Vivo issues no second session or grant. Gateway owns atomic challenge consumption, fixed expiry and confirmation message. Require Gateway clock tests at 23:59:59 and 24:00:00 and session/confirmation evidence in DV07.
- [ ] **DV03-06 — Account disablement, sender collision and revocation.** Depends DV03-04. Ensure only existing enabled users can authorize; Gateway checks callback phone against verified sender bound to challenge; prevent one WhatsApp identity from linking to another account without explicit unlink/recovery. Every MCP call is still checked by Dios Vivo against current user status. Keep account/session revocation as an internal security capability (including optional signed notification); no per-user administration panel or individual revoke UI is part of the MVP. Acceptance: disabled user cannot login or execute; sender mismatch/collision/revocation denied; no password stored in Gateway. Tests: collision, disabled, revoked, race and concurrent challenge.
- [ ] **DV03-07 — Shared auth contract fixtures.** Depends DV03-04. Freeze synthetic binding inputs, exact wire bytes, subject and failures; verify Laravel's side. Extend actor vectors in DV04-01. Gateway parity required in DV07; no reverse dependency on DV04.

## User experience
1. WhatsApp assistant sends a Dios Vivo login link and separate six-digit code, both valid for 10 minutes.
2. User opens link and signs in with existing Dios Vivo account.
3. Dios Vivo asks for code and displays WhatsApp identity being linked.
4. User enters code and confirms; Laravel sends signed callback server-to-server.
5. Gateway confirms link and starts a fixed 24-hour session.
6. After 24 hours user repeats link + code + login; no QR scan is required again.

Never collect passwords in WhatsApp, never ask Gemini to handle the code, never put secrets in query logs or browser storage, and never allow user-supplied actor IDs.

## Rollback
Disable callback issuance and revoke Gateway sessions through authorized identity-access controls; retain or revoke channel link only under approved privacy policy. No anonymous financial access.
