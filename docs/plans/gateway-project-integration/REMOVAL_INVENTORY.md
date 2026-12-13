# Cross-repository removal and modification inventory

**Parent:** [Project integration master plan](README.md)  
**Purpose:** Single working register of files/components that may become obsolete, need adaptation, or must be retained. This inventory is shared by Gateway and Dios Vivo; the owning subplan remains responsible for implementing each approved change.

## How to use this inventory

This is a **candidate inventory, not authorization to delete**. A name or apparent relationship to the old authentication flow is not sufficient evidence for removal.

For every row marked **Verify other flows**, the implementer must:
1. Search the complete repository for direct and indirect consumers (code, dependency injection, module registration, CLI, jobs, events, tests, config and documentation).
2. Trace the dependencies of the candidate and determine whether they are shared with another feature or integration.
3. Identify all affected tests and whether they assert behavior that remains required.
4. Confirm the replacement is implemented and verified before removal.
5. Record the evidence (consumer search, affected tests, replacement and verification result) in the owning task/PR.
6. If another flow still uses the component, retain it and narrow the change to the obsolete responsibility only.

**Do not** remove shared infrastructure, global administration, historical migrations, or unrelated YAML configuration. Schema retirement must use forward migrations; never rewrite deployed migration history.

## Status vocabulary

- **Candidate — verify:** plausible obsolete responsibility; consumer/dependency review not yet complete.
- **Modify — verify:** retain the component but adapt only the project-authentication responsibility.
- **Keep:** required by a separate active flow; no removal in this plan.
- **Create:** new component required by the target architecture.
- **Blocked:** do not change until the stated prerequisite is satisfied.

## Gateway (NestJS / PostgreSQL)

| File / component (path or current identifier) | Proposed action | Why it may change | Verify other flows before action | Required evidence / gate | Owning task |
|---|---|---|---|---|---|
| `EnvironmentMcpAdminTokenVerifier` and `src/modules/mcp/infrastructure/security/mcp-admin-token-verifier.ts` | Candidate — verify, then remove from project REST auth | Environment token map is replaced by persistent project credentials | **YES** — search all DI bindings, MCP admin flows, tests and any non-REST consumer | No remaining consumer; replacement project-token verifier passes tests | GW-02 / GW-05 |
| `MCP_ADMIN_TOKENS`, `MCP_PROJECT_ADMIN_TOKEN_*`, `adminTokenNames` | Candidate — verify, then remove | Per-project environment credentials are obsolete | **YES** — search config parsing, deployment docs/scripts and test fixtures | All project REST callers use DB-backed token; global service tokens remain separate | GW-02 / GW-05 |
| `ServiceTokenGuard`, `src/shared/infrastructure/http/api.common.ts` | Modify — verify | Must resolve project from Bearer token while retaining global service-token path | **YES** — enumerate every guarded controller and every scope; distinguish project and global endpoints | Project routes use authenticated principal; global routes still work only with global credentials | GW-02 |
| Project-scoped controllers, route decorators, Requests/DTOs and route definitions | Modify — verify | Remove project key/id as tenant selector where token supplies Project | **YES** — inventory every channel, MCP, messaging, conversation and read/write endpoint | Full route matrix, scoped repository lookups, updated contract tests | GW-02 |
| `ConfigurationService.synchronize()`, `src/modules/projects/infrastructure/adapters/configuration.service.ts` | Modify — verify | YAML must no longer create Project or change Project status | **YES** — trace all synchronized configuration and consumers of project YAML | YAML still loads prompts/actions/agents/infrastructure; reload cannot alter Project lifecycle | GW-05 |
| Project YAML schemas, loader and project registry/auth fields | Candidate — verify, remove only obsolete fields | Project registration/status moves to PostgreSQL and CLI | **YES** — check prompts, agents, actions, provider config, examples, tests and deployment | Field-by-field consumer matrix; preserve all still-used YAML | GW-05 |
| Project aggregate, repository contract and Prisma adapter | Modify / extend | Add persistent project credential association and lookup | **YES** — check all Project creation/update/list/status use cases | Credential lifecycle tests; existing Project consumers unaffected | GW-01 |
| `prisma/schema.prisma` and new credential migration | Create / modify | Persist only credential hash, Project relation and revocation metadata; no raw-token secret reference | **YES** — check relation names, uniqueness, existing migrations and seed/test factories | Schema validation, forward migration and concurrency tests on disposable DB; prove no raw-token field/reference is introduced | GW-01 |
| CLI entrypoint, provisioning Action and composition | Create | Replace YAML/manual env registration with explicit administrative provisioning | **YES** — check existing CLI conventions, startup/module composition and scripts | Idempotency, duplicate handling, secret/DB compensation and one-time token display tests | GW-04 |
| Global `SERVICE_TOKEN_*` configuration and global admin guards | Keep | Global administration is separate from project integration authentication | **YES** — verify each global route remains on this path | Project token cannot access global endpoints; global credential cannot impersonate Project | GW-02 |
| `McpConnection`, `endpoint`, `encryptedCredential`, AES-GCM, key IDs and SSRF controls | Keep / reuse | Stores Dios Vivo MCP endpoint and Sanctum PAT securely | **YES** — verify MCP client, secret decryption, SSRF pinning and key rotation consumers | MCP discovery/call tests continue passing | GW-03 / GW-04 |
| `HmacMcpActorAssertion` and assertion key handling | Modify — verify | Add required `externalSubject` and `jti`; retain independent user-identity proof | **YES** — inspect all issuer call sites, claim types, tests, key loading and replay behavior | Signed payload accepted by Dios Vivo verifier; replay and key-version tests pass | GW-03 |
| Project/authentication-specific YAML documentation and examples | Modify / candidate removal | Replace old registration and project-token instructions | **YES** — search all links, onboarding and operational docs | Index and links updated; unrelated YAML docs preserved | GW-05 |

