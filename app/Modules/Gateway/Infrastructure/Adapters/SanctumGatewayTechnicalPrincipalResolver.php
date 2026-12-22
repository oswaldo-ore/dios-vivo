<?php

declare(strict_types=1);

namespace App\Modules\Gateway\Infrastructure\Adapters;

use App\Modules\Gateway\Application\Contracts\GatewayTechnicalPrincipalResolverInterface;
use App\Modules\Gateway\Application\TechnicalTokens\DTOs\GatewayTechnicalPrincipalDTO;
use App\Modules\Gateway\Infrastructure\Clients\GatewayAssistantResponse;
use App\Modules\Gateway\Infrastructure\Models\GatewayIntegration;
use Laravel\Sanctum\PersonalAccessToken;
use SensitiveParameter;

final class SanctumGatewayTechnicalPrincipalResolver implements GatewayTechnicalPrincipalResolverInterface
{
    public function resolve(#[SensitiveParameter] string $credential): ?GatewayTechnicalPrincipalDTO
    {
        $token = PersonalAccessToken::query()->where('token', hash('sha256', $credential))->first();
        if (! $token instanceof PersonalAccessToken || ! $token->exists) {
            return null;
        }

        $integration = $token->tokenable;
        if (! $integration instanceof GatewayIntegration || (int) $integration->getKey() !== 1
            || ($token->expires_at !== null && $token->expires_at->getTimestamp() <= now()->getTimestamp())
            || $this->exceedsSanctumExpiration($token)) {
            return null;
        }

        $project = $integration->gateway_project_id;

        return new GatewayTechnicalPrincipalDTO(
            project_id: GatewayAssistantResponse::isProjectId($project) ? $project : null,
            abilities: $this->exactAbilities($token),
        );
    }

    /** @return list<string> */
    private function exactAbilities(PersonalAccessToken $token): array
    {
        $abilities = $token->abilities;
        if (! is_array($abilities) || in_array('*', $abilities, true)) {
            return [];
        }

        return array_values(array_filter(
            [GatewayTechnicalPrincipalDTO::MCP_DISCOVER, GatewayTechnicalPrincipalDTO::MCP_CALL],
            static fn (string $ability): bool => in_array($ability, $abilities, true),
        ));
    }

    private function exceedsSanctumExpiration(PersonalAccessToken $token): bool
    {
        $expiration = config('sanctum.expiration');

        return is_numeric($expiration) && (int) $expiration > 0
            && (! $token->created_at
                || ! $token->created_at->gt(now()->subMinutes((int) $expiration)));
    }
}
