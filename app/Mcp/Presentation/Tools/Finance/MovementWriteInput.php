<?php

declare(strict_types=1);

namespace App\Mcp\Presentation\Tools\Finance;

use App\Modules\Finance\Domain\Enums\MovementType;
use App\Modules\Finance\Domain\ValueObjects\MovementAmount;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use SensitiveParameter;
use stdClass;

final class MovementWriteInput
{
    public static function schema(JsonSchema $schema): array
    {
        $detail = $schema->object([
            'name' => $schema->string()->min(1)->description('Detail name, 1 to 255 characters after trimming.')->required(),
            'price' => $schema->string()->min(1)->max(MovementAmount::MAX_INPUT_BYTES)
                ->description('Positive decimal string with up to 24 whole digits and six fractional digits; no sign or exponent.')
                ->required(),
        ])->withoutAdditionalProperties();
        $movement = $schema->object([
            'type' => $schema->string()->enum(array_column(MovementType::cases(), 'value'))->required(),
            'date' => $schema->string()->min(10)->max(10)->format('date')->required(),
            'category_id' => $schema->integer()->min(1)->required(),
            'amount' => $schema->string()->min(1)->max(MovementAmount::MAX_INPUT_BYTES)
                ->description('Positive decimal string from 0.01 to 9999999999999999.99 with up to two fractional digits; no sign or exponent.')
                ->required(),
            'description' => $schema->string()->nullable()->description('Optional movement description, up to 1000 characters after trimming.'),
            'more_description' => $schema->array()->items($detail),
        ])->withoutAdditionalProperties();

        return [
            'idempotency_key' => $schema->string()->min(1)->max(128)
                ->description('Use only ASCII letters, digits, periods, underscores, colons, and hyphens.')->required(),
            'movements' => $schema->array()->min(1)->items($movement)->required(),
        ];
    }

    public static function outputSchema(JsonSchema $schema): array
    {
        return [
            'movement_ids' => $schema->array()->min(1)->items($schema->string()->min(1)->max(20))
                ->description('Positive decimal IDs in request order.')->required(),
            'balance' => $schema->string()->description('Signed decimal string with exactly two fractional digits.')->required(),
        ];
    }

    /** @return array<string, mixed>|null */
    public static function decodeArguments(#[SensitiveParameter] array $arguments, #[SensitiveParameter] string $body = ''): ?array
    {
        if ($body === '') {
            return self::requireIntegerCategories($arguments);
        }

        // Check JSON object/list boundaries before converting to PHP arrays; the SDK
        // otherwise collapses empty and numeric-key objects into lists.
        $wire = json_decode($body)->params->arguments ?? null;
        if (! $wire instanceof stdClass) {
            return null;
        }
        $fields = get_object_vars($wire);
        if (! array_key_exists('movements', $fields)) {
            return $fields;
        }
        if (! is_array($fields['movements'])) {
            return null;
        }

        foreach ($fields['movements'] as $index => $rawMovement) {
            if (! $rawMovement instanceof stdClass) {
                return null;
            }

            $movement = get_object_vars($rawMovement);
            if (array_key_exists('more_description', $movement)) {
                if (! is_array($movement['more_description'])) {
                    return null;
                }
                foreach ($movement['more_description'] as $detail => $rawDetail) {
                    if (! $rawDetail instanceof stdClass) {
                        return null;
                    }
                    $movement['more_description'][$detail] = get_object_vars($rawDetail);
                }
            }
            $fields['movements'][$index] = $movement;
        }

        return self::requireIntegerCategories($fields);
    }

    private static function requireIntegerCategories(#[SensitiveParameter] array $arguments): ?array
    {
        $movements = $arguments['movements'] ?? null;
        if (is_array($movements)) {
            foreach ($movements as $movement) {
                // The shared DTO also accepts form strings; the MCP schema requires an integer.
                if (is_array($movement) && array_key_exists('category_id', $movement) && ! is_int($movement['category_id'])) {
                    return null;
                }
            }
        }

        return $arguments;
    }
}
