<?php

declare(strict_types=1);

namespace App\Mcp\Presentation\Tools;

use Laravel\Mcp\Request;
use Laravel\Mcp\Response;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Attributes\Name;
use Laravel\Mcp\Server\Tool;
use Laravel\Mcp\Server\Tools\Annotations\IsReadOnly;

#[Name('smoke_test')]
#[Description('Temporary harmless tool that verifies MCP execution without database or external side effects.')]
#[IsReadOnly]
final class SmokeTestTool extends Tool
{
    public function handle(Request $request): Response
    {
        return Response::text('Dios Vivo MCP smoke test succeeded.');
    }
}