## Dios Vivo (Laravel)

| File / component (path or current identifier) | Proposed action | Why it may change | Verify other flows before action | Required evidence / gate | Owning task |
|---|---|---|---|---|---|
| `GatewayRestAssistantClient.php` | Modify — verify | Use one project Bearer token and keyless Gateway REST routes | **YES** — search every caller, method and test; ensure it is the only relevant HTTP client | All project REST operations use same token; endpoint hardening and error mapping retained | DV-01 |
| `GatewayAssistantConfiguration.php` | Modify — verify | Remove redundant project key/admin bearer fields | **YES** — check all construction, serialization, validation and seeding consumers | No remaining required consumer of removed fields | DV-01 / DV-04 |
| `GatewayIntegration.php` | Modify / keep | Remove only obsolete REST credential fields; retain Sanctum tokenable principal | **YES — mandatory** — inspect polymorphic Sanctum tokens, replay FK, relationships and all model consumers | PAT issuance/validation and replay ownership tests pass before column retirement | DV-02 / DV-04 |
| `GatewayIntegrationRepository.php` | Modify — verify | Remove old REST auth duties while preserving still-needed integration metadata | **YES** — search all repository methods and callers, including account/channel setup | No orphaned consumers; MCP technical identity and required channel metadata remain | DV-04 |
| `GatewayIntegrationSeeder.php` | Modify — verify | Stop requiring project key/admin bearer; seed only remaining required technical principal/config | **YES** — inspect all environments, tests, setup commands and idempotency | Fresh setup and existing installation behavior verified | DV-04 |
| `config/gateway.php`, `.env.example`, environment variables | Modify / candidate removal | Add `GATEWAY_BASE_URL` and `GATEWAY_PROJECT_TOKEN`; migrate HMAC settings only after persistence exists | **YES — mandatory** — search config reads, deployment templates, CI, scripts and tests | No stale variable references; HMAC values removed only after DV-03 secure replacement works | DV-01 / DV-03 / DV-04 |
| `GATEWAY_PROJECT_KEY`, `GATEWAY_ADMIN_BEARER`, `admin_bearer`, `project_key` | Candidate — verify, then remove obsolete REST usage | Project is derived by Gateway from validated token | **YES** — inspect all API paths, DTOs, seeders, models, tests and any non-REST meaning | No remaining consumer; no caller-selected project authority | DV-01 / DV-04 |
| `GATEWAY_MCP_AUDIENCE`, `GATEWAY_MCP_CONNECTION_ID`, `GATEWAY_MCP_ASSERTION_KEY` | Blocked — retain until replacement verified | HMAC identity still needs audience, connection binding and signing key | **YES — mandatory** — inspect verifier, middleware, key lifecycle and all deployments | Persistent secure config and rotation tested; only then remove env source | DV-03 / DV-04 |
| `BindGatewayFinancialActor.php`, `VerifyGatewayActorAssertion.php`, replay model/table | Keep / modify only for HMAC configuration contract | Validates WhatsApp actor and prevents replay; distinct from REST project auth | **YES** — inspect every MCP entry point and replay consumer | Sanctum PAT remains technical identity; HMAC actor resolution/replay tests pass | DV-03 |
| `GatewayIntegration`-associated HMAC actor configuration (exact current fields/relations to be established by audit) | Create / modify — pending schema audit | Persist audience, Gateway connection ID, encrypted HMAC key and key version in association with the existing technical principal, without mixing it with Sanctum PAT storage | **YES — mandatory** — inspect model fields, relationships, Sanctum polymorphic ownership, replay FK and all consumers before choosing principal fields versus related record | Approved persistence shape, encrypted key lifecycle, secure handoff and rotation tests; no HMAC secret in REST token config or PAT field | DV-03 |
| `GatewayEndpoint.php` and outbound endpoint hardening | Keep | SSRF, TLS, host/IP pinning, redirects and response limits remain security controls | **YES** — inspect all Gateway outbound calls | No weakening or bypass introduced | DV-01 |
| Historical migrations | Keep | Migration history must remain immutable | **YES** — inspect deployed schema assumptions before adding forward migration | New forward migration only, approved and tested on disposable DB | DV-04 |

## Completion checklist

- [ ] Every candidate row has a repository-wide consumer/dependency search.
- [ ] Shared-flow consumers are documented; shared components are retained or narrowly adapted.
- [ ] Tests to modify/add/remove are listed per row.
- [ ] Replacement behavior is implemented and verified before deletion.
- [ ] No global Gateway administration or unrelated YAML behavior is removed.
- [ ] No historical migration is edited or deleted.
- [ ] Owning subplan task and PR reference are updated with evidence.
- [ ] Final PR contains no dead compatibility classes, abandoned bindings or stale config references.

**Important:** the “Verify other flows” column is mandatory, not optional. A candidate remains blocked from deletion until the verification evidence is recorded.
