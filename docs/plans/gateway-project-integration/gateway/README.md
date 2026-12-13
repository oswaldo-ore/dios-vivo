# Gateway subplan — project credentials and provisioning

Parent: [Project integration master plan](../README.md)

## Objective and scope

Implement Gateway's project integration after shared contracts are approved. This subplan owns the Gateway task checklists and write sets.

## Prerequisites and approval gates

- CONTRACT-01–09 approved in [shared contracts](../CONTRACTS.md).
- Use a fresh branch based on current main.
- No production DB or live consumer calls; use disposable PostgreSQL/Redis and synthetic secrets.
- Preserve global administration and unrelated YAML responsibilities.

## Shared cleanup register

Use the [cross-repository removal and modification inventory](../REMOVAL_INVENTORY.md) as the authoritative file-by-file cleanup register. Before any deletion, complete the row's **Verify other flows** search, list affected tests and prove the replacement. Update the register with evidence; do not infer removability from a class or variable name.

## Sections / child index

Tasks below are authoritative in this file. Do not create duplicate checklists.

### GW-01 — Persist project integration credentials

- [ ] **GW-01.1** Add ProjectIntegrationCredential Prisma model/table with Project FK, unique token hash, created/revoked timestamps and approved single-active-token invariant. Do not add a raw-token field, encrypted raw-token copy or secret-file reference.
- [ ] **GW-01.2** Add domain model/repository contract and Prisma adapter; hash incoming high-entropy tokens using the approved cryptographic hash and compare safely.
- [ ] **GW-01.3** Omit a raw-token secret-store adapter: Gateway must not retain a recoverable copy of the project REST token. Keep existing secret stores only for other independent secrets such as MCP credentials/HMAC keys where their own contracts require them.
- [ ] **GW-01.4** Add revoke/rotate persistence semantics and concurrency tests; ensure inactive/archived projects cannot authenticate.

