<?php

declare(strict_types=1);

namespace App\Modules\Gateway\Application\WhatsApp\Actions;

use App\Modules\Gateway\Application\Contracts\GatewayAssistantClient;
use App\Modules\Gateway\Application\Contracts\GatewayLifecycleLock;
use App\Modules\Gateway\Application\Exceptions\GatewayAssistantException;
use App\Modules\Gateway\Application\Exceptions\GatewayLifecycleException as Failure;
use App\Modules\Gateway\Application\WhatsApp\DTOs\StartWhatsAppConnectionDTO;
use App\Modules\Gateway\Application\WhatsApp\Services\GatewayAssistantContext;
use App\Modules\Gateway\Domain\Contracts\GatewayIntegrationRepositoryInterface;
use App\Modules\Gateway\Domain\Entities\GatewayAssistantRegistration;
use App\Modules\Gateway\Domain\Enums\WhatsAppProvider;
use SensitiveParameter;
use Throwable;

/** @phpstan-import-type AccountConnection from GatewayAssistantContext */
final readonly class StartWhatsAppConnectionAction
{
    public function __construct(
        private GatewayIntegrationRepositoryInterface $integrations,
        private GatewayAssistantClient $client,
        private GatewayLifecycleLock $lock,
        private GatewayAssistantContext $assistant,
    ) {}

    /** @return AccountConnection */
    public function execute(#[SensitiveParameter] StartWhatsAppConnectionDTO $dto): array
    {
        if (WhatsAppProvider::tryFrom($dto->provider) === null) {
            throw new Failure(GatewayAssistantException::INVALID_REQUEST);
        }

        return $this->lock->synchronized(function () use ($dto): array {
            $registration = $this->reserve($dto->provider);
            if ($registration->provider === null) {
                throw new Failure(GatewayAssistantException::INVALID_CONFIGURATION);
            }
            if ($dto->provider !== $registration->provider) {
                throw new Failure(GatewayAssistantException::CONFLICT);
            }

            $configuration = GatewayAssistantContext::configuration($registration);
            if ($registration->hasSelectedAccount()) {
                return $this->assistant->accountStatus($configuration);
            }

            if ($registration->account_id !== null || $registration->creation_key === null) {
                throw new Failure(GatewayAssistantException::INVALID_CONFIGURATION);
            }

            try {
                $created = $this->client->create($configuration, $dto->phone_e164, $registration->creation_key);
            } catch (GatewayAssistantException $failure) {
                // Gateway reconciles only an explicit later submission of the original phone/key.
                if (GatewayAssistantContext::mayHaveMutated($failure) && $failure->reason !== GatewayAssistantException::CONFLICT) {
                    throw new Failure(Failure::OUTCOME_UNKNOWN, $failure->correlation_id);
                }

                throw GatewayAssistantContext::clientFailure($failure);
            }

            $this->confirm($registration, $created['projectId'], $created['channelAccountId']);

            return GatewayAssistantContext::accountConnection($created);
        });
    }

    private function reserve(string $provider): GatewayAssistantRegistration
    {
        try {
            $registration = $this->integrations->reserveAssistantCreation($provider);
        } catch (Throwable) {
            throw new Failure(Failure::STORAGE_UNAVAILABLE);
        }

        return $registration ?? throw new Failure(Failure::NOT_CONFIGURED);
    }

    private function confirm(
        GatewayAssistantRegistration $registration,
        string $project_id,
        string $account_id,
    ): GatewayAssistantRegistration {
        try {
            $confirmed = $this->integrations->confirmAssistant($registration, $project_id, $account_id);
        } catch (Throwable) {
            throw new Failure(Failure::OUTCOME_UNKNOWN);
        }

        return $confirmed ?? throw new Failure(Failure::OUTCOME_UNKNOWN);
    }
}
