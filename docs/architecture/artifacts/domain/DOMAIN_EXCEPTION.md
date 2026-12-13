# DOMAIN EXCEPTION

## Quick Contract

- **Layer / location:** Domain / `app/Modules/{Module}/Domain/Exceptions/`.
- **Purpose:** Represent a violated domain invariant.
- **Input / output:** Invalid domain condition / domain exception.
- **Dependencies:** Framework-free PHP and Domain types.
- **Forbidden:** HTTP status, MCP response, transport or infrastructure details.
- **Consumers:** Application and Presentation boundaries handle/map the exception without changing its domain meaning.
- **Naming:** Follow the Naming Convention section below.

## Layer and location
domain. `app/Modules/{Module}/Domain/Exceptions/`

## Naming Convention

- **File / class:** `{InvariantFailure}Exception.php` / `{InvariantFailure}Exception` (for example, `InsufficientBalanceException`).
- **Namespace:** `App\\Modules\\{Module}\\Domain\\Exceptions`.
- **Rule:** Name the violated domain condition; do not encode HTTP/MCP status or transport in the name.

## Rules
- Represent violated domain invariant.
- No HTTP status or transport details.

## Example
`InsufficientBalanceException.php` (illustrative target PHP; not existing schema).

```php
<?php
declare(strict_types=1);

namespace App\Modules\Finance\Domain\Exceptions;
use DomainException;

final class InsufficientBalanceException extends DomainException {}
```

## Testing
Verify invariant triggers exception.
