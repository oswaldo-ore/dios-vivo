<?php

declare(strict_types=1);

namespace App\Mcp\Presentation\Servers;

use App\Mcp\Presentation\Tools\Finance\CreateCategoryTool;
use App\Mcp\Presentation\Tools\Finance\GetBalanceTool;
use App\Mcp\Presentation\Tools\Finance\ListCategoriesTool;
use App\Mcp\Presentation\Tools\Finance\ListMovementsTool;
use App\Mcp\Presentation\Tools\Finance\RegisterExpenseTool;
use App\Mcp\Presentation\Tools\Finance\RegisterIncomeTool;
use Laravel\Mcp\Server;
use Laravel\Mcp\Server\Attributes\Instructions;
use Laravel\Mcp\Server\Attributes\Name;
use Laravel\Mcp\Server\Attributes\Version;

#[Name('Dios Vivo')]
#[Version('1.0.0')]
#[Instructions('Authenticated MCP access to Dios Vivo. Only explicitly registered tools are available.')]
class McpServer extends Server
{
    /**
     * @var array<int, class-string<\Laravel\Mcp\Server\Tool>>
     */
    protected array $tools = [
        ListCategoriesTool::class,
        CreateCategoryTool::class,
        GetBalanceTool::class,
        ListMovementsTool::class,
        RegisterIncomeTool::class,
        RegisterExpenseTool::class,
    ];
}
