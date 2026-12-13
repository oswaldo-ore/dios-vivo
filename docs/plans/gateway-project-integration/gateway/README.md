# Gateway subplan — project REST credentials, isolation and provisioning

Parent: [Project integration master plan](../README.md)  
Shared decisions: [CONTRACTS-01–09](../CONTRACTS.md)  
Source evidence: [Gateway audit and endpoint inventory](https://github.com/oswaldo-ore/gateway/blob/docs/gateway-dios-vivo-integration-plan/docs/audits/DIOS_VIVO_PROJECT_PROVISIONING.md)

## Scope

Gateway implements project token authentication, tenant isolation, initial CLI provisioning, YAML lifecycle boundary and HMAC claim compatibility. This subplan does not authorize implementation by itself.

## Shared cleanup register

Use [REMOVAL_INVENTORY.md](../REMOVAL_INVENTORY.md). A component is not removable until its consumers and other flows are checked. Keep global service-token handling, MCP credential encryption/SSRF controls and HMAC secret resolution.

## GW-01 — Persist project REST credential hash

- [ ] **GW-01.1** Add project credential persistence containing Project relation, unique cryptographic token hash and revocation metadata only.
- [ ] **GW-01.2** Reuse existing Project repository/aggregate boundaries; do not store raw token, encrypted token copy, secret file or secret reference.
- [ ] **GW-01.3** Enforce one active project token per Project. Token verification hashes the presented Bearer and resolves the credential.
- [ ] **GW-01.4** Ensure revocation is effective on the next request and credential lookup fails closed.

**Allowed write set:** Prisma schema/migration (only after separate implementation approval), project credential domain/application/infrastructure and focused tests.  
**Do not modify:** REST controllers/guard, YAML synchronizer, CLI, global service token path, MCP HMAC issuer, Dios Vivo.  
**Dependencies:** CONTRACT-01, CONTRACT-02, CONTRACT-07.  
**Acceptance:** PostgreSQL stores only token hash; no recoverable token storage exists; uniqueness and revocation behavior are tested.

## GW-02 — Unified project REST authentication and isolation

- [ ] **GW-02.1** Replace route-key/environment-map project authentication with credential hash resolution and a trusted Project principal.
- [ ] **GW-02.2** Check credential revocation and Project ACTIVE on every project REST request.
- [ ] **GW-02.3** Adapt every project-scoped endpoint in the source-backed Gateway audit; do not leave message, conversation, operation or session routes on global tokens when they operate on a Project.
- [ ] **GW-02.4** Remove project key/ID as tenant authority from route/query/body only after target route shapes and request DTOs are approved.
- [ ] **GW-02.5** Scope every account/message/conversation/operation/session/MCP lookup and mutation by the authenticated Project ID.
- [ ] **GW-02.6** Preserve global service-token authentication and reject project tokens on global-only routes with 403.

**Allowed write set:** service-token guard/principal, project-scoped HTTP controllers/requests/resources, focused tests and route contract docs.  
**Do not modify:** credential persistence internals owned by GW-01, YAML synchronizer, CLI, global provider-server authorization semantics, Dios Vivo.  
**Dependencies:** GW-01; CONTRACT-02–04 and CONTRACT-08.  
**Acceptance:** every project operation derives Project only from token; cross-project resources are 404; inactive Project 403; global route remains global-only.

## GW-03 — MCP connection and HMAC assertion compatibility

- [ ] **GW-03.1** Reuse `McpConnection.endpoint` and `encryptedCredential` for the Dios Vivo MCP endpoint and Sanctum PAT. Keep AES-GCM, key ID and SSRF controls.
- [ ] **GW-03.2** Keep the non-human Sanctum PAT limited to `mcp:discover` and `mcp:call`; it is not a human actor.
- [ ] **GW-03.3** Extend the existing HMAC issuer to include verified `externalSubject` and a unique UUID `jti` required by the existing Dios Vivo verifier.
- [ ] **GW-03.4** Resolve `externalSubject` by reusing the existing identity repository and project membership check; use the existing ID generator for `jti`.
- [ ] **GW-03.5** Keep the current `v1` envelope and 60-second expiry. Do not introduce key versioning, overlap windows or an advanced rotation subsystem.
- [ ] **GW-03.6** Reuse the current project `assertion_secret_ref` and environment-backed `resolveSecret()`. Do not add a table, model, key store or secret adapter.
- [ ] **GW-03.7** Ensure Gateway's audience is the canonical configured MCP endpoint and connection ID is the persisted `McpConnection.id`; Dios Vivo deployment config must contain the same values.

**Allowed write set:** HMAC issuer/port input and composition, identity lookup integration and focused tests.  
**Do not modify:** project REST guard/credential schema, YAML lifecycle synchronizer, CLI, Dios Vivo.  
**Dependencies:** CONTRACT-05/06/07.  
**Acceptance:** signed assertion satisfies the existing verifier claims; PAT remains separate; missing/invalid key fails closed.

## GW-04 — Initial project provisioning CLI

- [ ] **GW-04.1** Add one administrative CLI command for initial Project provisioning only.
- [ ] **GW-04.2** Validate project name/key and required Dios Vivo MCP endpoint/PAT input.
- [ ] **GW-04.3** Create Project, project credential hash and the minimum MCP connection data using existing repositories and one database transaction where possible.
- [ ] **GW-04.4** Generate raw `GATEWAY_PROJECT_TOKEN` in memory, persist only its hash, display it once and discard it.
- [ ] **GW-04.5** Do not write the raw token to a file, secret store, environment file, logs or recoverable output. Do not add a secret-store adapter for this token.
- [ ] **GW-04.6** Reject duplicate Project keys. On any failure exit nonzero and never report success. If output fails after credential persistence, revoke the newly created credential; do not add recovery/reprint/resume commands.
- [ ] **GW-04.7** Do not create commands to retrieve an existing token, recover prior provisioning or reprint a token.

**Allowed write set:** CLI entrypoint, initial-provision action/composition, package script, focused CLI tests and documentation.  
**Do not modify:** credential repository internals owned by GW-01, REST controllers/guard owned by GW-02, HMAC issuer internals owned by GW-03, Dios Vivo.  
**Dependencies:** GW-01, GW-02, GW-03 and GW-05.  
**Acceptance:** initial provisioning creates all required records; hash-only token persistence; one-time output; safe failure; no recovery command.

## GW-05 — Remove YAML Project lifecycle authority

- [ ] **GW-05.1** Remove Project creation and status changes from `ConfigurationService.synchronize()`.
- [ ] **GW-05.2** Preserve supported YAML prompts, actions, agent defaults, conversation/runtime and infrastructure behavior.
- [ ] **GW-05.3** Remove only obsolete project registry/authentication fields and environment token maps after consumer search.
- [ ] **GW-05.4** Ensure YAML reload cannot create, activate, deactivate or archive Project.

**Allowed write set:** ConfigurationService, project YAML schema/loader, focused tests and configuration docs.  
**Do not modify:** credential persistence, REST guard/controllers, CLI, HMAC issuer, Dios Vivo.  
**Dependencies:** CONTRACT-09; coordinate with GW-02 if shared config files are involved.  
**Acceptance:** Project lifecycle is database/admin-owned; remaining declarative YAML behavior remains intact.

## Execution order

GW-01 → GW-02; GW-03 may proceed independently after contract review; GW-05 after lifecycle boundary is agreed; GW-04 is last because it composes the final credential, MCP and project lifecycle behavior.

## Active section

GW-01–GW-05 are planned and unchecked. No implementation is part of this documentation update.
