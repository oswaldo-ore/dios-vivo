<?php

declare(strict_types=1);

namespace App\Modules\Gateway\Application\WhatsApp\DTOs;

use App\Shared\DTOs\BaseDTO;
use SensitiveParameter;

final readonly class WhatsAppQrResultDTO extends BaseDTO
{
    public function __construct(
        public string $outcome,
        #[SensitiveParameter] public ?string $image,
    ) {}
}
