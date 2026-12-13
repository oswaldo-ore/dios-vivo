<?php

declare(strict_types=1);

namespace App\Modules\Gateway\Application\McpIdentity\Services;

use App\Modules\Gateway\Application\McpIdentity\Exceptions\InvalidGatewayActorAssertion;
use JsonException;
use SensitiveParameter;
use stdClass;

final class StrictGatewayJson
{
    public const MAX_REQUEST_BYTES = 131_072;

    public const MAX_DEPTH = 32;

    private const WHITESPACE = " \r\n\t";

    public function decode(
        #[SensitiveParameter] string $json,
        int $maxBytes = self::MAX_REQUEST_BYTES,
    ): stdClass {
        if (strlen($json) > min($maxBytes, self::MAX_REQUEST_BYTES)) {
            throw new InvalidGatewayActorAssertion;
        }

        try {
            $object = json_decode($json, false, self::MAX_DEPTH, JSON_THROW_ON_ERROR);
            if (! $object instanceof stdClass) {
                throw new InvalidGatewayActorAssertion;
            }

            // Native decoding checks grammar and depth but silently overwrites duplicate keys.
            $offset = 0;
            $this->scanValue($json, $offset);

            return $object;
        } catch (JsonException) {
            throw new InvalidGatewayActorAssertion;
        }
    }

    private function scanValue(#[SensitiveParameter] string $json, int &$offset): void
    {
        $offset += strspn($json, self::WHITESPACE, $offset);

        switch ($json[$offset]) {
            case '{':
                $this->scanContainer($json, $offset, '}');
                break;
            case '[':
                $this->scanContainer($json, $offset, ']');
                break;
            case '"':
                $this->skipString($json, $offset);
                break;
            default:
                $offset += strcspn($json, self::WHITESPACE.',]}', $offset);
        }
    }

    private function scanContainer(#[SensitiveParameter] string $json, int &$offset, string $closing): void
    {
        $keys = [];
        do {
            // Skip the opening brace/bracket or delimiter from the previous iteration.
            $offset++;
            $offset += strspn($json, self::WHITESPACE, $offset);
            if ($json[$offset] === $closing) {
                break;
            }

            if ($closing === '}') {
                $start = $offset;
                $this->skipString($json, $offset);
                $key = '#'.json_decode(substr($json, $start, $offset - $start), false, self::MAX_DEPTH, JSON_THROW_ON_ERROR);
                if (isset($keys[$key])) {
                    throw new InvalidGatewayActorAssertion;
                }
                $keys[$key] = true;
                $offset += strspn($json, self::WHITESPACE, $offset) + 1; // Colon.
            }

            $this->scanValue($json, $offset);
            $offset += strspn($json, self::WHITESPACE, $offset);
        } while ($json[$offset] === ',');

        $offset++;
    }

    private function skipString(#[SensitiveParameter] string $json, int &$offset): void
    {
        $offset++;
        while (true) {
            $offset += strcspn($json, "\"\\", $offset);
            if ($json[$offset] === '"') {
                $offset++;

                return;
            }
            // The next byte belongs to an already validated escape sequence.
            $offset += 2;
        }
    }
}
