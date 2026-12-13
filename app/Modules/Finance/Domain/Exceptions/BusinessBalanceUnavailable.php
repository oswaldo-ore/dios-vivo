<?php

declare(strict_types=1);

namespace App\Modules\Finance\Domain\Exceptions;

use RuntimeException;

final class BusinessBalanceUnavailable extends RuntimeException
{
    private function __construct(public readonly string $reason)
    {
        parent::__construct($reason);
    }

    public static function uninitialized(): self
    {
        return new self('business_uninitialized');
    }

    public static function ambiguous(): self
    {
        return new self('business_ambiguous');
    }

    public static function unavailable(): self
    {
        return new self('business_balance_unavailable');
    }
}
