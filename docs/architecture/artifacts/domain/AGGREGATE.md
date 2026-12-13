# AGGREGATE

## Quick Contract

- **Layer / location:** Domain / `app/Modules/{Module}/Domain/Aggregates/`.
- **Purpose:** Define a consistency boundary whose root protects aggregate invariants.
- **Input / output:** Domain operations / valid aggregate state.
- **Dependencies:** Domain entities and value objects only.
- **Allowed:** Enforce invariants at the aggregate root.
- **Forbidden:** Persistence, infrastructure, Laravel or transport concerns.
- **Special:** Existing example is illustrative and single-currency; actual business rules require audit.
- **Naming:** Follow the Naming Convention section below.

## Layer and location
domain. `app/Modules/{Module}/Domain/Aggregates/`

## Naming Convention

- **File / class:** `{AggregateRoot}.php` / `{AggregateRoot}` (for example, `Account.php` / `Account`).
- **Namespace:** `App\\Modules\\{Module}\\Domain\\Aggregates`.
- **Methods:** Name domain operations in camelCase; name the class for the aggregate root, not its table.

## Rules
- Define consistency boundary and enforce invariants at root.
- Illustrative single-currency account only; actual rules require audit.

## Example
`Account.php` (illustrative target PHP; not existing schema).

```php
<?php
declare(strict_types=1);

namespace App\Modules\Finance\Domain\Aggregates;
use App\Modules\Finance\Domain\ValueObjects\Money;

final class Account {
    public function __construct(public readonly string $id, private int $balance) {}
    public function debit(Money $amount): void {
        if ($amount->minorUnits > $this->balance) {
            throw new \DomainException('Insufficient balance.');
        }
        $this->balance -= $amount->minorUnits;
    }
}
```

## Testing
Verify invariants and atomic persistence.
