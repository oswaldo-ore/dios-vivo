<?php

declare(strict_types=1);

namespace App\Modules\Gateway\Application\McpIdentity\Exceptions;

use RuntimeException;

final class InvalidGatewayActorAssertion extends RuntimeException
{
    public const REJECTED = 'rejected';

    public const EXPIRED = 'expired';

    public const REPLAYED = 'replayed';

    public readonly string $reason;

    public function __construct(string $reason = self::REJECTED)
    {
        $this->reason = match ($reason) {
            self::EXPIRED => self::EXPIRED,
            self::REPLAYED => self::REPLAYED,
            default => self::REJECTED,
        };
        parent::__construct('Invalid Gateway actor assertion.');
    }
}
