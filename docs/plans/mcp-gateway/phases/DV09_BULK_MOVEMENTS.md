# DV09 — MCP bulk movement registration

## Scope and decisions

- Use one `RegisterMovementBatchAction` for the web and MCP batch. Preserve the numeric web net and current ledger semantics. The original `books` string wire format was superseded by the structured `movements` collection in [GA02](GLOBAL_ARCHITECTURE_REVIEW.md).
- Web derives `user_id` from the authenticated session in `RegisterMovementBatchRequest::toDto()`. MCP takes the ID from the verified delegated user. Both pass a string to Finance and ignore any caller-supplied identity.
- MCP accepts one nonempty ordered list with mixed income and expenses, differing dates/categories and zero or more details. Validate the entire request before writing. Lock the first business row, check for a receipt, then validate and lock every distinct non-deleted category before the first insert. Preserve the prior MCP category and negative-balance policies.
- The web details modal derives an initial total, but the server stores the movement amount and details independently. Do not add a detail-sum constraint. Use exact decimal strings for MCP amounts and prices and exact decimal arithmetic for the net; details do not alter the balance.
- The existing receipt table restricts `tool` to two historical values. Append `register_movements` in a forward migration and reuse its JSON result, scope and primary key. Keep historical enum members and receipts intact. A receipt contains ordered movement IDs and final balance; its fingerprint includes normalized movement fields and ordered detail names/prices. Equal retries return the stored result before category/write operations; a different payload with the same key conflicts.
- `books` and the business ledger already store decimals, but `more_description_books.precio` is `DOUBLE`. Convert that column in place with Laravel Schema Builder to `DECIMAL(30,6)`. Whole prices are valid without a fractional part; MySQL stores them with trailing zeros. MCP retains its existing two-fractional-digit input limit. The owner accepted MySQL rounding when reducing precision. Web and MCP both use the same `precio` field. No second price column, new tables, or historical migration edits.
- Keep both PAT checks, actor attribution and existing managed-write confirmation metadata. Gateway confirms the entire batch as one `tools/call`. No local confirmation store or Gateway changes. Re-register only the new Tool when preparing cutover; release requires schema verification and Gateway catalog refresh through the existing discovery mechanism.

## Contract

The current SDK catalog is `list_categories`, `create_category`, `get_balance`, `list_movements`, and `register_movements`. The individual income and expense Actions, their DTOs, the shared abstract Action and the exclusive unit suite were removed after the Tools stopped consuming them. Historical `FinanceOperation` members and receipt mappings remain; web and MCP batch writes still use `RegisterMovementBatchAction`.

Administration and `register_movements` share a nonempty `movements` array. Each item has `type` (`ingreso` or `egreso`), `date` (`YYYY-MM-DD`), `category_id` (positive integer), `amount` (positive decimal string with up to two fractional digits, at most `9999999999999999.99`), and optional `description` (trimmed, within the existing length limit). `more_description` may be absent or an array of `{name, price}`; name is nonempty and fits the existing 255-character column, and price is a positive decimal string with up to six fractional digits. The browser sums detail prices exactly before rounding the suggested movement total to cents. A nonempty batch may have a zero net.

MCP requires `idempotency_key` (existing safe ASCII rules); administration accepts it optionally in the body. Both use the authenticated actor and the existing business/actor/operation/key scope. Preserve order and the canonical encoding of previously valid payloads in fingerprints; absent and empty detail arrays are equivalent. MCP returns `{movement_ids: string[], balance: string}`, and the administrative JSON response returns its net as a decimal string. Reusing a key for different movements returns `idempotency_conflict` in MCP or HTTP 409 in administrative JSON. Stay within the existing MCP request-body cap.

## Checklist

