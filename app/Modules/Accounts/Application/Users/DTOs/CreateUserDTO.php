<?php

declare(strict_types=1);

namespace App\Modules\Accounts\Application\Users\DTOs;

use App\Shared\DTOs\BaseDTO;
use SensitiveParameter;

final readonly class CreateUserDTO extends BaseDTO
{
    public function __construct(
        public mixed $ci,
        public mixed $name,
        public mixed $last_name,
        public mixed $complement,
        public mixed $email,
        #[SensitiveParameter] public mixed $password,
        public mixed $rol_id,
        public mixed $telephone = null,
    ) {}

    public static function messages(): array
    {
        return [];
    }

    public static function rules(): array
    {
        return [
            'ci' => 'required|numeric|unique:users,ci',
            'name' => 'required',
            'last_name' => 'required',
            'complement' => 'required',
            'email' => 'required|email',
            'password' => 'required|min:6|max:20',
            'rol_id' => 'required|integer|exists:rols,id,deleted_at,NULL',
        ];
    }
}
