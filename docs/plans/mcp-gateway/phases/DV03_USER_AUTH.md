# DV03 — WhatsApp sender linking and fixed 24-hour login
Parent: [README](../README.md). Status: pending. Depends DV01 and approved joint auth contract. Complexity high. Worker medium; serial for schema/security.

## Objective
Allow only an **existing Dios Vivo user** to authenticate their personal WhatsApp sender and obtain a non-renewing 24h session. Bound number may survive session expiry.

## Tasks
- [ ] **DV03-01 — Approved minimal persistence.** Depends DV00-04, DV01-01. Introduce only approved tables/columns for bindings (integration + connection + stable verified sender + user + revoked_at), one-time challenges (hashed code, attempts, expires_at, consumed_at, sender/integration), and delegated grants (random-token hash, user, binding, integration, issued_at, expires_at, revoked_at). Unique active binding collision constraint and indexes. Acceptance: no plaintext code/grant in DB; same sender cannot bind to two accounts in scope; migrations and rollback tested. Schema gate mandatory.
- [ ] **DV03-02 — Challenge start and delivery contract.** Depends DV03-01 and Gateway GW03-01. Integration-authenticated REST request binds real project/connection/sender from Gateway (not model-supplied); rate limit, one-time state, proposed 5min TTL and replay protection. Gateway sends code or secure URL to origin WhatsApp; no user password in WhatsApp. Acceptance: forged/frequent/cross-sender challenges denied, valid sender receives one challenge. Tests: Pest with mocked Gateway transport, time travel and brute-force.
- [ ] **DV03-03 — Existing web login + WhatsApp proof.** Depends DV03-02. Reuse existing login/session/CSRF. User signs in on Dios Vivo HTTPS and confirms exactly which WhatsApp sender will link; proves matching one-time code/challenge. On success atomically consume and upsert binding with conflict safeguards. Acceptance: URL/code without web login does not link; stolen link cannot attach another sender; expiring/reused code fails; disabled user blocked. Tests: web feature, concurrent claims, wrong logged-in identity, redirect poisoning.
- [ ] **DV03-04 — Opaque 24h grant issuance and secure retrieval.** Depends DV03-03. Create random ≥256bit grant hashed at rest, fixed expires_at = authenticated_at + 24h, never sliding. Integration and sender-bound server-to-server completion/status returns grant **once** to Gateway upon authorized request; never put in WhatsApp or browser. Acceptance: one pending challenge cannot yield grants to another integration/sender; gateway service gets no password. Tests: replay, out-of-order, timeout, multiple users.
- [ ] **DV03-05 — Expiry, re-login and revocation.** Depends DV03-04. Every grant lookup checks absolute expiry, revoked binding, inactive account and revoked integration. Distinguish persistent binding from expired authorization; new valid login revokes previous grants for same binding or specify strictly bounded multi-session policy in approved contract. Provide user/admin revoke. Acceptance: at precisely +24h, user must authenticate again even if they sent a message a minute earlier. Tests: clock control at 23:59:59 and 24:00:00, account disabled, logout/revoke.

## User experience
Assistant: "Please log in to Dios Vivo"; web: existing credentials and sender confirmation; WhatsApp: "Authenticated for 24h"; after expiry: request login again. Never collect passwords, user-supplied actor ID or a token by chat.

## Rollback
Revoke all grants and disable challenge issuance; preserve linkage record only according to approved privacy policy; no anonymous financial access.
