# DV00-02 — Gateway integration audit (current main)

**Audit date:** 2026-12-13  
**Baseline:** Dios Vivo main after merged PR #4, commit 8b31a6f3d4f95ce72715c362f6eabe90200496fa; Gateway main after merged PR #1, commit a992533619a8b0a0f5238465d6c97c4af255c6a9.  
**Mode:** Read-only static source/documentation inspection. No runtime tests, migrations, database access or external calls were executed.

> This current-main audit supersedes the earlier branch-based Gateway baseline for project provisioning and REST authentication. Historical findings remain useful only where they do not conflict with the decisions below.

## 1. Executive findings

1. Gateway already has a persistent Project aggregate in PostgreSQL, with ACTIVE, INACTIVE and ARCHIVED states, and relations to channel accounts and MCP connections.
2. Gateway does not yet have persistent project integration credentials. Project REST authentication currently relies on an environment-backed verifier keyed by a project key in the route.
3. Project-scoped REST routes include a project key; the authenticated principal is reconstructed from that route parameter rather than resolved from a credential record.
4. Global service-token authentication is a separate path and must remain separate for global administration.
5. ConfigurationService.synchronize() can create projects and update their status from YAML. This conflicts with PostgreSQL/CLI being the authority for project registration and lifecycle.
6. McpConnection already stores the MCP endpoint and encrypted remote credential. Reuse it for the Dios Vivo MCP URL and Sanctum PAT.
7. Dios Vivo currently sends admin_bearer and project_key from its singleton GatewayIntegration configuration. Both are used by the old project-scoped REST client and must leave that flow.
8. GatewayIntegration is also a Sanctum tokenable principal and the parent key for MCP actor replay records. It cannot be dropped merely because admin_bearer is obsolete.
9. HMAC actor assertion is a third, independent mechanism. Gateway's current issuer does not yet include all claims required by Dios Vivo's verifier: notably externalSubject and jti.

## 2. Gateway — current implementation evidence

### 2.1 Project and persistence

- prisma/schema.prisma: Project has UUID id, unique key, name, ProjectStatus, configuration metadata, and relations channels and mcpConnections.
- src/modules/projects/domain/models/project.model.ts: Project.isActive() checks status === ACTIVE; the aggregate exposes updateMetadata({name?, status?}).
- src/modules/projects/domain/repositories/project.repository.ts: project persistence supports create, findById, findByKey, list and save.
- src/modules/projects/infrastructure/persistence/prisma-project.repository.ts: Prisma implementation exists.
- No ProjectIntegrationCredential model/table was found in the inspected schema. Credential persistence is a genuine addition.

### 2.2 Existing REST authentication

- src/shared/infrastructure/http/api.common.ts: ServiceTokenGuard has two paths. With projectParam, it reads the project key from the URL and calls ProjectServiceTokenVerifier.verify(projectKey, token). Without projectParam, it validates the global SERVICE_TOKEN_<SCOPE> environment variable.
- src/modules/mcp/infrastructure/security/mcp-admin-token-verifier.ts: EnvironmentMcpAdminTokenVerifier reads project token names supplied by configuration and verifies environment values. It is not persistent and is tied to the project-key model.
- Current project MCP controllers use /api/v1/projects/:key/mcp, ServiceTokenGuard and RequireServiceScope('admin', {projectParam:'key'}).
- Current channel-account REST documentation uses /api/v1/projects/{key}/channels/accounts; related messaging routes also receive project identifiers in route/body/query data.
- Global provider-server administration uses global admin authentication and is not project-scoped. It must not be converted to project-token authentication.

### 2.3 Existing MCP connection

- prisma/schema.prisma: McpConnection belongs to Project and contains endpoint, authMode, credentialKeyId and encryptedCredential.
- src/modules/mcp/domain/models/mcp-connection.model.ts validates the relationship between BEARER and the encrypted credential envelope.
- src/modules/mcp/infrastructure/persistence/prisma-mcp-admin.repository.ts persists connection data and project-scoped revisions.
- Reuse McpConnection.endpoint for the Dios Vivo MCP endpoint and encryptedCredential for the Sanctum PAT issued by Dios Vivo. Keep AES-GCM, key ID handling and SSRF validation. Do not store the inbound GATEWAY_PROJECT_TOKEN in this field; it is a different credential with the opposite direction.

