<?php

declare(strict_types=1);

namespace App\Modules\Finance\Domain\ValueObjects;

use Brick\Math\BigDecimal;
use Brick\Math\Exception\NumberFormatException;
use Brick\Math\Exception\RoundingNecessaryException;
use Brick\Math\NumberSyntax;
use InvalidArgumentException;
use SensitiveParameter;

final readonly class LedgerAmount
{
    public const INVALID = 1;
    public const UNSAFE_NUMBER = 2;
    public const INEXACT_CENTS = 3;
    public const OUT_OF_RANGE = 4;

    private function __construct(public BigDecimal $decimal) {}

    public static function parse(#[SensitiveParameter] mixed $value): self
    {
        if (is_float($value)) {
            // A decoded JSON number of this magnitude may already have lost cents.
            if (! is_finite($value) || abs($value) >= 70_368_744_177_664) {
                throw new InvalidArgumentException('Envíe el monto como texto decimal para conservar los centavos.', self::UNSAFE_NUMBER);
            }
            $value = json_encode($value, JSON_THROW_ON_ERROR);
        }

        if (! is_int($value) && ! is_string($value)) {
            throw new InvalidArgumentException('Monto inválido.', self::INVALID);
        }

        try {
            $amount = BigDecimal::parse(trim((string) $value), NumberSyntax::SCIENTIFIC, 100)->toScale(2);
        } catch (NumberFormatException|RoundingNecessaryException) {
            throw new InvalidArgumentException('Monto inválido: use un valor exacto en centavos.', self::INEXACT_CENTS);
        }

        if ($amount->abs()->isGreaterThan('9999999999999999.99')) {
            throw new InvalidArgumentException('El monto excede el rango permitido.', self::OUT_OF_RANGE);
        }

        return new self($amount);
    }
}
