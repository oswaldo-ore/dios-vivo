<?php

declare(strict_types=1);

namespace App\Modules\Gateway\Application\WhatsApp\DTOs;

use App\Shared\DTOs\BaseDTO;

final readonly class DisconnectWhatsAppDTO extends BaseDTO
{
    public static function rules(): array
    {
        return ['confirmed' => ['accepted'], 'expected_generation' => ['required', 'integer', 'min:0']];
    }
    public static function messages(): array { return []; }

    public function __construct(public int $expected_generation) {}
}
