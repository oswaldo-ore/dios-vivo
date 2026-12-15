# Shared contracts — Gateway ↔ Dios Vivo

> **Historical baseline for authentication.** Follow the [delegated Sanctum PAT contract](../gateway-delegated-authentication/CONTRACTS.md) for the next implementation. The prior MCP actor claims, signing configuration and authentication flows below describe the earlier plan; only explicitly referenced REST behavior carries forward.

Parent: [Project integration master plan](README.md)

**Decision status:** The architectural decisions below are approved by the owner. Runtime implementation and route-path choices explicitly marked pending are not claimed complete.

## Credential boundaries

| Direction | Credential | Persistence |
|---|---|---|
| Dios Vivo → Gateway REST | `GATEWAY_PROJECT_TOKEN` | Hash only in Gateway PostgreSQL; raw value displayed once by initial CLI |
| Gateway → Dios Vivo MCP | Sanctum PAT | Existing `McpConnection.encryptedCredential` with existing AES-GCM |
| Gateway → Dios Vivo actor assertion | HMAC | Existing Gateway `assertion_secret_ref` / protected environment secret and Dios Vivo deployment environment configuration |

No credential is interchangeable with another. Global service-token administration remains separate.

## CONTRACT-01 — Initial project provisioning CLI

**Approved behavior:** one CLI command for initial registration only.

1. Validate project identity and required MCP integration inputs.
2. Register the Project in PostgreSQL.
3. Generate one high-entropy `GATEWAY_PROJECT_TOKEN` in memory.
4. Persist only its cryptographic hash; never persist raw or encrypted token material.
5. Persist the Dios Vivo MCP endpoint and Sanctum PAT in the existing project-owned `McpConnection`, using existing AES-GCM and SSRF protections.
6. Display the raw project token exactly once and report success only if the required records and output succeed.

The token is not written to a file, secret store, secret reference, log or recoverable output. There is no token recovery, reprint, resume, previous-provisioning lookup or recovery command. Duplicate project keys are rejected. A failed operation exits nonzero and never reports success. If output fails after credential persistence, revoke the newly created credential and report failure; do not introduce a recovery subsystem. Persistence should use a transaction for the database records where possible.

HMAC key setup uses the existing protected configuration mechanisms and is not a reason to create a separate CLI secret store.

## CONTRACT-02 — Project REST token and isolation

- Exactly one active project token is shared by every project-scoped Gateway REST operation.
- Dios Vivo reuses the existing `GATEWAY_ORIGIN`/`GatewayEndpoint` origin-hardening configuration and sends `Authorization: Bearer <GATEWAY_PROJECT_TOKEN>` through its centralized HTTP client.
- Gateway hashes the supplied token, resolves the credential and its Project, rejects unknown/revoked credentials, checks Project ACTIVE on every request, and attaches a trusted Project principal.
- No `project_key` or `project_id` supplied in route/query/body/header may select or override the authenticated Project.
- Resource IDs remain selectors only. Account, message, conversation, operation, session and MCP connection lookups must include the authenticated Project ID.
- Missing, malformed, unknown or revoked token: 401. Authenticated inactive Project: 403. Resource from another Project: 404.

## CONTRACT-03 — Complete REST endpoint inventory

