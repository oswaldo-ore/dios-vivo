<?php

declare(strict_types=1);

namespace App\Modules\Gateway\Application\WhatsApp\Services;

use App\Modules\Gateway\Application\Contracts\GatewayAssistantClient;
use App\Modules\Gateway\Application\Exceptions\GatewayAssistantException;
use App\Modules\Gateway\Application\Exceptions\GatewayLifecycleException as Failure;
use App\Modules\Gateway\Application\WhatsApp\DTOs\GatewayAssistantConfiguration;
use App\Modules\Gateway\Domain\Contracts\GatewayIntegrationRepositoryInterface;
use App\Modules\Gateway\Domain\Entities\GatewayAssistantRegistration;
use SensitiveParameter;
use Throwable;

/**
 * Loads server-held assistant scope and projects trusted client results.
 *
 * @phpstan-import-type ChannelConnectionState from GatewayAssistantClient
 * @phpstan-import-type AccountStatus from GatewayAssistantClient
 * @phpstan-type Connection array{state: ChannelConnectionState, generation: int}
 * @phpstan-type AccountConnection array{state: ChannelConnectionState, generation: int, provider: string, connection_method: string}
 * @phpstan-type QrResult array{qr: string, state: ChannelConnectionState, expires_at: string|null}
 */
final readonly class GatewayAssistantContext
{
    public function __construct(
        private GatewayIntegrationRepositoryInterface $integrations,
        private GatewayAssistantClient $client,
    ) {}

    public function selected(): GatewayAssistantConfiguration
    {
        try {
            $registration = $this->integrations->assistantRegistration();
        } catch (Throwable) {
            throw new Failure(Failure::STORAGE_UNAVAILABLE);
        }

        if ($registration === null) {
            throw new Failure(Failure::NOT_CONFIGURED);
        }

        if (!$registration->hasSelectedAccount()) {
            throw new Failure(Failure::ACCOUNT_NOT_SELECTED);
        }

        return self::configuration($registration);
    }

    public static function configuration(GatewayAssistantRegistration $registration): GatewayAssistantConfiguration
    {
        return new GatewayAssistantConfiguration(
            project_key: $registration->project_key,
            provider: $registration->provider ?? throw new Failure(GatewayAssistantException::INVALID_CONFIGURATION),
            admin_bearer: $registration->admin_bearer,
            gateway_project_id: $registration->project_id,
            gateway_account_id: $registration->account_id,
        );
    }

    /** Matches the lifecycle mutation guard for the selected assistant. */
    public static function scope(GatewayAssistantConfiguration $configuration): string
    {
        return hash('sha256', $configuration->gateway_project_id."\0".strtolower($configuration->gateway_account_id));
    }

    /** @return Connection */
    public function status(GatewayAssistantConfiguration $configuration): array
    {
        return self::connection($this->fetchStatus($configuration));
    }

    /** @return AccountConnection */
    public function accountStatus(GatewayAssistantConfiguration $configuration): array
    {
        return self::accountConnection($this->fetchStatus($configuration));
    }

    /** @return AccountStatus */
    private function fetchStatus(GatewayAssistantConfiguration $configuration): array
    {
        try {
            return $this->client->status($configuration);
        } catch (GatewayAssistantException $failure) {
            throw self::clientFailure($failure);
        }
    }

    /**
     * @param array{status: ChannelConnectionState, connectionGeneration: int} $response
     * @return Connection
     */
    public static function connection(array $response): array
    {
        return ['state' => $response['status'], 'generation' => $response['connectionGeneration']];
    }

    /**
     * @param AccountStatus $response
     * @return AccountConnection
     */
    public static function accountConnection(array $response): array
    {
        return self::connection($response) + [
            'provider' => $response['provider'],
            'connection_method' => $response['connectionMethod'],
        ];
    }

    /**
     * @param array{qr: string, status: ChannelConnectionState, expiresAt: string|null} $response
     * @return QrResult
     */
    public static function qr(#[SensitiveParameter] array $response): array
    {
        return ['qr' => $response['qr'], 'state' => $response['status'], 'expires_at' => $response['expiresAt']];
    }

    public static function clientFailure(GatewayAssistantException $failure): Failure
    {
        return new Failure($failure->reason, $failure->correlation_id);
    }

    public static function mayHaveMutated(GatewayAssistantException $failure): bool
    {
        return match ($failure->reason) {
            GatewayAssistantException::INVALID_CONFIGURATION,
            GatewayAssistantException::INVALID_REQUEST,
            GatewayAssistantException::UNAUTHORIZED,
            GatewayAssistantException::NOT_FOUND,
            GatewayAssistantException::RATE_LIMITED => false,
            // REJECTED includes HTTP 408; a malformed success may also hide a committed change.
            default => true,
        };
    }
}
