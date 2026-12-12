# D06 — Implement Dios Vivo MCP MVP Tools

## Objective
Expose exactly five verified existing business capabilities through the central MCP Server, reusing transport-independent Actions and repository contracts without creating a second business architecture.

## Prerequisites
D05 accepted. Confirm each capability and contract against the D01 audit and the D02 baseline before coding. Read [MCP_SERVER_PLAN.md](MCP_SERVER_PLAN.md), `docs/architecture/MCP.md`, `docs/architecture/DIRECTORY_STRUCTURE.md`, `docs/architecture/DEPENDENCY_RULES.md` and the relevant artifact documents for each task.

## MVP catalogue
| ID | Tool | Operation | Access | Depends on |
| --- | --- | --- | --- | --- |
| D06-01 | `list_categories` | Read categories | Read | D05 accepted |
| D06-02 | `get_balance` | Read the single business balance | Read | D06-01 |
| D06-03 | `list_movements` | Read bounded income/expense movements | Read | D06-01 |
| D06-04 | `register_income` | Register one income movement | Write | D05-03, D06-01 |
| D06-05 | `register_expense` | Register one expense movement | Write | D06-04 |

There are exactly five Tools. Do not add aliases, Resources, Prompts, Apps, Skills, a custom catalogue or a searchable Tool group.

## Confirmed legacy behavior
| Capability | Existing source | Verified behavior to preserve |
| --- | --- | --- |
| Categories | `CategoryController@index`, `BookController@index`, `Category` model | Current fixtures have two root categories (income id 1, expense id 2) with children; return roots as stored rather than hard-coding them. `is_enabled` and soft deletes apply; the category page shows all children while the book page filters enabled children. |
| Balance | `Business::getBusiness()`, `businesses.saldo_total` | Single business row, created on first access; balance is a legacy `DOUBLE` column. |
| Movements | `ReportBookDiaryController@getBookRange`/`getBookRangeV2`, `Book::getDetailsOfBookInRangeDate` | Inclusive date range; default is the start of the month 12 months ago through tomorrow; category `0` means all, roots `1`/`2` select child categories, other IDs select exactly that category; newest date first; soft-deleted books excluded; category and `more_description` included. |
| Income/expense write | `BookController@store`, `Book::addDebeHaberBooks`, `Business::updateSaldoTotal` | Income stores `debe=0`, `haber=amount`, `saldo=amount`, `type=ingreso`; expense stores `debe=amount`, `haber=0`, `saldo=amount`, `type=egreso`; the business balance changes by income minus expense; the authenticated user is recorded. The legacy HTTP batch has no encompassing transaction (AUD-004); D06 write Tools must be atomic. The legacy write does not reject a negative business balance. |

## Shared implementation rules
- One Tool file per capability under `app/Mcp/Presentation/Tools/Finance/{Categories,Balances,Movements}/`.
- One Tool invokes one Application Action. Tools contain no Eloquent queries, raw SQL, business calculations or persistence decisions.
- Actions depend on Domain repository contracts. Infrastructure repositories own Eloquent access. Mappers convert models to Domain records/entities.
- Existing HTTP controllers remain responsible for HTTP representations. Where a D06 Action replaces legacy logic, update the controller minimally to delegate to it and run the mapped HTTP regression test.
- Remove `SmokeTestTool` from `McpServer::$tools` and delete the file in D06-01. Do not keep it as an uncovered alias.
- Use the official SDK APIs verified in 1.4.0: attributes `Name`, `Description`, `IsReadOnly`, `IsIdempotent`, `IsDestructive`; `schema(JsonSchema)` and `outputSchema(JsonSchema)`; `handle(Request): Response`; `Response::structured()` and `Response::error()`.
- Read Tools use `#[IsReadOnly]`. Write Tools use `#[IsIdempotent]` and `#[IsDestructive(false)]`.
- Amounts cross the MCP boundary as canonical decimal **strings**, never JSON floats. Dates use `Y-m-d`. Internal arithmetic uses integer cents or equivalent exact decimal logic; persistence preserves the existing `DOUBLE` columns.
- Validate that the argument set contains no caller identity/business keys (`user_id`, `actor_id`, `business_id`, `rol_id`, `role`, `business`) and no unknown keys. Reject before invoking the Action.
- On validation or expected domain failure, return `Response::error(json_encode(['error' => ['code' => '...', 'message' => '...']]))` with `isError: true`. Do not expose SQL, paths, traces or payload values. Unexpected exceptions remain handled by the D04 correlation middleware.
- Stable Tool error codes: `validation_error`, `not_found`, `result_limit_exceeded`, `idempotency_conflict`, `idempotency_in_progress`, `internal_error`.
- Each Tool has a focused test using both the SDK testing API and an authenticated HTTP request where practical. HTTP/Blade regression tests are required for every changed controller or model path.
- Tests use synthetic fixtures, an isolated database and no external network.

