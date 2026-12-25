<?php

declare(strict_types=1);

namespace App\Modules\Finance\Application\Movements\Rules;

use App\Modules\Finance\Domain\ValueObjects\MovementAmount;
use Closure;
use Illuminate\Contracts\Validation\ValidationRule;
use SensitiveParameter;

final class MovementAmountRule implements ValidationRule
{
    public function __construct(private readonly bool $detailPrice = false) {}

    public function validate(string $attribute, #[SensitiveParameter] mixed $value, Closure $fail): void
    {
        $valid = $this->detailPrice
            ? MovementAmount::normalizeDetailPrice($value) !== null
            : MovementAmount::parse($value) !== null;

        if (! $valid) {
            $fail('The :attribute must be a positive decimal string in the permitted range.');
        }
    }
}
