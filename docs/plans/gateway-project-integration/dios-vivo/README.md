# Dios Vivo subplan — REST client, Sanctum principal and HMAC identity

Parent: [Project integration master plan](../README.md)

## Objective and scope

Adapt Dios Vivo to use one Gateway project token for all outbound project REST APIs while preserving its separate Sanctum technical MCP principal and HMAC actor-verification boundary.

## Prerequisites and approval gates

- Shared CONTRACT-01–09 approved.
- Preserve GatewayEndpoint SSRF/TLS protections and existing MCP actor/replay tests.
- No production data, migration or live Gateway calls during implementation.
- Every removal follows consumer search and replacement verification.

## Shared cleanup register

Use the [cross-repository removal and modification inventory](../REMOVAL_INVENTORY.md) as the authoritative file-by-file cleanup register. Before any deletion, complete the row's **Verify other flows** search, list affected tests and prove the replacement. Update the register with evidence; do not infer removability from a class or variable name.

## Sections / child index

Tasks below are authoritative in this file.

### DV-01 — Centralized project-token REST client

- [ ] **DV-01.1** Add GATEWAY_BASE_URL and GATEWAY_PROJECT_TOKEN configuration; do not introduce per-feature tokens.
- [ ] **DV-01.2** Centralize Bearer injection in the existing Gateway REST client/transport; redact token and request headers from logs/errors.
- [ ] **DV-01.3** Remove project_key from project REST URL construction and adapt to the frozen keyless route contract.
- [ ] **DV-01.4** Remove project key/id from client DTOs and request payloads only where redundant; retain account/resource IDs and validate them through Gateway.
- [ ] **DV-01.5** Preserve GatewayEndpoint origin validation, host/IP pinning, TLS, timeout, redirect and response-size limits.
- [ ] **DV-01.6** Map 401, 403, 404, 409 and unavailable responses without leaking credentials; add tests for all WhatsApp lifecycle methods.

**Allowed write set:** config/gateway.php, .env.example, GatewayRestAssistantClient.php, GatewayAssistantConfiguration.php, focused Gateway client tests and related client docs.  
**Do not modify:** GatewayIntegration PAT ownership, HMAC verifier, replay migration, Gateway source repository.  
**Dependencies:** CONTRACT-01–04; may parallelize with DV-02/DV-03 only after file reservations confirm no overlap.  
**Acceptance:** every project REST request carries exactly the same project token; no project key/id selects the project; no old admin bearer is sent; endpoint hardening unchanged.  
**Verification:** Pest unit/feature tests with fake HTTP; assert all lifecycle routes use the same Bearer and keyless paths.  
**Complexity / worker:** Medium-high; one worker.

### DV-02 — Sanctum technical principal and MCP PAT lifecycle

- [ ] **DV-02.1** Keep GatewayIntegration as the non-human Sanctum tokenable principal unless an approved replacement covers both PAT ownership and replay FK.
- [ ] **DV-02.2** Generate/issue a PAT with exactly mcp:discover and mcp:call; no wildcard abilities or human account token.
- [ ] **DV-02.3** Ensure Gateway stores the PAT only in McpConnection.encryptedCredential; no PAT in REST project token configuration.
- [ ] **DV-02.4** Verify MCP discovery and call middleware use Sanctum and enforce the required ability.
- [ ] **DV-02.5** Define PAT revocation and operational replacement; verify revoked PAT is rejected.
- [ ] **DV-02.6** Preserve mcp_actor_replays.integration_id ownership and test FK-safe lifecycle.

**Allowed write set:** GatewayIntegration.php, Sanctum provisioning/action or command, RequireGatewayMcpPrincipal.php, PAT tests and narrowly scoped migrations only if approved.  
**Do not modify:** REST client/DTO files owned by DV-01, HMAC verification configuration/middleware owned by DV-03, Gateway repository.  
**Dependencies:** CONTRACT-05, CONTRACT-07.  
**Acceptance:** PAT remains owned by a non-human integration principal; only the two MCP abilities work; revocation is immediate; no duplicate token storage.  
**Verification:** Pest tests for PAT creation, abilities, discovery/call, revoke and replay FK behavior.  
**Complexity / worker:** Medium-high; one worker.

### DV-03 — Persisted HMAC actor-verification configuration

