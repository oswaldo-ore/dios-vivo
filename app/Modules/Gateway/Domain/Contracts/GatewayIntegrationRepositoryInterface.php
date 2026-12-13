<?php

declare(strict_types=1);

namespace App\Modules\Gateway\Domain\Contracts;

use App\Modules\Gateway\Domain\Entities\GatewayAssistantRegistration;

interface GatewayIntegrationRepositoryInterface
{
    /**
     * @return array{configured: bool, account_selected: bool}
     */
    public function configurationState(): array;

    public function assistantRegistration(): ?GatewayAssistantRegistration;

    /** Commit the selected provider and creation key before returning a new reservation. */
    public function reserveAssistantCreation(string $provider): ?GatewayAssistantRegistration;

    /** Select only if the reserved project, provider and creation key are still authoritative. */
    public function confirmAssistant(
        GatewayAssistantRegistration $reservation,
        string $project_id,
        string $account_id,
    ): ?GatewayAssistantRegistration;
}
