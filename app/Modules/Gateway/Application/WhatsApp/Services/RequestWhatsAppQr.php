<?php

declare(strict_types=1);

namespace App\Modules\Gateway\Application\WhatsApp\Services;

use App\Modules\Gateway\Application\Contracts\GatewayAssistantClient;
use App\Modules\Gateway\Application\Contracts\GatewayLifecycleLock;
use App\Modules\Gateway\Application\Exceptions\GatewayAssistantException;
use App\Modules\Gateway\Application\Exceptions\GatewayLifecycleException as Failure;

/** @phpstan-import-type QrResult from GatewayAssistantContext */
final readonly class RequestWhatsAppQr
{
    public function __construct(
        private GatewayAssistantContext $assistant,
        private GatewayAssistantClient $client,
        private GatewayLifecycleLock $lock,
    ) {}

    /** @return QrResult */
    public function execute(bool $renew): array
    {
        return $this->lock->synchronized(function () use ($renew): array {
            $configuration = $this->assistant->selected();
            $pending = $this->lock->pending(GatewayAssistantContext::scope($configuration));
            if ($pending !== null) {
                try {
                    $observed = $this->assistant->status($configuration);
                } catch (Failure $failure) {
                    throw new Failure(Failure::OUTCOME_UNKNOWN, $failure->correlation_id);
                }
                if ($observed['generation'] <= $pending['generation']) {
                    throw new Failure(Failure::OUTCOME_UNKNOWN);
                }
            }

            try {
                return GatewayAssistantContext::qr($renew
                    ? $this->client->renewQr($configuration)
                    : $this->client->requestQr($configuration));
            } catch (GatewayAssistantException $failure) {
                throw GatewayAssistantContext::clientFailure($failure);
            }
        });
    }
}
