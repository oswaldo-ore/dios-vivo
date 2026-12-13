<?php

declare(strict_types=1);

namespace App\Modules\Accounts\Infrastructure\Repositories;

use App\Models\User;
use App\Modules\Accounts\Domain\Contracts\GatewayFinancialActor;
use App\Modules\Accounts\Domain\Contracts\GatewayFinancialActorRepositoryInterface;
use App\Modules\Accounts\Domain\ValueObjects\GatewayExternalSubject;
use App\Shared\Infrastructure\Repositories\BaseRepository;

final class GatewayFinancialActorRepository extends BaseRepository implements GatewayFinancialActorRepositoryInterface
{
    protected function modelClass(): string { return User::class; }

    public function findEnabledBySubject(GatewayExternalSubject $subject): ?GatewayFinancialActor
    {
        $user = $this->newQuery()
            ->useWritePdo()
            // Force the prepared parameter to text before converting to the full unsigned range.
            ->whereRaw('users.id = CAST(CAST(? AS CHAR) AS UNSIGNED)', [$subject->userId])
            ->where('users.is_enabled', true)
            ->first();

        return $user !== null && $user->gatewayActorId() === $subject->userId ? $user : null;
    }
}
