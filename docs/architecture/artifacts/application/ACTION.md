# ACTION

## Layer and location
application. `app/Modules/{Module}/Application/{Context}/Actions/`

## Rules
- One Action file per feature; one public execute method.
- Inject repository contracts through the constructor; NEVER query Model, Eloquent, DB facade or raw SQL.
- Use domain invariants, trusted actor authorization and transaction ports.
- Split complex logic into focused private methods or cohesive collaborators; avoid generic CRUD Actions.
- Enforce persistent idempotency for retryable writes; example omits its implementation and is not production-ready.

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
            $this->authorizer->authorizeCreation($dto->actor_id, $dto->account_id);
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

## Testing
Test success, denial, invariants, rollback and duplicate writes when applicable.
