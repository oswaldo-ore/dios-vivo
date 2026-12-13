<?php

declare(strict_types=1);

namespace App\Modules\Finance\Domain\Exceptions;

use RuntimeException;

final class MovementWriteRejected extends RuntimeException
{
    private function __construct(public readonly string $reason)
    {
        parent::__construct($reason);
    }

    public static function actorRequired(): self
    {
        return new self('actor_required');
    }

    public static function categoryNotFound(): self
    {
        return new self('category_not_found');
    }

    public static function idempotencyConflict(): self
    {
        return new self('idempotency_conflict');
    }

    public static function balanceOutOfRange(): self
    {
        return new self('balance_out_of_range');
    }

    public static function unavailable(): self
    {
        return new self('movement_write_unavailable');
    }
}
