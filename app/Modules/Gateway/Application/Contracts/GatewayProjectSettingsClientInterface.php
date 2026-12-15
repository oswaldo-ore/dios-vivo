<?php

declare(strict_types=1);

namespace App\Modules\Gateway\Application\Contracts;

use App\Modules\Gateway\Application\Settings\DTOs\UpdateGatewayProjectSettingsDTO;
use SensitiveParameter;

interface GatewayProjectSettingsClientInterface
{
    /** @return array{login_url: ?string, etag: string} */
    public function readLogin(): array;

    /** @return array{url: ?string, credential_configured: bool, etag: string} */
    public function readMcp(): array;

    /** @return array{status: string, tools: list<array{name: string, description: ?string, input_schema: object}>} */
    public function readCatalog(): array;

    /** @return array{name: ?string, prompt: ?string, etag: string} */
    public function readAgent(): array;

    public function updateSettings(#[SensitiveParameter] UpdateGatewayProjectSettingsDTO $update): void;
}
