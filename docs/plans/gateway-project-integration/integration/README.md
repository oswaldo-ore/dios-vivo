# Cross-repository compatibility checklist

Parent: [Project integration master plan](../README.md)
Shared decisions: [CONTRACTS-01–09](../CONTRACTS.md)

**Purpose:** Keep Gateway and Dios Vivo documentation and implementation contracts aligned. This is not an independent acceptance phase, new test subsystem or implementation wave. It does not own E2E tests. The repository owner performs cross-repository E2E after local implementation work is complete.

## INT-01 — REST contract parity

- [x] Gateway's current endpoint inventory is reviewed by the owner.
- [x] Every project-scoped operation is assigned to the single `GATEWAY_PROJECT_TOKEN` contract.
- [x] Global project/provider-server administration remains on the global service-token path.
- [x] Dios Vivo's centralized HTTP client sends the same Bearer token for all project REST calls.
- [x] Exact target methods, paths, request DTOs and response resources are identical in both repositories.
- [x] Project identity is derived only from the validated token; client-supplied project identifiers cannot override it.
- [x] HTTP outcomes agree: invalid/revoked 401; inactive project 403; cross-project resource 404; project token on global route 403.

**Evidence:** the owner approved the target matrix below. GW-02 verified the Gateway guard, requests and resources; DV-01 verified all six Dios Vivo calls against it using fake transport. The isolated Gateway integration verified project separation for REST results.

### Approved exact REST cutover

Apply the following changes to the existing [route inventory](../CONTRACTS.md#contract-03--complete-rest-endpoint-inventory). Keep each inventoried HTTP method, non-tenant request field, response resource and success status unless the row says otherwise.

| Operations | Target method and path (all prefixed by `/api/v1`) | Request changes |
|---|---|---|
| Channel accounts | `POST /channels/accounts`; `POST /channels/accounts/{accountId}/qr`, `/qr/renew`, `/disconnect`, `/reconnect`; `GET /channels/accounts/{accountId}/status` | Remove the project key path segment. Keep the provider, phone and idempotency header for creation. |
| MCP connections and catalog | `POST` and `GET /mcp/connections`; `GET` and `PATCH /mcp/connections/{connectionId}`; `POST /mcp/test`, `/mcp/activate`, `/mcp/deactivate`; `GET /mcp/tools` | Remove the project key path segment. Keep connection selectors, query filters, and existing bodies. |
| Messages | `POST /messages/send`; `GET /messages/{id}` | Remove `project_key` from the send body. Keep the channel account, recipient, message and idempotency header. |
| Conversations | `GET /conversations`; `GET /conversations/{id}`; `POST /conversations/{id}/close` | Remove `project_id` from query/body. Keep existing filters, cursor and selectors. |
| Operations | `GET /operations/{id}`; `POST /operations/{id}/confirm`, `/cancel` | Remove `project_id` from query/body. Keep session and draft selectors. |
| Sessions | `GET /sessions`; `POST /sessions/{id}/revoke` | Remove `project_id` from query/body. Keep user, status and limit filters and the session selector. |
| Global administration | Existing project list/get/update, configuration reload and provider-server methods/paths | Retire `POST /projects` as approved. Keep the remaining global paths, requests and responses. |

The six channel-account target paths are the ones Dios Vivo will call. The project selector is supplied only by the authenticated Bearer principal; request inputs cannot override it. Public, signed callback and webhook boundaries keep their inventoried contracts.

## INT-02 — MCP and HMAC contract parity

- [x] Sanctum PAT owner is the existing non-human GatewayIntegration principal with exactly `mcp:discover` and `mcp:call`.
- [x] Gateway stores the MCP endpoint and encrypted PAT in the existing McpConnection fields.
- [x] Gateway issuer and Dios Vivo verifier agree on the existing v1 envelope and all claims, including `externalSubject` and unique UUID `jti`.
- [x] Audience equals Gateway's canonical MCP endpoint; connection ID equals Gateway's McpConnection ID in local fixtures.
- [x] Both sides use the same protected HMAC key through existing secret-reference/environment configuration in local fixtures.
- [x] Dios Vivo verifies the assertion and atomically claims jti; Sanctum remains technical identity only.
- [x] No new HMAC table, identity system, key-version subsystem or overlap/retirement protocol is introduced.
- [x] The opt-in marker survives Redis, managed arguments are fingerprinted before confirmation, and the same key is dispatched in the argument and assertion without changing unmarked tools.

**Verified locally:** DV-02/DV-03 verified the PAT, assertion verifier and replay protection. The GW-03 offline issuer/verifier fixture accepted matching claims and rejected a mismatched write. In isolated Gateway checks, real Redis preserved marked and unmarked descriptors and rejected an invalid marker; the existing unmarked fingerprint stayed stable. The real confirmation workflow fingerprinted the draft with the managed operation ID and dispatched those approved arguments with the matching signed execution key and argument hash. GW-04 verified the compiled CLI handoff of the canonical endpoint and connection ID. Live configuration and E2E remain owner checks.

## INT-03 — Lifecycle and documentation parity

- [x] Project registration/lifecycle is PostgreSQL/admin-owned; YAML cannot create or change Project status.
- [x] CLI is initial provisioning only, stores only the token hash, displays once, and has no recovery/reprint/resume command.
- [x] Secure MCP credential storage and HMAC deployment-secret protection remain intact; only project REST token recoverable storage is prohibited.
- [x] Cross-repository documentation links, contract identifiers, error matrix and subplan dependencies agree.
- [x] No repository claims that cross-repository E2E has been run unless the owner supplies that evidence.

**Evidence:** GW-04/GW-05 verified the CLI and database-owned lifecycle. The shared [contracts](../CONTRACTS.md), approved REST matrix, Gateway provisioning guide and Dios Vivo runbook use the same credential boundaries and status matrix.

## Ownership and verification

Each repository validates its own implementation with its authorized local unit/feature/integration checks. This checklist is a consistency review only. Do not create a new cross-repository test runner, duplicate acceptance framework or automated E2E phase. Real cross-repository E2E, live WhatsApp and live MCP traffic are performed later by the owner under separate authorization.

Check each item when its local implementation and documentation evidence exists. Live endpoint, connection ID and signing-key configuration and cross-repository E2E are the owner's deployment checks.

For the owner-run check, configure Dios Vivo with the one-time project REST token and the canonical MCP audience and connection ID emitted by the CLI. Configure the same protected HMAC key via Gateway's `assertion_secret_ref` and Dios Vivo's assertion-key setting. Use the existing Gateway test and activation operations for the DRAFT MCP connection before exercising a verified actor, an exact-confirmation finance write, and project-scoped WhatsApp REST. No live check has been run here.
