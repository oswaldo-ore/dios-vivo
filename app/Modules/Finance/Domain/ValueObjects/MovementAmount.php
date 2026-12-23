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
        $decimal = self::normalize($amount, 16, 2);
        if ($decimal === null) {
            return null;
        }

        // DECIMAL(18,2) has at most 18 digits in cents, within a signed 64-bit integer.
        return new self($decimal, (int) str_replace('.', '', $decimal));
    }

    public static function normalizeDetailPrice(#[SensitiveParameter] mixed $price): ?string
    {
        return self::normalize($price, 24, 6);
    }

    private static function normalize(#[SensitiveParameter] mixed $amount, int $wholeDigits, int $scale): ?string
    {
        if (! is_string($amount) || strlen($amount) > self::MAX_INPUT_BYTES
            || preg_match('/\A([0-9]+)(?:\.([0-9]+))?\z/', $amount, $parts) !== 1) {
            return null;
        }

        $whole = ltrim($parts[1], '0');
        $fraction = $parts[2] ?? '';
        if (strlen($whole) > $wholeDigits || strlen($fraction) > $scale) {
            return null;
        }

        $fraction = rtrim($fraction, '0');
        if ($whole === '' && $fraction === '') {
            return null;
        }

        // Keep at least two places so previously accepted prices retain their receipt bytes.
        return ($whole === '' ? '0' : $whole).'.'.str_pad($fraction, 2, '0');
    }
}
