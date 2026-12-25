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

## Definitive development cleanup

Execution: [CLEAN01–CLEAN04](../../plans/mcp-cleanup/README.md#definitive-development-cleanup). The earlier six-tool count is historical; the current five-tool catalog includes bulk `register_movements` and `create_category`. Protect the current finance entry points and the legacy WhatsApp Business paths listed above.

| Disposition | Path | Reason or substitute |
| --- | --- | --- |
| KEEP (consolidation blocked pending rollout evidence) | `database/migrations/2026_12_13_000001_create_mcp_actor_replays_table.php`, `database/migrations/2026_12_23_000001_drop_mcp_actor_replays_table.php` | The table is retired locally. Removing both files from the upgrade chain requires proof that no retained database needs the existing transition. |
| KEEP (consolidation blocked pending rollout evidence) | `database/migrations/2026_12_12_000002_create_gateway_integrations_table.php`, `database/migrations/2026_12_13_000004_remove_legacy_gateway_rest_credentials.php` | The active singleton remains; the retired credential columns were removed locally. Folding the drop into the creator requires the same rollout proof. |
| KEEP | `database/migrations/2026_12_12_000001_add_expires_at_to_personal_access_tokens_table.php` | The Laravel upgrade added the expiry columns used by both active credential paths. |
| KEEP | `database/migrations/2026_12_13_000002_create_mcp_idempotency_records_table.php` | Active binary keys, composite scope, JSON receipts, and database checks. Preserve historical enum members and receipts; rollout evidence for rewriting the creator is missing. |
| KEEP | `database/migrations/2026_12_13_000003_convert_ledger_money_to_decimal.php` | Real conversion for existing ledgers; removing it or folding it into legacy creators would leave existing databases on floating-point money. |
| KEEP | `database/migrations/2026_12_14_000001_create_category_creation_receipts_table.php` | Active category receipt scope. The retained `dios_vivo_manual` environment has already run this migration. |
| KEEP | `database/migrations/2026_12_21_000001_add_register_movements_to_mcp_idempotency_records.php`, `database/migrations/2026_12_21_000002_convert_movement_detail_price_to_decimal.php` | Different existing tables, separate rollback behavior, both active for bulk registration. The receipt migration protects historical values; the price migration preserves fractional detail prices. Neither is recorded on local `dios_vivo`. Retain the [DV09 gate](../../plans/mcp-gateway/phases/DV09_BULK_MOVEMENTS.md#ddl-approval-gate). |
| REMOVE (already in the working tree) | `app/Mcp/Presentation/Tools/Finance/RegisterIncomeTool.php`, `app/Mcp/Presentation/Tools/Finance/RegisterExpenseTool.php` | Replaced by `RegisterMovementsTool.php`. The old identifiers remain in the idempotency schema for stored receipts. |
| REMOVE (already in the working tree) | `app/Modules/Gateway/Application/WhatsApp/Actions/RenewWhatsAppQrAction.php`, `app/Modules/Gateway/Presentation/Http/Controllers/RenewWhatsAppQrController.php`, `app/Modules/Gateway/Presentation/Http/Requests/RenewWhatsAppQrRequest.php`, `app/Modules/Gateway/Presentation/Http/Resources/RenewWhatsAppQrResource.php` | No independent renewal endpoint in the current Gateway contract; normal QR display still uses `RequestWhatsAppQr`. |
| REMOVE | `app/Modules/Finance/Application/Movements/Actions/AbstractRegisterMovementAction.php`, `app/Modules/Finance/Application/Movements/Actions/RegisterIncomeAction.php`, `app/Modules/Finance/Application/Movements/Actions/RegisterExpenseAction.php`, `app/Modules/Finance/Application/Movements/DTOs/RegisterIncomeDTO.php`, `app/Modules/Finance/Application/Movements/DTOs/RegisterExpenseDTO.php`, `tests/Unit/Finance/RegisterMovementActionTest.php` | The individual MCP Tools were their only runtime entry points. Web and MCP now call `RegisterMovementBatchAction`; retain current batch and receipt tests. |
| MODIFY (panel implementation already in the working tree) | `routes/web.php`, `resources/views/admin/gateway/whatsapp/index.blade.php`, `app/Modules/Gateway/Application/Contracts/GatewayProjectSettingsClientInterface.php`, `app/Modules/Gateway/Infrastructure/Clients/GatewayRestAssistantClient.php` | The panel exposes WhatsApp and MCP settings. Dedicated login/catalog/agent settings calls are gone; the delegated login callback and protected MCP auth remain. |
| KEEP | `app/Modules/Gateway/Presentation/Http/Requests/ShowWhatsAppPanelRequest.php`, `app/Modules/Gateway/Application/WhatsApp/Services/GatewayAssistantContext.php`, `app/Modules/Gateway/Application/WhatsApp/Services/RequestWhatsAppQr.php` | Old bookmarks resolve to the active WhatsApp tab without reading removed settings. The QR projection and service still have runtime callers. |
| KEEP | `app/Modules/Finance/Application/Movements/Actions/RegisterMovementBatchAction.php`, `app/Modules/Finance/Domain/Enums/FinanceOperation.php`, `app/Modules/Finance/Infrastructure/Repositories/MySqlIdempotencyRepository.php` | Current shared write path and stable persisted operation/receipt representation. |

Local-only reconciliation found two ledger entries with no corresponding file in available Git history. **REMOVE (completed):** the owner authorized dropping `gateway_movement_receipts` and deleting only `2026_12_10_000001_create_gateway_movement_receipts_table` from the ledger of `dios_vivo`. Schema Builder dropped the verified empty table after dependency checks, and the ledger diff confirmed exactly one row removed. **KEEP pending a data decision:** `users.telephone_e164` and `2026_12_10_000000_add_telephone_e164_to_users_table`. The indexed column has one populated value that is not an exact duplicate of `users.telephone`. Neither candidate had current application callers.

## DTO validation follow-up

| Disposition | Scope |
| --- | --- |
| REMOVE | `app/Modules/Finance/Application/Movements/Services/KeyedMovementBatchInput.php`; the Finance DTO factories `unkeyed()`, `fromKeyedInput()` and `fromValidated()`. Runtime references were removed. |
| MERGE | Validation from the keyed parsing service and Finance Tool adapters into the owning movement, detail, category and search DTOs. |
| MODIFY | `app/Shared/DTOs/BaseDTO.php`, the Financial MCP write/read Tools and the affected web, Gateway and account FormRequests. The [DV09 checklist](../../plans/mcp-gateway/phases/DV09_BULK_MOVEMENTS.md#dto-validation-compliance) owns verification. |
| KEEP | Current receipt formats, historical operation values, authenticated actor mapping, one ledger transaction, unsigned IDs and decimal-safe repository SQL. |

## Global architecture follow-up

| Disposition | Scope |
| --- | --- |
| REMOVE | `books` JSON-string submission and its nested Request parser, `BusinessRepositoryInterface::changeBalance()`, dead report submit code and unused controller dependency, `GatewayAssistantContext::qr()`, `app/Modules/Finance/Application/Movements/DTOs/RegisterMovementResultDTO.php`, and `app/Modules/Gateway/Application/WhatsApp/DTOs/StartWhatsAppConnectionDTO.php`. |
| MODIFY | `POST /admin/book` and `resources/views/admin/book/index.blade.php` use a `movements` JSON collection. The route, numeric response and draft storage remain. |
| MERGE | Exact signed ledger amount conversion into `LedgerAmount`; QR projection into `RequestWhatsAppQr`; delegated Sanctum queries into the bound token store. |
| KEEP | Legacy WhatsApp Business, Gateway assistant routes, the current five-tool MCP catalog, historical operation values and migration history. See the [global architecture audit](../../plans/mcp-gateway/audits/GLOBAL_ARCHITECTURE.md). |
