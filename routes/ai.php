<?php

use App\Mcp\Presentation\Middleware\BindGatewayFinancialActor;
use App\Mcp\Presentation\Middleware\CorrelateMcpErrors;
use App\Mcp\Presentation\Middleware\RequireGatewayMcpPrincipal;
use App\Mcp\Presentation\Servers\McpServer;
use Laravel\Mcp\Facades\Mcp;

Mcp::web('/mcp/dios-vivo', McpServer::class)
    ->middleware([RequireGatewayMcpPrincipal::class, CorrelateMcpErrors::class, BindGatewayFinancialActor::class]);
