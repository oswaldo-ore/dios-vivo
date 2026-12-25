<?php

declare(strict_types=1);

namespace App\Modules\Finance\Application\Movements\DTOs;

use App\Modules\Finance\Application\Movements\Rules\MovementAmountRule;
use App\Modules\Finance\Application\Rules\TrimmedTextRule;
use App\Modules\Finance\Domain\Enums\MovementType;
use App\Modules\Finance\Domain\ValueObjects\MovementAmount;
use App\Shared\DTOs\BaseDTO;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Enum;
use SensitiveParameter;

final readonly class MovementDTO extends BaseDTO
{
    /** @param list<MovementDetailDTO> $details */
    public function __construct(
        public MovementType $type,
        public string $date,
        public int $category_id,
        public string $amount,
        #[SensitiveParameter] public string $description,
        #[SensitiveParameter] public array $details = [],
    ) {}

    public static function rules(): array
    {
        return [
            'type' => ['bail', 'required', 'string', Rule::enum(MovementType::class)],
            'date' => ['bail', 'required', 'string', 'regex:/\A[1-9][0-9]{3}-[0-9]{2}-[0-9]{2}\z/', 'date_format:Y-m-d'],
            'category_id' => Rule::forEach(static fn (mixed $value): array => [
                'bail', 'required', is_string($value) ? 'integer' : 'integer:strict', 'min:1',
            ]),
            'amount' => ['bail', 'required', 'string', new MovementAmountRule],
            'description' => ['bail', 'sometimes', 'nullable', 'string', new TrimmedTextRule(1000, allowEmpty: true)],
            'more_description' => Rule::forEach(static fn (mixed $value): array => is_array($value)
                ? ['sometimes', 'array', 'list']
                : ['sometimes', 'required', 'array', 'list']),
            'more_description.*' => ['required', 'array:name,price'],
            ...MovementDetailDTO::nestedRules('more_description.*'),
        ];
    }

    public static function messages(): array
    {
        return [
            'type.'.Enum::class => 'Type must be ingreso or egreso.',
            'date.date_format' => 'The movement date must be a valid calendar date.',
            'amount.'.MovementAmountRule::class => 'The amount must be a positive decimal string in the permitted range.',
            'description.'.TrimmedTextRule::class => 'The description must contain at most 1000 characters after trimming and no null bytes.',
            'more_description.required' => 'The movement details must be an array.',
            'more_description.array' => 'The movement details must be an array.',
            ...MovementDetailDTO::nestedMessages('more_description.*'),
        ];
    }

    public static function withoutValidation(#[SensitiveParameter] array $data): static
    {
        return parent::withoutValidation([
            'type' => MovementType::from($data['type']),
            'date' => $data['date'],
            'category_id' => (int) $data['category_id'],
            'amount' => MovementAmount::parse($data['amount'])->decimal,
            'description' => TrimmedTextRule::normalize($data['description'] ?? ''),
            'details' => array_map(MovementDetailDTO::withoutValidation(...), $data['more_description'] ?? []),
        ]);
    }
}
