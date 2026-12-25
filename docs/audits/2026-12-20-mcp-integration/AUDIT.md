# Audit — MCP integration and obsolete implementation

## Objective and scope

Audit the complete Dios Vivo MCP request path and the Finance use cases, persistence, authentication and tests directly used by its registered Tools. Include reverse consumers and obsolete MCP authentication artifacts. Scope is the current PR #5 head `docs/gateway-dios-vivo-integration-plan`, commit `f3c0c444dd5186a3cf7145f0ff264f5396449561`.

Included:
- `routes/ai.php`, MCP middleware, the single SDK Server and all registered Tools.
- The Finance Actions, DTOs, Domain values/contracts and Infrastructure repositories called by those Tools.
- Gateway integration authentication classes used by the MCP route, MCP-specific migrations and tests.
- Current MCP architecture and the prior MCP/Gateway planning documents that describe this implementation.

Excluded:
- Unrelated Finance HTTP/reporting behavior except where it shares the ledger transaction/locking path used by MCP.
- Legacy WhatsApp Business and its runtime consumers.
- Gateway repository implementation; it is an external system.
- Runtime modifications, schema execution, live service calls and production data.

This is a static source/documentation audit. No code was changed and no tests or migrations were executed during this audit.

## Expected behavior

Dios Vivo exposes one remote Streamable HTTP MCP Server at `POST /mcp/dios-vivo`. The route authenticates two independent credentials:
1. A persisted Gateway technical Sanctum PAT with separate discovery/call abilities.
2. The complete delegated user's Sanctum PAT, restricted to the `gateway-mcp` purpose, `mcp:execute`, a bounded expiry and an enabled, non-deleted existing Laravel user.

The authenticated user is request-scoped and is the only source of financial actor identity. Caller-supplied actor IDs are rejected. MCP adapts transport input into neutral DTOs and calls the same Finance Actions used by the shared ledger. Tools do not own persistence or business rules.

The current registered catalog contains six capabilities: `list_categories`, `create_category`, `get_balance`, `list_movements`, `register_income` and `register_expense`. Five are the original ledger read/write tools; `create_category` is an additional category-management capability.

## Current implementation and entry points

- `routes/ai.php:8` registers one `McpServer` with `RequireGatewayMcpPrincipal` and `CorrelateMcpErrors`.
- `app/Mcp/Presentation/Servers/McpServer.php:26-33` explicitly registers six Tools.
- `RequireGatewayMcpPrincipal` validates the technical and delegated PATs, checks the persisted user and attaches the request-scoped actor.
- Each Tool validates MCP arguments, maps the authenticated actor to Finance's `FinancialActor`, calls one Application Action and adapts its result to the SDK response.
- Finance read Actions call their specific search/balance repository contracts.
- Finance write Actions coordinate the shared business lock, category/ledger writes and durable idempotency receipts inside the transaction opened through `BusinessRepositoryInterface::run()`.
- `CreateCategoryAction` separately serializes category creation under the seeded income/expense root and persists a category-creation receipt.

## Functional flows

| Flow | Entry and execution | Persistence / side effects | Result and failure handling |
|---|---|---|---|
| Discover tools | `POST /mcp/dios-vivo` → authentication middleware → SDK Server | Reads persisted technical PAT and delegated PAT/user | SDK metadata and registered six-tool catalog; unsupported methods are rejected by SDK/protocol handling. |
| List categories | `ListCategoriesTool` → `SearchCategoriesAction` → `CategorySearchRepository` | Bounded category query; no writes | Ordered roots and immediate children; disabled/deleted visibility rules and result cap. |
| Create category | `CreateCategoryTool` → `CreateCategoryAction` → Business, Category and Idempotency repositories | Transaction; root lock; child lookup/insert; category receipt | Idempotent replay or typed category error; no ledger movement or balance change. |
| Get balance | `GetBalanceTool` → `GetBalanceAction` → `BusinessRepository` | One bounded read; no write | Exact decimal string and stored currency; explicit uninitialized/unavailable errors. |
| List movements | `ListMovementsTool` → `SearchMovementsAction` → `MovementSearchRepository` | Bounded, paginated ledger read | Inclusive date range, filters, stable ordering and result cap. |
| Register income/expense | respective Tool → respective Action → Business, Category, Book and Idempotency repositories | One shared transaction; business-row lock; category lock; ledger insert; balance update; durable receipt | Exact decimal result; same-key/same-payload replay; changed-payload conflict; rollback on late failure. |

## Dependencies and consumers

