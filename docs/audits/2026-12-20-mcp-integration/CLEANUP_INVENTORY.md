# MCP Cleanup — Exact implementation inventory

**Execution source:** [AUDIT.md](AUDIT.md)  
**Branch:** `docs/gateway-dios-vivo-integration-plan`  
**Baseline commit:** `a00fad48d7e5c2de1a33741dc9807b8a4bf875c5`  
**Purpose:** give the implementation agent an explicit file-by-file change list. Do not reinterpret this as permission for a broad Finance refactor.

## Execution rule

Work only on the MCP scope listed here. Before editing, verify each exact path still exists at the current branch head. If the path, consumer or contract differs from this baseline, stop that item and update this inventory with evidence. Do not invent additional removals.

## 1. MODIFY — exact files and required outcome

| Exact path | Operation | Required outcome |
|---|---|---|
| `app/Mcp/Presentation/Middleware/RequireGatewayMcpPrincipal.php` | MODIFY | Keep header parsing, protocol rejection, delegated PAT checks and request actor attachment. Remove direct imports/usages of Infrastructure response/model types. Delegate technical-token/project-principal resolution to a narrow Application service/port returning a neutral typed result. |
| `app/Modules/Gateway/Application/McpIdentity/Services/StrictGatewayJson.php` | MOVE + RENAME | Move the strict duplicate-key/size/depth JSON decoder out of Gateway Application/McpIdentity into the MCP Presentation protocol/support area. Preserve all parsing protections and behavior. Update its only consumer and tests. |
| `app/Modules/Gateway/Application/McpIdentity/Exceptions/InvalidGatewayActorAssertion.php` | REPLACE + REMOVE OLD PATH | Replace the actor-assertion-specific exception with a neutral MCP protocol/request parsing exception in the new MCP Presentation location. Remove assertion-only reason constants (expired/replayed) while preserving safe parse failure mapping. Delete this old file only after all references are gone. |
| `app/Mcp/Presentation/Middleware/CorrelateMcpErrors.php` | MODIFY | Remove dead actor-assertion failure attribute cleanup, event and logger branch. Preserve correlation ID, generic MCP failure, tool error and redaction behavior. |
| `app/Mcp/Presentation/Tools/Finance/ListCategoriesTool.php` | MODIFY | Remove constructor-injected Illuminate Request. Receive the current HTTP Request through the supported `handle()` method-injection path, matching the other Tools. Keep actor resolution and Finance Action call unchanged. |
| `app/Mcp/Presentation/Tools/Finance/ListMovementsTool.php` | MODIFY | Same Request injection correction as ListCategoriesTool. Preserve filters, pagination, actor identity and Finance Action call. |
| `docs/architecture/MCP.md` | MODIFY | Document the actual six-tool catalog and current two-PAT authentication contract. Explicitly identify the category creation capability. |
| `docs/plans/mcp-gateway/phases/DV02_GATEWAY_IDENTITY.md` | MARK HISTORICAL | Mark old signed HMAC actor assertion/externalSubject/replay procedure as superseded; link current delegated-authentication plan. Do not present it as executable. |
| `docs/plans/mcp-gateway/references/GATEWAY_AUTHENTICATION.md` | MARK HISTORICAL | Mark old HMAC assertion wire contract as historical/superseded and link current dual Sanctum PAT contract. |
| `docs/plans/mcp-gateway/GATEWAY_PLAN.md` | MODIFY | Remove old actor assertion as a current prerequisite; link delegated-authentication contract and mark legacy handoff notes historical. |
| `docs/plans/mcp-gateway/phases/DV03_FINANCIAL_WRITES.md` | MODIFY | Preserve its historical five ledger tools scope, but document that current runtime catalog has six tools including `create_category`. Do not remove category creation. |

## 2. REMOVE — exact source file

| Exact path | When it may be removed | Required proof |
|---|---|---|
| `app/Modules/Gateway/Application/McpIdentity/Exceptions/InvalidGatewayActorAssertion.php` | After parser/exception replacement is complete | Repository-wide search shows zero references in source, tests, bindings, config and docs; protocol and error mapping regression passes. |

The strict JSON decoder itself is **not** to be deleted; move and preserve it. The actor-assertion verifier/replay repository and their old test suite are already absent from the audited branch baseline; do not recreate or attempt to delete paths that do not exist.

## 3. DATABASE CLEANUP — migration, not historical-file deletion

| Existing migration | Action | Restriction |
|---|---|---|
| `database/migrations/2026_12_13_000001_create_mcp_actor_replays_table.php` | KEEP IMMUTABLE | Never delete or edit an applied historical migration. |
| `mcp_actor_replays` table | REMOVE THROUGH A NEW FORWARD MIGRATION only | First verify deployed migration state, table existence, rows, FK dependencies and backups. Require owner approval before DDL. Provide isolated MySQL apply/rollback/reapply rehearsal. |

Do not remove `category_creation_receipts` or `mcp_idempotency_records`: both are active. Do not remove their migrations.

