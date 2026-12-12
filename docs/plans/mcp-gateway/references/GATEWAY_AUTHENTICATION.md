# Dios Vivo external authentication contract — link + code

**Status:** User-selected integration design; runtime implementation is pending. This document records the observed Gateway baseline and target contract for F07/F08. It does not claim the six-digit code or 24-hour target is already implemented.

## 1. Ownership
- **Dios Vivo is the identity provider (IdP):** validates existing user credentials, verifies the account is enabled, provides a stable external subject, and signs the server-to-server authorization callback. It never sends passwords to Gateway.
- **Gateway owns channel identity and session:** verifies the WhatsApp sender, creates and stores the login challenge, sends the link and code, validates both proofs, links the external subject to its internal user, and creates/expires/revokes the Gateway session.
- **Dios Vivo remains financial authorization authority:** every MCP tool call is independently authenticated and mapped to the actual Laravel user; current enabled status is checked before financial access. A Gateway session alone is never financial authorization.
- The WhatsApp identity link may persist after a session expires. The authenticated session is fixed at 24 hours and requires fresh login after expiry.

## 2. Observed Gateway baseline (static source inspection, main)
| Behavior | Current implementation evidence | Current status |
|---|---|---|
| Login challenge initiation | InitiateLoginAction resolves the verified ChannelIdentity, invokes the configured flow and sends a WhatsApp message containing the returned URL. | Implemented |
| Link challenge | SignedCallbackLoginFlow generates a 32-byte random token, stores its SHA-256 hash and adds the raw token as ?challenge= to configured Dios Vivo authorize_url. | Implemented |
| Separate numeric code | No separate six-digit code is generated, stored or sent. | Not implemented |
| Signed callback | POST /internal/v1/auth/authorize-channel protected by SignedCallbackGuard; headers X-Gateway-Issuer, X-Gateway-Timestamp, X-Gateway-Nonce, X-Gateway-Signature and Idempotency-Key. Signature covers method, path, timestamp, nonce and SHA-256 of raw body. | Implemented |
| Callback payload | project_key, challenge_code, external_subject, optional display_name, phone_e164, account_active. | Implemented; no verification_code |
| Challenge validation | PrismaChannelAuthorizationRepository checks pending status, challenge hash, expiry, project, identity, account flag, issuer/subject and observed phone, then consumes challenge transactionally. | Implemented for link challenge |
| Gateway identity | First trusted external subject creates an internal Gateway user + external identity; it does not create a Dios Vivo account or receive a password. | Implemented |
| Session lifetime | Session expiry uses authentication.session.duration_minutes. accounting/project.yaml currently configures 240 minutes. | Implemented; target differs |
| Session activity | SessionGuard enforces inactivity timeout and touches activity; absolute expiresAt remains hard expiry. | Implemented |
| Confirmation message | AuthorizeChannelAction hardcodes a four-hour WhatsApp confirmation message. | Implemented; must become config-derived |
| MCP actor assertion | HmacMcpActorAssertion signs a 60-second assertion in _meta.gateway/actor-assertion; current sub is Gateway internal userId. | Implemented; subject mapping needs extension |

Static inspection only. No Gateway runtime, provider, callback, database migration or automated test was executed during this documentation update.

