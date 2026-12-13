<?php

declare(strict_types=1);

namespace App\Modules\Gateway\Application\McpIdentity\Services;

use App\Modules\Gateway\Application\McpIdentity\Exceptions\InvalidGatewayActorAssertion;
use JsonException;
use SensitiveParameter;
use stdClass;

final class CanonicalGatewayJson
{
    private const ENCODE_FLAGS = JSON_THROW_ON_ERROR | JSON_UNESCAPED_SLASHES
        | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_LINE_TERMINATORS;

    public const MAX_SAFE_INTEGER = 9_007_199_254_740_991;

    public function encode(#[SensitiveParameter] mixed $value): string
    {
        try {
            return $this->encodeValue($value, 0);
        } catch (JsonException) {
            throw new InvalidGatewayActorAssertion;
        }
    }

    private function encodeValue(#[SensitiveParameter] mixed $value, int $depth): string
    {
        if ($depth >= StrictGatewayJson::MAX_DEPTH) {
            throw new InvalidGatewayActorAssertion;
        }

        if ($value instanceof stdClass) {
            $entries = [];
            foreach ($value as $name => $child) {
                $key = (string) $name;
                $literal = json_encode($key, self::ENCODE_FLAGS);
                // JS Array.sort compares UTF-16 code units lexicographically, not UTF-8 bytes.
                $entries[] = [
                    'sort' => mb_convert_encoding($key, 'UTF-16BE', 'UTF-8'),
                    'json' => $literal.':'.$this->encodeValue($child, $depth + 1),
                ];
            }
            usort($entries, static fn (array $a, array $b): int => strcmp($a['sort'], $b['sort']));

            return '{'.implode(',', array_column($entries, 'json')).'}';
        }

        if (is_array($value) && array_is_list($value)) {
            $items = [];
            foreach ($value as $child) {
                $items[] = $this->encodeValue($child, $depth + 1);
            }

            return '['.implode(',', $items).']';
        }

        if ($value === null || is_bool($value) || is_string($value)
            || (is_int($value) && $value >= -self::MAX_SAFE_INTEGER && $value <= self::MAX_SAFE_INTEGER)) {
            return json_encode($value, self::ENCODE_FLAGS);
        }

        throw new InvalidGatewayActorAssertion;
    }
}
