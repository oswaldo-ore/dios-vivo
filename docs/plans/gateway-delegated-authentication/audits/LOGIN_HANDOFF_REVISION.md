# Audit — server-side login handoff revision

## Objective and scope

Compare the requested `/gateway/link` and `/gateway/login` flow with the accepted D02 implementation and the current Gateway G04 baseline. This is a scoped static review; the existing cross-repository audit remains historical evidence.

## Current flows and reusable boundaries

- Dios Vivo's ordinary login is `/admin/login` (`routes/web.php`, `Auth::routes()` under `admin`). The current login view captures the URL fragment and posts to `/admin/login/gateway-context`. The two Auth controllers call `CompleteGatewayLoginAction`; the handoff adapters already cover server-side encrypted context, Sanctum issuance, exact retries and local revocation. `GatewayRestAssistantClient::deliver()` sends the existing C03 payload to `/api/v1/auth/callbacks/{integrationId}`.
- Gateway currently has the legacy `POST /internal/v1/auth/authorize-channel`; it is not the C03 callback or a validation endpoint. `PrismaLoginChallengeRepository` already resolves the verifier and expiry. `PrismaChannelAuthorizationRepository` demonstrates transactional conditional consumption and a receipt, but uses HMAC nonce semantics and creates/updates shadow users and memberships. Reuse the persistence patterns and scoped binding checks, not the legacy transport or shadow identities.
- `LoginChallenge`, `IdentityLink`, `AuthenticatedSession` and `SignedCallbackReceipt` exist in Gateway Prisma. The current challenge has legacy auth metadata; the receipt and session are not yet the C03 receipt and encrypted delegated session. G04 must preserve identity/session history and enforce scoped constraints in forward migrations. No database transaction crosses HTTP.

## Findings

| ID / status | Evidence and impact | Required decision or regression |
|---|---|---|
| LINK-01 — resolved by owner decision | The prior COD-29 prohibited the query; `GET /gateway/link?token=…` necessarily sends it to Laravel and any ingress in front of it. A redirect does not retroactively hide the original request. | The owner approved the narrow exception. Use fixed clean redirects, no-store/no-referrer, no tracking or third-party error assets, and query redaction at ingress and diagnostics. GET does not consult Gateway or check state, consume, link, issue a PAT or create a Gateway session. |
| LINK-02 — resolved by owner decision | The existing `POST /api/v1/auth/callbacks/{integrationId}` requires the issued PAT. Neither codebase has a scoped read-only gateway validation route. | The owner withdrew pre-validation. No `/validate` endpoint or temporary grant. The existing callback and payload remain the sole check of challenge state. Verify concurrent consumption, rollback, exact retry, and safe invalid/expired/consumed outcomes. |
| LINK-03 — resolved by owner decision | Earlier D02 drafts modified shared views and introduced a separate signed-in completion route. Both browser paths now use the ordinary login view and the same `POST /gateway/login`. | Restore only the D02-owned changes to protected views. Require CSRF and explicit submission for the current account, with no password prompt. Verify that GET or a cookie alone never emits a PAT. Preserve ordinary password confirmation and reject account switching. |

## Verification and next action

No runtime edits or tests were performed for the finalized revision. Earlier D02 acceptance applies to the fragment implementation only. The owner requested the artefact inventory before implementation. G04 remains gated by G02/G03; I02 must verify compatibility across repositories with synthetic callbacks and no real services.
