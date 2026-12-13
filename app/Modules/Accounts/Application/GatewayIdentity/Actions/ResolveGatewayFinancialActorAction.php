<?php

declare(strict_types=1);

namespace App\Modules\Accounts\Application\GatewayIdentity\Actions;

use App\Modules\Accounts\Domain\Contracts\GatewayFinancialActor;
use App\Modules\Accounts\Domain\Contracts\GatewayFinancialActorRepositoryInterface;
use App\Modules\Accounts\Domain\ValueObjects\GatewayExternalSubject;
use SensitiveParameter;

final readonly class ResolveGatewayFinancialActorAction
{
    public function __construct(private GatewayFinancialActorRepositoryInterface $actors) {}

    public function execute(#[SensitiveParameter] mixed $verifiedExternalSubject): ?GatewayFinancialActor
    {
        $subject = GatewayExternalSubject::parse($verifiedExternalSubject);

        return $subject === null ? null : $this->actors->findEnabledBySubject($subject);
    }
}
