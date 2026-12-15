# Gateway authentication reference — Dios Vivo integration

This records the link + code decision and earlier Gateway observations. For current project REST authentication, HMAC actor claims and configuration, use the [Gateway ↔ Dios Vivo project integration master plan](../../gateway-project-integration/README.md) and [shared contracts](../../gateway-project-integration/CONTRACTS.md). This file remains the reference for the separate WhatsApp link + code challenge and signed channel-authorization callback. Runtime implementation of those Gateway-owned flows remains subject to its existing plan.

## Ownership

- Dios Vivo is the identity provider: it authenticates an existing enabled Laravel user and remains the authority for account status and financial permissions.
- Gateway owns the verified WhatsApp sender, channel identity link, one-time login challenge and fixed 24-hour authenticated session.
- Evolution QR pairing connects the assistant number only. It is not end-user login and does not need to be repeated when a user's Gateway session expires.
- Gateway never receives or stores Dios Vivo passwords. Gemini never receives passwords, the URL challenge, the numeric code, HMAC keys or actor assertions.

## Selected first-login and reauthentication

1. Gateway creates a challenge bound to project, connection and canonical verified WhatsApp sender. It contains an existing 32-byte random URL challenge stored as a hash and a separate cryptographically generated six-digit code stored only as a keyed verifier/HMAC with a server-held pepper. Preserve leading zeroes.
2. Both values are single-use, expire after ten minutes, and the numeric code has a maximum of five failed attempts. Store the attempt count and code verifier; use an atomic transaction/row lock or compare-and-set so concurrent submissions cannot bypass the limit or consume twice.
3. Gateway sends the Dios Vivo HTTPS login link and six-digit code to the originating WhatsApp sender in one message. Neither is copied into Gemini input, tool arguments or conversation history.
4. The browser opens the link. Dios Vivo captures the URL challenge into server-side session state and redirects to a clean URL. Do not retain the secret in browser storage, referrer headers, analytics or access logs.
5. The user authenticates through Dios Vivo's existing web login. Dios Vivo confirms the account exists and is enabled, shows the challenged WhatsApp assistant/sender and asks for the six-digit code plus explicit confirmation. Link alone, login alone or code alone is insufficient.
6. Dios Vivo backend—not the browser—sends POST /internal/v1/auth/authorize-channel with the server-held URL challenge as challenge_code and the submitted code as verification_code, plus project_key, stable external_subject (for example dios-vivo:user:<stable-user-id>), phone_e164 and account_active:true. phone_e164 must come from the Gateway challenge's verified sender binding, never from browser input.
7. The callback uses X-Gateway-Issuer, X-Gateway-Timestamp, X-Gateway-Nonce, X-Gateway-Signature and Idempotency-Key. Signature canonicalization is METHOD + newline + PATH + newline + TIMESTAMP + newline + NONCE + newline + SHA256(raw_body). The callback secret is server-to-server only, at least 32 bytes, compared in constant time. Timestamp skew, nonce replay, idempotency and rate limits are enforced. Each distinct code attempt gets a unique idempotency key; transport retries reuse the same key.
8. Gateway atomically validates HMAC, issuer, timestamp, nonce, idempotency, URL challenge hash, code verifier, expiry, attempt limit, project, connection, observed sender, external subject and active-account flag. Wrong code increments attempts; the fifth failure locks the challenge. Success consumes both proofs once and creates/updates the external identity link and Gateway session.
9. Gateway session expires absolutely at successful authentication + 24 hours. Configure duration_minutes: 1440, inactivity_timeout_minutes: 1440 and renew_automatically: false. Messages never extend the absolute expiry. At expiry the user repeats link + code + Dios Vivo login. Pending financial writes are revalidated and reconfirmed; never auto-resume.
10. The WhatsApp identity link may persist after the 24-hour session expires, until revoked. Account disablement blocks new MCP calls in Dios Vivo even if Gateway has not yet received a session-revocation signal.

## MCP service identity and per-call actor identity

- The project-scoped MCP technical Bearer authenticates the Gateway integration. It may authorize initialize/tools/list, but never identifies the financial actor.
- Each user tools/call includes the short-lived HMAC actor assertion in tools/call.params._meta["gateway/actor-assertion"]. The existing v1 assertion lifetime is 60 seconds and binds issuer, canonical audience, project, connection, session, Gateway internal sub, verified externalSubject, tool, effective scopes, execution key, canonical argument hash, iat, exp and unique UUID jti. Gateway's current issuer still needs the externalSubject/jti adaptation; Dios Vivo's verifier already requires both.
- The existing sub remains Gateway's internal user UUID. Add a separate signed externalSubject claim, e.g. dios-vivo:user:<stable-user-id>, derived only from Gateway's verified external identity, and a unique UUID jti for the existing replay store. Do not interpret Gateway's internal UUID as a Laravel user ID.
- Dios Vivo verifies the assertion and resolves (issuer, externalSubject) to its existing Laravel User, checks is_enabled on every tools/call, and establishes request-scoped actor context. No actor ID from Gemini/tool arguments is trusted; no actor context is shared across concurrent requests.
- The actor-assertion HMAC key is separate from both the project REST token and Sanctum technical PAT, and also distinct from the Dios Vivo-to-Gateway callback HMAC key. Use the existing Gateway assertion_secret_ref/environment resolver and Dios Vivo GATEWAY_MCP_ASSERTION_KEY protected deployment configuration. A basic coordinated replacement of the configured actor key is sufficient if required; do not introduce key versions, multiple-key overlap or a retirement subsystem. Do not add X-DV-Delegated-Session or an opaque per-user grant unless a documented SDK interoperability failure and explicit owner approval justify it.

## Current observed Gateway baseline and gaps

Static source inspection recorded: the Gateway already generates and hashes a 32-byte URL challenge, sends its link, exposes POST /internal/v1/auth/authorize-channel with signed HMAC callback guard, consumes the URL challenge transactionally, creates a Gateway external identity, and creates sessions using authentication.session.duration_minutes. The current accounting/project.yaml session duration is 240 minutes; the current callback does not accept verification_code; no six-digit code is generated or stored; the confirmation message is hardcoded to four hours; and the current MCP assertion's sub is the Gateway internal user UUID without the additional externalSubject claim.

The six-digit code, ten-minute/two-proof challenge, 24-hour session configuration, dynamic confirmation message and externalSubject assertion claim are planned changes, not implemented. No runtime tests were executed by this documentation update.

## Acceptance

- Link only, login only, code only, expired/reused challenge or wrong code never creates a session.
- The 10-minute expiry is absolute for both proofs; test immediately before and at expiry. Five failed codes lock the challenge; concurrent submissions cannot exceed the limit or consume twice.
- MVP excludes a per-user binding/session administration panel and individual revoke UI; internal security/operations revocation remains available.
- Invalid/stale/replayed HMAC callback is denied; phone mismatch or disabled Dios Vivo account is denied.
- Session expiry is absolute at 24 hours; messages do not extend it; assistant QR pairing is unaffected.
- The same technical Bearer with two different signed externalSubject assertions resolves two different existing Laravel users concurrently without actor leakage.
- Disabled user or invalid/expired/tampered assertion cannot execute any financial Tool.
