<?php

declare(strict_types=1);

namespace App\Modules\Gateway\Presentation\Http\Controllers;

use App\Modules\Gateway\Application\Exceptions\GatewayAssistantException;
use App\Modules\Gateway\Application\Settings\Actions\UpdateGatewayProjectSettingsAction;
use App\Modules\Gateway\Application\Settings\DTOs\UpdateGatewayProjectSettingsDTO;
use App\Modules\Gateway\Presentation\Http\Requests\UpdateGatewayProjectSettingsRequest;
use Illuminate\Http\RedirectResponse;

final readonly class UpdateGatewayProjectSettingsController
{
    public function __construct(private UpdateGatewayProjectSettingsAction $updateSettings) {}

    public function __invoke(UpdateGatewayProjectSettingsRequest $request): RedirectResponse
    {
        $response = redirect()->route('admin.gateway.whatsapp.index', status: 303)
            ->with('gateway_settings_tab', $request->route('section'));

        try {
            $this->updateSettings->execute(UpdateGatewayProjectSettingsDTO::from([
                'section' => $request->route('section'),
                ...$request->validated(),
            ]));
        } catch (GatewayAssistantException $failure) {
            return $response->with('gateway_settings_status', match ($failure->reason) {
                GatewayAssistantException::CONFLICT => 'conflict',
                GatewayAssistantException::REJECTED => 'invalid',
                default => 'unavailable',
            });
        }

        return $response->with('gateway_settings_status', 'saved');
    }
}