- [x] **DV09-01 — Verify reuse and storage constraints.** Dependencies: delegated C05/C06 and current Finance implementation. Read-only, medium, orchestrator. Evidence: traced both Tool adapters, the web batch Action, `BookRepository`, category locks, historical receipt enum/JSON, and the detail modal and `DOUBLE` column. No active runtime consumer outside the old Tools was found for the individual write Actions; direct tests still cover them. No database query or DDL was run for this review.
- [x] **DV09-02 — Prepare forward storage changes.** Both forward migrations use Laravel Schema Builder and Query Builder without handwritten statements or direct PDO access. The price migration uses one Schema Builder change in each direction. PHP lint and Laravel's database-free statement generation passed for `DECIMAL(30,6)` and rollback to `DOUBLE`.
- [x] **DV09-03 — Adapt the shared batch use case.** The web adapter retains its request and response shape. Both adapters share one Action and the same ledger/detail insert sequence. Unit tests verify validation before insertion, deterministic category locks, exact net, receipt replay/conflict, ordered detail fingerprints and rollback boundaries. The combined Finance/Request parity run passed (70 tests, 289 assertions); database verification remains in DV09-06.
- [x] **DV09-04 — Replace the MCP tool and fixtures.** Both old Tools were removed; the individual Finance Actions/DTOs and delegated credentials remain. Pure SDK tests verified closed nested schemas and managed idempotency metadata. The MCP server, protocol fixture and dual credential suite passed (28 tests, 535 assertions), including the five-tool catalog.
- [ ] **DV09-05 — Verify the forward migrations on disposable MySQL.** Apply, rollback and reapply passed for the superseded 12-place revision (1 test, 103 assertions). The six-place revision requires approval of the new hash before its isolated rehearsal.
- [ ] **DV09-06 — Verify batch acceptance.** The previous schema and regression run passed 77 tests (1,067 assertions) with the 12-place revision. After DV09-05, rerun database regressions for the six-place schema.

## File inventory

| Disposition | Files | Reason |
| --- | --- | --- |
| MODIFY | `app/Modules/Finance/Application/Movements/{Actions/RegisterMovementBatchAction,DTOs/RegisterMovementBatchDTO}.php`; `app/Http/{Requests/RegisterMovementBatchRequest,Controllers/BookController}.php` | Share batch execution and preserve the web contract. |
| MODIFY | `app/Modules/Finance/Domain/Contracts/{BookRepositoryInterface,BusinessRepositoryInterface,IdempotencyRepositoryInterface}.php`; `app/Modules/Finance/Domain/Enums/FinanceOperation.php`; `app/Modules/Finance/Infrastructure/Repositories/{BookRepository,BusinessRepository,MySqlIdempotencyRepository}.php` | Reuse existing ledger/detail persistence and receipts. |
| KEEP | `app/Models/{Book,MoreDescriptionBook}.php`; category repository/contract | Existing relationships and category checks. |
| MODIFY | Remaining Finance Actions, DTOs and direct tests that used the identity wrapper; Finance MCP Tools | Pass the verified user ID as a string while retaining existing use cases and authorization. |
| REMOVE | `app/Modules/Finance/Domain/ValueObjects/FinancialActor.php` | Finance adapters and DTOs use the verified user ID string directly. |
| REPLACE | `app/Mcp/Presentation/Tools/Finance/RegisterMovementsTool.php` (new replacement), `MovementWriteInput.php` (adapted) | One authenticated batch adapter and nested schemas. |
| REMOVE | `app/Mcp/Presentation/Tools/Finance/{RegisterIncomeTool,RegisterExpenseTool}.php` | Replaced entries; verify references before deletion. |
| MODIFY | `app/Mcp/Presentation/Servers/McpServer.php`, `app/Mcp/Presentation/Middleware/CorrelateMcpErrors.php`, `docs/architecture/MCP.md` | SDK catalog, scoped error correlation and current documentation. |
| KEEP | MCP route and dual credential middleware, Gateway, historical migrations and existing web routes/Blade | No trust-boundary or legacy web contract changes. |
| MODIFY | `tests/Feature/Mcp/{McpServerTest,FinanceMcpCatalogTest,FinanceWriteToolsTest,FinanceWriteConcurrencyTest,GatewayProtocolFixtureTest}.php`; `tests/Fixtures/Mcp/gateway-2025-11-25.json` | Replace protocol expectations and prove whole-batch behavior. |
| MODIFY | `tests/Feature/Mcp/MovementBatchStorageMigrationTest.php`, `tests/Unit/Finance/{MovementWriteInputTest,RegisterMovementBatchActionTest}.php` | Extend coverage with exact schema gates, normalized inputs and transaction behavior. |
| MODIFY | `database/migrations/` via two new forward migration files only | Add a receipt enum member and convert the existing detail price to decimal. |

