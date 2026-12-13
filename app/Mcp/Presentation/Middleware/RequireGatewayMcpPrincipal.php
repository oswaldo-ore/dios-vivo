<?php

declare(strict_types=1);

namespace App\Mcp\Presentation\Middleware;

use App\Modules\Gateway\Infrastructure\Models\GatewayIntegration;
use Closure;
use Illuminate\Auth\RequestGuard;
use Illuminate\Contracts\Auth\Factory as AuthFactory;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use Laravel\Sanctum\PersonalAccessToken;
use Symfony\Component\HttpFoundation\Response;
use Throwable;

final class RequireGatewayMcpPrincipal
{
    public function __construct(private readonly AuthFactory $auth) {}

    public function handle(Request $request, Closure $next): Response
    {
        try {
            $principal = $this->authenticateBearer($request);
        } catch (Throwable) {
            // Report only a fixed event and an opaque ID, not a query, credential or request body.
            $correlationId = (string) Str::uuid();
            $this->warn('mcp.gateway_authentication_unavailable', $correlationId);

            return response()->json([
                'jsonrpc' => '2.0',
                'id' => null,
                'error' => [
                    'code' => -32603,
                    'message' => 'MCP authentication is temporarily unavailable.',
                    'data' => ['correlation_id' => $correlationId],
                ],
            ], 503);
        }

        if ($principal === null) {
            $this->warn('mcp.gateway_authentication_failed', (string) Str::uuid());

            return response()->json(['message' => 'Unauthenticated.'], 401);
        }

        $ability = $this->requiredAbility($request);
        $abilities = $principal->currentAccessToken()->abilities;

        if ($ability === null || ! is_array($abilities) || in_array('*', $abilities, true)
            || ! in_array($ability, $abilities, true)) {
            $this->warn('mcp.gateway_ability_denied', (string) Str::uuid());

            return response()->json(['message' => 'Forbidden.'], 403);
        }

        $request->attributes->set(GatewayIntegration::class, $principal);

        return $next($request);
    }

    private function warn(string $event, string $correlationId): void
    {
        try {
            Log::warning($event, ['mcp_correlation_id' => $correlationId]);
        } catch (Throwable) {
            // A logging failure must not change the authentication outcome.
        }
    }

    private function authenticateBearer(Request $request): ?GatewayIntegration
    {
        $headers = $request->headers->all('authorization');
        if (count($headers) !== 1 || preg_match('/\ABearer ([^\s,]+)\z/i', $headers[0], $matches) !== 1) {
            return null;
        }

        $guard = $this->auth->guard('sanctum');
        if (! $guard instanceof RequestGuard) {
            return null;
        }

        // Reuse Sanctum's token lookup and expiry checks without caching or selecting a global guard.
        $guard = clone $guard;
        $principal = $guard->setRequest($request)->forgetUser()->user();
        $token = $principal instanceof GatewayIntegration ? $principal->currentAccessToken() : null;
        if (! $token instanceof PersonalAccessToken || ! $token->exists) {
            return null;
        }

        // Even if Sanctum uses a custom retrieval callback, authenticate only the supplied Bearer.
        $parts = explode('|', $matches[1], 2);
        if (count($parts) === 2 && $parts[0] !== (string) $token->getKey()) {
            return null;
        }

        return hash_equals($token->token, hash('sha256', end($parts))) ? $principal : null;
    }

    private function requiredAbility(Request $request): ?string
    {
        // Match the SDK's decoder; leave validation and the original body to the SDK.
        $payload = json_decode($request->getContent(), true);

        return match ($payload['method'] ?? null) {
            'tools/call' => GatewayIntegration::MCP_CALL,
            'initialize', 'notifications/initialized', 'ping', 'tools/list' => GatewayIntegration::MCP_DISCOVER,
            // SDK-recognized but outside this server's tool-only contract (review on SDK upgrade).
            'resources/list', 'resources/read', 'resources/templates/list', 'prompts/list', 'prompts/get',
            'completion/complete', 'server/discover', 'subscriptions/listen' => null,
            // Allow SDK parse/invalid-request/method-not-found errors only for discovery.
            default => GatewayIntegration::MCP_DISCOVER,
        };
    }
}
