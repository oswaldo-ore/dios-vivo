<?php

declare(strict_types=1);

use App\Modules\Finance\Domain\ValueObjects\MovementAmount;

it('produces a fixed-scale decimal and exact integer cents for a valid amount', function (
    string $input,
    string $decimal,
    int $cents,
): void {
    $amount = MovementAmount::parse($input);

    expect($amount)->toBeInstanceOf(MovementAmount::class)
        ->and($amount->decimal)->toBe($decimal)
        ->and($amount->cents)->toBe($cents);
})->with([
    'minimum' => ['0.01', '0.01', 1],
    'cent place preserved' => ['0.1', '0.10', 10],
    'whole units' => ['12', '12.00', 1200],
    'fraction padded' => ['12.3', '12.30', 1230],
    'leading zeroes' => ['00012.30', '12.30', 1230],
    'leading zeroes below one unit' => ['000.01', '0.01', 1],
    'maximum' => ['9999999999999999.99', '9999999999999999.99', 999_999_999_999_999_999],
]);

it('normalizes equivalent lexical inputs for the same idempotency amount', function (): void {
    $amount = MovementAmount::parse('12.30');

    expect(MovementAmount::parse('00012.3'))->toEqual($amount)
        ->and(MovementAmount::parse('12.3'))->toEqual($amount)
        ->and(MovementAmount::parse('12.31'))->not->toEqual($amount);
});

it('rejects amounts outside the permitted range or decimal grammar', function (string $input): void {
    expect(MovementAmount::parse($input))->toBeNull();
})->with([
    'empty' => [''],
    'zero whole' => ['0'],
    'zero decimal' => ['000.00'],
    'smaller than one cent' => ['0.009'],
    'above maximum' => ['10000000000000000.00'],
    'above maximum with padding' => ['00010000000000000000'],
    'extra precision even when equivalent' => ['1.000'],
    'negative' => ['-0.01'],
    'explicit positive sign' => ['+1.00'],
    'exponent' => ['1e2'],
    'leading whitespace' => [' 1.00'],
    'trailing newline' => ["1.00\n"],
    'internal whitespace' => ['1 .00'],
    'comma separator' => ['1,20'],
    'missing integer part' => ['.01'],
    'missing fractional digits' => ['1.'],
    'non-ASCII digits' => ['١.٢٣'],
    'control byte' => ["1.00\0"],
]);

it('rejects non-string values without coercion', function (): void {
    $stringable = new class
    {
        public function __toString(): string
        {
            throw new RuntimeException('The amount parser must not coerce objects.');
        }
    };

    foreach ([1, 1.0, true, false, null, ['1.00'], $stringable] as $invalid) {
        expect(MovementAmount::parse($invalid))->toBeNull();
    }
});

it('normalizes detail prices without rounding or changing historical cent formatting', function (): void {
    expect(MovementAmount::normalizeDetailPrice('0001.2'))->toBe('1.20')
        ->and(MovementAmount::normalizeDetailPrice('1.200000'))->toBe('1.20')
        ->and(MovementAmount::normalizeDetailPrice('0.000001'))->toBe('0.000001')
        ->and(MovementAmount::normalizeDetailPrice('1.234500'))->toBe('1.2345')
        ->and(MovementAmount::normalizeDetailPrice('999999999999999999999999.999999'))
        ->toBe('999999999999999999999999.999999')
        ->and(MovementAmount::normalizeDetailPrice('1000000000000000000000000'))->toBeNull()
        ->and(MovementAmount::normalizeDetailPrice('1.1234560'))->toBeNull()
        ->and(MovementAmount::normalizeDetailPrice('0.000000'))->toBeNull()
        ->and(MovementAmount::normalizeDetailPrice('-0.000001'))->toBeNull();
});

it('bounds raw input even when a longer value would normalize to valid cents', function (): void {
    $valid = str_pad('999999.99', MovementAmount::MAX_INPUT_BYTES, '0', STR_PAD_LEFT);

    expect(MovementAmount::parse($valid)?->decimal)->toBe('999999.99')
        ->and(MovementAmount::parse('0'.$valid))->toBeNull()
        ->and(MovementAmount::parse(str_repeat('0', 1024).'1'))->toBeNull();
});
