<?php

declare(strict_types=1);

use App\Modules\Gateway\Application\Contracts\GatewayQrEncoder;
use App\Modules\Gateway\Application\Exceptions\GatewayAssistantException;
use App\Modules\Gateway\Application\Exceptions\GatewayLifecycleException;
use App\Modules\Gateway\Application\WhatsApp\DTOs\DisconnectWhatsAppDTO;
use App\Modules\Gateway\Application\WhatsApp\DTOs\ReconnectWhatsAppDTO;
use App\Modules\Gateway\Application\WhatsApp\DTOs\WhatsAppPanelMcpSettingsDTO;
use App\Modules\Gateway\Application\WhatsApp\DTOs\WhatsAppPanelResultDTO;
use App\Modules\Gateway\Application\WhatsApp\DTOs\WhatsAppQrResultDTO;
use App\Modules\Gateway\Application\WhatsApp\DTOs\WhatsAppStatusResultDTO;
use App\Modules\Gateway\Application\WhatsApp\Services\GatewayAssistantContext;
use App\Modules\Gateway\Application\WhatsApp\Services\RequestWhatsAppQr;
use App\Modules\Gateway\Domain\Enums\WhatsAppAccountStatus;
use App\Modules\Gateway\Presentation\Http\Resources\DisconnectWhatsAppResource;
use App\Modules\Gateway\Presentation\Http\Resources\GatewayWhatsAppErrorResponse;
use App\Modules\Gateway\Presentation\Http\Resources\GetWhatsAppStatusResource;
use App\Modules\Gateway\Presentation\Http\Resources\ReconnectWhatsAppResource;
use App\Modules\Gateway\Presentation\Http\Resources\ShowWhatsAppPanelResource;
use App\Modules\Gateway\Presentation\Http\Resources\ShowWhatsAppQrResource;
use App\Modules\Gateway\Presentation\Http\Resources\StartWhatsAppConnectionResource;
use Illuminate\Http\Request;

it('requires literal confirmation and hydrates only the six accepted wire values', function (string $dto): void {
    expect((new $dto(true))->confirmed)->toBeTrue()
        ->and(fn () => new $dto(false))->toThrow(TypeError::class)
        ->and(fn () => new $dto('yes'))->toThrow(TypeError::class)
        ->and(fn () => $dto::withoutValidation([]))->toThrow(InvalidArgumentException::class);

    foreach (['yes', 'on', '1', 1, true, 'true'] as $value) {
        expect($dto::withoutValidation(['confirmed' => $value])->confirmed)->toBeTrue();
    }

    foreach ([false, 0, '0', null, [], 1.0, 'TRUE', ' yes '] as $value) {
        expect(fn () => $dto::withoutValidation(['confirmed' => $value]))->toThrow(TypeError::class);
    }
})->with([DisconnectWhatsAppDTO::class, ReconnectWhatsAppDTO::class]);

it('maps transient QR data without inventing a status, expiry, or exposing a pairing code', function (): void {
    $encoder = Mockery::mock(GatewayQrEncoder::class);
    $encoder->shouldReceive('toImage')->once()->with('synthetic-qr')->andReturn('encoded-code');
    $encoder->shouldReceive('toImage')->once()->with('synthetic-base64')->andReturn('encoded-base64');
    $qr = new RequestWhatsAppQr($encoder);

    expect($qr->imageResult([
        'outcome' => 'qr_available',
        'qr' => ['code' => 'synthetic-qr', 'base64' => 'unused-fallback', 'pairingCode' => 'unexposed'],
    ]))->toEqual(new WhatsAppQrResultDTO('qr_available', 'encoded-code'))
        ->and($qr->imageResult([
            'outcome' => 'already_open',
            'qr' => ['base64' => 'synthetic-base64'],
        ]))->toEqual(new WhatsAppQrResultDTO('already_open', 'encoded-base64'))
        ->and($qr->imageResult(['outcome' => 'pending']))->toEqual(new WhatsAppQrResultDTO('pending', null))
        ->and($qr->imageResult(['outcome' => 'pending', 'qr' => ['pairingCode' => 'unexposed']]))
        ->toEqual(new WhatsAppQrResultDTO('pending', null));
});

