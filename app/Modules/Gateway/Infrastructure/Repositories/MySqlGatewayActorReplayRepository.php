<?php

declare(strict_types=1);

namespace App\Modules\Gateway\Infrastructure\Repositories;

use App\Modules\Gateway\Domain\Contracts\GatewayActorReplayRepositoryInterface;
use Illuminate\Database\ConnectionInterface;
use Illuminate\Database\QueryException;

final readonly class MySqlGatewayActorReplayRepository implements GatewayActorReplayRepositoryInterface
{
    public function __construct(private ConnectionInterface $database) {}

    public function claim(int $integrationId, string $jti, int $expiresAt): bool
    {
        try {
            return $this->database->table('mcp_actor_replays')->insert([
                'integration_id' => $integrationId,
                'jti' => $jti,
                'expires_at' => gmdate('Y-m-d H:i:s', $expiresAt),
            ]);
        } catch (QueryException $exception) {
            if (($exception->errorInfo[0] ?? null) === '23000' && ($exception->errorInfo[1] ?? null) === 1062) {
                return false;
            }

            throw $exception;
        }
    }
}