## 3. Selected first-login / reauthentication flow
1. Evolution delivers an inbound message. Gateway verifies webhook origin, resolves project/assistant connection and canonical sender identity.
2. If no active Gateway session exists, Gateway creates a pending challenge bound to project + connection + channel identity: high-entropy URL secret (existing 32-byte random challenge, stored as hash), separate six-digit numeric verification code (new requirement, hash only), five-minute absolute expiry (target), and maximum five verification attempts (target).
3. Gateway sends one WhatsApp message containing the Dios Vivo HTTPS login link and six-digit code. Neither value is passed to Gemini or included in conversation context.
4. The link opens Dios Vivo with the high-entropy challenge query parameter. Dios Vivo moves the secret into server-side session state and redirects to a clean URL; do not leak through logs, referrers, analytics or third-party resources.
5. The user signs in through Dios Vivo's existing web login. Dios Vivo verifies the account already exists and is enabled, then shows the code-entry step and identifies the WhatsApp assistant/sender being linked. Link alone or login alone is insufficient.
6. The user enters the six-digit code. Dios Vivo backend sends the signed callback using the server-held URL challenge secret and user-entered code; browser never receives the HMAC secret and never calls Gateway's internal endpoint directly.
7. Dios Vivo sends POST /internal/v1/auth/authorize-channel with HMAC headers and body: project_key, challenge_code, verification_code, external_subject, optional display_name, phone_e164, account_active:true. external_subject is stable/namespaced, e.g. dios-vivo:user:<stable-user-id>.
8. Gateway validates HMAC timestamp, nonce, issuer and idempotency; atomically checks URL challenge hash, code hash, expiry, attempt limit, project, channel identity, observed sender phone, issuer/subject and active-account flag. Wrong codes increment attempts; fifth failure locks the challenge. Success consumes it once, creates/updates Gateway external identity/link and creates the session.
9. Gateway session expires absolutely at authenticated_at + 24 hours, without sliding/message-based renewal. Target config: renew_automatically:false and inactivity timeout 1440 minutes. Confirmation message derives duration from configuration, not hardcoded four hours.
10. After expiry user repeats link + code + Dios Vivo login; no QR pairing is needed again. Pending financial writes are not resumed automatically; they must be revalidated and reconfirmed.
11. For every MCP tools/call, Gateway sends technical MCP credential plus short-lived signed actor assertion in _meta.gateway/actor-assertion. Current assertion expires in 60 seconds and binds audience, project, connection, session, tool, execution key and argument hash. Extend it with stable externalSubject from verified ExternalIdentity. Dios Vivo verifies claims, maps subject to its own active Laravel user and creates request-scoped actor context. Never treat Gateway's internal user UUID as Laravel user ID.
12. Disabling/revoking a Dios Vivo user blocks new MCP calls at Dios Vivo even if Gateway session remains. A session-revocation signal to Gateway is desirable; an already-issued assertion has at most its 60-second lifetime unless stronger revocation is agreed.

**Binding versus session:** verified WhatsApp identity link may persist until revoked; authenticated session is fixed at 24 hours and does not slide.

## 4. Signed callback contract
### Existing endpoint
POST /internal/v1/auth/authorize-channel

Existing required headers: X-Gateway-Issuer, X-Gateway-Timestamp, X-Gateway-Nonce, X-Gateway-Signature and Idempotency-Key. The canonical signature input is METHOD + newline + PATH + newline + TIMESTAMP + newline + NONCE + newline + SHA256(raw_body). Secret is server-to-server only (minimum 32 characters/bytes); constant-time comparison, timestamp skew (default 60 seconds) and rate limiting apply.

### Target callback body
verification_code is a **new field**; add it to Gateway's strict request schema and atomic repository validation.

~~~json
{
  "project_key": "accounting",
  "challenge_code": "<high-entropy-secret-from-server-side-link-state>",
  "verification_code": "482193",
  "external_subject": "dios-vivo:user:12345",
  "display_name": "User display name",
  "phone_e164": "+59170000000",
  "account_active": true
}
~~~

Values are illustrative. Callback is issued only after Dios Vivo authenticates an existing enabled user and the code is entered in the authenticated web session. phone_e164 must match the verified sender bound to the challenge, not a browser-supplied number.

### Challenge persistence and failure handling
- Preserve existing high-entropy tokenHash; add separate verification-code hash and attempt counter using approved persistence design.
- Never store six-digit code or URL secret in plaintext.
- Generate code cryptographically; preserve leading zeroes as a six-character string.
- Validate challenge + code in one DB transaction with row lock/CAS; concurrent submissions cannot consume twice or bypass the attempt limit.
- Each invalid code increments attempts; fifth failure makes challenge unusable. Public errors do not disclose whether user, phone, challenge or code exists.
- Both proofs expire after five minutes and are single-use.
- HMAC nonce/idempotency replay protection remains independent of challenge attempt counter.

