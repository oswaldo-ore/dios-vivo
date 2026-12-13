# Gateway ↔ Dios Vivo — project integration and authentication plan

**Status:** Architectural decisions approved; implementation not authorized by this documentation update.

**Owner:** Dios Vivo repository coordinates the shared plan.

**Companion:** Gateway (NestJS / TypeScript).

**Baseline:** Dios Vivo `main` at `8b31a6f3d4f95ce72715c362f6eabe90200496fa`; Gateway `main` at `a992533619a8b0a0f5238465d6c97c4af255c6a9`.

## 1. Authority

This is the single master plan for the cross-repository integration.

- [Current-main Gateway audit and complete REST endpoint inventory](../mcp-gateway/audits/DV00_GATEWAY_CONTRACT.md) — Dios Vivo-side source baseline.
- [Shared contracts](CONTRACTS.md) — approved architecture and evidence/decision status.
- [Gateway audit](https://github.com/oswaldo-ore/gateway/blob/docs/gateway-dios-vivo-integration-plan/docs/audits/DIOS_VIVO_PROJECT_PROVISIONING.md) — Gateway controller inventory and source evidence.
- [Gateway subplan](gateway/README.md) — GW-01–GW-05.
- [Dios Vivo subplan](dios-vivo/README.md) — DV-01–DV-04.
- [Cross-repository compatibility checklist](integration/README.md) — INT-01–INT-03 are documentation alignment checks, not an independent acceptance phase.

The older [MCP/Gateway plan](../mcp-gateway/README.md) remains the accepted record for DV01–DV05. This master plan owns project provisioning and the REST/Sanctum/HMAC integration changes. Do not reopen completed finance work without direct regression evidence.

## 2. Objective

Provision each Project in Gateway through one initial administrative CLI command. Authenticate every project-scoped Gateway REST request from one `GATEWAY_PROJECT_TOKEN`; resolve the Project from its validated hash, enforce revocation and ACTIVE state on every request, and scope every resource lookup to that Project.

Independently, Gateway calls the Dios Vivo MCP endpoint using a Sanctum PAT. The PAT authenticates Gateway as a technical service. A separate short-lived HMAC assertion identifies the verified WhatsApp user for each user tool call.

## 3. Approved credential boundaries

| Direction | Credential | Storage / handling | Purpose |
|---|---|---|---|
| Dios Vivo → Gateway REST | `GATEWAY_PROJECT_TOKEN` | Gateway stores only a cryptographic hash in PostgreSQL. CLI displays raw token once; no file, secret reference, encrypted copy or recovery. | One Project identity for all project REST APIs |
| Gateway → Dios Vivo MCP | Sanctum PAT | Existing `McpConnection.encryptedCredential` using existing AES-GCM/key ID handling | Technical MCP authentication |
| Gateway → Dios Vivo per-call actor | HMAC assertion | Signed per invocation. Gateway uses existing `assertion_secret_ref` → protected environment secret; Dios Vivo uses existing `GATEWAY_MCP_ASSERTION_KEY` deployment secret. | Bind trusted human actor and tool invocation |

Global Gateway administration continues to use the existing global service-token path. These credentials are never interchangeable.

## 4. Decisions

1. **Project REST token:** exactly one active token per Project, shared by all project REST operations. Store only its cryptographic hash in PostgreSQL. Never store the raw token, encrypted copy, file, secret reference or recoverable value. Dios Vivo reuses its existing `GATEWAY_ORIGIN` and configures `GATEWAY_PROJECT_TOKEN` through its centralized HTTP client.
2. **Project isolation:** authenticate by Bearer hash, resolve Project from the credential, reject revoked credentials, require Project ACTIVE on every request, attach a trusted principal and scope all resource access by its Project ID. Client project keys/IDs never select the tenant.
3. **REST inventory:** audit all current Gateway controllers/endpoints and classify global, project-scoped, internal/public callback and obsolete/disabled routes. The source-backed inventory exists in the Gateway audit. Exact target keyless route paths and DTO changes remain subject to owner review; do not invent them in implementation.
4. **Global administration:** retain global service-token authentication. Project tokens cannot access global project administration or provider-server routes. No fallback between global and project credentials.
5. **MCP PAT:** keep the existing non-human `GatewayIntegration` Sanctum principal and its `mcp:discover` / `mcp:call` abilities. Keep replay rows linked to this principal. Gateway stores the PAT and endpoint in existing `McpConnection` fields.
6. **HMAC:** keep the existing `v1.<payload>.<HMAC-SHA256>` envelope and verifier. Gateway must add `externalSubject` and unique UUID `jti`, currently missing from its issuer. Reuse Gateway's identity repository and ID generator. Do not add an HMAC table, independent identity system, key-version subsystem, multi-key overlap or retirement protocol.
7. **HMAC configuration:** Gateway's non-secret YAML `assertion_secret_ref` resolves to a protected environment secret using the existing resolver. Dios Vivo reads `GATEWAY_MCP_ASSERTION_KEY`, `GATEWAY_MCP_AUDIENCE` and `GATEWAY_MCP_CONNECTION_ID` through existing Laravel config. Audience must equal the canonical MCP endpoint; connection ID must equal Gateway's `McpConnection.id`. `GatewayIntegration` remains the technical Sanctum principal and replay parent; no additional HMAC persistence table is justified by current code.
8. **CLI:** one initial-provisioning command only. Create Project, generate token in memory, persist only its hash, register the minimum MCP endpoint/PAT data in existing `McpConnection`, display token once and report success only after successful completion. No recovery, reprint, resume, previous-provisioning lookup or recovery command. No raw token in logs or files.
9. **HTTP errors:** invalid/missing/revoked token 401; authenticated inactive Project 403; cross-project resource 404; project token on global-only route 403.
10. **YAML:** PostgreSQL owns Project identity/lifecycle. YAML retains supported prompts, actions, agent/runtime and infrastructure configuration, but cannot create/reactivate/deactivate/archive Projects.

## 5. Contract status

| Contract | Approved decision | Evidence / remaining work | Status |
|---|---|---|---|
| CONTRACT-01 — Initial CLI provisioning | Initial-only; hash-only token; one-time display; no recovery commands | Define/verify transactional ordering and fail-closed error handling during GW-04; no implementation yet | Decision approved; implementation pending |
| CONTRACT-02 — Project token and isolation | One project token, PostgreSQL hash, per-request revocation/ACTIVE check, trusted principal and tenant-scoped queries | Current code does not implement this; GW-01/GW-02 | Decision approved; implementation pending |
| CONTRACT-03 — REST endpoint inventory | Complete current-state route inventory required; global/project/internal/public classification | Gateway audit contains controller-derived routes; final target path/DTO decisions still require owner review | Inventory evidenced; target route details pending |
| CONTRACT-04 — Global administration | Separate global service token; no credential fallback | Current guard has separate global branch; global provider-server routes confirmed | Decision approved; implementation pending |
| CONTRACT-05 — MCP technical identity | Reuse GatewayIntegration Sanctum principal and McpConnection encrypted credential | Existing code/model/migration evidence; confirm implementation during DV-02/GW-03 | Decision approved; implementation pending |
| CONTRACT-06 — HMAC | Existing contract/envelope; add externalSubject and jti; use existing config/secret mechanisms | Issuer/verifier mismatch confirmed; exact env/YAML handoff recorded; no new persistence required | Decision approved; issuer adaptation pending |
| CONTRACT-07 — Revocation | Project token revocation and inactive status are checked on every request; Sanctum PAT revocation remains separate | Runtime behavior not yet implemented for project token; no advanced HMAC rotation | Decision approved; implementation pending |
| CONTRACT-08 — HTTP responses | 401 / 403 / 404 matrix as above | Current global/project guards do not yet provide the unified project-token contract | Decision approved; implementation pending |
| CONTRACT-09 — YAML authority | YAML cannot register or change Project lifecycle | Current synchronizer still creates/updates Project from YAML; GW-05 | Decision approved; implementation pending |

A contract is not marked implementation-complete merely because its architecture is approved. CONTRACT-03 remains open for final target route/path decisions until the owner reviews the evidence inventory.

## 6. Cleanup control

[REMOVAL_INVENTORY.md](REMOVAL_INVENTORY.md) is the authoritative cross-repository register. It distinguishes obsolete REST-token responsibilities from secure storage still required for MCP credentials and HMAC deployment secrets. Every deletion requires a consumer search and replacement evidence. Historical migrations are immutable; any future schema retirement requires an approved forward migration.

## 7. Subplans and ownership

- [Gateway GW-01–GW-05](gateway/README.md)
- [Dios Vivo DV-01–DV-04](dios-vivo/README.md)
- [INT-01–INT-03 compatibility checklist](integration/README.md)

Task write sets must remain disjoint. The orchestrator owns cross-repository decisions and consistency. A worker must stop and ask after three bounded failed attempts rather than inventing architecture or widening scope.

## 8. Future implementation order

| Order | Tasks | Dependency |
|---|---|---|
| 1 | GW-01 credential hash persistence; DV-02 Sanctum PAT; DV-03 HMAC verifier configuration review | Approved contracts and non-overlapping write sets |
| 2 | GW-02 project REST authentication/isolation; DV-01 centralized REST client | CONTRACT-02/03/04/08 |
| 3 | GW-05 YAML lifecycle authority removal; DV-04 obsolete REST fields cleanup | Replacements and consumer searches verified |
| 4 | GW-04 initial CLI provisioning | Project credential, guard, MCP and YAML decisions settled |
| 5 | INT-01–INT-03 documentation parity review | Local changes complete; owner reviews shared contract |

INT checks do not create a separate test framework or implementation phase. The repository owner performs cross-repository E2E later.

## 9. Verification policy

Each repository runs its own authorized unit/feature/integration checks during implementation. This documentation task does not run application tests, database operations, migrations or live integrations. Cross-repository E2E remains owner-run. Documentation validation consists of reference checks, contradiction searches, full diff review and `git diff --check`.

## 10. Authorization boundary

This PR update authorizes documentation changes only. It does not authorize source code, schemas, migrations, database operations, deployment, production access, runtime tests, live WhatsApp traffic or merge. Implementation requires separate authorization.
