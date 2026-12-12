# MCP SERVER

## Layer and location
presentation. `app/Modules/{Module}/Presentation/Mcp/Servers/`

## Rules
- Register tools explicitly using official SDK; shared technical server may live in app/Mcp/Servers/.
- No business logic or custom protocol implementation; verify SDK API in D04.

## Example
`FinanceServer.php` (illustrative target PHP; not existing schema).

```php
<?php
declare(strict_types=1);

namespace App\Modules\Finance\Presentation\Mcp\Servers;
use Laravel\Mcp\Server;
use App\Modules\Finance\Presentation\Mcp\Expenses\Tools\CreateExpenseTool;

final class FinanceServer extends Server {
    protected array $tools = [CreateExpenseTool::class];
}
```

## Testing
Test initialization and discovery.
