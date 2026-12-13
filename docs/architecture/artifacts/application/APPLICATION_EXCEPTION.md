# APPLICATION EXCEPTION

## Quick Contract

- **Layer / location:** Application / `app/Modules/{Module}/Application/Exceptions/`.
- **Purpose:** Represent an application/use-case failure independently of transport.
- **Input / output:** Failure condition / typed application exception.
- **Allowed:** Use-case failure semantics meaningful to Application.
- **Forbidden:** HTTP status codes, MCP response objects or transport-specific error payloads.
- **Consumers:** Presentation boundaries map the exception to the appropriate transport response.
- **Testing:** Verify failure mapping at the boundary.
- **Naming:** Follow the Naming Convention section below.

## Layer and location
application. `app/Modules/{Module}/Application/Exceptions/`

## Naming Convention

- **File / class:** `{Failure}Exception.php` / `{Failure}Exception` (for example, `ExpenseNotFoundException`).
- **Namespace:** `App\\Modules\\{Module}\\Application\\Exceptions`.
- **Rule:** Name the use-case/application failure, not an HTTP status or transport response.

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
