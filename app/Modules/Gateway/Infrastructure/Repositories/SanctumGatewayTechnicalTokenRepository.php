<?php

declare(strict_types=1);

namespace App\Modules\Gateway\Infrastructure\Repositories;

use App\Modules\Gateway\Domain\Contracts\GatewayTechnicalTokenRepositoryInterface;
use App\Modules\Gateway\Infrastructure\Models\GatewayIntegration;
use DateTimeImmutable;
use Illuminate\Support\Str;

final class SanctumGatewayTechnicalTokenRepository implements GatewayTechnicalTokenRepositoryInterface
{
    public function issueForBoundProject(DateTimeImmutable $expires_at): ?string
    {
        $integration = GatewayIntegration::query()->useWritePdo()->find(1);
        $project = $integration?->gateway_project_id;

        if (! $integration instanceof GatewayIntegration
            || ! is_string($project)
            || ! Str::isUuid($project)
            || strtolower($project) !== $project) {
            return null;
        }

        $issued = $integration->createToken(
            'gateway-technical',
            [GatewayIntegration::MCP_DISCOVER, GatewayIntegration::MCP_CALL],
            $expires_at,
        );

        [, $secret] = explode('|', $issued->plainTextToken, 2);

        return $secret;
    }
}
