# DOMAIN EXCEPTION

## Layer and location
domain. `app/Modules/{Module}/Domain/Exceptions/`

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
