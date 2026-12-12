# APPLICATION EXCEPTION

## Layer and location
application. `app/Modules/{Module}/Application/Exceptions/`

## Rules
- Represent use-case failure without transport status.
- Map to HTTP/MCP errors at boundaries.

## Example
`ExpenseNotFoundException.php` (illustrative target PHP; not existing schema).

```php
<?php
declare(strict_types=1);

namespace App\Modules\Finance\Application\Exceptions;
use RuntimeException;

final class ExpenseNotFoundException extends RuntimeException {}
```

## Testing
Verify failure mapping.
