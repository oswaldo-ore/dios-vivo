# Gateway subplan — project REST credentials, isolation and provisioning

Parent: [Project integration master plan](../README.md)
Shared decisions: [CONTRACTS-01–09](../CONTRACTS.md)
Source evidence: [Gateway audit and endpoint inventory](https://github.com/oswaldo-ore/gateway/blob/docs/gateway-dios-vivo-integration-plan/docs/audits/DIOS_VIVO_PROJECT_PROVISIONING.md)

## Scope

Gateway implements project token authentication, tenant isolation, initial CLI provisioning, YAML lifecycle boundary and HMAC claim compatibility. This subplan does not authorize implementation by itself.

## Shared cleanup register

Use [REMOVAL_INVENTORY.md](../REMOVAL_INVENTORY.md). A component is not removable until its consumers and other flows are checked. Keep global service-token handling, MCP credential encryption/SSRF controls and HMAC secret resolution.

## GW-01 — Persist project REST credential hash

- [x] **GW-01.1** Add project credential persistence containing Project relation, unique cryptographic token hash and revocation metadata only.
- [x] **GW-01.2** Reuse existing Project repository/aggregate boundaries; do not store raw token, encrypted token copy, secret file or secret reference.
- [x] **GW-01.3** Enforce one active project token per Project. Token verification hashes the presented Bearer and resolves the credential.
- [x] **GW-01.4** Ensure revocation is effective on the next request and credential lookup fails closed.

**Allowed write set:** Prisma schema/migration (only after separate implementation approval), project credential domain/application/infrastructure and focused tests.
**Do not modify:** REST controllers/guard, YAML synchronizer, CLI, global service token path, MCP HMAC issuer, Dios Vivo.
**Dependencies:** CONTRACT-01, CONTRACT-02, CONTRACT-07.
**Acceptance:** PostgreSQL stores only token hash; no recoverable token storage exists; uniqueness and revocation behavior are tested.

**Verified:** worker-medium added the Prisma model and `0011_project_integration_credential`, the Projects credential repository and SHA-256 helper, and targeted unit/PostgreSQL tests. The orchestrator reviewed the additive migration, digest check, global hash uniqueness, partial active-token uniqueness and fresh lookup after revoke. Prisma validation/generation, build, focused lint, unit/ARC-01 (6 tests), PostgreSQL Testcontainer (8 tests) and whitespace checks passed. The compiled adapter was also loaded directly in Node after aligning its `Project` import with the existing `@gateway/core` pattern. No files deleted. GW-02 consumes the lookup; GW-04 consumes the transaction-compatible persistence port.

## GW-02 — Unified project REST authentication and isolation

- [x] **GW-02.1** Replace route-key/environment-map project authentication with credential hash resolution and a trusted Project principal.
- [x] **GW-02.2** Check credential revocation and Project ACTIVE on every project REST request.
- [x] **GW-02.3** Adapt every project-scoped endpoint in the source-backed Gateway audit; do not leave message, conversation, operation or session routes on global tokens when they operate on a Project.
- [x] **GW-02.4** Remove project key/ID as tenant authority from route/query/body only after target route shapes and request DTOs are approved.
- [x] **GW-02.5** Scope every account/message/conversation/operation/session/MCP lookup and mutation by the authenticated Project ID.
- [x] **GW-02.6** Preserve global service-token authentication and reject project tokens on global-only routes with 403.

**Allowed write set:** service-token guard/principal and binding, project-scoped HTTP controllers/requests/resources, the global project controller/binding for retirement of `POST /api/v1/projects`, and the message Action, port and repository needed for project-scoped reads; focused tests and route contract docs.
**Do not modify:** credential persistence internals owned by GW-01, YAML synchronizer, CLI, global provider-server authorization semantics, Dios Vivo.
**Dependencies:** GW-01; CONTRACT-02–04 and CONTRACT-08.
**Acceptance:** every project operation derives Project only from token; cross-project resources are 404; inactive Project 403; global route remains global-only.

**Verified:** worker-medium changed the guard/binding, affected HTTP controllers/requests, scoped message port and repository, send-idempotency cache and confirmation Action; updated fixtures and docs. Targeted unit/contract tests passed (10), including missing/inactive/revoked token and missing session handling. The orchestrator's isolated regression passed PostgreSQL and message delivery, including the same idempotency key in two projects and foreign message 404. The keyless MCP auth/list and global 403 checks also passed; two unrelated worker-recovery scenarios in that snapshot required a compiled worker and are covered by the final combined run. No E2E was run.

## GW-03 — MCP connection and HMAC assertion compatibility

- [x] **GW-03.1** Reuse `McpConnection.endpoint` and `encryptedCredential` for the Dios Vivo MCP endpoint and Sanctum PAT. Keep AES-GCM, key ID and SSRF controls.
- [x] **GW-03.2** Keep the non-human Sanctum PAT limited to `mcp:discover` and `mcp:call`; it is not a human actor.
- [x] **GW-03.3** Extend the existing HMAC issuer to include verified `externalSubject` and a unique UUID `jti` required by the existing Dios Vivo verifier.
- [x] **GW-03.4** Resolve `externalSubject` by reusing the existing identity repository and project membership check; use the existing ID generator for `jti`.
- [x] **GW-03.5** Keep the current `v1` envelope and 60-second expiry. Do not introduce key versioning, overlap windows or an advanced rotation subsystem.
- [x] **GW-03.6** Reuse the current project `assertion_secret_ref` and environment-backed `resolveSecret()`. Do not add a table, model, key store or secret adapter.
- [x] **GW-03.7** Ensure Gateway's audience is the canonical configured MCP endpoint and connection ID is the persisted `McpConnection.id`; Dios Vivo deployment config must contain the same values.
- [x] **GW-03.8** Preserve the opt-in marker through catalog discovery and Redis; bind the operation ID into the approved arguments before confirmation and verify that exact key at dispatch. Keep unmarked tool fingerprints stable.

**Allowed write set:** HMAC issuer/port input and composition, identity lookup integration, focused tests, the opt-in tool metadata in both existing catalogs and the minimal input binding needed to guarantee `executionKey === arguments.idempotency_key` before dispatch. The owner explicitly authorized `src/modules/mcp/infrastructure/cache/redis-mcp-catalog-cache.ts` solely to validate and round-trip the optional `true` marker. Preserve the existing draft, confirmation and operation flow.
**Do not modify:** project REST guard/credential schema, YAML lifecycle synchronizer or CLI. The owner's subsequent metadata approval permits the two existing Dios Vivo finance tool descriptors and their focused catalog fixtures only; record that cross-repository change in GW-03/INT-02, without reopening DV-04 or changing Finance Actions.
**Dependencies:** CONTRACT-05/06/07.
**Acceptance:** signed assertion satisfies the existing verifier claims; PAT remains separate; missing/invalid key fails closed.

**Verified:** worker-low updated `HmacMcpActorAssertion`, `GatewayContainer` and focused issuer/client tests. One configuration snapshot supplies the key and issuer; the issuer is trusted only for configured external signed callbacks. Membership and external identity lookups fail closed. The orchestrator reviewed the code and reran MCP administration integration (10 passed, 6 real-service opt-in skips) after the last composition edit. Build, targeted issuer/client (29 tests), architecture (3 tests) and composition lint passed. No files deleted.

**Contract evidence:** an offline check with synthetic credentials passed compiled Gateway assertions to the Dios Vivo verifier. A read and a write with matching `executionKey`/`idempotency_key` were accepted with distinct replay IDs; a write with a different key was rejected. The dispatcher uses the connection's canonical endpoint and scoped persisted ID; GW-04 verified the CLI handoff of both values.

**VERIFIED — worker-low catalog/Redis, worker-medium confirmation, orchestrator acceptance.** GW-03 changed the MCP definition DTOs, streamable HTTP catalog reader, catalog cache, MCP admin and execution services, conversation port/workflow/adapter, and focused specs. Real disposable Redis round-tripped both kinds of descriptors with TTL intact and rejected an invalid cached marker. The MCP protocol spec rejected incompatible marked descriptors and verified the previous unmarked digest. The real workflow with synthetic persistence and network fixtures replaced the proposed key before draft validation, matched the exact stored fingerprint, waited for confirmation and dispatched the approved arguments with the same signed execution key and argument hash. The corrected build passed MCP administration integration (10 passed, including both compiled-worker recovery scenarios; 6 live opt-in skips). No files were deleted for GW-03 or E2E executed.

## GW-04 — Initial project provisioning CLI

- [x] **GW-04.1** Add one administrative CLI command for initial Project provisioning only.
- [x] **GW-04.2** Validate project name/key and required Dios Vivo MCP endpoint/PAT input.
- [x] **GW-04.3** Create Project, project credential hash and the minimum MCP connection data using existing repositories and one database transaction where possible.
- [x] **GW-04.4** Generate raw `GATEWAY_PROJECT_TOKEN` in memory, persist only its hash, display it once and discard it.
- [x] **GW-04.5** Do not write the raw token to a file, secret store, environment file, logs or recoverable output. Do not add a secret-store adapter for this token.
- [x] **GW-04.6** Reject duplicate Project keys. On any failure exit nonzero and never report success. If output fails after credential persistence, revoke the newly created credential; do not add recovery/reprint/resume commands.
- [x] **GW-04.7** Do not create commands to retrieve an existing token, recover prior provisioning or reprint a token.

**Allowed write set:** CLI entrypoint, initial-provision action/composition, package script, focused CLI tests and documentation. The owner clarified that provisioning must only validate and register the destination; MCP communication belongs to the existing post-provisioning operations. No new Core export is needed.
**Do not modify:** credential repository internals owned by GW-01, REST controllers/guard owned by GW-02, HMAC issuer internals owned by GW-03, Dios Vivo.
**Dependencies:** GW-01, GW-02, GW-03 and GW-05.
**Acceptance:** initial provisioning creates all required records; hash-only token persistence; one-time output; safe failure; no recovery command.

**VERIFIED — worker-medium implementation; orchestrator acceptance.** Gateway changed `package.json`, the CLI and composition under `src/shared/infrastructure`, the Prisma Project and MCP admin repositories, the focused unit/integration specs, and the provisioning and setup guides. No files deleted. Gateway build and focused TypeScript passed; 13 unit and 2 PostgreSQL integration tests passed. The compiled CLI exited zero in an internal Docker network with disposable PostgreSQL and no MCP server: one token output, active Project and hash-only credential, encrypted PAT, and a disabled, untested DRAFT connection without a catalog or probe timestamp. Wrong path, duplicate key, and non-TTY stdout failed without printing credentials. The credential remains revoked and the Project inactive on output failure. No GW-04 blocker; the repository-wide test TypeScript check reported errors in unrelated infrastructure barrels and E2E fixtures.

## GW-05 — Remove YAML Project lifecycle authority

- [x] **GW-05.1** Remove Project creation and status changes from `ConfigurationService.synchronize()`.
- [x] **GW-05.2** Preserve supported YAML prompts, actions, agent defaults, conversation/runtime and infrastructure behavior.
- [x] **GW-05.3** Remove only obsolete project registry/authentication fields and environment token maps after consumer search.
- [x] **GW-05.4** Ensure YAML reload cannot create, activate, deactivate or archive Project.

**Allowed write set:** ConfigurationService, project YAML schema/loader, focused tests and configuration docs.
**Do not modify:** credential persistence, REST guard/controllers, CLI, HMAC issuer, Dios Vivo.
**Dependencies:** CONTRACT-09; coordinate with GW-02 if shared config files are involved.
**Acceptance:** Project lifecycle is database/admin-owned; remaining declarative YAML behavior remains intact.

**Verified:** worker-medium changed the configuration schema, loader and validator, the Projects synchronizer and repository, and local fixtures and operator docs. Removed the unused YAML Project `name` and `enabled` declarations; the stable deployment key still joins settings to an existing Project. The orchestrator checked that reload cannot insert a Project or overwrite its name/status, and that the agent's effective enablement follows the database Project state. Build, focused unit/configuration/ARC-01 (16 tests), synthetic config validation and lint passed (0 errors, 5 metric warnings). GW-02 removed the obsolete environment map, verifier and its test after checking their consumer bindings. Historical references remain in the archived runbook and audit.

## Execution order

GW-01 → GW-02; GW-03 may proceed independently after contract review; GW-05 after lifecycle boundary is agreed; GW-04 is last because it composes the final credential, MCP and project lifecycle behavior.

## Active section

- **GW-01 — Validated:** credential persistence and additive migration verified against disposable PostgreSQL.
- **GW-02 — Validated:** scoped REST cutover, global route retirement and the project cache boundary are verified. The combined Gateway regression is tracked below.
- **GW-03 — VERIFIED:** issuer and verifier agree locally, the Redis catalog preserves the validated marker without changing generic fingerprints, and the exact approved arguments and signed operation key match at dispatch.
- **GW-04 — Verified:** compiled CLI provisioned successfully without an MCP server. Provisioning reuses the destination policy's canonical URL; `McpEndpoint` stays internal to Core. The MCP test and activation remain separate operations.
- **GW-05 — Validated:** YAML lifecycle boundary verified; GW-02 replaced the last runtime consumers of the per-project environment map and removed its verifier and test.

**Regression evidence:** Gateway unit, contract and architecture suites passed (156 tests before the REST cutover). The isolated REST cutover snapshot with its own installed dependencies passed Prisma generation, build, and all three PostgreSQL/Redis integration suites (19 passed, 6 real-service opt-in skips), including the two recovery/concurrency scenarios using its compiled worker. That snapshot excludes the partial MCP argument binding and the new CLI; rerun the affected regressions on the combined code. Earlier synthetic YAML validation and lint passed; lint reported 56 metric warnings and no errors.

**Recovery rerun:** both selected scenarios passed again using the compiled worker from the isolated REST snapshot: a committed notebook write reconciled after restart and a competing worker was rejected while the original write remained in flight. The worker artifact SHA-256 was `ec82a79f5016836d2c2b4c1ff424ff216712d84419ddc84871f245902934e88a`. Unlike the earlier unbuilt snapshot, the worker started successfully and the existing no-duplicate assertions ran. Final combined-code verification remains open.

**Global lint follow-up:** removed the six owner-authorized unused imports in the conversation, operation, session, MCP project-configuration, MCP tool and message controllers. `npm run lint` passed with zero errors and 56 metric warnings, the same count as the clean HEAD baseline.

**Test typecheck baseline:** a fresh Gateway HEAD archive with its own `npm ci`, Prisma generation and build reproduced nine `TS2307` errors in `packages/infrastructure/src/{persistence,providers,runtime}/index.ts`. The two integration-introduced fixture errors in `test/e2e/gateway-mvp.e2e-spec.ts` were corrected with the owner's approval; only the nine baseline errors remain. E2E was not run.

**Combined regression:** 174 unit, contract and architecture tests passed across 34 suites. Prisma validation/generation, build and synthetic YAML validation passed. Isolated integration passed 21 tests with 6 live opt-in skips. After the generic-fingerprint correction, rebuilt MCP administration integration passed again, including both compiled-worker recovery scenarios.
