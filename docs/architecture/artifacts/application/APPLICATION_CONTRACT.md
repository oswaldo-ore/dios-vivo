# APPLICATION CONTRACT

## Layer and location
application. `app/Modules/{Module}/Application/Contracts/`

## Rules
- Define technical ports needed by use cases.
- No framework types in ports.

## Example
`TransactionManagerInterface.php` (illustrative target PHP; not existing schema).

```php
<?php
declare(strict_types=1);

namespace App\Modules\Finance\Application\Contracts;
use Closure;

interface TransactionManagerInterface {
    public function run(Closure $operation): mixed;
}
```

## Testing
Verify adapter behavior.
