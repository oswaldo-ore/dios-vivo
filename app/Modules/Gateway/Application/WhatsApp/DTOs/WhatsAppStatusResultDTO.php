<?php

declare(strict_types=1);

namespace App\Modules\Gateway\Application\WhatsApp\DTOs;

use App\Modules\Gateway\Domain\Enums\WhatsAppAccountStatus;
use App\Shared\DTOs\BaseDTO;

final readonly class WhatsAppStatusResultDTO extends BaseDTO
{
    public function __construct(
        public WhatsAppAccountStatus $state,
        public ?string $pending,
    ) {}
}