## 5. Target project configuration
For the Dios Vivo accounting project (target only; do not change current runtime YAML in this documentation task):

~~~yaml
authentication:
  mode: external
  session:
    duration_minutes: 1440
    inactivity_timeout_minutes: 1440
    allow_multiple_sessions: true
    renew_automatically: false
  login:
    challenge_expiration_minutes: 5
    max_attempts: 5
  external:
    type: signed_callback
    authorize_url: \${DIOS_VIVO_AUTHORIZE_URL}
    secret_ref: secret://auth/dios-vivo/callback
    issuer: dios-vivo
    clock_skew_seconds: 60
~~~

## 6. MCP actor identity contract
- Technical MCP Bearer authenticates Gateway integration, not a person.
- Signed actor assertion is per tool invocation and short-lived (currently 60 seconds).
- Current assertion sub is Gateway internal user UUID, never a Laravel primary key.
- Add a signed externalSubject claim (e.g. dios-vivo:user:<stable-user-id>) derived from verified Gateway ExternalIdentity. Dios Vivo maps (issuer, externalSubject) to its own user and checks enabled status.
- Bind assertion to audience, project, connection, session, tool, execution key, iat/exp and canonical argument hash. Reject mismatch/replay according to final idempotency contract.
- Keep request-scoped actor resolution; no static actor, user ID in tool arguments or shared cached actor across concurrent calls.
- Do not add a second opaque delegated-grant token unless signed-assertion interoperability fails a documented test and the user approves an alternative.

## 7. Acceptance matrix
| Scenario | Expected |
|---|---|
| Valid link + active Dios Vivo login + correct code | Gateway session created for correct WhatsApp identity |
| Link only, no login | Denied |
| Login only, code omitted | Denied |
| Wrong code | Attempt increments; no session |
| Five wrong codes | Challenge locked/consumed |
| Expired URL challenge/code | Denied; new challenge required |
| Reused challenge/code | Denied; no duplicate session |
| HMAC invalid, stale timestamp, replayed nonce | Denied |
| Callback phone differs from challenged sender | Denied |
| Dios Vivo user disabled | Denied |
| Two users authenticate concurrently | Correct isolated identity/session |
| Session reaches 24h | Link + code + login required again |
| New WhatsApp message within session | Does not extend absolute expiry |
| Gateway internal UUID differs from Laravel ID | Correct mapping via signed external subject |
| Session revoked/user disabled | New MCP calls rejected |
| MCP assertion expires/argument hash differs | Tool call rejected |

## 8. Implementation ownership
| Work | Owner |
|---|---|
| Generate URL challenge + six-digit code; store hashes/attempts; send WhatsApp message | Gateway |
| Existing Dios Vivo login page and authenticated code-entry screen | Dios Vivo |
| HMAC signed callback and callback client | Dios Vivo |
| Verify both proofs and create Gateway external link + 24h session | Gateway |
| Dynamic session confirmation message | Gateway |
| Signed actor assertion with external-subject claim | Gateway |
| Verify assertion and map subject to active Laravel user per MCP call | Dios Vivo |
| Shared fixtures and end-to-end tests | Both |

## 9. Current implementation gaps
1. SignedCallbackLoginFlow currently creates only high-entropy link challenge and sends only link; no six-digit code exists.
2. AuthorizeChannelRequest currently has no verification_code; repository validates only challenge_code.
3. accounting/project.yaml currently configures 240-minute session/inactivity, 10-minute challenge expiry and five attempts.
4. AuthorizeChannelAction hardcodes four-hour confirmation message.
5. HmacMcpActorAssertion currently sets sub to Gateway internal user ID and needs a signed Dios Vivo subject claim.
6. No runtime code, YAML config, database schema or tests changed in this documentation update.

## 10. Required implementation tasks
Gateway tasks: F07-09 through F07-12 and F08-08 in docs/IMPLEMENTATION_PLAN.md. Dios Vivo tasks: DV03/DV04 in its integration plan. Both projects approve the same contract revision before implementation.
