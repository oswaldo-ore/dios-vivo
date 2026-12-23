<?php

declare(strict_types=1);

namespace App\Modules\Gateway\Application\WhatsApp\Services;

use App\Modules\Gateway\Application\Contracts\GatewayLifecycleLock;
use App\Modules\Gateway\Application\Exceptions\GatewayAssistantException;
use App\Modules\Gateway\Application\Exceptions\GatewayLifecycleException as Failure;
use App\Modules\Gateway\Application\WhatsApp\DTOs\GatewayAssistantConfiguration;
use App\Modules\Gateway\Domain\Enums\WhatsAppAccountStatus;
use Closure;

/**
 * Coordinates verified observations and durable guards; Actions decide what to do with them.
 *
 * @phpstan-type Pending array{generation: int, operation: 'disconnect'|'reconnect'}|array{operation: 'disconnect'|'reconnect'|'qr', before: string, acknowledged: bool}
 */
final readonly class ChangeWhatsAppConnection
{
    public function __construct(
        private GatewayAssistantContext $assistant,
        private GatewayLifecycleLock $lock,
    ) {}

    /**
     * Read-only callers still check the bound account ID and reconcile existing markers,
     * but skip the project identity preflight required before a remote side effect.
     *
     * @template T
     * @param Closure(GatewayAssistantConfiguration, string, WhatsAppAccountStatus, Pending|null): T $work
     * @return T
     */
    public function withStatus(Closure $work, bool $readOnly = false): mixed
    {
        return $this->lock->synchronized(function () use ($work, $readOnly): mixed {
            $configuration = $this->assistant->selected();
            if (!$readOnly) {
                $this->assistant->projectIdentity($configuration);
            }
            $state = $this->assistant->status($configuration);
            $scope = GatewayAssistantContext::scope($configuration);
            $pending = $this->lock->pending($scope);

            if ($pending !== null && $this->confirmed($pending, $state)) {
                $this->lock->clearPending($scope);
                $pending = null;
            }

            return $work($configuration, $scope, $state, $pending);
        });
    }

    /**
     * @template T
     * @param 'disconnect'|'reconnect'|'qr' $operation
     * @param Closure(): T $send
     * @return T
     */
    public function attempt(string $scope, string $operation, WhatsAppAccountStatus $before, Closure $send, bool $restoreReconnect = false): mixed
    {
        $this->lock->markPending($scope, $operation, $before->value);
        try {
            return $send();
        } catch (GatewayAssistantException $failure) {
            if (GatewayAssistantContext::mayHaveMutated($failure)) {
                throw new Failure(Failure::OUTCOME_UNKNOWN, $failure->correlation_id);
            }

            $this->restoreOrClear($scope, $restoreReconnect);
            throw GatewayAssistantContext::clientFailure($failure);
        }
    }

    public function acknowledgeReconnect(string $scope): void
    {
        $this->lock->markPending($scope, 'reconnect', WhatsAppAccountStatus::Disconnected->value, acknowledged: true);
    }

    public function finishQr(string $scope, bool $restoreReconnect): void
    {
        $this->restoreOrClear($scope, $restoreReconnect);
    }

    private function restoreOrClear(string $scope, bool $restoreReconnect): void
    {
        if ($restoreReconnect) {
            $this->acknowledgeReconnect($scope);
        } else {
            $this->lock->clearPending($scope);
        }
    }

    /** @param Pending $pending */
    private function confirmed(array $pending, WhatsAppAccountStatus $state): bool
    {
        if (!isset($pending['before']) || $state->value === $pending['before']) {
            // Old generation-based markers have no comparable baseline. Preserve them.
            return false;
        }

        return match ($pending['operation']) {
            'disconnect' => $state === WhatsAppAccountStatus::Disconnected,
            'reconnect' => in_array($state, [WhatsAppAccountStatus::Connecting, WhatsAppAccountStatus::Connected], true),
            'qr' => $state === WhatsAppAccountStatus::Connected
                || ($pending['before'] === WhatsAppAccountStatus::Disconnected->value && $state === WhatsAppAccountStatus::Connecting),
            default => false,
        };
    }
}
