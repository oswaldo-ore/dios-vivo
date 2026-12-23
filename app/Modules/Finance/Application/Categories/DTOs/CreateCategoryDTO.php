<?php

declare(strict_types=1);

namespace App\Modules\Finance\Application\Categories\DTOs;

use App\Modules\Finance\Application\Rules\TrimmedTextRule;
use App\Modules\Finance\Domain\Enums\MovementType;
use App\Shared\DTOs\BaseDTO;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Enum;
use SensitiveParameter;

final readonly class CreateCategoryDTO extends BaseDTO
{
    public function __construct(
        public string $user_id,
        public string $name,
        public MovementType $type,
        #[SensitiveParameter] public string $idempotency_key,
    ) {}

    public static function rules(): array
    {
        return [
            'user_id' => ['bail', 'required', 'string', 'regex:/\A[1-9][0-9]{0,19}\z/', 'numeric', 'max:18446744073709551615'],
            'name' => ['bail', 'required', 'string', new TrimmedTextRule(255, rejectControls: true)],
            'type' => ['bail', 'required', 'string', Rule::enum(MovementType::class)],
            'idempotency_key' => ['bail', 'required', 'string', 'regex:/\A[A-Za-z0-9._:-]{1,128}\z/'],
        ];
    }

    public static function messages(): array
    {
        return [
            'name.'.TrimmedTextRule::class => 'The category name must contain 1 to 255 characters after trimming and no control characters.',
            'type.'.Enum::class => 'Type must be ingreso or egreso.',
            'idempotency_key.regex' => 'The idempotency key must be 1 to 128 permitted ASCII characters.',
        ];
    }

    public static function withoutValidation(#[SensitiveParameter] array $data): static
    {
        $data['name'] = TrimmedTextRule::normalize($data['name']);
        $data['type'] = MovementType::from($data['type']);

        return parent::withoutValidation($data);
    }
}
