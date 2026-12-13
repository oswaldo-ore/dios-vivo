<?php

declare(strict_types=1);

namespace App\Modules\Gateway\Presentation\Http\Resources;

use App\Modules\Gateway\Application\Exceptions\GatewayAssistantException;
use App\Modules\Gateway\Application\Exceptions\GatewayLifecycleException;
use Illuminate\Http\JsonResponse;

final class GatewayWhatsAppErrorResponse
{
    public static function from(GatewayAssistantException|GatewayLifecycleException $failure): JsonResponse
    {
        [$code, $status] = match ($failure->reason) {
            'not_configured' => ['not_configured', 503],
            'stale_generation' => ['stale_state', 409],
            'account_not_selected', 'busy', 'outcome_unknown', 'unknown_state', 'conflict' => [$failure->reason, 409],
            'invalid_request', 'rejected' => ['invalid_request', 422],
            'rate_limited' => ['rate_limited', 429],
            'invalid_response' => ['gateway_invalid_response', 502],
            default => ['gateway_unavailable', 503],
        };

        return new JsonResponse([
            'code' => $code,
            'correlation_id' => $failure->correlation_id,
        ], $status, ['Cache-Control' => 'no-store, private']);
    }
}
