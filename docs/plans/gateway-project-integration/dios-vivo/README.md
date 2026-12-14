# Dios Vivo subplan — centralized Gateway REST client, Sanctum and HMAC

Parent: [Project integration master plan](../README.md)
Shared decisions: [CONTRACTS-01–09](../CONTRACTS.md)

## Scope

Adapt Dios Vivo to use one Gateway project token for every project-scoped REST request while preserving the existing non-human Sanctum principal, HMAC actor verifier and replay protection.

## Shared cleanup register

Use [REMOVAL_INVENTORY.md](../REMOVAL_INVENTORY.md). Before removing any field or component, search all consumers and preserve unrelated channel, account, MCP and financial flows.

## DV-01 — Centralized project-token REST client

- [x] **DV-01.1** Reuse the existing `GATEWAY_ORIGIN` and `GatewayEndpoint` origin/host/IP pinning configuration; add `GATEWAY_PROJECT_TOKEN` through the existing Laravel config/env mechanism.
- [x] **DV-01.2** Centralize Bearer injection in the existing Gateway REST client; every project REST call uses the same token.
- [x] **DV-01.3** Remove project-key path selection from target client calls only after the owner approves the complete Gateway route inventory and exact target route paths.
- [x] **DV-01.4** Remove redundant project key/ID from DTOs and payloads only where it was solely used as tenant selection; preserve genuine resource identifiers.
- [x] **DV-01.5** Preserve GatewayEndpoint origin validation, host/IP pinning, TLS, timeout, redirect and response-size protections.
- [x] **DV-01.6** Map 401/403/404 and service failures without leaking credentials.

**Allowed write set:** config/gateway.php, .env.example, GatewayRestAssistantClient.php, relevant DTO/client tests and docs.
**Do not modify:** GatewayIntegration Sanctum ownership, HMAC verifier/replay storage, Gateway source.
**Dependencies:** CONTRACT-01–04 and CONTRACT-08.
**Acceptance:** one Bearer token on every project REST operation; no client-selected project; existing endpoint hardening retained.

**Verified:** worker-low changed Laravel config and its environment example, the REST client, its assistant configuration DTO/context and targeted feature tests. The orchestrator reviewed the single token lookup, six approved paths, retained response identity check and transport limits. Targeted Pest passed (95 tests, 712 assertions), with invalid tokens rejected before HTTP and status handling/redaction exercised. PHP lint and diff checks passed. Legacy persistence cleanup remains in DV-04.

## DV-02 — Sanctum technical principal and MCP PAT

- [x] **DV-02.1** Keep existing `GatewayIntegration` as the non-human Sanctum tokenable principal.
- [x] **DV-02.2** Issue a PAT with exactly `mcp:discover` and `mcp:call`; no wildcard abilities or human token.
- [x] **DV-02.3** Gateway stores the PAT only in existing `McpConnection.encryptedCredential`; do not mix it with `GATEWAY_PROJECT_TOKEN` or HMAC key storage.
- [x] **DV-02.4** Preserve middleware ability enforcement and existing replay FK ownership.
- [x] **DV-02.5** Keep PAT revocation independent from REST-token revocation and HMAC assertions.

**Allowed write set:** GatewayIntegration PAT provisioning and middleware only where required, focused tests and documentation.
**Do not modify:** REST client files owned by DV-01, HMAC verifier configuration owned by DV-03, Gateway repository.
**Dependencies:** CONTRACT-05/07.
**Acceptance:** PAT authenticates only Gateway as technical MCP caller; replay ownership remains valid.

**Verified:** worker-medium traced the existing operator runbook, `GatewayIntegration`, MCP middleware, replay FK, and Gateway MCP registration and storage. No files changed. The orchestrator verified synthetic issuance with both exact abilities, human and wildcard rejection, and independent PAT revocation using the principal and wire fixtures (27 tests, 521 assertions). Gateway AES-GCM and SSRF tests passed (27 tests). The existing connection adapter stores only the encrypted PAT; initial CLI handoff remains part of GW-04.

## DV-03 — Existing HMAC actor-verification configuration

- [x] **DV-03.1** Keep the existing HMAC verifier, versioned envelope, signature validation, audience/project/connection checks, expiry, argument hash and atomic jti replay protection.
- [x] **DV-03.2** Keep `GATEWAY_MCP_ASSERTION_KEY` as a protected deployment secret read by existing `config/gateway.php`; do not store the key in plaintext in the database.
- [x] **DV-03.3** Keep `GATEWAY_MCP_AUDIENCE` and `GATEWAY_MCP_CONNECTION_ID` in existing deployment configuration. The audience must equal Gateway's canonical MCP endpoint; connection ID must equal Gateway's `McpConnection.id`.
- [x] **DV-03.4** Keep `GatewayIntegration` as the Sanctum principal and replay parent. Its `gateway_project_id` continues to bind the expected project.
- [x] **DV-03.5** Do not add HMAC columns, a related one-to-one table, a new repository, a new key store or an independent identity system. Existing code does not demonstrate a need for them.
- [x] **DV-03.6** Do not add key IDs, multiple-key overlap, retirement windows or an advanced rotation subsystem. If the key must be replaced, update the protected deployment secret on both sides as one coordinated configuration change.
- [x] **DV-03.7** Keep tests for externalSubject, jti, audience/project/connection mismatch, expiry, argument hash, scopes and replay. These verify the existing contract; they do not introduce a new testing framework.

