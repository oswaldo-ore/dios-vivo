<?php

declare(strict_types=1);

namespace App\Modules\Finance\Domain\Exceptions;

use RuntimeException;

final class CategoryResultLimit extends RuntimeException
{
    public const MAX_ITEMS = 500;
}
