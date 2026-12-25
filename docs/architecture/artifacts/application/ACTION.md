# ACTION

## Quick Contract

- **Layer / location:** Application / `app/Modules/{Module}/Application/{Context}/Actions/`.
- **Purpose:** Execute one complete application use case.
- **Input / output:** Typed use-case input / the simplest explicit result contract, or `void`.
- **Dependencies:** Constructor-injected Domain repository contracts and framework-free Application ports.
- **Required method:** One public `execute()`.
- **Allowed:** Use-case decisions, ordering, authorization invocation, transaction boundary, focused private methods, persistence through ports.
- **Forbidden:** Direct Model/Eloquent queries, DB facade, raw SQL, transport types, generic CRUD wrappers, or moving the complete use case into a Service.
- **Consumers:** Presentation adapters (HTTP, MCP, Jobs) invoke the same Action through channel-neutral DTOs.
- **Special:** Finance write Actions select their own operation and preserve shared-ledger, trusted-actor, idempotency and same-connection rules; see full specification and dependency standards.
- **Naming:** Follow the Naming Convention section below.

## Layer and location
application. `app/Modules/{Module}/Application/{Context}/Actions/`

## Naming Convention

- **File / class:** `{Feature}Action.php` / `{Feature}Action`.
- **Public method:** Exactly `execute()`; keep helper methods private.
- **Namespace:** `App\Modules\{Module}\Application\{Context}\Actions`.
- **Variables and parameters:** Use camelCase for Action variables and parameters.

## Rules
- One Action file per feature; one public execute method.
- An Action is the application entry point for one complete use case: it owns the use-case steps, their ordering, decisions, transaction scope and any result. Use a transaction port where needed; do not move the use case into a helper Service or repository.
- Inject repository contracts through the constructor; NEVER query Model, Eloquent, DB facade or raw SQL.
- Repositories perform persistence; an Action decides when and why to call them. A thin Action that validates/adapts a read and calls one repository port is legitimate when that is the complete use case.
- Use domain invariants, trusted actor authorization and transaction ports.
- Trust the typed input contract. Do not recheck required fields, types, formats, numeric bounds or collection shape in the Action or in a collaborator. These checks belong to the [input DTO](DTO.md#rules).
- Keep authorization, existence, ownership, allowed state transitions and other use-case decisions in the Action. An authenticated ID's format is input validation; whether its actor may perform the operation is authorization.
- Prefer focused private methods for decomposition. Extract a collaborator only for a distinct capability with a clear boundary; sharing helper implementation or invariant/shape methods is acceptable, but a helper must not become another use-case entry point or own the whole flow. Avoid generic CRUD Actions.
- Enforce persistent idempotency for retryable writes; example omits its implementation and is not production-ready.
- Keep Finance write Actions channel-independent. Their DTOs carry a trusted `user_id` string from the adapter. The Action applies business authorization and selects its `FinanceOperation` internally. Preserve existing shared-ledger behavior and policy.
- For movement registration, the movement type determines the ledger direction. An idempotency key governs replay and receipts; it must not redefine the amount or direction of a movement.
- Compute batch nets with exact decimal arithmetic and apply the net within the same transaction as its movements, details, and any receipt. A nonempty zero-net batch still records its movements.
- The Action decides write ordering and owns the complete transaction. All participating write ports must use that transaction's connection. `BusinessRepositoryInterface::run()` opens the shared ledger transaction and `lockFirst()` locks the single active business row inside it; category locking is separate persistence work. `BookRepositoryInterface` writes the ledger movement in `books`; the separate `IdempotencyRepositoryInterface` handles receipts.
- `Search{PluralResource}Action` receives the validated search DTO and passes its criteria to repository contracts. Keep use-case decisions, such as the effective movement period, in the Action; criteria mapping belongs in the DTO and query composition in the repository.

## Return contract

- Use `void` when successful completion has no value for the caller. Use a nullable return type only when absence is a distinct outcome.
- Use a scalar, enum, Value Object, an existing model or collection, or a documented `list<T>` for a single value or a sequence. Use `float` only where its precision is correct for the domain. A model result does not authorize direct persistence or lazy loading in an Action.
- Use a typed result DTO for a compound result with named fields. Do not wrap single scalars or existing types solely to return a DTO.
- Do not return associative result arrays, `stdClass`, untyped generic objects, or `mixed` without an explicit, justified boundary. Keep HTTP and MCP response mapping in Presentation.

## Review criteria
- Can the use-case ordering and decisions be understood from the Action?
- Is transaction scope explicit at the use-case boundary, with persistence mechanics left to Infrastructure?
- Does each collaborator provide a distinct capability, rather than forwarding the entire use case?
- Is a one-port Action the natural complete read use case, rather than an unnecessary wrapper around a sibling Service?

## Example
`CreateExpenseAction.php` (illustrative target PHP; not existing schema).

```php
<?php
declare(strict_types=1);

namespace App\Modules\Finance\Application\Expenses\Actions;
use App\Modules\Finance\Application\Expenses\DTOs\CreateExpenseDTO;
use App\Modules\Finance\Application\Contracts\ExpenseAuthorizerInterface;
use App\Modules\Finance\Application\Contracts\IdGeneratorInterface;
use App\Modules\Finance\Application\Contracts\TransactionManagerInterface;
use App\Modules\Finance\Domain\Contracts\ExpenseRepositoryInterface;
use App\Modules\Finance\Domain\Entities\Expense;
use App\Modules\Finance\Domain\ValueObjects\Money;

final readonly class CreateExpenseAction {
    public function __construct(
        private ExpenseRepositoryInterface $expenses,
        private ExpenseAuthorizerInterface $authorizer,
        private IdGeneratorInterface $ids,
        private TransactionManagerInterface $transactions,
    ) {}
    public function execute(CreateExpenseDTO $dto): Expense {
        return $this->transactions->run(function () use ($dto): Expense {
            $this->authorizer->authorizeCreation($dto->user_id, $dto->account_id);
            $expense = $this->buildExpense($dto);
            $this->expenses->save($expense);
            return $expense;
        });
    }
    private function buildExpense(CreateExpenseDTO $dto): Expense {
        return new Expense($this->ids->generate(), $dto->account_id,
            new Money($dto->amount, $dto->currency));
    }
}
```

## Finance channel-independent writes

Web and MCP use `RegisterMovementBatchAction` with `RegisterMovementBatchDTO`. The Action owns ordering, the shared transaction and the balance update; the adapters supply the trusted user ID and typed, validated input. `RegisterMovementAction` writes one movement and its details in its caller's open ledger transaction and returns the movement ID. It does not open a second transaction or update the balance. Receipt lookup, fingerprinting and persistence compose with the batch transaction. See the [MCP Tool](../presentation/TOOL.md), [web Controller](../presentation/CONTROLLER.md) and [dependency rules](../../DEPENDENCY_RULES.md).

Infrastructure alone maps neutral Finance operation values to the historical `mcp_idempotency_records.tool` representation (the concrete design uses `MySqlIdempotencyRepository`). Preserve historical key behavior and schema; the transport-specific column is not a core contract.

Moving the whole use case to a Service is prohibited:

```php
final readonly class RegisterAction {
    public function __construct(private RegistrationService $service) {}
    public function execute(RegisterDTO $dto): Result {
        return $this->service->execute($dto); // hides the Action's entire use case
    }
}
```

## Testing
Test success, denial, invariants, rollback and duplicate writes when applicable.
