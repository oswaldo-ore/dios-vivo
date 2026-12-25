<?php

declare(strict_types=1);

namespace App\Modules\Gateway\Application\WhatsApp\Services;

use App\Modules\Gateway\Application\Contracts\GatewayAssistantClient;
use App\Modules\Gateway\Application\Exceptions\GatewayAssistantException;
use App\Modules\Gateway\Application\Exceptions\GatewayLifecycleException as Failure;
use App\Modules\Gateway\Application\WhatsApp\DTOs\GatewayAssistantConfiguration;
use App\Modules\Gateway\Domain\Contracts\GatewayIntegrationRepositoryInterface;
use App\Modules\Gateway\Domain\Entities\GatewayAssistantRegistration;
use App\Modules\Gateway\Domain\Enums\WhatsAppAccountStatus;
use App\Modules\Gateway\Domain\Enums\WhatsAppProvider;
use Closure;
use Throwable;

/** Loads server-held assistant scope and projects trusted client results. */
final readonly class GatewayAssistantContext
{
    public function __construct(
        private GatewayIntegrationRepositoryInterface $integrations,
        private GatewayAssistantClient $client,
    ) {}

    public function selected(): GatewayAssistantConfiguration
    {
        $registration = $this->registration();

        if (!$registration->hasSelectedAccount()) {
            throw new Failure(Failure::ACCOUNT_NOT_SELECTED);
        }

        return self::configuration($registration);
    }

    public function registration(): GatewayAssistantRegistration
    {
        try {
            $registration = $this->integrations->assistantRegistration();
        } catch (Throwable) {
            throw new Failure(Failure::STORAGE_UNAVAILABLE);
        }

        return $registration ?? throw new Failure(Failure::NOT_CONFIGURED);
    }

    public static function configuration(GatewayAssistantRegistration $registration): GatewayAssistantConfiguration
    {
        if ($registration->account_id !== null && !$registration->hasSelectedAccount()) {
            throw new Failure(GatewayAssistantException::INVALID_CONFIGURATION);
        }

        return new GatewayAssistantConfiguration(
            provider: $registration->provider ?? WhatsAppProvider::Evolution->value,
            gateway_project_id: $registration->project_id,
            gateway_account_id: $registration->account_id,
        );
    }

    public function selectedForChange(): GatewayAssistantConfiguration
    {
        $configuration = $this->selected();
        $this->projectIdentity($configuration);

        return $configuration;
    }

    public function projectIdentity(GatewayAssistantConfiguration $configuration): string
    {
        try {
            return $this->client->projectIdentity($configuration)['id'];
        } catch (GatewayAssistantException $failure) {
            throw self::clientFailure($failure);
        }
    }

    public function status(GatewayAssistantConfiguration $configuration): WhatsAppAccountStatus
    {
        try {
            $status = $this->client->status($configuration)['status'] ?? null;
        } catch (GatewayAssistantException $failure) {
            throw self::clientFailure($failure);
        }

        $observed = is_string($status) ? WhatsAppAccountStatus::tryFrom($status) : null;

        return $observed ?? throw new Failure(GatewayAssistantException::INVALID_RESPONSE);
    }

    public static function clientFailure(GatewayAssistantException $failure): Failure
    {
        return new Failure($failure->reason, $failure->correlation_id);
    }

    /**
     * @template T
     * @param Closure(): T $send
     * @return T
     */
    public function sendChange(Closure $send): mixed
    {
        try {
            return $send();
        } catch (GatewayAssistantException $failure) {
            throw self::mayHaveMutated($failure)
                ? new Failure(Failure::OUTCOME_UNKNOWN, $failure->correlation_id)
                : self::clientFailure($failure);
        }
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
