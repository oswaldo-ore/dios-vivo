<?php

declare(strict_types=1);

namespace App\Modules\Gateway\Application\Contracts;

use App\Modules\Gateway\Application\Exceptions\GatewayAssistantException;
use App\Modules\Gateway\Application\WhatsApp\DTOs\GatewayAssistantConfiguration;
use SensitiveParameter;

/**
 * Each call makes at most one REST attempt. The caller owns durable creation
 * keys and reconciliation; QR results are transient and must not be logged.
 *
 * @phpstan-type ChannelConnectionState 'CONNECTED'|'CONNECTING'|'DISCONNECTED'|'UNKNOWN'
 * @phpstan-type AccountStatus array{projectId: string, channelAccountId: string, provider: string, status: ChannelConnectionState, connectionMethod: string, connectionGeneration: int}
 * @phpstan-type Qr array{projectId: string, channelAccountId: string, status: ChannelConnectionState, qr: string, expiresAt: string|null}
 * @phpstan-type Lifecycle array{projectId: string, channelAccountId: string, connectionGeneration: int, status: ChannelConnectionState}
 */
interface GatewayAssistantClient
{
    /**
     * @return AccountStatus
     * @throws GatewayAssistantException
     */
    public function create(
        GatewayAssistantConfiguration $configuration,
        #[SensitiveParameter] string $phone_e164,
        string $idempotency_key,
    ): array;

    /**
     * @return Qr
     * @throws GatewayAssistantException
     */
    public function requestQr(GatewayAssistantConfiguration $configuration): array;

    /**
     * @return Qr
     * @throws GatewayAssistantException
     */
    public function renewQr(GatewayAssistantConfiguration $configuration): array;

    /**
     * @return AccountStatus
     * @throws GatewayAssistantException
     */
    public function status(GatewayAssistantConfiguration $configuration): array;

    /**
     * @return Lifecycle
     * @throws GatewayAssistantException
     */
    public function disconnect(GatewayAssistantConfiguration $configuration): array;

    /**
     * @return Lifecycle
     * @throws GatewayAssistantException
     */
    public function reconnect(GatewayAssistantConfiguration $configuration): array;
}
