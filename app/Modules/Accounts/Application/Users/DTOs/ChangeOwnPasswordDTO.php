<?php

declare(strict_types=1);

namespace App\Modules\Accounts\Application\Users\DTOs;

use App\Shared\DTOs\BaseDTO;

final readonly class ChangeOwnPasswordDTO extends BaseDTO
{
    public static function rules(): array
    {
        return [
            'current_password' => ['required', 'current_password'],
            'new_password' => ['required', 'string', 'max:72'],
        ];
    }

    public static function messages(): array
    {
        return [];
    }
}
