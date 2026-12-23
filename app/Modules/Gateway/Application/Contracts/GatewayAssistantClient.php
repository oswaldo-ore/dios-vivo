<?php

declare(strict_types=1);

namespace App\Modules\Gateway\Application\Contracts;

use App\Modules\Gateway\Application\Exceptions\GatewayAssistantException;
use App\Modules\Gateway\Application\WhatsApp\DTOs\GatewayAssistantConfiguration;

/**
 * Each call makes at most one REST attempt. The caller owns binding and
 * reconciliation; QR results are transient and must not be logged.
 *
 * @phpstan-type AccountStatus array{id: string, status: 'PROVISIONING'|'CONNECTING'|'CONNECTED'|'DISCONNECTED', phoneE164: string|null}
 * @phpstan-type Connection array{outcome: 'qr_available'|'pending'|'already_open'|'success', qr?: array{code?: string, base64?: string, pairingCode?: string, count?: int}}
 */
interface GatewayAssistantClient
{
    /**
     * @return AccountStatus
     * @throws GatewayAssistantException
     */
    public function create(GatewayAssistantConfiguration $configuration): array;

    /**
     * @return array{id: string}
     * @throws GatewayAssistantException
     */
    public function projectIdentity(GatewayAssistantConfiguration $configuration): array;

    /**
     * @return AccountStatus
     * @throws GatewayAssistantException
     */
    public function account(GatewayAssistantConfiguration $configuration): array;

    /**
     * @return Connection
     * @throws GatewayAssistantException
     */
    public function requestQr(GatewayAssistantConfiguration $configuration): array;

    /**
     * @return AccountStatus
     * @throws GatewayAssistantException
     */
    public function status(GatewayAssistantConfiguration $configuration): array;

    /**
     * @return array{status: 'disconnecting'}
     * @throws GatewayAssistantException
     */
    public function disconnect(GatewayAssistantConfiguration $configuration): array;

    /**
     * @return Connection
     * @throws GatewayAssistantException
     */
    public function reconnect(GatewayAssistantConfiguration $configuration): array;
}
