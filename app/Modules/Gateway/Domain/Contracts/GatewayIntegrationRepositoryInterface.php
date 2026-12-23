<?php

declare(strict_types=1);

namespace App\Modules\Gateway\Domain\Contracts;

use App\Modules\Gateway\Domain\Entities\GatewayAssistantRegistration;
use Closure;

interface GatewayIntegrationRepositoryInterface
{
    /**
     * @return array{configured: bool, account_selected: bool}
     */
    public function configurationState(): array;

    public function assistantRegistration(): ?GatewayAssistantRegistration;

    /**
     * @template T
     * @param Closure(): T $work
     * @return T
     */
    public function run(Closure $work): mixed;

    /** Inside run(), write a local reservation only if the observed registration is still current. */
    public function reserveAssistantCreation(
        GatewayAssistantRegistration $observed,
        string $project_id,
        string $provider,
    ): ?GatewayAssistantRegistration;

    /** Inside run(), release only the newly reserved key after a definitively rejected creation. */
    public function releaseAssistantCreation(GatewayAssistantRegistration $reservation): bool;

    /** Inside run(), select only if the observed registration is still current. */
    public function confirmAssistant(
        GatewayAssistantRegistration $reservation,
        string $project_id,
        string $account_id,
        string $provider,
    ): ?GatewayAssistantRegistration;
}