- The MCP route is the only MCP server registration found in the current tree; no duplicate SDK Server or custom tool catalog is present.
- The registered Tools call Finance Actions rather than querying Eloquent or the database directly.
- Finance Actions depend on contracts/values, not MCP SDK or HTTP Request types.
- Infrastructure repositories own the ledger, category, balance and receipt queries.
- The income/expense Actions share the business transaction and lock with the legacy web ledger writers. Existing recorded concurrency evidence covers web-versus-MCP writes; this audit did not rerun it.
- The technical-token issuance Action consumes `GatewayTechnicalTokenRepositoryInterface`; that interface/implementation is not an unused duplicate.
- The current source tree has no active actor-assertion verifier, actor-replay repository, replay contract or replay test suite. The old replay migration remains.
- The MCP parser under `Gateway/Application/McpIdentity` is consumed by the MCP Presentation middleware, not by an Application use case.

## Impact analysis

Directly affected flows are MCP authentication, protocol parsing, tool discovery, all six Tool calls, category creation, and Finance ledger writes/reads.

Indirectly affected flows are legacy web ledger writes/deletes that share the business-row lock and balance semantics. Any correction to the shared Finance write transaction or repository connection must retain the existing lock order and same-connection behavior. No broad Finance rewrite is justified by this audit.

The new category-creation receipt table is used by `CreateCategoryAction` and `MySqlIdempotencyRepository`; it must be retained. The old `mcp_actor_replays` table has no current runtime consumer in the audited tree and is a removal candidate, but its historical migration must remain immutable.

## Architecture and security

- One SDK Server and explicit Tool registration follow the MCP Server specification.
- Tools adapt inputs and invoke one Action. No direct model/database access or Finance business rules were found in the six Tools.
- Finance Actions are transport-independent. Read Actions that delegate to one repository are legitimate complete read use cases.
- Write Actions coordinate operations and transaction scope through the shared Business repository; repositories own SQL, locks and writes.
- The two-credential model separates service authentication from user identity. Delegated PAT validation rejects wrong purpose/abilities, expiry, revoked/malformed credentials, deleted users and disabled users.
- The request-scoped user is removed/restored after dispatch; no global Auth mutation is used.
- Strict JSON parsing rejects duplicate object keys and oversized requests. Existing tests cover duplicate method members and request-size boundaries.
- Confirmed architecture issue: the MCP middleware directly imports Gateway Infrastructure client/model types. Presentation must depend inward on application/neutral contracts, not on Infrastructure.
- No evidence supports removing the six current Tools or the Finance use cases/repositories they call.

## Persistence and transactions

- `RegisterIncomeAction` and `RegisterExpenseAction` coordinate business lock, idempotency lookup, category lock, movement insert, balance update and receipt storage inside one transaction.
- `CreateCategoryAction` coordinates root lock, existing-child lookup/insert and receipt storage inside one transaction.
- `BusinessRepository::run()` uses the connection anchored by its model query. `BookRepository`, `CategoryRepository` and `MySqlIdempotencyRepository` are injected with the default `ConnectionInterface`; the current wiring assumes these resolve to the same default connection. Preserve and test that same-connection invariant.
- The original `mcp_idempotency_records` table remains active for income/expense receipts.
- `category_creation_receipts` remains active for category-creation idempotency.
- `mcp_actor_replays` has no current runtime reader/writer in the audited tree. Do not delete its old migration; if the table exists in deployed environments, remove it only through an approved forward migration after checking deployment state and backup/restore.

## Tests and verification

Current test files include:
- `tests/Feature/Mcp/GatewayDualCredentialTest.php`
- `tests/Feature/Mcp/GatewayProtocolFixtureTest.php`
- `tests/Feature/Mcp/McpServerTest.php`
- `tests/Feature/Mcp/FinanceMcpCatalogTest.php`
- `tests/Feature/Mcp/FinanceWriteConcurrencyTest.php`
- Read, write and MCP idempotency/money migration tests.

Static review confirms coverage for dual credentials, delegated-user restrictions, request-size/duplicate-key parsing, six-tool catalog, category-creation idempotency, read failures, write rollback, ledger attribution and concurrency scenarios.

Gap: no dedicated guarded MySQL apply/rollback/reapply test was found for `2026_12_14_000001_create_category_creation_receipts_table.php`. The feature test exercises the table after normal test migrations but does not rehearse the migration lifecycle.

Prior test counts in the old plan/HISTORY are historical evidence only. They were not rerun or independently verified during this audit. No Pest command, MySQL migration, Gateway request or live WhatsApp request was run.