### 2.4 YAML currently has project lifecycle authority

- src/modules/projects/infrastructure/adapters/configuration.service.ts: synchronize() looks up projects by YAML key; when absent it creates a Project, and when present it updates metadata including status from config.enabled.
- Remove this authority from project registration and lifecycle. YAML may continue to load prompts, actions, agent defaults and other declarative runtime material.
- A YAML reload must not create a project, reactivate an inactive project or override an archived state.

## 3. Dios Vivo — current implementation evidence

### 3.1 Existing REST client and integration record

- app/Modules/Gateway/Infrastructure/Clients/GatewayRestAssistantClient.php builds /api/v1/projects/{project_key}/channels/accounts and sends GatewayAssistantConfiguration.admin_bearer using withToken().
- app/Modules/Gateway/Application/WhatsApp/DTOs/GatewayAssistantConfiguration.php currently carries project_key, provider, admin_bearer, gateway_project_id and gateway_account_id.
- app/Modules/Gateway/Infrastructure/Clients/GatewayEndpoint.php provides origin validation, host/IP allowlisting, TLS, redirect rejection and cURL destination pinning. Preserve this boundary.
- config/gateway.php declares GATEWAY_PROJECT_KEY and GATEWAY_ADMIN_BEARER under initial_integration, and the three HMAC values under mcp.
- database/seeders/GatewayIntegrationSeeder.php requires GATEWAY_PROJECT_KEY and GATEWAY_ADMIN_BEARER.
- GatewayIntegrationRepository manages the singleton row and assistant registration state (provider, Gateway project/account IDs and creation reservation).

### 3.2 GatewayIntegration cannot be dropped as part of Bearer cleanup

- app/Modules/Gateway/Infrastructure/Models/GatewayIntegration.php implements Laravel Authenticatable and uses Sanctum HasApiTokens. It defines MCP_DISCOVER and MCP_CALL.
- app/Mcp/Presentation/Middleware/RequireGatewayMcpPrincipal.php authenticates the supplied Sanctum PAT and requires the appropriate ability for discovery or tool calls. Its resolved principal is GatewayIntegration.
- app/Mcp/Presentation/Middleware/BindGatewayFinancialActor.php reads the same integration row for the expected Gateway project ID and uses its primary key when claiming replay protection.
- database/migrations/2026_12_13_000001_create_mcp_actor_replays_table.php has a restrictive foreign key from mcp_actor_replays.integration_id to gateway_integrations.
- Retain a non-human GatewayIntegration principal/record unless a separately designed replacement migrates Sanctum token ownership and replay references. The minimal path is to keep the row/model and remove only obsolete REST-auth fields after their consumers have been replaced.

### 3.3 HMAC actor assertion

- BindGatewayFinancialActor reads gateway.mcp.audience, gateway.mcp.connection_id and gateway.mcp.assertion_key; it compares the assertion project claim with GatewayIntegration.gateway_project_id.
- VerifyGatewayActorAssertion requires externalSubject, a UUID jti, project/connection/audience/tool/scope/time claims and the canonical argument hash; it claims jti through GatewayActorReplayRepositoryInterface.
- Gateway's HmacMcpActorAssertion currently issues iss, aud, sub, projectId, connectionId, sessionId, tool, scopes, executionKey, iat, exp and argumentsHash, but the inspected implementation does not include externalSubject or jti.
- The HMAC key is distinct from the MCP PAT and project REST token. Gateway resolves it through the existing per-project `authentication.delegation.assertion_secret_ref` and environment-backed `resolveSecret()`; Dios Vivo reads the same protected key through `GATEWAY_MCP_ASSERTION_KEY` in `config/gateway.php`.
- Dios Vivo reads audience and connection ID through existing `GATEWAY_MCP_AUDIENCE` and `GATEWAY_MCP_CONNECTION_ID` deployment configuration. Audience must exactly match the canonical Gateway MCP endpoint; connection ID must equal Gateway's `McpConnection.id`. No new HMAC table or key store is required by this evidence.

## 4. Approved target contract

### 4.1 Dios Vivo → Gateway REST

