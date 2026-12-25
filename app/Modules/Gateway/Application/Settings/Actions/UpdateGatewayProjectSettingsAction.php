<?php

declare(strict_types=1);

namespace App\Modules\Gateway\Application\Settings\Actions;

use App\Modules\Gateway\Application\Contracts\GatewayProjectSettingsClientInterface;
use App\Modules\Gateway\Application\Settings\DTOs\UpdateGatewayProjectSettingsDTO;
use SensitiveParameter;

final readonly class UpdateGatewayProjectSettingsAction
{
    public function __construct(private GatewayProjectSettingsClientInterface $settings) {}

    public function execute(#[SensitiveParameter] UpdateGatewayProjectSettingsDTO $update): void
    {
        $this->settings->updateSettings($update);
    }
}