## DDL approval gate

| Forward migration | SHA-256 | Approval |
| --- | --- | --- |
| `2026_12_21_000001_add_register_movements_to_mcp_idempotency_records.php` | `df18acb89d7d2b7793e466f4af7817da4fc1297561d1976cd2230b1f909e1cb6` | Approved for isolated rehearsal |
| `2026_12_21_000002_convert_movement_detail_price_to_decimal.php` | `f2da96ae9f000f2a5578efc03c998a948916f3eb2ab79092dd524ed65e38c01f` | Pending isolated rehearsal approval |

Use `MovementBatchStorageMigrationTest.php` only after explicit approval of both current hashes. Start with an empty, exclusive, offline disposable MySQL schema staged with the historical migrations and no DV09 migrations. Run the fixture with `MCP_DV09_EXCLUSIVE_REHEARSAL=1` and the matching `MCP_DV09_ENUM_APPROVED_SHA256` and `MCP_DV09_PRICE_APPROVED_SHA256` values. Laravel generates the schema statements; MySQL may take metadata locks or rebuild the table. The receipt migration refuses rollback while batch receipts exist. The price migration delegates conversion to MySQL; rollback does not restore digits lost in the forward conversion. Working database changes and release remain separate gates.

The owner first approved the listed receipt hash and the now-superseded second-column hash. That Builder rehearsal passed and restored the historical schema on disposable MySQL (125 assertions).

The owner then approved the superseded 12-place in-place conversion hash (`b6b90fb4d216af8fb608368c93782c79f0f17cc8724cef00f18c1e5934e29db3`) for isolated apply/rollback/reapply and synthetic regression. That approval does not cover the six-place revision. No working database access was authorized.

## Reusable movement Actions

Execution scope: refactor the current web and MCP write paths and their shared Finance contracts. Keep the public web and MCP wire formats, exact decimal semantics, existing stored discriminants and receipts, and the single ledger transaction. Prepare channel-neutral application contracts for use by future adapters; no new REST endpoint or DDL is in scope. Use isolated MySQL and [the testing strategy](../../../architecture/TESTING_STRATEGY.md).

