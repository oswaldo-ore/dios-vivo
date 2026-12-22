# DV03 — Historical five-tool MCP delivery

> **Historical delivery and acceptance.** DV03 delivered five Tools after the original DV02 identity work. The [current catalog](../../../architecture/MCP.md#current-tool-catalog) has six: `list_categories`, `create_category`, `get_balance`, `list_movements`, `register_income`, and `register_expense`. `create_category` was added separately and does not register a ledger movement.

The original Dios Vivo scope exposed existing finance capabilities through the native MCP server, preserved the existing ledger, and attributed operations to the verified existing Laravel user.

## Tasks

- [x] **DV05-01 — Finance application contracts and list_categories.** The dedicated Tool, DTO, Action and injected Eloquent repository return ordered roots and immediate children. Soft-deleted rows are omitted, disabled branches are excluded by default, and the combined 501st result triggers `result_limit`. Isolated Pest passed 5 tests / 46 assertions with the production binding.
- [x] **DV05-02 — get_balance pure read.** A single bounded query reads the existing active business, preserving its stored currency and returning a two-place decimal string. Missing and ambiguous businesses return distinct errors, with no write path. Native isolated Pest passed 11 tests / 61 assertions.
- [x] **DV05-03 — list_movements bounded query.** The MCP-only query applies inclusive calendar dates, category and movement filters, stable descending date/ID order and bounded pagination. Native isolated Pest passed 7 tests / 94 assertions without altering legacy defaults.
- [x] **DV06-01 — Approve and implement durable write idempotency.** The separate approved schema and insert-only receipts persist in the same transaction as the movement and balance. Identical retries return the recorded result, changed payloads conflict, and simultaneous retries create one movement.
- [x] **DV06-02 — Shared exact-money write use case.** Shared business row locking and exact decimals coordinate with the four existing web writers. Native Finance/Reports regression passed 56 tests / 193 assertions; three real concurrent MySQL scenarios passed 37 assertions.
- [x] **DV06-03 — register_income fully functional.** Validated input writes credit and balance with the verified actor, and preserves exact amounts, replay, conflict and rollback. Native write Tool Pest passed 25 tests / 230 assertions for both Tools.
- [x] **DV06-04 — register_expense fully functional.** Validated debit uses the same transactional guarantees and explicit actor attribution while allowing negative balances. The shared write and concurrency suites cover debit, bounds, rollback and independent keys.
- [x] **DV06-05 — Register and expose exactly five Tools.** The canonical SDK route advertises and calls all five finance Tools with no temporary `smoke_test`. The real HTTP catalog suite passed 2 tests / 96 assertions, including one technical PAT and two enabled signed actors.

## Financial and compatibility constraints

- `books.user_id` remains NOT NULL with its existing FK/default behavior unless a separate evidence-backed compatibility change is approved. For MCP writes, always explicitly set it to the verified actor's ID; never rely on default `1`.
- Do not use null, fake, fixed administrator, technical-principal owner or Gemini-selected user attribution.
- Keep the existing shared business ledger; no per-user ledger, tenant model or new finance ACL.
- Write Tools must persist to the same authoritative records as the web application. Do not create a separate MCP ledger.
- Preserve category semantics and existing negative-balance behavior.
- Use isolated MySQL for true concurrency, migration and rollback tests. Unit and Feature tests are mandatory; no real WhatsApp/Gateway traffic in automated tests.

### Write schema preflight

- Read-only check on isolated MySQL 8.0.46 (InnoDB, strict SQL mode): `books.{debe,haber,saldo}` and `businesses.saldo_total` are unconstrained `DOUBLE` (numeric scale is `NULL`), all non-null with default `0`. `books.user_id` is unsigned and required with default `1`; existing user/category indexes are present. The isolated baseline has no books or businesses and no `mcp_idempotency_records` table. No real data was inspected.
- Synthetic SQL established that `DOUBLE` cannot guarantee cents: `100000000000000 + 0.01` stored as `100000000000000.02`, and `1000000000000000 + 0.01` lost the cent. `1.234` also demonstrates a legacy value that a two-decimal conversion must reject rather than silently round. The empty test baseline cannot establish the precision or balance reconciliation of existing deployed data.
- Direct writer inventory for the shared lock: web book batch creation, transfer pair creation, category deletion with balance reversal, and report movement deletion. Legacy transfer writes a balanced pair; it still reads the shared balance and must share lock ordering with MCP writes.
- Synthetic reconciliation produced the expected negative balance `-0.10`, confirmed a transfer pair contributes `0.00`, and detected a cent of divergence. The exact-money candidate and no-rounding guard remain separate from the idempotency schema.
- DV06-01 approved migration [`2026_12_13_000002_create_mcp_idempotency_records_table.php`](../../../../database/migrations/2026_12_13_000002_create_mcp_idempotency_records_table.php), SHA-256 `2a30ce431ec515ab588aa65ef10d24a75c59f770e759f6e65371507148c1ad86`: creates only the durable receipt table with composite scope, case-sensitive key, canonical payload hash, and JSON result. No foreign key alters legacy deletion behavior. Native guarded MySQL 8.0.40 passed the approval-gated `McpIdempotencyMigrationTest.php` apply/rollback/reapply (1 test, 38 assertions), and the migration was recorded through Laravel in `dios_vivo_testing`. Transactional write/replay criteria remain pending.
- DV06-02 approved money migration [`2026_12_13_000003_convert_ledger_money_to_decimal.php`](../../../../database/migrations/2026_12_13_000003_convert_ledger_money_to_decimal.php), SHA-256 `99fecf25c826bc78aa0d451f174cab002f8b09ab0694048d2a4625726a90c576`: changes only four existing money columns to `DECIMAL(18,2)`. Conversion and rollback reject loss of precision before changing any column. Native guarded MySQL passed the approved `LedgerMoneyMigrationTest.php` rehearsal (1 test / 76 assertions) and Laravel recorded the migration in `dios_vivo_testing`. Deployment and reconciliation of real balances remain separately gated. The shared writer and legacy regression criteria remain pending.

### DV05-01 verification

- Files: `ListCategoriesTool.php`, `app/Modules/Finance/Application/Categories/{Actions,DTOs}/`, `FinanceCategoryReadRepository.php`, `CategoryResultLimit.php`, `EloquentFinanceCategoryReadRepository.php`, the provider binding and `tests/Feature/Mcp/ListCategoriesToolTest.php`. The native MySQL run and isolated Linux rerun passed 5 tests / 46 assertions. The Tool is intentionally not registered before DV06-05.

### DV05-02 verification

- Files: `GetBalanceTool.php`, `app/Modules/Finance/Application/Balances/{Actions,DTOs}/`, `BusinessBalanceReadRepository.php`, `BusinessBalanceUnavailable.php`, `EloquentBusinessBalanceReadRepository.php`, the provider binding and `tests/Feature/Mcp/GetBalanceToolTest.php`.
- Native isolated MySQL: `php vendor/bin/pest tests/Feature/Mcp/GetBalanceToolTest.php --do-not-cache-result --colors=never --compact` passed (11 tests / 61 assertions) using the production binding. SDK schema and structured output, exact stored currency, negative and zero balances, explicit errors, actor propagation and a single read with zero writes were verified. Catalog registration remains DV06-05.

### DV05-03 verification

- Files: `ListMovementsTool.php`, `app/Modules/Finance/Application/Movements/{Actions,DTOs}/`, `FinanceMovementReadRepository.php`, `InvalidMovementPeriod.php`, `EloquentFinanceMovementReadRepository.php`, the provider binding and `tests/Feature/Mcp/ListMovementsToolTest.php`.
- Native isolated MySQL: `php vendor/bin/pest tests/Feature/Mcp/ListMovementsToolTest.php --do-not-cache-result --colors=never --compact` passed (7 tests, 94 assertions). The app timezone supplies the local calendar date because the business schema has no timezone; date-end-only covers the preceding 29 days plus that date, and date-start-only ends today. Root filters select immediate active-in-storage children, non-root filters select their own records; deleted movements are excluded. The page returns `items`, `page`, `per_page` and `total`. Catalog registration remains DV06-05.

### DV06-01–04 verification

- Files: the two approved write migrations; both Finance write Tools, DTOs and Actions; `RegisterLedgerMovement.php`, `MovementAmount.php`, finance repository contracts and their implementations, the provider bindings, and the targeted `Book`, `Business`, `BookController`, `CategoryController` and `ReportBookDiaryController` changes. Tests: `FinanceWriteToolsTest.php`, `FinanceWriteConcurrencyTest.php`, `LedgerWriteLockTest.php`, and the two migration rehearsals.
- Native isolated MySQL Pest passed `FinanceWriteToolsTest.php` (25 tests / 230 assertions), `DV06_WRITE_CONCURRENCY=1 FinanceWriteConcurrencyTest.php` (3 / 37), and `tests/Feature/Finance tests/Feature/Reports` (56 / 193). Concurrency used overlapping processes blocked on the same real business lock, proving a single receipt/movement per repeated key, exact totals with distinct keys and web-versus-MCP writes. Pure amount validation passed 28 tests / 52 assertions.
- Legacy book JSON retains numeric response fields, while exact DECIMAL data remains authoritative. Legacy requests that would lose cents are rejected rather than rounded; large fractional amounts must be supplied as decimal text. The ancillary `transactions.amount` retains its legacy type. Normal MCP registration remains DV06-05.

### DV06-05 verification

See the [repository model usage audit](../audits/REPOSITORY_MODEL_USAGE.md) for the ledger and MCP persistence findings.

- Files: `app/Mcp/Presentation/Servers/McpServer.php`, `BindGatewayFinancialActor.php`, removal of `SmokeTestTool.php`, and `tests/Feature/Mcp/{FinanceMcpCatalogTest,McpServerTest,GatewayMcpPrincipalTest}.php`.
- Native guarded MySQL `FinanceMcpCatalogTest.php` passed (2 tests, 96 assertions) over `POST /mcp/dios-vivo`: negotiated `2025-11-25`, exact five-tool discovery, signed execution with two enabled actors under one persisted technical PAT, both ledger attributions, shared balance, readback, replay denial, rejected `user_id` injection and idempotent retry with a fresh JTI.

## Exit criteria

The original exit criteria required discovery and invocation of all five Tools on the secured MCP route, bounded reads, and ledger writes with exact amounts, correct attribution, atomic balance updates and durable idempotency. The existing Laravel finance Feature tests had to remain green.

**Accepted locally at the time.** The offline Linux MCP auth/protocol regression passed 47 tests / 358 assertions with the original catalog; native isolated Finance/Reports passed 56 tests / 193 assertions and the five-tool wire suite passed 2 tests / 96 assertions. The money and idempotency migrations were verified and recorded in the isolated local schema. The original delivery continued with DV04 compatibility.

## Action responsibility follow-up

Authorized for local execution: reorganize only Finance registration Actions and update the existing standards. Preserve MCP/HTTP, repository ports, ledger SQL, and transaction behavior. See the [Action and Service audit](../audits/ACTION_SERVICE_RESPONSIBILITIES.md).

- [x] AS-AUDIT — Both implementation and documentation audits confirmed the duplicated orchestration layer and the documentary gap.
- [x] AS-CODE — Both typed Actions now own the transaction and write sequence. `AbstractRegisterMovementAction` shares only actor validation, payload fingerprinting, and receipt replay/conflict checks; the forwarding Service was removed. Focused Pest: 8 passed, 62 assertions.
- [x] AS-DOC — Existing Action, Application Service/Contract, Workflow, Domain Service, Repository, and directory standards now identify the coordinator, explain transaction and lock responsibilities, and distinguish a thin port-backed read from whole-use-case forwarding. Review verified relative links and whitespace.
- [x] AS-VERIFY — Unit suite: 182 passed, 574 assertions. Both real MCP Tools resolved through the container and verified scoped replay/conflict, exact response strings, and rollback on a late receipt failure using the real transaction adapter and synthetic persistence on isolated in-memory SQLite. The adapter also preserved strict singleton guards, legacy first/null behavior, and commit/rollback; a MySQL grammar dry run confirmed the original ordered `FOR UPDATE` and row limits. PHP lint, links, whitespace, and the 207-path staged fingerprint passed. Native write and concurrency Feature suites were not rerun; they require fixture writes on a persistent MySQL test database.

## Channel-independent Finance follow-up

Authorized local scope: Finance use cases and persistence, MCP input adaptation in Dios Vivo, existing standards, and isolated tests. Preserve exactly the deployed schema, historical receipt keys, SQL semantics, public MCP contracts, and shared ledger singleton behavior.

- [x] CI-AUDIT — Finance DTOs and the balance contract previously accepted a Gateway-named actor, the two write Actions selected receipt scope using MCP tool names, and one repository owned four persistence responsibilities. Evaluated existing balance, category search, movement search, and transaction adapters. The `tool` enum is part of the InnoDB receipt primary key `(business_id, user_id, tool, idempotency_key)`; existing integration, replay, and concurrency tests reference the historical representation.
- [x] CI-CODE — Finance uses `FinancialActor` and `FinanceOperation`. MCP adapts the existing verified actor at entry. `BusinessRepository` reuses the former balance reader and owns the business lock and balance update; `CategoryRepository` owns the category lock; `MySqlIdempotencyRepository` alone maps business operations to historical enum values. `BookRepository` and `BookRepositoryInterface` replace the earlier Finance movement writer and port without an alias. The `books` insert preserves exact money and unsigned IDs; dynamic reads still use `MovementSearchRepository`. Repository implementations are named after the resource, without an ORM prefix (`BookRepository`, `BusinessRepository`, `CategoryRepository`, `GatewayFinancialActorRepository`, `GatewayIntegrationRepository`); the ORM name remains only in the shared bases and imports.
- [x] CI-DOC — Existing standards now distinguish transport authentication, trusted identity, and business policy. The MCP example and explicitly illustrative HTTP/Job examples share `RegisterIncomeAction` and `RegisterIncomeDTO`. Architecture links and whitespace passed.
- [x] CI-VERIFY — Unit suite passed (182 tests, 577 assertions); the final focused architecture and receipt compatibility checks passed (6 tests, 87 assertions). A separate disposable MySQL 8.0.40 instance passed historical/cross-channel replay, conflict, concurrent same-key deduplication, expense, late-write rollback, exact decimals, range guard, and business isolation. Lint, links, whitespace, core dependency scan, and the 212-path staged fingerprint passed. No changes to schema, HTTP/MCP contracts, or Gateway; no working database access or Laravel migrations. The full database-backed Feature suite was not run.
- [x] CI-BOOK — After replacing the writer and contract with `BookRepository` and `BookRepositoryInterface`, focused registration and binding tests passed (13 tests, 132 assertions). The insert signature and method body match the staged implementation; no previous writer names remain in runtime, tests, or normative documentation.
