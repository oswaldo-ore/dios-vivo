# Gateway authentication reference — historical

> **Superseded reference, not implementation instructions.** This records the earlier link + code proposal, signed callback, and retired MCP HMAC assertion wire contract. Use the [delegated authentication plan](../../gateway-delegated-authentication/README.md) for current login and handoff, and [C05](../../gateway-delegated-authentication/CONTRACTS.md#c05--mcp-technical-and-delegated-credentials) and [C06](../../gateway-delegated-authentication/CONTRACTS.md#c06--mcp-methods-errors-and-recovery) for both MCP PATs and protocol behavior. Do not implement the actor assertion or its replay path from this reference.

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

- In the former design, the project-scoped MCP technical Bearer authenticated the Gateway integration and could authorize initialize/tools/list, but did not identify the financial actor.
- The former contract put a 60-second `v1` HMAC actor assertion in `tools/call.params._meta["gateway/actor-assertion"]`. It bound issuer, canonical audience, project, connection, session, Gateway internal `sub`, verified `externalSubject`, tool, effective scopes, execution key, canonical argument hash, `iat`, `exp` and unique UUID `jti`.
- `sub` was Gateway's internal user UUID, not a Laravel user ID. The old verifier required a separate signed `externalSubject` derived from Gateway's verified external identity and a unique `jti` for the replay store. At the time, Gateway's issuer still lacked those claims.
- Dios Vivo verified the assertion, resolved `(issuer, externalSubject)` to its existing Laravel user, checked `is_enabled` on each call and established request-scoped actor context.
- The previous configuration kept the actor key separate from the project REST token, technical PAT and callback HMAC key. The plan named Gateway's `assertion_secret_ref` and Dios Vivo's `GATEWAY_MCP_ASSERTION_KEY`, and proposed coordinated single-key replacement. It did not plan an `X-DV-Delegated-Session` header or opaque user grant without further approval.

## Gateway baseline and gaps observed at the time

Static source inspection recorded that Gateway generated and hashed a 32-byte URL challenge, sent its link, exposed POST /internal/v1/auth/authorize-channel with a signed HMAC callback guard, consumed the challenge transactionally, created an external identity, and configured sessions through authentication.session.duration_minutes. At the time, accounting/project.yaml set 240 minutes, the callback did not accept verification_code, there was no six-digit code, the confirmation message was hardcoded to four hours, and the MCP assertion carried the Gateway internal user UUID without externalSubject.

The six-digit code, ten-minute/two-proof challenge, 24-hour session configuration, dynamic confirmation message and externalSubject assertion claim were still proposals at that point. No runtime tests were executed for that documentation update.

## Acceptance

- Link only, login only, code only, expired/reused challenge or wrong code never creates a session.
- The 10-minute expiry is absolute for both proofs; test immediately before and at expiry. Five failed codes lock the challenge; concurrent submissions cannot exceed the limit or consume twice.
- MVP excludes a per-user binding/session administration panel and individual revoke UI; internal security/operations revocation remains available.
- Invalid/stale/replayed HMAC callback is denied; phone mismatch or disabled Dios Vivo account is denied.
- Session expiry is absolute at 24 hours; messages do not extend it; assistant QR pairing is unaffected.
- The same technical Bearer with two different signed externalSubject assertions resolves two different existing Laravel users concurrently without actor leakage.
- Disabled user or invalid/expired/tampered assertion cannot execute any financial Tool.
