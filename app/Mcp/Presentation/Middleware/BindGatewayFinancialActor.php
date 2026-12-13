<?php

declare(strict_types=1);

namespace App\Mcp\Presentation\Middleware;

use App\Modules\Accounts\Application\GatewayIdentity\Actions\ResolveGatewayFinancialActorAction;
use App\Modules\Accounts\Domain\Contracts\GatewayFinancialActor;
use App\Modules\Gateway\Application\McpIdentity\DTOs\GatewayActorVerificationDTO;
use App\Modules\Gateway\Application\McpIdentity\Exceptions\InvalidGatewayActorAssertion;
use App\Modules\Gateway\Application\McpIdentity\Services\StrictGatewayJson;
use App\Modules\Gateway\Application\McpIdentity\Services\VerifyGatewayActorAssertion;
use App\Modules\Gateway\Domain\Contracts\GatewayActorReplayRepositoryInterface;
use App\Modules\Gateway\Infrastructure\Models\GatewayIntegration;
use Closure;
use Illuminate\Contracts\Config\Repository;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Date;
use SensitiveParameter;
use stdClass;
use Symfony\Component\HttpFoundation\Response;
use Throwable;

final readonly class BindGatewayFinancialActor
{
    public function __construct(
        private StrictGatewayJson $json,
        private VerifyGatewayActorAssertion $verify,
        private ResolveGatewayFinancialActorAction $resolve,
        private GatewayActorReplayRepositoryInterface $replays,
        private Repository $config,
    ) {}

    public function handle(Request $request, Closure $next): Response
    {
        $raw = $request->getContent();
        if (strlen($raw) > StrictGatewayJson::MAX_REQUEST_BYTES) {
            return $this->error(null, 413, -32600, 'MCP request is too large.');
        }

        // Match the SDK's method selection; only a tools/call needs an actor.
        $envelope = json_decode($raw, true);
        if (($envelope['method'] ?? null) !== 'tools/call') {
            return $next($request);
        }

        $id = $envelope['id'] ?? null;
        $id = is_int($id) || is_string($id) ? $id : null;

        try {
            $call = $this->json->decode($raw);
            $parameters = $call->params ?? null;
            if (($call->jsonrpc ?? null) !== '2.0' || $id === null
                || ! $parameters instanceof stdClass || ! is_string($parameters->name ?? null)) {
                throw new InvalidGatewayActorAssertion;
            }
            $actor = $this->authorizeActor($request, $parameters);
        } catch (InvalidGatewayActorAssertion $failure) {
            $request->attributes->set(CorrelateMcpErrors::ACTOR_FAILURE_ATTRIBUTE, $failure->reason);
            return $this->error($id, 403, -32602, 'MCP actor is not authorized.');
        } catch (Throwable) {
            $request->attributes->set(CorrelateMcpErrors::ACTOR_FAILURE_ATTRIBUTE, 'unavailable');
            return $this->error($id, 503, -32603, 'MCP actor authorization is temporarily unavailable.');
        }

        $request->attributes->set(GatewayFinancialActor::class, $actor);

        try {
            return $next($request);
        } finally {
            $request->attributes->remove(GatewayFinancialActor::class);
        }
    }

    private function authorizeActor(
        Request $request,
        #[SensitiveParameter] stdClass $parameters,
    ): GatewayFinancialActor {
        $integration = $request->attributes->get(GatewayIntegration::class);
        if (! $integration instanceof GatewayIntegration) {
            throw new InvalidGatewayActorAssertion;
        }

        $verified = $this->verify->execute($this->verificationInput($integration, $parameters));
        $actor = $this->resolve->execute($verified->external_subject);
        if ($actor === null) {
            throw new InvalidGatewayActorAssertion;
        }
        if (! $this->replays->claim($integration->getKey(), $verified->jti, $verified->expires_at)) {
            throw new InvalidGatewayActorAssertion(InvalidGatewayActorAssertion::REPLAYED);
        }
        if ($verified->expires_at <= Date::now()->getTimestamp()) {
            throw new InvalidGatewayActorAssertion(InvalidGatewayActorAssertion::EXPIRED);
        }

        return $actor;
    }

    private function verificationInput(
        GatewayIntegration $integration,
        #[SensitiveParameter] stdClass $parameters,
    ): GatewayActorVerificationDTO {
        $assertion = ($parameters->_meta ?? null) instanceof stdClass
            ? $parameters->_meta->{'gateway/actor-assertion'} ?? null
            : null;
        $audience = $this->config->get('gateway.mcp.audience');
        $connection = $this->config->get('gateway.mcp.connection_id');
        $key = $this->config->get('gateway.mcp.assertion_key');
        $project = $integration->gateway_project_id;

        if (! is_string($assertion) || ! is_string($audience) || ! $this->isCanonicalAudience($audience) || ! is_string($connection)
            || ! is_string($key) || ! is_string($project)) {
            throw new InvalidGatewayActorAssertion;
        }

        return new GatewayActorVerificationDTO(
            assertion: $assertion,
            tool: $parameters->name,
            arguments: $parameters->arguments ?? null,
            expected_audience: $audience,
            expected_project_id: $project,
            expected_connection_id: $connection,
            encoded_hmac_key: $key,
            now: Date::now()->getTimestamp(),
        );
    }

    private function isCanonicalAudience(string $audience): bool
    {
        $url = parse_url($audience);

        return ($url['scheme'] ?? null) === 'https'
            && isset($url['host'])
            && ($url['path'] ?? null) === '/mcp/dios-vivo'
            && ! array_intersect_key($url, array_flip(['user', 'pass', 'query', 'fragment']));
    }

    private function error(int|string|null $id, int $status, int $code, string $message): JsonResponse
    {
        return new JsonResponse([
            'jsonrpc' => '2.0',
            'id' => $id,
            'error' => ['code' => $code, 'message' => $message],
        ], $status);
    }
}