The Gateway current-state inventory is mandatory and source-backed. It is maintained in the [Gateway audit](https://github.com/oswaldo-ore/gateway/blob/docs/gateway-dios-vivo-integration-plan/docs/audits/DIOS_VIVO_PROJECT_PROVISIONING.md#3-complete-current-rest-endpoint-inventory) and cross-checked by [DV00](../mcp-gateway/audits/DV00_GATEWAY_CONTRACT.md).

It includes:
- WhatsApp channel-account create, QR, QR renewal, status, disconnect and reconnect.
- MCP connection register/list/get/update/test, activate/deactivate and tool catalog discovery.
- Message send/read.
- Conversation list/get/close.
- Operation get/confirm/cancel.
- Session list/revoke.
- Global project and provider-server administration.
- Health/readiness, public auth-link, signed internal callback and provider webhook routes.

The inventory records method, current route, controller, current middleware/authentication, project scope/identity source, Request/Resource, dependencies and target disposition. No controller or route is changed by this plan.

All project-scoped REST operations use the single project token and derive tenant context from it; global administration remains separate. The owner approved the [exact target methods, paths, request changes and preserved responses](integration/README.md#approved-exact-rest-cutover).

## CONTRACT-04 — Global administration

Global Gateway administration continues to use the existing global service-token path. A project token cannot access global project administration or global provider-server routes; such use returns 403. A global token cannot authenticate a project REST request. There is no fallback between credential types.

The owner approved retiring `POST /api/v1/projects`; initial creation belongs to the CLI. The remaining global project and provider-server administration routes retain global service-token authentication.

## CONTRACT-05 — MCP technical authentication

- Dios Vivo issues a non-human Sanctum PAT owned by the existing `GatewayIntegration` model, with exactly `mcp:discover` and `mcp:call`.
- Gateway stores the PAT in existing `McpConnection.encryptedCredential` and the canonical MCP endpoint in `McpConnection.endpoint`.
- Existing AES-GCM, key ID handling and SSRF policy remain.
- Sanctum authenticates Gateway as a technical MCP caller; it does not identify the WhatsApp user.
- Retain `GatewayIntegration` as the Sanctum tokenable principal and `mcp_actor_replays.integration_id` parent. Remove only obsolete REST-auth responsibilities after consumer verification.

## CONTRACT-06 — HMAC actor assertion and configuration

Keep the existing versioned `v1.<base64url payload>.<base64url HMAC-SHA256>` envelope and Dios Vivo verifier.

Required claims: `iss`, `aud`, `sub`, `externalSubject`, `projectId`, `connectionId`, `sessionId`, `tool`, `scopes`, `executionKey`, `argumentsHash`, `iat`, `exp`, and unique UUID `jti`.

- Gateway currently emits the existing claims except `externalSubject` and `jti`; add these by reusing the existing identity repository's external-subject lookup and existing ID generator. No new identity store or replay subsystem.
- Gateway signs with the 32-byte key resolved from the project's non-secret `authentication.delegation.assertion_secret_ref` using the existing `secretEnvironmentKey()` / `resolveSecret()` path. The key value is supplied through protected deployment environment configuration; it is not stored in YAML or PostgreSQL.
- Dios Vivo reads the same key from protected `GATEWAY_MCP_ASSERTION_KEY` configuration. It reads `GATEWAY_MCP_AUDIENCE` and `GATEWAY_MCP_CONNECTION_ID` through existing `config/gateway.php`.
- Audience must exactly match the canonical MCP endpoint used by Gateway. Connection ID must exactly match Gateway's `McpConnection.id`.
- Dios Vivo verifies the original signed bytes, audience/project/connection/tool/scope/time/argument hash and jti; it atomically claims jti and resolves `externalSubject` to an enabled existing Laravel user.
- For the two finance writes, Dios Vivo advertises `_meta["gateway/managed-idempotency-key"] = true` on the existing tool descriptors. This opt-in marks the required top-level `idempotency_key` input as Gateway-managed. Gateway binds the operation ID into that field before validating and hashing the confirmed draft, then requires the same value for `executionKey` and the dispatched argument. The original input schema remains authoritative for dispatch. Tools without the metadata keep their existing argument and confirmation behavior.
- `GatewayIntegration` remains the technical principal and replay parent. Its existing `gateway_project_id` supplies the expected project binding. No HMAC table, new columns, dependent configuration table or separate identity is justified by current code.
- The HMAC key is independent from the REST token and Sanctum PAT. Existing protected environment/secret-reference mechanisms are retained.
- No advanced key versioning, multiple-key overlap, retirement protocol or rotation subsystem. If key replacement is required, update the protected secret on both sides as one coordinated configuration change; fail closed when the configured key is absent or invalid.

## CONTRACT-07 — Revocation and project state

- Revoking a project REST credential makes subsequent requests fail with 401.
- A project with status other than ACTIVE is rejected on every request with 403, even if its token hash still exists.
- Project token loss/recovery/reprint is outside the initial CLI contract. Do not add recovery commands or a token-retention store.
- Sanctum PAT revocation remains independent and causes subsequent MCP authentication to fail.
- HMAC assertions expire under the existing 60-second maximum and are single-use through the existing jti replay claim. Do not add advanced key rotation or overlap windows.
- Revoking one credential does not imply revocation of another credential type.

## CONTRACT-08 — HTTP errors and redaction

| Situation | HTTP |
|---|---:|
| Missing, malformed, unknown or revoked project token | 401 |
| Valid token, Project inactive | 403 |
| Resource belongs to another Project | 404 |
| Project token used on global-only administration | 403 |

Do not log Authorization headers, project tokens, Sanctum PATs, HMAC assertions/keys, QR values, challenge codes or sensitive raw request bodies. Preserve TLS, endpoint allowlisting, redirect rejection, bounded payloads, correlation IDs, SSRF controls and AES-GCM.

## CONTRACT-09 — YAML and project lifecycle authority

PostgreSQL is authoritative for Project registration and lifecycle. YAML must not create a Project, change its status, reactivate an inactive Project, archive a Project or authenticate a project REST request. Keep supported prompts, actions, agent defaults, conversation/runtime and infrastructure configuration.

## Contract completion status

| Contract | Decision | Current implementation evidence | Status |
|---|---|---|---|
| CONTRACT-01 | Approved | GW-04 verified one-time output, hash-only persistence, fail-closed delivery, and compiled CLI provisioning without an MCP server. | Verified locally |
| CONTRACT-02 | Approved | GW-01 verified hash-only persistence, uniqueness and revocation. GW-02 verified request-time Project lookup and scoped operations. | Verified locally |
| CONTRACT-03 | Target matrix approved | Gateway audit documents the baseline; GW-02 and DV-01 implement the approved compatibility matrix | Verified locally |
| CONTRACT-04 | Approved | GW-02 preserved global administration and verified project-token rejection; retired the old global create endpoint. | Verified locally |
| CONTRACT-05 | Approved | DV-02 verified synthetic PAT issuance, exact abilities and independent revocation. GW-04 verified encrypted PAT storage and endpoint handoff using the existing destination policy. | Verified locally |
| CONTRACT-06 | Approved | DV-03 and GW-03 verified the envelope and replay protection, the opt-in catalog marker in Redis, and exact draft-to-dispatch binding of `operationId`, `arguments.idempotency_key` and `executionKey`. GW-04 verified the endpoint and connection ID handoff. | Verified locally; live configuration and E2E are owner checks |
| CONTRACT-07 | Approved | GW-01/GW-02 verified project credential revocation and inactive-project rejection; DV-02/DV-03 verified independent PAT revocation and atomic assertion replay protection. | Verified locally |
| CONTRACT-08 | Approved | GW-02 and DV-01 verified corresponding 401/403/404, response hardening and redaction. | Verified locally |
| CONTRACT-09 | Approved | GW-05 verified that YAML can configure existing Projects without creating them or changing their database name/status, and removed the environment-based project authentication map. | Verified locally |

## Scope

The contract defines behavior and approval gates. Execution authorization and the owner-run E2E boundary are recorded in the [master plan](README.md#10-authorization-boundary).