**Allowed write set:** prisma/schema.prisma, new prisma/migrations/*, src/modules/projects/domain/**, new project-credential domain/application/infrastructure files, focused tests and composition bindings.  
**Do not modify:** project REST controllers, YAML synchronization, CLI, global service-token handling, MCP client/actor assertion, Dios Vivo.  
**Dependencies:** CONTRACT-01, CONTRACT-02, CONTRACT-07.  
**Acceptance:** only the token hash is persisted; raw token is displayed once and not retained in a file or secret store; hash lookup is unique; one active token per project; revoked token rejected; project FK/status lookup bounded.  
**Verification:** unit tests for hash/parser/secret store; PostgreSQL integration tests for uniqueness, revocation and concurrent rotation.  
**Complexity / worker:** High; one worker. Not parallel with GW-04 or GW-02 if files overlap.

### GW-02 — Unified project REST authentication and isolation

- [ ] **GW-02.1** Replace environment-backed project-token verification with persistent credential resolution and a trusted Project principal.
- [ ] **GW-02.2** Check credential revocation and Project ACTIVE on every request; fail closed on lookup errors.
- [ ] **GW-02.3** Remove projectParam as authentication input and adapt project-scoped controllers/requests to use authenticated principal.
- [ ] **GW-02.4** Remove redundant project key/id selectors from project REST paths and payloads after inventorying all consumers.
- [ ] **GW-02.5** Preserve global service-token authentication for global routes and prove project/global tokens cannot substitute for one another.
- [ ] **GW-02.6** Add cross-project, inactive-project, revoked-token and concurrent status-change tests.

**Allowed write set:** src/shared/infrastructure/http/api.common.ts, project auth guard/strategy, project-scoped HTTP controllers/requests/resources and focused tests, route contract docs.  
**Do not modify:** Prisma schema/repository implementation owned by GW-01, YAML synchronizer, CLI, MCP assertion issuer, Dios Vivo.  
**Dependencies:** GW-01; CONTRACT-02–04.  
**Acceptance:** every project REST request derives Project only from token; every project repository lookup is scoped; all project routes enumerated; global routes unchanged.  
**Verification:** HTTP contract tests and disposable PostgreSQL integration tests for 401/403/404 and tenant isolation.  
**Complexity / worker:** High; one worker. Must not run concurrently with GW-01 on shared guard/repository files.

### GW-03 — MCP connection and HMAC provisioning

- [ ] **GW-03.1** Reuse McpConnection.endpoint and encryptedCredential for Dios Vivo endpoint and Sanctum PAT; verify AES-GCM key ID and SSRF paths.
- [ ] **GW-03.2** Ensure PAT uses exactly mcp:discover and mcp:call and does not become a user identity.
- [ ] **GW-03.3** Extend HmacMcpActorAssertion with verified externalSubject and UUID jti claims required by Dios Vivo.
- [ ] **GW-03.4** Define per-project HMAC key lookup/provisioning and key versioning independently from PAT and REST token.
- [ ] **GW-03.5** Contract-test audience, project, connection, session, tool, scope, execution key, argument hash, expiry and replay claims.

**Allowed write set:** src/modules/mcp/infrastructure/security/**, MCP assertion ports/types/composition and targeted tests; minimal McpConnection provisioning adapters only where needed.  
**Do not modify:** project REST guard, project credential schema, YAML synchronizer, CLI command implementation, Dios Vivo.  
**Dependencies:** CONTRACT-05–07; may parallelize with DV-02/DV-03 only while write sets remain disjoint.  
**Acceptance:** Gateway assertion is accepted by Dios Vivo verifier contract; key lookup is fail-closed and project-scoped; Sanctum PAT remains the only technical MCP Bearer.  
**Verification:** unit/contract fixtures shared with Dios Vivo; MCP integration test with a fake server and no real PAT.  
**Complexity / worker:** High; one worker.

### GW-04 — Administrative CLI provisioner

- [ ] **GW-04.1** Add CLI command to receive project name/key, MCP endpoint, Sanctum PAT and approved HMAC provisioning input.
- [ ] **GW-04.2** Coordinate Project creation, integration credential creation and McpConnection creation without network I/O inside DB transactions; do not write the raw project REST token to a secret store.
- [ ] **GW-04.3** Make duplicate project and partial-failure behavior deterministic; compensate or resume safely.
- [ ] **GW-04.4** Print generated project REST token exactly once, then discard the raw value; never print PAT/HMAC secrets or retain the raw project token in a file, secret store, logs or recoverable output.
- [ ] **GW-04.5** Emit Dios Vivo setup instructions for GATEWAY_BASE_URL and GATEWAY_PROJECT_TOKEN plus separately approved HMAC/PAT handoff.
- [ ] **GW-04.6** Add command tests for success, validation, duplicate project, one-time token output, DB failure, output failure and safe recovery without raw-token retention.

**Allowed write set:** new CLI command/entrypoint, application provision action, CLI composition, package scripts, focused CLI tests and operations docs.  
**Do not modify:** credential repository internals (GW-01), REST controllers/guard (GW-02), HMAC issuer internals (GW-03), Dios Vivo.  
**Dependencies:** GW-01, GW-02, GW-03, GW-05; sequential integration task.  
**Acceptance:** one command provisions a working Project and McpConnection; no partial active project remains after failure; project token is hash-only in persistence, displayed once and never retained; PAT/HMAC secrets are redacted.  
**Verification:** command tests and disposable PostgreSQL/filesystem integration tests.  
**Complexity / worker:** High; one worker, no parallel writer on CLI composition.

### GW-05 — Remove YAML project lifecycle authority

- [ ] **GW-05.1** Remove project creation and status changes from ConfigurationService.synchronize().
- [ ] **GW-05.2** Preserve YAML prompt/action/agent/global/infra behavior that still has consumers.
- [ ] **GW-05.3** Remove only obsolete project registry/authentication schema fields and env token maps after consumer search.
- [ ] **GW-05.4** Ensure YAML reload cannot create, reactivate, deactivate or archive Project.
- [ ] **GW-05.5** Update tests and docs; record legacy configuration that must remain temporarily.

**Allowed write set:** src/modules/projects/infrastructure/adapters/configuration.service.ts, project configuration schemas/loader, related tests and Gateway configuration docs.  
**Do not modify:** credential persistence, REST guard/controllers, CLI, MCP assertion, Dios Vivo.  
**Dependencies:** CONTRACT-09; GW-01/GW-02 must define database authority before YAML cutover.  
**Acceptance:** YAML reload updates only allowed declarative resources; Project lifecycle remains database/admin-controlled.  
**Verification:** unit/integration tests for missing project, inactive project and YAML reload.  
**Complexity / worker:** Medium; one worker. Can parallelize with DV-04 after contract closure, not with GW-02 if schema/loader files overlap.

## Active section

GW-01 through GW-05 are planned and unchecked. Execute only after contract approval.

## Blockers

- Verify CLI one-time token output and safe recovery behavior when output or database provisioning fails; no raw-token file/secret-store retention is allowed.
- Freeze full route inventory and HMAC key provisioning before implementation.
