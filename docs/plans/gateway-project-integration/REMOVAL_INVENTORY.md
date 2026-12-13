# Cross-repository removal and modification inventory

**Parent:** [Project integration master plan](README.md)  
**Purpose:** Shared register for adapting or retiring only responsibilities made obsolete by the approved project REST token contract. This is not blanket authorization to delete files or shared infrastructure.

## Required checks before removal

For each candidate:
1. Search repository-wide for direct and indirect consumers, including DI, module registration, jobs, events, CLI, config, tests, deployment files and documentation.
2. Trace whether the component is shared by another active feature.
3. List affected tests and prove the replacement behavior.
4. Preserve shared security controls and unrelated functionality.
5. Record the search/evidence in the owning subplan before removal.

Never edit/delete historical migrations. Any schema retirement requires a separately approved forward migration.

## Status vocabulary

- **Candidate:** removal is plausible but blocked until consumer checks pass.
- **Modify:** retain the component and adapt only the obsolete responsibility.
- **Keep:** another active flow still requires it.
- **Blocked:** do not change until the stated prerequisite is met.

## Gateway (NestJS / PostgreSQL)

| Component | Action | Evidence / reason | Required check / gate | Owner |
|---|---|---|---|---|
| `EnvironmentMcpAdminTokenVerifier` and `mcp-admin-token-verifier.ts` | Candidate — remove only from project REST auth | Current route-key/environment verifier is replaced by PostgreSQL hash lookup | Search all bindings, MCP admin use and tests; keep only if another independent consumer exists | GW-02 |
| `MCP_ADMIN_TOKENS`, `MCP_PROJECT_ADMIN_TOKEN_*`, `adminTokenNames` | Candidate | Per-project environment token map is obsolete | Search config/deployment/docs/tests; preserve global `SERVICE_TOKEN_*` | GW-02 / GW-05 |
| `ServiceTokenGuard`, `api.common.ts` | Modify | Must resolve project principal from token while retaining global branch | Enumerate every guarded route and verify no project operation remains global-only | GW-02 |
| Project/channel/MCP/messaging/conversation/operation/session controllers and Requests | Modify | Current routes and request payloads contain project keys/IDs or global auth | Use source-backed route inventory; verify every resource lookup scoped by principal | GW-02 |
| `ProjectIntegrationCredential` persistence | Create | Current Prisma schema has no project REST credential persistence | Store hash, Project FK and revocation metadata only; no raw token/reference columns | GW-01 |
| CLI initial provisioner | Create | No current initial integration CLI | Create Project, hash-only credential and minimum MCP connection data; one-time output; no recovery commands | GW-04 |
| `ConfigurationService.synchronize()` | Modify | Current synchronizer creates Projects and changes status from YAML | Preserve prompt/action/agent/runtime behavior; YAML cannot alter Project lifecycle | GW-05 |
| Project YAML schema/loader | Modify narrowly | Project lifecycle/auth fields become obsolete | Field-by-field consumer search; preserve still-used declarative configuration | GW-05 |
| Global `SERVICE_TOKEN_*` and global admin routes | Keep | Global administration remains separate | Verify project token is rejected with 403; no fallback | GW-02 |
| `McpConnection.endpoint`, `encryptedCredential`, AES-GCM, key IDs, SSRF | Keep / reuse | Existing outbound MCP connection and PAT storage | Preserve encrypted PAT, endpoint validation and destination pinning | GW-03 / GW-04 |
| `HmacMcpActorAssertion` | Modify | Existing issuer lacks `externalSubject` and `jti` required by Dios Vivo | Reuse existing identity repository, membership check and ID generator; keep v1/60s contract | GW-03 |
| `assertion_secret_ref` and environment secret resolution | Keep / reuse | Existing per-project reference resolves protected environment secret | No new HMAC key store/table; confirm same key is configured on Dios Vivo | GW-03 |
| Gateway docs/examples describing REST token file/reference storage | Candidate — remove contradictory statements | REST token is hash-only | Search all current docs; keep unrelated MCP/HMAC secret handling | GW-05 / docs |