**Allowed write set:** existing HMAC config wiring only if needed, BindGatewayFinancialActor.php and focused HMAC/replay tests/docs.
**Do not modify:** REST client/DTO files, Sanctum PAT lifecycle, Gateway repository.
**Dependencies:** CONTRACT-06/07.
**Acceptance:** existing verifier consumes the issuer's agreed claims and existing deployment configuration; no new HMAC persistence structure.

**Verified:** worker-low reviewed `config/gateway.php`, `BindGatewayFinancialActor`, the existing verifier and replay ownership; no runtime files changed. Focused Pest: 52 passed, 403 assertions. The orchestrator verified replay contention separately on the empty guarded MySQL database (1 passed, 10 assertions) and PHP syntax for config and middleware. The historical opt-in DDL rehearsal was skipped; no replay schema changed. Gateway issuer and deployment parity remain in GW-03/INT-02.

## DV-04 — Remove obsolete REST integration fields

- [x] **DV-04.1** Search all consumers of `GatewayIntegration.admin_bearer`, `project_key`, provider/account IDs and assistant creation state.
- [x] **DV-04.2** Remove `admin_bearer` and project-key REST responsibilities only after DV-01 is accepted.
- [x] **DV-04.3** Adapt GatewayIntegrationRepository and seeder only where old REST authentication requires it; retain technical principal, PAT ownership, replay parent and still-used channel/account registration metadata.
- [x] **DV-04.4** Keep `gateway_integrations` and `mcp_actor_replays`; do not drop the table or replay FK as part of REST cleanup.
- [x] **DV-04.5** If any column is removed, use a new forward migration after separate approval; never edit historical migration files.
- [x] **DV-04.6** Remove old environment variables only after all code/config/test/deployment references are gone. Keep the independent HMAC environment configuration.

**Allowed write set:** integration repository/model/seeder only where justified, new forward migration only if approved, affected tests and docs.
**Do not modify:** DV-01 HTTP client files unless ownership is reassigned; HMAC verifier internals owned by DV-03; Gateway repository.
**Dependencies:** DV-01, DV-02 and DV-03.
**Acceptance:** no obsolete REST admin Bearer/project-key consumer remains; Sanctum PAT ownership, replay FK and required account metadata remain.

**Verified:** worker-low removed obsolete runtime fields from the model, repository, registration, seeder, config and environment example; adjusted the runbook and affected Gateway/MCP fixtures. The orchestrator verified the live consumer search, new forward-only migration and preserved historical migrations. The guarded migration and panel/seeder checks passed (19 tests, 114 assertions), including legacy non-null credential values, unchanged account and creation metadata, PAT ownership and the restrictive replay FK. The existing opt-in historical rehearsals keep legacy fixtures intentionally.

## Execution order

DV-01 and DV-02 may proceed independently after contract review if write sets remain separate. DV-03 is limited to the existing verifier/config mechanism. DV-04 is last after consumer searches and replacement verification.

## Active section

- **DV-01 — Validated:** centralized Bearer client verified against the six approved keyless routes.
- **DV-02 — Validated:** existing PAT issuance, technical principal and revocation behavior verified with synthetic credentials. GW-04 verified encrypted PAT storage and CLI handoff; live configuration remains an owner check.
- **DV-03 — Validated:** existing Laravel verifier, deployment config and replay contention verified locally. Gateway issuer parity is tracked in GW-03 and INT-02.
- **DV-04 — Validated:** cleanup, migration preservation and the broader Linux regression passed.

**DV-04 preparation:** the current runtime consumers are the REST client/assistant DTO, assistant context and registration, integration model/repository, config and seeder. Existing tests also use the legacy fields in singleton fixtures and historical DDL rehearsals; distinguish forward-schema fixtures from legacy migration fixtures before removing any use. Keep `gateway_project_id` for response and assertion binding, and keep provider/account/creation metadata for WhatsApp lifecycle.

**Regression evidence:** with DV-04 and the GW-03 finance catalog metadata, Pest passed on Linux against disposable MySQL: Unit 182 passed, 1 skipped (618 assertions); Feature 385 passed, 9 opt-in skips (2,994 assertions). The opt-in replay contention (1 test, 10 assertions) and forward migration preservation (1 test, 19 assertions) also passed separately. `composer validate --no-check-publish` passed. A clean frontend dependency install selected Webpack 5.113 and failed in Laravel Mix. The production build passed in a disposable snapshot with Webpack 5.98.0 and `resolve-url-loader` 5.0.0; tracked dependency files were not changed.
