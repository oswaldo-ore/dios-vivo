# MCP SERVER

## Layer and location
Presentation. `app/Mcp/Presentation/Servers/McpServer.php`.

## Responsibility
The single Dios Vivo MCP server is an inbound protocol adapter. It exposes server metadata and explicitly registers approved Tools. It contains no business rules, persistence access, authorization decisions or custom protocol implementation.

## SDK contract
The Laravel MCP base class is `Laravel\\Mcp\\Server`. The application class is named `McpServer` as agreed for this project; do not confuse the application class with the SDK base class. Register it through the official `routes/ai.php` mechanism using `Mcp::web()` for the remote MVP endpoint.

Laravel's generator currently writes to `app/Mcp/Servers`. D04 must verify the custom PSR-4 path and generator workflow. If the generator cannot target the agreed path safely, generate to its default and move the class with matching namespace/imports; never keep duplicate Server classes.

## Example
Illustrative structure only; confirm attributes and registration against the Composer-locked SDK version.

```php
<?php

declare(strict_types=1);

namespace App\\Mcp\\Presentation\\Servers;

use App\\Mcp\\Presentation\\Tools\\Finance\\Movements\\RegisterIncomeTool;
use Laravel\\Mcp\\Server;
use Laravel\\Mcp\\Server\\Attributes\\Instructions;
use Laravel\\Mcp\\Server\\Attributes\\Name;
use Laravel\\Mcp\\Server\\Attributes\\Version;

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
