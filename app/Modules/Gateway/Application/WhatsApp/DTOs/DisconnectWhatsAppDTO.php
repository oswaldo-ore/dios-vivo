<?php

declare(strict_types=1);

namespace App\Modules\Gateway\Application\WhatsApp\DTOs;

use App\Shared\DTOs\BaseDTO;

final readonly class DisconnectWhatsAppDTO extends BaseDTO
{
    public static function rules(): array
    {
        return ['confirmed' => ['accepted']];
    }

    public static function withoutValidation(array $data): static
    {
        if (in_array($data['confirmed'] ?? null, ['yes', 'on', '1', 1, true, 'true'], true)) {
            $data['confirmed'] = true;
        }

        return parent::withoutValidation($data);
    }

    public function __construct(public true $confirmed) {}
}