- [x] **DV09-R01 — Targeted contract audit.** Traced both adapters, typed/decimal compatibility, same-connection writes and locks, stored receipt representation and exact fingerprint bytes. Added `Domain/Enums/MovementType.php` and used it in the MCP schema. The retained legacy write policy is documented below.
- [x] **DV09-R02 — Typed Finance core.** The batch coordinates the outer transaction, calls the transaction-bound single write Action, updates balance once and stores the receipt in that transaction. Public DTO construction is compatible with `BaseDTO::from()` and preserves the historical fingerprint. The scoped offline Unit run passed 65 tests.
- [x] **DV09-R03 — Web and MCP adapters.** Web parses `books` once at the boundary and returns numeric net; MCP preserves strict JSON shape handling and returns the same ordered IDs and balance. The isolated MySQL feature run covered both entry points and passed 119 tests.
- [x] **DV09-R04 — Integration acceptance.** Verified isolated web and MCP writes, multiple details, exact money, actor boundaries, historical fingerprint, replay/conflict, rollback and concurrent writes. The final scope passed 119 Feature tests and 85 Unit/architecture tests. No obsolete runtime or test references were found. [Command results](../HISTORY.md#2026-12-23--typed-movement-registration).

**Shared business policy:** Dios Vivo uses one active `businesses` row. The normal dashboard initializes it through `Business::getBusiness()`; the write endpoint does not initialize it. Git history confirms that web registration updates the shared balance whenever the row exists (`0a78243`, `f89c470`, `0d18f42`, and `3a6789a`). The owner authorized continuing the refactor with the existing behavior. For this endpoint only, retain the historical behavior when the row is missing; other consumers must require it. The batch applies the net exactly once when the row exists. Do not broaden the legacy exception or introduce a selector for businesses.

**Compatibility evidence:** the web request returns a numeric net and keeps its JSON error and redirect handling. MCP requires a keyed nonempty ordered list, strict nested JSON shapes and positive decimal strings; it returns ordered movement IDs and the final balance. Keyed normalization and all category locks precede writes. Hash exactly the existing ordered fields (`type`, `date`, `category_id`, `amount`, `description`, `details`, with `nombre` and `precio` per detail) using the current JSON flags; replay must use the existing receipt. Maintain the trusted actor and no independent commit for per-movement persistence.

**Typed boundary:** the shared batch input carries the trusted user ID, an ordered collection of `MovementDTO` values and an optional idempotency key. `MovementDTO` holds the backed `MovementType` and ordered `MovementDetailDTO` values. The single write Action requires the existing ledger transaction and returns the stored ID; the batch alone locks categories, applies the net and coordinates receipts. The legacy web exception is an execution policy. REST can reuse these contracts when it is introduced. Existing migrations and the framework's database test guard stay unchanged.

## DTO validation compliance

The owner authorized this correction for the Gateway/WhatsApp/MCP/Finance integration and its affected consumers. This section supersedes the previous DTO factories and the missing-business flag on the input DTO. No new feature, schema migration, Docker resource or development database write is authorized. Local test commands and isolation follow the [testing strategy](../../../architecture/TESTING_STRATEGY.md).

- [x] **DTO01 — Inventory and shared contract.** Compared local `main`, `origin/main`, index, worktree and untracked DTOs; checked all pre-correction `BaseDTO` subclasses and factory callers. Centralized validation and retained rule-free typed construction. The local BaseDTO/Finance smoke run passed 40 tests / 167 assertions.
- [x] **DTO02 — Finance and MCP.** Moved shared validation into the input DTOs, removed the keyed parsing service and obsolete factories, and migrated the four data-bearing Finance tools and the administrative movement Request. The web entry point explicitly selects the existing unkeyed missing-business policy. Local tests verified nested validation, typed hydration, the fixed receipt fingerprint, web compatibility, replay, rollback and concurrency.
- [x] **DTO03 — Gateway, WhatsApp and administrative consumers.** Classified changed DTOs and migrated seven data-bearing Requests. Verified DTO construction, rules and messages, administrative accounts, delegated login, settings and panel behavior locally. Full WhatsApp filesystem durability is tracked in DTO04.
- [x] **DTO04 — Verification evidence.** The final DTO/Finance/MCP and repository coverage passed 221 tests / 1,581 assertions, with concurrency enabled. The initial suite's Windows fixture contamination was corrected under [GA03-T](GLOBAL_ARCHITECTURE_REVIEW.md); the later full run passed 657 tests / 4,310 assertions with eight skips. Docker removal and PR publication are separate approvals.

  Successful directory synchronization still requires a compatible host. See [HISTORY](../HISTORY.md#2026-12-23--integration-dto-validation).

### Previous Docker test resources

- No temporary Dios Vivo test containers remain. Preserve `dios-vivo-mysql-1`, `dios-vivo-redis-1`, `dios-vivo_default`, manual images and manual database volumes.
- Removal candidates with no attached containers: images `dios-vivo-d00d03-verify-php:8.3`, `dios-vivo-d04-deps-verify-php:8.3`, `dios-vivo-d03-l12-php:8.2`, `dios-vivo-d03-l13-php:{8.1,8.3}`, `dios-vivo-d02-php:8.1`, `dios-vivo-d02-verify-php:8.1`, `dios-vivo-divo-d02-verify-php:8.1`; empty network `dios-vivo-d03-l13_default`.
- Unattached temporary test volumes: vendor caches under `dios-vivo-{d02,d02-verify,d03-l12,d03-l13,divo-d02-verify}`, Composer caches under `dios-vivo-{d02,d02-verify,d03-l12,d03-l13}`, and `db_test_data` volumes under the same five test projects. Treat database volumes as synthetic-test data based on project labels and do not delete without owner authorization. Unattributed dangling images and volumes were excluded.
