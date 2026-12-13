<?php

declare(strict_types=1);

namespace App\Modules\Accounts\Domain\Enums;

enum UserRole: int
{
    case Admin = 1;
}
