# MCP SERVER

## Layer and location
presentation. `app/Mcp/Presentation/Servers/`

## Rules
- Register tools explicitly using official SDK; one central DiosVivoServer registers approved tools.
- No business logic or custom protocol implementation; verify SDK API in D04.

## Example
`DiosVivoServer.php` (illustrative target PHP; not existing schema).

```php
<?php
declare(strict_types=1);

namespace App\Mcp\Presentation\Servers;
use Laravel\Mcp\Server;
use App\Mcp\Presentation\Tools\Expenses\CreateExpenseTool;

final class DiosVivoServer extends Server {
    protected array $tools = [CreateExpenseTool::class];
}
```

## Testing
Test initialization and discovery.
