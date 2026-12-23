<?php

declare(strict_types=1);

namespace App\Modules\Gateway\Application\Contracts;

use App\Modules\Gateway\Application\Settings\DTOs\UpdateGatewayProjectSettingsDTO;
use SensitiveParameter;

interface GatewayProjectSettingsClientInterface
{
    /** @return array{url: ?string, credential_configured: bool, etag: string} */
    public function readMcp(): array;

    public function updateSettings(#[SensitiveParameter] UpdateGatewayProjectSettingsDTO $update): void;
}