## Findings

### AUD-001 — MCP middleware depends outward on Gateway Infrastructure
- Severity: CRITICAL
- Status: confirmed
- File and line: `app/Mcp/Presentation/Middleware/RequireGatewayMcpPrincipal.php:11-12,46-49,65-67,175-176`
- Affected flows: MCP technical authentication, project binding validation and discovery/call authorization.
- Observed: Presentation middleware imports `GatewayAssistantResponse` from Infrastructure and uses its client response helper for project-ID validation. It also imports and uses the Infrastructure `GatewayIntegration` model as the authentication principal and source of MCP ability constants.
- Expected: Presentation should depend inward on an application-level authentication result/port and neutral project/ability contracts. Infrastructure should resolve persisted credentials and return a typed principal.
- Root cause (if verified): technical credential verification, persisted model identity and project validation are coupled directly into the transport middleware.
- Impact: the MCP adapter is coupled to Gateway persistence/client implementation; replacing Sanctum storage or the Gateway client leaks into Presentation and makes layer boundaries harder to enforce.
- Evidence: imports and usages at the cited lines; [Dependency rules](../../architecture/DEPENDENCY_RULES.md) require inward dependencies and forbid Application/Presentation bypasses; [Middleware artifact](../../architecture/artifacts/presentation/MIDDLEWARE.md) limits middleware to transport checks.
- Recommended correction: introduce one narrow application authentication service/port returning a neutral technical-principal DTO (project ID and allowed abilities). Implement Sanctum/model lookup and project validation in Infrastructure. Keep middleware responsible for headers, protocol rejection and request-context attachment. Do not create a generic authentication framework.
- Required regression tests: technical PAT validity/revocation/expiry/abilities; singleton/project binding; delegated PAT validity/expiry/owner; unsupported methods; no global Auth mutation; interleaved request actor isolation.

### AUD-002 — MCP JSON protocol parser is misplaced in Gateway Application/McpIdentity
- Severity: MEDIUM
- Status: confirmed
- File and line: `app/Modules/Gateway/Application/McpIdentity/Services/StrictGatewayJson.php:5-7,12-40`; `app/Modules/Gateway/Application/McpIdentity/Exceptions/InvalidGatewayActorAssertion.php:5,9-26`
- Affected flows: all MCP requests before SDK dispatch.
- Observed: the only current consumer is MCP Presentation middleware. The class parses JSON-RPC request bodies and rejects duplicate JSON keys; its exception still describes an invalid Gateway actor assertion and retains expired/replayed reason constants from the removed HMAC actor-assertion flow.
- Expected: protocol parsing belongs to the centralized MCP Presentation adapter, not the Gateway Application layer or an actor-identity feature.
- Root cause (if verified): the strict parser was retained when the signed actor-assertion implementation was replaced by dual Sanctum credentials.
- Impact: the Gateway Application module retains a transport parser and misleading actor-assertion naming, obscuring the actual authentication boundary.
- Evidence: current tree contains only `StrictGatewayJson` and `InvalidGatewayActorAssertion` under `McpIdentity`; the middleware is their only consumer; no current verifier/replay repository exists.
- Recommended correction: move the strict decoder to an MCP Presentation protocol/support location, rename the exception to a neutral MCP request/protocol exception, and remove obsolete EXPIRED/REPLAYED assertion reasons. Preserve duplicate-key and depth/size protection.
- Required regression tests: duplicate keys at root/nested levels, escaped key equivalence, malformed JSON, scalar root, depth limit, byte limit and valid JSON-RPC request.

### AUD-003 — Two MCP Tools constructor-inject the current HTTP Request
- Severity: MEDIUM
- Status: confirmed
- File and line: `app/Mcp/Presentation/Tools/Finance/ListCategoriesTool.php:30-33,40-43`; `app/Mcp/Presentation/Tools/Finance/ListMovementsTool.php:33-37,51-54`
- Affected flows: list_categories and list_movements.
- Observed: both Tools retain `Illuminate\\Http\\Request` as a constructor dependency and later read the actor from it. The other Tools receive the HTTP Request through their SDK `handle()` method.
- Expected: the current request is method data, not a long-lived service dependency. MCP Tool dependencies should be constructor-injected, while the current HTTP request should use the SDK/framework-supported method-injection exception.
- Root cause (if verified): actor context was accessed differently in these two read Tools than in the other Tools.
- Impact: inconsistent Tool construction and unnecessary dependence on the request object lifecycle; it complicates safe reuse/resolution of SDK Tool instances.
- Evidence: [Dependency injection](../../architecture/DEPENDENCY_INJECTION.md) explicitly says request/route/schema inputs are method data, not service dependencies.
- Recommended correction: inject `Illuminate\\Http\\Request` into `handle()` alongside `Laravel\\Mcp\\Request`, as the other Tools already do; keep the authenticated actor in request attributes.
- Required regression tests: container resolution, actor propagation for both Tools, two different users in sequential/interleaved requests, no stale request context.

