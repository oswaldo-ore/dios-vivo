<?php

declare(strict_types=1);

namespace App\Modules\Gateway\Infrastructure\Repositories;

use App\Modules\Gateway\Domain\Contracts\GatewayIntegrationRepositoryInterface;
use App\Modules\Gateway\Domain\Entities\GatewayAssistantRegistration;
use App\Modules\Gateway\Infrastructure\Models\GatewayIntegration;
use App\Shared\Infrastructure\Repositories\BaseRepository;
use Illuminate\Support\Str;
use RuntimeException;
use SensitiveParameterValue;

final class GatewayIntegrationRepository extends BaseRepository implements GatewayIntegrationRepositoryInterface
{
    protected function modelClass(): string { return GatewayIntegration::class; }

    public function configurationState(): array
    {
        $state = $this->newQuery()
            ->selectRaw("(gateway_project_id <> '' AND gateway_account_id <> '') AS account_selected")
            ->whereKey(1)
            ->toBase()
            ->first();

        return [
            'configured' => $state !== null,
            'account_selected' => (bool) ($state->account_selected ?? false),
        ];
    }

    public function assistantRegistration(): ?GatewayAssistantRegistration
    {
        $integration = $this->newQuery()->useWritePdo()->find(1);

        return $integration === null ? null : $this->registration($integration);
    }

    public function reserveAssistantCreation(string $provider): ?GatewayAssistantRegistration
    {
        return (new GatewayIntegration)->getConnection()->transaction(function () use ($provider): ?GatewayAssistantRegistration {
            $integration = $this->newQuery()->lockForUpdate()->find(1);
            if ($integration === null) {
                return null;
            }

            if ($integration->gateway_account_id === null
                && $integration->assistant_creation_key === null
                && ($integration->provider === null || $integration->provider === $provider)) {
                $integration->provider = $provider;
                $integration->assistant_creation_key = (string) Str::uuid();
                $this->save($integration);
            }

            return $this->registration($integration);
        });
    }

    public function confirmAssistant(
        GatewayAssistantRegistration $reservation,
        string $project_id,
        string $account_id,
    ): ?GatewayAssistantRegistration {
        return (new GatewayIntegration)->getConnection()->transaction(function () use ($reservation, $project_id, $account_id): ?GatewayAssistantRegistration {
            $integration = $this->newQuery()->lockForUpdate()->find(1);
            if ($integration === null
                || $reservation->creation_key === null
                || $integration->project_key !== $reservation->project_key
                || $integration->provider !== $reservation->provider
                || $integration->assistant_creation_key !== $reservation->creation_key
                || ($integration->gateway_project_id !== null && $integration->gateway_project_id !== $project_id)
                || ($integration->gateway_account_id !== null && $integration->gateway_account_id !== $account_id)) {
                return null;
            }

            if ($integration->gateway_project_id === null || $integration->gateway_account_id === null) {
                $integration->gateway_project_id = $project_id;
                $integration->gateway_account_id = $account_id;
                $this->save($integration);
            }

            return $this->registration($integration);
        });
    }

    private function save(GatewayIntegration $integration): void
    {
        if (!$integration->save()) {
            throw new RuntimeException('Unable to persist Gateway assistant registration.');
        }
    }

    private function registration(GatewayIntegration $integration): GatewayAssistantRegistration
    {
        return new GatewayAssistantRegistration(
            project_key: $integration->project_key,
            provider: $integration->provider,
            admin_bearer: new SensitiveParameterValue($integration->admin_bearer),
            project_id: $integration->gateway_project_id,
            account_id: $integration->gateway_account_id,
            creation_key: $integration->assistant_creation_key,
        );
    }
}
