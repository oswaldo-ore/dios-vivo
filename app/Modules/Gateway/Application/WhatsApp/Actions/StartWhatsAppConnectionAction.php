<?php

declare(strict_types=1);

namespace App\Modules\Gateway\Application\WhatsApp\Actions;

use App\Modules\Gateway\Application\Contracts\GatewayAssistantClient;
use App\Modules\Gateway\Application\Contracts\GatewayLifecycleLock;
use App\Modules\Gateway\Application\Exceptions\GatewayAssistantException;
use App\Modules\Gateway\Application\Exceptions\GatewayLifecycleException as Failure;
use App\Modules\Gateway\Application\WhatsApp\DTOs\GatewayAssistantConfiguration;
use App\Modules\Gateway\Application\WhatsApp\Services\GatewayAssistantContext;
use App\Modules\Gateway\Domain\Contracts\GatewayIntegrationRepositoryInterface;
use App\Modules\Gateway\Domain\Entities\GatewayAssistantRegistration;
use App\Modules\Gateway\Domain\Enums\WhatsAppAccountStatus;
use SensitiveParameter;
use Throwable;

/** @phpstan-import-type AccountStatus from GatewayAssistantClient */
final readonly class StartWhatsAppConnectionAction
{
    public function __construct(
        private GatewayIntegrationRepositoryInterface $integrations,
        private GatewayAssistantClient $client,
        private GatewayLifecycleLock $lock,
        private GatewayAssistantContext $assistant,
    ) {}

    public function execute(): WhatsAppAccountStatus
    {
        return $this->lock->synchronized(function (): WhatsAppAccountStatus {
            $observed = $this->assistant->registration();
            $configuration = GatewayAssistantContext::configuration($observed);
            $project = $this->assistant->projectIdentity($configuration);
            if ($observed->hasSelectedAccount()) {
                return $this->assistant->status($configuration);
            }

            $pending = $observed->creation_key !== null;
            try {
                $account = $this->lookup($configuration);
            } catch (GatewayAssistantException $failure) {
                throw $pending
                    ? new Failure(Failure::OUTCOME_UNKNOWN, $failure->correlation_id)
                    : GatewayAssistantContext::clientFailure($failure);
            }

            if ($account !== null) {
                return $this->bind($observed, $configuration, $project, $account);
            }
            if ($pending) {
                throw new Failure(Failure::OUTCOME_UNKNOWN);
            }

            try {
                $reservation = $this->integrations->run(fn () => $this->integrations->reserveAssistantCreation(
                    $observed, $project, $configuration->provider,
                ));
            } catch (Throwable) {
                throw new Failure(Failure::STORAGE_UNAVAILABLE);
            }
            if ($reservation === null) {
                throw new Failure(Failure::OUTCOME_UNKNOWN);
            }

            $reservedConfiguration = GatewayAssistantContext::configuration($reservation);
            try {
                $account = $this->client->create($reservedConfiguration);
            } catch (GatewayAssistantException $failure) {
                if (!GatewayAssistantContext::mayHaveMutated($failure)) {
                    $this->release($reservation);
                    throw GatewayAssistantContext::clientFailure($failure);
                }

                try {
                    $account = $this->lookup($reservedConfiguration);
                } catch (GatewayAssistantException) {
                    $account = null;
                }
                if ($account === null) {
                    throw new Failure(Failure::OUTCOME_UNKNOWN, $failure->correlation_id);
                }
            }

            return $this->bind($reservation, $reservedConfiguration, $project, $account);
        });
    }

    /** @return AccountStatus|null */
    private function lookup(GatewayAssistantConfiguration $configuration): ?array
    {
        try {
            return $this->client->account($configuration);
        } catch (GatewayAssistantException $failure) {
            if ($failure->reason === GatewayAssistantException::NOT_FOUND) {
                return null;
            }

            throw $failure;
        }
    }

    /** @param AccountStatus $account */
    private function bind(
        GatewayAssistantRegistration $observed,
        GatewayAssistantConfiguration $configuration,
        string $project,
        #[SensitiveParameter] array $account,
    ): WhatsAppAccountStatus {
        try {
            $confirmed = $this->integrations->run(fn () => $this->integrations->confirmAssistant(
                $observed, $project, $account['id'], $configuration->provider,
            ));
            if ($confirmed === null) {
                throw new Failure(Failure::OUTCOME_UNKNOWN);
            }
        } catch (Throwable) {
            throw new Failure(Failure::OUTCOME_UNKNOWN);
        }

        return WhatsAppAccountStatus::from($account['status']);
    }

    private function release(GatewayAssistantRegistration $reservation): void
    {
        try {
            if (!$this->integrations->run(fn () => $this->integrations->releaseAssistantCreation($reservation))) {
                throw new Failure(Failure::OUTCOME_UNKNOWN);
            }
        } catch (Throwable) {
            throw new Failure(Failure::OUTCOME_UNKNOWN);
        }
    }
}
