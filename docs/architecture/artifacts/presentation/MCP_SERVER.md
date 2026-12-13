# MCP SERVER

## Quick Contract

- **Layer / location:** Presentation / `app/Mcp/Presentation/Servers/McpServer.php`.
- **Purpose:** Expose the single Dios Vivo MCP server and register approved Tools.
- **Dependencies:** Laravel MCP SDK base class and explicitly registered Presentation Tools.
- **Allowed:** Server metadata, instructions and Tool registration through supported Laravel MCP routing.
- **Forbidden:** Business rules, persistence, authorization decisions or custom protocol implementation.
- **Special:** Keep the agreed custom namespace/path; do not create duplicate Server classes or treat the generator default as a second server.
- **Naming:** Follow the Naming Convention section below.

## Layer and location
Presentation. `app/Mcp/Presentation/Servers/McpServer.php`.

## Naming Convention

- **File / class:** `McpServer.php` / `McpServer` exactly.
- **Namespace:** `App\\Mcp\\Presentation\\Servers` exactly; do not use the SDK's generator-default namespace or create a duplicate Server class.
- **SDK base class:** Preserve the exact `Laravel\\Mcp\\Server` name; register the application class through the documented Laravel MCP route.

## Responsibility
The single Dios Vivo MCP server is an inbound protocol adapter. It exposes server metadata and explicitly registers approved Tools. It contains no business rules, persistence access, authorization decisions or custom protocol implementation.

## SDK contract
The Laravel MCP base class is `Laravel\Mcp\Server`. The application class is named `McpServer` as agreed for this project; do not confuse the application class with the SDK base class. Register it through the official `routes/ai.php` mechanism using `Mcp::web()` for the remote MVP endpoint.

Laravel's generator defaults to `app/Mcp/Servers`. D04 verified the custom PSR-4 path, SDK discovery and generator workflow, so the accepted class stays in `app/Mcp/Presentation/Servers`; never keep duplicate Server classes or treat the generator default as a second application server.

## Example
Illustrative structure only; confirm attributes and registration against the Composer-locked SDK version.

```php
<?php

declare(strict_types=1);

namespace App\Mcp\Presentation\Servers;

use App\Mcp\Presentation\Tools\Finance\Movements\RegisterIncomeTool;
use Laravel\Mcp\Server;
use Laravel\Mcp\Server\Attributes\Instructions;
use Laravel\Mcp\Server\Attributes\Name;
use Laravel\Mcp\Server\Attributes\Version;

#[Name('Dios Vivo')]
#[Version('1.0.0')]
#[Instructions('Access authorized Dios Vivo financial capabilities.')]
final class McpServer extends Server
{
    protected array $tools = [
        RegisterIncomeTool::class,
    ];
}
```

## Testing
Test authenticated initialization, metadata, exact Tool discovery and execution. Verify the class is resolved from the agreed namespace and only one Server is registered.
