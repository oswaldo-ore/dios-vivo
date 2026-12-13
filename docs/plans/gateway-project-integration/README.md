# Gateway ↔ Dios Vivo — Project integration and authentication plan

**Status:** Planning draft; implementation not authorized.  
**Owner:** Dios Vivo repository coordinates the cross-repository plan.  
**Companion repository:** Gateway (NestJS / TypeScript).  
**Baseline:** Dios Vivo main after PR #4 merge (8b31a6f3d4f95ce72715c362f6eabe90200496fa); Gateway main after PR #1 merge (a992533619a8b0a0f5238465d6c97c4af255c6a9).  
**Scope:** Documentation and implementation planning for project provisioning, unified project REST authentication, outbound MCP Sanctum authentication and HMAC actor identity.

## 1. Authority and source documents

This plan is the single master checklist for the cross-repository project integration work.

- [Current Gateway audit](../mcp-gateway/audits/DV00_GATEWAY_CONTRACT.md) — current-main evidence and inventory.
- [Shared contracts](CONTRACTS.md) — wire, identity, credential and lifecycle decisions to close before implementation.
- [Gateway subplan](gateway/README.md) — the only checklist for Gateway tasks.
- [Dios Vivo subplan](dios-vivo/README.md) — the only checklist for Laravel tasks.
- [Cross-repository acceptance](integration/README.md) — the only checklist for end-to-end contract acceptance.
- Existing [MCP/Gateway plan](../mcp-gateway/README.md) remains the historical/accepted record for DV01–DV05; this new plan owns subsequent project provisioning and cross-repository authentication changes. Do not reopen completed finance tasks unless a direct regression is proven.

The Gateway repository must not duplicate this plan. It carries its own current audit and a reference to this master plan.

## 2. Objective

Register each connected project in Gateway through an administrative CLI and use one persistent project integration token for every project-scoped Gateway REST API. Gateway resolves the project from that token, checks credential revocation and Project status on every request, and scopes every operation to the authenticated Project.

Independently, Gateway connects to the project's MCP server using a Sanctum PAT issued by Dios Vivo. The PAT authenticates Gateway as a technical client; a separate short-lived HMAC actor assertion proves which WhatsApp user is requesting a tool call.

## 3. Target credential boundaries — pending approval

| Direction | Credential | Issuer / owner | Stored by | Purpose |
|---|---|---|---|---|
| Dios Vivo → Gateway REST | GATEWAY_PROJECT_TOKEN | Gateway | Hash only in Gateway PostgreSQL; raw token displayed once and configured in Dios Vivo | One project identity for all project REST APIs; no recoverable token copy or secret-file reference |
| Gateway → Dios Vivo MCP | Sanctum PAT | Dios Vivo / Sanctum | Encrypted in McpConnection.encryptedCredential in Gateway | Technical MCP authentication with mcp:discover and mcp:call |
| Gateway → Dios Vivo per-call actor | HMAC assertion | Gateway | Signed per invocation; independent HMAC key provisioned securely | Bind the real WhatsApp identity, session, tool, scopes and arguments |

These credentials are not interchangeable. No OAuth or refresh-token subsystem is introduced. Global Gateway administration remains on its existing global service-token mechanism.

## 4. Decisions to encode in the contract

1. Gateway creates the project integration token. It is random, high entropy, stored only as a cryptographic hash in PostgreSQL, associated with one Project and has one active credential at a time. The raw token is displayed exactly once and is not retained in a file, secret store or recoverable form. If lost, rotate it and configure the replacement in Dios Vivo; no per-feature tokens.
2. Dios Vivo configures only GATEWAY_BASE_URL and GATEWAY_PROJECT_TOKEN for outbound REST. A central HTTP client adds the Bearer automatically, protects it from logs, disables redirects and reuses existing hardened GatewayEndpoint behavior.
3. Project REST routes must not require project_key or project_id to authenticate or select the tenant. Remove redundant project selectors from paths/query/body where the token supplies context. Account/resource IDs remain selectors and every lookup must include the authenticated project ID.
4. Gateway resolves Project from the validated credential hash, checks Project.status === ACTIVE and credential non-revocation on every request, then exposes a trusted request principal. Cross-project access returns a non-disclosing denial/not-found response.
5. Global administrative endpoints remain separate and continue using global service credentials. A project token must not grant global provider-server administration.
6. Gateway CLI provisions Project, integration credential and McpConnection. It receives the MCP endpoint and Sanctum PAT from the operator; the PAT is stored using existing AES-GCM encryption in McpConnection.encryptedCredential. The project REST token has no secret-file/reference lifecycle because only its hash is retained.
7. Dios Vivo issues the non-human Sanctum PAT from the existing GatewayIntegration principal with only mcp:discover and mcp:call. Keep GatewayIntegration as token owner and replay-record parent unless a separately approved migration replaces both relationships.
8. Remove the old REST admin_bearer and project-key authentication flow. Do not reuse that column. Retain GatewayIntegration only for the remaining technical principal, replay ownership and necessary persisted integration metadata.
9. Keep HMAC separate. Add the missing externalSubject and jti claims to Gateway's issuer; Dios Vivo's verifier already expects them. Persist HMAC actor-verification configuration associated with the existing GatewayIntegration principal, while keeping the HMAC key encrypted and cryptographically separate from the Sanctum PAT and project REST token. Derive audience only if canonical endpoint equality is proven; persist the Gateway connection ID because it is not inferable by Dios Vivo. The exact storage shape and secure provisioning/rotation protocol remain pending repository evidence and contract closure.
10. PostgreSQL is the authority for Project registration/status. YAML may configure prompts, actions, agent defaults and infrastructure but cannot create, reactivate, deactivate or archive a Project.