## Dios Vivo (Laravel)

| Component | Action | Evidence / reason | Required check / gate | Owner |
|---|---|---|---|---|
| `GatewayRestAssistantClient.php` | Modify | Currently uses project-key route and `admin_bearer` | All project REST methods use one centralized `GATEWAY_PROJECT_TOKEN`; preserve GatewayEndpoint hardening | DV-01 |
| `GatewayAssistantConfiguration.php` | Modify narrowly | Carries project_key/admin_bearer plus account registration data | Remove only REST-auth fields after all consumers are traced; retain account/provider state if still used | DV-01 / DV-04 |
| `GatewayIntegration.admin_bearer` and REST `project_key` responsibilities | Candidate — remove | Obsolete old REST auth | Search model, repository, seeder, panel, tests and serializers | DV-04 |
| `GatewayIntegration` model/table | Keep | Sanctum HasApiTokens principal and replay parent | Preserve PAT tokenable type, ID and replay FK | DV-02 / DV-04 |
| `GatewayIntegrationRepository` | Modify narrowly | May combine old REST fields with assistant registration state | Retain all still-used provider/account creation and identity metadata | DV-04 |
| `GatewayIntegrationSeeder` | Modify narrowly | Currently requires old project key/admin bearer | Keep non-human technical principal setup; remove only obsolete REST configuration | DV-04 |
| `GATEWAY_PROJECT_KEY`, `GATEWAY_ADMIN_BEARER` | Candidate — remove | Old REST auth configuration is superseded | Search code/config/CI/deployment/tests/docs before removal | DV-01 / DV-04 |
| `GATEWAY_BASE_URL`, `GATEWAY_PROJECT_TOKEN` | Keep / add | New centralized REST client configuration | Project token must not be duplicated per feature or used as MCP PAT | DV-01 |
| `GATEWAY_MCP_ASSERTION_KEY`, `GATEWAY_MCP_AUDIENCE`, `GATEWAY_MCP_CONNECTION_ID` | Keep | Existing HMAC verifier reads these through `config/gateway.php` | Values must match Gateway's protected key, canonical endpoint and McpConnection ID; no new table | DV-03 |
| `BindGatewayFinancialActor.php`, `VerifyGatewayActorAssertion.php`, replay repository/table | Keep | Existing HMAC verification, actor resolution and replay protection | Keep Sanctum technical identity separate from the WhatsApp user | DV-03 |
| `GatewayEndpoint.php` | Keep | Origin/host/IP/TLS/redirect protections | No weakening or bypass | DV-01 |
| Historical migrations | Keep | Migration history is immutable | New forward migration only if separately approved | DV-04 |

## Explicitly prohibited additions in this plan

- No raw or encrypted `GATEWAY_PROJECT_TOKEN` storage, secret file, secret reference, token-recovery adapter or token reprint flow.
- No new HMAC persistence table/model/repository; existing Gateway secret-reference/environment and Dios Vivo config/environment mechanisms are reused.
- No independent identity system, Sanctum redesign, HMAC protocol redesign, key versioning, multiple-key overlap or retirement subsystem.
- No CLI recovery/resume/reprint commands.
- No new cross-repository E2E framework or acceptance phase.

## Completion checklist

- [ ] All candidate consumers and other flows have been searched.
- [ ] Project token is hash-only; no token recovery/file/reference path remains in current target docs or implementation.
- [ ] HMAC uses existing secure configuration; no new table or key subsystem is proposed.
- [ ] CLI is initial-only and has no recovery commands.
- [ ] Global service-token routes and secure MCP credential storage are retained.
- [ ] Full REST endpoint inventory is source-backed and cross-linked.
- [ ] Historical migrations remain unchanged.
- [ ] Owning subplan records implementation evidence before any deletion.
