<?php

declare(strict_types=1);

use App\Modules\Gateway\Application\Exceptions\GatewayAssistantException;
use App\Modules\Gateway\Application\Exceptions\GatewayLifecycleException;
use App\Modules\Gateway\Application\WhatsApp\Services\GatewayAssistantContext;
use App\Modules\Gateway\Presentation\Http\Resources\GatewayWhatsAppErrorResponse;

it('projects only the Gateway connection state and generation', function (string $state): void {
    expect(GatewayAssistantContext::connection([
        'status' => $state,
        'connectionGeneration' => 13,
        'channelAccountId' => 'opaque-account',
    ]))->toBe(['state' => $state, 'generation' => 13]);
})->with(['CONNECTED', 'CONNECTING', 'DISCONNECTED', 'UNKNOWN']);

it('treats only definitive rejections as safe to clear from lifecycle coordination', function (string $reason, bool $mayHaveMutated): void {
    expect(GatewayAssistantContext::mayHaveMutated(new GatewayAssistantException($reason)))->toBe($mayHaveMutated);
})->with([
    'invalid local configuration' => ['invalid_configuration', false],
    'rejected authorization' => ['unauthorized', false],
    'rate limit' => ['rate_limited', false],
    'provider timeouts' => ['unavailable', true],
    'invalid downstream response' => ['invalid_response', true],
    'possible provider conflict' => ['conflict', true],
    'rejection may include a timeout' => ['rejected', true],
]);

it('retains only a safe reason and correlation for a stale or uncertain operation', function (string $reason, string $code): void {
    $response = GatewayWhatsAppErrorResponse::from(new GatewayLifecycleException($reason, 'synthetic-correlation'));

    expect($response->getStatusCode())->toBe(409)
        ->and(json_decode($response->getContent(), true, flags: JSON_THROW_ON_ERROR))
        ->toBe(['code' => $code, 'correlation_id' => 'synthetic-correlation'])
        ->and($response->headers->get('Cache-Control'))->toContain('no-store');
})->with([
    ['stale_generation', 'stale_state'],
    ['outcome_unknown', 'outcome_unknown'],
]);
