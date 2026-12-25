<?php

declare(strict_types=1);

namespace App\Modules\Gateway\Infrastructure\Adapters;

use App\Models\User;
use App\Modules\Gateway\Application\Contracts\GatewayDelegatedTokenStoreInterface;
use App\Modules\Gateway\Application\Mcp\DTOs\GatewayDelegatedPrincipalDTO;
use Laravel\Sanctum\PersonalAccessToken;
use Laravel\Sanctum\Sanctum;
use SensitiveParameter;

final class SanctumGatewayDelegatedTokenStore implements GatewayDelegatedTokenStoreInterface
{
    public function resolveMcpPrincipal(string $token_id, #[SensitiveParameter] string $secret): ?GatewayDelegatedPrincipalDTO
    {
        $token = PersonalAccessToken::query()->find($token_id);
        if (! $token instanceof PersonalAccessToken || ! $token->exists
            || (string) $token->getKey() !== $token_id
            || ! hash_equals($token->token, hash('sha256', $secret))
            || ! $token->created_at || ! $token->expires_at
            || $token->expires_at->getTimestamp() <= now()->getTimestamp()
            || $token->expires_at->getTimestamp() - $token->created_at->getTimestamp() > 86_400) {
            return null;
        }
        $user = null;
        if (in_array($token->tokenable_type, [(new User)->getMorphClass(), User::class], true)) {
            $user = User::withTrashed()->find($token->tokenable_id);
        }

        if (! $user instanceof User) {
            return null;
        }

        return new GatewayDelegatedPrincipalDTO(
            actor: $user,
            authorized: $token->name === 'gateway-mcp'
                && $token->abilities === ['mcp:execute']
                && ! $user->trashed()
                && $user->getAttribute('is_enabled') == 1,
        );
    }

    public function usesIntegerTokenKeys(): bool
    {
        return (new Sanctum::$personalAccessTokenModel)->getKeyType() === 'int';
    }

    public function isDelegatedToken(#[SensitiveParameter] string $bearer): bool
    {
        $model = Sanctum::$personalAccessTokenModel;
        $token = $model::findToken($bearer);

        return $token instanceof $model && $token->name === 'gateway-mcp';
    }
}
