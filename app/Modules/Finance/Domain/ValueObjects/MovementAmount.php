<?php

declare(strict_types=1);

namespace App\Modules\Finance\Domain\ValueObjects;

use SensitiveParameter;

final readonly class MovementAmount
{
    public const MAX_INPUT_BYTES = 32;

    private function __construct(public string $decimal, public int $cents) {}

    public static function parse(#[SensitiveParameter] mixed $amount): ?self
    {
        if (! is_string($amount) || strlen($amount) > self::MAX_INPUT_BYTES
            || preg_match('/\A([0-9]+)(?:\.([0-9]{1,2}))?\z/', $amount, $parts) !== 1) {
            return null;
        }

        $whole = ltrim($parts[1], '0');
        if (strlen($whole) > 6) {
            return null;
        }

        $whole = $whole === '' ? '0' : $whole;
        $fraction = str_pad($parts[2] ?? '', 2, '0');
        $cents = (int) $whole * 100 + (int) $fraction;

        return $cents === 0 ? null : new self($whole.'.'.$fraction, $cents);
    }
}
