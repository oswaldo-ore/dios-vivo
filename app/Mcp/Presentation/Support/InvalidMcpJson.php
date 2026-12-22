<?php

declare(strict_types=1);

namespace App\Mcp\Presentation\Support;

use RuntimeException;

final class InvalidMcpJson extends RuntimeException
{
    public function __construct()
    {
        parent::__construct('Invalid MCP JSON.');
    }
}