### AUD-004 — Actor-assertion telemetry branch is dead after authentication replacement
- Severity: LOW
- Status: confirmed
- File and line: `app/Mcp/Presentation/Middleware/CorrelateMcpErrors.php:17,45-46,106,142-151`
- Affected flows: MCP error telemetry.
- Observed: `CorrelateMcpErrors` still reads/logs `ACTOR_FAILURE_ATTRIBUTE` and emits `mcp.actor_assertion_failed`. The current `RequireGatewayMcpPrincipal` does not set this attribute; it only removes it in its `finally` block.
- Expected: telemetry should describe the current dual-PAT authentication outcomes, not a removed actor-assertion verifier.
- Root cause (if verified): the actor-assertion middleware path was removed without deleting its telemetry hook.
- Impact: dead code and misleading observability; the event can never be emitted through the current request path.
- Evidence: current middleware contains no setter for this attribute; only the correlation middleware references it.
- Recommended correction: remove the unused actor-assertion attribute, cleanup and logging method, or replace it with explicit reason codes produced by the current credential validator. Keep correlation and generic/tool error telemetry.
- Required regression tests: valid/invalid technical PAT, valid/invalid delegated PAT, disabled/deleted user, correlation ID and safe redacted log assertions.

### AUD-005 — Obsolete actor-replay table remains in the schema history
- Severity: MEDIUM
- Status: confirmed
- File and line: `database/migrations/2026_12_13_000001_create_mcp_actor_replays_table.php:13-25`
- Affected flows: database lifecycle and GatewayIntegration deletion/maintenance.
- Observed: the migration creates `mcp_actor_replays` with an FK that restricts deletion of `gateway_integrations`. The current source tree has no actor-replay repository, contract, verifier or test using this table; current MCP identity uses delegated Sanctum PATs.
- Expected: obsolete HMAC replay persistence should not remain as an active schema dependency once no deployed version uses it.
- Root cause (if verified): replay persistence belonged to the removed signed actor-assertion flow; its migration was retained as immutable history.
- Impact: orphaned storage and an obsolete restrictive FK can remain in deployed databases.
- Evidence: current Gateway Application tree has no verifier/replay implementation; current MCP middleware validates technical and delegated PATs; the old migration is the only runtime-tree path for `mcp_actor_replays`.
- Recommended correction: do not delete or rewrite the historical migration. Confirm deployed migration state and table contents, then add a separately approved forward migration that drops the obsolete table. Preserve backup/restore and rollback evidence.
- Required regression tests: migration preflight on isolated MySQL, FK/row inspection, apply/rollback/reapply rehearsal, current MCP auth regression and GatewayIntegration lifecycle test.

### AUD-006 — Category-creation receipt migration lacks its own DDL rehearsal
- Severity: MEDIUM
- Status: confirmed
- File and line: `database/migrations/2026_12_14_000001_create_category_creation_receipts_table.php:11-22`
- Affected flows: create_category idempotency and rollback.
- Observed: the migration creates the active `category_creation_receipts` table. The current test tree contains a feature test that uses the table, but no dedicated guarded MySQL apply/rollback/reapply migration test for this migration.
- Expected: schema changes require isolated apply, rollback and reapply verification, separate from ordinary feature tests.
- Root cause (if verified): category creation was added after the original five-tool migration/test plan and its schema rehearsal was not added.
- Impact: the runtime feature can pass against a migrated test database while migration rollback/reapplication behavior remains unverified.
- Evidence: `FinanceMcpCatalogTest.php` asserts category receipt behavior; `McpIdempotencyMigrationTest.php` covers only `mcp_idempotency_records`; no category-receipt migration test exists in the current test tree.
- Recommended correction: add an approval-gated isolated MySQL migration test analogous to `McpIdempotencyMigrationTest.php`. Do not run DDL against a working or production database during the correction.
- Required regression tests: apply/rollback/reapply, exact schema/primary-key/collation checks, category create/replay/conflict and transaction rollback.