## 5. Shared contract closure

[CONTRACTS.md](CONTRACTS.md) is the prerequisite contract checklist. It must settle exact REST endpoint inventory, project token format/hash/secret reference, single-active invariant, revocation/rotation, project principal, ACTIVE checks, global separation, CLI compensation, MCP PAT abilities, HMAC claims/key provisioning and YAML boundary.

Do not start implementation waves until the contract checklist is reviewed and closed.

## 6. Removal inventory and cleanup control

The shared [cross-repository removal and modification inventory](REMOVAL_INVENTORY.md) is the authoritative file-by-file register for candidates in both repositories. It records the proposed action, the mandatory **Verify other flows** check, evidence required before deletion, and owning task. Every cleanup task must update this inventory with consumer-search results and test impact. A candidate is not approved for deletion merely by appearing in the table.

## 7. Subplans and task ownership

Each task has exactly one authoritative checklist in its owning subplan. The master index summarizes dependency order only.

- [Gateway tasks GW-01–GW-05](gateway/README.md)
- [Dios Vivo tasks DV-01–DV-04](dios-vivo/README.md)
- [Integration tasks INT-01–INT-03](integration/README.md)

Task-level write sets must remain disjoint. If inspection reveals shared-file overlap, merge affected work into one owner task before dispatch; never let two agents edit the same file concurrently.

## 8. Execution waves

| Wave | Tasks | Parallelism | Gate |
|---|---|---|---|
| 0 — Contract | CONTRACT-01–09 | Sequential | Both repository owners agree on the complete route, credential, lifecycle, global-boundary, Sanctum, HMAC, error and YAML contracts |
| 1 — Independent foundations | GW-01, DV-02, DV-03 | At most two workers at once; DV-02 and DV-03 may parallelize only if write sets remain disjoint | Credential persistence and Sanctum/HMAC foundations reviewed |
| 2 — REST + MCP adapters | GW-02, GW-03, DV-01 | Parallel only after Wave 0; route/client and Gateway guard changes are in separate repositories | Contract tests agree across repos |
| 3 — YAML and legacy cleanup preparation | GW-05, DV-04 | Parallel after Wave 2; do not remove until replacements pass | All old consumers inventoried and new flows pass |
| 4 — Provisioning | GW-04 | Sequential integration task after GW-01/02/03/05 | CLI provisions a project end-to-end in disposable infrastructure |
| 5 — Cross-repository acceptance | INT-01–INT-03 | Sequential by scenario; tests may be distributed only with isolated fixtures | Both systems pass shared acceptance matrix |

The orchestrator may run two independent subagents. It owns contract decisions, scope, integration, acceptance and checklist updates. Workers execute only bounded assignments and report tests/evidence. A worker that cannot find a safe solution after three bounded attempts must stop and ask the orchestrator; it must not invent a contract or widen scope.

## 9. Creation, adaptation and deletion order

1. Create new project credential persistence and secure secret-store support.
2. Adapt Gateway authentication and project-scoped controllers to the resolved principal.
3. Adapt Dios Vivo's centralized REST client and remove project-key authority.
4. Configure MCP endpoint and Sanctum PAT using existing McpConnection and Sanctum structures.
5. Complete the HMAC actor assertion contract and secure key provisioning.
6. Integrate and test both projects.
7. Only after replacements pass, remove environment token maps, admin_bearer, obsolete project-key fields, unused DTO/config fields and YAML project lifecycle behavior.
8. Retire schema columns through new forward migrations; never edit deployed migration history.
9. Update final operational documentation and indexes.

## 10. Verification policy

- Unit tests: hashing, token parser, secret-store adapter, guard principal, HMAC claims and key rotation.
- Contract tests: same REST routes, token semantics, error mapping and MCP metadata/claims in both repositories.
- Integration tests: PostgreSQL persistence, revoked credential, inactive project, cross-project isolation, filesystem compensation, Sanctum abilities and replay claims.
- E2E: owner-run real Gateway ↔ Dios Vivo integration, WhatsApp lifecycle and MCP discovery/call. Do not claim these from mocks.
- Security: timing-safe comparisons, token redaction, no redirects, SSRF pinning, fail-closed key lookup, bounded assertion lifetime, jti replay and per-request project state checks.
- Documentation-only branch verification is not implementation verification. No runtime tests were run for this plan.

## 11. Authorization boundary

This PR authorizes documentation and planning only. It does not authorize source-code changes, migrations, database operations, live API calls, production access, E2E traffic, deployment or merge of implementation work. Implementation requires separate explicit approval of contracts and task scope.
