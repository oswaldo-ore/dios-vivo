<?php

declare(strict_types=1);

namespace App\Modules\Gateway\Presentation\Console\Commands;

use App\Modules\Gateway\Application\TechnicalTokens\Actions\IssueGatewayMcpTokenAction;
use App\Modules\Gateway\Application\TechnicalTokens\DTOs\IssueGatewayMcpTokenDTO;
use Illuminate\Console\Command;
use Illuminate\Validation\ValidationException;
use InvalidArgumentException;
use Throwable;

final class IssueGatewayMcpTokenCommand extends Command
{
    protected $signature = 'gateway:mcp-token:issue {--expires-at= : Future UTC expiry, YYYY-MM-DDTHH:MM:SSZ}';

    protected $description = 'Issue the bound Gateway MCP technical credential once.';

    public function __construct(private readonly IssueGatewayMcpTokenAction $issueToken)
    {
        parent::__construct();
    }

    public function handle(): int
    {
        $expiresAt = $this->option('expires-at');

        if (! is_string($expiresAt) || $expiresAt === '') {
            $this->error('Provide --expires-at in YYYY-MM-DDTHH:MM:SSZ format.');

            return self::INVALID;
        }

        try {
            $secret = $this->issueToken->execute(IssueGatewayMcpTokenDTO::from(['expires_at' => $expiresAt]));
        } catch (InvalidArgumentException|ValidationException) {
            $this->error('Expiry must be a future UTC timestamp in YYYY-MM-DDTHH:MM:SSZ format.');

            return self::INVALID;
        } catch (Throwable) {
            $this->error('Technical credential issuance failed.');

            return self::FAILURE;
        }

        if ($secret === null) {
            $this->error('Technical credential issuance failed: integration is absent or not bound to a project.');

            return self::FAILURE;
        }

        $this->line($secret);

        return self::SUCCESS;
    }
}
