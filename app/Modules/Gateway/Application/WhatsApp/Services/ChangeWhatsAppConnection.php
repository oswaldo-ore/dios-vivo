<?php

declare(strict_types=1);

namespace App\Modules\Gateway\Application\WhatsApp\Services;

use App\Modules\Gateway\Application\Contracts\GatewayAssistantClient;
use App\Modules\Gateway\Application\Contracts\GatewayLifecycleLock;
use App\Modules\Gateway\Application\Exceptions\GatewayAssistantException;
use App\Modules\Gateway\Application\Exceptions\GatewayLifecycleException as Failure;
use App\Modules\Gateway\Application\WhatsApp\DTOs\GatewayAssistantConfiguration;

/** @phpstan-import-type Connection from GatewayAssistantContext */
final readonly class ChangeWhatsAppConnection
{
    public function __construct(
        private GatewayAssistantContext $assistant,
        private GatewayAssistantClient $client,
        private GatewayLifecycleLock $lock,
    ) {}

    /**
     * @param 'disconnect'|'reconnect' $operation
     * @return Connection
     */
    public function execute(string $operation, int $expected_generation): array
    {
        return $this->lock->synchronized(function () use ($operation, $expected_generation): array {
            $configuration = $this->assistant->selected();
            $before = $this->assistant->status($configuration);
            if ($before['generation'] !== $expected_generation) {
                throw new Failure(Failure::STALE_GENERATION);
            }
            if ($before['state'] === 'UNKNOWN') {
                throw new Failure(Failure::UNKNOWN_STATE);
            }

            $scope = hash('sha256', $configuration->gateway_project_id."\0".strtolower($configuration->gateway_account_id));
            $this->checkPending($scope, $before, $operation);
            if ($this->isTarget($operation, $before['state'])) {
                return $before;
            }

            $this->lock->markPending($scope, $expected_generation, $operation);

            return $this->attempt($configuration, $scope, $expected_generation, $operation);
        });
    }

    /**
     * @param Connection $current
     * @param 'disconnect'|'reconnect' $operation
     */
    private function checkPending(string $scope, array $current, string $operation): void
    {
        $pending = $this->lock->pending($scope);
        if ($pending === null || $pending['generation'] < $current['generation']) {
            return;
        }

        if ($pending['generation'] === $current['generation']
            && $pending['operation'] === $operation
            && $this->confirms($operation, $pending['generation'], $current)) {
            // Only the same operation can no-op; Gateway may still advance the generation.
            return;
        }

        throw new Failure(Failure::OUTCOME_UNKNOWN);
    }

    /**
     * @param 'disconnect'|'reconnect' $operation
     * @return Connection
     */
    private function attempt(
        GatewayAssistantConfiguration $configuration,
        string $scope,
        int $generation,
        string $operation,
    ): array {
        $correlation_id = null;
        try {
            $after = GatewayAssistantContext::connection(match ($operation) {
                'disconnect' => $this->client->disconnect($configuration),
                'reconnect' => $this->client->reconnect($configuration),
            });
            if ($this->confirms($operation, $generation, $after)) {
                return $after;
            }
        } catch (GatewayAssistantException $failure) {
            if (!GatewayAssistantContext::mayHaveMutated($failure)) {
                $this->lock->clearPending($scope);

                throw GatewayAssistantContext::clientFailure($failure);
            }

            $correlation_id = $failure->correlation_id;
        }

        try {
            $observed = $this->assistant->status($configuration);
        } catch (Failure $failure) {
            throw new Failure(Failure::OUTCOME_UNKNOWN, $correlation_id ?? $failure->correlation_id);
        }

        if ($this->confirms($operation, $generation, $observed)) {
            return $observed;
        }

        throw new Failure(Failure::OUTCOME_UNKNOWN, $correlation_id);
    }

    /** @param Connection $observed */
    private function confirms(string $operation, int $generation, array $observed): bool
    {
        // Gateway bumps the generation only after the reconnect provider call returns.
        return $this->isTarget($operation, $observed['state'])
            && ($operation === 'reconnect' ? $observed['generation'] > $generation : $observed['generation'] >= $generation);
    }

    private function isTarget(string $operation, string $state): bool
    {
        return $operation === 'disconnect' ? $state === 'DISCONNECTED' : in_array($state, ['CONNECTED', 'CONNECTING'], true);
    }
}
