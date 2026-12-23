<?php

declare(strict_types=1);

namespace App\Modules\Finance\Application\Movements\DTOs;

use App\Modules\Finance\Application\Movements\Rules\MovementAmountRule;
use App\Modules\Finance\Application\Rules\TrimmedTextRule;
use App\Modules\Finance\Domain\ValueObjects\MovementAmount;
use App\Shared\DTOs\BaseDTO;
use SensitiveParameter;

final readonly class MovementDetailDTO extends BaseDTO
{
    public function __construct(
        #[SensitiveParameter] public string $name,
        public string $price,
    ) {}

    public static function rules(): array
    {
        return [
            'name' => ['bail', 'required', 'string', new TrimmedTextRule(255)],
            'price' => ['bail', 'required', 'string', new MovementAmountRule(detailPrice: true)],
        ];
    }

    public static function messages(): array
    {
        return [
            'name.required' => 'A movement detail name is required.',
            'name.'.TrimmedTextRule::class => 'The detail name must contain 1 to 255 characters after trimming and no null bytes.',
            'price.string' => 'The detail price must be a decimal string.',
            'price.'.MovementAmountRule::class => 'The detail price must be a positive decimal string in the permitted range.',
        ];
    }

    public static function withoutValidation(#[SensitiveParameter] array $data): static
    {
        return parent::withoutValidation([
            'name' => TrimmedTextRule::normalize($data['name']),
            'price' => MovementAmount::normalizeDetailPrice($data['price']),
        ]);
    }
}
