<?php

declare(strict_types=1);

namespace App\Modules\Finance\Domain\Exceptions;

use RuntimeException;

final class CategoryCreationRejected extends RuntimeException {}
