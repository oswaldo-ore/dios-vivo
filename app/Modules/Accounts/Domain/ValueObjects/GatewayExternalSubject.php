<?php

declare(strict_types=1);

namespace App\Modules\Accounts\Domain\ValueObjects;

use SensitiveParameter;

final readonly class GatewayExternalSubject
{
    private const PREFIX = 'dios-vivo:user:';

    private const MAX_USER_ID = '18446744073709551615';

    private function __construct(public string $userId) {}

    public static function parse(#[SensitiveParameter] mixed $externalSubject): ?self
    {
        // Check the input type explicitly so non-strict callers cannot coerce it.
        if (!is_string($externalSubject) || !str_starts_with($externalSubject, self::PREFIX)) {
            return null;
        }

        $prefixLength = strlen(self::PREFIX);
        $idLength = strlen($externalSubject) - $prefixLength;
        $maxIdLength = strlen(self::MAX_USER_ID);

        if ($idLength < 1 || $idLength > $maxIdLength) {
            return null;
        }

        $userId = substr($externalSubject, $prefixLength);

        if (preg_match('/\A[1-9][0-9]*\z/', $userId) !== 1
            || ($idLength === $maxIdLength && strcmp($userId, self::MAX_USER_ID) > 0)) {
            return null;
        }

        return new self($userId);
    }
}