it('keeps the public WhatsApp result fields and panel fallback', function (): void {
    $request = Request::create('/synthetic');
    $status = new WhatsAppStatusResultDTO(WhatsAppAccountStatus::Connected, 'disconnect');
    $qr = new WhatsAppQrResultDTO('qr_available', 'synthetic-image');
    $settings = new WhatsAppPanelMcpSettingsDTO('https://mcp.example.test/mcp', true, '"mcp-1"');

    expect((new StartWhatsAppConnectionResource(WhatsAppAccountStatus::Provisioning))->toArray($request))
        ->toBe(['state' => 'PROVISIONING'])
        ->and((new DisconnectWhatsAppResource('disconnecting'))->toArray($request))
        ->toBe(['outcome' => 'disconnecting'])
        ->and((new GetWhatsAppStatusResource($status))->toArray($request))
        ->toBe(['state' => 'CONNECTED', 'pending' => 'disconnect'])
        ->and((new ReconnectWhatsAppResource($qr))->toArray($request))
        ->toBe(['outcome' => 'qr_available', 'image' => 'synthetic-image'])
        ->and((new ShowWhatsAppQrResource($qr))->toArray($request))
        ->toBe(['outcome' => 'qr_available', 'image' => 'synthetic-image'])
        ->and((new ShowWhatsAppPanelResource(new WhatsAppPanelResultDTO(true, true, 'whatsapp', $status, null)))->toArray($request))
        ->toBe([
            'panel' => ['configured' => true, 'account_selected' => true, 'tab' => 'whatsapp', 'state' => 'CONNECTED', 'pending' => 'disconnect'],
            'settings' => ['mcp' => null],
        ])
        ->and((new ShowWhatsAppPanelResource(new WhatsAppPanelResultDTO(true, true, 'mcp', null, $settings)))->toArray($request))
        ->toBe([
            'panel' => ['configured' => true, 'account_selected' => true, 'tab' => 'mcp', 'state' => 'UNKNOWN', 'pending' => null],
            'settings' => ['mcp' => ['url' => 'https://mcp.example.test/mcp', 'credentialConfigured' => true, 'etag' => '"mcp-1"']],
        ]);
});

it('treats only definitive rejections as safe to clear from lifecycle coordination', function (string $reason, bool $mayHaveMutated): void {
    expect(GatewayAssistantContext::mayHaveMutated(new GatewayAssistantException($reason)))->toBe($mayHaveMutated);
})->with([
    'invalid local configuration' => ['invalid_configuration', false],
    'rejected authorization' => ['unauthorized', false],
    'rate limit' => ['rate_limited', false],
    'provider timeouts' => ['unavailable', true],
    'provider failures' => ['provider_failure', true],
    'invalid downstream response' => ['invalid_response', true],
    'possible provider conflict' => ['conflict', true],
    'rejection may include a timeout' => ['rejected', true],
]);

it('retains only a safe reason and correlation for an uncertain or invalid operation', function (string $reason, string $code, int $status): void {
    $response = GatewayWhatsAppErrorResponse::from(new GatewayLifecycleException($reason, 'synthetic-correlation'));

    expect($response->getStatusCode())->toBe($status)
        ->and(json_decode($response->getContent(), true, flags: JSON_THROW_ON_ERROR))
        ->toBe(['code' => $code, 'correlation_id' => 'synthetic-correlation'])
        ->and($response->headers->get('Cache-Control'))->toContain('no-store');
})->with([
    ['outcome_unknown', 'outcome_unknown', 409],
    ['invalid_response', 'gateway_invalid_response', 502],
    ['provider_failure', 'gateway_unavailable', 502],
]);
