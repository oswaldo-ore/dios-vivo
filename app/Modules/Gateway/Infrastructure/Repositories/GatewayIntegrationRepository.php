<?php

declare(strict_types=1);

namespace App\Modules\Gateway\Infrastructure\Repositories;

use App\Modules\Gateway\Domain\Contracts\GatewayIntegrationRepositoryInterface;
use App\Modules\Gateway\Domain\Entities\GatewayAssistantRegistration;
use App\Modules\Gateway\Infrastructure\Models\GatewayIntegration;
use App\Shared\Infrastructure\Repositories\BaseRepository;
use Illuminate\Support\Str;
use RuntimeException;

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

    public function reserveAssistantCreation(
        GatewayAssistantRegistration $observed,
        string $project_id,
        string $provider,
    ): ?GatewayAssistantRegistration {
        $integration = $this->lockMatching($observed);
        if ($integration === null || $observed->account_id !== null || $observed->creation_key !== null
            || !$this->matchesBinding($observed, $project_id, $provider)) {
            return null;
        }

        $integration->gateway_project_id = $project_id;
        $integration->provider = $provider;
        $integration->assistant_creation_key = (string) Str::uuid();
        $this->save($integration);

        return $this->registration($integration);
    }

    public function releaseAssistantCreation(GatewayAssistantRegistration $reservation): bool
    {
        $integration = $this->lockMatching($reservation);
        if ($integration === null || $reservation->account_id !== null || $reservation->creation_key === null) {
            return false;
        }

        $integration->assistant_creation_key = null;
        $this->save($integration);

        return true;
    }

    public function confirmAssistant(
        GatewayAssistantRegistration $reservation,
        string $project_id,
        string $account_id,
        string $provider,
    ): ?GatewayAssistantRegistration {
        $integration = $this->lockMatching($reservation);
        if ($integration === null || !$this->matchesBinding($reservation, $project_id, $provider)
            || ($reservation->account_id !== null && $reservation->account_id !== $account_id)) {
            return null;
        }

        $integration->gateway_project_id = $project_id;
        $integration->gateway_account_id = $account_id;
        $integration->provider = $provider;
        $this->save($integration);

        return $this->registration($integration);
    }

    private function lockMatching(GatewayAssistantRegistration $observed): ?GatewayIntegration
    {
        $integration = $this->newQuery()->lockForUpdate()->find(1);

        return $integration !== null
            && $integration->provider === $observed->provider
            && $integration->gateway_project_id === $observed->project_id
            && $integration->gateway_account_id === $observed->account_id
            && $integration->assistant_creation_key === $observed->creation_key
            ? $integration : null;
    }

    private function matchesBinding(GatewayAssistantRegistration $observed, string $projectId, string $provider): bool
    {
        return ($observed->project_id === null || $observed->project_id === $projectId)
            && ($observed->provider === null || $observed->provider === $provider);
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
            provider: $integration->provider,
            project_id: $integration->gateway_project_id,
            account_id: $integration->gateway_account_id,
            creation_key: $integration->assistant_creation_key,
        );
    }
}
