# Dios Vivo subplan — centralized Gateway REST client, Sanctum and HMAC

Parent: [Project integration master plan](../README.md)
Shared decisions: [CONTRACTS-01–09](../CONTRACTS.md)

## Scope

Adapt Dios Vivo to use one Gateway project token for every project-scoped REST request while preserving the existing non-human Sanctum principal, HMAC actor verifier and replay protection.

## Shared cleanup register

Use [REMOVAL_INVENTORY.md](../REMOVAL_INVENTORY.md). Before removing any field or component, search all consumers and preserve unrelated channel, account, MCP and financial flows.

## DV-01 — Centralized project-token REST client

- [ ] **DV-01.1** Reuse the existing `GATEWAY_ORIGIN` and `GatewayEndpoint` origin/host/IP pinning configuration; add `GATEWAY_PROJECT_TOKEN` through the existing Laravel config/env mechanism.
- [ ] **DV-01.2** Centralize Bearer injection in the existing Gateway REST client; every project REST call uses the same token.
- [ ] **DV-01.3** Remove project-key path selection from target client calls only after the owner approves the complete Gateway route inventory and exact target route paths.
- [ ] **DV-01.4** Remove redundant project key/ID from DTOs and payloads only where it was solely used as tenant selection; preserve genuine resource identifiers.
- [ ] **DV-01.5** Preserve GatewayEndpoint origin validation, host/IP pinning, TLS, timeout, redirect and response-size protections.
- [ ] **DV-01.6** Map 401/403/404 and service failures without leaking credentials.

**Allowed write set:** config/gateway.php, .env.example, GatewayRestAssistantClient.php, relevant DTO/client tests and docs.
**Do not modify:** GatewayIntegration Sanctum ownership, HMAC verifier/replay storage, Gateway source.
**Dependencies:** CONTRACT-01–04 and CONTRACT-08.
**Acceptance:** one Bearer token on every project REST operation; no client-selected project; existing endpoint hardening retained.

## DV-02 — Sanctum technical principal and MCP PAT

- [ ] **DV-02.1** Keep existing `GatewayIntegration` as the non-human Sanctum tokenable principal.
- [ ] **DV-02.2** Issue a PAT with exactly `mcp:discover` and `mcp:call`; no wildcard abilities or human token.
- [ ] **DV-02.3** Gateway stores the PAT only in existing `McpConnection.encryptedCredential`; do not mix it with `GATEWAY_PROJECT_TOKEN` or HMAC key storage.
- [ ] **DV-02.4** Preserve middleware ability enforcement and existing replay FK ownership.
- [ ] **DV-02.5** Keep PAT revocation independent from REST-token revocation and HMAC assertions.

**Allowed write set:** GatewayIntegration PAT provisioning and middleware only where required, focused tests and documentation.
**Do not modify:** REST client files owned by DV-01, HMAC verifier configuration owned by DV-03, Gateway repository.
**Dependencies:** CONTRACT-05/07.
**Acceptance:** PAT authenticates only Gateway as technical MCP caller; replay ownership remains valid.

## DV-03 — Existing HMAC actor-verification configuration

- [ ] **DV-03.1** Keep the existing HMAC verifier, versioned envelope, signature validation, audience/project/connection checks, expiry, argument hash and atomic jti replay protection.
- [ ] **DV-03.2** Keep `GATEWAY_MCP_ASSERTION_KEY` as a protected deployment secret read by existing `config/gateway.php`; do not store the key in plaintext in the database.
- [ ] **DV-03.3** Keep `GATEWAY_MCP_AUDIENCE` and `GATEWAY_MCP_CONNECTION_ID` in existing deployment configuration. The audience must equal Gateway's canonical MCP endpoint; connection ID must equal Gateway's `McpConnection.id`.
- [ ] **DV-03.4** Keep `GatewayIntegration` as the Sanctum principal and replay parent. Its `gateway_project_id` continues to bind the expected project.
- [ ] **DV-03.5** Do not add HMAC columns, a related one-to-one table, a new repository, a new key store or an independent identity system. Existing code does not demonstrate a need for them.
- [ ] **DV-03.6** Do not add key IDs, multiple-key overlap, retirement windows or an advanced rotation subsystem. If the key must be replaced, update the protected deployment secret on both sides as one coordinated configuration change.
- [ ] **DV-03.7** Keep tests for externalSubject, jti, audience/project/connection mismatch, expiry, argument hash, scopes and replay. These verify the existing contract; they do not introduce a new testing framework.

**Allowed write set:** existing HMAC config wiring only if needed, BindGatewayFinancialActor.php and focused HMAC/replay tests/docs.
**Do not modify:** REST client/DTO files, Sanctum PAT lifecycle, Gateway repository.
**Dependencies:** CONTRACT-06/07.
**Acceptance:** existing verifier consumes the issuer's agreed claims and existing deployment configuration; no new HMAC persistence structure.

## DV-04 — Remove obsolete REST integration fields

- [ ] **DV-04.1** Search all consumers of `GatewayIntegration.admin_bearer`, `project_key`, provider/account IDs and assistant creation state.
- [ ] **DV-04.2** Remove `admin_bearer` and project-key REST responsibilities only after DV-01 is accepted.
- [ ] **DV-04.3** Adapt GatewayIntegrationRepository and seeder only where old REST authentication requires it; retain technical principal, PAT ownership, replay parent and still-used channel/account registration metadata.
- [ ] **DV-04.4** Keep `gateway_integrations` and `mcp_actor_replays`; do not drop the table or replay FK as part of REST cleanup.
- [ ] **DV-04.5** If any column is removed, use a new forward migration after separate approval; never edit historical migration files.
- [ ] **DV-04.6** Remove old environment variables only after all code/config/test/deployment references are gone. Keep the independent HMAC environment configuration.

**Allowed write set:** integration repository/model/seeder only where justified, new forward migration only if approved, affected tests and docs.
**Do not modify:** DV-01 HTTP client files unless ownership is reassigned; HMAC verifier internals owned by DV-03; Gateway repository.
**Dependencies:** DV-01, DV-02 and DV-03.
**Acceptance:** no obsolete REST admin Bearer/project-key consumer remains; Sanctum PAT ownership, replay FK and required account metadata remain.

## Execution order

DV-01 and DV-02 may proceed independently after contract review if write sets remain separate. DV-03 is limited to the existing verifier/config mechanism. DV-04 is last after consumer searches and replacement verification.

## Active section

DV-01–DV-04 are planned and unchecked. No implementation is part of this documentation update.
