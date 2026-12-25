<?php

declare(strict_types=1);

namespace App\Modules\Finance\Application\Rules;

use Closure;
use Illuminate\Contracts\Validation\ValidationRule;
use SensitiveParameter;

final readonly class TrimmedTextRule implements ValidationRule
{
    public function __construct(
        private int $limit,
        private bool $rejectControls = false,
        private bool $allowEmpty = false,
    ) {}

    public function validate(string $attribute, #[SensitiveParameter] mixed $value, Closure $fail): void
    {
        if (! is_string($value) || ! mb_check_encoding($value, 'UTF-8')) {
            $fail('The :attribute contains invalid text.');

            return;
        }

        $text = self::normalize($value);
        if ((! $this->allowEmpty && $text === '') || str_contains($text, "\0") || mb_strlen($text, 'UTF-8') > $this->limit
            || ($this->rejectControls && preg_match('/[\p{Cc}\p{Cf}]/u', $text) !== 0)) {
            $fail('The :attribute contains invalid text.');
        }
    }

    public static function normalize(#[SensitiveParameter] string $value): string
    {
        // Match the historical Unicode whitespace set exactly; Str::trim also removes format characters and NUL.
        return (string) preg_replace('/\A[\s\p{Z}]+|[\s\p{Z}]+\z/u', '', $value);
    }
}
