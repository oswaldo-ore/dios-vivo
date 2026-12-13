<?php

declare(strict_types=1);

namespace App\Mcp\Presentation\Tools\Finance;

use App\Modules\Finance\Domain\ValueObjects\MovementAmount;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use SensitiveParameter;

final class MovementWriteInput
{
    private const KEYS = ['idempotency_key', 'date', 'amount', 'description', 'category_id'];

    private const KEY_PATTERN = '[A-Za-z0-9._:-]{1,128}';

    public static function schema(JsonSchema $schema): array
    {
        return [
            'idempotency_key' => $schema->string()->min(1)->max(128)
                ->description('Use only ASCII letters, digits, periods, underscores, colons, and hyphens.')->required(),
            'date' => $schema->string()->format('date')->required(),
            'amount' => $schema->string()->max(MovementAmount::MAX_INPUT_BYTES)
                ->description('Positive decimal string from 0.01 to 999999.99 with up to two fractional digits; no sign or exponent.')->required(),
            'description' => $schema->string()->description('1 to 1000 characters after trimming.')->required(),
            'category_id' => $schema->integer()->min(1)->required(),
        ];
    }

    public static function outputSchema(JsonSchema $schema): array
    {
        return [
            'movement_id' => $schema->string()->min(1)->max(20)
                ->description('Positive decimal ID without leading zeros.')->required(),
            'date' => $schema->string()->format('date')->required(),
            'category_id' => $schema->integer()->min(1)->required(),
            'type' => $schema->string()->enum(['ingreso', 'egreso'])->required(),
            'amount' => $schema->string()->description('Unsigned decimal string with exactly two fractional digits.')->required(),
            'balance' => $schema->string()->description('Signed decimal string with exactly two fractional digits.')->required(),
        ];
    }

    /** @return array{idempotency_key: string, date: string, amount: MovementAmount, description: string, category_id: int}|null */
    public static function validate(#[SensitiveParameter] array $arguments): ?array
    {
        $keys = array_flip(self::KEYS);
        if (array_diff_key($arguments, $keys) !== [] || array_diff_key($keys, $arguments) !== []) {
            return null;
        }

        $key = $arguments['idempotency_key'];
        $date = $arguments['date'];
        $category = $arguments['category_id'];
        $amount = MovementAmount::parse($arguments['amount']);
        $text = $arguments['description'];
        if (! is_string($key) || preg_match('/\A'.self::KEY_PATTERN.'\z/', $key) !== 1
            || ! is_string($date) || ! self::validDate($date)
            || ! is_int($category) || $category < 1 || $amount === null
            || ! is_string($text) || str_contains($text, "\0")) {
            return null;
        }

        $description = preg_replace('/\A[\s\p{Z}]+|[\s\p{Z}]+\z/u', '', $text);
        if ($description === null || $description === '' || mb_strlen($description, 'UTF-8') > 1000) {
            return null;
        }

        return ['idempotency_key' => $key, 'date' => $date, 'amount' => $amount, 'description' => $description, 'category_id' => $category];
    }

    private static function validDate(string $date): bool
    {
        return preg_match('/\A([1-9][0-9]{3})-([0-9]{2})-([0-9]{2})\z/', $date, $parts) === 1
            && checkdate((int) $parts[2], (int) $parts[3], (int) $parts[1]);
    }
}