## Foundation created by D06-01
D05-02 creates the minimal business repository/mapper/profile and provider binding. D05-03 creates the transaction/idempotency slice. D06-01 completes only the remaining Finance slice reused by D06-02–D06-05; reuse the D05 classes rather than duplicating them:

```text
app/Modules/Finance/
  Domain/
    Contracts/{CategoryRepositoryInterface,MovementRepositoryInterface,BusinessRepositoryInterface}.php
    Entities/{CategoryRecord,MovementRecord,BusinessProfile}.php
    ValueObjects/{Money,MovementType}.php
  Application/
    Categories/{Actions,DTOs}/
    Balances/{Actions}/
    Movements/{Actions,DTOs}/
    Idempotency/                      # created by D05-03
    Contracts/                        # transaction/idempotency ports
  Infrastructure/
    Mappers/{CategoryMapper,MovementMapper,BusinessMapper}.php
    Repositories/{EloquentCategoryRepository,EloquentMovementRepository,EloquentBusinessRepository}.php
    Transactions/                     # D05-03 adapter
    Providers/FinanceServiceProvider.php
```

Extend the D05-02 `FinanceServiceProvider` with the remaining Finance bindings; it is already registered in `bootstrap/providers.php`. Do not move unrelated legacy models, controllers or routes.

## Task dependency sequence
| Task | Depends on | Status |
| --- | --- | --- |
| D06-01 | D05 accepted | Pending |
| D06-02 | D06-01 | Pending |
| D06-03 | D06-01 | Pending |
| D06-04 | D05-03, D06-01 | Pending |
| D06-05 | D06-04 | Pending |

## Tasks

- [ ] D06-01 — Implement `list_categories` and the Finance foundation
  - Depends on: D05 accepted.
  - Required reading: `docs/architecture/artifacts/presentation/TOOL.md`, `docs/architecture/artifacts/domain/REPOSITORY_CONTRACT.md`, `docs/architecture/artifacts/infrastructure/REPOSITORY.md`, `docs/architecture/artifacts/application/ACTION.md`, `docs/architecture/artifacts/application/DTO.md`, `app/Http/Controllers/CategoryController.php`, `app/Models/Category.php`.
  - Scope: complete the remaining Finance module slice listed above (reuse the D05-02 business repository and D05-03 transaction/idempotency classes); implement the category/movement repositories and mappers, `ListCategoriesDTO`/result shape, `ListCategoriesAction`, `ListCategoriesTool`; register the Tool in `McpServer`; remove and delete the smoke Tool; update the MCP discovery/execution tests.
  - Contract:
    - Name: `list_categories`; read-only.
    - Input: `include_disabled` boolean, optional, default `false`.
    - Output: `{ "categories": [ { "id": int, "name": string, "parent_id": int|null, "is_enabled": bool, "children": [ ... ] } ] }`.
    - Roots are ordered by `id`; children by `id`; soft-deleted categories excluded; descendants are one level only, matching the existing data model. When `include_disabled` is `false`, omit every category (root or child) whose `is_enabled` is false, so children of an omitted parent are not reachable in the returned tree.
    - At most 500 categories total. Exceeding the bound returns `result_limit_exceeded`; do not silently truncate.
    - No side effects. No business/user selector.
  - Acceptance: SDK discovers exactly the active catalogue; `tools/call` returns the bounded tree; `include_disabled` works; no database mutation; HTTP `GET /admin/category` behavior remains unchanged.
  - Verification: focused SDK tests plus `tests/Feature/Finance/CategoryTest.php` and the updated `tests/Feature/Mcp/McpServerTest.php`.
  - Evidence: pending.
  - Blockers: none recorded. If exact reuse would change the category Blade output, keep the controller unchanged and record the read-only query duplication as a legacy limitation; do not broaden into a controller refactor.

