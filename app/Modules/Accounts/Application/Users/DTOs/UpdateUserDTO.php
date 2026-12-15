<?php

declare(strict_types=1);

namespace App\Modules\Accounts\Application\Users\DTOs;

use App\Shared\DTOs\BaseDTO;

final readonly class UpdateUserDTO extends BaseDTO
{
    public function __construct(
        public string $name,
        public string $last_name,
        public string $email,
        public ?string $telephone,
        public int $rol_id,
    ) {}

    public static function rules(): array
    {
        return [
            'name' => 'required|string',
            'last_name' => 'required|string',
            'email' => 'required|email',
            'telephone' => 'nullable|string',
            'rol_id' => 'required|integer|exists:rols,id,deleted_at,NULL',
        ];
    }

    public static function messages(): array
    {
        return [];
    }
}
