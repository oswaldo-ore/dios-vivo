<?php

declare(strict_types=1);

namespace App\Modules\Gateway\Application\TechnicalTokens\DTOs;

use App\Shared\DTOs\BaseDTO;

final readonly class GatewayTechnicalPrincipalDTO extends BaseDTO
{
    public const MCP_DISCOVER = 'mcp:discover';

    public const MCP_CALL = 'mcp:call';

    /** @param list<string> $abilities */
    public function __construct(
        public ?string $project_id,
        public array $abilities,
    ) {}
}