Execution preflight for MCP03-03: `git grep` found no runtime consumer beyond the historical migration, but `tests/Feature/Gateway/GatewayLegacyRestCredentialMigrationTest.php` inserts and verifies a replay row. Preserve that historical fixture and account for it in any separately approved retirement. Deployment state was not inspected; see the [cleanup checklist](../../plans/mcp-cleanup/README.md).

## 4. KEEP — explicitly protected implementation

Do not remove, rename, relocate or rewrite these working MCP/Finance components as part of this cleanup:

- `app/Mcp/Presentation/Servers/McpServer.php`
- All six registered Tools under `app/Mcp/Presentation/Tools/Finance/`: `CreateCategoryTool.php`, `GetBalanceTool.php`, `ListCategoriesTool.php`, `ListMovementsTool.php`, `RegisterExpenseTool.php`, `RegisterIncomeTool.php`.
- Finance Actions used by those Tools: category search/create, balance read, movement search, income and expense registration.
- Finance DTOs, `FinancialActor`, repository contracts and implementations used by those Actions.
- `BusinessRepository::run()`, shared ledger locking, transaction boundaries and idempotency implementations.
- `GatewayTechnicalTokenRepositoryInterface` and its Sanctum implementation; this is the active technical-token issuance/storage path.
- Current dual PAT authentication and delegated user validation.
- `mcp_idempotency_records` and `category_creation_receipts` tables and their migrations.
- `StrictGatewayJson` behavior: preserve strict parsing, duplicate-key rejection, size/depth limits and JSON-RPC compatibility after moving it.
- Legacy web Finance flows sharing the same ledger transaction/locking behavior.

## 5. TESTS — modify/add, do not bulk-delete

Keep current MCP suites and adapt only tests directly affected by changed class locations or behavior:

- `tests/Feature/Mcp/GatewayDualCredentialTest.php`
- `tests/Feature/Mcp/GatewayProtocolFixtureTest.php`
- `tests/Feature/Mcp/McpServerTest.php`
- `tests/Feature/Mcp/FinanceMcpCatalogTest.php`
- `tests/Feature/Mcp/FinanceWriteConcurrencyTest.php`
- Existing Finance read/write/idempotency tests.

Execution preflight for MCP02-02: `tests/Unit/Repositories/FinanceSearchParityTest.php` directly constructs and calls both read Tools. Update only its request argument wiring alongside the two focused Tool tests; retain all parity assertions.

Required additions:
1. Technical PAT resolution through the new Application boundary; project binding, abilities, revocation and invalid credential cases.
2. Delegated PAT owner, purpose, ability, expiry, revocation and request-scope isolation.
3. Strict JSON duplicate-key (including escaped-equivalent keys), malformed JSON, root type, size and depth boundaries after moving the parser.
4. ListCategoriesTool and ListMovementsTool request method injection and actor propagation.
5. Correlation and redacted logs with no actor-assertion event branch.
6. Exact six-tool catalog, including `create_category`.
7. Isolated MySQL migration rehearsal for the new `category_creation_receipts` migration; this closes AUD-006.
8. If the owner approves dropping `mcp_actor_replays`, isolated MySQL forward-migration apply/rollback/reapply and current MCP auth regression.

Do not delete tests because they are old. Remove only test code whose feature has already been removed and whose assertions are genuinely superseded; the old actor-assertion verifier tests are already absent from the current baseline.

## 6. Explicit non-scope

- No deletion or redesign of any of the six MCP Tools.
- No broad Finance module refactor or repository rewrite.
- No changes to business ledger rules, money/currency handling, category semantics or balance calculations.
- No change to Gateway repository, routes, schema or deployment.
- No WhatsApp Business changes.
- No changes to delegated login/PAT handoff owned by `docs/plans/gateway-delegated-authentication/`.
- No production database access or destructive DDL without separate owner approval.

## 7. Completion checklist

- [x] Every MODIFY path still exists and its diff matches this inventory.
- [x] The only source deletion is the replaced actor-assertion exception; no active source, configuration or test references remain.
- [x] The strict JSON decoder is moved, not removed.
- [x] All six Tools remain registered and their contracts remain stable.
- [x] The dual PAT authentication and actor isolation regressions pass.
- [x] Finance write concurrency, transaction rollback and idempotency regressions pass.
- [x] Category receipt migration rehearsal passes in isolated MySQL.
- [ ] Old replay table is dropped only if separately approved and deployment preflight passes.
- [x] Old HMAC documents are clearly historical; current auth docs match source.
- [x] No protected legacy WhatsApp Business file changes.
- [x] Exact changed/deleted files, commands and results are recorded in [MCP04 acceptance](../../plans/mcp-cleanup/HISTORY.md#mcp04-acceptance).

## 8. Commit discipline

Use the existing PR #5 and its current branch. One commit per PR update, regardless of the number of files changed in that update. Do not create separate PRs for the blocks above.
