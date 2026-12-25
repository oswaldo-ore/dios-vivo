> **Historical MVP contract.** The [project integration plan](../gateway-project-integration/README.md) records the move to a hash-only project REST token and keyless routes. The [delegated Sanctum PAT contract](../gateway-delegated-authentication/CONTRACTS.md) now specifies the next refactoring's login, handoff and MCP authentication. Link/code, signed callback and actor assertion instructions below are historical, not the target.

> **WHATSAPP PORTION DEPRECATED.** Any former WhatsApp administration/provider lifecycle contract in this document is historical; use [the new WhatsApp integration plan](../whatsapp-integration/README.md) and the current Gateway source contract. Unrelated MCP/finance contracts remain historical evidence.

> **Current movement write contract:** [DV09](phases/DV09_BULK_MOVEMENTS.md#contract) supersedes the historical income and expense tool rows at cutover. Delegated C05/C06 remain authoritative for authentication, confirmation and recovery.

# Dios Vivo ↔ Gateway — CONTRACT v1.0

**Dios Vivo implementation contract.** This document defines the Laravel side and the external Gateway boundary. It is not authorization to modify the Gateway repository. Gateway is assumed to implement its responsibilities according to this contract; Dios Vivo implements only its own REST client, MCP endpoint, identity verification, finance Tools and persistence.

Baseline evidence: [Dios Vivo PR #4 audit](audits/PR4_AUDIT.md), [account/finance audit](audits/DV00_ACCOUNT_FINANCE.md), and [read-only Gateway audit](audits/DV00_GATEWAY_CONTRACT.md).

## 1. Ownership and scope

| Capability | Dios Vivo (this repository) | Gateway (external dependency; no changes here) |
| --- | --- | --- |
| WhatsApp administration | Admin panel, authorization, configuration and REST client; display QR/status and offer lifecycle controls. | Admin REST API, Evolution provider/session, QR generation, connection state and webhooks. |
| WhatsApp user authentication | No WhatsApp link/code/session implementation. Verify the signed identity Gateway supplies on each MCP call. | Verify sender, link existing account, issue/verify link + six-digit code, enforce 10-minute challenge and fixed 24-hour session, issue signed actor assertion. |
| MCP | Own canonical endpoint, technical Sanctum principal, assertion verification, actor resolution, native server and five Tools. | MCP client, discovery and tool calls. |
| Gemini and conversation | No Gemini runtime, WhatsApp conversation or confirmation workflow. Expose stable MCP tools and protocol contract. | Own WhatsApp conversation, Gemini proposals, validation, explicit confirmation and delivery. |
| Finance | Own financial rules, shared ledger, transactions, idempotency and user attribution. | Never accesses Dios Vivo database and never executes finance directly. |

Dios Vivo implementation order:
1. WhatsApp admin panel and its six lifecycle functions.
2. Minimum Laravel identity adapter for Gateway's already-authenticated signed actor.
3. All five finance Tools, including functional writes to the existing ledger.
4. MCP protocol/catalog compatibility for the external Gateway/Gemini client.
5. Final regression, security, operations and owner-run E2E.

## 2. WhatsApp administration — Dios Vivo

The Dios Vivo admin panel provides exactly:
1. View the WhatsApp assistant administration panel.
2. Start the connection.
3. Display the QR returned by Gateway.
4. Query and display the actual connection status.
5. Renew the QR.
6. Disconnect and reconnect.

One configured Dios Vivo project, one Evolution server and one selected assistant account. Only enabled, server-authorized Dios Vivo administrators may operate the panel; Blade visibility is not authorization. Require CSRF for browser mutations and recent password confirmation for sensitive lifecycle operations. QR is transient and served with `Cache-Control: no-store`; never persist/log QR or expose Gateway credentials to the browser.

**Historical REST description — superseded:** the encrypted per-project admin Bearer and project-key path are no longer the target integration. The approved target uses one GATEWAY_PROJECT_TOKEN stored only as a hash by Gateway, displayed once by the initial CLI and injected by Dios Vivo's centralized REST client. See the new master plan and shared contracts for target behavior. Retain the HTTPS, host/IP allowlisting, TLS, redirect rejection, bounded sizes/timeouts, correlation IDs, safe errors and secret redaction protections in GatewayEndpoint.

Gateway owns the provider instance, QR generation/renewal, Evolution state and webhook. Dios Vivo does not implement provider logic or modify Gateway.

## 3. Service authentication and actor identity

Two distinct identities are mandatory on a finance MCP call:

- **Technical service identity:** a dedicated non-human `GatewayIntegration` Sanctum principal/PAT with explicit narrow abilities. Reuse Laravel Sanctum storage; do not use a human PAT, cookie session, wildcard token or Sanctum transient first-party token.
- **Financial actor identity:** the existing enabled Laravel user identified by Gateway's signed actor assertion. Never infer the actor from the technical token owner, caller-supplied ID, phone lookup or Gemini output.

Gateway is assumed to have completed WhatsApp sender authentication and to issue a signed assertion for each tool call. Dios Vivo must:
1. Read the assertion from `tools/call.params._meta["gateway/actor-assertion"]` before SDK dispatch, preserving the original signed bytes.
2. Verify HMAC signature using the existing configured key; issuer `gateway`; exact configured MCP audience; project and connection; session; tool and required scope; arguments hash; `iat`, `exp` and random UUID `jti`. The v1 envelope does not introduce a separate key-version subsystem.
3. Apply the bounded clock skew and assertion lifetime in this contract; fail closed on missing, malformed, expired, future, wrong-scope, wrong-project, wrong-connection or invalid signatures.
4. Accept only canonical `externalSubject = dios-vivo:user:<positive decimal users.id>`. Parse losslessly and resolve directly by the existing Laravel primary key. Reject missing, deleted or disabled users. Do not add a subject mapping table or map by phone.
5. Atomically claim `(integration_id,jti)` in the database. Duplicate assertions and replay-store/database failures are rejected. A legitimate retry uses a fresh assertion/jti with the same financial idempotency key and identical arguments.
6. Attach the resolved User to the current request and explicitly pass it through Tool → DTO → Action. Never mutate global Auth, singleton state or MCP session state.

The user subject is `dios-vivo:user:<id>`, where `<id>` is the canonical positive decimal Laravel `users.id` with no leading zeros. Gateway's internal `sub` is not a Laravel user ID. The external Gateway link/code challenge and fixed 24-hour session are Gateway-owned; Dios Vivo does not create a second session or implement a duplicate login flow.

### Actor assertion envelope

Use the existing envelope `v1.<base64url payload>.<base64url HMAC-SHA256>`. Verify the signature over original signed bytes. Bind issuer, audience, projectId, connectionId, sessionId, sub, externalSubject, tool, scopes, executionKey, argumentsHash, iat, exp and jti to the configured integration and request. Gateway currently sets exp to iat + 60 seconds; Dios Vivo accepts no expiry beyond that bound and allows at most five seconds of future iat drift.

Require `finance:read` for read Tools and `finance:write` for write Tools. Compute the lowercase SHA-256 hash over submitted arguments before DTO normalization using the agreed canonical JSON convention (recursive lexicographic object keys, array order preserved, compact UTF-8 JSON). Reject duplicate/ambiguous keys. For writes, `executionKey` equals `idempotency_key`. Store the verified actor only on the current request and explicitly pass it to the application use case.

## 4. Gateway REST boundary

Use the [joint channel-account contract](WHATSAPP_PROVIDER_OWNERSHIP.md#joint-contract) for existing WhatsApp ownership and lifecycle behavior. The new project REST route inventory and target route decisions are owned by the [Gateway project integration plan](../gateway-project-integration/README.md) and its source-backed Gateway audit. Browser input cannot set Gateway URL or channel account binding.

The MCP endpoint exposed by Dios Vivo is the canonical configured HTTPS origin plus `/mcp/dios-vivo`. Gateway is the external MCP client and stores its issued Bearer encrypted. Dios Vivo's admin panel does not provision a Gemini workflow or duplicate Gateway's MCP client configuration UI.

## 5. MCP protocol boundary

Use the existing official Laravel MCP SDK and the one native MCP server. Support stateless Streamable HTTP at `POST /mcp/dios-vivo`; `GET` and `DELETE` remain 405 unless the installed SDK contract changes and is separately approved. Keep the existing negotiated legacy profile `2025-11-25` until both sides pass a deliberate protocol upgrade fixture. Preserve `_meta["gateway/actor-assertion"]`; do not move actor identity into tool arguments or an additional header.

The technical PAT authenticates the Gateway service. Discovery may use the narrow discovery ability; tool calls require the call ability and a valid actor assertion. Discovery does not imply a user identity. Errors use safe structured SDK errors and a server-generated/validated correlation ID. Never log project tokens, PATs, assertions, HMAC keys, QR, challenge codes, phone numbers, raw request bodies or financial descriptions.

## 6. Five finance Tools — complete Dios Vivo scope

The write-tool names and limits in this section are historical. The active movement write is [`register_movements` and its shared financial contract](phases/DV09_BULK_MOVEMENTS.md#contract).

All five Tools are implemented and registered in Dios Vivo after the identity adapter. The write Tools are not stubs and are not deferred until a later Gateway authentication project. Automated tests use synthetic signed Gateway assertions and enabled existing users; normal MCP calls require the real verified actor.

| Tool | Input and result | Rules |
| --- | --- | --- |
| `list_categories` | Optional `include_disabled=false` → `{items:[{id,name,enabled,children}]}` | Roots and one level of children in deterministic ID order; exclude soft-deleted; omit disabled roots/children unless requested; max 500 total, explicit `result_limit`. |
| `get_balance` | `{}` → `{balance,currency}` | Pure read; decimal string; explicit `business_uninitialized` if missing. The first active business by id is the single shared ledger; there is no ambiguity branch. Never call a helper that creates a business during a read. |
| `list_movements` | Optional `date_start`, `date_end`, `category_id=0`, `type=ingreso\|egreso`, `page=1`, `per_page=25` | Inclusive dates; default last 30 calendar days in business timezone; max 366 days; page 1–1000; per_page 1–100; category 0 = all, root = immediate children, leaf = itself; exclude soft-deleted; order date DESC, id DESC. MCP-only defaults; legacy HTTP defaults unchanged. |
| `register_income` | `idempotency_key`, `date`, decimal-string `amount`, `description`, `category_id` | Fully persist an income movement and update the existing business balance atomically. |
| `register_expense` | Same fields | Fully persist an expense movement and update the existing business balance atomically; preserve the existing negative-balance behavior. |

For both write Tools:
- Amount is decimal string from 0.01 through 999999.99 with at most two fractional digits; date is `YYYY-MM-DD`; description is trimmed, 1–1000 chars; category must exist and not be soft-deleted; idempotency key is 1–128 safe ASCII chars.
- Explicitly set `books.user_id` to the resolved enabled Laravel user's ID. The existing column remains non-nullable. Never rely on its legacy default of 1, use null, a fake/admin actor or the technical token owner.
- Use exact decimal/cents arithmetic, a transaction, the designated business balance row lock and a durable idempotency receipt scoped by business/user/tool/key. Same key + same canonical payload returns the original result; changed payload conflicts.
- Coordinate only the directly affected legacy ledger writers under the same lock order. Preserve their public HTTP behavior and existing ledger semantics.
- No separate MCP ledger, per-user ledger, actor selector or manual per-tool approval catalog.

## 7. Schema and delivery boundaries

Schema is staged; see [schema and verification](references/CONTRACT_SCHEMA_AND_VERIFICATION.md). Do not bundle migrations.

- DV01 creates only the minimum WhatsApp administration configuration.
- DV02 reuses Sanctum storage for the technical principal and adds the minimum integration/replay persistence required to verify signed actors.
- DV03 adds durable finance idempotency and only the exact-money schema changes proven necessary by isolated MySQL preflight and separately approved.
- Keep `books.user_id` non-nullable and preserve its existing FK/default behavior. MCP always explicitly writes the resolved actor ID.

Each migration needs its own isolated MySQL preflight, apply/rollback/reapply tests and explicit approval. Production DDL, deployment and destructive rollback require separate authorization. Never silently round existing financial data.

## 8. Baseline and acceptance

Existing Laravel account, finance, category and report behavior remains authoritative. The baseline MCP endpoint and SDK are reused; replace temporary `smoke_test` only when all five Tool tests pass. Existing audits and accepted test evidence are retained; no repeat audit is required without new contradictory evidence.

Required automated verification:
- DV01: Unit/Feature tests for all six WhatsApp admin functions with fake Gateway REST, admin authorization, CSRF, no-store QR and uncertain outcomes.
- DV02: signature/claim/subject validation, enabled-user resolution, replay and concurrent request isolation with synthetic fixtures.
- DV03: all five Tool schemas and behavior, read purity, actual writes, exact user attribution, idempotency, transaction/rollback, MySQL concurrency and legacy HTTP regression.
- DV04–DV05: SDK wire, protocol negotiation, metadata preservation, five-tool discovery, full Pest regression and security review.

The owner performs real QR/Gateway/WhatsApp/Gemini E2E separately after explicit authorization. This document does not authorize Gateway changes, production traffic, merge or deployment.
