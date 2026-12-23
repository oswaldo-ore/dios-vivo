<?php

declare(strict_types=1);

namespace App\Modules\Gateway\Application\TechnicalTokens\Actions;

use App\Modules\Gateway\Application\TechnicalTokens\DTOs\IssueGatewayMcpTokenDTO;
use App\Modules\Gateway\Domain\Contracts\GatewayTechnicalTokenRepositoryInterface;
use InvalidArgumentException;

final readonly class IssueGatewayMcpTokenAction
{
    public function __construct(private GatewayTechnicalTokenRepositoryInterface $tokens) {}

    public function execute(IssueGatewayMcpTokenDTO $input): ?string
    {
        if ($input->expires_at->getTimestamp() <= time()) {
            throw new InvalidArgumentException('Expiry must be a future UTC timestamp in YYYY-MM-DDTHH:MM:SSZ format.');
        }

        return $this->tokens->issueForBoundProject($input->expires_at);
    }
}
