# Gateway ↔ Dios Vivo — project integration and authentication plan

> **Historical authentication baseline.** For the next refactoring use the [delegated Sanctum PAT master plan](../gateway-delegated-authentication/README.md). Its contract supersedes the signed human callback and MCP actor-assertion model. The project-token and keyless REST evidence below remains historical and is reused where the new contract explicitly references it.

**Status:** GW-01–GW-05, DV-01–DV-04 and INT-01–INT-03 verified locally. Live configuration and cross-repository E2E remain owner checks.

**Execution mode:** Two delegated implementers; orchestrator verifies and records acceptance. Local automated checks only. Cross-repository E2E is owner-run.

**Owner:** Dios Vivo repository coordinates the shared plan.

**Companion:** Gateway (NestJS / TypeScript).

**Baseline:** Dios Vivo `main` at `8b31a6f3d4f95ce72715c362f6eabe90200496fa`; Gateway `main` at `a992533619a8b0a0f5238465d6c97c4af255c6a9`.

## 1. Authority

This was the master plan for the recorded provisioning work.

- [Current-main Gateway audit and complete REST endpoint inventory](../mcp-gateway/audits/DV00_GATEWAY_CONTRACT.md) — Dios Vivo-side source baseline.
- [Shared contracts](CONTRACTS.md) — approved architecture and evidence/decision status.
- [Gateway audit](https://github.com/oswaldo-ore/gateway/blob/docs/gateway-dios-vivo-integration-plan/docs/audits/DIOS_VIVO_PROJECT_PROVISIONING.md) — Gateway controller inventory and source evidence.
- [Gateway subplan](gateway/README.md) — GW-01–GW-05.
- [Dios Vivo subplan](dios-vivo/README.md) — DV-01–DV-04.
- [Cross-repository compatibility checklist](integration/README.md) — INT-01–INT-03 are documentation alignment checks, not an independent acceptance phase.

The older [MCP/Gateway plan](../mcp-gateway/README.md) remains the historical record for MCP finance delivery. Its former WhatsApp administration scope is deprecated for future work; the new [WhatsApp integration plan](../whatsapp-integration/README.md) is authoritative for the Dios Vivo assistant panel/lifecycle. This master plan records earlier project provisioning and REST integration; the [delegated authentication plan](../gateway-delegated-authentication/README.md) supersedes its former human-authentication and actor-assertion contract. Do not reopen completed finance work without direct regression evidence.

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
3. **REST inventory:** the Gateway audit provides the source-backed classification. Implement the [owner-approved keyless routes and DTO changes](integration/README.md#approved-exact-rest-cutover).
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
| CONTRACT-01 — Initial CLI provisioning | Initial-only; hash-only token; one-time display; no recovery commands | GW-04 verified transaction ordering, fail-closed output handling and compiled CLI provisioning against disposable PostgreSQL without an MCP server | Verified locally |
| CONTRACT-02 — Project token and isolation | One project token, PostgreSQL hash, per-request revocation/ACTIVE check, trusted principal and tenant-scoped queries | GW-01 and GW-02 verified persistence, request authentication and isolation | Verified locally |
| CONTRACT-03 — REST endpoint inventory | Complete current-state route inventory required; global/project/internal/public classification | Gateway audit contains the baseline; GW-02 and DV-01 implement the approved target matrix | Verified locally |
| CONTRACT-04 — Global administration | Separate global service token; no credential fallback | GW-02 verified separate global administration and retired the legacy project-create endpoint | Verified locally |
| CONTRACT-05 — MCP technical identity | Reuse GatewayIntegration Sanctum principal and McpConnection encrypted credential | DV-02 verified the technical PAT; GW-04 verified encrypted PAT storage and endpoint handoff | Verified locally |
| CONTRACT-06 — HMAC | Existing envelope and secret mechanisms; verified `externalSubject`, unique `jti` and managed finance-write binding | GW-03 verified issuer/verifier parity, Redis roundtrip and exact confirmation-to-dispatch binding; GW-04 verified the endpoint and connection ID handoff | Verified locally; owner checks live configuration and E2E |
| CONTRACT-07 — Revocation | Project token revocation and inactive status are checked on every request; Sanctum PAT revocation remains separate | GW-01/GW-02 verified project enforcement; DV-02/DV-03 verified PAT revocation and atomic assertion replay protection | Verified locally |
| CONTRACT-08 — HTTP responses | 401 / 403 / 404 matrix as above | GW-02 and DV-01 verified status handling and redaction | Verified locally |
| CONTRACT-09 — YAML authority | YAML cannot register or change Project lifecycle | GW-05 verified YAML only applies supported settings to existing Projects; the legacy environment map was removed | Verified locally |

A contract is not marked implementation-complete merely because its architecture and target routes are approved.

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
| 1 | GW-01 credential hash persistence; GW-03 HMAC issuer; DV-02 Sanctum PAT; DV-03 HMAC verifier configuration review | Approved contracts and non-overlapping write sets |
| 2 | GW-02 project REST authentication/isolation; DV-01 centralized REST client | CONTRACT-02/03/04/08 |
| 3 | GW-05 YAML lifecycle authority removal; DV-04 obsolete REST fields cleanup | Replacements and consumer searches verified |
| 4 | GW-04 initial CLI provisioning | Project credential, guard, MCP and YAML decisions settled |
| 5 | INT-01–INT-03 documentation parity review | Local changes complete; owner reviews shared contract |

INT checks do not create a separate test framework or implementation phase. The repository owner performs cross-repository E2E later.

## 9. Verification policy

Each repository runs its authorized local checks against isolated fixtures. The compatibility checklist records their evidence and validates links, contract identifiers and consistency. Cross-repository E2E and live integrations remain owner-run.

## 10. Authorization boundary

The owner authorized local source, additive implementation migrations and isolated automated verification. Merge, deployment and live verification remain outside this execution.

The owner subsequently approved the [exact REST matrix](integration/README.md#approved-exact-rest-cutover), retirement of `POST /api/v1/projects`, extending GW-02 to the Action, port and repository needed to scope message reads, binding MCP write `executionKey` to `arguments.idempotency_key` without redesigning drafts or confirmation, and a forward-only DV-04 migration to remove `project_key` and `admin_bearer` after consumer verification.