- Gateway generates one high-entropy project integration token per Project.
- Gateway stores only the cryptographic hash in PostgreSQL. The raw token is displayed once by the initial CLI and is never written to a file, secret store, secret reference or recoverable form.
- Dios Vivo configures only GATEWAY_BASE_URL and GATEWAY_PROJECT_TOKEN for this REST client.
- One token authorizes all project-scoped REST API functionality. Do not create per-feature tokens or reuse the global administrative token.
- Every project REST request resolves Project from the validated token. Do not trust project key/ID from URL, query, headers or body as authentication authority.
- Require Project ACTIVE and credential not revoked on every request. Scope all repository lookups and writes to the resolved project principal.
- Remove redundant project identifiers from project-scoped routes and payloads where the token already supplies that context. Resource IDs such as channelAccountId remain selectors but must be looked up under the authenticated project.
- Keep global administration on its separate global service-token path.

### 4.2 Gateway → Dios Vivo MCP

- Dios Vivo issues a dedicated non-human Sanctum PAT owned by the existing GatewayIntegration principal, with mcp:discover and mcp:call abilities.
- Gateway stores that PAT in McpConnection.encryptedCredential and its endpoint in McpConnection.endpoint.
- Sanctum authenticates Gateway as the technical MCP caller; it does not identify the WhatsApp user.
- HMAC actor assertion remains independent and is attached to each user tools/call. It must carry verified externalSubject and a unique jti, and bind audience, Project, MCP connection, session, tool, scopes, execution key and canonical argument hash.
- Dios Vivo verifies the assertion, claims jti, resolves the real enabled Laravel user and passes the trusted actor to Application. Gemini and unsigned tool arguments never establish identity.

### 4.3 HMAC configuration

- Keep the HMAC contract. Do not replace it with either Bearer token.
- Keep the existing configuration mechanisms: Gateway `assertion_secret_ref` resolves a protected environment secret; Dios Vivo `GATEWAY_MCP_ASSERTION_KEY` is a protected deployment secret, while audience and connection ID remain ordinary deployment configuration. No additional HMAC persistence structure is justified.
- Do not introduce key IDs, multiple-key overlap, retirement windows or an advanced rotation subsystem. If replacement is required, update the same protected key on both sides as one coordinated configuration change.

## 5. Dios Vivo file inventory

| File / component | Action | Evidence / reason |
|---|---|---|
| GatewayRestAssistantClient.php | Modify | Remove project key path segment; use the single project token from centralized config/client; retain endpoint hardening and error mapping. |
| GatewayAssistantConfiguration.php | Modify | Remove project_key and admin_bearer; retain provider/account data only where still needed. |
| GatewayEndpoint.php | Keep | SSRF, TLS, host/IP pinning and redirect protections remain required. |
| GatewayIntegration.php | Modify / keep | Retain Sanctum tokenable principal and stable integration ID; remove obsolete admin_bearer and only other fields after consumer proof. |
| GatewayIntegrationRepository.php | Modify | Preserve account reservation/selection and identity metadata; remove old admin-bearer/project-key responsibilities. |
| GatewayIntegrationSeeder.php | Modify | Stop requiring GATEWAY_PROJECT_KEY and GATEWAY_ADMIN_BEARER; initialize only the non-human MCP principal/configuration required by setup. |
| config/gateway.php | Modify | Add GATEWAY_BASE_URL and GATEWAY_PROJECT_TOKEN for REST; retain existing GATEWAY_MCP_AUDIENCE, GATEWAY_MCP_CONNECTION_ID and protected GATEWAY_MCP_ASSERTION_KEY configuration. |
| 2026_12_12_000002_create_gateway_integrations_table.php | Keep historical migration | Never edit/delete deployed migration history; later column removal requires a new approved migration. |
| 2026_12_13_000001_create_mcp_actor_replays_table.php | Keep | Replay rows currently reference the integration principal. |
| RequireGatewayMcpPrincipal.php | Keep / verify | Sanctum PAT and ability boundary remains MCP technical authentication. |
| BindGatewayFinancialActor.php | Keep / adapt only if needed | Continue reading the existing Laravel config values; preserve verification/replay/actor resolution. No new persistence source is required. |
| VerifyGatewayActorAssertion.php | Keep / contract-test | It already requires externalSubject and jti; issuer must satisfy this contract. |
| AppServiceProvider.php | Modify only if bindings change | Existing integration/replay/client bindings must remain coherent. |
| Gateway client, storage, principal, actor and replay tests | Modify / extend | Cover one REST token, route context, PAT ownership, HMAC config, revocation and replay. |

