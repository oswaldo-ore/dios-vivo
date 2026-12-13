<?php

declare(strict_types=1);

namespace App\Modules\Gateway\Domain\Entities;

use SensitiveParameter;
use SensitiveParameterValue;

final readonly class GatewayAssistantRegistration
{
    public function __construct(
        public string $project_key,
        public ?string $provider,
        #[SensitiveParameter] public SensitiveParameterValue $admin_bearer,
        public ?string $project_id,
        public ?string $account_id,
        public ?string $creation_key,
    ) {}

    public function hasSelectedAccount(): bool
    {
        return $this->project_id !== null && $this->project_id !== ''
            && $this->account_id !== null && $this->account_id !== '';
    }
}