- [ ] D06-02 — Implement `get_balance`
  - Depends on: D06-01.
  - Required reading: `docs/architecture/artifacts/presentation/TOOL.md`, `docs/architecture/artifacts/domain/REPOSITORY_CONTRACT.md`, `app/Models/Business.php`, `app/Http/Controllers/BusinessController.php`.
  - Scope: reuse the D05-02 business repository/mapper, add `GetBalanceAction`, `GetBalanceTool`, central registration and focused tests. Do not create a second business repository.
  - Contract:
    - Name: `get_balance`; read-only.
    - Input: empty object; reject any supplied selector or identity key.
    - Output: `{ "business": { "id": int, "name": string, "currency": string, "balance": "1234.50", "updated_at": "Y-m-d H:i:s" } }`.
    - `balance` is the canonical decimal string of `businesses.saldo_total`; currency is the existing normalized value.
    - The business is always the server-side singleton; no `business_id` argument exists.
    - No side effects.
  - Acceptance: SDK discovery, empty-input execution, decimal formatting, authenticated-only access, no mutation, no caller-selected business.
  - Verification: focused Tool test plus the existing business/report regression tests that read the balance.
  - Evidence: pending.
  - Blockers: none recorded.

- [ ] D06-03 — Implement `list_movements`
  - Depends on: D06-01.
  - Required reading: `docs/architecture/artifacts/presentation/TOOL.md`, `docs/architecture/artifacts/domain/REPOSITORY_CONTRACT.md`, `app/Models/Book.php`, `app/Http/Controllers/ReportBookDiaryController.php`, `tests/Feature/Reports/ReportFilterTest.php`.
  - Scope: add the movement repository query/mapper, `ListMovementsDTO`, `ListMovementsAction`, `ListMovementsTool`, central registration and focused tests. Do not change the report controller unless a bounded delegation is proven equivalent.
  - Contract:
    - Name: `list_movements`; read-only.
    - Input:
      - `date_start` string `Y-m-d`, optional;
      - `date_end` string `Y-m-d`, optional;
      - `category_id` integer, optional, default `0`;
      - `type` enum `ingreso|egreso`, optional;
      - `page` integer, optional, default `1`, minimum `1`;
      - `per_page` integer, optional, default `25`, minimum `1`, maximum `100`.
    - Date rules: both dates omitted means the existing default range: the start of the month 12 months before the current month through tomorrow, inclusive (matching `Carbon::now()->subMonth(12)->startOfMonth()` through `Carbon::now()->addDay()`). If either date is supplied, both are required; this is stricter than the legacy HTTP fallback. `date_start <= date_end`; the inclusive span must not exceed 366 days. Invalid ranges return `validation_error`.
    - Category rules: `0` means all and includes labels for soft-deleted categories (legacy `withTrashed`); root `1`/`2` selects child category IDs only (legacy behavior, parent itself excluded); any other existing category selects exactly that ID. A missing category yields an empty page, matching the legacy filter behavior. In non-zero filters the legacy query eager-loads non-trashed categories, so a soft-deleted category may appear as `null`; preserve that distinction.
    - `type` filters the existing `ingreso`/`egreso` value; omitting it returns both.
    - Output: `{ "movements": [ { "id": int, "date": "Y-m-d", "type": "ingreso|egreso", "amount": "100.25", "debe": "0.00", "haber": "100.25", "saldo": "100.25", "description": string, "category": { "id": int, "name": string }|null, "user_id": int, "details": [ { "name": string, "price": "10.00" } ] } ], "pagination": { "page": int, "per_page": int, "total": int, "last_page": int }, "range": { "date_start": "Y-m-d", "date_end": "Y-m-d" } }`.
    - Ordering: `date` descending, then `id` descending for deterministic pagination. Soft-deleted books excluded. No unpublished totals are invented.
    - No side effects and no caller identity/business selection.
  - Acceptance: schemas, defaults, bounds, parent-category behavior, type filter, soft deletes, empty ranges, pagination and business scope verified; no mutation.
  - Verification: focused Tool tests plus `tests/Feature/Reports/ReportFilterTest.php`.
  - Evidence: pending.
  - Blockers: none recorded.