## 6. Gateway file inventory

| File / component | Action | Evidence / reason |
|---|---|---|
| prisma/schema.prisma | Modify | Add ProjectIntegrationCredential; retain Project and McpConnection. |
| Project aggregate/repository/Prisma adapter | Modify | Add credential use cases without making Project aware of secret material. |
| ServiceTokenGuard and api.common.ts | Modify | Resolve Project from token hash and attach trusted project context. |
| EnvironmentMcpAdminTokenVerifier and its composition/config | Remove after migration | Replaced by persistent credential lookup; verify no other consumers first. |
| Project-scoped channel/MCP/messaging controllers and requests | Modify | Remove redundant project key/id as authority; use authenticated principal. |
| Global provider-server controllers and global service-token path | Keep | Global administration remains separate. |
| ConfigurationService.synchronize() | Modify | YAML must not create projects or change Project status. |
| YAML loader/schemas | Modify narrowly | Remove only project registry/auth fields that become obsolete; preserve prompts/actions/infrastructure. |
| McpConnection and AES-GCM/SSRF | Keep | Already stores outbound MCP endpoint and Sanctum credential securely. |
| CLI/composition/package scripts | Create / modify | Initial provisioning only: Project, hash-only project token and existing McpConnection endpoint/PAT. No REST token secret reference or recovery command. |
| Unit/contract/integration/E2E tests | Modify / extend | Cover project token, route scoping, global admin separation, YAML behavior, MCP PAT and HMAC claims. |

## 7. Removal candidates and safety gates

Remove only after replacement and consumer search:
- MCP_ADMIN_TOKENS, MCP_PROJECT_ADMIN_TOKEN_*, adminTokenNames and EnvironmentMcpAdminTokenVerifier from project authentication.
- Dios Vivo GATEWAY_ADMIN_BEARER, GATEWAY_PROJECT_KEY, GatewayIntegration.admin_bearer and GatewayAssistantConfiguration.admin_bearer/project_key.
- Project key/id route, query and body fields where they are only used to select the project for REST authentication.
- YAML fields and synchronization code that create/enable/disable Project.

Explicitly retain unless a separate migration proves replacement:
- Global SERVICE_TOKEN_ADMIN, SERVICE_TOKEN_READ and SERVICE_TOKEN_MESSAGING where they protect global/non-project operations.
- GatewayIntegration row/model as Sanctum token owner and replay parent.
- mcp_actor_replays and its foreign key until replay ownership is migrated.
- McpConnection.endpoint, encryptedCredential, AES-GCM, key IDs and SSRF controls.
- HMAC actor assertion and its independent key.
- Historical migrations; use new forward migrations for schema retirement.

## 8. Verification limits and open decisions

Static inspection does not establish deployed schema state, live route behavior or runtime test results. Implementation must verify:

1. Review the complete controller-derived REST inventory in the [Gateway audit](https://github.com/oswaldo-ore/gateway/blob/docs/gateway-dios-vivo-integration-plan/docs/audits/DIOS_VIVO_PROJECT_PROVISIONING.md#3-complete-current-rest-endpoint-inventory), including messaging and read-only endpoints; final target route paths remain subject to owner approval.
2. Verify project credential hash uniqueness, one active credential per Project and immediate revocation behavior during GW-01/GW-02 implementation.
3. Verify CLI initial provisioning fails closed on database or output errors, does not report success early and does not retain the raw token. No recovery/reprint flow is in scope.
4. Verify the same protected HMAC key, canonical audience and Gateway McpConnection ID are configured on both sides; no new table or advanced rotation subsystem is planned.
5. Verify Sanctum tokenable type stability and replay FK behavior before any approved column retirement.
6. Search all consumers of old config, DTO fields, repository fields, seeder values, route parameters and environment variables.

No implementation, test execution, migration or destructive action is authorized by this audit.
