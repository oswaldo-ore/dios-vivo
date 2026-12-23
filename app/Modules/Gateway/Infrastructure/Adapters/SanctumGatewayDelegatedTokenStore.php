<?php

declare(strict_types=1);

namespace App\Modules\Gateway\Infrastructure\Adapters;

use App\Models\User;
use App\Modules\Gateway\Application\Contracts\GatewayDelegatedTokenStoreInterface;
use App\Modules\Gateway\Application\Login\DTOs\GatewayDelegatedPrincipalDTO;
use App\Modules\Gateway\Application\Login\DTOs\GatewayDelegatedTokenDTO;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;
use Laravel\Sanctum\PersonalAccessToken;
use Laravel\Sanctum\Sanctum;
use SensitiveParameter;
use Throwable;

final class SanctumGatewayDelegatedTokenStore implements GatewayDelegatedTokenStoreInterface
{
    public function issue(string $user_id, int $expires_at): ?GatewayDelegatedTokenDTO
    {
        if (! ctype_digit($user_id) || (int) $user_id < 1 || $expires_at <= time()) {
            return null;
        }

        $token = null;
        try {
            $user = User::query()->useWritePdo()->find($user_id);
            if (! $user instanceof User || $user->trashed() || (int) $user->is_enabled !== 1) {
                return null;
            }

            $issued = $user->createToken(
                'gateway-mcp',
                ['mcp:execute'],
                CarbonImmutable::createFromTimestampUTC($expires_at),
            );
            $token = $issued->accessToken;

            if (! $token instanceof PersonalAccessToken
                || $token->name !== 'gateway-mcp'
                || $token->abilities !== ['mcp:execute']
                || $token->expires_at?->getTimestamp() !== $expires_at
                || ! $this->isWireToken($issued->plainTextToken)) {
                $token?->delete();

                return null;
            }

            return new GatewayDelegatedTokenDTO(
                (string) $token->getKey(),
                $issued->plainTextToken,
                $expires_at,
            );
        } catch (Throwable) {
            $token?->delete();

            return null;
        }
    }

    public function issueWithPersistedDelivery(string $user_id, int $expires_at, callable $persist): ?GatewayDelegatedTokenDTO
    {
        try {
            return DB::transaction(function () use ($user_id, $expires_at, $persist): ?GatewayDelegatedTokenDTO {
                $issued = $this->issue($user_id, $expires_at);
                if ($issued === null || $persist($issued) !== true) {
                    throw new \RuntimeException('Encrypted delivery persistence failed.');
                }

                return $issued;
            });
        } catch (Throwable) {
            return null;
        }
    }

    public function matches(string $token_id, string $user_id, string $plain_text_token, int $expires_at): bool
    {
        if (! ctype_digit($token_id) || ! ctype_digit($user_id)) {
            return false;
        }

        try {
            $token = PersonalAccessToken::query()->useWritePdo()
                ->whereKey($token_id)
                ->where('tokenable_id', $user_id)
                ->where('tokenable_type', User::class)
                ->where('name', 'gateway-mcp')
                ->first();

            if (! $token instanceof PersonalAccessToken
                || $token->abilities !== ['mcp:execute']
                || $token->expires_at?->getTimestamp() !== $expires_at
                || $expires_at <= time()) {
                return false;
            }

            $parts = explode('|', $plain_text_token, 2);

            return count($parts) === 2
                && hash_equals($token_id, $parts[0])
                && $token instanceof PersonalAccessToken
                && hash_equals($token->token, hash('sha256', $parts[1]));
        } catch (Throwable) {
            return false;
        }
    }

    public function revoke(string $token_id): bool
    {
        if (! ctype_digit($token_id)) {
            return true;
        }

        try {
            PersonalAccessToken::query()
                ->whereKey($token_id)
                ->where('name', 'gateway-mcp')
                ->where('tokenable_type', User::class)
                ->delete();

            return true;
        } catch (Throwable) {
            return false;
        }
    }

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

    private function isWireToken(string $token): bool
    {
        return strlen($token) >= 1
            && strlen($token) <= 8192
            && preg_match('/\A[\x21-\x7E]+\z/', $token) === 1
            && ! str_contains($token, ',');
    }
}