- [ ] D06-04 — Implement `register_income` and extract the shared movement write
  - Depends on: D05-03, D06-01.
  - Required reading: `docs/architecture/artifacts/application/ACTION.md`, `docs/architecture/artifacts/application/DTO.md`, `docs/architecture/artifacts/presentation/TOOL.md`, `docs/architecture/artifacts/domain/REPOSITORY_CONTRACT.md`, D05-03 contract, `app/Models/Book.php`, `app/Models/Business.php`, `app/Http/Controllers/BookController.php`, `tests/Feature/Finance/BookStoreTest.php`.
  - Scope:
    - Extract the existing single-entry write from `Book::addDebeHaberBooks` into a transport-independent `RegisterMovementsAction` and `RegisterMovementsDTO` (one entry for MCP, batch for the legacy controller). The Action owns movement rows, optional `more_description` rows and the net balance update. It does not impose a new transaction on the legacy controller.
    - Update `BookController@store` minimally to delegate its parsed entries to the Action, preserving the existing success/error messages, AJAX JSON shape, redirect behavior, recorded user/category/date/debe/haber/saldo values and the legacy batch's non-atomic boundary (AUD-004). The controller must remove its separate `Business::updateSaldoTotal($saldo)` call so the balance is updated exactly once by the Action. Do not fix AUD-004 as part of D06. Do not move unrelated book/report logic.
    - Add `RegisterIncomeTool`, register it, and execute the Action inside the D05-03 transaction/idempotency boundary so the MCP write is atomic while HTTP behavior is unchanged.
  - Contract:
    - Name: `register_income`; write; idempotent; non-destructive.
    - Input: `idempotency_key` string required (1–128 safe ASCII); `date` string `Y-m-d` required; `amount` decimal string required, greater than 0, at most 2 decimals, maximum `999999.99` (legacy `DOUBLE(8,2)`); `description` string required, 1–1000 characters; `category_id` integer required and existing/non-deleted.
    - Legacy compatibility: the MCP boundary requires an existing non-deleted category because the Tool must not create orphan references. Root/type compatibility and the category's `is_enabled` state are not enforced because the legacy write does not enforce them. Record this distinction in the Tool contract; do not invent a new income/expense-category rule without approval.
    - Behavior: create one book with `debe=0`, `haber=amount`, `saldo=amount`, `type=ingreso`, `user_id` from the authenticated token, then add `amount` to the single business balance. All writes occur in one transaction with the idempotency record.
    - Output: `{ "movement": { "id": int, "date": "Y-m-d", "type": "ingreso", "amount": "100.00", "debe": "0.00", "haber": "100.00", "saldo": "100.00", "description": string, "category": { "id": int, "name": string }, "user_id": int }, "balance_after": "1234.50" }`.
    - Replay with the same key and canonical payload returns the stored output unchanged; changed payload conflicts; no second book or balance change.
    - No insufficient-balance check is added; legacy income does not have one.
  - Acceptance: exact request creates one book and one balance increment (never two); idempotent replay is exact; changed-payload conflict; forced failure rolls back book, balance and idempotency; HTTP book store remains green with unchanged messages and values.
  - Verification: focused SDK/HTTP tests, `tests/Feature/Finance/BookStoreTest.php`, and D05-03 idempotency tests.
  - Evidence: pending.
  - Blockers: none recorded. If delegating the legacy batch to the Action cannot preserve R03 behavior within this bounded scope, stop and record the blocker rather than duplicating write logic in the Tool.

- [ ] D06-05 — Implement `register_expense`
  - Depends on: D06-04.
  - Required reading: same as D06-04, plus the D06-04 contract and shared Action/DTO.
  - Scope: add `RegisterExpenseTool`, register it, reuse `RegisterMovementsAction`, and add focused tests. Do not create a second write path or duplicate the income Action.
  - Contract:
    - Name: `register_expense`; write; idempotent; non-destructive.
    - Input: same fields and validation as `register_income`.
    - Behavior: create one book with `debe=amount`, `haber=0`, `saldo=amount`, `type=egreso`, `user_id` from the authenticated token, then subtract `amount` from the single business balance. All writes occur in one transaction with the idempotency record.
    - Output: `{ "movement": { "id": int, "date": "Y-m-d", "type": "egreso", "amount": "100.00", "debe": "100.00", "haber": "0.00", "saldo": "100.00", "description": string, "category": { "id": int, "name": string }, "user_id": int }, "balance_after": "900.00" }`.
    - Legacy compatibility: the existing write does not reject expenses that exceed the available balance, so the business balance may become negative. Preserve that behavior and document it; do not add an insufficient-funds rule in this phase.
    - Same idempotency, conflict and rollback semantics as income.
  - Acceptance: expense movement and balance decrement verified; negative balance is handled exactly as legacy; idempotency and rollback verified; HTTP behavior unchanged.
  - Verification: focused SDK/HTTP tests, `tests/Feature/Finance/BookStoreTest.php`, and D05-03 idempotency tests.
  - Evidence: pending.
  - Blockers: none recorded.

## Exclusions
Accounts, currencies, transfers, movement update/delete, closures, reports, custom catalogue, ToolSearch, Resources, Prompts, Apps, Skills, streaming, Gateway, WhatsApp, AI providers and production deployment. No multi-business model and no per-user ledger isolation.

## Acceptance
All five Tools are explicitly registered, discovered and executed with correct schemas. Reads are bounded and side-effect-free. Writes are atomic, idempotent and use the authenticated actor. Existing HTTP/Blade behavior remains unchanged. No Tool contains direct Model, DB or business logic. Unsupported capabilities are documented as excluded rather than invented.
