<?php

declare(strict_types=1);

namespace App\Modules\Gateway\Infrastructure\Clients;

use App\Modules\Gateway\Application\Contracts\GatewayAssistantClient;
use App\Modules\Gateway\Application\Exceptions\GatewayAssistantException as Failure;
use App\Modules\Gateway\Application\WhatsApp\DTOs\GatewayAssistantConfiguration;
use App\Modules\Gateway\Domain\Enums\WhatsAppProvider;
use Illuminate\Contracts\Config\Repository;
use Illuminate\Http\Client\Factory;
use Illuminate\Support\Str;
use Psr\Http\Message\RequestInterface;
use Psr\Log\LoggerInterface;
use SensitiveParameter;
use Throwable;

final class GatewayRestAssistantClient implements GatewayAssistantClient
{
    public function __construct(
        private readonly Factory $http,
        private readonly GatewayEndpoint $endpoint,
        private readonly LoggerInterface $logger,
        private readonly Repository $config,
    ) {}

    public function create(
        GatewayAssistantConfiguration $configuration,
        #[SensitiveParameter] string $phone_e164,
        string $idempotency_key,
    ): array {
        return $this->send($configuration, 'create', $phone_e164, $idempotency_key);
    }

    public function requestQr(GatewayAssistantConfiguration $configuration): array
    {
        return $this->send($configuration, 'qr');
    }

    public function renewQr(GatewayAssistantConfiguration $configuration): array
    {
        return $this->send($configuration, 'qr/renew');
    }

    public function status(GatewayAssistantConfiguration $configuration): array
    {
        return $this->send($configuration, 'status');
    }

    public function disconnect(GatewayAssistantConfiguration $configuration): array
    {
        return $this->send($configuration, 'disconnect');
    }

    public function reconnect(GatewayAssistantConfiguration $configuration): array
    {
        return $this->send($configuration, 'reconnect');
    }

    private function send(
        GatewayAssistantConfiguration $configuration,
        string $operation,
        #[SensitiveParameter] ?string $phone = null,
        ?string $idempotency_key = null,
    ): array {
        $correlation = (string) Str::uuid();
        $startedAt = hrtime(true);
        $outcome = Failure::UNAVAILABLE;
        $timedOut = false;

        try {
            $create = $operation === 'create';
            $projectToken = $this->projectToken($correlation);
            $this->validateScope($configuration, $create, $correlation);

            if ($create && ($phone === null
                || !preg_match('/\A\+[1-9][0-9]{7,14}\z/', $phone)
                || $idempotency_key === null
                || !GatewayAssistantResponse::isUuid($idempotency_key))) {
                throw new Failure(Failure::INVALID_REQUEST, $correlation);
            }

            [$origin, $curl] = $this->endpoint->target($correlation);
            $url = $origin.'/api/v1/channels/accounts';
            $options = [];

            if ($create) {
                $options['json'] = ['provider' => $configuration->provider, 'phoneE164' => $phone];
            } else {
                $url .= '/'.$configuration->gateway_account_id.'/'.$operation;
            }

            try {
                $pending = $this->http->createPendingRequest()
                    ->acceptJson()
                    ->withToken($projectToken)
                    ->withHeaders([
                        'X-Correlation-ID' => $correlation,
                        'Accept-Encoding' => 'identity',
                    ])
                    ->withoutRedirecting()
                    ->setHandler(function (#[SensitiveParameter] RequestInterface $request) use ($url, $curl, $correlation, &$timedOut) {
                        return $this->endpoint->transfer($request, $url, $curl, $correlation, $timedOut);
                    });

                if ($create) {
                    $pending->withHeader('Idempotency-Key', $idempotency_key);
                }

                $response = $pending->send($operation === 'status' ? 'GET' : 'POST', $url, $options);
                $result = GatewayAssistantResponse::parse($response->toPsrResponse(), $configuration, $operation, $correlation);
            } catch (Failure $failure) {
                // Rebuild at this boundary rather than propagating transport stack arguments.
                throw new Failure($failure->reason, $correlation);
            } catch (Throwable) {
                throw new Failure(Failure::UNAVAILABLE, $correlation);
            }

            $outcome = 'success';

            return $result;
        } catch (Failure $failure) {
            $outcome = match ($failure->reason) {
                Failure::INVALID_CONFIGURATION, Failure::INVALID_REQUEST, Failure::INVALID_RESPONSE,
                Failure::UNAUTHORIZED, Failure::NOT_FOUND, Failure::CONFLICT, Failure::RATE_LIMITED,
                Failure::REJECTED => $failure->reason,
                default => $timedOut ? 'timeout' : Failure::UNAVAILABLE,
            };

            throw $failure;
        } finally {
            $this->recordAttempt($operation, $outcome, $correlation, $startedAt);
        }
    }

    private function recordAttempt(string $operation, string $outcome, string $correlation, int|float|false $startedAt): void
    {
        try {
            $finishedAt = hrtime(true);
            $durationMs = $startedAt === false || $finishedAt === false
                ? 0
                : (int) min(60_000, max(0, ($finishedAt - $startedAt) / 1_000_000));

            $this->logger->info('gateway.rest.attempt', [
                'operation' => $operation,
                'outcome' => $outcome,
                'duration_ms' => $durationMs,
                'correlation_id' => $correlation,
            ]);
        } catch (Throwable) {
            // Telemetry must not mask outcomes or replay a request.
        }
    }

    private function validateScope(GatewayAssistantConfiguration $configuration, bool $create, string $correlation): void
    {
        $project = $configuration->gateway_project_id;
        $account = $configuration->gateway_account_id;

        if (WhatsAppProvider::tryFrom($configuration->provider) === null
            || ($project !== null && !GatewayAssistantResponse::isProjectId($project))
            || ($account !== null && ($project === null || !GatewayAssistantResponse::isAccountId($account)))
            || (!$create && $account === null)) {
            throw new Failure(Failure::INVALID_CONFIGURATION, $correlation);
        }
    }

    private function projectToken(string $correlation): string
    {
        $token = $this->config->get('gateway.project_token');
        if (!is_string($token) || strlen($token) < 32 || strlen($token) > 4096
            || !preg_match('/\A[A-Za-z0-9._~+\/-]+=*\z/', $token)) {
            throw new Failure(Failure::INVALID_CONFIGURATION, $correlation);
        }

        return $token;
    }
}
