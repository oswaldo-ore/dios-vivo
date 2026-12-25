<?php

declare(strict_types=1);

namespace App\Modules\Gateway\Application\WhatsApp\Services;

use App\Modules\Gateway\Application\Contracts\GatewayAssistantClient;
use App\Modules\Gateway\Application\Contracts\GatewayQrEncoder;
use App\Modules\Gateway\Application\WhatsApp\DTOs\WhatsAppQrResultDTO;
use SensitiveParameter;

/** @phpstan-import-type Connection from GatewayAssistantClient */
final readonly class RequestWhatsAppQr
{
    public function __construct(private GatewayQrEncoder $encoder) {}

    /**
     * @param Connection $response
     */
    public function imageResult(#[SensitiveParameter] array $response): WhatsAppQrResultDTO
    {
        $qr = $response['qr']['code'] ?? $response['qr']['base64'] ?? null;

        return new WhatsAppQrResultDTO($response['outcome'], $qr === null ? null : $this->encoder->toImage($qr));
    }
}
