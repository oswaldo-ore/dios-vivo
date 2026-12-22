<?php

declare(strict_types=1);

namespace App\Mcp\Presentation\Middleware;

use App\Mcp\Presentation\Support\InvalidMcpJson;
use App\Mcp\Presentation\Support\StrictMcpJson;
use App\Models\User;
use App\Modules\Accounts\Domain\Contracts\GatewayFinancialActor;
use App\Modules\Gateway\Application\Contracts\GatewayTechnicalPrincipalResolverInterface;
use App\Modules\Gateway\Application\TechnicalTokens\DTOs\GatewayTechnicalPrincipalDTO;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use JsonException;
use Laravel\Sanctum\PersonalAccessToken;
use Symfony\Component\HttpFoundation\Response;
use Throwable;

final class RequireGatewayMcpPrincipal
{
    public function __construct(
        private readonly StrictMcpJson $json,
        private readonly GatewayTechnicalPrincipalResolverInterface $technicalPrincipals,
    ) {}

    public function handle(Request $request, Closure $next): Response
    {
        $raw = $request->getContent();
        if (strlen($raw) > StrictMcpJson::MAX_REQUEST_BYTES) {
            return $this->protocolFailure(
                -32600,
                'MCP request is too large.',
                413,
            );
        }

        $headers = $request->headers->all('x-gateway-mcp-token');
        if (count($headers) !== 1 || $headers[0] === '' || preg_match('/\A[^\s|,]+\z/', $headers[0]) !== 1) {
            return $this->failure('technical_credential_invalid', 401, 'Technical credential is invalid.');
        }

        try {
            $technical = $this->technicalPrincipals->resolve($headers[0]);
        } catch (Throwable) {
            return $this->failure('authentication_unavailable', 503, 'MCP authentication is temporarily unavailable.');
        }
        if ($technical === null) {
            return $this->failure('technical_credential_invalid', 401, 'Technical credential is invalid.');
        }

        if ($technical->project_id === null) {
            return $this->failure('technical_access_denied', 403, 'Technical credential is not authorized.');
        }

        $payload = null;
        $protocolFailure = null;
        try {
            $payload = $this->json->decode($raw);
        } catch (InvalidMcpJson) {
            try {
                json_decode($raw, false, 512, JSON_THROW_ON_ERROR);
                $protocolFailure = [-32600, 'Invalid Request: The request is not a unique JSON object.'];
            } catch (JsonException) {
                $protocolFailure = [-32700, 'Parse error: Invalid JSON was received by the server.'];
            }
        }

        $ability = $payload === null
            ? GatewayTechnicalPrincipalDTO::MCP_DISCOVER
            : $this->requiredAbility($payload);
        if ($ability === null || ! in_array($ability, $technical->abilities, true)) {
            return $this->failure('technical_access_denied', 403, 'Technical credential is not authorized.');
        }

        if ($protocolFailure !== null) {
            return $this->protocolFailure($protocolFailure[0], $protocolFailure[1]);
        }

        try {
            $delegated = $this->delegatedPrincipal($request);
        } catch (Throwable) {
            return $this->failure('authentication_unavailable', 503, 'MCP authentication is temporarily unavailable.');
        }
        if ($delegated === null) {
            return $this->failure('delegated_token_invalid', 401, 'Delegated credential is invalid.');
        }
        [$user, $authorized] = $delegated;
        if (! $authorized) {
            return $this->failure('delegated_access_denied', 403, 'Delegated credential is not authorized.');
        }

        $request->attributes->set(GatewayTechnicalPrincipalDTO::class, $technical);
        $request->attributes->set(User::class, $user);
        $request->attributes->set(GatewayFinancialActor::class, $user);
        $previousResolver = $request->getUserResolver();
        $request->setUserResolver(static fn () => $user);
        try {
            return $next($request);
        } finally {
            $request->attributes->remove(GatewayTechnicalPrincipalDTO::class);
            $request->attributes->remove(User::class);
            $request->attributes->remove(GatewayFinancialActor::class);
            $request->setUserResolver($previousResolver);
        }
    }

    /** @return array{User, bool}|null */
    private function delegatedPrincipal(Request $request): ?array
    {
        $headers = $request->headers->all('authorization');
        if (count($headers) !== 1 || preg_match('/\ABearer ([^\s,]+)\z/i', $headers[0], $matches) !== 1
            || strlen($matches[1]) > 8192
            || preg_match('/\A([1-9][0-9]*)\|([\x21-\x7E]+)\z/', $matches[1], $parts) !== 1) {
            return null;
        }
        $token = PersonalAccessToken::query()->find($parts[1]);
        if (! $token instanceof PersonalAccessToken || ! $token->exists
            || (string) $token->getKey() !== $parts[1]
            || ! hash_equals($token->token, hash('sha256', $parts[2]))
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

        return [
            $user,
            $token->name === 'gateway-mcp'
                && $token->abilities === ['mcp:execute']
                && ! $user->trashed()
                && $user->getAttribute('is_enabled') == 1,
        ];
    }

    private function requiredAbility(object $payload): ?string
    {
        return match ($payload->method ?? null) {
            'tools/call' => GatewayTechnicalPrincipalDTO::MCP_CALL,
            'initialize', 'notifications/initialized', 'ping', 'tools/list' => GatewayTechnicalPrincipalDTO::MCP_DISCOVER,
            'resources/list', 'resources/read', 'resources/templates/list', 'prompts/list', 'prompts/get',
            'completion/complete', 'server/discover', 'subscriptions/listen' => null,
            default => GatewayTechnicalPrincipalDTO::MCP_DISCOVER,
        };
    }

    private function protocolFailure(int $code, string $message, int $status = 400): Response
    {
        return response()->json([
            'jsonrpc' => '2.0',
            'id' => null,
            'error' => ['code' => $code, 'message' => $message],
        ], $status);
    }

    private function failure(string $code, int $status, string $message): Response
    {
        $correlationId = (string) Str::uuid();
        try {
            Log::warning('mcp.gateway_authentication_failed', [
                'mcp_correlation_id' => $correlationId,
                'code' => $code,
            ]);
        } catch (Throwable) {
            // Authentication outcome is independent of telemetry.
        }

        return response()->json(['code' => $code, 'message' => $message], $status)
            ->header('X-Correlation-ID', $correlationId);
    }
}
