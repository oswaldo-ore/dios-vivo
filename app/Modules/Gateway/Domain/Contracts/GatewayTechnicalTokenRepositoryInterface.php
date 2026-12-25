<?php

declare(strict_types=1);

namespace App\Modules\Gateway\Domain\Contracts;

use DateTimeImmutable;

interface GatewayTechnicalTokenRepositoryInterface
{
    public function issueForBoundProject(DateTimeImmutable $expires_at): ?string;
}