- [ ] **DV-03.1** Define persistent HMAC actor-verification configuration associated with the existing GatewayIntegration principal: expected audience, Gateway MCP connection ID, encrypted assertion key and key version. First audit GatewayIntegration fields, relations, Sanctum token ownership, replay FK and all consumers; choose the safest physical representation (principal-owned fields or a dependent one-to-one configuration record). The logical ownership is fixed: this configuration belongs to GatewayIntegration and must not become an unrelated integration identity.
- [ ] **DV-03.2** Provision the same HMAC key independently to Gateway and Dios Vivo; never reuse project REST token or Sanctum PAT.
- [ ] **DV-03.3** Derive audience from canonical MCP endpoint only if exact canonical equality and deployment URL behavior are tested; otherwise persist it.
- [ ] **DV-03.4** Persist Gateway McpConnection.id in the GatewayIntegration-associated HMAC configuration because Dios Vivo cannot infer it from its own database.
- [ ] **DV-03.5** Adapt BindGatewayFinancialActor to read secure configuration while preserving VerifyGatewayActorAssertion, replay claim, externalSubject resolution and request-scoped actor.
- [ ] **DV-03.6** Define secure key handoff, key version, rotation overlap and retirement; reject unknown versions and fail closed. Keep the HMAC key separate from Sanctum PAT storage and project REST token configuration.
- [ ] **DV-03.7** Add fixtures for externalSubject, jti, audience/project/connection mismatch, expiry, argument hash, scopes and replay.

**Allowed write set:** HMAC config/storage model and repository, BindGatewayFinancialActor.php, HMAC/replay tests and docs. Do not edit config/gateway.php; DV-04 owns the final removal of migrated environment keys after DV-01 and DV-03 are accepted.  
**Do not modify:** REST client/DTO files, Sanctum principal lifecycle files, Gateway repository.  
**Dependencies:** CONTRACT-06/07; may parallelize with DV-02 only if storage/model files are disjoint.  
**Acceptance:** audience, connection ID and HMAC key are persistently associated with GatewayIntegration; the key is encrypted/private and separate from Sanctum PAT and project REST credentials; no manually managed HMAC env values remain after migration; issuer/verifier contract passes.  
**Verification:** Pest unit/feature tests with synthetic signed assertions and concurrent replay tests.  
**Complexity / worker:** High; one worker.

### DV-04 — Remove obsolete REST integration fields and seeding

- [ ] **DV-04.1** Search all consumers of GatewayIntegration.admin_bearer, project_key, provider/account IDs and assistant creation state.
- [ ] **DV-04.2** Remove admin_bearer and obsolete project_key responsibilities only after DV-01 passes.
- [ ] **DV-04.3** Adapt GatewayIntegrationRepository and GatewayIntegrationSeeder to retain only technical principal, replay ownership and required MCP/channel configuration.
- [ ] **DV-04.4** Keep gateway_integrations while it owns Sanctum PATs and replay claims; do not drop the table as part of admin_bearer cleanup.
- [ ] **DV-04.5** If columns are removed, add a new forward migration; never edit or delete deployed migration history.
- [ ] **DV-04.6** Update .env.example, config, tests and docs; remove obsolete variables only after all references are gone.

**Allowed write set:** GatewayIntegrationRepository.php, GatewayIntegrationSeeder.php, GatewayIntegration.php, migration additions, AppServiceProvider.php if bindings change, affected tests and documentation.  
**Do not modify:** DV-01 HTTP client/DTO files unless tasks are reassigned together; HMAC implementation internals owned by DV-03; Gateway repository.  
**Dependencies:** DV-01, DV-02 and DV-03.  
**Acceptance:** no unused admin bearer/project key fields remain; PAT ownership and replay FK still work; no historical migration is rewritten.  
**Verification:** repository/seeder tests, migration preflight on disposable MySQL, full affected Feature regression.  
**Complexity / worker:** High; one worker, sequential cleanup.

## Active section

DV-01 through DV-04 are planned and unchecked. DV-04 is intentionally last.

## Blockers

- Complete the GatewayIntegration schema/relationship and consumer audit to select the safe physical representation for the already-approved GatewayIntegration-associated HMAC configuration.
- Approve secure HMAC key handoff, key versioning and rotation.
- Verify exact Sanctum token owner behavior and current replay FK before schema retirement.