### AUD-007 — Active MCP documentation disagrees with the registered six-tool catalog
- Severity: MEDIUM
- Status: confirmed
- File and line: `docs/architecture/MCP.md:16-17`; `docs/plans/mcp-gateway/phases/DV03_FINANCIAL_WRITES.md:1,15,60,64,66`; source `app/Mcp/Presentation/Servers/McpServer.php:26-33`
- Affected flows: tool discovery, Gateway catalog compatibility and create_category.
- Observed: runtime registers six Tools and `FinanceMcpCatalogTest` asserts a six-tool catalog including `create_category`, while the architecture and historical phase still specify exactly five.
- Expected: current normative documentation and compatibility contracts must enumerate the six actual capabilities, or explicitly de-scope/remove category creation with owner approval.
- Root cause (if verified): `create_category` was added after the original five-tool MVP contract and documentation was not reconciled.
- Impact: future agents and the Gateway integration may build against an incomplete catalog or incorrectly remove a useful capability.
- Evidence: server registration lines 26-33; catalog test lines 156-174; MCP architecture lines 16-17; DV03 lines 1 and 15.
- Recommended correction: retain `create_category` as an intentional separate category-management capability, update the canonical tool list and schemas, and label DV03's five-tool ledger scope as historical plus the later category-creation addition.
- Required regression tests: exact six-tool catalog and schema fixture; create-category success, replay, conflict, wrong root, actor injection rejection and no ledger side effect.

### AUD-008 — Old MCP/Gateway documents still present the retired HMAC actor assertion as current
- Severity: MEDIUM
- Status: confirmed
- File and line: `docs/plans/mcp-gateway/phases/DV02_GATEWAY_IDENTITY.md:3,8 onward`; `docs/plans/mcp-gateway/references/GATEWAY_AUTHENTICATION.md:25-37`; `docs/plans/mcp-gateway/GATEWAY_PLAN.md:9,32,40`
- Affected flows: future MCP authentication work, Gateway/Dios Vivo contract maintenance and replay-table cleanup.
- Observed: these documents describe signed `v1` actor assertions, HMAC keys, externalSubject claims and `jti` replay validation as the active MCP identity flow. Current source and the delegated-authentication contract use two Sanctum credentials and no actor-assertion verifier/replay repository.
- Expected: only the delegated-authentication contract should define current MCP credential behavior. Earlier HMAC/link-code plans must be clearly historical and must not be selected as executable instructions.
- Root cause (if verified): the current PAT handoff replaced the former signed actor-assertion flow, but the old phase/reference/companion handoff remains in the MCP plan directory.
- Impact: agents may recreate removed HMAC logic, preserve an unused replay schema, or send the wrong credentials to Gateway.
- Evidence: current `MCP.md:23-27` defines dual credentials; current middleware validates both PATs; current delegated-authentication contract owns the login/PAT boundary.
- Recommended correction: mark DV02, GATEWAY_AUTHENTICATION and GATEWAY_PLAN as historical/superseded, remove them from active navigation, and cross-link the delegated-authentication contract. Retain accepted test evidence and immutable migration history.
- Required regression tests: documentation link/path validation and a contract fixture proving the two current headers and no actor-assertion metadata.

## Risks and unknowns

- Deployed database state for `mcp_actor_replays` was not inspected. The table may contain historical rows and must not be dropped until deployment and backup preflight are approved.
- No live Gateway request was made. The external Gateway must continue to send the full delegated Sanctum PAT in `Authorization: Bearer` and the technical token in `X-Gateway-MCP-Token`, matching the current contract.
- The category creation root IDs are assumed to remain the seeded income/expense roots (IDs 1 and 2); this audit did not inspect deployed seed data.
- No Pest suite, migration rehearsal or static-analysis command was executed during this audit.

## Recommendations and conclusion

Keep the current single MCP Server, the six Tools, Finance Actions/DTOs, shared-ledger repositories, technical-token issuance path, delegated PAT authentication and the two active receipt stores. They form the working integration and are not obsolete.

Correct the middleware dependency direction, move/rename the strict JSON protocol parser, standardize HTTP Request method injection in the two read Tools, remove dead actor-assertion telemetry, add the category receipt migration rehearsal, reconcile the six-tool documentation, and mark the retired HMAC/replay material historical. Treat `mcp_actor_replays` as an orphaned table candidate and remove it only through an approved forward migration after deployment-state verification.

This audit authorizes no source deletion, migration, test database access, live request, merge or deployment.
